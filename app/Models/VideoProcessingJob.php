<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class VideoProcessingJob extends Model
{
    use HasFactory;

    protected $table = 'video_processing_jobs';

    protected $fillable = [
        'filename',
        'source',
        'url',
        'status',
        'job_id',
        'results',
        'lyric_results',
        'szfileid',
        'original_filename' 
    ];

    protected $casts = [
        'results' => 'json',
        'lyric_results' => 'json'
    ];

    /**
     * Songs found by their lyrics that fingerprinting did not find at about the same time.
     * The dashboard applies the same rule (isSameDetection in dashboard.blade.php).
     */
    public function lyricOnlySongs(array $fingerprintSongs): array
    {
        $seconds = fn ($time) => array_reduce(explode(':', trim($time)), fn ($total, $part) => $total * 60 + (int) $part, 0);
        $range = fn ($song) => array_map($seconds, explode(' - ', $song['position'] ?? '0:00 - 0:00'));

        return array_values(array_filter($this->lyric_results['results'] ?? [], function ($lyric) use ($fingerprintSongs, $range) {
            [$start, $end] = $range($lyric);

            foreach ($fingerprintSongs as $song) {
                [$from, $to] = $range($song);
                $sameTitle = in_array($song['song'], [$lyric['song'], ...$lyric['versions']], true);
                if ($sameTitle && $from <= $end + 30 && $start <= $to + 30) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * Put the job in the queue and remember its queue ID, which determines its place in line.
     */
    public function enqueue(object $job): void
    {
        $queueId = app(Dispatcher::class)->dispatch($job);

        if (is_numeric($queueId)) {
            $this->update(['job_id' => $queueId]);
        }
    }

    /**
     * Number of videos that are processed before this one, including the one being processed now.
     * Null when the job is not waiting or its place is unknown.
     */
    public function videosAhead(): ?int
    {
        if ($this->status !== 'queued' || !$this->job_id || !$queue = $this->queueTable()) {
            return null;
        }

        return $queue->where('id', '<', (int) $this->job_id)->count();
    }

    /**
     * Take a waiting job out of the queue, so that it no longer counts for the videos behind it.
     */
    public function removeFromQueue(): void
    {
        if ($this->job_id && $queue = $this->queueTable()) {
            $queue->where('id', (int) $this->job_id)->whereNull('reserved_at')->delete();
        }
    }

    private function queueTable(): ?Builder
    {
        $config = config('queue.connections.' . config('queue.default'));

        return $config['driver'] === 'database'
            ? DB::connection($config['connection'] ?? null)->table($config['table'])->where('queue', $config['queue'])
            : null;
    }

    // Add relationship to CalaTrxFile
    public function file()
    {
        return $this->belongsTo(CalaTrxFile::class, 'szfileid', 'szfileid');
    }
}