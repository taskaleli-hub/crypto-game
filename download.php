#!/usr/bin/env php
<?php
/**
 * PHP MP3 Downloader - CLI Version
 * A command-line tool to download MP3 files from URLs
 */

class MP3Downloader {
    private $downloadDir;
    private $maxFileSize;
    private $timeout;
    private $userAgent;

    public function __construct($config = []) {
        $this->downloadDir = $config['download_dir'] ?? './downloads';
        $this->maxFileSize = $config['max_file_size'] ?? 100 * 1024 * 1024; // 100MB default
        $this->timeout = $config['timeout'] ?? 300; // 5 minutes
        $this->userAgent = $config['user_agent'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36';

        // Create download directory if it doesn't exist
        if (!is_dir($this->downloadDir)) {
            mkdir($this->downloadDir, 0755, true);
        }
    }

    /**
     * Download an MP3 file from a URL
     */
    public function download($url, $filename = null) {
        // Validate URL
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new Exception("Invalid URL provided: $url");
        }

        // Determine filename
        if ($filename === null) {
            $filename = $this->getFilenameFromUrl($url);
        }

        // Ensure .mp3 extension
        if (!preg_match('/\.mp3$/i', $filename)) {
            $filename .= '.mp3';
        }

        // Sanitize filename
        $filename = $this->sanitizeFilename($filename);
        $filepath = $this->downloadDir . '/' . $filename;

        // Check if file already exists
        if (file_exists($filepath)) {
            $choice = $this->promptOverwrite($filename);
            if ($choice === 'n') {
                echo "Download cancelled.\n";
                return false;
            } elseif ($choice === 'r') {
                $filename = $this->getUniqueFilename($filename);
                $filepath = $this->downloadDir . '/' . $filename;
            }
        }

        echo "Downloading: $url\n";
        echo "Saving to: $filepath\n\n";

        // Initialize cURL
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_USERAGENT, $this->userAgent);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeout);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_NOPROGRESS, false);
        curl_setopt($ch, CURLOPT_PROGRESSFUNCTION, [$this, 'progressCallback']);

        // Execute download
        $data = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        $error = curl_error($ch);
        curl_close($ch);

        echo "\n"; // New line after progress

        // Check for errors
        if ($data === false) {
            throw new Exception("Download failed: $error");
        }

        if ($httpCode !== 200) {
            throw new Exception("HTTP Error: $httpCode");
        }

        // Validate content type (if available)
        if ($contentType && !$this->isAudioContent($contentType)) {
            echo "Warning: Content type is '$contentType', may not be an audio file.\n";
        }

        // Check file size
        $fileSize = strlen($data);
        if ($fileSize > $this->maxFileSize) {
            throw new Exception("File size ($fileSize bytes) exceeds maximum allowed ({$this->maxFileSize} bytes)");
        }

        // Validate MP3 header
        if (!$this->isValidMP3($data)) {
            echo "Warning: File may not be a valid MP3 file.\n";
        }

        // Save file
        if (file_put_contents($filepath, $data) === false) {
            throw new Exception("Failed to save file to $filepath");
        }

        echo "✓ Download complete!\n";
        echo "File saved: $filepath\n";
        echo "File size: " . $this->formatBytes($fileSize) . "\n";

        return $filepath;
    }

    /**
     * Download multiple MP3 files from a list
     */
    public function downloadBatch($urls) {
        $results = [];
        $total = count($urls);

        echo "Starting batch download of $total files...\n\n";

        foreach ($urls as $index => $url) {
            $num = $index + 1;
            echo "[$num/$total] ";

            try {
                $filepath = $this->download($url);
                $results[] = ['url' => $url, 'status' => 'success', 'file' => $filepath];
            } catch (Exception $e) {
                echo "✗ Error: " . $e->getMessage() . "\n";
                $results[] = ['url' => $url, 'status' => 'failed', 'error' => $e->getMessage()];
            }

            echo "\n";
        }

        // Summary
        $successful = count(array_filter($results, fn($r) => $r['status'] === 'success'));
        $failed = $total - $successful;

        echo "=" . str_repeat("=", 50) . "\n";
        echo "Batch download complete!\n";
        echo "Successful: $successful\n";
        echo "Failed: $failed\n";

        return $results;
    }

    /**
     * Progress callback for cURL
     */
    public function progressCallback($resource, $downloadSize, $downloaded, $uploadSize, $uploaded) {
        if ($downloadSize > 0) {
            $progress = ($downloaded / $downloadSize) * 100;
            $bar = $this->createProgressBar($progress);
            $downloadedFormatted = $this->formatBytes($downloaded);
            $totalFormatted = $this->formatBytes($downloadSize);

            echo "\rProgress: $bar " . sprintf("%.1f%%", $progress) .
                 " ($downloadedFormatted / $totalFormatted)";
        }
    }

    /**
     * Create a progress bar
     */
    private function createProgressBar($percent, $width = 30) {
        $filled = (int)($width * $percent / 100);
        $empty = $width - $filled;
        return '[' . str_repeat('=', $filled) . str_repeat(' ', $empty) . ']';
    }

    /**
     * Format bytes to human-readable size
     */
    private function formatBytes($bytes) {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        return round($bytes, 2) . ' ' . $units[$pow];
    }

    /**
     * Extract filename from URL
     */
    private function getFilenameFromUrl($url) {
        $path = parse_url($url, PHP_URL_PATH);
        $filename = basename($path);

        if (empty($filename) || $filename === '/') {
            $filename = 'download_' . time() . '.mp3';
        }

        return $filename;
    }

    /**
     * Sanitize filename
     */
    private function sanitizeFilename($filename) {
        // Remove any path traversal attempts
        $filename = basename($filename);
        // Remove or replace invalid characters
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        return $filename;
    }

    /**
     * Get unique filename if file exists
     */
    private function getUniqueFilename($filename) {
        $pathinfo = pathinfo($filename);
        $basename = $pathinfo['filename'];
        $extension = $pathinfo['extension'] ?? '';
        $counter = 1;

        while (file_exists($this->downloadDir . '/' . $filename)) {
            $filename = $basename . '_' . $counter . ($extension ? '.' . $extension : '');
            $counter++;
        }

        return $filename;
    }

    /**
     * Prompt user about overwriting existing file
     */
    private function promptOverwrite($filename) {
        echo "File '$filename' already exists. Overwrite? (y/n/r for rename): ";
        $handle = fopen("php://stdin", "r");
        $line = fgets($handle);
        fclose($handle);
        return strtolower(trim($line));
    }

    /**
     * Check if content type is audio
     */
    private function isAudioContent($contentType) {
        return stripos($contentType, 'audio') !== false ||
               stripos($contentType, 'mpeg') !== false ||
               stripos($contentType, 'mp3') !== false;
    }

    /**
     * Validate MP3 file by checking header
     */
    private function isValidMP3($data) {
        if (strlen($data) < 3) {
            return false;
        }

        // Check for ID3 tag
        if (substr($data, 0, 3) === 'ID3') {
            return true;
        }

        // Check for MP3 frame sync (0xFF 0xFB or 0xFF 0xFA)
        $byte1 = ord($data[0]);
        $byte2 = ord($data[1]);

        if ($byte1 === 0xFF && ($byte2 === 0xFB || $byte2 === 0xFA || $byte2 === 0xF3 || $byte2 === 0xF2)) {
            return true;
        }

        return false;
    }
}

