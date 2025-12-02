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
        <!-- <a href="{{ route('songs.index') }}" class="back-link">← Back to Song Database</a> -->
    </div>

    <div id="alertContainer"></div>

    <div class="upload-section">
        <div class="default-artist-section">
            <div class="form-group">
                <label for="defaultArtist">Default Artist (Optional)</label>
                <input type="text" id="defaultArtist">
                <div class="default-artist-note">💡 This will be applied to all songs that don't have an artist specified</div>
            </div>
        </div>

        <div class="drop-zone" id="dropZone">
            <div class="drop-zone-icon">📁</div>
            <div class="drop-zone-text">Drag & drop audio files here</div>
            <div class="drop-zone-hint">or click to browse (MP3, WAV, M4A, FLAC - Max 100MB each)</div>
        </div>
        <input type="file" id="fileInput" class="file-input" multiple accept="audio/*">

        <div id="fileListContainer" style="display: none;">
            <div class="file-list">
                <div class="file-list-header">Selected Files (<span id="fileCount">0</span>)</div>
                <div id="fileList"></div>
            </div>

            <div class="upload-actions">
                <button class="btn" id="uploadBtn" onclick="startUpload()">
                    <span id="uploadBtnText">Upload All Files</span>
                </button>
                <button class="btn" id="clearBtn" onclick="clearFiles()" style="background: #6c757d;">Clear All</button>
            </div>
        </div>
    </div>
</div>

<script>
    let selectedFiles = [];
    const maxFileSize = 100 * 1024 * 1024; // 100MB

    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const fileList = document.getElementById('fileList');
    const fileListContainer = document.getElementById('fileListContainer');
    const uploadBtn = document.getElementById('uploadBtn');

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
    });

    function handleFiles(files) {
        const validFiles = Array.from(files).filter(file => {
            if (file.size > maxFileSize) {
                showAlert(`File "${file.name}" is too large (max 100MB)`, 'error');
                return false;
            }
            return true;
        });

        validFiles.forEach(file => {
            if (!selectedFiles.find(f => f.file.name === file.name)) {
                const songTitle = file.name.replace(/\.[^/.]+$/, '');
                
                selectedFiles.push({
                    file: file,
                    songTitle: songTitle,
                    artist: '',
                    status: 'pending',
                    message: ''
                });
            }
        });

        renderFileList();
    }

    function renderFileList() {
        if (selectedFiles.length === 0) {
            fileListContainer.style.display = 'none';
            return;
        }

        fileListContainer.style.display = 'block';
        document.getElementById('fileCount').textContent = selectedFiles.length;

        fileList.innerHTML = selectedFiles.map((item, index) => {
            const statusClass = `status-${item.status}`;
            const statusText = item.status === 'pending' ? 'Ready' :
                             item.status === 'processing' ? 'Processing...' :
                             item.status === 'success' ? 'Uploaded' :
                             'Failed';
            
            const fileSize = (item.file.size / (1024 * 1024)).toFixed(2);
            const disabled = item.status !== 'pending' ? 'disabled' : '';
            
            return `
                <div class="file-item ${item.status}">
                    <div class="file-header">
                        <div class="file-basic-info">
                            <div class="file-name">📄 ${item.file.name}</div>
                            <div class="file-size">${fileSize} MB</div>
                        </div>
                        <div class="file-actions">
                            ${item.status === 'processing' ? '<span class="spinner"></span>' : ''}
                            <span class="status-badge ${statusClass}">${statusText}</span>
                            ${item.status === 'pending' ? `<button class="btn-remove" onclick="removeFile(${index})">Remove</button>` : ''}
                        </div>
                    </div>
                    
                    <div class="file-details">
                        <div class="form-group">
                            <label for="songTitle_${index}">Song Title *</label>
                            <input type="text" 
                                   id="songTitle_${index}" 
                                   value="${item.songTitle}" 
                                   onchange="updateFileInfo(${index}, 'songTitle', this.value)"
                                   ${disabled}
                                   placeholder="Enter song title">
                        </div>
                        <div class="form-group">
                            <label for="artist_${index}">Artist</label>
                            <input type="text" 
                                   id="artist_${index}" 
                                   value="${item.artist}" 
                                   onchange="updateFileInfo(${index}, 'artist', this.value)"
                                   ${disabled}
                                   placeholder="Enter artist or leave blank">
                        </div>
                    </div>
                    
                    ${item.status === 'processing' ? '<div class="progress-bar"><div class="progress-fill" style="width: 100%; animation: pulse 1.5s ease-in-out infinite;"></div></div>' : ''}
                    
                    ${item.message ? `<div class="status-message ${item.status}">${item.message}</div>` : ''}
                </div>
            `;
        }).join('');
    }

    function updateFileInfo(index, field, value) {
        selectedFiles[index][field] = value;
    }

    function removeFile(index) {
        selectedFiles.splice(index, 1);
        renderFileList();
    }

    function clearFiles() {
        if (confirm('Are you sure you want to clear all files?')) {
            selectedFiles = [];
            renderFileList();
            fileInput.value = '';
        }
    }

    async function startUpload() {
        if (selectedFiles.length === 0) return;

        const missingTitles = selectedFiles.filter(f => f.status === 'pending' && !f.songTitle.trim());
        if (missingTitles.length > 0) {
            showAlert('Please enter a song title for all files', 'error');
            return;
        }

        uploadBtn.disabled = true;
        const defaultArtist = document.getElementById('defaultArtist').value.trim();

        let successCount = 0;
        let errorCount = 0;

        for (let i = 0; i < selectedFiles.length; i++) {
            const item = selectedFiles[i];
            if (item.status !== 'pending') continue;

            item.status = 'processing';
            document.getElementById('uploadBtnText').textContent = `Uploading ${i + 1} of ${selectedFiles.filter(f => f.status === 'pending' || f.status === 'processing').length}...`;
            renderFileList();

            try {
                const formData = new FormData();
                formData.append('audio_file', item.file);
                formData.append('song_title', item.songTitle.trim());
                formData.append('artist', item.artist.trim() || defaultArtist);

                const response = await fetch('{{ route("songs.store") }}', {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json();

                if (response.ok) {
                    item.status = 'success';
                    item.message = result.message || 'Successfully uploaded!';
                    successCount++;
                } else {
                    item.status = 'error';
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

        uploadBtn.disabled = false;
        document.getElementById('uploadBtnText').textContent = 'Upload All Files';
        
        if (successCount > 0) {
            showAlert(`✅ Successfully uploaded ${successCount} song(s)!`, 'success');
        }
        if (errorCount > 0) {
            showAlert(`❌ ${errorCount} song(s) failed to upload`, 'error');
        }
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