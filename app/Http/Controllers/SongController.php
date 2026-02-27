<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Models\CalaMdmSong;

class SongController extends Controller
{
    private $pythonApiUrl = 'http://127.0.0.1:5000';
    
    /**
     * Show the upload form
     */
    public function showUploadForm()
    {
        return view('songs.upload');
    }
    
    /**
     * Upload a song to the database
     */
    public function uploadSong(Request $request)
    {
        $request->validate([
            'audio_file' => 'required|file|mimes:mp3,wav,m4a,flac|max:102400', // 100MB max
            'song_title' => 'required|string|max:255',
            'artist' => 'nullable|string|max:255',
        ]);
        
        try {
            $audioFile = $request->file('audio_file');
            
            // Call Python API to add song
            $response = Http::timeout(300) // 5 minute timeout for large files
                ->attach(
                    'audio_file',
                    file_get_contents($audioFile->getRealPath()),
                    $audioFile->getClientOriginalName()
                )
                ->post($this->pythonApiUrl . '/add_song', [
                    'song_title' => $request->song_title,
                    'artist' => $request->artist ?? '',
                ]);
            
            if ($response->successful()) {
                $data = $response->json();
                $message = $data['message'] . " ({$data['fingerprints_count']} fingerprints generated)";
                
                // Return JSON for AJAX requests
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => true,
                        'message' => $message,
                        'data' => $data
                    ]);
                }
                
                // Return redirect for regular form submissions
                return redirect()
                    ->route('songs.upload')
                    ->with('success', $message);
            } else {
                $errorMessage = 'Failed to add song: ' . $response->body();
                
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'error' => $errorMessage
                    ], 400);
                }
                
                return redirect()
                    ->back()
                    ->withInput()
                    ->with('error', $errorMessage);
            }
            
        } catch (Exception $e) {
            $errorMessage = 'Error: ' . $e->getMessage();
            
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'error' => $errorMessage
                ], 500);
            }
            
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $errorMessage);
        }
    }
    
    /**
     * List all songs in the database with dark theme
     */
    public function listSongs()
    {
        try {
            // Allow selectable page sizes via `per_page` query parameter
            $allowed = [50, 100, 250, 500];
            $perPage = (int) request()->query('per_page', 50);
            if (!in_array($perPage, $allowed)) {
                $perPage = 50;
            }

            // Get ALL songs ordered by title with requested page size
            // Note: PostgreSQL requires explicit boolean comparison
            $songs = CalaMdmSong::whereRaw('bactive = true')
                ->orderBy('szsongtitle', 'asc')
                ->paginate($perPage)
                ->appends(['per_page' => $perPage]);

            // Debug: Log the count
            \Log::info('Songs query executed. per_page=' . $perPage . ' Total songs: ' . $songs->total());

            // If this is an AJAX/JSON request, return JSON payload for client-side pagination
            if (request()->expectsJson() || request()->ajax()) {
                $items = collect($songs->items())->map(function ($s) {
                    return [
                        'szsongid' => $s->szsongid,
                        'szsongtitle' => $s->szsongtitle,
                        'szcomposerid' => $s->szcomposerid,
                        'szperformerid' => $s->szperformerid,
                        'bactive' => (bool) ($s->bactive ?? false),
                        'dtmcreated' => $s->dtmcreated ? $s->dtmcreated->timestamp : null,
                    ];
                })->values();

                return response()->json([
                    'items' => $items,
                    'meta' => [
                        'current_page' => $songs->currentPage(),
                        'last_page' => $songs->lastPage(),
                        'per_page' => $songs->perPage(),
                        'total' => $songs->total(),
                        'first_item' => $songs->firstItem(),
                        'last_item' => $songs->lastItem(),
                        'prev_page_url' => $songs->previousPageUrl(),
                        'next_page_url' => $songs->nextPageUrl(),
                    ],
                ]);
            }

            return view('songs.list', compact('songs'));
        } catch (Exception $e) {
            // Log the error for debugging
            \Log::error('Failed to load songs list: ' . $e->getMessage());
            \Log::error($e->getTraceAsString());

            // Return view with empty collection and error message
            $songs = new \Illuminate\Pagination\LengthAwarePaginator([], 0, 50);
            return view('songs.list', compact('songs'))->with('error', 'Failed to load songs: ' . $e->getMessage());
        }
    }
    
    /**
     * List all songs in the database
     */
    public function index()
    {
        try {
            // Get songs from database with fingerprint counts
            $songs = DB::table('cala_mdm_songs as s')
                ->leftJoin('CALA_MDM_FINGERPRINTS as f', 's.szsongid', '=', 'f.szSongID')
                ->select(
                    's.szsongid',
                    's.szsongtitle',
                    's.created_at',
                    DB::raw('COUNT(f."intHash") as fingerprint_count')
                )
                ->groupBy('s.szsongid', 's.szsongtitle', 's.created_at')
                ->orderBy('s.created_at', 'desc')
                ->paginate(20);
                
            return view('songs.index', compact('songs'));
        } catch (Exception $e) {
            return back()->with('error', 'Failed to load songs: ' . $e->getMessage());
        }
    }
    
    /**
     * Delete a song from the database (soft delete by setting bactive to false)
     */
    public function deleteSong($songId)
    {
        try {
            $song = CalaMdmSong::where('szsongid', $songId)->first();
            
            if (!$song) {
                if (request()->expectsJson() || request()->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Song not found'
                    ], 404);
                }
                return redirect()->back()->with('error', 'Song not found');
            }
            
            // Soft delete by setting bactive to false
            $song->bactive = false;
            $song->save();
            
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Song deleted successfully'
                ]);
            }
                
            return redirect()
                ->route('songs.index')
                ->with('success', 'Song deleted successfully');
                
        } catch (Exception $e) {
            \Log::error('Failed to delete song: ' . $e->getMessage());
            
            if (request()->expectsJson() || request()->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to delete song: ' . $e->getMessage()
                ], 500);
            }
            
            return redirect()
                ->back()
                ->with('error', 'Failed to delete song: ' . $e->getMessage());
        }
    }
}