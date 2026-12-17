<!DOCTYPE html>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Upload Songs</title>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background: #f5f5f5;
        padding: 20px;
    }
    .container {
        max-width: 900px;
        margin: 0 auto;
    }
    .header {
        background: white;
        padding: 30px;
        border-radius: 10px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    h1 {
        color: #333;
        margin-bottom: 10px;
    }
    .back-link {
        color: #667eea;
        text-decoration: none;
        font-size: 14px;
    }
    .back-link:hover {
        text-decoration: underline;
    }
    .upload-section {
        background: white;
        padding: 30px;
        border-radius: 10px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    .drop-zone {
        border: 3px dashed #667eea;
        border-radius: 10px;
        padding: 60px 20px;
        text-align: center;
        background: #f8f9ff;
        cursor: pointer;
        transition: all 0.3s;
        margin-bottom: 20px;
    }
    .drop-zone.dragover {
        background: #e8ebff;
        border-color: #764ba2;
        transform: scale(1.02);
    }
    .drop-zone-icon {
        font-size: 48px;
        margin-bottom: 15px;
    }
    .drop-zone-text {
        color: #666;
        font-size: 16px;
        margin-bottom: 10px;
    }
    .drop-zone-hint {
        color: #999;
        font-size: 14px;
    }
    .file-input {
        display: none;
    }
    .btn {
        display: inline-block;
        padding: 12px 24px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s;
        font-size: 14px;
    }
    .btn:hover:not(:disabled) {
        transform: translateY(-2px);
    }
    .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    .file-list {
        margin-top: 30px;
    }
    .file-list-header {
        font-weight: 600;
        color: #333;
        margin-bottom: 15px;
        font-size: 16px;
    }
    .file-item {
        background: #f9f9f9;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 15px;
        border: 2px solid transparent;
        transition: border-color 0.3s;
    }
    .file-item.processing {
        border-color: #f57c00;
    }
    .file-item.success {
        border-color: #2e7d32;
    }
    .file-item.error {
        border-color: #c62828;
    }
    .file-header {
        display: flex;
        justify-content: space-between;
        align-items: start;
        margin-bottom: 15px;
    }
    .file-basic-info {
        flex: 1;
    }
    .file-name {
        font-weight: 500;
        color: #333;
        margin-bottom: 5px;
        font-size: 14px;
    }
    .file-size {
        color: #999;
        font-size: 12px;
    }
    .file-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .status-badge {
        padding: 4px 12px;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 500;
    }
    .status-pending {
        background: #e3f2fd;
        color: #1976d2;
    }
    .status-processing {
        background: #fff3e0;
        color: #f57c00;
    }
    .status-success {
        background: #e8f5e9;
        color: #2e7d32;
    }
    .status-error {
        background: #ffebee;
        color: #c62828;
    }
    .btn-remove {
        background: #dc3545;
        color: white;
        border: none;
        padding: 6px 12px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
    }
    .btn-remove:hover {
        background: #c82333;
    }
    .file-details {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
    }
    .form-group {
        margin-bottom: 0;
    }
    .form-group.full-width {
        grid-column: 1 / -1;
    }
    label {
        display: block;
        margin-bottom: 6px;
        font-weight: 500;
        color: #555;
        font-size: 13px;
    }
    input[type="text"] {
        width: 100%;
        padding: 10px;
        border: 2px solid #e0e0e0;
        border-radius: 6px;
        font-size: 14px;
        transition: border-color 0.3s;
    }
    input[type="text"]:focus {
        outline: none;
        border-color: #667eea;
    }
    input[type="text"]:disabled {
        background: #f5f5f5;
        cursor: not-allowed;
    }
    textarea {
        width: 100%;
        padding: 10px;
        border: 2px solid #e0e0e0;
        border-radius: 6px;
        font: inherit;
        font-size: 14px;
        line-height: 1.5;
        resize: vertical;
    }
    textarea:focus {
        outline: none;
        border-color: #667eea;
    }
    textarea:disabled {
        background: #f5f5f5;
    }
    .youtube-section {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
    }
    .youtube-section .btn {
        white-space: nowrap;
    }
    .lyrics-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-bottom: 6px;
    }
    .lyrics-toolbar label {
        margin-bottom: 0;
    }
    .lyrics-toolbar select {
        padding: 5px 8px;
        border: 1px solid #ccc;
        border-radius: 6px;
        font-size: 12px;
        max-width: 260px;
    }
    .checkbox {
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .btn-small {
        background: #667eea;
        color: white;
        border: none;
        padding: 6px 12px;
        border-radius: 6px;
        cursor: pointer;
        font-size: 12px;
    }
    .btn-small:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    .btn-secondary {
        background: white;
        color: #667eea;
        border: 1px solid #667eea;
        padding: 5px 11px;
    }
    .default-artist-section {
        background: #f8f9ff;
        padding: 20px;
        border-radius: 8px;
        margin-bottom: 20px;
        border-left: 4px solid #667eea;
    }
    .default-artist-note {
        color: #666;
        font-size: 12px;
        margin-top: 5px;
    }
    .progress-bar {
        width: 100%;
        height: 6px;
        background: #e0e0e0;
        border-radius: 3px;
        overflow: hidden;
        margin-top: 10px;
    }
    .progress-fill {
        height: 100%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        transition: width 0.3s;
    }
    .upload-actions {
        display: flex;
        gap: 10px;
        margin-top: 20px;
        padding-top: 20px;
        border-top: 2px solid #f0f0f0;
    }
    .alert {
        padding: 15px 20px;
        margin-bottom: 20px;
        border-radius: 8px;
        background: white;
    }
    .alert-success {
        border-left: 4px solid #28a745;
        color: #155724;
        background: #d4edda;
    }
    .alert-error {
        border-left: 4px solid #dc3545;
        color: #721c24;
        background: #f8d7da;
    }
    .spinner {
        display: inline-block;
        width: 14px;
        height: 14px;
        border: 2px solid #f3f3f3;
        border-top: 2px solid #f57c00;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .status-message {
        margin-top: 10px;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 13px;
    }
    .status-message.success {
        background: #e8f5e9;
        color: #2e7d32;
    }
    .status-message.error {
        background: #ffebee;
        color: #c62828;
    }
    @media (max-width: 768px) {
        .file-details {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="container">
    <div class="header">
        <h1>🎵 Upload Songs</h1>
        <a href="{{ route('songs.list') }}" class="back-link">← Back to Song Database</a>
    </div>

    <div id="alertContainer"></div>

    <input type="file" id="lyricsFileInput" class="file-input" accept=".docx,.txt,.lrc">

    <div class="upload-section">
        <div class="default-artist-section">
            <div class="form-group">
                <label for="defaultArtist">Default Artist (Optional)</label>
                <input type="text" id="defaultArtist">
                <div class="default-artist-note">💡 This will be applied to all songs that don't have an artist specified</div>
            </div>
        </div>

        <label for="youtubeUrl">YouTube Link</label>
        <div class="youtube-section">
            <input type="text" id="youtubeUrl" placeholder="https://www.youtube.com/watch?v=...">
            <button class="btn" id="youtubeBtn" type="button">Add Link</button>
        </div>

        <div class="drop-zone" id="dropZone">
            <div class="drop-zone-icon">📁</div>
            <div class="drop-zone-text">Drag & drop audio files here</div>
            <div class="drop-zone-hint">or click to browse (MP3, WAV, M4A, FLAC - Max 100MB each)</div>
        </div>
        <input type="file" id="fileInput" class="file-input" multiple accept="audio/*">

        <div id="fileListContainer" style="display: none;">
            <div class="file-list">
                <div class="file-list-header">Selected Songs (<span id="fileCount">0</span>)</div>
                <div id="fileList"></div>
            </div>

            <div class="upload-actions">
                <button class="btn" id="uploadBtn" onclick="startUpload()">
                    <span id="uploadBtnText">Add All Songs</span>
                </button>
                <button class="btn" id="clearBtn" onclick="clearFiles()" style="background: #6c757d;">Clear All</button>
            </div>
        </div>
    </div>
</div>

<script>
    let items = [];
    let nextId = 1;
    let busy = false;
    const maxFileSize = 100 * 1024 * 1024; // 100MB
    const csrfToken = '{{ csrf_token() }}';

    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const fileListContainer = document.getElementById('fileListContainer');
    const uploadBtn = document.getElementById('uploadBtn');
    const youtubeUrl = document.getElementById('youtubeUrl');
    const youtubeBtn = document.getElementById('youtubeBtn');
    const lyricsFileInput = document.getElementById('lyricsFileInput');
    let lyricsFileItemId = null;

    function esc(value) {
        return String(value ?? '').replace(/[&<>"']/g, c => (
            {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]
        ));
    }

    function getItem(id) {
        return items.find(i => i.id === id);
    }

    // Click to browse
    dropZone.addEventListener('click', () => fileInput.click());

    // Drag and drop events
    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('dragover');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('dragover');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('dragover');
        handleFiles(e.dataTransfer.files);
    });

    // File input change
    fileInput.addEventListener('change', (e) => {
        handleFiles(e.target.files);
        fileInput.value = '';
    });

    lyricsFileInput.addEventListener('change', () => {
        const file = lyricsFileInput.files[0];
        if (file) readLyricsFile(lyricsFileItemId, file);
        lyricsFileInput.value = '';
    });

    youtubeBtn.addEventListener('click', addYouTube);
    youtubeUrl.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') addYouTube();
    });

    function newItem(data) {
        return {
            id: nextId++,
            file: null,
            url: null,
            name: '',
            detail: '',
            duration: null,
            songTitle: '',
            artist: '',
            lyrics: '',
            syncedLyrics: '',
            language: '',
            instrumental: false,
            lyricsSource: '',
            candidates: [],
            lyricsNote: '',
            searching: false,
            readingFile: false,
            duplicate: false,
            status: 'pending',
            message: '',
            ...data
        };
    }

    function handleFiles(files) {
        Array.from(files).forEach(file => {
            if (/\.(docx?|txt|lrc|pdf|rtf)$/i.test(file.name)) {
                showAlert(`"${file.name}" is not an audio file. Add the song first, then click "Upload Lyrics" on that song.`, 'error');
                return;
            }
            if (file.size > maxFileSize) {
                showAlert(`File "${file.name}" is too large (max 100MB)`, 'error');
                return;
            }
            if (items.find(i => i.file && i.file.name === file.name)) return;

            items.push(newItem({
                file: file,
                name: '📄 ' + file.name,
                detail: (file.size / (1024 * 1024)).toFixed(2) + ' MB',
                songTitle: file.name.replace(/\.[^/.]+$/, '')
            }));
        });

        renderFileList();
    }

    async function postJson(url, data) {
        const response = await fetch(url, {
            method: 'POST',
            body: JSON.stringify(data),
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        });
        return { response, result: await response.json() };
    }

    async function addYouTube() {
        const url = youtubeUrl.value.trim();
        if (!url || youtubeBtn.disabled) return;

        youtubeBtn.disabled = true;
        youtubeBtn.textContent = 'Reading link...';

        try {
            const { response, result } = await postJson('{{ route("songs.youtube.info") }}', { url });
            if (!response.ok) {
                showAlert(result.error || result.message || 'Could not read this link', 'error');
                return;
            }
            if (items.find(i => i.url === result.url)) {
                showAlert('This video is already in the list', 'error');
                return;
            }

            const minutes = Math.floor(result.duration / 60);
            const seconds = String(result.duration % 60).padStart(2, '0');
            const item = newItem({
                url: result.url,
                name: '▶️ ' + result.video_title,
                detail: `${result.channel} · ${minutes}:${seconds}`,
                duration: result.duration,
                songTitle: result.title,
                artist: result.artist
            });
            items.push(item);
            youtubeUrl.value = '';
            renderFileList();
        } catch (error) {
            showAlert('Network error: ' + error.message, 'error');
        } finally {
            youtubeBtn.disabled = false;
            youtubeBtn.textContent = 'Add Link';
        }
    }

    function pickLyricsFile(id) {
        lyricsFileItemId = id;
        lyricsFileInput.click();
    }

    // Tells what was taken out of the file, and warns when it belongs to another song
    function fileNote(result, songTitle) {
        if (!result.title) return '';
        const plain = text => text.toLowerCase().replace(/[^\p{L}\p{N}]/gu, '');
        const inFile = plain(result.title), song = plain(songTitle);
        const matches = inFile.includes(song) || song.includes(inFile);
        return (matches ? '' : '⚠️ Is this the right file? The title in the file is different. ')
            + `In the file: "${result.title}", composer ${result.composer} (not saved as lyrics).`;
    }

    async function readLyricsFile(id, file) {
        const item = getItem(id);
        if (!item || item.readingFile) return;
        if (item.lyrics.trim() && !confirm(`Replace the current lyrics with "${file.name}"?`)) return;

        item.readingFile = true;
        item.lyricsNote = 'Reading file...';
        renderFileList();

        try {
            const formData = new FormData();
            formData.append('lyrics_file', file);
            const response = await fetch('{{ route("songs.lyrics.file") }}', {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (!response.ok) {
                item.lyricsNote = result.error || result.message || 'Could not read this file';
            } else {
                item.lyrics = result.lyrics;
                item.syncedLyrics = result.synced_lyrics || '';
                item.language = '';
                item.instrumental = false;
                item.lyricsSource = result.source;
                item.lyricsNote = fileNote(result, item.songTitle);
            }
        } catch (error) {
            item.lyricsNote = 'Network error: ' + error.message;
        }

        item.readingFile = false;
        renderFileList();
    }

    async function findLyrics(id) {
        const item = getItem(id);
        if (!item || item.searching) return;
        if (!item.songTitle.trim()) {
            showAlert('Enter a song title first', 'error');
            return;
        }

        item.searching = true;
        item.lyricsNote = 'Searching lyrics...';
        renderFileList();

        try {
            const params = new URLSearchParams({
                title: item.songTitle.trim(),
                artist: item.artist.trim() || document.getElementById('defaultArtist').value.trim()
            });
            if (item.duration) params.set('duration', item.duration);

            const response = await fetch('{{ route("songs.lyrics.search") }}?' + params, {
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json();

            if (!response.ok) {
                item.lyricsNote = result.error || result.message || 'Lyrics search failed';
            } else if (result.results.length === 0) {
                item.lyricsNote = 'No lyrics found. Check the title and artist, or upload or paste the lyrics.';
            } else {
                item.candidates = result.results;
                item.lyricsNote = '';
                // Never overwrite lyrics from a file or typed by the user
                if (!item.lyrics.trim() || item.lyricsSource.startsWith('lrclib:')) {
                    applyCandidate(item, 0);
                } else {
                    item.lyricsNote = 'Your lyrics were kept. To use a search result instead, choose it from the list.';
                }
            }
        } catch (error) {
            item.lyricsNote = 'Network error: ' + error.message;
        }

        item.searching = false;
        renderFileList();
    }

    function applyCandidate(item, index) {
        const c = item.candidates[index];
        if (!c) return;
        item.lyrics = c.lyrics;
        item.syncedLyrics = c.synced_lyrics || '';
        item.language = c.language || '';
        item.instrumental = c.instrumental;
        item.lyricsSource = c.source;
    }

    function chooseCandidate(id, index) {
        const item = getItem(id);
        if (index !== '') {
            applyCandidate(item, Number(index));
            item.lyricsNote = '';
        }
        renderFileList();
    }

    function editLyrics(id, value) {
        const item = getItem(id);
        item.lyrics = value;
        // Timestamps no longer match edited text. Corrected publisher lyrics still come from that file.
        item.syncedLyrics = '';
        if (!value.trim() || !item.lyricsSource.startsWith('file:')) item.lyricsSource = '';
    }

    function setInstrumental(id, checked) {
        getItem(id).instrumental = checked;
        renderFileList();
    }

    function languageOptions(selected) {
        const languages = { '': 'Auto', id: 'Indonesian', en: 'English', ja: 'Japanese' };
        return Object.entries(languages).map(([code, label]) =>
            `<option value="${code}" ${code === selected ? 'selected' : ''}>${label}</option>`
        ).join('');
    }

    function renderLyrics(item, disabled) {
        const working = item.searching || item.readingFile;
        const onlyCurrent = item.candidates.length === 1 && item.candidates[0].source === item.lyricsSource;
        const candidates = item.candidates.length > 0 && !onlyCurrent ? `
            <select onchange="chooseCandidate(${item.id}, this.value)" ${disabled}>
                <option value="">Search results (${item.candidates.length})</option>
                ${item.candidates.map((c, i) => `
                    <option value="${i}" ${c.source === item.lyricsSource ? 'selected' : ''}>
                        ${esc(c.title)} — ${esc(c.artist)} (${Math.round(c.duration || 0)}s)
                    </option>`).join('')}
            </select>` : '';

        return `
            <div class="form-group full-width">
                <div class="lyrics-toolbar">
                    <label for="lyrics_${item.id}">Lyrics</label>
                    <button type="button" class="btn-small" onclick="pickLyricsFile(${item.id})"
                            ${disabled || (working ? 'disabled' : '')}>
                        ${item.readingFile ? 'Reading...' : 'Upload Lyrics'}
                    </button>
                    <button type="button" class="btn-small btn-secondary" onclick="findLyrics(${item.id})"
                            title="Use this when the publisher did not provide lyrics"
                            ${disabled || (working ? 'disabled' : '')}>
                        ${item.searching ? 'Searching...' : 'Find Lyrics'}
                    </button>
                    ${candidates}
                    <select onchange="getItem(${item.id}).language = this.value" title="Lyrics language" ${disabled}>
                        ${languageOptions(item.language)}
                    </select>
                    <label class="checkbox">
                        <input type="checkbox" onchange="setInstrumental(${item.id}, this.checked)"
                               ${item.instrumental ? 'checked' : ''} ${disabled}>
                        Instrumental
                    </label>
                </div>
                <textarea id="lyrics_${item.id}" rows="8"
                          oninput="editLyrics(${item.id}, this.value)"
                          ${disabled || (item.instrumental ? 'disabled' : '')}
                          placeholder="Upload lyrics file (.docx, .txt, .lrc) or paste the text here.">${'\n' + esc(item.lyrics)}</textarea>
                ${item.lyricsNote ? `<div class="file-size">${esc(item.lyricsNote)}</div>` : ''}
                ${item.lyricsSource ? `<div class="file-size">Source: ${esc(item.lyricsSource)}. Please check that the lyrics are correct.</div>` : ''}
            </div>`;
    }

    function renderFileList() {
        if (items.length === 0) {
            fileListContainer.style.display = 'none';
            return;
        }

        fileListContainer.style.display = 'block';
        document.getElementById('fileCount').textContent = items.length;

        const statusTexts = { pending: 'Ready', processing: 'Processing...', success: 'Uploaded', error: 'Failed' };

        fileList.innerHTML = items.map(item => {
            const disabled = ['processing', 'success'].includes(item.status) ? 'disabled' : '';

            return `
                <div class="file-item ${item.status}">
                    <div class="file-header">
                        <div class="file-basic-info">
                            <div class="file-name">${esc(item.name)}</div>
                            <div class="file-size">${esc(item.detail)}</div>
                        </div>
                        <div class="file-actions">
                            ${item.status === 'processing' ? '<span class="spinner"></span>' : ''}
                            <span class="status-badge status-${item.status}">${statusTexts[item.status]}</span>
                            ${item.duplicate ? `<button class="btn-small" onclick="addAnyway(${item.id})">Add Anyway</button>` : ''}
                            ${!disabled ? `<button class="btn-remove" onclick="removeItem(${item.id})">Remove</button>` : ''}
                        </div>
                    </div>

                    <div class="file-details">
                        <div class="form-group">
                            <label for="songTitle_${item.id}">Song Title *</label>
                            <input type="text"
                                   id="songTitle_${item.id}"
                                   value="${esc(item.songTitle)}"
                                   oninput="getItem(${item.id}).songTitle = this.value"
                                   ${disabled}
                                   placeholder="Enter song title">
                        </div>
                        <div class="form-group">
                            <label for="artist_${item.id}">Artist</label>
                            <input type="text"
                                   id="artist_${item.id}"
                                   value="${esc(item.artist)}"
                                   oninput="getItem(${item.id}).artist = this.value"
                                   ${disabled}
                                   placeholder="Enter artist or leave blank">
                        </div>
                        ${item.status === 'success' ? '' : renderLyrics(item, disabled)}
                    </div>

                    ${item.status === 'processing' ? '<div class="progress-bar"><div class="progress-fill" style="width: 100%;"></div></div>' : ''}

                    ${item.message ? `<div class="status-message ${item.status}">${esc(item.message)}</div>` : ''}
                </div>
            `;
        }).join('');
    }

    function removeItem(id) {
        items = items.filter(i => i.id !== id);
        renderFileList();
    }

    function clearFiles() {
        if (busy) return;
        if (confirm('Are you sure you want to clear all songs?')) {
            items = [];
            renderFileList();
        }
    }

    async function addAnyway(id) {
        if (busy) return;
        await uploadItems([getItem(id)], true);
    }

    async function startUpload() {
        // Failed songs are retried, duplicates need "Add Anyway"
        const queue = items.filter(i => ['pending', 'error'].includes(i.status) && !i.duplicate);
        if (busy || queue.length === 0) return;

        if (queue.some(i => i.readingFile)) {
            showAlert('A lyrics file is still being read. Try again in a moment.', 'error');
            return;
        }

        if (queue.some(i => !i.songTitle.trim())) {
            showAlert('Please enter a song title for all songs', 'error');
            return;
        }

        await uploadItems(queue, false);
    }

    async function uploadItems(queue, allowDuplicate) {
        busy = true;
        uploadBtn.disabled = true;

        let successCount = 0;
        let errorCount = 0;

        for (const [position, item] of queue.entries()) {
            item.status = 'processing';
            item.message = '';
            item.duplicate = false;
            document.getElementById('uploadBtnText').textContent = `Adding ${position + 1} of ${queue.length}...`;
            renderFileList();

            try {
                const { response, result } = await sendItem(item, allowDuplicate);

                if (response.ok) {
                    item.status = 'success';
                    item.message = (result.message || 'Successfully added!')
                        + (result.data?.lyrics_saved ? ' Lyrics saved.' : ' No lyrics saved.');
                    successCount++;
                } else {
                    item.status = 'error';
                    item.duplicate = response.status === 409;
                    item.message = result.error || result.message || 'Upload failed';
                    errorCount++;
                }
            } catch (error) {
                item.status = 'error';
                item.message = 'Network error: ' + error.message;
                errorCount++;
            }

            renderFileList();
        }

        busy = false;
        uploadBtn.disabled = false;
        document.getElementById('uploadBtnText').textContent = 'Add All Songs';

        if (successCount > 0) {
            showAlert(`✅ Successfully added ${successCount} song(s)!`, 'success');
        }
        if (errorCount > 0) {
            showAlert(`❌ ${errorCount} song(s) failed`, 'error');
        }
    }

    async function sendItem(item, allowDuplicate) {
        const fields = {
            song_title: item.songTitle.trim(),
            artist: item.artist.trim() || document.getElementById('defaultArtist').value.trim(),
            lyrics: item.instrumental ? '' : item.lyrics,
            synced_lyrics: item.instrumental ? '' : item.syncedLyrics,
            language: item.language,
            instrumental: item.instrumental ? 1 : 0,
            lyrics_source: item.lyricsSource,
            allow_duplicate: allowDuplicate ? 1 : 0
        };

        if (item.url) {
            return postJson('{{ route("songs.youtube.store") }}', { url: item.url, ...fields });
        }

        const formData = new FormData();
        formData.append('audio_file', item.file);
        Object.entries(fields).forEach(([key, value]) => formData.append(key, value));

        const response = await fetch('{{ route("songs.store") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Accept': 'application/json'
            }
        });
        return { response, result: await response.json() };
    }

    function showAlert(message, type) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        alertDiv.textContent = message;

        const container = document.getElementById('alertContainer');
        container.appendChild(alertDiv);

        setTimeout(() => alertDiv.remove(), 5000);
    }
</script>
