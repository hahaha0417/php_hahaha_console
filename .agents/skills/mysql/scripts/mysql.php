<?php
declare(strict_types=1);

$args = array_slice($argv, 1);
$command = array_shift($args) ?? 'help';
if (in_array($command, ['help', '-h', '--help'], true)) {
    fwrite(STDOUT, "Usage: php mysql.php <command> [arguments]\n"
        . "  databases                  List accessible databases\n"
        . "  tables                     List tables in MYSQL_DATABASE\n"
        . "  describe TABLE             List columns in a table\n"
        . "  query SQL [--params-stdin] Execute SQL and output rows as JSON\n"
        . "  execute SQL [--params-stdin] Execute SQL and output affected rows\n"
        . "Connection environment: MYSQL_HOST (default 127.0.0.1), MYSQL_PORT (default 3306),\n"
        . "MYSQL_DATABASE, MYSQL_USER, MYSQL_PASSWORD, optional MYSQL_SOCKET.\n"
        . "For placeholders, provide a JSON array on stdin with --params-stdin.\n"
        . "Requires PHP 7.4+ with pdo_mysql. SQL can change data with either command.\n");
    exit(0);
}
if (!in_array($command, ['databases', 'tables', 'describe', 'query', 'execute'], true)) {
    fwrite(STDERR, "Unsupported command. Run php mysql.php help.\n");
    exit(2);
}
$sql = null;
$params = [];
if ($command === 'databases' || $command === 'tables') {
    if ($args) { fwrite(STDERR, "Unexpected arguments.\n"); exit(2); }
    $sql = $command === 'databases' ? 'SHOW DATABASES' : 'SHOW FULL TABLES';
} elseif ($command === 'describe') {
    if (count($args) !== 1 || $args[0] === '') { fwrite(STDERR, "Provide one table name.\n"); exit(2); }
    $sql = 'SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, COLUMN_KEY, EXTRA FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION';
    $params = [$args[0]];
} else {
    if (count($args) < 1 || count($args) > 2 || trim($args[0]) === '' || (isset($args[1]) && $args[1] !== '--params-stdin')) {
        fwrite(STDERR, "Provide SQL and optionally --params-stdin.\n"); exit(2);
    }
    $sql = $args[0];
    if (isset($args[1])) {
        $input = stream_get_contents(STDIN);
        $params = json_decode($input);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($params) || (count($params) > 0 && array_keys($params) !== range(0, count($params) - 1))) {
            fwrite(STDERR, "Parameters must be a JSON array.\n"); exit(2);
        }
        foreach ($params as $value) {
            if (!is_scalar($value) && $value !== null) { fwrite(STDERR, "Parameters must be scalar values or null.\n"); exit(2); }
        }
    }
}
if (!extension_loaded('pdo_mysql')) { fwrite(STDERR, "PHP pdo_mysql extension is required.\n"); exit(1); }
$user = getenv('MYSQL_USER');
$database = getenv('MYSQL_DATABASE');
if ($user === false || $user === '') { fwrite(STDERR, "Set MYSQL_USER in the environment.\n"); exit(2); }
if ($command !== 'databases' && ($database === false || $database === '')) { fwrite(STDERR, "Set MYSQL_DATABASE in the environment.\n"); exit(2); }
$host = getenv('MYSQL_HOST') ?: '127.0.0.1';
$port = getenv('MYSQL_PORT') ?: '3306';
$socket = getenv('MYSQL_SOCKET');
foreach ([$host, $port, $database ?: '', $socket ?: ''] as $component) {
    if (strpos($component, ';') !== false || strpos($component, "\0") !== false) { fwrite(STDERR, "Invalid connection setting.\n"); exit(2); }
}
$dsn = 'mysql:' . ($socket ? 'unix_socket=' . $socket : 'host=' . $host . ';port=' . $port)
    . ($database ? ';dbname=' . $database : '') . ';charset=utf8mb4';
try {
    $password = getenv('MYSQL_PASSWORD');
    $pdo = new PDO($dsn, $user, $password === false ? '' : $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
        PDO::ATTR_TIMEOUT => 5,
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
    fwrite(STDERR, "Database operation failed: " . $error->getMessage() . PHP_EOL);
    exit(1);
}
