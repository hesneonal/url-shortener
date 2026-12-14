<?php
// =============================================================
// redirect.php — Menangani redirect dari alias ke URL asli
// Diakses lewat: domainmu.com/shortener/aB3xK
// (di-rewrite oleh .htaccess supaya tidak perlu ?alias=aB3xK)
// =============================================================

// Kredensial dibaca dari .env di folder yang sama, tidak ditulis di kode.
$envPath = __DIR__ . '/.env';
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0 || strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value, " \t\n\r\0\x0B\"'");
    }
}
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_NAME', $_ENV['DB_NAME'] ?? '');
define('DB_USER', $_ENV['DB_USER'] ?? '');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');
define('DB_CHARSET', $_ENV['DB_CHARSET'] ?? 'utf8mb4');

function getDB(): PDO {
    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    return new PDO($dsn, DB_USER, DB_PASS, $options);
}

$alias = trim($_GET['alias'] ?? '');

if (empty($alias)) {
    http_response_code(404);
    echo '404 — alias tidak ditemukan.';
    exit;
}

try {
    $db   = getDB();
    $stmt = $db->prepare('SELECT id, original_url FROM links WHERE alias = :alias');
    $stmt->execute([':alias' => $alias]);
    $link = $stmt->fetch();

    if (!$link) {
        http_response_code(404);
        echo '404 — link tidak ditemukan atau sudah dihapus.';
        exit;
    }

    // Tambah klik counter (fire and forget, tidak perlu ditunggu)
    $update = $db->prepare('UPDATE links SET clicks = clicks + 1 WHERE id = :id');
    $update->execute([':id' => $link['id']]);

    // Redirect ke URL asli
    header('Location: ' . $link['original_url'], true, 302);
    exit;

} catch (PDOException $e) {
    http_response_code(500);
    echo 'Terjadi kesalahan pada server.';
    exit;
}
