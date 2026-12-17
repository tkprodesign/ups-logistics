<?php
declare(strict_types=1);

/**
 * Northcrest database table diagnostic.
 * Read-only: lists table names only and is locked to the Northcrest database.
 * Remove this file after the connection check is complete.
 */

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$expectedDatabase = 'b4_41126489_nfc';

try {
    if (!extension_loaded('mysqli')) {
        throw new RuntimeException('The PHP mysqli extension is not enabled on this hosting account.');
    }

    mysqli_report(MYSQLI_REPORT_OFF);

    // Seed an unconnected mysqli handle so globals.php exposes its configured
    // credentials without opening its default UPS Express database.
    $conn = mysqli_init();
    if (!$conn) {
        throw new RuntimeException('PHP could not initialize the MySQL driver.');
    }

    $configPath = dirname(__DIR__, 2) . '/common-sections/globals.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('The shared database configuration file was not found at: ' . $configPath);
    }

    require_once $configPath;

    $host = (string)($global_db_host ?? '');
    $user = (string)($global_db_user ?? '');
    $password = (string)($global_db_pass ?? '');

    if ($host === '' || $user === '') {
        throw new RuntimeException('The shared database configuration does not contain a host and username.');
    }

    // Connect directly to Northcrest. No connection is made to the default UPS DB.
    $northcrest = mysqli_init();
    if (!$northcrest) {
        throw new RuntimeException('PHP could not initialize the Northcrest database connection.');
    }

    if (!$northcrest->real_connect($host, $user, $password, $expectedDatabase)) {
        throw new RuntimeException(
            'Northcrest connection failed (MySQL error ' . $northcrest->connect_errno . '): ' .
            $northcrest->connect_error
        );
    }

    $selected = $northcrest->query('SELECT DATABASE() AS database_name');
    if (!$selected) {
        throw new RuntimeException('Could not verify the selected database: ' . $northcrest->error);
    }

    $selectedRow = $selected->fetch_assoc();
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
        throw new RuntimeException('Could not retrieve the table list (MySQL error ' .
            $northcrest->errno . '): ' . $northcrest->error);
    }

    $tables = [];
    while ($row = $result->fetch_assoc()) {
        $tables[] = (string)$row['TABLE_NAME'];
    }

    echo "NORTHCREST DATABASE CHECK\n";
    echo "Status: CONNECTED\n";
    echo "Database: " . $actualDatabase . "\n";
    echo "Tables found: " . count($tables) . "\n\n";

    if ($tables === []) {
        echo "No tables found.\n";
    } else {
        foreach ($tables as $index => $table) {
            echo ($index + 1) . ". " . $table . "\n";
        }
    }

    echo "\nREAD-ONLY CHECK: No tables or records were changed.\n";
    $northcrest->close();
} catch (Throwable $error) {
    http_response_code(500);
    error_log('[Northcrest table diagnostic] ' . $error->getMessage());
    echo "NORTHCREST DATABASE CHECK FAILED\n";
    echo $error->getMessage() . "\n";
}
