<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Song Database</title>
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
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            background: white;
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        h1 {
            color: #333;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: transform 0.2s;
        }
        .btn:hover {
            transform: translateY(-2px);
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
        }
        .song-table {
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        th, td {
            padding: 15px;
            text-align: left;
        }
        tbody tr {
            border-bottom: 1px solid #f0f0f0;
        }
        tbody tr:hover {
            background: #f9f9f9;
        }
        .badge {
            display: inline-block;
            padding: 4px 12px;
            background: #667eea;
            color: white;
            border-radius: 12px;
            font-size: 12px;
        }
        .btn-delete {
            padding: 6px 12px;
            background: #dc3545;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-delete:hover {
            background: #c82333;
        }
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div>
                <h1>🎵 Song Database</h1>
                <p style="color: #666; margin-top: 5px;">
                    Total: {{ $songs->total() }} songs
                </p>
            </div>
            <a href="{{ route('songs.upload') }}" class="btn">+ Upload New Song</a>
        </div>
        
        @if(session('success'))
            <div class="alert alert-success">
                ✓ {{ session('success') }}
            </div>
        @endif
        
        <div class="song-table">
            @if($songs->count() > 0)
                <table>
                    <thead>
                        <tr>
                            <th>Song Title</th>
                            <th>Fingerprints</th>
                            <th>Added</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($songs as $song)
                            <tr>
                                <td><strong>{{ $song->szsongtitle }}</strong></td>
                                <td>
                                    <span class="badge">
                                        {{ number_format($song->fingerprint_count) }} fingerprints
                                    </span>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($song->created_at)->format('M d, Y H:i') }}</td>
                                <td>
                                    <form action="{{ route('songs.delete', $song->szsongid) }}" 
                                          method="POST" 
                                          onsubmit="return confirm('Are you sure you want to delete this song?');"
                                          style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-delete">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                
                <div class="pagination">
                    {{ $songs->links() }}
                </div>
            @else
                <div class="empty-state">
                    <h2>No songs yet</h2>
                    <p>Upload your first song to start building your database</p>
                    <a href="{{ route('songs.upload') }}" class="btn" style="margin-top: 20px;">
                        Upload First Song
                    </a>
                </div>
            @endif
        </div>
    </div>
</body>
</html>