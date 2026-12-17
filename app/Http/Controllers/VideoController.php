<?php
declare(strict_types=1);

namespace App\Http\Controllers;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Exception;
use Illuminate\Support\Facades\Log;
use App\Jobs\ProcessVideoJob;
use getID3;
use App\Models\VideoProcessingJob;
use Supabase\CreateClient;
use App\Models\CalaTrxFile;
use App\Models\CalaTrxCueSheet;
use App\Models\CalaTrxCueSheetItem;
use Illuminate\Support\Facades\Cache;

class VideoController extends Controller
{
    private const DETECTION_RULES = [
        'detect_lyrics' => 'sometimes|boolean',
        'lyrics_language' => 'sometimes|in:id,en,both',
        'remove_dialog' => 'sometimes|boolean',
    ];

    private function detectionOptions(Request $request): array
    {
        return [
            'detect_lyrics' => $request->boolean('detect_lyrics'),
            'lyrics_language' => $request->input('lyrics_language', 'id'),
            'remove_dialog' => $request->boolean('remove_dialog'),
        ];
    }

    public function processVideo(Request $request)
    {
        $request->validate([
            'video' => 'required|file|mimes:mp4,mov,mkv|max:500000',
        ] + self::DETECTION_RULES);

        try {
            $videoFile = $request->file('video');
            
            // Get original filename and extension
            $originalFilename = $videoFile->getClientOriginalName();
            $extension = $videoFile->getClientOriginalExtension();
            
            // Generate unique file ID - this becomes the DISK filename
            $fileId = 'TRXF_' . uniqid();
            $diskFilename = $fileId . '.' . $extension;
            
            // Store with unique ID on disk
            $videoFile->storeAs('public/videos', $diskFilename);

            // Create job record - NOW STORE ORIGINAL FILENAME IN COLUMN
            $jobRecord = VideoProcessingJob::create([
                'filename' => $diskFilename,  // TRXF_xxx.mp4 (for disk operations)
                'original_filename' => $originalFilename,  // ✅ STORE IN DEDICATED COLUMN
                'source' => 'upload',
                'status' => 'queued',
                'job_id' => null,
                'szfileid' => null,
                'results' => null  // No need to store in JSON anymore
            ]);

            // Dispatch the job
            $job = new ProcessVideoJob($jobRecord->id, $diskFilename, 'upload', null, $this->detectionOptions($request));
            $jobRecord->enqueue($job);

            return response()->json([
                'success' => true,
                'message' => 'Video queued for processing',
                'job_id' => $jobRecord->id,
                'file_id' => $fileId,
                'original_filename' => $originalFilename
            ]);

        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function processYouTube(Request $request)
    {
        $request->validate([
            'url' => 'required|url'
        ] + self::DETECTION_RULES);

        try {
            $url = $request->input('url');

            if (!$this->isValidYouTubeUrl($url)) {
                throw new \Exception("Invalid YouTube URL");
            }

            $fileId = 'TRXF_' . uniqid();
            
            preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\?]+)/', $url, $matches);
            $videoId = $matches[1] ?? uniqid();
            
            $extension = 'mp4';
            $diskFilename = $fileId . '.' . $extension;
            $originalFilename = 'YouTube_' . $videoId . '.' . $extension;

            $jobRecord = VideoProcessingJob::create([
                'filename' => $diskFilename,  // TRXF_xxx.mp4 (for disk operations)
                'original_filename' => $originalFilename,  // ✅ STORE IN DEDICATED COLUMN
                'source' => 'youtube',
                'url' => $url,
                'status' => 'queued',
                'job_id' => null,
                'szfileid' => null,
                'results' => null
            ]);

            $job = new ProcessVideoJob($jobRecord->id, $diskFilename, 'youtube', $url, $this->detectionOptions($request));
            $jobRecord->enqueue($job);

            return response()->json([
                'success' => true,
                'message' => 'YouTube video queued for processing',
                'job_id' => $jobRecord->id,
                'file_id' => $fileId,
                'original_filename' => $originalFilename
            ]);

        } catch (\Exception $e) {
            \Log::error('YouTube processing error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to queue YouTube video: ' . $e->getMessage()
            ], 500);
        }
    }

    public function checkStatus($jobId)
    {
        try {
            Log::info('Checking status for job id: ' . $jobId);
            
            $job = VideoProcessingJob::find($jobId);
            
            if (!$job) {
                Log::warning("Job {$jobId} not found in database");
                return response()->json([
                    'status' => 'not_found',
                    'message' => 'Job not found in database'
                ], 404);
            }
            
            $duration = null;
            $originalFilename = $job->original_filename ?? $job->filename;

            if ($job->status === 'completed') {
                // filename IS the disk filename
                $videoPath = storage_path('app/private/public/videos/' . $job->filename);
                Log::info('Checking for file at path: ' . $videoPath);

                if (file_exists($videoPath)) {
                    $getID3 = new getID3;
                    $fileInfo = $getID3->analyze($videoPath);
                    $duration = $fileInfo['playtime_seconds'] ?? 0;
                } else {
                    Log::warning('File not found at path: ' . $videoPath);
                }
            }
            
            return response()->json([
                'status' => $job->status,
                'duration' => $duration,
                'total_duration' => $duration,  // ✅ Add total_duration for consistency
                'results' => $job->results,
                'video_url' => $job->status === 'completed' ?
                    route('video.stream', ['filename' => $job->filename]) : null,
                'original_filename' => $originalFilename,  // ✅ Include original filename
                'filename' => $job->filename  // ✅ Include disk filename
            ]);
        } catch (Exception $e) {
            Log::error("Error checking job status {$jobId}: " . $e->getMessage());
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    private function isValidYouTubeUrl($url)
    {
        $patterns = [
            '/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.?be)\/.+$/',
            '/^https?:\/\/(www\.)?youtube\.com\/watch\?v=[\w-]+/',
            '/^https?:\/\/youtu\.be\/[\w-]+/',
            '/^https?:\/\/(www\.)?youtube\.com\/embed\/[\w-]+/'
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 🛠️ HELPER: Processes a local video file (converts to MP3, sends for recognition).
     */
    private function processDownloadedVideo($videoPath)
    {
        // Convert the video to an MP3 file
        $mp3Path = $this->convertToMp3($videoPath);
        $mp3Filename = basename($mp3Path);

        // Send the new MP3 to the Flask API for recognition
        $flaskResults = $this->sendToFlaskApi($mp3Path, $mp3Filename);

        // Clean up the temporary MP3 file
        if (file_exists($mp3Path)) {
            unlink($mp3Path);
        }

        // Return only the recognition results
        return $flaskResults['results'] ?? [];
    }

    /**
     * Streams the stored video file to the browser.
     * This method is essential for the HTML <video> tag's 'src' attribute.
     */
    public function streamVideo($filename)
    {
        $path = storage_path('app/private/public/videos/' . $filename);

        if (!file_exists($path)) {
            abort(404, 'Video file not found.');
        }

        $filesize = filesize($path);
        $length = $filesize;
        $start = 0;
        $end = $filesize - 1;

        if (isset($_SERVER['HTTP_RANGE'])) {
            $c_start = $start;
            $c_end = $end;

            list(, $range) = explode('=', $_SERVER['HTTP_RANGE'], 2);
            if (strpos($range, ',') !== false) {
                return response('Requested Range Not Satisfiable', 416)
                    ->header('Content-Range', "bytes $start-$end/$filesize");
            }

            if ($range == '-') {
                $c_start = $filesize - (int)substr($range, 1);
            } else {
                $range = explode('-', $range);
                $c_start = (int)$range[0];
                $c_end = (isset($range[1]) && is_numeric($range[1])) ? (int)$range[1] : $c_end;
            }

            $c_end = ($c_end > $end) ? $end : $c_end;
            if ($c_start > $c_end || $c_start > $filesize - 1 || $c_end >= $filesize) {
                return response('Requested Range Not Satisfiable', 416)
                    ->header('Content-Range', "bytes $start-$end/$filesize");
            }

            $start = $c_start;
            $end = $c_end;
            $length = $end - $start + 1;

            $status = 206;
        } else {
            $status = 200;
        }

        return response()->stream(function () use ($path, $start, $end) {
            $stream = fopen($path, 'rb');
            
            if ($start > 0) {
                fseek($stream, $start);
            }

            $buffer = 1024 * 8;
            $bytesRemaining = $end - $start + 1;

            while (!feof($stream) && $bytesRemaining > 0) {
                $bytesToRead = min($buffer, $bytesRemaining);
                echo fread($stream, $bytesToRead);
                flush();
                $bytesRemaining -= $bytesToRead;
            }

            fclose($stream);
        }, $status, [
            'Content-Type' => 'video/mp4',
            'Content-Length' => $length,
            'Content-Range' => "bytes $start-$end/$filesize",
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }

    /**
     * 🛠️ HELPER: Converts a video file to an MP3.
     * (This is your existing logic, slightly cleaned up for robustness)
     */
    private function convertToMp3($videoPath)
    {
        $audioDirRelativePath = implode(DIRECTORY_SEPARATOR, ['app', 'private', 'public', 'audio']);
        $audioDir = storage_path($audioDirRelativePath) . DIRECTORY_SEPARATOR;
        if (!is_dir($audioDir)) {
            mkdir($audioDir, 0755, true);
        }

        $mp3Filename = pathinfo($videoPath, PATHINFO_FILENAME) . '.mp3';
        $fullMp3Path = $audioDir . $mp3Filename;

        $command = "ffmpeg -y -i " . escapeshellarg($videoPath) . " -vn -ar 44100 -ac 2 -b:a 192k " . escapeshellarg($fullMp3Path) . " 2>&1";

        exec($command, $output, $returnCode);

        if ($returnCode !== 0 || !file_exists($fullMp3Path)) {
            throw new Exception("FFmpeg conversion failed: " . implode("\n", $output));
        }

        return $fullMp3Path;
    }

    /**
     * 🛠️ HELPER: Sends an MP3 file to the Flask API for song recognition.
     * (This is your existing logic, unchanged)
     */
    private function sendToFlaskApi($mp3Path, $mp3Filename)
    {
        $flaskUrl = 'http://localhost:5000/recognize';

        $response = Http::timeout(300)->attach(
            'audio_file',
            file_get_contents($mp3Path),
            $mp3Filename
        )->post($flaskUrl, [
                    'mode' => 'multiple',
                    'segment_duration' => 20,
                    'min_confidence' => 100,
                    'overlap' => 3
                ]);

        if ($response->failed()) {
            throw new Exception('Flask API request failed: ' . $response->body());
        }

        return $response->json();
    }

    public function show($id)
    {
        // This is the correct way to find a record by its primary key
        $job = VideoProcessingJob::find($id);

        if (!$job) {
            return response()->json(['message' => 'Job not found'], 404);
        }

        // ✅ FIX: Calculate duration for completed jobs
        $duration = null;
        if ($job->status === 'completed' && $job->filename) {
            $videoPath = storage_path('app/private/public/videos/' . $job->filename);
            if (file_exists($videoPath)) {
                try {
                    $getID3 = new \getID3;
                    $fileInfo = $getID3->analyze($videoPath);
                    $duration = $fileInfo['playtime_seconds'] ?? 0;
                } catch (\Exception $e) {
                    Log::warning("Failed to get duration for job {$id}: " . $e->getMessage());
                }
            }
        }

        // Convert job to array and add duration fields
        $jobData = $job->toArray();
        $jobData['duration'] = $duration;
        $jobData['total_duration'] = $duration;

        return response()->json($jobData);
    }

    /**
     * FINALIZE JOB - Creates file and cuesheet records (NOT items)
     * This runs automatically when processing completes
     */
    public function finalizeJob($jobId)
    {
        try {
            $job = VideoProcessingJob::findOrFail($jobId);

            if ($job->status !== 'completed') {
                return response()->json(['error' => 'Job is not yet complete.'], 409);
            }

            $videoPath = storage_path('app/private/public/videos/' . $job->filename);
            
            if (!file_exists($videoPath)) {
                throw new \Exception("Video file not found for finalization: " . $videoPath);
            }

            $getID3 = new \getID3;
            $fileInfo = $getID3->analyze($videoPath);

            // Extract file ID from filename (TRXF_xxx)
            $fileId = pathinfo($job->filename, PATHINFO_FILENAME);
            
            $fileDuration = $fileInfo['playtime_seconds'] ?? 0;
            $fileSizeInMb = round(($fileInfo['filesize'] ?? filesize($videoPath)) / 1048576, 2);
            $fileFormat = $fileInfo['fileformat'] ?? pathinfo($videoPath, PATHINFO_EXTENSION);
            $fileUrl = route('video.stream', ['filename' => $job->filename]);

            // Get original filename from column
            $originalFilename = $job->original_filename ?? $job->filename;

            // Check if file record exists
            $existingFile = CalaTrxFile::where('szfileid', $fileId)->first();
            
            if ($existingFile) {
                Log::info("File record already exists for szfileid: {$fileId}");
                $trxFile = $existingFile;
            } else {
                // ✅ FIX: Store duration as numeric (seconds), not date
                $trxFile = CalaTrxFile::create([
                    'szfileid' => $fileId,
                    'szfilename' => $originalFilename,
                    'szurl' => $fileUrl,
                    'szformat' => $fileFormat,
                    'dtmduration' => now()->format('Y-m-d'),        // This stays as date (metadata)
                    'decsizemb' => $fileSizeInMb,
                    'szdescription' => 'File processed from job: ' . $jobId,
                    'dtmtotalduration' => $fileDuration,            // ✅ Store as numeric seconds
                    'szstatus' => 'completed',
                    'bactive' => \DB::raw('TRUE'),
                    'szcreatedby' => 'system',
                    'szupdateby' => 'system',
                    'dtmcreated' => now()->format('Y-m-d'),
                    'dtmupdated' => now()->format('Y-m-d'),
                ]);
            }

            // Update job with szfileid
            if (!$job->szfileid) {
                $job->update(['szfileid' => $fileId]);
                Log::info("Updated job {$jobId} with szfileid: {$fileId}");
            }

            // Parse results and extract songs
            $resultsData = is_string($job->results) ? json_decode($job->results, true) : ($job->results ?? []);
            
            if (is_null($resultsData)) {
                $resultsData = [];
            }

            // Remove progress key
            if (isset($resultsData['progress'])) {
                unset($resultsData['progress']);
            }

            // Extract songs
            $recognizedSongs = $resultsData['results'] ?? $resultsData ?? [];
            
            if (is_array($recognizedSongs)) {
                $recognizedSongs = array_filter($recognizedSongs, function($item) {
                    return is_array($item) && isset($item['song']);
                });
                $recognizedSongs = array_values($recognizedSongs);
            }
            
            $totalSongs = count($recognizedSongs) + count($job->lyricOnlySongs($recognizedSongs));
            Log::info("Total songs recognized: {$totalSongs}");

            // Check if cuesheet exists
            $existingCueSheet = CalaTrxCueSheet::where('szfileid', $fileId)->first();
            
            if ($existingCueSheet) {
                Log::info("Cuesheet already exists for file: {$fileId}");
                return response()->json([
                    'success' => true,
                    'message' => 'File and cue sheet already finalized.',
                    'data' => [
                        'file' => $trxFile,
                        'cue_sheet' => $existingCueSheet,
                        'total_songs_recognized' => $totalSongs
                    ]
                ]);
            }

            // Create cuesheet record
            $cueSheetId = 'CS_' . uniqid();

            // ✅ FIX: Store duration as numeric (seconds), not date
            $trxCueSheet = CalaTrxCueSheet::create([
                'szcuesheetid' => $cueSheetId,
                'szfileid' => $trxFile->szfileid,
                'dectotalsongs' => $totalSongs,
                'dtmtotalduration' => $fileDuration,  // ✅ Store as numeric seconds
                'bactive' => \DB::raw('TRUE'),
                'szcreatedby' => 'system',
                'szupdateby' => 'system',
                'dtmcreated' => now()->format('Y-m-d'),
                'dtmupdated' => now()->format('Y-m-d'),
            ]);

            return response()->json([
                'success' => true,
                'message' => 'File and cue sheet records created. Use Save All to save songs.',
                'data' => [
                    'file' => $trxFile,
                    'cue_sheet' => $trxCueSheet,
                    'total_songs_recognized' => $totalSongs
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to finalize job {$jobId}: " . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            return response()->json(['error' => 'Failed to finalize: ' . $e->getMessage()], 500);
        }
    }

    public function saveCuesheet(Request $request)
    {
        try {
            Log::info('Save Cuesheet Request:', $request->all());

            $validated = $request->validate([
                'original_job_id' => 'required',
                'selected_songs' => 'required|array',
                'total_songs' => 'required|integer',
                'detected_duration' => 'required|numeric',
                'total_duration' => 'required|numeric',
            ]);

            // Get the original job
            $originalJob = VideoProcessingJob::find($validated['original_job_id']);
            
            if (!$originalJob || !$originalJob->szfileid) {
                Log::error('Original job or szfileid not found: ' . $validated['original_job_id']);
                return response()->json([
                    'success' => false,
                    'message' => 'Original job not found or not finalized'
                ], 404);
            }

            $fileId = $originalJob->szfileid;
            
            // Get the file record
            $trxFile = CalaTrxFile::where('szfileid', $fileId)->first();
            
            if (!$trxFile) {
                return response()->json([
                    'success' => false,
                    'message' => 'File record not found'
                ], 404);
            }

            // ✅ FIX: Get original filename from the job record (not the file record)
            // This is the user-friendly display name like "my_video.mp4"
            $originalFilename = $originalJob->original_filename ?? $originalJob->filename;
            
            Log::info("Original filename from job: {$originalFilename}");
            
            // Add "(Saved)" before the extension for display purposes
            $filenameParts = pathinfo($originalFilename);
            $savedFilename = $filenameParts['filename'] . ' (Saved)';
            if (isset($filenameParts['extension'])) {
                $savedFilename .= '.' . $filenameParts['extension'];
            }
            
            Log::info("Saved display filename: {$savedFilename}");

            // Get the cuesheet record
            $trxCueSheet = CalaTrxCueSheet::where('szfileid', $fileId)->first();
            
            if (!$trxCueSheet) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cuesheet record not found. Job may not be finalized.'
                ], 404);
            }

            Log::info("Found cuesheet: {$trxCueSheet->szcuesheetid}");

            // Delete existing items for this cuesheet
            CalaTrxCueSheetItem::where('szcuesheetid', $trxCueSheet->szcuesheetid)->delete();

            // Create cuesheet items for selected songs
            $createdItems = [];
            
            foreach ($validated['selected_songs'] as $index => $song) {
                Log::info('Processing song ' . ($index + 1) . ': ' . json_encode($song));
                
                $songTitle = $song['song'] ?? 'Unknown Title';
                $songParts = explode(' - ', $songTitle, 2);
                $artistName = count($songParts) > 1 ? trim($songParts[0]) : 'Unknown Artist';
                $actualTitle = count($songParts) > 1 ? trim($songParts[1]) : $songTitle;

                // ✅ FIX: Parse position correctly
                $position = $song['position'] ?? '0:00 - 0:00';
                $positionParts = explode(' - ', $position);
                $startTimeStr = trim($positionParts[0] ?? '0:00');
                $endTimeStr = trim($positionParts[1] ?? '0:00');

                // Convert time strings to seconds
                $startSeconds = $this->timeStringToSeconds($startTimeStr);
                $endSeconds = $this->timeStringToSeconds($endTimeStr);
                $durationSeconds = $endSeconds - $startSeconds;

                // Fingerprint scores start at 100; 0 marks a song found by its lyrics only
                $confidence = $song['confidence'] ?? 0;

                $songId = $this->generateOrLookupSongId($actualTitle, $artistName);
                $artistId = $this->generateOrLookupArtistId($artistName);
                $composerId = $this->generateOrLookupComposerId($artistName);

                try {
                    // ✅ FIX: Store times as seconds (numeric), not dates
                    $trxCueSheetItem = CalaTrxCueSheetItem::create([
                        'szcuesheetid' => $trxCueSheet->szcuesheetid,
                        'szfileid' => $trxFile->szfileid,
                        'shitem' => $index + 1,
                        'sziswc' => $song['iswc'] ?? ('ISWC_' . uniqid()),
                        'szisrc' => $song['isrc'] ?? ('ISRC_' . uniqid()),
                        'szsongid' => $songId,
                        'szsongtitle' => $actualTitle,
                        'szcomposerid' => $composerId,
                        'szcomposername' => $artistName,
                        'szartistid' => $artistId,
                        'szartistname' => $artistName,
                        'dtmstarttime' => $startSeconds,  // ✅ Store as numeric seconds
                        'dtmendtime' => $endSeconds,      // ✅ Store as numeric seconds
                        'dtmduration' => $durationSeconds, // ✅ Store as numeric seconds
                        'decconfidence' => $confidence,
                        'rn_songsong_id' => $confidence,
                    ]);

                    $createdItems[] = $trxCueSheetItem;
                    Log::info('Cuesheet item created: ' . $actualTitle . " ({$startTimeStr} - {$endTimeStr})");
                } catch (\Exception $itemException) {
                    Log::error("Failed to create item: " . $actualTitle . " - " . $itemException->getMessage());
                    throw $itemException;
                }
            }

            // ✅ FIX: Update file with correct total duration
            $trxFile->update([
                'szfilename' => $savedFilename,
                'szstatus' => 'Saved',
                'dtmtotalduration' => $validated['total_duration'], // ✅ Store total duration
                'dectotalsongs' => count($createdItems),
                'szupdateby' => 'system',
                'dtmupdated' => now()->format('Y-m-d')
            ]);

            // Update cuesheet with accurate counts
            $trxCueSheet->update([
                'dectotalsongs' => count($createdItems),
                'dtmtotalduration' => $validated['total_duration'], // ✅ Store total duration
                'szupdateby' => 'system',
                'dtmupdated' => now()->format('Y-m-d')
            ]);

            Log::info('Save complete. Items created: ' . count($createdItems));

            return response()->json([
                'success' => true,
                'message' => 'Cuesheet saved successfully',
                'cuesheet_id' => $trxCueSheet->szcuesheetid,
                'file_id' => $fileId,
                'items_created' => count($createdItems)
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error("Validation failed: " . json_encode($e->errors()));
            return response()->json([
                'success' => false,
                'message' => 'Validation failed: ' . json_encode($e->errors())
            ], 422);
        } catch (\Exception $e) {
            Log::error("Failed to save cuesheet: " . $e->getMessage());
            Log::error("Stack trace: " . $e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to save cuesheet: ' . $e->getMessage()
            ], 500);
        }
    }

    private function generateOrLookupSongId($title, $artist)
    {
        // First, try to find existing song in CALA_MDM_SONGS table
        // This is a placeholder - implement according to your database structure

        // For now, generate a unique ID
        return 'SONG_' . md5($title . $artist);
    }

    /**
     * Helper method to generate or lookup artist ID
     */
    private function generateOrLookupArtistId($artistName)
    {
        // First, try to find existing artist in your artist table
        // This is a placeholder - implement according to your database structure

        // For now, generate a unique ID
        return 'ART_' . md5($artistName);
    }

    /**
     * Helper method to generate or lookup composer ID
     */
    private function generateOrLookupComposerId($composerName)
    {
        // First, try to find existing composer in your composer table
        // This is a placeholder - implement according to your database structure

        // For now, generate a unique ID
        return 'COMP_' . md5($composerName);
    }

    /**
     * Helper method to convert time string (MM:SS or M:SS) to seconds
     */
    private function timeStringToSeconds($timeString)   
    {
        $parts = explode(':', $timeString);
        $seconds = 0;

        if (count($parts) == 2) {
            // MM:SS or M:SS format
            $seconds = (int) $parts[0] * 60 + (int) $parts[1];
        } elseif (count($parts) == 3) {
            // HH:MM:SS format
            $seconds = (int) $parts[0] * 3600 + (int) $parts[1] * 60 + (int) $parts[2];
        }

        return $seconds;
    }

    /**
     * Helper method to format seconds to MM:SS format (matching Flask output)
     * This ensures consistency between original detection and saved results
     */
    private function formatTimePosition($seconds)
    {
        if (is_null($seconds) || $seconds < 0) {
            return '0:00';
        }
        
        $seconds = (int) $seconds;
        $minutes = floor($seconds / 60);
        $remainingSeconds = $seconds % 60;
        
        // Format as M:SS (no leading zero on minutes, matching Flask format)
        return sprintf('%d:%02d', $minutes, $remainingSeconds);
    }

    /**
     * Helper method to convert seconds to time format (HH:MM:SS)
     */
    private function secondsToTime($seconds)
    {
        if (is_null($seconds) || $seconds < 0) {
            return '00:00:00';
        }
        
        $hours = floor($seconds / 3600);
        $minutes = floor(($seconds % 3600) / 60);
        $remainingSeconds = $seconds % 60;

        return sprintf('%02d:%02d:%02d', $hours, $minutes, $remainingSeconds);
    }

    public function showDetail($szcuesheetid, $shitem)
    {
        $item = CalaTrxCueSheetItem::where([
            ['szcuesheetid', $szcuesheetid],
            ['shitem', $shitem]
        ])->first();

        if (!$item) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        return response()->json([
            'song_title' => $item->szsongtitle,
            'artist_name' => $item->szartistname,
            'composer_name' => $item->szcomposername,
            // Add more fields if needed
        ]);
    }

    // Add this method to VideoController.php
    public function getProgress($jobId)
    {
        try {
            $job = VideoProcessingJob::find($jobId);
            
            if (!$job) {
                return response()->json([
                    'status' => 'not_found',
                    'message' => 'Job not found',
                    'percentage' => 0
                ], 404);
            }
            
            if ($job->status === 'queued') {
                return response()->json([
                    'status' => 'queued',
                    'message' => 'Waiting in queue',
                    'percentage' => 0,
                    'videos_ahead' => $job->videosAhead()
                ]);
            }

            $results = $job->results;
            
            if (is_string($results)) {
                $results = json_decode($results, true) ?? [];
            } elseif (is_null($results)) {
                $results = [];
            }
            
            $progressData = $results['progress'] ?? null;
            
            if ($progressData) {
                return response()->json([
                    'status' => $job->status,
                    'progress' => $progressData['percentage'] ?? 0,
                    'message' => $progressData['message'] ?? '',
                    'timestamp' => $progressData['timestamp'] ?? now()->toIso8601String()
                ]);
            }
            
            $progressKey = "job_progress_{$jobId}";
            $progress = Cache::get($progressKey);
            
            if ($progress) {
                return response()->json($progress);
            }
            
            return response()->json([
                'message' => ucfirst($job->status),
                'percentage' => $job->status === 'completed' ? 100 : 
                            ($job->status === 'processing' ? 50 : 0),
                'status' => $job->status
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to get progress for job {$jobId}: " . $e->getMessage());
            return response()->json([
                'error' => 'Failed to get progress',
                'message' => $e->getMessage(),
                'percentage' => 0,
                'status' => 'error'
            ], 500);
        }
    }


    // Optional: Receive progress updates from Flask
    public function updateProgressFromFlask(Request $request, $jobId)
    {
        $progressKey = "job_progress_{$jobId}";
        
        $progressData = [
            'message' => $request->input('message'),
            'percentage' => $request->input('percentage'),
            'details' => $request->input('details', []),
            'timestamp' => now()->toIso8601String()
        ];
        
        Cache::put($progressKey, $progressData, now()->addMinutes(30));
        
        // Also update job record
        $job = VideoProcessingJob::find($jobId);
        if ($job) {
            $currentData = is_string($job->results) ? json_decode($job->results, true) : ($job->results ?? []);
            $currentData['progress'] = $progressData;
            $job->update(['results' => $currentData]);
        }
        
        return response()->json(['success' => true]);
    }

    public function cancelJob($jobId)
    {
        try {
            $job = VideoProcessingJob::find($jobId);
            
            if (!$job) {
                return response()->json([
                    'success' => false,
                    'message' => 'Job not found'
                ], 404);
            }
            
            if (!in_array($job->status, ['queued', 'processing', 'downloading', 'uploading'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot cancel a job that is not active'
                ], 400);
            }
            
            $job->update(['status' => 'cancelled']);
            $job->removeFromQueue();
            Cache::forget("job_progress_{$jobId}");
            
            return response()->json([
                'success' => true,
                'message' => 'Job cancelled successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to cancel job {$jobId}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel job: ' . $e->getMessage()
            ], 500);
        }
    }

    // Add these methods to your VideoController.php

    public function loadCuesheet($cuesheetId)
    {
        try {
            $cuesheet = CalaTrxCueSheet::where('szcuesheetid', $cuesheetId)->first();
            
            if (!$cuesheet) {
                return response()->json(['error' => 'Cuesheet not found'], 404);
            }

            $file = CalaTrxFile::where('szfileid', $cuesheet->szfileid)->first();
            
            if (!$file) {
                return response()->json(['error' => 'File not found'], 404);
            }

            $items = CalaTrxCueSheetItem::where('szcuesheetid', $cuesheetId)
                ->orderBy('shitem')
                ->get();

            $results = [];
            
            foreach ($items as $item) {
                // ✅ FIX: Convert stored seconds back to MM:SS format (not HH:MM:SS)
                $startTime = $this->formatTimePosition($item->dtmstarttime);
                $endTime = $this->formatTimePosition($item->dtmendtime);
                
                $results[] = [
                    'song' => $item->szartistname . ' - ' . $item->szsongtitle,
                    'artist' => $item->szartistname,
                    'position' => $startTime . ' - ' . $endTime, // ✅ Properly formatted as MM:SS
                    'confidence' => $item->decconfidence ?? $item->rn_songsong_id,
                    'szcuesheetid' => $item->szcuesheetid,
                    'shitem' => $item->shitem
                ];
            }

            // ✅ FIX: Find the original job to get the disk filename
            // For saved cuesheets, we need to find the ORIGINAL job (not the saved one)
            $job = VideoProcessingJob::where('szfileid', $file->szfileid)
                ->where('source', '!=', 'saved')  // Exclude saved records
                ->first();
            
            $diskFilename = null;
            
            if ($job) {
                $diskFilename = $job->filename; // This is TRXF_xxx.mp4
                Log::info("Found original job for cuesheet, disk filename: {$diskFilename}");
            } else {
                // Fallback: try to reconstruct from szfileid
                $diskFilename = $file->szfileid . '.mp4';
                Log::warning("No original job found for {$file->szfileid}, using fallback: {$diskFilename}");
            }

            $videoPath = storage_path('app/private/public/videos/' . $diskFilename);
            $duration = 0;
            
            Log::info("Checking video path: {$videoPath}");
            Log::info("Video file exists: " . (file_exists($videoPath) ? 'YES' : 'NO'));
            
            if (file_exists($videoPath)) {
                $getID3 = new \getID3;
                $fileInfo = $getID3->analyze($videoPath);
                $duration = $fileInfo['playtime_seconds'] ?? 0;
                Log::info("Video duration from file: {$duration}");
            } else {
                Log::warning("Video file not found at: {$videoPath}");
                // Try to get duration from database if file doesn't exist
                $duration = $file->dtmtotalduration ?? 0;
                Log::info("Using duration from database: {$duration}");
            }

            $videoUrl = route('video.stream', ['filename' => $diskFilename]);
            Log::info("Generated video URL: {$videoUrl}");

            return response()->json([
                'lyric_results' => $job?->lyric_results,
                'filename' => $file->szfilename,  // Display name (with "Saved")
                'disk_filename' => $diskFilename, // Actual disk filename for streaming
                'results' => $results,
                'duration' => $duration,
                'video_url' => $videoUrl,
                'start_time' => $file->dtmcreated,
                'total_duration' => $file->dtmtotalduration ?? $duration,
                'video_exists' => file_exists($videoPath)  // ✅ Add flag to check existence
            ]);

        } catch (\Exception $e) {
            Log::error("Failed to load cuesheet: " . $e->getMessage());
            return response()->json(['error' => 'Failed to load cuesheet'], 500);
        }
    }

    public function deleteVideo($jobId)
    {
        try {
            $job = VideoProcessingJob::find($jobId);
            
            if (!$job) {
                return response()->json([
                    'success' => false, 
                    'message' => 'Job not found'
                ], 404);
            }
            
            // If job has szfileid, soft delete the related records
            if ($job->szfileid) {
                // Soft delete file record
                CalaTrxFile::where('szfileid', $job->szfileid)->update([
                    'bactive' => \DB::raw('FALSE'),
                    'szupdateby' => 'system',
                    'dtmupdated' => now()->format('Y-m-d')
                ]);
                
                // Soft delete cuesheet records
                CalaTrxCueSheet::where('szfileid', $job->szfileid)->update([
                    'bactive' => \DB::raw('FALSE'),
                    'szupdateby' => 'system',
                    'dtmupdated' => now()->format('Y-m-d')
                ]);
                
                Log::info("Soft deleted records for szfileid: {$job->szfileid}");
            }
            
            // Delete the job record from video_processing_jobs
            $job->delete();
            
            return response()->json([
                'success' => true, 
                'message' => 'Video deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to delete video {$jobId}: " . $e->getMessage());
            return response()->json([
                'success' => false, 
                'message' => 'Failed to delete: ' . $e->getMessage()
            ], 500);
        }
    }

    public function deleteCuesheet($cuesheetId)
    {
        try {
            // Find the cuesheet
            $cuesheet = CalaTrxCueSheet::where('szcuesheetid', $cuesheetId)->first();
            
            if (!$cuesheet) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cuesheet not found'
                ], 404);
            }
            
            // Delete associated cuesheet items (hard delete - table has no bactive column)
            CalaTrxCueSheetItem::where('szcuesheetid', $cuesheetId)->delete();
            
            // Soft delete the cuesheet
            $cuesheet->update([
                'bactive' => \DB::raw('FALSE'),
                'szupdateby' => 'system',
                'dtmupdated' => now()->format('Y-m-d')
            ]);
            
            Log::info("Deleted cuesheet items and soft-deleted cuesheet: {$cuesheetId}");
            
            return response()->json([
                'success' => true,
                'message' => 'Saved cuesheet deleted successfully'
            ]);
            
        } catch (\Exception $e) {
            Log::error("Failed to delete cuesheet {$cuesheetId}: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete cuesheet: ' . $e->getMessage()
            ], 500);
        }
    }

    private function updateProgress($percentage, $message)
    {
        $progressKey = "job_progress_{$this->jobRecord->id}";
        
        $progressData = [
            'message' => $message,
            'percentage' => $percentage,
            'timestamp' => now()->toIso8601String()
        ];
        
        Cache::put($progressKey, $progressData, now()->addMinutes(30));
        
        // FIXED: Check if results is already an array
        $currentData = $this->jobRecord->results;
        
        if (is_string($currentData)) {
            $currentData = json_decode($currentData, true) ?? [];
        } elseif (!is_array($currentData)) {
            $currentData = [];
        }
        
        $currentData['progress'] = $progressData;
        $this->jobRecord->update(['results' => $currentData]);
    }
}