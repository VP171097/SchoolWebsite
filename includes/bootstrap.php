<?php
declare(strict_types=1);

$GLOBALS['cfg'] = require __DIR__ . '/config.php';

function cfg(string $path, $default = null) {
    $v = $GLOBALS['cfg'];
    foreach (explode('.', $path) as $k) {
        if (!is_array($v) || !array_key_exists($k, $v)) return $default;
        $v = $v[$k];
    }
    return $v;
}

function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}

function csrf_ok(?string $t): bool {
    start_session();
    return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t);
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = cfg('db_path');
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0750, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA journal_mode=WAL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS enquiries (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        parent_name TEXT NOT NULL,
        phone TEXT NOT NULL,
        email TEXT,
        child_name TEXT,
        class_applying TEXT NOT NULL,
        visit_date TEXT,
        message TEXT,
        source TEXT,
        status TEXT NOT NULL DEFAULT "new",
        ip_hash TEXT
    )');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_enq_created ON enquiries(created_at)');
    return $pdo;
}

/** Classes offered in the enquiry form. Edit to match the school. */
function class_options(): array {
    return ['Nursery','LKG','UKG','Class 1','Class 2','Class 3','Class 4','Class 5',
            'Class 6','Class 7','Class 8','Class 9','Class 10'];
}
