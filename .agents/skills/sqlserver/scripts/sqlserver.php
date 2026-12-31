<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php sqlserver.php <command> [arguments]\n"
        . "  databases                    List visible databases\n"
        . "  tables                       List tables and views\n"
        . "  describe TABLE [SCHEMA]      List columns (default schema: dbo)\n"
        . "  query SQL [--params-stdin]   Execute SQL and output rows as JSON\n"
        . "  execute SQL [--params-stdin] Execute SQL and output affected rows\n"
        . "Environment: SQLSERVER_SERVER (host[,port] or host\\instance), SQLSERVER_DATABASE,\n"
        . "SQLSERVER_USER, SQLSERVER_PASSWORD; set SQLSERVER_AUTH=windows for integrated auth.\n"
        . "SQLSERVER_DATABASE is optional only for databases. TLS certificate validation is required.\n"
        . "Provide a JSON array on stdin with --params-stdin for ? placeholders.\n"
        . "Requires PHP with pdo_sqlsrv and a compatible ODBC driver. SQL can change data with either command.\n");
    exit(0);
}
if (!in_array($command, ['databases', 'tables', 'describe', 'query', 'execute'], true)) {
    fwrite(STDERR, "Unsupported command. Run php sqlserver.php help.\n"); exit(2);
}
$params = [];
if ($command === 'databases' || $command === 'tables') {
    if ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    $sql = $command === 'databases'
        ? 'SELECT name FROM sys.databases ORDER BY name'
        : 'SELECT TABLE_SCHEMA, TABLE_NAME, TABLE_TYPE FROM INFORMATION_SCHEMA.TABLES ORDER BY TABLE_SCHEMA, TABLE_NAME';
} elseif ($command === 'describe') {
    if (count($args) < 1 || count($args) > 2 || $args[0] === '' || (isset($args[1]) && $args[1] === '')) {
        fwrite(STDERR, "Provide a table name and optionally a schema.\n"); exit(2);
    }
    $sql = 'SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION';
    $params = [$args[1] ?? 'dbo', $args[0]];
} else {
    if (count($args) < 1 || count($args) > 2 || trim($args[0]) === '' || (isset($args[1]) && $args[1] !== '--params-stdin')) {
        fwrite(STDERR, "Provide SQL and optionally --params-stdin.\n"); exit(2);
    }
    $sql = $args[0];
    if (isset($args[1])) {
        $params = json_decode(stream_get_contents(STDIN));
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($params)) {
            fwrite(STDERR, "Parameters must be a JSON array.\n"); exit(2);
        }
        foreach ($params as $value) {
            if (!is_scalar($value) && $value !== null) { fwrite(STDERR, "Parameters must be scalar values or null.\n"); exit(2); }
        }
    }
}
if (!extension_loaded('pdo_sqlsrv')) { fwrite(STDERR, "PHP pdo_sqlsrv and a compatible Microsoft ODBC driver are required.\n"); exit(1); }
$server = getenv('SQLSERVER_SERVER');
$database = getenv('SQLSERVER_DATABASE');
$auth = getenv('SQLSERVER_AUTH') ?: 'sql';
$user = getenv('SQLSERVER_USER');
$password = getenv('SQLSERVER_PASSWORD');
if ($server === false || $server === '') { fwrite(STDERR, "Set SQLSERVER_SERVER.\n"); exit(2); }
if ($command !== 'databases' && ($database === false || $database === '')) { fwrite(STDERR, "Set SQLSERVER_DATABASE.\n"); exit(2); }
if (!in_array($auth, ['sql', 'windows'], true)) { fwrite(STDERR, "SQLSERVER_AUTH must be sql or windows.\n"); exit(2); }
if ($auth === 'sql' && ($user === false || $user === '' || $password === false)) { fwrite(STDERR, "Set SQLSERVER_USER and SQLSERVER_PASSWORD for SQL authentication.\n"); exit(2); }
foreach ([$server, $database ?: ''] as $component) {
    if (strpos($component, ';') !== false || strpos($component, "\0") !== false) { fwrite(STDERR, "Invalid connection setting.\n"); exit(2); }
}
$dsn = 'sqlsrv:Server=' . $server . ($database ? ';Database=' . $database : '') . ';Encrypt=yes;TrustServerCertificate=no;LoginTimeout=10';
try {
    $pdo = new PDO($dsn, $auth === 'windows' ? null : $user, $auth === 'windows' ? null : $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $stmt = $pdo->prepare($sql);
    foreach ($params as $index => $value) {
        $type = $value === null ? PDO::PARAM_NULL : (is_bool($value) ? PDO::PARAM_BOOL : (is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR));
        $stmt->bindValue($index + 1, $value, $type);
    }
    $stmt->execute();
    $result = $stmt->columnCount() > 0 ? $stmt->fetchAll(PDO::FETCH_ASSOC) : ['affected_rows' => $stmt->rowCount()];
    $json = json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) { throw new RuntimeException('Could not encode result as JSON.'); }
    fwrite(STDOUT, $json . PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDERR, "Database operation failed: " . $error->getMessage() . PHP_EOL); exit(1);
}
