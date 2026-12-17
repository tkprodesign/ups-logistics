<?php
declare(strict_types=1);

/**
 * Northcrest database table diagnostic.
 * Deployment verification: 2026-12-17.
 * Read-only: lists table names only and is locked to the Northcrest database.
 * Remove this file after the connection check is complete.
 */

mysqli_report(MYSQLI_REPORT_OFF);

require_once dirname(__DIR__, 2) . '/common-sections/globals.php';

// globals.php provides the hosting credentials but initially opens the UPS Express DB.
// Close that connection immediately; this diagnostic never queries or writes to it.
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}

$expectedDatabase = 'b4_41126489_nfc';

try {
    $northcrest = new mysqli(
        (string)$global_db_host,
        (string)$global_db_user,
        (string)$global_db_pass,
        $expectedDatabase
    );

    if ($northcrest->connect_errno) {
        throw new RuntimeException('Could not connect to the configured Northcrest database.');
    }

    $selected = $northcrest->query('SELECT DATABASE() AS database_name');
    $selectedRow = $selected ? $selected->fetch_assoc() : null;
    $actualDatabase = (string)($selectedRow['database_name'] ?? '');

    if ($actualDatabase !== $expectedDatabase) {
        throw new RuntimeException('Database safety check failed. No table listing was performed.');
    }

    $result = $northcrest->query(
        'SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         ORDER BY TABLE_NAME ASC'
    );

    if (!$result) {
        throw new RuntimeException('Connected, but the server could not return the table list.');
    }

    $tables = [];
    while ($row = $result->fetch_assoc()) {
        $tables[] = (string)$row['TABLE_NAME'];
    }

    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>Northcrest Database Check</title>';
    echo '<style>body{font:16px/1.5 system-ui,sans-serif;max-width:760px;margin:40px auto;padding:0 20px;color:#17202a}h1{font-size:24px}.meta{color:#52606d}ol{padding-left:28px}li{padding:4px 0}.ok{color:#16794b;font-weight:700}</style>';
    echo '</head><body>';
    echo '<h1>Northcrest Database Check</h1>';
    echo '<p class="ok">Connected successfully</p>';
    echo '<p class="meta">Database: <strong>' . htmlspecialchars($actualDatabase, ENT_QUOTES, 'UTF-8') . '</strong></p>';
    echo '<p class="meta">Tables found: <strong>' . count($tables) . '</strong></p>';

    if ($tables) {
        echo '<ol>';
        foreach ($tables as $table) {
            echo '<li>' . htmlspecialchars($table, ENT_QUOTES, 'UTF-8') . '</li>';
        }
        echo '</ol>';
    } else {
        echo '<p>No tables were found in this database.</p>';
    }

    echo '<p class="meta">Read-only check. No tables or records were changed.</p>';
    echo '</body></html>';

    $northcrest->close();
} catch (Throwable $error) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    error_log('[Northcrest table diagnostic] ' . $error->getMessage());
    echo 'Northcrest database check failed. Review the hosting PHP error log.';
}
