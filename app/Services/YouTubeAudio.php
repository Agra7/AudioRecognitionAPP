<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Reads song info from a YouTube link and downloads its audio with yt-dlp.
 */
class YouTubeAudio
{
    public const MAX_DURATION = 1200; // seconds

    /**
     * Return the canonical watch URL, or null when the link is not a YouTube video.
     */
    public static function canonicalUrl(string $url): ?string
    {
        $pattern = '~^(?:https?://)?(?:www\.|m\.|music\.)?'
            . '(?:youtu\.be/|youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/|live/))'
            . '([\w-]{11})(?![\w-])~i';

        return preg_match($pattern, trim($url), $m)
            ? 'https://www.youtube.com/watch?v=' . $m[1]
            : null;
    }

    /**
     * @return array{title: string, artist: string, duration: int, video_title: string, channel: string}
     */
    public function info(string $url): array
    {
        $output = $this->run(['--skip-download', '--dump-single-json', '--', $url], 90);
        $data = json_decode($output, true);

        if (!is_array($data)) {
            throw new RuntimeException('Could not read the video information');
        }
        if (!empty($data['is_live'])) {
            throw new RuntimeException('Live streams are not supported');
        }

        $duration = (int) ($data['duration'] ?? 0);
        if ($duration > self::MAX_DURATION) {
            throw new RuntimeException('Video is too long for a single song (max ' . (self::MAX_DURATION / 60) . ' minutes)');
        }

        $videoTitle = (string) ($data['title'] ?? '');
        $channel = (string) ($data['channel'] ?? $data['uploader'] ?? '');

        if (!empty($data['track']) && !empty($data['artist'])) {
            $title = $data['track'];
            $artist = $data['artist'];
        } else {
            [$title, $artist] = self::parseTitle($videoTitle, $channel);
        }

        return [
            'title' => $title,
            'artist' => $artist,
            'duration' => $duration,
            'video_title' => $videoTitle,
            'channel' => $channel,
        ];
    }

    /**
     * Guess [title, artist] from a video title such as "Artist - Title (Official Video)".
     */
    public static function parseTitle(string $videoTitle, string $channel = ''): array
    {
        $noise = 'official|video|audio|lyrics?|lirik|visuali[sz]er|remaster(?:ed)?|4k|hd|hq|mv|m/v|clip|klip|karaoke';
        $clean = preg_replace('~\s*[(\[][^)\]]*\b(?:' . $noise . ')\b[^)\]]*[)\]]~iu', '', $videoTitle);
        $clean = preg_replace('~\s*\|.*$~u', '', $clean);
        $clean = preg_replace('~\s+(?:official\s+)?(?:music\s+|lyrics?\s+)?(?:video|audio|mv)(?:\s+clip)?\s*$~iu', '', $clean);
        $clean = trim($clean) ?: trim($videoTitle);

        $parts = preg_split('~\s+[-–—]\s+~u', $clean, 2);
        if (count($parts) === 2 && $parts[0] !== '' && $parts[1] !== '') {
            return [trim($parts[1]), trim($parts[0])];
        }

        $artist = preg_replace('~\s*-\s*Topic$|\s*VEVO$|\s+Official$~iu', '', $channel);

        return [$clean, trim($artist)];
    }

    /**
     * Download the audio as MP3, pass its path to $callback, then always delete it.
     */
    public function withAudio(string $url, callable $callback): mixed
    {
        $dir = storage_path('app/private/tmp/youtube-audio/' . uniqid('', true));
        File::ensureDirectoryExists($dir);

        try {
            $this->run([
                '-f', 'bestaudio[ext=m4a]/bestaudio/best',
                '-x', '--audio-format', 'mp3', '--audio-quality', '0',
                '--match-filter', '!is_live & duration <= ' . self::MAX_DURATION,
                '-N', '4',
                '--ffmpeg-location', config('services.youtube.ffmpeg_path'),
                '-o', $dir . DIRECTORY_SEPARATOR . 'audio.%(ext)s',
                '--', $url,
            ], 300);

            $path = $dir . DIRECTORY_SEPARATOR . 'audio.mp3';
            if (!is_file($path)) {
                throw new RuntimeException('Audio was not downloaded (video may be too long or unavailable)');
            }

            return $callback($path);
        } finally {
            File::deleteDirectory($dir);
        }
    }

    private function run(array $arguments, int $timeout): string
    {
        $command = [config('services.youtube.yt_dlp_path'), '--no-playlist', '--no-warnings', '--no-progress', '--no-cache-dir'];
        if ($deno = config('services.youtube.deno_path')) {
            array_push($command, '--js-runtimes', 'deno:' . $deno);
        }

        // The web server (e.g. artisan serve) may not pass on the system variables
        // that yt-dlp and Deno need, so set them here
        $temp = storage_path('app/private/tmp');
        File::ensureDirectoryExists($temp);

        $env = [
            'PYTHONIOENCODING' => 'utf-8',
            'TEMP' => $temp,
            'TMP' => $temp,
            'TMPDIR' => $temp,
            'DENO_DIR' => $temp . DIRECTORY_SEPARATOR . 'deno',
        ];
        if (PHP_OS_FAMILY === 'Windows') {
            $env['SystemRoot'] = getenv('SystemRoot') ?: 'C:\\Windows';
        }

        $result = Process::timeout($timeout)
            ->env($env)
            ->run([...$command, ...$arguments]);

        if ($result->failed()) {
            \Log::error('yt-dlp failed: ' . $result->errorOutput());
            preg_match('~ERROR:\s*(.+)~', $result->errorOutput(), $m);
            throw new RuntimeException('YouTube download failed: ' . trim($m[1] ?? 'yt-dlp could not be run'));
        }

        return $result->output();
    }
}