// CLI Interface
if (php_sapi_name() === 'cli') {
    echo "PHP MP3 Downloader\n";
    echo "==================\n\n";

    // Parse command line arguments
    $options = getopt("u:f:d:h", ["url:", "file:", "dir:", "help"]);

    if (isset($options['h']) || isset($options['help']) || $argc < 2) {
        echo "Usage:\n";
        echo "  php download.php -u <url> [-f <filename>] [-d <directory>]\n";
        echo "  php download.php --url=<url> [--file=<filename>] [--dir=<directory>]\n\n";
        echo "Options:\n";
        echo "  -u, --url       URL of the MP3 file to download (required)\n";
        echo "  -f, --file      Custom filename for the downloaded file\n";
        echo "  -d, --dir       Download directory (default: ./downloads)\n";
        echo "  -h, --help      Show this help message\n\n";
        echo "Examples:\n";
        echo "  php download.php -u https://example.com/song.mp3\n";
        echo "  php download.php -u https://example.com/song.mp3 -f my_song.mp3\n";
        echo "  php download.php --url=https://example.com/song.mp3 --dir=/music\n\n";
        exit(0);
    }

    $url = $options['u'] ?? $options['url'] ?? null;
    $filename = $options['f'] ?? $options['file'] ?? null;
    $dir = $options['d'] ?? $options['dir'] ?? './downloads';

    if (!$url) {
        echo "Error: URL is required. Use -h for help.\n";
        exit(1);
    }

    try {
        $config = ['download_dir' => $dir];
        $downloader = new MP3Downloader($config);
        $downloader->download($url, $filename);
        exit(0);
    } catch (Exception $e) {
        echo "Error: " . $e->getMessage() . "\n";
        exit(1);
    }
}
