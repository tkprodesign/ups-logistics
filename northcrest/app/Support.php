<?php
declare(strict_types=1);

// Northcrest staging file re-sync.

function nfc_config(): array
{
    static $config;
    if (is_array($config)) {
        return $config;
    }

    $path = getenv('NORTHCREST_APP_CONFIG') ?: dirname(__DIR__) . '/database/.private/northcrest-private.php';
    if (!is_file($path)) {
        throw new RuntimeException('Northcrest private application configuration is missing.');
    }

    $loaded = require $path;
    if (!is_array($loaded)) {
        throw new RuntimeException('Northcrest private application configuration is invalid.');
    }

    $config = array_merge([
        'db_host' => getenv('NORTHCREST_DB_HOST') ?: ($loaded['db_host'] ?? $loaded['host'] ?? ''),
        'db_name' => getenv('NORTHCREST_DB_NAME') ?: ($loaded['db_name'] ?? $loaded['name'] ?? ''),
        'db_user' => getenv('NORTHCREST_DB_USER') ?: ($loaded['db_user'] ?? $loaded['user'] ?? ''),
        'db_pass' => getenv('NORTHCREST_DB_PASS') ?: ($loaded['db_pass'] ?? $loaded['pass'] ?? ''),
        'app_url' => getenv('NORTHCREST_APP_URL') ?: ($loaded['app_url'] ?? ''),
        'mail_from' => getenv('NORTHCREST_MAIL_FROM') ?: ($loaded['mail_from'] ?? ''),
        'mail_from_name' => $loaded['mail_from_name'] ?? 'Northcrest Bank',
        'upload_max_bytes' => $loaded['upload_max_bytes'] ?? 5242880,
    ], $loaded);

    if (($config['db_name'] ?? '') !== 'b4_41126489_nfc') {
        throw new RuntimeException('Northcrest database identity check failed.');
    }
    foreach (['db_host', 'db_user', 'db_pass'] as $key) {
        if (!isset($config[$key]) || $config[$key] === '') {
            throw new RuntimeException('Northcrest database configuration is incomplete.');
        }
    }

    return $config;
}

function nfc_db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $c = nfc_config();
    $dsn = 'mysql:host=' . $c['db_host'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $c['db_user'], $c['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $actual = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($actual !== 'b4_41126489_nfc') {
        throw new RuntimeException('Connected database identity check failed.');
    }
    return $pdo;
}

function nfc_start_session(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");
    header('Cache-Control: no-store, private');
    header('Pragma: no-cache');

    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/northcrest/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('NORTHCRESTSESSID');
    session_start();
}

function nfc_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function nfc_uuid(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
    $hex = bin2hex($bytes);
    return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
}

function nfc_csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function nfc_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . nfc_e(nfc_csrf_token()) . '">';
}

function nfc_verify_csrf(): void
{
    $sent = (string) ($_POST['_csrf'] ?? '');
    $known = (string) ($_SESSION['_csrf'] ?? '');
    if ($sent === '' || $known === '' || !hash_equals($known, $sent)) {
        http_response_code(419);
        throw new RuntimeException('Your session expired. Reload the page and try again.');
    }
}

function nfc_flash(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function nfc_take_flash(): ?array
{
    $flash = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return is_array($flash) ? $flash : null;
}

function nfc_redirect(string $route): void
{
    $parts = explode('&', $route, 2);
    $url = '?r=' . rawurlencode($parts[0]);
    if (isset($parts[1])) {
        parse_str($parts[1], $query);
        $url .= '&' . http_build_query($query);
    }
    header('Location: ' . $url, true, 303);
    exit;
}

function nfc_current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = nfc_db()->prepare('SELECT id, name, email, role, email_verified, is_active, archived_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if (!$user || !(int) $user['is_active'] || $user['archived_at'] !== null || !(int) $user['email_verified']) {
        unset($_SESSION['user_id']);
        return null;
    }
    return $user;
}

