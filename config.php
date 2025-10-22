<?php
/**
 * PHP MP3 Downloader - Configuration File
 */

return [
    // Download directory where MP3 files will be saved
    'download_dir' => './downloads',

    // Maximum file size in bytes (100MB default)
    'max_file_size' => 100 * 1024 * 1024,

    // Connection timeout in seconds
    'timeout' => 300,

    // User agent for HTTP requests
    'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36',

    // Allowed file extensions
    'allowed_extensions' => ['mp3', 'MP3'],

    // Enable debug mode (shows detailed errors)
    'debug_mode' => false,

    // Auto-create download directory if it doesn't exist
    'auto_create_dir' => true,

    // Verify SSL certificates (set to false if you have SSL issues, not recommended)
    'verify_ssl' => true,

    // Follow redirects
    'follow_redirects' => true,

    // Maximum number of redirects to follow
    'max_redirects' => 5,

    // Validate MP3 file format
    'validate_mp3' => true,

    // Overwrite existing files without prompting (web only, CLI always prompts)
    'auto_overwrite' => false,
];
