<?php
declare(strict_types=1);

/**
 * Northcrest Phase 1 database audit.
 * Uses the private Northcrest server config; never stores credentials in Git.
 * This page performs SELECT-only checks and does not modify database state.
 */

const NORTHCREST_EXPECTED_DATABASE = 'b4_41126489_nfc';

const NORTHCREST_CORE_TABLES = [
    'users',
    'otp_codes',
    'refresh_tokens',
    'accounts',
    'transactions',
    'statements',
    'beneficiaries',
    'notifications',
    'site_settings',
    'transaction_edits',
    'schema_migrations',
    'sync_activity_logs',
];

const NORTHCREST_KYC_TABLES = [
    'kyc_applications',
    'kyc_personal_details',
    'kyc_employment_details',
    'kyc_addresses',
    'kyc_next_of_kin',
    'kyc_documents',
    'kyc_review_events',
];

function auditConfig(): array
{
    $path = getenv('NORTHCREST_DB_CONFIG') ?: __DIR__ . '/.private/northcrest-private.php';

    if (is_file($path)) {
        $config = require $path;
        if (!is_array($config)) {
            throw new RuntimeException('Private Northcrest configuration is invalid.');
        }
        return $config;
    }

    return [
        'host' => getenv('NORTHCREST_DB_HOST') ?: 'sql201.byethost4.com',
        'name' => getenv('NORTHCREST_DB_NAME') ?: NORTHCREST_EXPECTED_DATABASE,
        'user' => getenv('NORTHCREST_DB_USER') ?: 'b4_41126489',
        'pass' => getenv('NORTHCREST_DB_PASS') ?: '',
        'install_key' => getenv('NORTHCREST_INSTALL_KEY') ?: '',
    ];
}

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function renderPage(string $body, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>Northcrest · Phase 1 Database Audit</title>';
    echo '<style>
        :root{color-scheme:dark;--bg:#081321;--panel:#101f32;--line:#263b55;--muted:#9aabc0;--text:#edf3fa;--blue:#8db9ee;--gold:#d9b978;--green:#75d6a4;--red:#ff9292}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:14px/1.65 Inter,system-ui,-apple-system,Segoe UI,sans-serif}
        .wrap{width:min(1120px,calc(100% - 32px));margin:42px auto 70px}.brand{color:var(--gold);font-size:11px;font-weight:700;letter-spacing:2px;text-transform:uppercase}
        h1{margin:10px 0 6px;font-size:clamp(27px,4vw,39px);line-height:1.15;letter-spacing:-1px}.intro{color:var(--muted);max-width:720px;margin:0 0 26px}
        .panel{background:var(--panel);border:1px solid var(--line);border-radius:13px;padding:22px;margin:16px 0}
        .notice{border-left:3px solid var(--gold);color:#d8e2ef}.grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
        .metric{background:#0b1929;border:1px solid var(--line);border-radius:9px;padding:15px}.metric small{display:block;color:var(--muted);font-size:11px}.metric strong{display:block;margin-top:5px;font-size:24px}
        h2{font-size:18px;margin:0 0 14px}h3{font-size:14px;margin:0 0 8px;color:var(--blue)}
        table{width:100%;border-collapse:collapse;font-size:12px}th,td{text-align:left;padding:10px 9px;border-bottom:1px solid var(--line);vertical-align:top}th{color:var(--muted);font-weight:600}
        .ok{color:var(--green)}.warn{color:var(--gold)}.bad{color:var(--red)}.muted{color:var(--muted)}
        details{border-top:1px solid var(--line);padding:12px 0}summary{cursor:pointer;font-weight:650}summary span{float:right;color:var(--muted);font-size:12px}
        .cols{display:grid;grid-template-columns:1fr 1fr;gap:20px}.list{margin:8px 0 0;padding-left:18px;color:#c8d5e5;font-size:12px}
        label{display:block;color:var(--muted);font-size:12px;margin-bottom:7px}input{width:100%;max-width:440px;padding:12px 13px;border:1px solid var(--line);border-radius:7px;background:#081321;color:var(--text);font:inherit}
        button{display:block;margin-top:13px;padding:11px 17px;border:0;border-radius:7px;background:var(--gold);color:#142033;font-weight:750;cursor:pointer}
        code{color:#b8d5f5;overflow-wrap:anywhere}.footer{margin-top:26px;color:var(--muted);font-size:11px}
        @media(max-width:720px){.grid{grid-template-columns:repeat(2,minmax(0,1fr))}.cols{grid-template-columns:1fr}.panel{padding:16px}.wrap{margin-top:28px}}
    </style></head><body><main class="wrap"><div class="brand">Northcrest Bank · Internal diagnostics</div>';
    echo $body;
    echo '<div class="footer">Phase 1 is read-only. No schema, account, or customer records are changed by this report.</div></main></body></html>';
    exit;
}

try {
    $config = auditConfig();
    $expectedKey = (string)($config['install_key'] ?? '');
    if ($expectedKey === '') {
        renderPage('<h1>Audit access is not configured</h1><p class="intro">The private Northcrest server configuration does not contain an audit authorization key. No database connection was attempted.</p>', 503);
    }

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        renderPage(
            '<h1>Phase 1 · Database audit</h1><p class="intro">Authenticate to run the read-only inventory against the Northcrest database. This report checks tables, columns, indexes, foreign keys and estimated row counts.</p>'
            . '<section class="panel notice"><strong>Safety boundary:</strong> This page runs read-only metadata queries. It does not run the installer, create tables, alter records or perform a migration.</section>'
            . '<section class="panel"><form method="post" autocomplete="off"><label for="audit_key">Private audit authorization key</label><input id="audit_key" name="audit_key" type="password" required autocomplete="current-password"><button type="submit">Run read-only audit</button></form></section>'
        );
    }

    $providedKey = (string)($_POST['audit_key'] ?? '');
    if ($providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
        renderPage('<h1>Access denied</h1><p class="intro">The authorization key was not accepted. No database connection was attempted.</p><p><a href="" style="color:#d9b978">Return to the audit sign-in page</a></p>', 403);
    }

    $database = trim((string)($config['name'] ?? ''));
    $host = trim((string)($config['host'] ?? ''));
    $username = (string)($config['user'] ?? '');
    $password = (string)($config['pass'] ?? '');

    if ($database !== NORTHCREST_EXPECTED_DATABASE) {
        throw new RuntimeException('Selected database does not match the Northcrest safety boundary.');
    }
    if ($host === '' || $username === '' || $password === '') {
        throw new RuntimeException('Northcrest database connection settings are incomplete.');
    }

    $pdo = new PDO(
        sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $host, $database),
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 10,
        ]
    );

    $actualDatabase = (string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($actualDatabase !== NORTHCREST_EXPECTED_DATABASE) {
        throw new RuntimeException('Connected database identity did not pass the Northcrest safety check.');
    }

    // Phase 2 preflight: server compatibility and exact foreign-key target metadata.
    $serverVersion = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
    $serverSqlMode = (string)$pdo->query('SELECT @@sql_mode')->fetchColumn();
    $serverCharset = (string)$pdo->query('SELECT @@character_set_server')->fetchColumn();
    $serverCollation = (string)$pdo->query('SELECT @@collation_server')->fetchColumn();
    $fkPreflight = $pdo->query("SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, CHARACTER_SET_NAME, COLLATION_NAME, IS_NULLABLE, COLUMN_KEY FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND ((TABLE_NAME = 'users' AND COLUMN_NAME = 'id') OR (TABLE_NAME = 'schema_migrations' AND COLUMN_NAME IN ('version','applied_at'))) ORDER BY TABLE_NAME, ORDINAL_POSITION")->fetchAll();
    $tables = $pdo->query(
        'SELECT TABLE_NAME, ENGINE, TABLE_ROWS, TABLE_COLLATION
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = "BASE TABLE"
         ORDER BY TABLE_NAME'
    )->fetchAll();

    $columns = $pdo->query(
        'SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, COLUMN_DEFAULT, EXTRA
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
         ORDER BY TABLE_NAME, ORDINAL_POSITION'
    )->fetchAll();

    $indexes = $pdo->query(
        'SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, INDEX_TYPE
         FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
         ORDER BY TABLE_NAME, INDEX_NAME, SEQ_IN_INDEX'
    )->fetchAll();

    $foreignKeys = $pdo->query(
        'SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
         FROM information_schema.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL
         ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION'
    )->fetchAll();

    $actualNames = array_map(static fn(array $row): string => (string)$row['TABLE_NAME'], $tables);
    $missingCore = array_values(array_diff(NORTHCREST_CORE_TABLES, $actualNames));
    $unexpected = array_values(array_diff($actualNames, NORTHCREST_CORE_TABLES, NORTHCREST_KYC_TABLES));
    $presentKyc = array_values(array_intersect(NORTHCREST_KYC_TABLES, $actualNames));

    $columnsByTable = [];
    foreach ($columns as $column) $columnsByTable[$column['TABLE_NAME']][] = $column;
    $indexesByTable = [];
    foreach ($indexes as $index) $indexesByTable[$index['TABLE_NAME']][] = $index;
    $foreignKeysByTable = [];
    foreach ($foreignKeys as $foreignKey) $foreignKeysByTable[$foreignKey['TABLE_NAME']][] = $foreignKey;

    $totalColumns = count($columns);
    $totalIndexes = count($indexes);
    $totalForeignKeys = count($foreignKeys);
    $estimatedRows = array_sum(array_map(static fn(array $row): int => (int)($row['TABLE_ROWS'] ?? 0), $tables));

    $body = '<h1>Phase 1 · Database audit results</h1><p class="intro">Live metadata inventory for the Northcrest database. The selected database identity was verified before any inventory query ran.</p>';
    $body .= '<section class="panel"><div class="grid">';
    $metrics = [
        ['Database', $actualDatabase],
        ['Tables found', (string)count($tables)],
        ['Columns found', (string)$totalColumns],
        ['Foreign keys', (string)$totalForeignKeys],
    ];
    foreach ($metrics as [$label, $value]) {
        $body .= '<div class="metric"><small>' . h($label) . '</small><strong>' . h($value) . '</strong></div>';
    }
    $body .= '</div><p class="muted" style="margin:14px 0 0">Indexes: ' . $totalIndexes . ' · Estimated rows across tables: ' . number_format($estimatedRows) . ' · Row counts are storage-engine estimates, not exact COUNT(*) results.</p></section>';

    $body .= '<section class="panel"><h2>Phase 2 compatibility preflight</h2><div class="grid">';
    $preflightMetrics = [['MySQL / MariaDB', $serverVersion], ['PHP runtime', PHP_VERSION], ['Server charset', $serverCharset], ['Server collation', $serverCollation]];
    foreach ($preflightMetrics as [$label, $value]) {
        $body .= '<div class="metric"><small>' . h($label) . '</small><strong style="font-size:14px;overflow-wrap:anywhere">' . h($value !== '' ? $value : 'Not reported') . '</strong></div>';
    }
    $body .= '</div><h3 style="margin-top:18px">Foreign-key target and migration marker columns</h3><table><thead><tr><th>Table</th><th>Column</th><th>Type</th><th>Charset / collation</th><th>Null</th><th>Key</th></tr></thead><tbody>';
    foreach ($fkPreflight as $column) {
        $body .= '<tr><td><code>' . h((string)$column['TABLE_NAME']) . '</code></td><td><code>' . h((string)$column['COLUMN_NAME']) . '</code></td><td>' . h((string)$column['COLUMN_TYPE']) . '</td><td>' . h((string)($column['CHARACTER_SET_NAME'] ?? '—')) . ' / ' . h((string)($column['COLLATION_NAME'] ?? '—')) . '</td><td>' . h((string)$column['IS_NULLABLE']) . '</td><td>' . h((string)$column['COLUMN_KEY']) . '</td></tr>';
    }
    $body .= '</tbody></table><p class="muted">SQL mode: ' . h($serverSqlMode !== '' ? $serverSqlMode : '(empty)') . '</p></section>';
    $body .= '<section class="panel"><h2>Core schema comparison</h2><table><thead><tr><th>Expected Northcrest table</th><th>Live status</th></tr></thead><tbody>';
    foreach (NORTHCREST_CORE_TABLES as $name) {
        $exists = in_array($name, $actualNames, true);
        $body .= '<tr><td><code>' . h($name) . '</code></td><td class="' . ($exists ? 'ok' : 'bad') . '">' . ($exists ? 'Present' : 'Missing') . '</td></tr>';
    }
    $body .= '</tbody></table>';
    $body .= '<p class="' . ($missingCore ? 'bad' : 'ok') . '">' . ($missingCore ? 'Core schema is incomplete.' : 'All 12 installer-defined core tables are present.') . '</p>';
    $body .= '<p class="muted">Additional tables: ' . ($unexpected ? h(implode(', ', $unexpected)) : 'None detected.') . '</p></section>';

    $body .= '<section class="panel"><h2>KYC preparation check</h2><p class="muted">These seven tables are proposed for Phase 2; their absence at this stage is not treated as a core-schema failure.</p><table><thead><tr><th>Proposed KYC table</th><th>Live status</th></tr></thead><tbody>';
    foreach (NORTHCREST_KYC_TABLES as $name) {
        $exists = in_array($name, $actualNames, true);
        $body .= '<tr><td><code>' . h($name) . '</code></td><td class="' . ($exists ? 'warn' : 'muted') . '">' . ($exists ? 'Already present — inspect before migration' : 'Not present') . '</td></tr>';
    }
    $body .= '</tbody></table></section>';

    $body .= '<section class="panel"><h2>Live table details</h2>';
    foreach ($tables as $table) {
        $name = (string)$table['TABLE_NAME'];
        $tableColumns = $columnsByTable[$name] ?? [];
        $tableIndexes = $indexesByTable[$name] ?? [];
        $tableForeignKeys = $foreignKeysByTable[$name] ?? [];
        $body .= '<details><summary>' . h($name) . '<span>' . count($tableColumns) . ' columns · ' . count($tableIndexes) . ' index entries</span></summary>';
        $body .= '<p class="muted">Engine: ' . h((string)($table['ENGINE'] ?? 'Unknown')) . ' · Estimated rows: ' . number_format((int)($table['TABLE_ROWS'] ?? 0)) . ' · Collation: ' . h((string)($table['TABLE_COLLATION'] ?? 'Unknown')) . '</p>';
        $body .= '<div class="cols"><div><h3>Columns</h3><table><thead><tr><th>Name</th><th>Type</th><th>Null</th><th>Key</th></tr></thead><tbody>';
        foreach ($tableColumns as $column) {
            $body .= '<tr><td><code>' . h((string)$column['COLUMN_NAME']) . '</code></td><td>' . h((string)$column['COLUMN_TYPE']) . '</td><td>' . h((string)$column['IS_NULLABLE']) . '</td><td>' . h((string)$column['COLUMN_KEY']) . '</td></tr>';
        }
        $body .= '</tbody></table></div><div><h3>Indexes</h3><ul class="list">';
        foreach ($tableIndexes as $index) {
            $unique = (int)$index['NON_UNIQUE'] === 0 ? 'unique' : 'non-unique';
            $body .= '<li><code>' . h((string)$index['INDEX_NAME']) . '</code> · ' . h((string)$index['COLUMN_NAME']) . ' · ' . $unique . '</li>';
        }
        if (!$tableIndexes) $body .= '<li>None reported.</li>';
        $body .= '</ul><h3 style="margin-top:18px">Foreign keys</h3><ul class="list">';
        foreach ($tableForeignKeys as $foreignKey) {
            $body .= '<li><code>' . h((string)$foreignKey['CONSTRAINT_NAME']) . '</code>: ' . h((string)$foreignKey['COLUMN_NAME']) . ' → ' . h((string)$foreignKey['REFERENCED_TABLE_NAME']) . '.' . h((string)$foreignKey['REFERENCED_COLUMN_NAME']) . '</li>';
        }
        if (!$tableForeignKeys) $body .= '<li>None reported.</li>';
        $body .= '</ul></div></div></details>';
    }
    $body .= '</section>';

    $body .= '<section class="panel notice"><strong>Audit boundary:</strong> This report reads database identity and information_schema metadata only. It does not read customer records, exact row contents, passwords, identity documents or financial transactions. No installer or migration was run.</section>';
    $body .= '<p class="muted">Audit generated: ' . h(date('Y-m-d H:i:s T')) . '</p>';

    $pdo = null;
    renderPage($body);
} catch (Throwable $error) {
    error_log('[Northcrest Phase 1 audit] ' . $error->getMessage());
    renderPage('<h1>Audit could not be completed</h1><p class="intro">The audit encountered a server-side error. Details were recorded in the hosting error log; sensitive connection details are not displayed here.</p>', 500);
}
