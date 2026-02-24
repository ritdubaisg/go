<?php
declare(strict_types=1);

// Config
const CSV_URL = "https://docs.google.com/spreadsheets/d/e/SHEET_ID/pub?gid=0&single=true&output=csv";
const SQLITE_PATH = __DIR__ . "/cache.sqlite";
const CACHE_TTL = 3600; // seconds (3600 = 1 hour)

// Get slug from query
$slug = $_GET["slug"] ?? "";
if ($slug === "") {
  header("Content-Type: text/plain; charset=utf-8");
  echo "Usage: shortener.php?slug={slug}\n";
  exit();
}

// Connect to SQLite
$pdo = new PDO("sqlite:" . SQLITE_PATH);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Create mappings table if needed
$pdo->exec("
    CREATE TABLE IF NOT EXISTS mappings (
        slug TEXT PRIMARY KEY,
        url TEXT NOT NULL,
        updated_at INTEGER
    )
");

// Refresh cache if stale
$lastUpdated =
  (int) ($pdo->query("SELECT MAX(updated_at) FROM mappings")->fetchColumn() ?:
  0);
$forceRefresh = time() - $lastUpdated > CACHE_TTL;

if ($forceRefresh) {
  // Try to fetch CSV with better error handling
  $csv = false;

  // Try file_get_contents first
  if (ini_get("allow_url_fopen")) {
    $csv = @file_get_contents(CSV_URL);
  }

  // Try cURL if file_get_contents failed
  if ($csv === false && function_exists("curl_init")) {
    $ch = curl_init(CSV_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $csv = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
      $csv = false;
    }
  }

  if ($csv !== false) {
    $rows = parse_csv($csv);
    if ($rows) {
      $pdo->beginTransaction();
      $pdo->exec("DELETE FROM mappings");
      $insert = $pdo->prepare(
        "INSERT INTO mappings (slug, url, updated_at) VALUES (:slug, :url, :updated_at)",
      );
      $now = time();
      foreach ($rows as $r) {
        $slugVal = trim($r["slug"] ?? "");
        $urlVal = trim($r["url"] ?? "");
        if ($slugVal === "" || $urlVal === "") {
          continue;
        }
        $insert->execute([
          ":slug" => $slugVal,
          ":url" => $urlVal,
          ":updated_at" => $now,
        ]);
      }
      $pdo->commit();
    }
  }
}

// Lookup slug
$stmt = $pdo->prepare("SELECT url FROM mappings WHERE slug = :slug");
$stmt->execute([":slug" => $slug]);
$url = $stmt->fetchColumn();

// If slug not found and cache wasn't just refreshed, try refreshing once
if (!$url && !$forceRefresh) {
  // Try to fetch CSV with better error handling
  $csv = false;

  // Try file_get_contents first
  if (ini_get("allow_url_fopen")) {
    $csv = @file_get_contents(CSV_URL);
  }

  // Try cURL if file_get_contents failed
  if ($csv === false && function_exists("curl_init")) {
    $ch = curl_init(CSV_URL);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    $csv = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
      $csv = false;
    }
  }

  if ($csv !== false) {
    $rows = parse_csv($csv);
    if ($rows) {
      $pdo->beginTransaction();
      $pdo->exec("DELETE FROM mappings");
      $insert = $pdo->prepare(
        "INSERT INTO mappings (slug, url, updated_at) VALUES (:slug, :url, :updated_at)",
      );
      $now = time();
      foreach ($rows as $r) {
        $slugVal = trim($r["slug"] ?? "");
        $urlVal = trim($r["url"] ?? "");
        if ($slugVal === "" || $urlVal === "") {
          continue;
        }
        $insert->execute([
          ":slug" => $slugVal,
          ":url" => $urlVal,
          ":updated_at" => $now,
        ]);
      }
      $pdo->commit();

      // Try lookup again
      $stmt->execute([":slug" => $slug]);
      $url = $stmt->fetchColumn();
    }
  }
}

if (!$url) {
  http_response_code(404);
  header("Content-Type: text/html; charset=utf-8");
  echo '<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 - Not Found</title>
    <style>
        body {
            font-family: "Comic Sans MS", cursive, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
            max-width: 600px;
        }
        h1 {
            font-size: 72px;
            margin: 0;
            color: #667eea;
            animation: wiggle 1s ease-in-out infinite;
        }
        @keyframes wiggle {
            0%, 100% { transform: rotate(-3deg); }
            50% { transform: rotate(3deg); }
        }
        h2 {
            font-size: 28px;
            margin: 20px 0 10px;
            color: #333;
        }
        p {
            color: #666;
            line-height: 1.8;
            font-size: 18px;
        }
        .slug {
            background: #f5f5f5;
            padding: 8px 16px;
            border-radius: 6px;
            font-family: monospace;
            color: #d63031;
            display: inline-block;
            margin: 10px 0;
            font-weight: bold;
        }
        img {
            max-width: 100%;
            border-radius: 12px;
            margin: 20px 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }
        .quote {
            font-style: italic;
            color: #999;
            margin-top: 20px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>404</h1>
        <img src="https://http.cat/404" alt="404 Cat" />
        <h2>the link wasnt found</h2>
        <p>Genuinely dont know where the link went, <span class="slug">' .
    htmlspecialchars($slug, ENT_QUOTES, "UTF-8") .
    '</span> doesn\'t exist in my database.</p>
        <p>I looked everywhere (even under the couch) but couldn\'t find it.</p>
        <p class="quote">"Look, I don\'t get paid enough for this. Actually, I don\'t get paid at all. I\'m a free PHP script."</p>
    </div>
</body>
</html>';
  exit();
}

// Redirect
header("Location: $url", true, 302);
exit();

/**
 * Parse CSV string into associative array
 */
function parse_csv(string $csv): array
{
  $lines = preg_split('/\r\n|\n|\r/', trim($csv));
  $rows = [];
  $f = fopen("php://memory", "r+");
  fwrite($f, $csv);
  rewind($f);
  $header = null;
  while (($data = fgetcsv($f, 0, ",", '"', "\\")) !== false) {
    if ($header === null) {
      $header = array_map("strtolower", $data);
      continue;
    }
    $assoc = [];
    for ($i = 0; $i < count($header); $i++) {
      $assoc[$header[$i]] = $data[$i] ?? "";
    }
    $rows[] = $assoc;
  }
  fclose($f);
  return $rows;
}
