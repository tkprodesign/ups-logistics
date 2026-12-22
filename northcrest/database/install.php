<?php
declare(strict_types=1);

/**
 * Northcrest Bank — MySQL schema installer.
 * Run from CLI, or submit the private installer key by POST in a protected
 * hosting environment. Credentials must live outside the repository.
 * This creates tables only in b4_41126489_nfc; it never touches UPS Express.
 */
const NORTHCREST_EXPECTED_DATABASE = 'b4_41126489_nfc';

function northcrestConfig(): array
{
    // Northcrest-only private config inside this site's htdocs tree.
    // The .private directory is denied by its own .htaccess file.
    $path = getenv('NORTHCREST_DB_CONFIG') ?: __DIR__ . '/.private/northcrest-private.php';
    if (is_file($path)) {
        $config = require $path;
        if (!is_array($config)) {
            throw new RuntimeException('Private database config must return an array.');
        }
        return $config;
    }

    return [
        'host' => getenv('NORTHCREST_DB_HOST') ?: 'sql201.byethost4.com',
        'name' => getenv('NORTHCREST_DB_NAME') ?: 'b4_41126489_nfc',
        'user' => getenv('NORTHCREST_DB_USER') ?: 'b4_41126489',
        'pass' => getenv('NORTHCREST_DB_PASS') ?: '',
        'install_key' => getenv('NORTHCREST_INSTALL_KEY') ?: '',
    ];
}

function northcrestAuthorize(array $config): void
{
    if (PHP_SAPI === 'cli') return;
    $expected = (string)($config['install_key'] ?? '');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!doctype html><meta name="viewport" content="width=device-width"><title>Northcrest setup</title><style>body{background:#0b1018;color:#eee;font:16px system-ui;max-width:620px;margin:50px auto;padding:20px}main{background:#121b28;padding:25px;border:1px solid #345;border-radius:12px}input{display:block;width:100%;padding:12px;margin:12px 0;background:#0b1018;color:white;border:1px solid #567;box-sizing:border-box}button{padding:12px 18px;background:#f28a24;border:0;border-radius:7px;font-weight:bold}.warn{color:#ffb86b}</style><main><h1>Northcrest Database Setup</h1><p>This protected setup creates/verifies the 12 Northcrest tables. Existing records are preserved.</p>';
        if ($expected === '') echo '<p class="warn">NORTHCREST_INSTALL_KEY is not configured in the private server configuration.</p>';
        else echo '<form method="post"><label>Private installer key<input type="password" name="install_key" required autocomplete="current-password"></label><button type="submit">Create / Verify Tables</button></form>';
        echo '</main>';
        exit;
    }
    $provided = (string)($_POST['install_key'] ?? '');
    if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Forbidden: private installer key is missing or invalid.');
    }
}

