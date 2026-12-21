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
    $path = getenv('NORTHCREST_DB_CONFIG');
    if ($path && is_file($path)) {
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
    if (PHP_SAPI === 'cli') {
        return;
    }

    $expected = (string)($config['install_key'] ?? '');
    $provided = (string)($_POST['install_key'] ?? '');

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
        $expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Forbidden. A valid private installer key submitted by POST is required.');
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
    foreach ($tables as $sql) {
        $pdo->exec($sql);
    }

    $pdo->exec(
        "INSERT INTO site_settings (`key`, value)
         VALUES ('whatsapp_number', '')
         ON DUPLICATE KEY UPDATE `key` = VALUES(`key`)"
    );
    $pdo->exec(
        "INSERT INTO schema_migrations (version)
         VALUES ('northcrest_mysql_core_001')
         ON DUPLICATE KEY UPDATE version = VALUES(version)"
    );

    header('Content-Type: text/plain; charset=utf-8');
    echo "Northcrest MySQL schema installation completed.\n";
    echo "Database: {$database}\n";
    echo "Tables checked/created (" . count($tables) . "):\n";
    foreach (array_keys($tables) as $table) {
        echo " - {$table}\n";
    }
    echo "\nNo existing rows were deleted.\n";
    echo "Remove or disable this installer after successful execution.\n";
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
