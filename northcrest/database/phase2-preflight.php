<?php
declare(strict_types=1);

/**
 * Temporary Northcrest Phase 2 compatibility preflight.
 * Metadata-only. Remove after the final preflight.
 */
const EXPECTED_DB = 'b4_41126489_nfc';
$configPath = getenv('NORTHCREST_DB_CONFIG') ?: __DIR__ . '/.private/northcrest-private.php';
$config = is_file($configPath) ? require $configPath : [
    'host' => getenv('NORTHCREST_DB_HOST') ?: 'sql201.byethost4.com',
    'name' => getenv('NORTHCREST_DB_NAME') ?: EXPECTED_DB,
    'user' => getenv('NORTHCREST_DB_USER') ?: 'b4_41126489',
    'pass' => getenv('NORTHCREST_DB_PASS') ?: '',
    'install_key' => getenv('NORTHCREST_INSTALL_KEY') ?: '',
];
function out(string $title, string $body, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: no-referrer');
    echo '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Northcrest Phase 2 Preflight</title><style>body{background:#081321;color:#edf3fa;font:14px/1.6 system-ui;margin:32px auto;padding:0 16px;max-width:900px}main{background:#101f32;border:1px solid #263b55;border-radius:12px;padding:22px}h1{font-size:27px}p{color:#a9b8ca}table{width:100%;border-collapse:collapse;margin:15px 0}td,th{text-align:left;padding:9px;border-bottom:1px solid #263b55;overflow-wrap:anywhere}th{color:#9aabc0}code{color:#b8d5f5}input{background:#081321;color:white;border:1px solid #425a76;padding:12px;width:min(100%,430px)}button{display:block;margin-top:12px;padding:11px 16px;background:#d9b978;border:0;border-radius:6px;font-weight:700}</style></head><body><main><h1>'.htmlspecialchars($title,ENT_QUOTES,'UTF-8').'</h1>'.$body.'</main></body></html>';
    exit;
}
if (!is_array($config) || empty($config['install_key'])) out('Preflight unavailable','Private audit authorization is not configured.',503);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    out('Phase 2 · Live compatibility preflight','<p>Enter the private audit key to run SELECT-only checks. No database connection is made before authorization.</p><form method="post" autocomplete="off"><label for="k">Private audit key</label><br><input id="k" type="password" name="audit_key" required autocomplete="current-password"><button>Run preflight</button></form>');
}
$key=(string)($_POST['audit_key'] ?? '');
if ($key==='' || !hash_equals((string)$config['install_key'],$key)) out('Access denied','<p>Authorization failed. No database connection was made.</p>',403);
try {
    if (($config['name'] ?? '') !== EXPECTED_DB) throw new RuntimeException('Database boundary mismatch.');
    $pdo=new PDO('mysql:host='.$config['host'].';dbname='.$config['name'].';charset=utf8mb4',(string)$config['user'],(string)$config['pass'],[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
        PDO::ATTR_TIMEOUT=>10,
    ]);
    $db=(string)$pdo->query('SELECT DATABASE()')->fetchColumn();
    if ($db!==EXPECTED_DB) throw new RuntimeException('Connected database identity mismatch.');
    $meta=$pdo->query("SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE,CHARACTER_SET_NAME,COLLATION_NAME,IS_NULLABLE,COLUMN_KEY,EXTRA,COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND ((TABLE_NAME='users' AND COLUMN_NAME='id') OR (TABLE_NAME='schema_migrations' AND COLUMN_NAME IN ('version','applied_at'))) ORDER BY TABLE_NAME,ORDINAL_POSITION")->fetchAll();
    $server=[
        'Database'=>$db,
        'Server version'=>(string)$pdo->query('SELECT VERSION()')->fetchColumn(),
        'PHP version'=>PHP_VERSION,
        'SQL mode'=>(string)$pdo->query('SELECT @@sql_mode')->fetchColumn(),
        'Server charset'=>(string)$pdo->query('SELECT @@character_set_server')->fetchColumn(),
        'Server collation'=>(string)$pdo->query('SELECT @@collation_server')->fetchColumn(),
    ];
    $tables=$pdo->query("SELECT TABLE_NAME,ENGINE,TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME")->fetchAll();
    $body='<p>Read-only metadata results. No customer rows were selected or changed.</p><table><tr><th>Check</th><th>Value</th></tr>';
    foreach($server as $k=>$v) $body.='<tr><td>'.htmlspecialchars($k,ENT_QUOTES,'UTF-8').'</td><td><code>'.htmlspecialchars($v,ENT_QUOTES,'UTF-8').'</code></td></tr>';
    $body.='</table><h2>Critical column definitions</h2><table><tr><th>Table</th><th>Column</th><th>Type</th><th>Charset / collation</th><th>Null</th><th>Key</th><th>Extra</th><th>Default</th></tr>';
    foreach($meta as $m) $body.='<tr><td>'.htmlspecialchars($m['TABLE_NAME'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($m['COLUMN_NAME'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($m['COLUMN_TYPE'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$m['CHARACTER_SET_NAME'].' / '.(string)$m['COLLATION_NAME'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($m['IS_NULLABLE'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($m['COLUMN_KEY'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars($m['EXTRA'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)($m['COLUMN_DEFAULT'] ?? 'NULL'),ENT_QUOTES,'UTF-8').'</td></tr>';
    $body.='</table><h2>Live tables and engines</h2><table><tr><th>Table</th><th>Engine</th><th>Collation</th></tr>';
    foreach($tables as $t) $body.='<tr><td>'.htmlspecialchars($t['TABLE_NAME'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$t['ENGINE'],ENT_QUOTES,'UTF-8').'</td><td>'.htmlspecialchars((string)$t['TABLE_COLLATION'],ENT_QUOTES,'UTF-8').'</td></tr>';
    $body.='</table><p>Audit boundary: DATABASE() and information_schema metadata only. No schema writes, data reads, installer or migration executed.</p>';
    out('Phase 2 · Compatibility preflight results',$body);
} catch(Throwable $e) {
    error_log('[Northcrest Phase 2 preflight] '.$e->getMessage());
    out('Preflight failed','<p>A server-side error occurred. Details were recorded in the hosting error log; sensitive connection details are not displayed.</p>',500);
}
