# 🎵 PHP MP3 Downloader

A simple yet powerful PHP-based MP3 downloader with both CLI and web interfaces. Download MP3 files from any URL with validation, progress tracking, and file management features.

## Features

- ✅ **Dual Interface**: Command-line (CLI) and web browser interface
- ✅ **Progress Tracking**: Real-time download progress display
- ✅ **MP3 Validation**: Verifies file format before saving
- ✅ **File Management**: View and manage downloaded files
- ✅ **Safe Downloads**: Filename sanitization and security checks
- ✅ **Configurable**: Easy configuration via config file
- ✅ **Batch Downloads**: Download multiple files at once (CLI)
- ✅ **Error Handling**: Comprehensive error handling and validation

## Requirements

- PHP 7.4 or higher
- cURL extension enabled
- Write permissions for the download directory

## Installation

1. Clone or download this repository:
```bash
git clone <repository-url>
cd crypto-game
```

2. Make the CLI script executable (Linux/Mac):
```bash
chmod +x download.php
```

3. Create the downloads directory:
```bash
mkdir downloads
```

4. Configure your settings (optional):
```bash
# Edit config.php to customize settings
nano config.php
```

## Usage

### Web Interface

1. Start a PHP development server:
```bash
php -S localhost:8000
```

2. Open your browser and navigate to:
```
http://localhost:8000
```

3. Enter the MP3 URL and click "Download MP3"

4. View your downloaded files in the "Downloaded Files" section

### Command Line Interface (CLI)

#### Basic Usage

Download an MP3 file:
```bash
php download.php -u https://example.com/song.mp3
```

#### Custom Filename

Specify a custom filename:
```bash
php download.php -u https://example.com/song.mp3 -f my_favorite_song.mp3
```

#### Custom Download Directory

Save to a specific directory:
```bash
php download.php -u https://example.com/song.mp3 -d /path/to/music
```

#### Combined Options

```bash
php download.php -u https://example.com/song.mp3 -f song.mp3 -d ./music
```

#### Using Long Options

```bash
php download.php --url=https://example.com/song.mp3 --file=song.mp3 --dir=./music
```

#### Help

Display help information:
```bash
php download.php -h
# or
php download.php --help
```

## Configuration

Edit `config.php` to customize the downloader behavior:

```php
return [
    // Download directory
    'download_dir' => './downloads',

    // Maximum file size (100MB)
    'max_file_size' => 100 * 1024 * 1024,

    // Connection timeout (5 minutes)
    'timeout' => 300,

    // User agent string
    'user_agent' => 'Mozilla/5.0...',

    // Validate MP3 format
    'validate_mp3' => true,

    // More options...
];
```

## File Structure

```
crypto-game/
├── download.php      # CLI downloader and core class
├── index.php         # Web interface
├── config.php        # Configuration file
├── downloads/        # Default download directory
└── README.md         # This file
```

## Security Features

- URL validation before downloading
- Filename sanitization to prevent path traversal
- Content-type verification
- MP3 header validation
- File size limits
- SSL certificate verification
- Safe file handling

## MP3 Validation

The downloader validates MP3 files by checking:

1. **ID3 Tags**: Looks for ID3 tag headers
2. **MP3 Frame Sync**: Validates MP3 frame synchronization bytes
3. **Content-Type**: Checks HTTP Content-Type headers

If a file fails validation, a warning is displayed but the file is still saved (in case of false negatives).

## Error Handling

The downloader handles various error scenarios:

- Invalid URLs
- Network timeouts
- HTTP errors (404, 403, etc.)
- File size limit exceeded
- Write permission errors
- Invalid file formats

## Examples

### Example 1: Download from Direct URL
```bash
php download.php -u https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3
```

### Example 2: Download with Custom Name
```bash
php download.php -u https://example.com/audio.mp3 -f "My Podcast Episode.mp3"
```

### Example 3: Web Interface
1. Start server: `php -S localhost:8000`
2. Open browser: `http://localhost:8000`
3. Enter URL: `https://example.com/song.mp3`
4. Click "Download MP3"

## Troubleshooting

### cURL Not Installed

**Error**: `Call to undefined function curl_init()`

**Solution**: Install PHP cURL extension:
```bash
# Ubuntu/Debian
sudo apt-get install php-curl

# CentOS/RHEL
sudo yum install php-curl

# macOS
brew install php
```

### Permission Denied

**Error**: `Failed to save file`

**Solution**: Grant write permissions:
```bash
chmod 755 downloads
```

### SSL Certificate Errors

**Error**: `SSL certificate problem`

**Solution**: Disable SSL verification in `config.php` (not recommended for production):
```php
'verify_ssl' => false,
```

### File Already Exists

**CLI**: You'll be prompted to overwrite (y), skip (n), or rename (r)

**Web**: The file will be renamed automatically with a counter suffix

## Performance Tips

1. **Increase timeout** for large files:
```php
'timeout' => 600, // 10 minutes
```

2. **Increase maximum file size**:
```php
'max_file_size' => 500 * 1024 * 1024, // 500MB
```

3. **Disable validation** for faster downloads:
```php
'validate_mp3' => false,
```

## PHP Extensions

Required PHP extensions:
- `curl` - For downloading files
- `json` - For parsing (usually built-in)
- `mbstring` - For string handling (optional but recommended)

Check installed extensions:
```bash
php -m
```

## License

This project is open source and available for personal and commercial use.

## Contributing

Contributions are welcome! Please feel free to submit pull requests or open issues.

## Support

If you encounter any issues or have questions:
1. Check the troubleshooting section above
2. Review the configuration options in `config.php`
3. Open an issue in the repository

## Changelog

### Version 1.0.0
- Initial release
- CLI interface with progress tracking
- Web interface with file management
- MP3 validation
- Configurable settings
- Comprehensive error handling

## Disclaimer

This tool is for downloading MP3 files that you have the legal right to download. Always respect copyright laws and terms of service of the websites you download from.

---

Made with ❤️ using PHP
