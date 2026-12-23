<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once dirname(__DIR__) . '/app/Support.php';

$name = trim((string) ($argv[1] ?? ''));
$email = strtolower(trim((string) ($argv[2] ?? '')));
$password = (string) getenv('NORTHCREST_ADMIN_PASSWORD');

if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 16) {
    fwrite(STDERR, "Usage: NORTHCREST_ADMIN_PASSWORD='strong-password' php create-admin.php 'Admin Name' admin@example.com\n");
    exit(2);
}

try {
    $pdo = nfc_db();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $existing = $stmt->fetchColumn();

    if ($existing) {
        $pdo->prepare("UPDATE users SET name = ?, role = 'admin', email_verified = 1, is_active = 1, archived_at = NULL, password_hash = ? WHERE id = ?")
            ->execute([$name, password_hash($password, PASSWORD_DEFAULT), $existing]);
        fwrite(STDOUT, "Existing user promoted to Northcrest administrator.\n");
    } else {
        $id = nfc_uuid();
        $pdo->prepare("INSERT INTO users (id, name, email, password_hash, account_type, role, email_verified, is_active) VALUES (?, ?, ?, ?, 'personal', 'admin', 1, 1)")
            ->execute([$id, $name, $email, password_hash($password, PASSWORD_DEFAULT)]);
        fwrite(STDOUT, "Northcrest administrator created.\n");
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Administrator provisioning failed. Check the private configuration and server error log.\n");
    exit(1);
}
