<?php
/**
 * Database Connection (PDO) — Sugar Byte
 * Uses prepared statements and strict error handling.
 */

declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'sugar_byte_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function get_pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        ensure_seed_passwords($pdo);
    } catch (PDOException $e) {
        http_response_code(500);
        exit(
            '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
            . '<title>Database Connection Error — Sugar Byte</title></head>'
            . '<body style="font-family:system-ui,sans-serif;max-width:640px;margin:3rem auto;padding:1.5rem;background:#FFFDF9;color:#1C1917;border:2px solid #B45309;border-radius:8px;">'
            . '<h1>Database Connection Unavailable</h1>'
            . '<p>Could not connect to <code>sugar_byte_db</code>. Please ensure MySQL is running in XAMPP and you have imported <code>database/sugar_byte.sql</code>.</p>'
            . '</body></html>'
        );
    }

    return $pdo;
}

/**
 * Converts initial SQL seed markers ('SEED_NEEDS_HASH:...') into real PHP
 * password_hash() bcrypt digests on first connection so password_verify() works
 * seamlessly out of the box.
 */
function ensure_seed_passwords(PDO $pdo): void
{
    $stmt = $pdo->query("SELECT user_id, password_hash FROM users WHERE password_hash LIKE 'SEED_NEEDS_HASH:%'");
    $rows = $stmt->fetchAll();
    if (!$rows) {
        return;
    }

    $update = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE user_id = :id');
    foreach ($rows as $row) {
        $plain = substr($row['password_hash'], strlen('SEED_NEEDS_HASH:'));
        $hash = password_hash($plain, PASSWORD_DEFAULT);
        $update->execute([
            ':hash' => $hash,
            ':id'   => (int) $row['user_id'],
        ]);
    }
}