function nfc_require_auth(): array
{
    $user = nfc_current_user();
    if (!$user) {
        nfc_flash('error', 'Please sign in to continue.');
        nfc_redirect('login');
    }
    return $user;
}

function nfc_require_admin(): array
{
    $user = nfc_require_auth();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        throw new RuntimeException('You do not have permission to access this page.');
    }
    return $user;
}

function nfc_send_email(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !function_exists('curl_init')) {
        return false;
    }

    // Reuse the sibling Veteran Logistics Group mail configuration.
    // This file is server-private and must never be copied into this repository.
    $legacyMailConfigPath = dirname(__DIR__, 2) . '/common-sections/email-secrets.php';
    if (!is_file($legacyMailConfigPath)) {
        error_log('Northcrest mail: shared mail configuration is unavailable.');
        return false;
    }

    $mailConfig = require $legacyMailConfigPath;
    if (!is_array($mailConfig)) {
        error_log('Northcrest mail: shared mail configuration is invalid.');
        return false;
    }

    $apiKey = trim((string) ($mailConfig['RESEND_API_KEY'] ?? ''));
    $from = trim((string) ($mailConfig['NOREPLY_FROM_EMAIL'] ?? 'noreply@veteranlogisticsgroup.us'));
    if ($apiKey === '' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        error_log('Northcrest mail: shared Resend credentials or sender are missing.');
        return false;
    }

    $safeSubject = trim(str_replace(["\\r", "\\n"], '', $subject));
    if ($safeSubject === '') {
        return false;
    }

    $htmlBody = nl2br(nfc_e($body), false);
    $payload = [
        'from' => 'Northcrest Bank <' . $from . '>',
        'to' => [$to],
        'subject' => $safeSubject,
        'text' => $body,
        'html' => '<!doctype html><html lang="en"><body style="margin:0;padding:32px;background:#f4f7fb;font-family:Arial,sans-serif;color:#152943"><main style="max-width:600px;margin:auto;padding:32px;background:#fff;border:1px solid #dce5ef"><p style="font-weight:bold;letter-spacing:1px;color:#102b5c">NORTHCREST BANK</p><div style="font-size:15px;line-height:1.7">' . $htmlBody . '</div><p style="margin-top:32px;color:#68788d;font-size:12px">Northcrest Bank · Secure application portal</p></main></body></html>',
    ];

    $ch = curl_init('https://api.resend.com/emails');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        error_log('Northcrest mail: Resend delivery request failed (HTTP ' . $httpCode . ').' . ($curlError !== '' ? ' ' . $curlError : ''));
        return false;
    }

    return true;
}

function nfc_render(string $title, string $content): void
{
    $user = nfc_current_user();
    $flash = nfc_take_flash();
    $brand = '<a class="brand" href="?r=home">NORTHCREST<span> BANK</span></a>';
    $nav = $user
        ? '<a href="?r=dashboard">Dashboard</a>' . ($user['role'] === 'admin' ? '<a href="?r=admin">KYC review</a>' : '') . '<form class="inline" method="post" action="?r=logout">' . nfc_csrf_field() . '<button class="link-button">Sign out</button></form>'
        : '<a href="?r=login">Sign in</a><a class="nav-cta" href="?r=signup">Open an application</a>';

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . nfc_e($title) . ' · Northcrest Bank</title><link rel="stylesheet" href="assets/app.css"></head><body><header class="site-header"><div class="header-inner">' . $brand . '<nav>' . $nav . '</nav></div></header><main class="container">';
    if ($flash) {
        echo '<div class="notice ' . nfc_e($flash['type']) . '">' . nfc_e($flash['message']) . '</div>';
    }
    echo $content;
    echo '</main><footer class="site-footer">Northcrest Bank · Secure application portal <span>Concept and onboarding environment — not a live banking or payment service.</span></footer></body></html>';
}
