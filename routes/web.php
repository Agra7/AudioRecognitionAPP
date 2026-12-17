<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\SongController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/welcome', function () {
    return view('welcome');
});

Route::get('/single', function () {
    return view('singlePage');
});

// Microphone page: the recording goes through the dashboard to AudioAPI
Route::post('/single/recognize', [VideoController::class, 'recognizeClip'])->name('single.recognize');

Route::get('/', function () {
    return view('dashboard');
})->name('dashboard');

Route::get('/songs/upload', [SongController::class, 'showUploadForm'])->name('songs.upload');
Route::post('/songs/upload', [SongController::class, 'uploadSong'])->name('songs.store');
Route::post('/songs/youtube/info', [SongController::class, 'youtubeInfo'])->name('songs.youtube.info');
Route::post('/songs/youtube', [SongController::class, 'storeFromYouTube'])->name('songs.youtube.store');
Route::get('/songs/lyrics/search', [SongController::class, 'searchLyrics'])->name('songs.lyrics.search');
Route::post('/songs/lyrics/file', [SongController::class, 'readLyricsFile'])->name('songs.lyrics.file');
Route::get('/songs/{songId}/lyrics', [SongController::class, 'editLyrics'])->name('songs.lyrics.edit');
Route::put('/songs/{songId}/lyrics', [SongController::class, 'updateLyrics'])->name('songs.lyrics.update');
Route::get('/songs', [SongController::class, 'index'])->name('songs.index');
Route::get('/songs/list', [SongController::class, 'listSongs'])->name('songs.list');
Route::delete('/songs/delete/{songId}', [SongController::class, 'deleteSong'])->name('songs.delete');

// == VIDEO PROCESSING ROUTES ==

// Streams the video file content to the <video> tag
Route::get('/stream/{filename}', [VideoController::class, 'streamVideo'])->name('video.stream');

// NEW: Save cuesheet with selected songs
Route::post('/save-cuesheet', [VideoController::class, 'saveCuesheet'])->name('cuesheet.save');

// NEW: Load saved cuesheet
Route::get('/load-cuesheet/{cuesheetId}', [VideoController::class, 'loadCuesheet'])->name('cuesheet.load');

// add on
Route::post('/process-video', [VideoController::class, 'processVideo'])->name('video.process');

// Local-only debug routes and upload logging (routes/debug.php is gitignored)
if (app()->environment('local') && file_exists(__DIR__ . '/debug.php')) {
    require __DIR__ . '/debug.php';
}

Route::post('/process-youtube', [VideoController::class, 'processYouTube'])->name('video.process.youtube');

Route::get('/job-status/{cueSheet}', [VideoController::class, 'checkStatus']);

Route::get('/jobs/{jobId}', [VideoController::class, 'show']);
Route::post('/finalize-job/{jobId}', [VideoController::class, 'finalizeJob']);
Route::get('/cuesheet-item/{szcuesheetid}/{shitem}', [VideoController::class, 'showDetail']);

Route::post('/cancel-job/{jobId}', [VideoController::class, 'cancelJob'])->name('video.cancel');

Route::get('/get-progress/{jobId}', [VideoController::class, 'getProgress']);

Route::delete('/delete-video/{jobId}', [VideoController::class, 'deleteVideo'])->name('video.delete');
Route::delete('/delete-cuesheet/{cuesheetId}', [VideoController::class, 'deleteCuesheet'])->name('cuesheet.delete');