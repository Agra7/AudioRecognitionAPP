<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Lyrics - {{ $song->szsongtitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

@php
    $lyric = $song->lyric;
    $inputClass = 'w-full bg-gray-700 text-white px-4 py-2 rounded-lg border border-gray-600';
@endphp

<body class="min-h-screen bg-gray-900 p-8">
    <div class="max-w-4xl mx-auto flex flex-col gap-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h1 class="text-3xl font-bold text-white mb-1">{{ $song->szsongtitle }}</h1>
                <p class="text-gray-400">Reference lyrics used to compare with the lyrics heard in a video</p>
            </div>
            <a href="{{ route('songs.list') }}" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium whitespace-nowrap">Back to Songs</a>
        </div>

        @if (session('success'))
            <div class="bg-green-800 text-white px-4 py-3 rounded-lg">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="bg-red-800 text-white px-4 py-3 rounded-lg">{{ $errors->first() }}</div>
        @endif

        <div class="bg-gray-800 rounded-lg p-6 flex flex-col gap-3">
            <div class="flex items-center gap-4">
                <input type="file" id="lyricsFile" accept=".docx,.txt,.lrc" class="hidden">
                <button type="button" id="fileBtn" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg font-medium whitespace-nowrap">Upload Lyrics</button>
                <p class="text-gray-400 text-sm">Lyrics file from the publisher (.docx, .txt, .lrc)</p>
            </div>
            <p id="fileNote" class="text-gray-300 text-sm" role="status"></p>
        </div>

        <div class="bg-gray-800 rounded-lg p-6 flex flex-col gap-3">
            <p class="text-gray-400 text-sm">No file from the publisher? Search online instead.</p>
            <div class="flex flex-col md:flex-row gap-3">
                <input type="text" id="searchTitle" value="{{ $title }}" placeholder="Title" aria-label="Title" class="{{ $inputClass }}">
                <input type="text" id="searchArtist" value="{{ $artist }}" placeholder="Artist" aria-label="Artist" class="{{ $inputClass }}">
                <button type="button" id="searchBtn" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg font-medium whitespace-nowrap">Find Lyrics</button>
            </div>
            <select id="candidates" aria-label="Search results" class="{{ $inputClass }} hidden"></select>
            <p id="searchNote" class="text-gray-400 text-sm"></p>
        </div>

        <form method="POST" action="{{ route('songs.lyrics.update', $song->szsongid) }}" class="bg-gray-800 rounded-lg p-6 flex flex-col gap-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="synced_lyrics" id="syncedLyrics" value="{{ old('synced_lyrics', $lyric?->szsyncedlyrics) }}">
            <input type="hidden" name="lyrics_source" id="lyricsSource" value="{{ old('lyrics_source', $lyric?->szsource) }}">

            <div class="flex items-center gap-6">
                <label class="text-gray-300 flex items-center gap-2">Language
                    <select name="language" id="language" class="bg-gray-700 text-white px-3 py-2 rounded-lg border border-gray-600">
                        @foreach (['' => 'Not set', 'id' => 'Indonesian', 'en' => 'English', 'ja' => 'Japanese'] as $code => $label)
                            <option value="{{ $code }}" @selected(old('language', $lyric?->szlanguage) == $code)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-gray-300 flex items-center gap-2">
                    <input type="checkbox" name="instrumental" id="instrumental" value="1" @checked(old('instrumental', $lyric?->binstrumental))>
                    Instrumental (no vocals)
                </label>
            </div>

            <textarea name="lyrics" id="lyrics" rows="22" aria-label="Lyrics" placeholder="Upload the lyrics file above or paste the text here" class="{{ $inputClass }}">
{{ old('lyrics', $lyric?->szlyrics) }}</textarea>
            <p class="text-gray-400 text-sm">Source: <span id="sourceText">{{ $lyric?->szsource ?? '-' }}</span></p>

            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium self-start">Save Lyrics</button>
        </form>
    </div>

    <script>
        const byId = id => document.getElementById(id);
        let results = [];

        function setSource(source) {
            byId('lyricsSource').value = source;
            byId('sourceText').textContent = source;
        }

        function applyResult(index) {
            const r = results[index];
            byId('lyrics').value = r.lyrics;
            byId('syncedLyrics').value = r.synced_lyrics || '';
            byId('language').value = r.language || '';
            byId('instrumental').checked = r.instrumental;
            setSource(r.source);
        }

        // Timestamps no longer match edited text. Corrected publisher lyrics still come from that file.
        byId('lyrics').addEventListener('input', () => {
            byId('syncedLyrics').value = '';
            if (!byId('lyrics').value.trim() || !byId('lyricsSource').value.startsWith('file:')) setSource('manual');
        });

        // Tells what was taken out of the file, and warns when it belongs to another song
        function fileNote(result, songTitle) {
            if (!result.title) return '';
            const plain = text => text.toLowerCase().replace(/[^\p{L}\p{N}]/gu, '');
            const inFile = plain(result.title), song = plain(songTitle);
            const matches = inFile.includes(song) || song.includes(inFile);
            return (matches ? '' : '⚠️ Is this the right file? The title in the file is different. ')
                + `In the file: "${result.title}", composer ${result.composer} (not saved as lyrics).`;
        }

        byId('fileBtn').addEventListener('click', () => byId('lyricsFile').click());

        byId('lyricsFile').addEventListener('change', async () => {
            const file = byId('lyricsFile').files[0];
            if (!file) return;
            const formData = new FormData();
            formData.append('lyrics_file', file);
            byId('lyricsFile').value = '';
            if (byId('lyrics').value.trim() && !confirm(`Replace the lyrics below with "${file.name}"?`)) return;

            byId('fileBtn').disabled = true;
            byId('fileNote').textContent = 'Reading file...';

            try {
                const response = await fetch('{{ route("songs.lyrics.file") }}', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
                });
                const json = await response.json();
                if (!response.ok) throw new Error(json.error || json.message || 'Could not read this file');

                byId('lyrics').value = json.lyrics;
                byId('syncedLyrics').value = json.synced_lyrics || '';
                byId('instrumental').checked = false;
                setSource(json.source);
                byId('fileNote').textContent = fileNote(json, @json($title)) + ' Check that the lyrics and language are correct, then click Save Lyrics.';
            } catch (error) {
                byId('fileNote').textContent = error.message;
            } finally {
                byId('fileBtn').disabled = false;
            }
        });

        byId('candidates').addEventListener('change', e => applyResult(Number(e.target.value)));

        byId('searchBtn').addEventListener('click', async () => {
            const title = byId('searchTitle').value.trim();
            if (!title) return;

            byId('searchBtn').disabled = true;
            byId('searchNote').textContent = 'Searching...';

            try {
                const params = new URLSearchParams({ title, artist: byId('searchArtist').value.trim() });
                const response = await fetch('{{ route("songs.lyrics.search") }}?' + params, { headers: { 'Accept': 'application/json' } });
                const json = await response.json();
                if (!response.ok) throw new Error(json.error || json.message || 'Lyrics search failed');

                results = json.results;
                byId('candidates').replaceChildren(...results.map((r, i) =>
                    new Option(`${r.title} — ${r.artist} (${Math.round(r.duration || 0)}s)`, i)));
                byId('candidates').classList.toggle('hidden', results.length === 0);

                if (results.length === 0) {
                    byId('searchNote').textContent = 'No lyrics found. Check the title and artist, or upload or paste the lyrics.';
                } else {
                    byId('searchNote').textContent = 'Check that the lyrics are correct, then click Save Lyrics.';
                    if (!byId('lyrics').value.trim() || confirm('Replace the lyrics below with the search result?')) applyResult(0);
                }
            } catch (error) {
                byId('searchNote').textContent = error.message;
            } finally {
                byId('searchBtn').disabled = false;
            }
        });
    </script>
</body>

</html>
