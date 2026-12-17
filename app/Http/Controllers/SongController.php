<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Models\CalaMdmSong;
use App\Models\CalaMdmSongLyric;
use App\Services\LyricsFile;
use App\Services\YouTubeAudio;
use Illuminate\Http\Client\Response;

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
        ] + $this->lyricRules());
        
        try {
            $audioFile = $request->file('audio_file');
            
            // Call Python API to add song
            $response = $this->sendToAddSong(
                $request,
                $audioFile->getRealPath(),
                $audioFile->getClientOriginalName()
            );
            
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
                $errorMessage = $this->addSongError($response);
                
                if ($request->expectsJson() || $request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'error' => $errorMessage
                    ], $response->status() === 409 ? 409 : 400);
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
     * Read title, artist and duration from a YouTube link
     */
    public function youtubeInfo(Request $request, YouTubeAudio $youtube)
    {
        $url = $this->validatedYouTubeUrl($request);

        try {
            set_time_limit(120);

            return response()->json(['success' => true, 'url' => $url] + $youtube->info($url));
        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        }
    }

    /**
     * Download the audio of a YouTube link and add it to the database
     */
    public function storeFromYouTube(Request $request, YouTubeAudio $youtube)
    {
        $url = $this->validatedYouTubeUrl($request);
        $request->validate([
            'song_title' => 'required|string|max:255',
            'artist' => 'nullable|string|max:255',
        ] + $this->lyricRules());

        try {
            set_time_limit(660);

            $response = $youtube->withAudio(
                $url,
                fn (string $path) => $this->sendToAddSong($request, $path, 'audio.mp3')
            );

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'error' => $this->addSongError($response),
                ], $response->status() === 409 ? 409 : 400);
            }

            $data = $response->json();

            return response()->json([
                'success' => true,
                'message' => $data['message'] . " ({$data['fingerprints_count']} fingerprints generated)",
                'data' => $data,
            ]);
        } catch (Exception $e) {
            \Log::error('Failed to add song from YouTube: ' . $e->getMessage());

            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Read the text of a lyrics file from the publisher. Nothing is saved yet.
     */
    public function readLyricsFile(Request $request, LyricsFile $reader)
    {
        $request->validate([
            'lyrics_file' => 'required|file|extensions:' . implode(',', LyricsFile::EXTENSIONS) . '|max:10240',
        ], [
            'lyrics_file.extensions' => 'Use a .docx, .txt or .lrc file. Save other formats (.doc, .pdf) as .docx first.',
            'lyrics_file.max' => 'The lyrics file is too large (max 10 MB)',
        ]);

        $file = $request->file('lyrics_file');

        try {
            $result = $reader->read($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 422);
        }

        if (mb_strlen($result['lyrics']) > 50000) {
            return response()->json([
                'success' => false,
                'error' => 'This file holds too much text for one song. Use one file per song.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'source' => 'file:' . mb_substr($file->getClientOriginalName(), 0, 200),
        ] + $result);
    }

    /**
     * Search reference lyrics through the Python API
     */
    public function searchLyrics(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'artist' => 'nullable|string|max:255',
            'duration' => 'nullable|numeric',
        ]);

        try {
            $response = Http::timeout(60)->get($this->pythonApiUrl . '/lyrics/search', array_filter($data));

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'error' => $response->json('detail') ?? 'Lyrics search failed',
                ], 502);
            }

            return response()->json(['success' => true, 'results' => $response->json('results')]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 502);
        }
    }

    /**
     * Show the lyrics editor for one song
     */
    public function editLyrics($songId)
    {
        $song = CalaMdmSong::with('lyric')->active()->findOrFail($songId);

        // Titles are stored as "Artist - Title"; split them again for the lyrics search
        $artist = $song->szcomposerid ?? '';
        $title = $artist !== '' && str_starts_with($song->szsongtitle, $artist . ' - ')
            ? substr($song->szsongtitle, strlen($artist) + 3)
            : $song->szsongtitle;

        return view('songs.lyrics', compact('song', 'title', 'artist'));
    }

    /**
     * Save the lyrics of one song. Empty lyrics remove the record.
     */
    public function updateLyrics(Request $request, $songId)
    {
        $request->validate($this->lyricRules());
        $song = CalaMdmSong::active()->findOrFail($songId);

        $instrumental = $request->boolean('instrumental');
        $lyrics = trim((string) $request->input('lyrics'));

        if ($lyrics === '' && !$instrumental) {
            CalaMdmSongLyric::where('szsongid', $song->szsongid)->delete();

            return redirect()->route('songs.lyrics.edit', $song->szsongid)->with('success', 'Lyrics removed');
        }

        CalaMdmSongLyric::upsert([[
            'szsongid' => $song->szsongid,
            'szlyrics' => $instrumental ? null : $lyrics,
            'szsyncedlyrics' => $instrumental ? null : ($request->input('synced_lyrics') ?: null),
            'szlanguage' => $instrumental ? null : ($request->input('language') ?: null),
            'binstrumental' => DB::raw($instrumental ? 'TRUE' : 'FALSE'), // PostgreSQL rejects 0/1
            'szsource' => $request->input('lyrics_source') ?: 'manual',
        ]], ['szsongid']);

        return redirect()->route('songs.lyrics.edit', $song->szsongid)->with('success', 'Lyrics saved');
    }

    private function lyricRules(): array
    {
        return [
            'lyrics' => 'nullable|string|max:50000',
            'synced_lyrics' => 'nullable|string|max:100000',
            'language' => 'nullable|string|max:10',
            'instrumental' => 'nullable|boolean',
            'lyrics_source' => 'nullable|string|max:255',
            'allow_duplicate' => 'nullable|boolean',
        ];
    }

    private function validatedYouTubeUrl(Request $request): string
    {
        $request->validate([
            'url' => ['required', 'string', function ($attribute, $value, $fail) {
                if (!is_string($value) || !YouTubeAudio::canonicalUrl($value)) {
                    $fail('Invalid YouTube link');
                }
            }],
        ]);

        return YouTubeAudio::canonicalUrl($request->input('url'));
    }

    /**
     * Send an audio file with its title and lyrics to the Python API
     */
    private function sendToAddSong(Request $request, string $path, string $filename): Response
    {
        return Http::timeout(300) // 5 minute timeout for large files
            ->attach('audio_file', file_get_contents($path), $filename)
            ->post($this->pythonApiUrl . '/add_song', [
                'song_title' => $request->input('song_title'),
                'artist' => $request->input('artist') ?? '',
                'lyrics' => $request->input('lyrics') ?? '',
                'synced_lyrics' => $request->input('synced_lyrics') ?? '',
                'language' => $request->input('language') ?? '',
                'instrumental' => $request->boolean('instrumental') ? 'true' : 'false',
                'lyrics_source' => $request->input('lyrics_source') ?? '',
                'allow_duplicate' => $request->boolean('allow_duplicate') ? 'true' : 'false',
            ]);
    }

    private function addSongError(Response $response): string
    {
        $detail = $response->json('detail');

        return 'Failed to add song: ' . (is_string($detail) ? $detail : $response->body());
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
            $songs = CalaMdmSong::with('lyric:szsongid')
                ->whereRaw('bactive = true')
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
                        'has_lyrics' => $s->lyric !== null,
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
            CalaMdmSong::where('szsongid', $song->szsongid)->update(['bactive' => DB::raw('FALSE')]);
            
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