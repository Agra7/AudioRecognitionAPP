<!DOCTYPE html>
<html>

<head>
    <link href="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.css" rel="stylesheet" />
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Song Database</title>
    <style>
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 8px;
        }

        ::-webkit-scrollbar-track {
            background: #1f2937;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb {
            background: #4b5563;
            border-radius: 4px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #6b7280;
        }

        .search-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .song-row {
            transition: all 0.2s ease;
        }

        .song-row:hover {
            background-color: #1f2937 !important;
            transform: none;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in {
            animation: fadeIn 0.3s ease-out;
        }

        /* Sorting button styles */
        .sort-btn {
            background: none;
            border: none;
            color: inherit;
            cursor: pointer;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            transition: all 0.2s ease;
            text-transform: uppercase;
        }

        .sort-btn:hover {
            color: #60a5fa;
        }

        .sort-arrow {
            font-size: 0.75rem;
            min-width: 1.5rem;
            text-align: right;
        }
    </style>
</head>

<body class="flex h-full w-auto min-h-screen bg-gray-900">
    <script src="https://cdn.jsdelivr.net/npm/flowbite@3.1.2/dist/flowbite.min.js"></script>
    
    <div class="flex-col flex w-full bg-gray-900 p-8 gap-6">
        <!-- Header -->
        <div class="flex items-center justify-between mb-2">
            <div>
                <h1 class="text-4xl font-bold text-white mb-2">Song Database</h1>
                <p class="text-gray-400">Browse all available songs in the system</p>
            </div>
            <div class="flex gap-3">
            <a href="{{ route('songs.upload') }}"
               class="bg-green-600 hover:bg-green-700 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200">
                + Add Songs
            </a>
            <a href="{{ route('dashboard') }}" 
               class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-3 rounded-lg font-medium transition-colors duration-200 flex items-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Dashboard
            </a>
            </div>
        </div>

        <!-- Search and Stats Bar -->
        <div class="bg-gray-800 rounded-lg p-6 shadow-lg">
            <div class="flex flex-col md:flex-row gap-4 items-center justify-between">
                <div class="flex-1 w-full md:w-auto">
                    <div class="relative">
                        <input type="text" 
                               id="searchInput" 
                               placeholder="Search songs by title, composer, or performer..." 
                               class="search-input w-full bg-gray-700 text-white px-4 py-3 pl-14 rounded-lg border border-gray-600 focus:border-blue-500 transition-all duration-200">
                        <svg class="w-5 h-5 text-gray-400 absolute left-6 top-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
                <div class="flex gap-4 items-center">
                    <div class="bg-gray-700 px-6 py-3 rounded-lg">
                        <span class="text-gray-400 text-sm">Total Songs:</span>
                        <span class="text-white font-bold text-lg ml-2" id="totalCount">{{ $songs->total() }}</span>
                    </div>
                    <div class="bg-gray-700 px-6 py-3 rounded-lg">
                        <span class="text-gray-400 text-sm">Active Songs:</span>
                        <span class="text-green-400 font-bold text-lg ml-2" id="activeCount">{{ $songs->total() }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Songs Table -->
        <div class="bg-gray-800 rounded-lg shadow-lg overflow-hidden">
            <div class="overflow-x-hidden">
                <div class="max-h-[65vh] overflow-y-auto">
                    <table class="w-full">
                        <thead class="bg-gray-900 sticky top-0 z-10">
                            <tr>
                                <th class="text-left px-6 py-4 text-gray-300 font-semibold uppercase text-sm tracking-wider border-b border-gray-700">
                                    #
                                </th>
                                <th class="text-left px-6 py-4 text-gray-300 font-semibold uppercase text-sm tracking-wider border-b border-gray-700">
                                    <button class="sort-btn" data-sort-key="title">
                                        <span>Song Title</span><span class="sort-arrow"></span>
                                    </button>
                                </th>
                                <th class="text-left px-6 py-4 text-gray-300 font-semibold uppercase text-sm tracking-wider border-b border-gray-700">
                                    <button class="sort-btn" data-sort-key="composer">
                                        <span>Composer ID</span><span class="sort-arrow"></span>
                                    </button>
                                </th>
                                <th class="text-left px-6 py-4 text-gray-300 font-semibold uppercase text-sm tracking-wider border-b border-gray-700">
                                    <button class="sort-btn" data-sort-key="performer">
                                        <span>Performer ID</span><span class="sort-arrow"></span>
                                    </button>
                                </th>
                                <th class="text-left px-6 py-4 text-gray-300 font-semibold uppercase text-sm tracking-wider border-b border-gray-700">
                                    <button class="sort-btn" data-sort-key="created">
                                        <span>Created</span><span class="sort-arrow"></span>
                                    </button>
                                </th>
                                <th class="text-center px-6 py-4 text-gray-300 font-semibold uppercase text-sm tracking-wider border-b border-gray-700">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody id="songsTableBody">
                            @forelse($songs as $index => $song)
                            <tr class="song-row border-b border-gray-700 {{ $index % 2 == 0 ? 'bg-gray-800' : 'bg-gray-750' }} fade-in" 
                                data-title="{{ strtolower($song->szsongtitle) }}" 
                                data-composer="{{ strtolower($song->szcomposerid ?? '') }}" 
                                data-performer="{{ strtolower($song->szperformerid ?? '') }}"
                                data-created="{{ $song->dtmcreated ? $song->dtmcreated->timestamp : 0 }}">
                                <td class="px-6 py-4 text-gray-400 font-mono text-sm">
                                    {{ $songs->firstItem() + $index }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-white font-semibold">{{ $song->szsongtitle }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-gray-300 text-sm">{{ $song->szcomposerid ?? '—' }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-gray-300 text-sm">{{ $song->szperformerid ?? '—' }}</span>
                                </td>
                                <td class="px-6 py-4 text-gray-400 text-sm">
                                    {{ $song->dtmcreated ? $song->dtmcreated->format('M d, Y') : '—' }}
                                </td>
                                <td class="px-6 py-4 text-center whitespace-nowrap">
                                    <a href="{{ route('songs.lyrics.edit', $song->szsongid) }}" class="inline-flex items-center px-3 py-2 mr-1 {{ $song->lyric ? 'bg-green-700 hover:bg-green-600' : 'bg-gray-600 hover:bg-gray-500' }} text-white text-sm font-medium rounded-lg transition-colors duration-200">{{ $song->lyric ? 'Lyrics' : '+ Lyrics' }}</a>
                                    <button type="button" data-song-id="{{ $song->szsongid }}" class="delete-song-btn inline-flex items-center px-3 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center">
                                    <div class="flex flex-col items-center justify-center gap-3">
                                        <svg class="w-16 h-16 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/>
                                        </svg>
                                        <p class="text-gray-400 text-lg">No songs found in the database</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Pagination + Per-page selector (always visible) -->
            @php
                $perPage = (int) request()->get('per_page', 50);
                $allowedSizes = [50,100,250,500];
                if (!in_array($perPage, $allowedSizes)) $perPage = 50;
            @endphp
            <div class="bg-gray-900 px-6 py-4 border-t border-gray-700">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-2">
                            <span class="text-gray-400 text-sm mr-2">Per page:</span>
                            @foreach($allowedSizes as $size)
                                <button type="button" data-size="{{ $size }}" class="per-page-btn px-3 py-2 rounded-lg text-sm {{ $perPage == $size ? 'bg-blue-600 text-white' : 'bg-gray-700 text-white hover:bg-gray-600' }}">{{ $size }}</button>
                            @endforeach
                        </div>

                        <div id="showingText" class="text-gray-400 text-sm">
                            Showing <span id="firstItem" class="font-semibold text-white">{{ $songs->firstItem() ?? 0 }}</span> to 
                            <span id="lastItem" class="font-semibold text-white">{{ $songs->lastItem() ?? ($songs->total() > 0 ? $songs->total() : 0) }}</span> of 
                            <span id="totalItems" class="font-semibold text-white">{{ $songs->total() }}</span> songs
                        </div>
                    </div>

                    <div class="flex gap-2">
                        @php
                            $curPage = $songs->currentPage();
                            $prevPage = max(1, $curPage - 1);
                            $nextPage = min($songs->lastPage() ?: $curPage, $curPage + 1);
                        @endphp

                        <button id="prevPageBtn" type="button" data-page="{{ $prevPage }}" class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-lg transition-colors duration-200" @if($songs->onFirstPage()) disabled @endif>Previous</button>

                        <button id="nextPageBtn" type="button" data-page="{{ $nextPage }}" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors duration-200" @if(!$songs->hasMorePages()) disabled @endif>Next</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- No Results Message (Hidden by default) -->
        <div id="noResults" class="hidden bg-gray-800 rounded-lg p-12 text-center">
            <svg class="w-20 h-20 text-gray-600 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <h3 class="text-xl font-semibold text-white mb-2">No songs found</h3>
            <p class="text-gray-400">Try adjusting your search query</p>
        </div>
    </div>

    <script>
        // Search functionality
        const searchInput = document.getElementById('searchInput');
        const tableBody = document.getElementById('songsTableBody');
        const noResults = document.getElementById('noResults');
        const activeCount = document.getElementById('activeCount');

        // Sorting state
        const sortState = { key: null, dir: 1 };

        function clearSortArrows() {
            document.querySelectorAll('.sort-arrow').forEach(el => el.textContent = '');
            document.querySelectorAll('.sort-arrow-left').forEach(el => el.textContent = '');
        }

        function setArrow(key, dir) {
            clearSortArrows();
            const btn = document.querySelector(`.sort-btn[data-sort-key="${key}"]`);
            if (btn) {
                const arrow = btn.querySelector('.sort-arrow');
                if (arrow) arrow.textContent = dir === 1 ? ' ▲' : ' ▼';
            }
        }

        // Sort table
        function sortTable(key, dir) {
            const rows = Array.from(tableBody.querySelectorAll('.song-row'));
            rows.sort((a, b) => {
                let va, vb;
                
                if (key === 'title') {
                    va = a.dataset.title || '';
                    vb = b.dataset.title || '';
                } else if (key === 'composer') {
                    va = a.dataset.composer || '';
                    vb = b.dataset.composer || '';
                } else if (key === 'performer') {
                    va = a.dataset.performer || '';
                    vb = b.dataset.performer || '';
                } else if (key === 'created') {
                    va = parseInt(a.dataset.created) || 0;
                    vb = parseInt(b.dataset.created) || 0;
                }

                if (va < vb) return -1 * dir;
                if (va > vb) return 1 * dir;
                return 0;
            });

            // Re-append rows in sorted order
            rows.forEach(row => tableBody.appendChild(row));
        }

        // Add click handlers to sort buttons
        document.querySelectorAll('.sort-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const key = btn.getAttribute('data-sort-key');
                if (!key) return;
                
                // Toggle direction if same key, otherwise reset to ascending
                if (sortState.key === key) {
                    sortState.dir *= -1;
                } else {
                    sortState.key = key;
                    sortState.dir = 1;
                }
                
                sortTable(key, sortState.dir);
                setArrow(key, sortState.dir);
            });
        });

        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();
            const rows = tableBody.querySelectorAll('.song-row');
            let visibleCount = 0;

            rows.forEach(row => {
                const title = row.dataset.title || '';
                const composer = row.dataset.composer || '';
                const performer = row.dataset.performer || '';
                
                const matches = title.includes(searchTerm) || 
                               composer.includes(searchTerm) || 
                               performer.includes(searchTerm);

                if (matches) {
                    row.style.display = '';
                    visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            // Update active count
            activeCount.textContent = visibleCount;

            // Show/hide no results message
            if (visibleCount === 0 && searchTerm !== '') {
                noResults.classList.remove('hidden');
                tableBody.parentElement.parentElement.classList.add('hidden');
            } else {
                noResults.classList.add('hidden');
                tableBody.parentElement.parentElement.classList.remove('hidden');
            }
        });

        // Add fade-in animation on load
        document.addEventListener('DOMContentLoaded', function() {
            const rows = document.querySelectorAll('.song-row');
            rows.forEach((row, index) => {
                setTimeout(() => {
                    row.style.opacity = '0';
                    row.style.animation = `fadeIn 0.3s ease-out ${index * 0.02}s forwards`;
                }, 10);
            });
        });

        // --- AJAX Pagination (no full page reload) ---
        (function() {
            const prevBtn = document.getElementById('prevPageBtn');
            const nextBtn = document.getElementById('nextPageBtn');
            const perPageBtns = Array.from(document.querySelectorAll('.per-page-btn'));
            const tbody = document.getElementById('songsTableBody');
            const firstItemEl = document.getElementById('firstItem');
            const lastItemEl = document.getElementById('lastItem');
            const totalItemsEl = document.getElementById('totalItems');
            const searchEl = document.getElementById('searchInput');

            let currentPerPage = {{ $perPage }};

            function escapeHtml(str) {
                if (!str) return '';
                return String(str).replace(/[&<>"'`]/g, function (s) {
                    return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;','`':'&#96;'})[s];
                });
            }

            function renderRows(items, meta) {
                tbody.innerHTML = '';
                const firstBase = meta.first_item || ((meta.current_page - 1) * meta.per_page) + 1;
                items.forEach((it, i) => {
                    const rowNum = firstBase + i;
                    const tr = document.createElement('tr');
                    tr.className = 'song-row border-b border-gray-700 bg-gray-800 fade-in';
                    tr.setAttribute('data-title', (it.szsongtitle || '').toLowerCase());
                    tr.setAttribute('data-composer', (it.szcomposerid || '').toLowerCase());
                    tr.setAttribute('data-performer', (it.szperformerid || '').toLowerCase());
                    tr.setAttribute('data-created', it.dtmcreated || 0);
                    tr.innerHTML = `
                        <td class="px-6 py-4 text-gray-400 font-mono text-sm">${rowNum}</td>
                        <td class="px-6 py-4"><div class="text-white font-semibold">${escapeHtml(it.szsongtitle || '')}</div></td>
                        <td class="px-6 py-4"><span class="text-gray-300 text-sm">${escapeHtml(it.szcomposerid || '—')}</span></td>
                        <td class="px-6 py-4"><span class="text-gray-300 text-sm">${escapeHtml(it.szperformerid || '—')}</span></td>
                        <td class="px-6 py-4 text-gray-400 text-sm">${ it.dtmcreated ? new Date(it.dtmcreated * 1000).toLocaleDateString(undefined, { month: 'short', day: '2-digit', year: 'numeric' }) : '—' }</td>
                        <td class="px-6 py-4 text-center whitespace-nowrap">
                            <a href="/songs/${encodeURIComponent(it.szsongid || '')}/lyrics" class="inline-flex items-center px-3 py-2 mr-1 ${it.has_lyrics ? 'bg-green-700 hover:bg-green-600' : 'bg-gray-600 hover:bg-gray-500'} text-white text-sm font-medium rounded-lg transition-colors duration-200">${it.has_lyrics ? 'Lyrics' : '+ Lyrics'}</a>
                            <button type="button" data-song-id="${escapeHtml(it.szsongid || '')}" class="delete-song-btn inline-flex items-center px-3 py-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium rounded-lg transition-colors duration-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                </svg>
                            </button>
                        </td>
                    `;
                    tbody.appendChild(tr);
                });

                // update meta UI
                if (firstItemEl) firstItemEl.textContent = meta.first_item ?? 0;
                if (lastItemEl) lastItemEl.textContent = meta.last_item ?? 0;
                if (totalItemsEl) totalItemsEl.textContent = meta.total ?? 0;

                // prev/next state
                if (prevBtn) {
                    prevBtn.dataset.page = Math.max(1, (meta.current_page || 1) - 1);
                    prevBtn.disabled = (meta.current_page || 1) <= 1;
                }
                if (nextBtn) {
                    nextBtn.dataset.page = Math.min(meta.last_page || (meta.current_page || 1), (meta.current_page || 1) + 1);
                    nextBtn.disabled = (meta.current_page || 1) >= (meta.last_page || (meta.current_page || 1));
                }

                // highlight per-page
                perPageBtns.forEach(b => {
                    const size = parseInt(b.dataset.size, 10);
                    if (size === meta.per_page) {
                        b.classList.remove('bg-gray-700', 'hover:bg-gray-600');
                        b.classList.add('bg-blue-600', 'text-white');
                    } else {
                        b.classList.remove('bg-blue-600');
                        b.classList.add('bg-gray-700', 'text-white', 'hover:bg-gray-600');
                    }
                });

                currentPerPage = meta.per_page || currentPerPage;

                // reapply client-side search filter if active
                if (searchEl && searchEl.value.trim() !== '') {
                    searchEl.dispatchEvent(new Event('input'));
                }
            }

            function fetchPage(page, perPage) {
                const per = perPage || currentPerPage;
                const url = `${window.location.pathname}?per_page=${per}&page=${page}`;
                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(r => {
                        if (!r.ok) throw new Error('Network response was not ok');
                        return r.json();
                    })
                    .then(json => {
                        renderRows(json.items || [], json.meta || {});
                    })
                    .catch(err => {
                        console.error('Failed to load page:', err);
                    });
            }

            // wire buttons
            if (prevBtn) prevBtn.addEventListener('click', () => { fetchPage(parseInt(prevBtn.dataset.page, 10) || 1); });
            if (nextBtn) nextBtn.addEventListener('click', () => { fetchPage(parseInt(nextBtn.dataset.page, 10) || 1); });
            perPageBtns.forEach(b => {
                b.addEventListener('click', () => {
                    const size = parseInt(b.dataset.size, 10) || currentPerPage;
                    fetchPage(1, size);
                });
            });

            // Delete song handler (event delegation)
            document.addEventListener('click', function(e) {
                if (e.target.closest('.delete-song-btn')) {
                    const btn = e.target.closest('.delete-song-btn');
                    const songId = btn.dataset.songId;
                    if (!songId) return;

                    if (confirm('Are you sure you want to delete this song?')) {
                        btn.disabled = true;
                        btn.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

                        fetch(`/songs/delete/${songId}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                                'Accept': 'application/json'
                            }
                        })
                        .then(r => r.json())
                        .then(json => {
                            if (json.success) {
                                // Remove row from DOM
                                const row = btn.closest('tr');
                                row.style.opacity = '0';
                                setTimeout(() => row.remove(), 300);
                            } else {
                                alert('Failed to delete song: ' + (json.message || 'Unknown error'));
                                btn.disabled = false;
                                btn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
                            }
                        })
                        .catch(err => {
                            console.error('Delete error:', err);
                            alert('Failed to delete song');
                            btn.disabled = false;
                            btn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>';
                        });
                    }
                }
            });
        })();
    </script>

</body>

</html>
