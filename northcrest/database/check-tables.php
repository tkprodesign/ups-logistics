<?php
declare(strict_types=1);

/**
 * Northcrest database table diagnostic.
 * Edit NORTHCREST_DB_PASS on the server before running.
 * Read-only: lists table names only; never creates, changes, or deletes data.
 */

const NORTHCREST_DB_HOST = 'sql300.byethost18.com';
const NORTHCREST_DB_NAME = 'b4_41126489_nfc';
const NORTHCREST_DB_USER = 'b18_41230477';
const NORTHCREST_DB_PASS = 'REPLACE_WITH_NORTHCREST_DATABASE_PASSWORD';

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    if (NORTHCREST_DB_PASS === 'REPLACE_WITH_NORTHCREST_DATABASE_PASSWORD') {
        throw new RuntimeException('Set NORTHCREST_DB_PASS in this file on the server before running the check.');
    }

    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('PHP mysqli extension is not enabled on this hosting account.');
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $db = mysqli_init();

    if (!$db || !$db->real_connect(
        NORTHCREST_DB_HOST,
        NORTHCREST_DB_USER,
        NORTHCREST_DB_PASS,
        NORTHCREST_DB_NAME
    )) {
        $code = $db ? $db->connect_errno : 0;
        $message = $db ? $db->connect_error : 'Could not initialize MySQL.';
        throw new RuntimeException("Northcrest connection failed (MySQL {$code}): {$message}");
    }

    $selected = $db->query('SELECT DATABASE() AS database_name');
    if (!$selected) {
        throw new RuntimeException('Could not verify selected database: ' . $db->error);
    }

    $actual = (string)($selected->fetch_assoc()['database_name'] ?? '');
    if ($actual !== NORTHCREST_DB_NAME) {
        throw new RuntimeException('Safety check failed: connected database does not match Northcrest.');
    }

    $result = $db->query(
        'SELECT TABLE_NAME
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE()
         ORDER BY TABLE_NAME'
    );

    if (!$result) {
        throw new RuntimeException('Could not list tables (MySQL ' . $db->errno . '): ' . $db->error);
    }

    $tables = [];
    while ($row = $result->fetch_assoc()) {
        $tables[] = $row['TABLE_NAME'];
    }

    echo "NORTHCREST DATABASE CHECK\n";
    echo "Status: CONNECTED\n";
    echo "Database: {$actual}\n";
    echo "Tables found: " . count($tables) . "\n\n";

    if (!$tables) {
        echo "No tables found.\n";
    } else {
        foreach ($tables as $i => $table) {
            echo ($i + 1) . ". {$table}\n";
        }
    }

    echo "\nREAD-ONLY: No tables or records were changed.\n";
    $db->close();
} catch (Throwable $error) {
    http_response_code(500);
    error_log('[Northcrest table diagnostic] ' . $error->getMessage());
    echo "NORTHCREST DATABASE CHECK FAILED\n" . $error->getMessage() . "\n";
}
