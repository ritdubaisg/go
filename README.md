
# GO

A Google Sheets-based URL shortener running with PHP and SQLite.

![Google Sheets screenshot](docs/sheet.png)
![SQLite screenshot](docs/sqlite.png)

---

## Why did we build this

Event QR codes often require dynamic URL management, especially when the target URLs may change frequently. After a series of incidents where using third-party services rendered QR codes unusable due to unexpected billing charges mid-event, we decided to build our own solution. 

Using a Google Sheet allows non-technical team members to easily update URL mappings without needing access to the server or database. RIT Dubai's current website and other infrastructure run on servers that miraculously support PHP and SQLite, making this solution a perfect fit for our needs.

Go basically does the following cool things:

- Uses a **public Google Sheet** (CSV export) as the source for URL mappings.
- **Caches mappings locally** for fast lookups with a configurable Time-To-Live (TTL).
- Automatically refreshes the cache when it becomes stale or on a cache miss.
- Protects sensitive files and routes requests appropriately using `.htaccess`.

## Setup

### Prerequisites

- **Web Server**: Apache with `mod_rewrite` enabled.
- **PHP**: Version 7.4 or higher.
- **SQLite**: Enabled in your PHP installation.
- **Google Sheets**: A public Google Sheet with two columns: `slug` and `url`.

### Installation

1. Clone or download this repository to your web server's document root.
2. Ensure the following directory structure:
   ```
   /go/
     ├── .htaccess
     ├── go/
         ├── .htaccess
         ├── index.php
   ```

3. Set the correct permissions for the SQLite database:
   ```bash
   chmod 777 go/cache.sqlite
   ```

### Configuration

Edit the `index.php` file to configure the following constants:

- **`CSV_URL`**: The public URL of your Google Sheet in CSV format.
  ```php
  const CSV_URL = 'https://docs.google.com/spreadsheets/d/e/your-sheet-id/pub?gid=0&single=true&output=csv';
  ```

- **`SQLITE_PATH`**: Path to the SQLite database file.
  ```php
  const SQLITE_PATH = __DIR__ . '/cache.sqlite';
  ```

- **`CACHE_TTL`**: Time-to-live for the cache in seconds (default: 3600 seconds = 1 hour).
  ```php
  const CACHE_TTL = 3600;
  ```


### Apache Configuration

#### Root `.htaccess` (`/.htaccess`):
```apache
# Let /go/ requests bypass Angular rewrites
RewriteCond %{REQUEST_URI} ^/go/
RewriteRule ^ - [L]
```

#### Subdirectory `.htaccess` (`/go/.htaccess`):
```apache
# Enable URL rewriting
RewriteEngine On

# Protect sensitive files
<FilesMatch "(?i)\.(sqlite|log|bak|ini|conf|config\.php)$">
    Require all denied
</FilesMatch>

# Route /go/{slug} to index.php
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^([a-zA-Z0-9_-]+)/?$ index.php?slug=$1 [L,QSA]
```

### Usage

1. Add mappings to your Google Sheet:
   - Column `slug`: The short URL identifier (e.g., `example`).
   - Column `url`: The full URL to redirect to (e.g., `https://example.com`).

2. Access the shortener:
   - Example: `https://yourdomain.com/go/example` will redirect to the corresponding full URL.

## Caveats

- Ensure your Google Sheet is publicly accessible. If it's private, the script won't be able to fetch the data. Because its public, anyone can view the URL mappings, so avoid including sensitive information in the sheet.
- The cache refreshes automatically after the TTL expires. If you update the Google Sheet frequently, consider lowering the TTL.
- Ensure the SQLite database file (`cache.sqlite`) is writable by the web server.
- If the Google Sheet is unavailable or the cache cannot be refreshed, the script will continue using the existing cache.
