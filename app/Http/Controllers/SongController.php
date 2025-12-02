<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Exception;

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
     * Delete a song from the database
     */
    public function deleteSong($songId)
    {
        try {
            // The foreign key cascade should handle deleting fingerprints automatically
            DB::table('cala_mdm_songs')
                ->where('szsongid', $songId)
                ->delete();
                
            return redirect()
                ->route('songs.index')
                ->with('success', 'Song deleted successfully');
                
        } catch (Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Failed to delete song: ' . $e->getMessage());
        }
    }
}