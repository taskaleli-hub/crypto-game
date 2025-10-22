<?php
/**
 * PHP MP3 Downloader - Web Interface
 * A web-based interface to download MP3 files from URLs
 */

require_once 'download.php';

// Configuration
$config = [
    'download_dir' => './downloads',
    'max_file_size' => 100 * 1024 * 1024, // 100MB
];

// Handle download request
$message = '';
$messageType = '';
$downloadedFile = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['url'])) {
    $url = trim($_POST['url']);
    $filename = !empty($_POST['filename']) ? trim($_POST['filename']) : null;

    if (empty($url)) {
        $message = 'Please provide a URL.';
        $messageType = 'error';
    } else {
        try {
            $downloader = new MP3Downloader($config);
            $filepath = $downloader->download($url, $filename);
            $message = 'Download successful!';
            $messageType = 'success';
            $downloadedFile = basename($filepath);
        } catch (Exception $e) {
            $message = 'Error: ' . htmlspecialchars($e->getMessage());
            $messageType = 'error';
        }
    }
}

// Get list of downloaded files
$downloadedFiles = [];
if (is_dir($config['download_dir'])) {
    $files = scandir($config['download_dir']);
    foreach ($files as $file) {
        if ($file !== '.' && $file !== '..' && is_file($config['download_dir'] . '/' . $file)) {
            $filepath = $config['download_dir'] . '/' . $file;
            $downloadedFiles[] = [
                'name' => $file,
                'size' => filesize($filepath),
                'date' => filemtime($filepath),
            ];
        }
    }
    // Sort by date, newest first
    usort($downloadedFiles, fn($a, $b) => $b['date'] - $a['date']);
}

function formatBytes($bytes) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= (1 << (10 * $pow));
    return round($bytes, 2) . ' ' . $units[$pow];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP MP3 Downloader</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            padding: 30px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        input[type="text"] {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            transition: transform 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn:active {
            transform: translateY(0);
        }

        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .files-list {
            margin-top: 20px;
        }

        .files-list h3 {
            margin-bottom: 15px;
            color: #333;
        }

        .file-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px;
            border: 1px solid #e0e0e0;
            border-radius: 5px;
            margin-bottom: 10px;
            background: #f9f9f9;
        }

        .file-info {
            flex: 1;
        }

        .file-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }

        .file-meta {
            font-size: 0.85em;
            color: #666;
        }

        .file-actions a {
            color: #667eea;
            text-decoration: none;
            padding: 6px 15px;
            border: 1px solid #667eea;
            border-radius: 4px;
            font-size: 0.9em;
            transition: all 0.2s;
        }

        .file-actions a:hover {
            background: #667eea;
            color: white;
        }

        .no-files {
            text-align: center;
            color: #999;
            padding: 20px;
            font-style: italic;
        }

        .hint {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }

        .feature-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .feature {
            padding: 15px;
            background: #f0f4ff;
            border-radius: 5px;
            text-align: center;
        }

        .feature strong {
            display: block;
            color: #667eea;
            margin-bottom: 5px;
        }

        @media (max-width: 600px) {
            .header h1 {
                font-size: 1.8em;
            }

            .card {
                padding: 20px;
            }

            .file-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .file-actions {
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎵 PHP MP3 Downloader</h1>
            <p>Download MP3 files from any URL</p>
        </div>

        <div class="card">
            <?php if ($message): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo $message; ?>
                    <?php if ($messageType === 'success' && $downloadedFile): ?>
                        <br><strong>File:</strong> <?php echo htmlspecialchars($downloadedFile); ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="url">MP3 URL *</label>
                    <input type="text" id="url" name="url" placeholder="https://example.com/song.mp3" required>
                    <div class="hint">Enter the direct URL to an MP3 file</div>
                </div>

                <div class="form-group">
                    <label for="filename">Custom Filename (optional)</label>
                    <input type="text" id="filename" name="filename" placeholder="my_song.mp3">
                    <div class="hint">Leave empty to use the original filename</div>
                </div>

                <button type="submit" class="btn">Download MP3</button>
            </form>
        </div>

        <div class="card">
            <h3>Features</h3>
            <div class="feature-list">
                <div class="feature">
                    <strong>✓ Fast Downloads</strong>
                    <span>Efficient file downloading</span>
                </div>
                <div class="feature">
                    <strong>✓ Validation</strong>
                    <span>MP3 format verification</span>
                </div>
                <div class="feature">
                    <strong>✓ Safe Storage</strong>
                    <span>Secure file handling</span>
                </div>
                <div class="feature">
                    <strong>✓ File Management</strong>
                    <span>View & download history</span>
                </div>
            </div>
        </div>

        <?php if (!empty($downloadedFiles)): ?>
        <div class="card">
            <div class="files-list">
                <h3>Downloaded Files (<?php echo count($downloadedFiles); ?>)</h3>
                <?php foreach ($downloadedFiles as $file): ?>
                <div class="file-item">
                    <div class="file-info">
                        <div class="file-name"><?php echo htmlspecialchars($file['name']); ?></div>
                        <div class="file-meta">
                            <?php echo formatBytes($file['size']); ?> •
                            <?php echo date('Y-m-d H:i:s', $file['date']); ?>
                        </div>
                    </div>
                    <div class="file-actions">
                        <a href="<?php echo $config['download_dir'] . '/' . urlencode($file['name']); ?>" download>
                            Download
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="card">
            <div class="no-files">No files downloaded yet</div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