function northcrestSchema(): array
{
    return [
        'users' => <<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id CHAR(36) NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    account_type VARCHAR(20) NOT NULL,
    email_verified TINYINT(1) NOT NULL DEFAULT 0,
    totp_enabled TINYINT(1) NOT NULL DEFAULT 0,
    totp_secret TEXT NULL,
    phone VARCHAR(30) NULL,
    address TEXT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'customer',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    archived_at DATETIME NULL,
    archive_reason TEXT NULL,
    archived_by CHAR(36) NULL,
    avatar_url LONGTEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_active (role, is_active),
    KEY idx_users_archived_at (archived_at),
    CONSTRAINT fk_users_archived_by FOREIGN KEY (archived_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'otp_codes' => <<<'SQL'
CREATE TABLE IF NOT EXISTS otp_codes (
    id CHAR(36) NOT NULL,
    user_id CHAR(36) NULL,
    code VARCHAR(255) NOT NULL,
    type VARCHAR(30) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_otp_codes_user_type (user_id, type, used, expires_at),
    CONSTRAINT fk_otp_codes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'refresh_tokens' => <<<'SQL'
CREATE TABLE IF NOT EXISTS refresh_tokens (
    id CHAR(36) NOT NULL,
    user_id CHAR(36) NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    revoked TINYINT(1) NOT NULL DEFAULT 0,
    remember TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_refresh_tokens_hash (token_hash),
    KEY idx_refresh_tokens_user (user_id),
    KEY idx_refresh_tokens_expiry (expires_at, revoked),
    CONSTRAINT fk_refresh_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'accounts' => <<<'SQL'
CREATE TABLE IF NOT EXISTS accounts (
    id CHAR(36) NOT NULL,
    user_id CHAR(36) NOT NULL,
    name VARCHAR(100) NOT NULL,
    type VARCHAR(30) NOT NULL,
    routing_number VARCHAR(9) NOT NULL,
    account_number VARCHAR(20) NOT NULL,
    balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    available DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    currency CHAR(3) NOT NULL DEFAULT 'USD',
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    closed_at DATETIME NULL,
    close_reason TEXT NULL,
    closed_by CHAR(36) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_accounts_account_number (account_number),
    KEY idx_accounts_user (user_id),
    KEY idx_accounts_status (status),
    KEY idx_accounts_user_currency (user_id, currency),
    CONSTRAINT fk_accounts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_accounts_closed_by FOREIGN KEY (closed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'transactions' => <<<'SQL'
CREATE TABLE IF NOT EXISTS transactions (
    id CHAR(36) NOT NULL,
    account_id CHAR(36) NOT NULL,
    name VARCHAR(255) NOT NULL,
    category VARCHAR(50) NOT NULL,
    amount DECIMAL(14,2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'completed',
    occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    initiated_by VARCHAR(10) NOT NULL DEFAULT 'user',
    metadata JSON NULL,
    tx_type VARCHAR(20) NOT NULL DEFAULT 'transaction',
    admin_reason TEXT NULL,
    reversal_of CHAR(36) NULL,
    reversed_by CHAR(36) NULL,
    admin_id CHAR(36) NULL,
    PRIMARY KEY (id),
    KEY idx_transactions_account (account_id),
    KEY idx_transactions_occurred (occurred_at),
    KEY idx_transactions_status (status),
    KEY idx_transactions_initiated_by (initiated_by),
    KEY idx_transactions_tx_type (tx_type),
    KEY idx_transactions_reversal_of (reversal_of),
    KEY idx_transactions_admin_id (admin_id),
    CONSTRAINT fk_transactions_account FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
    CONSTRAINT fk_transactions_reversal_of FOREIGN KEY (reversal_of) REFERENCES transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_transactions_reversed_by FOREIGN KEY (reversed_by) REFERENCES transactions(id) ON DELETE SET NULL,
    CONSTRAINT fk_transactions_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'statements' => <<<'SQL'
CREATE TABLE IF NOT EXISTS statements (
    id CHAR(36) NOT NULL,
    account_id CHAR(36) NOT NULL,
    period VARCHAR(30) NOT NULL,
    file_url TEXT NULL,
    opening_balance DECIMAL(14,2) NULL,
    closing_balance DECIMAL(14,2) NULL,
    generated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_statements_account_period (account_id, period),
    KEY idx_statements_account (account_id),
    CONSTRAINT fk_statements_account FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'beneficiaries' => <<<'SQL'
CREATE TABLE IF NOT EXISTS beneficiaries (
    id CHAR(36) NOT NULL,
    user_id CHAR(36) NOT NULL,
    name VARCHAR(255) NOT NULL,
    nickname VARCHAR(100) NULL,
    routing_number VARCHAR(9) NOT NULL,
    account_number VARCHAR(20) NOT NULL,
    last_paid_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_beneficiaries_user (user_id),
    CONSTRAINT fk_beneficiaries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'notifications' => <<<'SQL'
CREATE TABLE IF NOT EXISTS notifications (
    id CHAR(36) NOT NULL,
    user_id CHAR(36) NOT NULL,
    title VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    kind VARCHAR(20) NOT NULL DEFAULT 'info',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    entity_type VARCHAR(30) NULL,
    entity_id CHAR(36) NULL,
    metadata JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user (user_id),
    KEY idx_notifications_user_read (user_id, is_read, created_at),
    KEY idx_notifications_entity (entity_type, entity_id),
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'site_settings' => <<<'SQL'
CREATE TABLE IF NOT EXISTS site_settings (
    `key` VARCHAR(50) NOT NULL,
    value TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'transaction_edits' => <<<'SQL'
CREATE TABLE IF NOT EXISTS transaction_edits (
    id CHAR(36) NOT NULL,
    transaction_id CHAR(36) NOT NULL,
    admin_id CHAR(36) NULL,
    old_name TEXT NOT NULL,
    new_name TEXT NOT NULL,
    old_category VARCHAR(50) NULL,
    new_category VARCHAR(50) NULL,
    reason TEXT NOT NULL,
    edited_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_transaction_edits_tx (transaction_id),
    KEY idx_transaction_edits_admin (admin_id),
    CONSTRAINT fk_transaction_edits_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    CONSTRAINT fk_transaction_edits_admin FOREIGN KEY (admin_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'schema_migrations' => <<<'SQL'
CREATE TABLE IF NOT EXISTS schema_migrations (
    version VARCHAR(100) NOT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (version)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
        'sync_activity_logs' => <<<'SQL'
CREATE TABLE IF NOT EXISTS sync_activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sync_type ENUM('automatic','manual') NOT NULL,
    status ENUM('running','success','failed','conflict') NOT NULL DEFAULT 'running',
    started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    files_updated INT UNSIGNED NOT NULL DEFAULT 0,
    files_added INT UNSIGNED NOT NULL DEFAULT 0,
    files_deleted INT UNSIGNED NOT NULL DEFAULT 0,
    files_conflicted INT UNSIGNED NOT NULL DEFAULT 0,
    commit_sha CHAR(40) NULL,
    commit_url VARCHAR(500) NULL,
    summary TEXT NULL,
    error_details TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_sync_activity_started (started_at),
    KEY idx_sync_activity_type_started (sync_type, started_at),
    KEY idx_sync_activity_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL,
    ];
}

function northcrestInstall(): void
{
    $config = northcrestConfig();
    northcrestAuthorize($config);

    $host = trim((string)($config['host'] ?? ''));
    $database = trim((string)($config['name'] ?? ''));
    $username = (string)($config['user'] ?? '');
    $password = (string)($config['pass'] ?? '');

    if ($host === '' || $database === '' || $username === '') {
        throw new RuntimeException('Database host, name and username must be configured.');
    }
    if ($database !== NORTHCREST_EXPECTED_DATABASE) {
        throw new RuntimeException('Safety check failed: installer is restricted to the Northcrest database.');
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $database);
    $pdo = new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec('SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci');

    $tables = northcrestSchema();
    $results = [];
    foreach ($tables as $name => $sql) {
        try {
            $pdo->exec($sql);
            $verify = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
            $verify->execute([$name]);
            $exists = (int)$verify->fetchColumn() === 1;
            $results[] = ['name' => $name, 'status' => $exists ? 'SUCCESS' : 'FAILED', 'detail' => $exists ? 'Table verified.' : 'Table not found after creation.'];
        } catch (Throwable $error) {
            $results[] = ['name' => $name, 'status' => 'FAILED', 'detail' => $error->getMessage()];
        }
    }

    $allSucceeded = count(array_filter($results, static fn(array $row): bool => $row['status'] === 'SUCCESS')) === count($tables);
    if ($allSucceeded) {
        $pdo->exec("INSERT INTO site_settings (`key`, value) VALUES ('whatsapp_number', '') ON DUPLICATE KEY UPDATE `key` = VALUES(`key`)");
        $pdo->exec("INSERT INTO schema_migrations (version) VALUES ('northcrest_mysql_core_001') ON DUPLICATE KEY UPDATE version = VALUES(version)");
        $results[] = ['name' => 'Schema migration marker', 'status' => 'SUCCESS', 'detail' => 'northcrest_mysql_core_001 recorded.'];
    }

    if (PHP_SAPI === 'cli') {
        echo "Northcrest schema setup " . ($allSucceeded ? "completed" : "completed with errors") . ".\n";
        foreach ($results as $row) echo $row['status'] . " - " . $row['name'] . ": " . $row['detail'] . "\n";
    } else {
        if (!$allSucceeded) http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<!doctype html><meta name="viewport" content="width=device-width"><title>Northcrest setup results</title><style>body{background:#0b1018;color:#eee;font:15px system-ui;max-width:850px;margin:35px auto;padding:16px}main{background:#121b28;padding:24px;border:1px solid #345;border-radius:12px}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:10px;border-bottom:1px solid #345}.ok{color:#55d69a}.bad{color:#ff8585}.muted{color:#9aabc0}</style><main><h1>Northcrest database setup</h1><p class="muted">Database: ' . htmlspecialchars($database, ENT_QUOTES, 'UTF-8') . '</p><table><tr><th>Table</th><th>Status</th><th>Details</th></tr>';
        foreach ($results as $row) {
            $ok = $row['status'] === 'SUCCESS';
            echo '<tr><td>' . htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') . '</td><td class="' . ($ok ? 'ok' : 'bad') . '">' . $row['status'] . '</td><td>' . htmlspecialchars($row['detail'], ENT_QUOTES, 'UTF-8') . '</td></tr>';
        }
        echo '</table><p>' . ($allSucceeded ? 'All 12 tables verified. Existing records were preserved.' : 'Some tables failed. Check the hosting PHP error log.') . '</p></main>';
    }
}

try {
    northcrestInstall();
} catch (Throwable $error) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    error_log('[Northcrest installer] ' . $error->getMessage());
    echo "Northcrest schema installation failed. Check the server error log.\n";
    if (PHP_SAPI === 'cli') {
        echo $error->getMessage() . "\n";
    }
}
