<?php

/**
 * Cleanup Script for Stuck Jobs
 * Save this as: cleanup-stuck-jobs.php in your project root
 * Run with: php cleanup-stuck-jobs.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Models\VideoProcessingJob;
use Illuminate\Support\Facades\Cache;

echo "===========================================\n";
echo "  Stuck Jobs Cleanup Utility\n";
echo "===========================================\n\n";

// Find all stuck jobs
$stuckJobs = VideoProcessingJob::whereIn('status', [
    'processing', 
    'downloading', 
    'uploading',
    'queued'
])
->where('updated_at', '<', now()->subMinutes(10)) // Stuck for more than 10 minutes
->get();

if ($stuckJobs->isEmpty()) {
    echo "✅ No stuck jobs found! Everything looks good.\n\n";
    exit(0);
}

echo "Found {$stuckJobs->count()} stuck job(s):\n\n";

foreach ($stuckJobs as $job) {
    $stuckDuration = now()->diffInMinutes($job->updated_at);
    echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
    echo "Job ID:       {$job->id}\n";
    echo "Filename:     {$job->filename}\n";
    echo "Status:       {$job->status}\n";
    echo "Source:       {$job->source}\n";
    echo "Updated:      {$job->updated_at->diffForHumans()}\n";
    echo "Stuck for:    {$stuckDuration} minutes\n";
    
    // Update to failed
    $job->update(['status' => 'failed']);
    
    // Clear cache
    Cache::forget("job_progress_{$job->id}");
    
    echo "✅ Marked as FAILED and cleared cache\n";
}

echo "\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "✅ Cleanup complete! {$stuckJobs->count()} job(s) fixed.\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n\n";

// Show summary of all jobs
echo "Current Job Status Summary:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

$statusSummary = VideoProcessingJob::selectRaw('status, COUNT(*) as count')
    ->groupBy('status')
    ->get();

foreach ($statusSummary as $summary) {
    $icon = match($summary->status) {
        'completed' => '✅',
        'failed' => '❌',
        'cancelled' => '🚫',
        'processing' => '⏳',
        'downloading' => '⬇️',
        'uploading' => '⬆️',
        'queued' => '📋',
        default => '❓'
    };
    
    echo sprintf("%-15s %s %d\n", $summary->status, $icon, $summary->count);
}

echo "\n";
exit(0);