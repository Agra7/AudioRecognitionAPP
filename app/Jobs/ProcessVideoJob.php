<?php

namespace App\Jobs;

use App\Models\VideoProcessingJob;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class ProcessVideoJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    // Long videos with dialogue removal can take well over 10 minutes without a GPU
    public $timeout = 7200;

    protected $jobRecordId;
    protected $filename;
    protected $source;
    protected $url;
    protected $options = [];

    public function __construct(int $jobRecordId, string $filename, string $source, ?string $url = null, array $options = [])
    {
        $this->jobRecordId = $jobRecordId;
        $this->filename = $filename;
        $this->source = $source;
        $this->url = $url;
        $this->options = $options;
    }

    public function handle()
    {
        DB::reconnect();

        $jobRecord = VideoProcessingJob::find($this->jobRecordId);

        if (!$jobRecord) {
            Log::error("Job record not found for ID: {$this->jobRecordId}");
            return;
        }

        if ($jobRecord->status === 'cancelled') {
            Log::info("Job {$this->jobRecordId} was cancelled before processing started");
            return;
        }

        $jobRecord->update([
            'job_id' => $this->job->getJobId(),
            'status' => 'processing'
        ]);

        try {
            if ($this->isJobCancelled($jobRecord)) {
                return;
            }

            $videoPath = null;

            // Handle YouTube downloads with progress
            if ($this->source === 'youtube') {
                $jobRecord->update(['status' => 'downloading']);
                $this->updateProgress($jobRecord, 5, 'Downloading video from YouTube (720p HD)...');
                $videoPath = $this->downloadYouTubeVideo($this->url, $this->filename);
                
                if ($this->isJobCancelled($jobRecord)) {
                    if ($videoPath && file_exists($videoPath)) {
                        unlink($videoPath);
                    }
                    return;
                }
            } else {
                $videoPath = storage_path('app/private/public/videos/' . $this->filename);
            }

            if (!$videoPath || !file_exists($videoPath)) {
                throw new \Exception("Video file not found at path: " . $videoPath);
            }

            // Update to processing with initial progress
            $jobRecord->update(['status' => 'processing']);
            $this->updateProgress($jobRecord, 10, 'Converting video to audio...');

            // Process video
            $mp3Path = $this->convertToMp3($videoPath);
            $this->updateProgress($jobRecord, 30, 'Audio conversion complete. Starting recognition...');
            
            if ($this->isJobCancelled($jobRecord)) {
                if (file_exists($mp3Path)) {
                    unlink($mp3Path);
                }
                return;
            }
            
            if ($this->options['remove_dialog'] ?? false) {
                $this->updateProgress($jobRecord, 35, 'Removing dialogue...');
                $this->removeDialog($mp3Path);

                if ($this->isJobCancelled($jobRecord)) {
                    unlink($mp3Path);
                    return;
                }
            }

            $mp3Filename = basename($mp3Path);
            $this->updateProgress($jobRecord, 50, 'Sending to recognition service...');
            $flaskResults = $this->sendToFlaskApi($mp3Path, $mp3Filename);

            if ($this->options['detect_lyrics'] ?? false) {
                if ($this->isJobCancelled($jobRecord)) {
                    unlink($mp3Path);
                    return;
                }

                $this->updateProgress($jobRecord, 70, 'Detecting lyrics...');
                $jobRecord->update(['lyric_results' => $this->detectLyrics($mp3Path)]);

                if ($this->isJobCancelled($jobRecord)) {
                    unlink($mp3Path);
                    return;
                }
            }

            $this->updateProgress($jobRecord, 90, 'Processing recognition results...');

            if (file_exists($mp3Path)) {
                unlink($mp3Path);
            }

            $existingResults = is_string($jobRecord->results) 
                ? json_decode($jobRecord->results, true) 
                : ($jobRecord->results ?? []);

            $originalFilename = $existingResults['original_filename'] ?? null;

            $newResults = $flaskResults['results'] ?? [];

            if ($originalFilename) {
                $newResults = array_merge(
                    ['original_filename' => $originalFilename],
                    is_array($newResults) ? $newResults : []
                );
            }

            $jobRecord->update([
                'status' => 'completed',
                'results' => $newResults
            ]);
            $this->updateProgress($jobRecord, 100, 'Processing complete!');

        } catch (\Exception $e) {
            if (isset($mp3Path) && file_exists($mp3Path)) {
                unlink($mp3Path);
            }
            Log::error("Video processing job failed: " . $e->getMessage());
            $jobRecord->update(['status' => 'failed']);
            $this->fail($e);
        }
    }

    private function updateProgress($jobRecord, $percentage, $message)
    {
        $progressKey = "job_progress_{$jobRecord->id}";
        
        $progressData = [
            'message' => $message,
            'percentage' => $percentage,
            'timestamp' => now()->toIso8601String()
        ];
        
        Cache::put($progressKey, $progressData, now()->addMinutes(30));
        
        // FIXED: Check if results is already an array or string
        $currentData = $jobRecord->results;
        
        if (is_string($currentData)) {
            $currentData = json_decode($currentData, true) ?? [];
        } elseif (!is_array($currentData)) {
            $currentData = [];
        }
        
        $currentData['progress'] = $progressData;
        $jobRecord->update(['results' => $currentData]);
    }

    // Move your helper methods here from controller
    private function downloadYouTubeVideo($url, $filename)
    {
        $downloadDir = storage_path('app/private/public/videos');
        if (!is_dir($downloadDir)) {
            mkdir($downloadDir, 0755, true);
        }

        $outputPath = $downloadDir . DIRECTORY_SEPARATOR . $filename;
        $ytDlpPath = config('services.youtube.yt_dlp_path');
        $ffmpegPath = config('services.youtube.ffmpeg_path');

        // Optimization:
        // 1. -N 4: Multi-threaded fragment downloading (4 concurrent connections)
        // 2. height<=720: Cap video at 720p HD (avoids bloated 1080p/4K files for dashboard preview)
        // 3. bestaudio[ext=m4a]: Preserve best audio quality for song recognition
        $formatOption = 'bestvideo[height<=720][ext=mp4]+bestaudio[ext=m4a]/bestvideo[height<=720]+bestaudio/best[height<=720]/best';

        $command = sprintf(
            '%s --no-playlist --no-overwrites --no-post-overwrites --no-keep-video --no-cache-dir --no-mtime --no-part --no-write-thumbnail --no-write-description --no-write-info-json --no-write-sub --convert-subs none -N 4 --ffmpeg-location %s -f %s --merge-output-format mp4 -o %s %s',
            escapeshellarg($ytDlpPath),
            escapeshellarg($ffmpegPath),
            escapeshellarg($formatOption),
            escapeshellarg($outputPath),
            escapeshellarg($url)
        );

        Log::info("Executing YouTube download command: " . $command);

        $output = [];
        $returnCode = 0;
        exec($command . " 2>&1", $output, $returnCode);

        Log::info("yt-dlp output: " . implode("\n", $output));

        if ($returnCode !== 0) {
            throw new \Exception("yt-dlp failed: " . implode("\n", $output));
        }

        if (!file_exists($outputPath)) {
            throw new \Exception("Downloaded file not found at: " . $outputPath);
        }

        return $outputPath;
    }

    private function convertToMp3($videoPath)
    {
        $audioDir = storage_path('app/private/public/audio') . DIRECTORY_SEPARATOR;
        if (!is_dir($audioDir)) {
            mkdir($audioDir, 0755, true);
        }

        $mp3Filename = pathinfo($videoPath, PATHINFO_FILENAME) . '.mp3';
        $fullMp3Path = $audioDir . $mp3Filename;

        // FFmpeg path from .env (FFMPEG_PATH), read through config so it also works with config:cache
        $ffmpegPath = config('services.youtube.ffmpeg_path');
        $command = escapeshellarg($ffmpegPath) . " -y -threads 0 -i " . escapeshellarg($videoPath) . " -vn -ar 44100 -ac 2 -b:a 192k " . escapeshellarg($fullMp3Path) . " 2>&1";

        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || !file_exists($fullMp3Path)) {
            throw new \Exception("FFmpeg conversion failed: " . implode("\n", $output));
        }

        return $fullMp3Path;
    }

    private function sendToFlaskApi($mp3Path, $mp3Filename)
    {
        $flaskUrl = config('services.audio_api.url') . '/recognize';

        $response = Http::timeout(600)->attach(
            'audio_file',
            file_get_contents($mp3Path),
            $mp3Filename
        )->post($flaskUrl, [
                    'mode' => 'multiple',
                    'segment_duration' => 30,
                    'min_confidence' => 100,
                    'overlap' => 2
                ]);

        if ($response->failed()) {
            throw new \Exception('Flask API request failed: ' . $response->body());
        }

        return $response->json();
    }
    
    /**
     * Replace the audio file with a version that contains only the music.
     */
    private function removeDialog($mp3Path)
    {
        $musicPath = $mp3Path . '.music';
        $audio = fopen($mp3Path, 'r');

        try {
            $response = Http::timeout($this->timeout)
                ->sink($musicPath)
                ->attach('audio_file', $audio, basename($mp3Path))
                ->post(config('services.audio_api.url') . '/remove_dialog');

            // Windows cannot delete or replace files that are still open
            $response->toPsrResponse()->getBody()->close();
            $this->closeFile($audio);

            if ($response->failed()) {
                throw new \Exception('Dialogue removal failed: ' . file_get_contents($musicPath));
            }

            copy($musicPath, $mp3Path);
        } finally {
            $this->closeFile($audio);
            if (file_exists($musicPath)) {
                unlink($musicPath);
            }
        }
    }

    /**
     * Lyric detection is an addition: when it fails, the fingerprint result is still kept.
     */
    private function detectLyrics($mp3Path)
    {
        $used = [
            'language' => $this->options['lyrics_language'] ?? 'id',
            'remove_dialog' => (bool) ($this->options['remove_dialog'] ?? false),
        ];

        $audio = fopen($mp3Path, 'r');

        try {
            $response = Http::timeout($this->timeout)
                ->attach('audio_file', $audio, basename($mp3Path))
                ->post(config('services.audio_api.url') . '/recognize_lyrics', ['language' => $used['language']]);

            if ($response->failed()) {
                throw new \Exception($response->json('detail') ?? $response->body());
            }

            return $used + ['status' => 'completed'] + $response->json();
        } catch (\Exception $e) {
            Log::error("Lyric detection failed for job {$this->jobRecordId}: " . $e->getMessage());
            return $used + ['status' => 'failed', 'error' => $e->getMessage()];
        } finally {
            $this->closeFile($audio);
        }
    }

    private function closeFile($file)
    {
        if (is_resource($file)) {
            fclose($file);
        }
    }

    protected function isJobCancelled($jobRecord)
    {
        $jobRecord->refresh();
        return $jobRecord->status === 'cancelled';
    }
}