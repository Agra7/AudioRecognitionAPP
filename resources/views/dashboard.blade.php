<!DOCTYPE html>
<html>

<head>
    <link href="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.css" rel="stylesheet" />
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Video Processing App</title>
    <style>
        .drag-area {
            border: 2px dashed #ccc;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            transition: all 0.3s ease;
            cursor: pointer;
            position: relative;
        }

        #songResults::-webkit-scrollbar {
            width: 8px;
        }

        #songResults::-webkit-scrollbar-track {
            background: #374151;
            /* gray-700 */
            border-radius: 4px;
        }

        #songResults::-webkit-scrollbar-thumb {
            background: #6B7280;
            /* gray-500 */
            border-radius: 4px;
        }

        #songResults::-webkit-scrollbar-thumb:hover {
            background: #9CA3AF;
            /* gray-400 */
        }

        .drag-area.active {
            border-color: #3b82f6;
            background-color: rgba(59, 130, 246, 0.05);
        }

        .drag-area .icon {
            font-size: 50px;
            color: #6b7280;
        }

        .drag-area .header {
            font-size: 20px;
            font-weight: 500;
            color: #6b7280;
            margin: 10px 0;
        }

        .drag-area .support {
            color: #6b7280;
            font-size: 14px;
            margin: 5px 0;
        }

        .drag-area.hidden {
            display: none;
        }

        .video-container {
            position: relative;
            width: 100%;
            height: 100%;
        }

        #videoPlayer {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .video-loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 10;
        }

        .video-loading-spinner {
            border: 4px solid #374151;
            border-top: 4px solid #3b82f6;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
        }

        .video-loading-overlay.hidden {
            display: none !important;
            opacity: 0 !important;
            visibility: hidden !important;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Sorting button styles */
        .sort-btn {
            background: transparent;
            border: none;
            padding: 0;
            margin: 0;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            color: inherit;
            font: inherit;
            line-height: 1;
            text-transform: uppercase;
        }

        .sort-arrow {
            display: inline-block;
            width: 1rem;
            text-align: center;
            line-height: 1;
            font-size: 0.9em;
        }

        .sort-arrow-left {
            display: inline-block;
            width: 1rem;
            text-align: center;
            line-height: 1;
            font-size: 0.9em;
            margin-right: 0.15rem;
        }
    </style>
</head>

<body class="flex h-full w-auto min-h-screen">
    <script src="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.js"></script>
    <div class="flex-col flex w-full bg-gray-900 p-8 gap-4">
        <div class="flex items-start mb-6">
            <h1 class="text-white text-base mr-8 py-2">URL</h1>
            <!-- One link per field; + adds a field for the next link -->
            <div id="urlList" class="flex flex-col gap-2 w-1/2">
                <div class="flex items-center gap-2">
                    <input type="url" id="url"
                        class="url-input bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-white dark:border-gray-600 dark:placeholder-black dark:text-black dark:focus:ring-blue-500 dark:focus:border-blue-500"
                        placeholder="YouTube URL" />
                    <button type="button" id="addUrlBtn" title="Add another link"
                        class="shrink-0 w-10 h-10 text-xl leading-none text-white bg-gray-700 hover:bg-gray-600 rounded-lg">+</button>
                </div>
            </div>
            <div class="flex pl-8">
                <button type="button" id="processUrlBtn"
                    class="text-white bg-gradient-to-r from-blue-500 via-blue-600 to-blue-700 hover:bg-gradient-to-br focus:ring-4 focus:outline-none focus:ring-blue-300 dark:focus:ring-blue-800 font-medium rounded-lg text-sm px-5 py-2.5 text-center me-2">Process</button>
                <button type="button" id="cancelBtn"
                    class="text-white bg-gradient-to-r from-red-500 via-red-600 to-red-700 hover:bg-gradient-to-br focus:ring-4 focus:outline-none focus:ring-red-300 dark:focus:ring-red-800 font-medium rounded-lg text-sm px-5 py-2.5 text-center me-2">Cancel</button>
            </div>
        </div>

        <!-- Detection options: used for both YouTube links and uploaded files -->
        <div class="flex flex-wrap items-center gap-x-8 gap-y-3 mb-2 text-sm text-gray-300">
            <label class="flex items-center gap-2 cursor-pointer">
                <input type="checkbox" id="detectLyrics" checked class="bg-gray-900 border-gray-600 rounded focus:ring-blue-600">
                Detect lyrics
            </label>
            <label class="flex items-center gap-2">
                Song language
                <select id="lyricsLanguage" class="bg-gray-800 border border-gray-600 text-white text-sm rounded-lg py-1.5">
                    <option value="id">Indonesian</option>
                    <option value="en">English</option>
                    <option value="both">Indonesian + English (slower)</option>
                </select>
            </label>
            <label class="flex items-center gap-2 cursor-pointer"
                title="For videos where people talk over the music. Takes longer.">
                <input type="checkbox" id="removeDialog" class="bg-gray-900 border-gray-600 rounded focus:ring-blue-600">
                Remove dialogue first (slower)
            </label>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 w-full">
            <div class="col-span-1 aspect-video bg-black rounded-lg overflow-hidden">
                <div id="dragArea" class="drag-area w-full h-full">
                    <span class="icon">📁</span>
                    <header class="header">Drag & Drop MP4 Videos</header>
                    <span class="support">or</span>
                    <button type="button" id="browseBtn"
                        class="text-white bg-blue-700 hover:bg-blue-800 font-medium rounded-lg text-sm px-5 py-2.5">Browse
                        Files</button>
                    <input type="file" id="fileInput" hidden accept="video/mp4" multiple>
                </div>
                <div id="video-container" class="aspect-video bg-black rounded-lg hidden relative">
                    <!-- Loading overlay -->
                    <div id="videoLoadingOverlay" class="video-loading-overlay hidden">
                        <div class="video-loading-spinner"></div>
                        <p class="text-white mt-4">Loading video...</p>
                    </div>
                    
                    <div class="flex justify-center items-center h-full">
                        <video id="main-video" class="w-full h-full object-contain" controls>
                            Your browser does not support the video tag.
                        </video>
                    </div>
                </div>
            </div>
            <div class="col-span-1 flex flex-col gap-4">
                <div id="song-results" class="max-h-[70vh] overflow-y-auto  bg-black rounded-lg p-6 space-y-4">
                    <p class="text-gray-400 text-center">Song recognition results will appear here...</p>
                </div>
                <button type="button" id="saveAllBtn"
                    class="text-white bg-blue-700 hover:bg-blue-800 font-medium rounded-lg text-sm px-5 py-2.5">Save
                    All</button>
                <div id="lyric-results" class="hidden max-h-[45vh] overflow-y-auto bg-black rounded-lg p-6 text-sm text-white"></div>
            </div>
        </div>

        <!-- RETURN / STATUS / SEARCH row placed under the video box -->
        <div class="w-full mt-2 mb-1 flex justify-between items-end">
            <div class="flex flex-col space-y-6">
                <button type="button" id="returnToUploadBtn"
                    class="text-gray-900 bg-white border border-gray-300 focus:outline-none hover:bg-gray-100 focus:ring-4 focus:ring-gray-100 font-medium rounded-lg text-base px-6 py-3 me-2 dark:bg-gray-800 dark:text-white dark:border-gray-600 dark:hover:bg-gray-700 dark:hover:border-gray-600 dark:focus:ring-gray-700">Return to Upload</button>
                <div>
                    <div class="flex items-center" aria-label="Status filter">
                        <button id="showAllBtn" class="px-6 py-1 text-sm rounded-md bg-gray-700 text-white">All</button>
                        <button id="showCompletedBtn" class="px-6 py-1 text-sm rounded-md bg-transparent text-gray-300 hover:bg-gray-800">Completed</button>
                        <button id="showSavedBtn" class="px-6 py-1 text-sm rounded-md bg-transparent text-gray-300 hover:bg-gray-800">Saved</button>
                        <button id="showFailedBtn" class="px-6 py-1 text-sm rounded-md bg-transparent text-gray-300 hover:bg-gray-800">Failed</button>
                    </div>
                </div>
            </div>

            <div class="flex self-end">
                <div class="flex items-center">
                    <h1 class="text-white text-xl mr-4 hidden md:block">Search</h1>
                    <input type="text" id="search"
                        class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-96 md:w-[36rem] p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white"
                        placeholder="Search..." />
                </div>
            </div>
        </div>

        <!-- Add job status indicator -->
        <div id="jobStatus" class="hidden p-4 bg-gray-800 rounded-lg">
            <div class="flex items-center">
                <div role="status">
                    <svg aria-hidden="true"
                        class="inline w-8 h-8 text-gray-200 animate-spin dark:text-gray-600 fill-blue-600"
                        viewBox="0 0 100 101" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M100 50.5908C100 78.2051 77.6142 100.591 50 100.591C22.3858 100.591 0 78.2051 0 50.5908C0 22.9766 22.3858 0.59082 50 0.59082C77.6142 0.59082 100 22.9766 100 50.5908ZM9.08144 50.5908C9.08144 73.1895 27.4013 91.5094 50 91.5094C72.5987 91.5094 90.9186 73.1895 90.9186 50.5908C90.9186 27.9921 72.5987 9.67226 50 9.67226C27.4013 9.67226 9.08144 27.9921 9.08144 50.5908Z"
                            fill="currentColor" />
                        <path
                            d="M93.9676 39.0409C96.393 38.4038 97.8624 35.9116 97.0079 33.5539C95.2932 28.8227 92.871 24.3692 89.8167 20.348C85.8452 15.1192 80.8826 10.7238 75.2124 7.41289C69.5422 4.10194 63.2754 1.94025 56.7698 1.05124C51.7666 0.367541 46.6976 0.446843 41.7345 1.27873C39.2613 1.69328 37.813 4.19778 38.4501 6.62326C39.0873 9.04874 41.5694 10.4717 44.0505 10.1071C47.8511 9.54855 51.7191 9.52689 55.5402 10.0491C60.8642 10.7766 65.9928 12.5457 70.6331 15.2552C75.2735 17.9648 79.3347 21.5619 82.5849 25.841C84.9175 28.9121 86.7997 32.2913 88.1811 35.8758C89.083 38.2158 91.5421 39.6781 93.9676 39.0409Z"
                            fill="currentFill" />
                    </svg>
                    <span class="sr-only">Loading...</span>
                </div>
                <div class="ml-4">
                    <p class="text-white" id="statusMessage">Processing your video...</p>
                    <p class="text-gray-400 text-sm" id="jobIdDisplay">Job ID: <span id="currentJobId"></span></p>
                </div>
            </div>
        </div>

        

        <div class="rounded-lg max-h-[60vh]">
            <div class="overflow-y-auto max-h-[60vh] rounded-lg overscroll-contain border border-gray-800">
                <table id="processedTable" class="w-full table-fixed text-sm text-left text-gray-400 border-separate border-spacing-y-3">
                <colgroup>
                    <col style="width:40%">
                    <col style="width:10%">
                    <col style="width:12%">
                    <col style="width:12%">
                    <col style="width:8%">
                    <col style="width:8%">
                    <col style="width:6%">
                    <col style="width:4%">
                </colgroup>
                <thead class="text-xs text-gray-400 uppercase bg-black">
                    <tr>
                        <th scope="col" class="px-6 py-3">File Name</th>
                        <th scope="col" class="px-6 py-3 text-center">
                            <button class="sort-btn w-full justify-center" data-sort-key="totalSongs"><span class="sort-arrow-left"></span>Total Songs <span class="sort-arrow"></span></button>
                        </th>
                        <th scope="col" class="px-6 py-3 text-center">
                            <button class="sort-btn w-full justify-center" data-sort-key="totalDuration"><span class="sort-arrow-left"></span>Total Duration <span class="sort-arrow"></span></button>
                        </th>
                        <th scope="col" class="px-6 py-3 text-center">
                            <button class="sort-btn w-full justify-center" data-sort-key="detectedDuration"><span class="sort-arrow-left"></span>Detected Duration <span class="sort-arrow"></span></button>
                        </th>
                        <th scope="col" class="px-6 py-3 text-center">
                            <button class="sort-btn w-full justify-center" data-sort-key="start"><span class="sort-arrow-left"></span>Start <span class="sort-arrow"></span></button>
                        </th>
                        <th scope="col" class="px-6 py-3 text-center">End</th>
                        <th scope="col" class="px-6 py-3 text-center">Status</th>
                        <th scope="col" class="px-6 py-3 text-center">Action</th>
                    </tr>
                </thead>
                <tbody id="resultsTableBody">
                </tbody>
                </table>
            </div>
        </div>

        <nav id="paginationControls" class="flex items-center justify-center pt-4" aria-label="Table navigation">
        </nav>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const fileInput = document.getElementById('fileInput');
            const dragArea = document.getElementById('dragArea');
            const browseBtn = document.getElementById('browseBtn');
            const mainVideo = document.getElementById('main-video');
            const songResults = document.getElementById('song-results');
            const saveAllBtn = document.getElementById('saveAllBtn');
            const resultsTableBody = document.getElementById('resultsTableBody');
            const processUrlBtn = document.getElementById('processUrlBtn');
            const cancelBtn = document.getElementById('cancelBtn');
            const urlInput = document.getElementById('url');
            const returnToUploadBtn = document.getElementById('returnToUploadBtn');
            let currentProcessData = null;
            let currentSongResults = [];
            let currentLyricSongs = []; // songs found by lyrics only
            let currentStatusFilter = 'all';

            function adjustSongResultsHeight() {
                const videoContainer = document.getElementById('video-container');
                const songResultsEl = document.getElementById('song-results');
                if (!songResultsEl) return;
                if (!videoContainer) {
                    // fallback to a reasonable max height
                    songResultsEl.style.maxHeight = '70vh';
                    return;
                }
                const rect = videoContainer.getBoundingClientRect();
                const height = rect && rect.height ? rect.height : videoContainer.clientHeight;
                if (height && height > 0) {
                    songResultsEl.style.maxHeight = Math.round(height * 0.75) + 'px';
                } else {
                    songResultsEl.style.maxHeight = '70vh';
                }
            }

            // adjust on resize so song-results follows video box height
            window.addEventListener('resize', () => {
                adjustSongResultsHeight();
            });

            // Event delegation for table buttons
            resultsTableBody.addEventListener('click', async (event) => {
                if (event.target.classList.contains('load-btn')) {
                    const row = event.target.closest('tr');
                    const jobId = row.getAttribute('data-job-id');
                    await loadDataFromDB(jobId);
                }
                else if (event.target.classList.contains('delete-btn')) {
                    const row = event.target.closest('tr');
                    if (row) {
                        const jobId = row.getAttribute('data-job-id');
                        deleteRow(row, jobId);
                    }
                }
                else if (event.target.classList.contains('cancel-btn')) {
                    const row = event.target.closest('tr');
                    if (row) {
                        const jobId = row.getAttribute('data-job-id');
                        await cancelJob(row, jobId);
                    }
                }
            });

            // Handle dropdown toggles with event delegation on the table body
            resultsTableBody.addEventListener('click', function(e) {
                // Check if clicked element or its parent is a dropdown toggle button
                const toggleButton = e.target.closest('[data-dropdown-toggle]');
                
                if (toggleButton) {
                    e.preventDefault();
                    e.stopPropagation();
                    
                    const dropdownId = toggleButton.getAttribute('data-dropdown-toggle');
                    const dropdown = document.getElementById(dropdownId);
                    
                    if (dropdown) {
                        // Close all other dropdowns
                        document.querySelectorAll('[id^="action-menu-"]').forEach(menu => {
                            if (menu.id !== dropdownId) {
                                menu.classList.add('hidden');
                            }
                        });
                        
                        // Remove Popper.js attributes that might interfere
                        dropdown.removeAttribute('data-popper-reference-hidden');
                        dropdown.removeAttribute('data-popper-escaped');
                        dropdown.removeAttribute('data-popper-placement');
                        
                        // Toggle current dropdown
                        const isHidden = dropdown.classList.contains('hidden');
                        dropdown.classList.toggle('hidden');
                        
                        // If opening, position it relative to the button
                        if (isHidden) {
                            const rect = toggleButton.getBoundingClientRect();
                            dropdown.style.position = 'absolute';
                            dropdown.style.top = `${rect.bottom + window.scrollY}px`;
                            dropdown.style.left = `${rect.left + window.scrollX - dropdown.offsetWidth + rect.width}px`;
                            dropdown.style.transform = 'none'; // Remove Popper transform
                            dropdown.style.inset = 'auto'; // Reset inset
                            dropdown.style.margin = '0'; // Reset margin
                            dropdown.style.height = 'auto'; // ADDED: Reset height
                            dropdown.style.minHeight = 'auto'; // ADDED: Reset min-height
                        }
                    }
                }
            });

            // Close any open action menus when clicking outside of them
            document.addEventListener('click', function(e) {
                // If click is inside a menu or on a toggle button, ignore
                const clickedMenu = e.target.closest('[id^="action-menu-"]');
                const clickedToggle = e.target.closest('[data-dropdown-toggle]');
                if (clickedMenu || clickedToggle) return;

                // Otherwise close all action menus
                document.querySelectorAll('[id^="action-menu-"]').forEach(menu => {
                    if (!menu.classList.contains('hidden')) menu.classList.add('hidden');
                });
            });

            browseBtn.onclick = () => {
                fileInput.click();
            };

            function loadSavedData() {
                const savedData = localStorage.getItem('videoProcessingData');
                if (savedData) {
                    const data = JSON.parse(savedData);
                    data.forEach(item => {
                        // Skip "Not Found" entries
                        if (item.status === 'Not Found') {
                            return;
                        }
                        if (item.status === 'Uploading' && item.id.toString().startsWith('temp_')) {
                            item.status = 'Upload Failed';
                            item.waitingToUpload = false;
                            updateLocalStorage(item.id, { status: 'Upload Failed', waitingToUpload: false });
                        }
                        const newRow = createTableRow(item);
                        resultsTableBody.prepend(newRow);
                    });
                }
            }

            // Clean up first, then load
            cleanupLocalStorage();
            // loadSavedData() already called earlier after cleanupLocalStorage()
            // avoid calling it twice which would duplicate saved rows in the table

            const searchInput = document.getElementById('search');
            searchInput.addEventListener('input', function () {
                const searchText = this.value.toLowerCase();
                filterTable(searchText);
            });

            function filterTable(searchText) {
                const rows = resultsTableBody.getElementsByTagName('tr');
                for (let i = 0; i < rows.length; i++) {
                    const fileNameCell = rows[i].getElementsByTagName('th')[0];
                    // status cell is index 6 in the row
                    const statusCell = rows[i].cells && rows[i].cells[6] ? rows[i].cells[6] : null;
                    let statusText = '';
                    if (statusCell) {
                        statusText = (statusCell.textContent || statusCell.innerText || '').toLowerCase();
                    }

                    if (fileNameCell) {
                        const fileName = (fileNameCell.textContent || fileNameCell.innerText || '').toLowerCase();

                        // Search match
                        const matchesSearch = !searchText || fileName.indexOf(searchText) > -1;

                        // Status match
                        let matchesStatus = true;
                        if (currentStatusFilter === 'completed') {
                            matchesStatus = statusText.indexOf('completed') > -1 || statusText.indexOf('success') > -1;
                        } else if (currentStatusFilter === 'saved') {
                            matchesStatus = statusText.indexOf('saved') > -1;
                        } else if (currentStatusFilter === 'failed') {
                            // Consider various failure-like labels
                            matchesStatus = statusText.indexOf('failed') > -1 || statusText.indexOf('error') > -1 || statusText.indexOf('not found') > -1;
                        }

                        if (matchesSearch && matchesStatus) {
                            rows[i].style.display = '';
                        } else {
                            rows[i].style.display = 'none';
                        }
                    }
                }
            }

            // Status filter helpers
            function setStatusFilter(filter) {
                currentStatusFilter = filter;

                // Update button styles
                const btnAll = document.getElementById('showAllBtn');
                const btnCompleted = document.getElementById('showCompletedBtn');
                const btnSaved = document.getElementById('showSavedBtn');
                const btnFailed = document.getElementById('showFailedBtn');

                if (btnAll && btnCompleted && btnSaved && btnFailed) {
                    // reset (use px-6 to match header spacing)
                    btnAll.className = 'px-6 py-1 text-sm rounded-md bg-transparent text-gray-300 hover:bg-gray-800';
                    btnCompleted.className = 'px-6 py-1 text-sm rounded-md bg-transparent text-gray-300 hover:bg-gray-800';
                    btnSaved.className = 'px-6 py-1 text-sm rounded-md bg-transparent text-gray-300 hover:bg-gray-800';
                    btnFailed.className = 'px-6 py-1 text-sm rounded-md bg-transparent text-gray-300 hover:bg-gray-800';

                    if (filter === 'all') btnAll.className = 'px-6 py-1 text-sm rounded-md bg-gray-700 text-white';
                    if (filter === 'completed') btnCompleted.className = 'px-6 py-1 text-sm rounded-md bg-gray-700 text-white';
                    if (filter === 'saved') btnSaved.className = 'px-6 py-1 text-sm rounded-md bg-gray-700 text-white';
                    if (filter === 'failed') btnFailed.className = 'px-6 py-1 text-sm rounded-md bg-gray-700 text-white';
                }

                // Apply combined filtering using current search value
                const searchText = (document.getElementById('search').value || '').toLowerCase();
                filterTable(searchText);
            }

            // Wire up status filter buttons
            const showAllBtn = document.getElementById('showAllBtn');
            const showCompletedBtn = document.getElementById('showCompletedBtn');
            const showSavedBtn = document.getElementById('showSavedBtn');
            const showFailedBtn = document.getElementById('showFailedBtn');

            if (showAllBtn) showAllBtn.addEventListener('click', () => setStatusFilter('all'));
            if (showCompletedBtn) showCompletedBtn.addEventListener('click', () => setStatusFilter('completed'));
            if (showSavedBtn) showSavedBtn.addEventListener('click', () => setStatusFilter('saved'));
            if (showFailedBtn) showFailedBtn.addEventListener('click', () => setStatusFilter('failed'));

            // Ensure initial filter (All) is applied
            setStatusFilter('all');

            // Sorting state for tables
            const tableSortState = {
                main: { key: null, dir: 1 },
                songs: { key: null, dir: 1 }
            };

            function clearSortArrows(containerSelector) {
                document.querySelectorAll(containerSelector + ' .sort-arrow').forEach(el => el.textContent = '');
                document.querySelectorAll(containerSelector + ' .sort-arrow-left').forEach(el => el.textContent = '');
            }

            function setArrow(containerSelector, key, dir) {
                clearSortArrows(containerSelector);
                const btn = document.querySelector(containerSelector + ` .sort-btn[data-sort-key="${key}"]`);
                if (btn) {
                    const arrow = btn.querySelector('.sort-arrow');
                    const left = btn.querySelector('.sort-arrow-left');
                    if (left) left.textContent = dir === 1 ? '▲ ' : '▼ ';
                    if (arrow) arrow.textContent = dir === 1 ? ' ▲' : ' ▼';
                }
            }

            // Helpers to parse values
            function parseNumber(value) {
                if (!value) return 0;
                const n = parseInt(value.toString().replace(/[^0-9\-]/g, ''), 10);
                return isNaN(n) ? 0 : n;
            }

            function parseDurationToSeconds(text) {
                if (!text) return 0;
                text = text.trim();
                if (text === '-' || text.toLowerCase().includes('failed') || text.toLowerCase().includes('processing')) return 0;
                return timeToSeconds(text);
            }

            function parseDateToEpoch(text) {
                if (!text) return 0;
                const d = Date.parse(text);
                if (isNaN(d)) return 0;
                return d;
            }

            // Sort main processed table
            const processedTbody = document.getElementById('resultsTableBody');
            const processedTable = document.getElementById('processedTable');
            if (processedTable) {
                processedTable.querySelector('thead').addEventListener('click', (e) => {
                    const btn = e.target.closest('.sort-btn');
                    if (!btn) return;
                    const key = btn.getAttribute('data-sort-key');
                    if (!key) return;
                    // toggle dir
                    if (tableSortState.main.key === key) tableSortState.main.dir *= -1; else { tableSortState.main.key = key; tableSortState.main.dir = 1; }
                    sortProcessedTable(key, tableSortState.main.dir);
                    setArrow('#processedTable', key, tableSortState.main.dir);
                });
            }

            function sortProcessedTable(key, dir) {
                if (!processedTbody) return;
                const rows = Array.from(processedTbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    let va, vb;
                    if (key === 'totalSongs') {
                        va = parseNumber(a.cells[1].textContent || a.cells[1].innerText);
                        vb = parseNumber(b.cells[1].textContent || b.cells[1].innerText);
                    } else if (key === 'totalDuration') {
                        va = parseDurationToSeconds(a.cells[2].textContent || a.cells[2].innerText);
                        vb = parseDurationToSeconds(b.cells[2].textContent || b.cells[2].innerText);
                    } else if (key === 'detectedDuration') {
                        va = parseDurationToSeconds(a.cells[3].textContent || a.cells[3].innerText);
                        vb = parseDurationToSeconds(b.cells[3].textContent || b.cells[3].innerText);
                    } else if (key === 'start') {
                        va = parseDateToEpoch(a.cells[4].textContent || a.cells[4].innerText);
                        vb = parseDateToEpoch(b.cells[4].textContent || b.cells[4].innerText);
                    } else {
                        va = (a.cells[0].textContent || a.cells[0].innerText).toLowerCase();
                        vb = (b.cells[0].textContent || b.cells[0].innerText).toLowerCase();
                    }

                    if (va < vb) return -1 * dir;
                    if (va > vb) return 1 * dir;
                    return 0;
                });
                // Re-append in sorted order
                rows.forEach(r => processedTbody.appendChild(r));
            }

            // Song results sorting (delegated)
            const songResultsContainer = document.getElementById('song-results');
            if (songResultsContainer) {
                songResultsContainer.addEventListener('click', (e) => {
                    const btn = e.target.closest('.sort-btn');
                    if (!btn) return;
                    const key = btn.getAttribute('data-sort-key');
                    if (!key) return;
                    if (tableSortState.songs.key === key) tableSortState.songs.dir *= -1; else { tableSortState.songs.key = key; tableSortState.songs.dir = 1; }
                    sortSongResultsTable(key, tableSortState.songs.dir);
                    setArrow('#song-results', key, tableSortState.songs.dir);
                });
            }

            function sortSongResultsTable(key, dir) {
                const table = songResultsContainer.querySelector('table');
                if (!table) return;
                const tbody = table.querySelector('tbody');
                if (!tbody) return;
                const rows = Array.from(tbody.querySelectorAll('tr'));
                rows.sort((a, b) => {
                    let va, vb;
                    if (key === 'no') {
                        va = parseNumber(a.children[1].textContent || a.children[1].innerText);
                        vb = parseNumber(b.children[1].textContent || b.children[1].innerText);
                    } else if (key === 'title') {
                        va = (a.children[2].textContent || a.children[2].innerText).toLowerCase();
                        vb = (b.children[2].textContent || b.children[2].innerText).toLowerCase();
                    } else if (key === 'start') {
                        va = parseDurationToSeconds(a.children[3].textContent || a.children[3].innerText);
                        vb = parseDurationToSeconds(b.children[3].textContent || b.children[3].innerText);
                    } else if (key === 'duration') {
                        va = parseDurationToSeconds(a.children[5].textContent || a.children[5].innerText);
                        vb = parseDurationToSeconds(b.children[5].textContent || b.children[5].innerText);
                    } else {
                        va = (a.textContent || a.innerText).toLowerCase();
                        vb = (b.textContent || b.innerText).toLowerCase();
                    }

                    if (va < vb) return -1 * dir;
                    if (va > vb) return 1 * dir;
                    return 0;
                });
                rows.forEach(r => tbody.appendChild(r));
            }

            function queuedStatus(videosAhead) {
                if (videosAhead === undefined || videosAhead === null) return 'Queued';
                if (videosAhead === 0) return 'Starting soon';

                const videos = videosAhead === 1 ? '1 video' : `${videosAhead} videos`;
                return `
                    <div title="${videos} will be processed before this one">
                        Queued
                        <div class="text-xs text-gray-400">${videosAhead} ahead</div>
                    </div>
                `;
            }

            function createTableRow(data) {
                const newRow = document.createElement('tr');
                newRow.className = 'bg-black';
                newRow.setAttribute('data-job-id', data.id);

                const displayName = data.original_filename || data.fileName || 'Unknown';

                let statusContent = '';
                let statusColorClass = '';
                
                if (data.status === 'Uploading') {
                    statusColorClass = 'text-yellow-400';
                    const progress = data.uploadProgress || 0;
                    const red = Math.round(255 * (1 - progress / 100));
                    const green = Math.round(255 * (progress / 100));
                    const color = `rgb(${red}, ${green}, 0)`;
                    
                    statusContent = `
                        <div class="flex items-center justify-center">
                            <span class="text-yellow-400 text-xs">${data.waitingToUpload ? 'Waiting to upload' : `Uploading ${progress}%`}</span>
                        </div>
                    `;
                    
                    newRow.style.position = 'relative';
                    newRow.innerHTML += `
                        <div class="upload-progress-bar h-1 w-full absolute bottom-0 left-0" 
                            style="background-color: ${color}; width: ${progress}%"></div>
                    `;
                } else if (data.status === 'Downloading') {
                    statusColorClass = 'text-blue-400';
                    const progress = data.downloadProgress || 0;
                    statusContent = `
                        <div class="flex items-center justify-center">
                            <svg class="animate-spin h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Downloading ${progress}%</span>
                        </div>
                    `;
                    if (progress > 0) {
                        newRow.style.position = 'relative';
                        const blue = Math.round(100 + (155 * progress / 100));
                        const color = `rgb(59, 130, ${blue})`;
                        newRow.innerHTML += `
                            <div class="download-progress-bar h-1 w-full absolute bottom-0 left-0" 
                                style="background-color: ${color}; width: ${progress}%"></div>
                        `;
                    }
                } else if (data.status === 'Queued') {
                    statusColorClass = 'text-gray-300';
                    statusContent = queuedStatus(data.videosAhead);
                } else if (data.status === 'Processing') {
                    statusColorClass = 'text-yellow-400';
                    const progress = data.processingProgress || 0;
                    statusContent = `
                        <div class="flex items-center justify-center">
                            <svg class="animate-spin h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span>Processing${progress > 0 ? ` ${progress}%` : ''}</span>
                        </div>
                    `;
                    if (progress > 0) {
                        newRow.style.position = 'relative';
                        const red = Math.round(255 * (1 - progress / 100));
                        const green = Math.round(255 * (progress / 100));
                        const color = `rgb(${red}, ${green}, 0)`;
                        newRow.innerHTML += `
                            <div class="processing-progress-bar h-1 w-full absolute bottom-0 left-0" 
                                style="background-color: ${color}; width: ${progress}%"></div>
                        `;
                    }
                } else if (data.status === 'Completed' || data.status === 'Success' || data.status === 'Saved') {
                    statusColorClass = 'text-green-400';
                    statusContent = data.status;
                } else {
                    statusColorClass = 'text-red-400';
                    statusContent = data.status;
                }

                const isLoadDisabled = (data.status !== 'Completed' && data.status !== 'Saved') || data.totalSongs == 0;
                const loadClasses = isLoadDisabled ? 'text-gray-500' : 'hover:bg-gray-600 hover:text-white';
                
                const isProcessing = ['Queued', 'Processing', 'Uploading', 'Downloading'].includes(data.status);
                const actionButtonText = isProcessing ? 'Cancel' : 'Delete';
                const actionButtonClass = isProcessing ? 'cancel-btn' : 'delete-btn';
                const actionButtonColor = isProcessing ? 'text-yellow-500 hover:text-yellow-400' : 'text-red-500 hover:text-red-400';

                newRow.innerHTML = `
                    <th scope="row" class="px-6 py-4 font-medium text-white whitespace-nowrap truncate overflow-hidden bg-black rounded-l-lg">${displayName}</th>
                    <td class="px-6 py-4 bg-black text-center">${data.totalSongs}</td>
                    <td class="px-6 py-4 bg-black text-center">${formatDuration(data.totalDuration)}</td>
                    <td class="px-6 py-4 bg-black text-center">${data.detectedDuration ? formatDuration(data.detectedDuration) : '-'}</td>
                    <td class="px-6 py-4 bg-black text-center">${data.startTime}</td>
                    <td class="px-6 py-4 bg-black text-center">${data.endTime}</td>
                    <td class="px-6 py-4 bg-black text-center ${statusColorClass}">${statusContent}</td>
                    <td class="px-6 py-4 bg-black text-center rounded-r-lg">
                        <button id="action-menu-button-${data.id}" data-dropdown-toggle="action-menu-${data.id}" class="inline-flex items-center p-2 text-sm font-medium text-center text-gray-400 rounded-lg hover:bg-gray-800 focus:ring-4 focus:outline-none focus:ring-gray-700" type="button" 
                                aria-label="Action menu" title="Action menu">
                            <svg class="w-5 h-5" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 4 15">
                                <path d="M3.5 1.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 6.041a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Zm0 5.959a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0Z"/>
                            </svg>
                        </button>
                        <div id="action-menu-${data.id}" class="z-10 hidden bg-gray-700 rounded-lg shadow overflow-hidden">
                            <ul class="text-sm text-gray-200" aria-labelledby="action-menu-button-${data.id}">
                                <li>
                                    <button class="load-btn block w-full px-4 py-2 text-center ${loadClasses} rounded-t-lg" ${isLoadDisabled ? 'disabled' : ''}>Load</button>
                                </li>
                                <li>
                                    <button class="${actionButtonClass} block w-full px-4 py-2 text-center ${actionButtonColor} hover:bg-gray-600 rounded-b-lg">${actionButtonText}</button>
                                </li>
                            </ul>
                        </div>
                    </td>
                `;

                return newRow;
            }

            loadSavedData();

            fileInput.addEventListener('change', (event) => {
                addVideos(event.target.files);
            });

            dragArea.addEventListener('dragover', (event) => {
                event.preventDefault();
                dragArea.classList.add('active');
            });
            dragArea.addEventListener('dragleave', () => {
                dragArea.classList.remove('active');
            });
            dragArea.addEventListener('drop', (event) => {
                event.preventDefault();
                dragArea.classList.remove('active');
                addVideos(event.dataTransfer.files);
            });

            const detectLyrics = document.getElementById('detectLyrics');
            const lyricsLanguage = document.getElementById('lyricsLanguage');
            const removeDialog = document.getElementById('removeDialog');

            detectLyrics.addEventListener('change', () => {
                lyricsLanguage.disabled = !detectLyrics.checked;
            });

            function getDetectionOptions() {
                return {
                    detect_lyrics: detectLyrics.checked ? 1 : 0,
                    lyrics_language: lyricsLanguage.value,
                    remove_dialog: removeDialog.checked ? 1 : 0
                };
            }

            // Videos chosen together are uploaded one at a time, in the order chosen, so the
            // first one reaches the processing queue first instead of all sharing the connection.
            const uploadQueue = [];
            let activeUpload = null;
            let uploadCount = 0;

            // Largest video the server accepts (VIDEO_MAX_MB in .env)
            const MAX_VIDEO_MB = {{ (int) config('services.uploads.video_max_mb') }};

            function addVideos(fileList) {
                const files = Array.from(fileList || []);
                const skipped = files.filter(file => file.type !== 'video/mp4').map(file => file.name);
                if (skipped.length) {
                    alert(`Only MP4 videos can be uploaded. Skipped: ${skipped.join(', ')}`);
                }
                const tooLarge = files
                    .filter(file => file.type === 'video/mp4' && file.size > MAX_VIDEO_MB * 1024 * 1024)
                    .map(file => file.name);
                if (tooLarge.length) {
                    alert(`Videos larger than ${MAX_VIDEO_MB} MB cannot be uploaded. Skipped: ${tooLarge.join(', ')}`);
                }

                // The options are taken now, so changing them later does not affect waiting videos
                const options = getDetectionOptions();
                files.filter(file => file.type === 'video/mp4' && file.size <= MAX_VIDEO_MB * 1024 * 1024).forEach(file => {
                    const tempJobId = `temp_${Date.now()}_${++uploadCount}`;
                    const rowData = {
                        id: tempJobId,
                        fileName: file.name,
                        original_filename: file.name,
                        totalSongs: '-',
                        totalDuration: '-',
                        startTime: formatDateTime(new Date()),
                        endTime: '-',
                        status: 'Uploading',
                        uploadProgress: 0,
                        waitingToUpload: true
                    };
                    resultsTableBody.prepend(createTableRow(rowData));
                    saveToLocalStorage(rowData);
                    uploadQueue.push({ file, options, tempJobId });
                });

                fileInput.value = '';
                dragArea.classList.remove('active');
                uploadNext();
            }

            function uploadNext() {
                if (activeUpload || !uploadQueue.length) return;
                const next = uploadQueue.shift();
                handleFileUpload(next.file, next.options, next.tempJobId).finally(() => {
                    activeUpload = null;
                    uploadNext();
                });
            }

            function markUploadFailed(tempJobId) {
                const updates = { status: 'Upload Failed', endTime: formatDateTime(new Date()) };
                updateRowInDOM(tempJobId, updates);
                updateLocalStorage(tempJobId, updates);
            }

            // Cancel a video that is still waiting or being uploaded
            function cancelUpload(tempJobId) {
                const index = uploadQueue.findIndex(item => item.tempJobId === tempJobId);
                if (index >= 0) {
                    uploadQueue.splice(index, 1);
                } else if (activeUpload && activeUpload.tempJobId === tempJobId) {
                    activeUpload.xhr.abort();
                }
            }

            window.addEventListener('beforeunload', (event) => {
                if (activeUpload || uploadQueue.length) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            function handleFileUpload(file, options, tempJobId) {
                return new Promise((resolve) => {
                const formData = new FormData();
                formData.append('video', file);
                Object.entries(options).forEach(([key, value]) => formData.append(key, value));

                try {
                    const xhr = new XMLHttpRequest();
                    activeUpload = { tempJobId, xhr };
                    updateLocalStorage(tempJobId, { waitingToUpload: false });
                    updateUploadProgress(tempJobId, 0);

                    xhr.upload.addEventListener('progress', (e) => {
                        if (e.lengthComputable) {
                            const percentComplete = Math.round((e.loaded / e.total) * 100);
                            console.log(`Upload progress: ${percentComplete}%`);
                            updateUploadProgress(tempJobId, percentComplete);
                        }
                    });

                    xhr.addEventListener('load', () => {
                        resolve();
                        console.log('=== XHR LOAD EVENT ===');
                        console.log('Status:', xhr.status);
                        console.log('Response:', xhr.responseText);
                        
                        if (xhr.status === 200) {
                            try {
                                const data = JSON.parse(xhr.responseText);
                                console.log('Parsed response:', data);
                                
                                if (data.success) {
                                    const realJobId = data.job_id;
                                    console.log('=== GOT REAL JOB ID ===');
                                    console.log('Real Job ID:', realJobId);
                                    console.log('Temp Job ID:', tempJobId);
                                    
                                    // Update DOM first
                                    console.log('Updating job ID in DOM...');
                                    updateJobIdInDOM(tempJobId, realJobId);
                                    
                                    // Update localStorage
                                    console.log('Updating job ID in localStorage...');
                                    updateJobIdInLocalStorage(tempJobId, realJobId);
                                    
                                    // The video waits in the queue until a worker picks it up
                                    const processingData = {
                                        id: realJobId,
                                        status: 'Queued',
                                        uploadProgress: 100,
                                        original_filename: data.original_filename
                                    };
                                    
                                    updateRowInDOM(realJobId, processingData);
                                    updateLocalStorage(realJobId, processingData);
                                    
                                    console.log('=== UPDATE COMPLETE ===');
                                    console.log('Job should now be polling with ID:', realJobId);
                                    
                                    // Verify the update worked
                                    const updatedRow = document.querySelector(`tr[data-job-id="${realJobId}"]`);
                                    console.log('Updated row found:', updatedRow !== null);
                                    
                                    const localData = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                                    const updatedJob = localData.find(j => j.id === realJobId);
                                    console.log('Updated job in localStorage:', updatedJob);
                                    
                                } else {
                                    console.error('Failed to queue video:', data.message);
                                    markUploadFailed(tempJobId);
                                }
                            } catch (parseError) {
                                console.error('Error parsing response:', parseError);
                                markUploadFailed(tempJobId);
                            }
                        } else {
                            console.error('=== SERVER ERROR ===');
                            console.error('Status:', xhr.status);
                            console.error('Response:', xhr.responseText);
                            try {
                                const errorData = JSON.parse(xhr.responseText);
                                console.error('Validation errors:', errorData);
                                alert(`Upload failed (${xhr.status}): ${JSON.stringify(errorData.errors || errorData.message || errorData)}`);
                            } catch (e) {
                                console.error('Could not parse error response');
                                alert(`Upload of ${file.name} failed (${xhr.status})`);
                            }
                            markUploadFailed(tempJobId);
                        }
                    });

                    xhr.addEventListener('error', (e) => {
                        console.error('=== XHR ERROR ===', e);
                        markUploadFailed(tempJobId);
                        resolve();
                    });

                    // Cancelled by the user: the row was already marked as cancelled
                    xhr.addEventListener('abort', () => resolve());

                    xhr.open('POST', "{{ route('video.process') }}");
                    xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);
                    xhr.setRequestHeader('Accept', 'application/json');
                    xhr.send(formData);

                } catch (error) {
                    console.error('=== UPLOAD EXCEPTION ===', error);
                    markUploadFailed(tempJobId);
                    resolve();
                }
                });
            }

            function updateUploadProgress(jobId, percentage) {
                const targetRow = document.querySelector(`tr[data-job-id="${jobId}"]`);
                if (!targetRow) return;

                const red = Math.round(255 * (1 - percentage / 100));
                const green = Math.round(255 * (percentage / 100));
                const color = `rgb(${red}, ${green}, 0)`;
                
                let progressBar = targetRow.querySelector('.upload-progress-bar');
                if (!progressBar) {
                    progressBar = document.createElement('div');
                    progressBar.className = 'upload-progress-bar h-1 w-full absolute bottom-0 left-0';
                    targetRow.style.position = 'relative';
                    targetRow.appendChild(progressBar);
                }
                
                progressBar.style.backgroundColor = color;
                progressBar.style.width = `${percentage}%`;
                
                const statusCell = targetRow.cells[6];
                statusCell.innerHTML = `
                    <div class="flex items-center justify-center">
                        <span class="text-yellow-400 text-xs">Uploading ${percentage}%</span>
                    </div>
                `;

                updateLocalStorage(jobId, { uploadProgress: percentage });
            }

            function updateJobIdInDOM(oldId, newId) {
                const targetRow = document.querySelector(`tr[data-job-id="${oldId}"]`);
                if (targetRow) {
                    targetRow.setAttribute('data-job-id', newId);
                }
            }

            function updateJobIdInLocalStorage(oldId, newId) {
                const existingData = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                const updatedData = existingData.map(item => {
                    if (item.id === oldId) {
                        return { ...item, id: newId };
                    }
                    return item;
                });
                localStorage.setItem('videoProcessingData', JSON.stringify(updatedData));
            }

            async function checkAllProcessingJobs() {
                const allJobs = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                const processingJobs = allJobs.filter(job => 
                    job.status === 'Queued' || 
                    job.status === 'Processing' || 
                    job.status === 'Downloading' || 
                    job.status === 'Uploading'
                );

                if (processingJobs.length === 0) {
                    return;
                }

                for (const job of processingJobs) {
                    // CRITICAL FIX: Skip temporary IDs
                    if (job.id.toString().startsWith('temp_')) {
                        console.log(`Skipping temp job ID: ${job.id}`);
                        continue;
                    }

                    try {
                        // Check for progress updates
                        const progressResponse = await fetch(`/get-progress/${job.id}`);
                        
                        // Handle job not found
                        if (progressResponse.status === 404) {
                            console.warn(`Job ${job.id} not found in database, removing from localStorage`);
                            updateRowInDOM(job.id, {
                                status: 'Not Found',
                                endTime: formatDateTime(new Date())
                            });
                            updateLocalStorage(job.id, {
                                status: 'Not Found'
                            });
                            continue;
                        }
                        
                        if (progressResponse.ok) {
                            const progressData = await progressResponse.json();
                            
                            if (progressData.status === 'not_found') {
                                console.warn(`Job ${job.id} marked as not found`);
                                updateRowInDOM(job.id, {
                                    status: 'Not Found',
                                    endTime: formatDateTime(new Date())
                                });
                                updateLocalStorage(job.id, {
                                    status: 'Not Found'
                                });
                                continue;
                            }
                            
                            if (progressData.status === 'queued') {
                                const updates = { status: 'Queued', videosAhead: progressData.videos_ahead };
                                updateRowInDOM(job.id, updates);
                                updateLocalStorage(job.id, updates);
                                continue;
                            }

                            if (progressData.progress !== undefined) {
                                const updates = { status: 'Processing', processingProgress: progressData.progress };
                                updateRowInDOM(job.id, updates);
                                updateLocalStorage(job.id, updates);
                            }
                        }
                        
                        // Also check for status updates
                        const statusResponse = await fetch(`/job-status/${job.id}`);
                        
                        // Handle job not found
                        if (statusResponse.status === 404) {
                            console.warn(`Job ${job.id} not found during status check`);
                            updateRowInDOM(job.id, {
                                status: 'Not Found',
                                endTime: formatDateTime(new Date())
                            });
                            updateLocalStorage(job.id, {
                                status: 'Not Found'
                            });
                            continue;
                        }
                        
                        if (!statusResponse.ok) {
                            console.error(`Status check failed for job ${job.id}`);
                            continue;
                        }
                        
                        const data = await statusResponse.json();
                        
                        if (data.status === 'not_found') {
                            updateRowInDOM(job.id, {
                                status: 'Not Found',
                                endTime: formatDateTime(new Date())
                            });
                            updateLocalStorage(job.id, {
                                status: 'Not Found'
                            });
                            continue;
                        }

                        if (data.status === 'completed') {
                            try {
                                // Finalize the job
                                const finalizeResponse = await fetch(`/finalize-job/${job.id}`, {
                                    method: 'POST',
                                    headers: {
                                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                        'Accept': 'application/json'
                                    }
                                });

                                if (!finalizeResponse.ok) {
                                    throw new Error('Finalization failed');
                                }

                                const finalizeData = await finalizeResponse.json();
                                console.log('Finalization response:', finalizeData);

                                if (finalizeData.success) {
                                    // Fetch the updated job to get szfileid
                                    const updatedJobResponse = await fetch(`/jobs/${job.id}`);
                                    const updatedJobData = await updatedJobResponse.json();
                                    console.log('Updated job data with szfileid:', updatedJobData);
                                    
                                    // Use the finalized items to build results array
                                    const items = finalizeData.data.items || [];
                                    
                                    // Convert database items back to the format your frontend expects
                                    const results = items.map(item => ({
                                        song: `${item.szartistname} - ${item.szsongtitle}`,
                                        artist: item.szartistname,
                                        position: '0:00 - 0:00',
                                        confidence: item.rn_songsong_id,
                                        szcuesheetid: item.szcuesheetid,
                                        shitem: item.shitem
                                    }));

                                    // Calculate detected duration from the original job results
                                    let detectedDuration = 0;
                                    let originalResults = data.results;
                                    if (typeof originalResults === 'string') {
                                        originalResults = JSON.parse(originalResults);
                                    }
                                    
                                    // Remove progress if it exists
                                    if (originalResults && originalResults.progress) {
                                        delete originalResults.progress;
                                    }
                                    
                                    // Convert to array and calculate duration
                                    if (originalResults && typeof originalResults === 'object') {
                                        const resultsArray = Array.isArray(originalResults) ? 
                                            originalResults : 
                                            Object.values(originalResults).filter(item => item && item.song);
                                        
                                        [...resultsArray, ...getLyricOnlySongs(updatedJobData.lyric_results, resultsArray)].forEach(song => {
                                            if (song.position) {
                                                const timeParts = song.position.split(' - ');
                                                if (timeParts.length === 2) {
                                                    const startSeconds = timeToSeconds(timeParts[0]);
                                                    const endSeconds = timeToSeconds(timeParts[1]);
                                                    const duration = endSeconds - startSeconds;
                                                    detectedDuration += duration > 0 ? duration : 0;
                                                }
                                            }
                                        });
                                    }

                                    // ✅ FIX: Get total duration from the response
                                    const totalDuration = data.duration || 0;
                                    
                                    console.log('Duration values:', {
                                        totalDuration: totalDuration,
                                        detectedDuration: detectedDuration,
                                        formattedTotal: formatDuration(totalDuration),
                                        formattedDetected: formatDuration(detectedDuration)
                                    });

                                    const completionTime = formatDateTime(new Date());
                                    const updates = {
                                        status: 'Completed',
                                        endTime: completionTime,
                                        totalSongs: finalizeData.data.total_songs_recognized || items.length,
                                        results: results,
                                        video_url: data.video_url,
                                        totalDuration: totalDuration,  // ✅ Store the actual duration in seconds
                                        detectedDuration: detectedDuration,
                                        szfileid: updatedJobData.szfileid,
                                        original_filename: updatedJobData.original_filename
                                    };

                                    console.log('Updating row with:', updates);

                                    updateRowInDOM(job.id, updates);
                                    updateLocalStorage(job.id, updates);
                                }
                                
                            } catch (finalizeError) {
                                console.error('Finalization error:', finalizeError);
                                // Fallback to using job results if finalization fails
                                let results = data.results;
                                if (typeof results === 'string') {
                                    results = JSON.parse(results);
                                }
                                
                                // Remove progress and convert to array
                                if (results && results.progress) {
                                    delete results.progress;
                                }
                                
                                if (results && typeof results === 'object' && !Array.isArray(results)) {
                                    results = Object.values(results).filter(item => item && item.song);
                                }
                                
                                let detectedDuration = 0;
                                if (Array.isArray(results)) {
                                    results.forEach(song => {
                                        if (song.position) {
                                            const timeParts = song.position.split(' - ');
                                            const startSeconds = timeToSeconds(timeParts[0]);
                                            const endSeconds = timeToSeconds(timeParts[1]);
                                            detectedDuration += (endSeconds - startSeconds);
                                        }
                                    });
                                }

                                // ✅ FIX: Use duration from response
                                const totalDuration = data.duration || 0;

                                const completionTime = formatDateTime(new Date());
                                const updates = {
                                    status: 'Completed',
                                    endTime: completionTime,
                                    totalSongs: Array.isArray(results) ? results.length : 0,
                                    results: results,
                                    video_url: data.video_url,
                                    totalDuration: totalDuration,  // ✅ Store actual duration
                                    detectedDuration: detectedDuration
                                };

                                updateRowInDOM(job.id, updates);
                                updateLocalStorage(job.id, updates);
                            }
                        } else if (data.status === 'failed' || data.status === 'cancelled') {
                            const updates = {
                                totalDuration: data.status === 'failed' ? 'Failed' : 'Cancelled',
                                totalSongs: 0,
                                status: data.status === 'failed' ? 'Failed' : 'Cancelled',
                                endTime: formatDateTime(new Date())
                            };
                            updateRowInDOM(job.id, updates);
                            updateLocalStorage(job.id, updates);
                        }

                    } catch (error) {
                        console.error(`Error checking job ${job.id} status:`, error);
                        // Don't update status on network errors - might be temporary
                    }
                }
            }

            function cleanupLocalStorage() {
                const allJobs = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                
                // Remove jobs marked as "Not Found"
                const cleanedJobs = allJobs.filter(job => job.status !== 'Not Found');
                
                if (cleanedJobs.length !== allJobs.length) {
                    localStorage.setItem('videoProcessingData', JSON.stringify(cleanedJobs));
                    console.log(`Cleaned up ${allJobs.length - cleanedJobs.length} jobs from localStorage`);
                }
            }

            async function cancelJob(rowElement, jobId) {
                if (!confirm('Are you sure you want to cancel this job?')) {
                    return;
                }
                
                try {
                    if (jobId.toString().startsWith('temp_')) {
                        cancelUpload(jobId);
                    }
                    const response = jobId.toString().startsWith('temp_') ? { ok: true } : await fetch(`/cancel-job/${jobId}`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                        }
                    });
                    
                    if (response.ok) {
                        const updates = {
                            status: 'Cancelled',
                            endTime: formatDateTime(new Date())
                        };
                        updateRowInDOM(jobId, updates);
                        updateLocalStorage(jobId, updates);
                        
                        const actionCell = rowElement.cells[7];
                        const cancelBtn = actionCell.querySelector('.cancel-btn');
                        if (cancelBtn) {
                            cancelBtn.className = 'delete-btn block w-full px-1 py-1 text-center text-red-500 hover:text-red-400 hover:bg-gray-600';
                            cancelBtn.textContent = 'Delete';
                        }
                    } else {
                        alert('Failed to cancel job');
                    }
                } catch (error) {
                    console.error('Error cancelling job:', error);
                    alert('Error cancelling job');
                }
            }

            function updateRowInDOM(jobId, updates) {
                const targetRow = document.querySelector(`tr[data-job-id="${jobId}"]`);
                if (!targetRow) return;

                if (updates.totalSongs !== undefined) targetRow.cells[1].textContent = updates.totalSongs;
                if (updates.totalDuration !== undefined) {
                    targetRow.cells[2].textContent = formatDuration(updates.totalDuration);
                }
                if (updates.detectedDuration !== undefined) {
                    targetRow.cells[3].textContent = formatDuration(updates.detectedDuration);
                }
                if (updates.endTime !== undefined) targetRow.cells[5].textContent = updates.endTime;
                
                if (updates.status !== undefined) {
                    const statusCell = targetRow.cells[6];
                    let statusContent = '';
                    let statusColorClass = '';
                    
                    if (updates.status === 'Uploading') {
                        statusColorClass = 'text-yellow-400';
                        const progress = updates.uploadProgress || 0;
                        const red = Math.round(255 * (1 - progress / 100));
                        const green = Math.round(255 * (progress / 100));
                        const color = `rgb(${red}, ${green}, 0)`;
                        
                        statusContent = `
                            <div class="flex items-center justify-center">
                                <span class="text-yellow-400 text-xs">Uploading ${progress}%</span>
                            </div>
                        `;
                        
                        let progressBar = targetRow.querySelector('.upload-progress-bar');
                        if (!progressBar) {
                            progressBar = document.createElement('div');
                            progressBar.className = 'upload-progress-bar h-1 w-full absolute bottom-0 left-0';
                            targetRow.style.position = 'relative';
                            targetRow.appendChild(progressBar);
                        }
                        
                        progressBar.style.backgroundColor = color;
                        progressBar.style.width = `${progress}%`;
                    } else if (updates.status === 'Queued') {
                        statusColorClass = 'text-gray-300';
                        statusContent = queuedStatus(updates.videosAhead);
                        targetRow.querySelector('.upload-progress-bar')?.remove();
                    } else if (updates.status === 'Processing') {
                        statusColorClass = 'text-yellow-400';
                        const progress = updates.processingProgress || 0;
                        
                        statusContent = `
                            <div class="flex items-center justify-center">
                                <svg class="animate-spin h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Processing${progress > 0 ? ` ${progress}%` : ''}</span>
                            </div>
                        `;
                        
                        // Add or update progress bar for processing
                        let progressBar = targetRow.querySelector('.processing-progress-bar');
                        if (!progressBar) {
                            progressBar = document.createElement('div');
                            progressBar.className = 'processing-progress-bar h-1 w-full absolute bottom-0 left-0';
                            targetRow.style.position = 'relative';
                            targetRow.appendChild(progressBar);
                        }
                        
                        // Calculate color transition from red to green
                        const red = Math.round(255 * (1 - progress / 100));
                        const green = Math.round(255 * (progress / 100));
                        const color = `rgb(${red}, ${green}, 0)`;
                        
                        progressBar.style.backgroundColor = color;
                        progressBar.style.width = `${progress}%`;
                    } else if (updates.status === 'Completed' || updates.status === 'Success' || updates.status === 'Saved') {
                        statusColorClass = 'text-green-400';
                        statusContent = updates.status;
                        
                        // Remove both progress bars
                        const uploadProgressBar = targetRow.querySelector('.upload-progress-bar');
                        const processingProgressBar = targetRow.querySelector('.processing-progress-bar');
                        if (uploadProgressBar) uploadProgressBar.remove();
                        if (processingProgressBar) processingProgressBar.remove();
                    } else {
                        statusColorClass = 'text-red-400';
                        statusContent = updates.status;
                        
                        // Remove both progress bars
                        const uploadProgressBar = targetRow.querySelector('.upload-progress-bar');
                        const processingProgressBar = targetRow.querySelector('.processing-progress-bar');
                        if (uploadProgressBar) uploadProgressBar.remove();
                        if (processingProgressBar) processingProgressBar.remove();
                    }
                    
                    statusCell.className = `px-6 py-4 bg-black text-center ${statusColorClass}`;
                    statusCell.innerHTML = statusContent;
                    
                    // Update Load button state
                    const actionCell = targetRow.cells[7];
                    const loadBtn = actionCell.querySelector('.load-btn');
                    
                    if (loadBtn) {
                        const canLoad = (updates.status === 'Completed' || updates.status === 'Saved') && 
                                    (updates.totalSongs && updates.totalSongs > 0);
                        
                        if (canLoad) {
                            loadBtn.disabled = false;
                            loadBtn.className = 'load-btn block w-full px-1 text-center py-1 hover:bg-gray-600 hover:text-white';
                        } else {
                            loadBtn.disabled = true;
                            loadBtn.className = 'load-btn block w-full px-1 text-center py-1 text-gray-500';
                        }
                    }
                    
                    // Update Cancel/Delete button
                    const actionBtn = actionCell.querySelector('.cancel-btn, .delete-btn');
                    if (actionBtn) {
                        const isProcessing = ['Queued', 'Processing', 'Uploading'].includes(updates.status);
                        
                        if (isProcessing) {
                            actionBtn.className = 'cancel-btn block w-full px-1 py-1 text-center text-yellow-500 hover:text-yellow-400 hover:bg-gray-600';
                            actionBtn.textContent = 'Cancel';
                        } else {
                            actionBtn.className = 'delete-btn block w-full px-1 py-1 text-center text-red-500 hover:text-red-400 hover:bg-gray-600';
                            actionBtn.textContent = 'Delete';
                        }
                    }
                }

            }

            setInterval(checkAllProcessingJobs, 3000);

            function updateLocalStorage(jobId, updates) {
                const existingData = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                const updatedData = existingData.map(item => {
                    if (item.id === jobId) {
                        return { ...item, ...updates };
                    }
                    return item;
                });
                localStorage.setItem('videoProcessingData', JSON.stringify(updatedData));
            }

            function timeToSeconds(timeStr) {
                if (!timeStr || typeof timeStr !== 'string') {
                    return 0;
                }
                const parts = timeStr.split(':').map(Number);
                
                if (parts.length === 2) {
                    // MM:SS format
                    const [minutes, seconds] = parts;
                    return (minutes * 60) + seconds;
                } else if (parts.length === 3) {
                    // HH:MM:SS format
                    const [hours, minutes, seconds] = parts;
                    return (hours * 3600) + (minutes * 60) + seconds;
                }
                
                return 0;
            }

            function secondsToTime(totalSeconds) {
                if (isNaN(totalSeconds) || totalSeconds < 0) {
                    return '00:00';
                }
                const seconds = Math.floor(totalSeconds);
                const minutes = Math.floor(seconds / 60);
                const remainingSeconds = seconds % 60;

                const paddedMinutes = String(minutes).padStart(2, '0');
                const paddedSeconds = String(remainingSeconds).padStart(2, '0');

                return `${paddedMinutes}:${paddedSeconds}`;
            }

            function escapeHtml(text) {
                const element = document.createElement('div');
                element.textContent = text ?? '';
                return element.innerHTML;
            }

            function positionToRange(position) {
                const [start, end] = (position || '').split(' - ').map(timeToSeconds);
                return { start: start || 0, end: end || 0 };
            }

            // True when a fingerprint result and a lyric result are the same song at about the same time
            function isSameDetection(fingerprint, lyric) {
                const titles = [lyric.song, ...(lyric.versions || [])];
                if (!titles.includes(fingerprint.song)) return false;

                const a = positionToRange(fingerprint.position);
                const b = positionToRange(lyric.position);
                const tolerance = 30;
                return a.start <= b.end + tolerance && b.start <= a.end + tolerance;
            }

            // Saved songs that came from lyrics have confidence 0; fingerprint scores start at 100
            function isFromLyrics(song) {
                return song.confidence !== undefined && Number(song.confidence) === 0;
            }

            function getLyricOnlySongs(lyricResults, songs) {
                return (lyricResults?.results || []).filter(item => !(songs || []).some(song => isSameDetection(song, item)));
            }

            function badge(text, color) {
                return `<span class="inline-block px-2 py-0.5 rounded text-xs whitespace-nowrap ${color}">${text}</span>`;
            }

            function renderLyricResults(lyricResults, fingerprintResults) {
                const section = document.getElementById('lyric-results');
                section.innerHTML = '';
                section.classList.toggle('hidden', !lyricResults);
                currentLyricSongs = getLyricOnlySongs(lyricResults, fingerprintResults);
                if (!lyricResults) return; // job was processed without lyric detection

                const languages = { id: 'Indonesian', en: 'English', both: 'Indonesian + English' };

                const details = [languages[lyricResults.language]];
                if (lyricResults.remove_dialog) details.push('dialogue removed');
                let html = `<h3 class="font-medium mb-2">Lyrics <span class="text-xs text-gray-400">(${details.join(', ')})</span></h3>`;

                if (lyricResults.status === 'failed') {
                    html += `<p class="text-red-400">Lyric detection failed: ${escapeHtml(lyricResults.error)}</p>`;
                } else if (!lyricResults.results.length) {
                    html += `<p class="text-gray-400">No stored lyrics were heard in this video (${lyricResults.songs_with_lyrics} songs with lyrics checked).</p>`;
                } else {
                    const rows = lyricResults.results.map(item => {
                        const range = item.position.split(' - ');
                        const alsoFingerprint = (fingerprintResults || []).some(song => isSameDetection(song, item) && !isFromLyrics(song));
                        const index = currentLyricSongs.indexOf(item);
                        const checkbox = index < 0 ? ''
                            : `<input type="checkbox" data-index="${index}" class="bg-gray-900 border-gray-600 rounded lyric-checkbox focus:ring-blue-600">`;
                        const versions = (item.versions || []).length
                            ? `<div class="text-xs text-gray-400">Same lyrics: ${item.versions.map(escapeHtml).join('; ')}</div>` : '';
                        return `
                            <tr class="border-b border-gray-800">
                                <td class="py-3 pr-3">${checkbox}</td>
                                <td class="py-3 pr-4 text-xs font-medium"><div>${escapeHtml(item.song)}</div>${versions}</td>
                                <td class="py-3 px-2 text-xs">${range[0]}</td>
                                <td class="py-3 px-2 text-xs">${range[1]}</td>
                                <td class="py-3 px-2 text-xs whitespace-nowrap">${item.lines_matched} of ${item.lines_total}</td>
                                <td class="py-3 px-2 space-y-1">
                                    ${item.status === 'match' ? badge('Match', 'bg-green-900 text-green-300') : badge('Please check', 'bg-yellow-900 text-yellow-300')}
                                    ${alsoFingerprint ? badge('Also by fingerprint', 'bg-blue-900 text-blue-300') : badge('Lyrics only', 'bg-gray-700 text-gray-300')}
                                </td>
                            </tr>`;
                    }).join('');

                    html += `
                        <table class="w-full text-left">
                            <thead class="text-xs text-gray-400">
                                <tr>
                                    <th class="py-2 pr-3"></th>
                                    <th class="py-2 pr-4">Song Title</th>
                                    <th class="py-2 px-2">Start</th>
                                    <th class="py-2 px-2">End</th>
                                    <th class="py-2 px-2">Lines heard</th>
                                    <th class="py-2 px-2">Result</th>
                                </tr>
                            </thead>
                            <tbody>${rows}</tbody>
                        </table>`;
                    if (currentLyricSongs.length) {
                        html += `<p class="mt-2 text-xs text-gray-400">Tick the songs that only lyrics found to include them in Save All.</p>`;
                    }
                }

                (lyricResults.transcripts || []).forEach(transcript => {
                    const lines = transcript.segments.map(segment =>
                        `<div><span class="text-gray-500">${formatTimeMMSS(segment.start)}</span> ${escapeHtml(segment.text)}</div>`).join('');
                    html += `
                        <details class="mt-3 text-xs text-gray-300">
                            <summary class="cursor-pointer text-gray-400">What was heard (${languages[transcript.language]})</summary>
                            <div class="mt-2 space-y-0.5">${lines || 'No words heard.'}</div>
                        </details>`;
                });

                section.innerHTML = html;
            }

            function displaySongResults(results, lyricResults = null) {
                currentSongResults = results;
                const songResultsContainer = document.getElementById('song-results');
                songResultsContainer.innerHTML = '';

                if (results && results.length > 0) {
                    const table = document.createElement('table');
                    table.className = 'w-full text-sm text-left text-white';

                    table.innerHTML = `
                        <thead class="text-xs text-gray-400">
                            <tr>
                                <th scope="col" class="py-3 px-4 text-xs">
                                    <input type="checkbox" id="selectAllCheckbox" class="bg-gray-900 border-gray-600 rounded focus:ring-blue-600">
                                </th>
                                <th scope="col" class="py-3 px-2 text-xs"><button class="sort-btn" data-sort-key="no">No <span class="sort-arrow"></span></button></th>
                                <th scope="col" class="py-3 px-6 text-xs"><button class="sort-btn" data-sort-key="title">Song Title <span class="sort-arrow"></span></button></th>
                                <th scope="col" class="py-3 px-6 text-xs"><button class="sort-btn" data-sort-key="start">Start Time <span class="sort-arrow"></span></button></th>
                                <th scope="col" class="py-3 px-6 text-xs">End Time</th>
                                <th scope="col" class="py-3 px-6 text-xs"><button class="sort-btn" data-sort-key="duration">Duration <span class="sort-arrow"></span></button></th>
                            </tr>
                        </thead>
                    `;

                    const tbody = document.createElement('tbody');

                    results.forEach((song, index) => {
                        // Normalize/derive artist if missing (some completed-job payloads only have `song` as "Artist - Title")
                        let artistName = '';
                        if (song) {
                            if (song.artist) artistName = song.artist;
                            else if (song.szartistname) artistName = song.szartistname;
                            else if (song.artistName) artistName = song.artistName;
                            else if (song.song && typeof song.song === 'string' && song.song.includes(' - ')) {
                                artistName = song.song.split(' - ')[0].trim();
                            }
                        }
                        if (!artistName) artistName = 'Unknown Artist';
                        const row = document.createElement('tr');
                        row.className = 'border-b border-gray-800 hover:bg-gray-800';

                        const timeParts = song.position ? song.position.split(' - ') : [];
                        let startTime = timeParts[0] || 'N/A'; 
                        let endTime = timeParts[1] || 'N/A';
                        
                        // Handle edge case where time might have negative sign
                        if (startTime.includes('-')) {
                            startTime = '0:00';
                        }

                        // Calculate duration
                        const startSeconds = timeToSeconds(startTime);
                        const endSeconds = timeToSeconds(endTime);
                        const durationInSeconds = endSeconds - startSeconds;
                        
                        // ✅ FIX: Format duration consistently as MM:SS (not HH:MM:SS)
                        const duration = formatTimeMMSS(durationInSeconds);

                        row.innerHTML = `
                            <td class="py-4 px-4"><input type="checkbox" data-index="${index}" class="bg-gray-900 border-gray-600 rounded song-checkbox focus:ring-blue-600"></td>
                            <td class="py-4 px-2">${index + 1}</td>
                            <td scope="row" class="py-4 px-6 font-medium whitespace-nowrap text-xs">
                                <div>${song.song || (song.szsongtitle ? song.szsongtitle : 'Unknown Song')}</div>
                                <div class="text-xs text-gray-400">${artistName}</div>
                                ${(lyricResults?.results || []).some(item => isSameDetection(song, item)) ? (isFromLyrics(song) ? badge('By lyrics', 'bg-gray-700 text-gray-300') : badge('Also by lyrics', 'bg-blue-900 text-blue-300')) : ''}
                            </td>
                            <td class="py-4 px-6 text-xs">${startTime || 'N/A'}</td>
                            <td class="py-4 px-6 text-xs">${endTime || 'N/A'}</td>
                            <td class="py-4 px-6 text-xs">${duration || 'N/A'}</td>
                            
                        `;
                        tbody.appendChild(row);
                    });

                    table.appendChild(tbody);
                    songResultsContainer.appendChild(table);

                    // ADD SELECT ALL FUNCTIONALITY
                    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
                    const songCheckboxes = document.querySelectorAll('.song-checkbox');

                    selectAllCheckbox.addEventListener('change', function() {
                        songCheckboxes.forEach(checkbox => {
                            checkbox.checked = this.checked;
                        });
                    });

                    // Update select-all when individual checkboxes change
                    songCheckboxes.forEach(checkbox => {
                        checkbox.addEventListener('change', function() {
                            const allChecked = Array.from(songCheckboxes).every(cb => cb.checked);
                            const someChecked = Array.from(songCheckboxes).some(cb => cb.checked);
                            selectAllCheckbox.checked = allChecked;
                            selectAllCheckbox.indeterminate = someChecked && !allChecked;
                        });
                    });

                } else {
                    songResultsContainer.innerHTML = `<p class="text-gray-400 text-center">No songs were recognized in this video${lyricResults ? ' by fingerprint' : ''}.</p>`;
                }

                renderLyricResults(lyricResults, results);
            }

            function formatTimeMMSS(totalSeconds) {
                if (isNaN(totalSeconds) || totalSeconds < 0) {
                    return '0:00';
                }
                
                const seconds = Math.floor(totalSeconds);
                const minutes = Math.floor(seconds / 60);
                const remainingSeconds = seconds % 60;
                
                // Format as M:SS (no leading zero on minutes)
                return `${minutes}:${remainingSeconds.toString().padStart(2, '0')}`;
            }

            returnToUploadBtn.addEventListener('click', () => {
                const videoContainer = document.getElementById('video-container');
                videoContainer.classList.add('hidden');
                mainVideo.pause();
                mainVideo.src = ''; 
                dragArea.classList.remove('hidden');
                renderLyricResults(null);
                songResults.innerHTML = `<p class="text-gray-400 text-center">Song recognition results will appear here...</p>`;
                setUrlFields([]);
                currentProcessData = null;
                currentSongResults = [];
                // Ensure Save All is visible again when returning to upload
                if (saveAllBtn) saveAllBtn.style.display = '';
            });

            // YouTube links: the first field is always there, + adds more below it
            const urlList = document.getElementById('urlList');

            function addUrlField(value = '') {
                const field = document.createElement('div');
                field.className = 'extra-url flex items-center gap-2';
                field.innerHTML = `
                    <input type="url" class="url-input ${urlInput.className.replace('url-input', '').trim()}" placeholder="YouTube URL">
                    <button type="button" title="Remove this link"
                        class="remove-url-btn shrink-0 w-10 h-10 text-xl leading-none text-gray-300 bg-gray-800 hover:bg-gray-700 rounded-lg">&times;</button>`;
                field.querySelector('input').value = value;
                urlList.appendChild(field);
                return field.querySelector('input');
            }

            document.getElementById('addUrlBtn').addEventListener('click', () => addUrlField().focus());
            urlList.addEventListener('click', (event) => {
                if (event.target.classList.contains('remove-url-btn')) {
                    event.target.closest('.extra-url').remove();
                }
            });

            // Put the given links back in the fields (one empty field when there are none)
            function setUrlFields(links) {
                urlList.querySelectorAll('.extra-url').forEach(field => field.remove());
                urlInput.value = links[0] || '';
                links.slice(1).forEach(link => addUrlField(link));
            }

            processUrlBtn.addEventListener('click', async () => {
                // A field may also hold several pasted links separated by spaces or new lines
                const entered = [...urlList.querySelectorAll('.url-input')]
                    .flatMap(input => input.value.trim().split(/\s+/))
                    .filter(Boolean);
                const links = [...new Set(entered)];
                if (!links.length) {
                    alert('Please enter a YouTube URL');
                    return;
                }

                const invalid = links.filter(link => !isValidYouTubeUrl(link));
                // Different links to the same video (youtu.be/x, watch?v=x, ...) are queued once
                const valid = links.filter(link => isValidYouTubeUrl(link)).filter((link, index, all) =>
                    all.findIndex(other => youTubeVideoIdOf(other) === youTubeVideoIdOf(link)) === index);
                const failed = [];
                const options = getDetectionOptions();
                processUrlBtn.disabled = true;

                // Queued one after another, so the queue keeps the order of the fields
                for (const youtubeUrl of valid) {
                    if (!await queueYouTubeVideo(youtubeUrl, options)) {
                        failed.push(youtubeUrl);
                    }
                }

                processUrlBtn.disabled = false;
                setUrlFields([...invalid, ...failed]);

                const problems = [];
                if (invalid.length) problems.push(`Not links to a YouTube video:\n${invalid.join('\n')}`);
                if (failed.length) problems.push(`Could not be queued, please try again:\n${failed.join('\n')}`);
                if (problems.length) {
                    alert(problems.join('\n\n') + '\n\nThese links are kept in the URL fields.');
                }
            });

            async function queueYouTubeVideo(youtubeUrl, options) {
                try {
                    const startTime = formatDateTime(new Date());

                    const response = await fetch("{{ route('video.process.youtube') }}", {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({ url: youtubeUrl, ...options }),
                    });

                    if (!response.ok) {
                        throw new Error(`Server responded with ${response.status}`);
                    }

                    const data = await response.json();

                    if (data.success) {
                        const jobId = data.job_id;
                        let existingRow = document.querySelector(`tr[data-job-id="${jobId}"]`);

                        const rowData = {
                            id: jobId,
                            fileName: 'YouTube Video',
                            original_filename: data.original_filename,
                            totalSongs: '-',
                            totalDuration: '-',
                            startTime: startTime,
                            endTime: '-',
                            status: 'Queued'
                        };

                        if (existingRow) {
                            console.log(`Job ${jobId} already in table. Updating status.`);
                            updateRowInDOM(jobId, rowData);
                        } else {
                            console.log(`Adding new row for job ${jobId}.`);
                            const newRow = createTableRow(rowData);
                            resultsTableBody.prepend(newRow);
                        }

                        saveToLocalStorage(rowData);
                        return true;

                    } else {
                        throw new Error(data.message || 'Failed to queue YouTube video');
                    }

                } catch (error) {
                    console.error('YouTube processing failed:', error);
                    return false;
                }
            }

            cancelBtn.addEventListener('click', () => {
                setUrlFields([]);
                mainVideo.src = '';
                mainVideo.parentElement.classList.add('hidden');
                renderLyricResults(null);
                songResults.innerHTML = `<p class="text-gray-400 text-center">Song recognition results will appear here...</p>`;
                currentProcessData = null;
            });

            // FIXED: Save All button - now saves to database
            saveAllBtn.addEventListener('click', async () => {
                if (!currentProcessData) {
                    alert("There are no results to save. Please process a video first.");
                    return;
                }

                const checkedBoxes = document.querySelectorAll('.song-checkbox:checked, .lyric-checkbox:checked');

                if (checkedBoxes.length === 0) {
                    alert('Please select at least one song to save.');
                    return;
                }

                // Collect selected songs
                const selectedSongs = [];
                let detectedDurationSeconds = 0;
                
                checkedBoxes.forEach(checkbox => {
                    const index = parseInt(checkbox.getAttribute('data-index'));
                    const song = checkbox.classList.contains('lyric-checkbox')
                        ? { song: currentLyricSongs[index].song, position: currentLyricSongs[index].position, confidence: 0 }
                        : currentSongResults[index];
                    if (song) {
                        selectedSongs.push(song);
                        
                        // Calculate duration
                        if (song.position) {
                            const timeParts = song.position.split(' - ');
                            const startSeconds = timeToSeconds(timeParts[0]);
                            const endSeconds = timeToSeconds(timeParts[1]);
                            const duration = endSeconds - startSeconds;
                            detectedDurationSeconds += duration > 0 ? duration : 0;
                        }
                    }
                });

                // Keep the cue sheet in the order the songs are heard
                selectedSongs.sort((a, b) => positionToRange(a.position).start - positionToRange(b.position).start);

                // Get the original filename and create a saved version
                const originalJobId = currentProcessData.jobId || currentProcessData.id;
                const originalFileName = currentProcessData.fileName;
                
                // ✅ FIX: Ensure we have total duration from currentProcessData
                const totalDuration = currentProcessData.totalDuration || 0;
                
                console.log('Saving cuesheet with:', {
                    originalJobId,
                    selectedSongs: selectedSongs.length,
                    detectedDuration: detectedDurationSeconds,
                    totalDuration: totalDuration,  // Should not be 0
                    originalFileName
                });
                
                // Create display name with " (Saved)" suffix
                const displayFileName = originalFileName.replace(/\.(mp4|mov|mkv)$/i, ' (Saved).$1');

                try {
                    // Send to backend to save in database
                    const response = await fetch('/save-cuesheet', {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            original_job_id: originalJobId,
                            selected_songs: selectedSongs,
                            total_songs: selectedSongs.length,
                            detected_duration: detectedDurationSeconds,
                            total_duration: totalDuration,  // ✅ Pass the actual total duration
                            original_filename: currentProcessData.fileName
                        })
                    });

                    if (!response.ok) {
                        const errorData = await response.json();
                        throw new Error(errorData.message || 'Failed to save cuesheet');
                    }

                    const result = await response.json();

                    if (result.success) {
                        const endTime = new Date();
                        
                        // ✅ FIX: Create row data that preserves original filename and disk filename
                        const rowData = {
                            id: result.cuesheet_id,
                            fileName: displayFileName,  // Display name with "(Saved)"
                            originalFileName: originalFileName,  // ✅ Store original for reference
                            diskFilename: currentProcessData.diskFilename,  // ✅ Keep disk filename reference
                            totalSongs: selectedSongs.length,
                            totalDuration: totalDuration,
                            detectedDuration: detectedDurationSeconds,
                            startTime: formatDateTime(currentProcessData.startTime || new Date()),
                            endTime: formatDateTime(endTime),
                            status: 'Saved',
                            results: selectedSongs,
                            video_url: currentProcessData.video_url,
                            isSaved: true,
                            originalJobId: originalJobId,
                            szfileid: result.file_id  // ✅ Store file ID for loading
                        };

                        console.log('Creating saved row with data:', rowData);

                        // Save to localStorage
                        saveToLocalStorage(rowData);
                        
                        // Create and add new row to table
                        const newRow = createTableRow(rowData);
                        resultsTableBody.prepend(newRow);
                        
                        alert('Songs saved successfully!');
                        
                        // Clear current selection
                        currentProcessData = null;
                        currentSongResults = [];
                        
                    } else {
                        throw new Error(result.message || 'Failed to save');
                    }

                } catch (error) {
                    console.error('Error saving songs:', error);
                    alert('Failed to save songs: ' + error.message);
                }
            });

            function saveToLocalStorage(data) {
                const existingData = JSON.parse(localStorage.getItem('videoProcessingData')) || [];

                const itemIndex = existingData.findIndex(item => item.id == data.id);

                if (itemIndex > -1) {
                    existingData[itemIndex] = { ...existingData[itemIndex], ...data };
                } else {
                    existingData.push(data);
                }

                localStorage.setItem('videoProcessingData', JSON.stringify(existingData));
            }

            // Replace your existing deleteRow function in the frontend with this:

            function deleteRow(rowElement, id) {
                if (!confirm('Are you sure you want to delete this record?')) {
                    return;
                }

                // A video whose upload never finished exists only in this browser
                if (id.toString().startsWith('temp_')) {
                    rowElement.remove();
                    const existingData = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                    localStorage.setItem('videoProcessingData', JSON.stringify(existingData.filter(item => item.id != id)));
                    return;
                }

                // Check if this is a saved cuesheet (ID starts with CS_) or a job (numeric)
                const isSavedCuesheet = typeof id === 'string' && id.startsWith('CS_');
                const deleteUrl = isSavedCuesheet ? `/delete-cuesheet/${id}` : `/delete-video/${id}`;
                
                // Call the backend delete endpoint
                fetch(deleteUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json',
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Remove from DOM
                        rowElement.remove();
                        
                        // Remove from localStorage
                        const existingData = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                        const updatedData = existingData.filter(item => item.id != id);
                        localStorage.setItem('videoProcessingData', JSON.stringify(updatedData));
                        
                        console.log('Record deleted successfully');
                    } else {
                        alert('Failed to delete: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error deleting record:', error);
                    alert('Error deleting record');
                });
            }

            function formatDuration(totalSeconds) {
                if (isNaN(totalSeconds) || totalSeconds < 0) {
                    return "00:00:00";
                }

                const seconds = Math.floor(totalSeconds);
                const hours = Math.floor(seconds / 3600);
                const minutes = Math.floor((seconds % 3600) / 60);
                const remainingSeconds = seconds % 60;

                const formattedHours = String(hours).padStart(2, '0');
                const formattedMinutes = String(minutes).padStart(2, '0');
                const formattedSeconds = String(remainingSeconds).padStart(2, '0');

                return `${formattedHours}:${formattedMinutes}:${formattedSeconds}`;
            }

            function formatDateTime(date) {
                return date.toLocaleString('en-GB', {
                    day: '2-digit', month: 'short', year: 'numeric',
                    hour: '2-digit', minute: '2-digit'
                }).replace(/,/g, '');
            }

            // The 11-character ID of a link to a single YouTube video, or null for any other link.
            // The server checks the same way (YouTubeAudio::canonicalUrl).
            function youTubeVideoIdOf(url) {
                const match = url.match(/^(?:https?:\/\/)?(?:www\.|m\.|music\.)?(?:youtu\.be\/|youtube\.com\/(?:watch\?(?:[^#]*&)?v=|shorts\/|embed\/|live\/))([\w-]{11})(?![\w-])/i);
                return match ? match[1] : null;
            }

            function isValidYouTubeUrl(url) {
                return youTubeVideoIdOf(url) !== null;
            }

            async function loadDataFromDB(jobId) {
            try {
                console.log('Loading data for job ID:', jobId);
                
                // Get DOM elements
                const videoContainer = document.getElementById('video-container');
                const loadingOverlay = document.getElementById('videoLoadingOverlay');
                const dragArea = document.getElementById('dragArea');
                const videoElement = document.getElementById('main-video');
                
                // Verify elements exist
                if (!videoContainer || !loadingOverlay || !dragArea || !videoElement) {
                    console.error('Required DOM elements not found');
                    return;
                }
                
                // Reset video element
                videoElement.pause();
                videoElement.removeAttribute('src');
                videoElement.load();
                
                // Remove ALL event listeners by cloning
                const newVideoElement = videoElement.cloneNode(true);
                videoElement.parentNode.replaceChild(newVideoElement, videoElement);
                const videoElementFresh = document.getElementById('main-video');
                
                // Show video container and loading overlay
                dragArea.classList.add('hidden');
                videoContainer.classList.remove('hidden');
                // Adjust song results max height to match ~2/3 of video box
                adjustSongResultsHeight();
                loadingOverlay.classList.remove('hidden');
                loadingOverlay.style.display = 'flex';
                loadingOverlay.style.opacity = '1';
                loadingOverlay.style.visibility = 'visible';
                
                console.log('Loading overlay should now be visible');
                
                // Check if saved cuesheet
                const localData = JSON.parse(localStorage.getItem('videoProcessingData')) || [];
                const savedRecord = localData.find(item => item.id == jobId && item.isSaved);
                
                let response;
                let data;
                
                if (savedRecord && savedRecord.isSaved) {
                    console.log('Loading saved cuesheet from:', `/load-cuesheet/${jobId}`);
                    console.log('Saved record from localStorage:', savedRecord);
                    response = await fetch(`/load-cuesheet/${jobId}`);
                } else {
                    console.log('Loading job from:', `/jobs/${jobId}`);
                    response = await fetch(`/jobs/${jobId}`);
                }
                
                if (!response.ok) {
                    throw new Error('Failed to load data from database.');
                }

                data = await response.json();
                console.log('Loaded data from API: ', data);
                
                // ✅ Check if video exists on server
                if (data.video_exists === false) {
                    console.error('WARNING: Video file does not exist on server!');
                    console.error('Expected path would be: storage/app/private/public/videos/' + (data.disk_filename || data.filename));
                }
                
                // Function to hide loading overlay
                const hideLoadingOverlay = () => {
                    console.log('Hiding loading overlay');
                    loadingOverlay.classList.add('hidden');
                    loadingOverlay.style.display = 'none';
                    loadingOverlay.style.opacity = '0';
                    loadingOverlay.style.visibility = 'hidden';
                    loadingOverlay.style.pointerEvents = 'none';
                };
                
                // ✅ FIX: For saved records, try localStorage first, then API response
                let diskFilename;
                if (savedRecord && savedRecord.diskFilename) {
                    diskFilename = savedRecord.diskFilename;
                    console.log('Using disk filename from localStorage:', diskFilename);
                } else {
                    diskFilename = data.disk_filename || data.filename;
                    console.log('Using disk filename from API:', diskFilename);
                }
                
                const videoSrc = `/stream/${diskFilename}`;
                console.log('Final video src:', videoSrc);
                
                // Create a race between video loading and timeout
                const loadVideo = new Promise((resolve, reject) => {
                    let hasResolved = false;
                    
                    const handleSuccess = () => {
                        if (!hasResolved) {
                            hasResolved = true;
                            console.log('Video loaded successfully');
                            cleanup();
                            resolve();
                        }
                    };
                    
                    const handleError = (e) => {
                        if (!hasResolved) {
                            hasResolved = true;
                            console.error('Video loading error details:', {
                                error: e,
                                videoSrc: videoElementFresh.src,
                                networkState: videoElementFresh.networkState,
                                readyState: videoElementFresh.readyState,
                                errorCode: videoElementFresh.error ? videoElementFresh.error.code : 'none',
                                errorMessage: videoElementFresh.error ? videoElementFresh.error.message : 'none'
                            });
                            cleanup();
                            reject(new Error('Video failed to load: ' + (videoElementFresh.error ? videoElementFresh.error.message : 'Unknown error')));
                        }
                    };
                    
                    const cleanup = () => {
                        videoElementFresh.removeEventListener('loadeddata', handleSuccess);
                        videoElementFresh.removeEventListener('canplay', handleSuccess);
                        videoElementFresh.removeEventListener('error', handleError);
                    };
                    
                    // Attach event listeners
                    videoElementFresh.addEventListener('loadeddata', handleSuccess, { once: true });
                    videoElementFresh.addEventListener('canplay', handleSuccess, { once: true });
                    videoElementFresh.addEventListener('error', handleError, { once: true });
                    
                    // Set source and load
                    videoElementFresh.src = videoSrc;
                    videoElementFresh.load();
                });
                
                // Create timeout promise (5 seconds)
                const timeout = new Promise((resolve) => {
                    setTimeout(() => {
                        console.log('Video loading timeout - proceeding anyway');
                        resolve();
                    }, 5000);
                });
                
                // Wait for whichever completes first
                try {
                    await Promise.race([loadVideo, timeout]);
                } catch (error) {
                    console.error('Video load error (continuing anyway):', error);
                } finally {
                    // ALWAYS hide overlay
                    hideLoadingOverlay();
                }

                // ✅ FIX: Set current process data with correct values
                // Priority: total_duration > duration > 0
                const totalDuration = data.total_duration || data.duration || 0;
                
                currentProcessData = {
                    id: jobId,
                    jobId: jobId,
                    fileName: data.original_filename || data.filename || 'Video',
                    diskFilename: diskFilename,           // Disk filename for operations
                    startTime: data.start_time || new Date(),
                    totalDuration: totalDuration,         // ✅ Store actual duration
                    video_url: data.video_url
                };
                
                console.log('Set currentProcessData: ', {
                    ...currentProcessData,
                    totalDuration: totalDuration + ' seconds (' + formatDuration(totalDuration) + ')'
                });
                
                // Convert results to array if it's an object with numeric keys
                let results = data.results;
                if (results && typeof results === 'object') {
                    // Remove progress key if it exists
                    if (results.progress) {
                        delete results.progress;
                    }
                    
                    // Convert object to array if needed
                    if (!Array.isArray(results)) {
                        results = Object.values(results).filter(item => item && typeof item === 'object' && item.song);
                    }
                }

                currentSongResults = results || [];
                console.log('Set currentSongResults:', currentSongResults.length, 'songs');

                displaySongResults(currentSongResults, data.lyric_results);

                // Ensure song-results area is sized appropriately after rendering
                adjustSongResultsHeight();

                // If this is a saved cuesheet, hide the Save All button (can't re-save)
                if (typeof saveAllBtn !== 'undefined' && saveAllBtn) {
                    if (savedRecord && savedRecord.isSaved) {
                        saveAllBtn.style.display = 'none';
                    } else {
                        saveAllBtn.style.display = '';
                    }
                }

            } catch (error) {
                console.error('Error loading job data:', error);
                
                // Make absolutely sure overlay is hidden on error
                const loadingOverlay = document.getElementById('videoLoadingOverlay');
                if (loadingOverlay) {
                    loadingOverlay.classList.add('hidden');
                    loadingOverlay.style.display = 'none';
                }
                
                // Show error message
                const messageBox = document.createElement('div');
                messageBox.className = 'fixed top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-red-600 text-white p-4 rounded-lg shadow-lg z-50';
                messageBox.textContent = 'Could not load job data. Please try again. Error: ' + error.message;
                document.body.appendChild(messageBox);
                setTimeout(() => messageBox.remove(), 3000);
            }
        }

            function getYouTubeVideoId(url) {
                const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
                const match = url.match(regExp);
                if (match && match[2].length === 11) {
                    return match[2];
                }
                return null;
            }

        });

        
    </script>

</body>

</html>