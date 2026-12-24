# Run .\initial_project.ps1 from the Laravel project root.
[CmdletBinding()]
param(
    [Parameter(Position=0)]
    [Alias('ProjectPath')]
    [string]$Root = (Get-Location).Path
)

$ErrorActionPreference = 'Stop'
$php = (Get-Command php.exe -CommandType Application -ErrorAction Stop | Select-Object -First 1).Source
foreach ($file in 'artisan', '.env', 'vendor\autoload.php', 'bootstrap\app.php') {
    if (!(Test-Path -LiteralPath (Join-Path $Root $file) -PathType Leaf)) {
        throw "Missing $Root\$file"
    }
}

Push-Location -LiteralPath $Root
try {
    # Use Laravel's configuration and the project's dotenv parser. Keep credentials in PHP.
    @'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$env = Dotenv\Dotenv::parse(file_get_contents('.env'));
(new Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables)->bootstrap($app);
(new Illuminate\Foundation\Bootstrap\LoadConfiguration)->bootstrap($app);
$name = $app['config']->get('database.default');
$db = $app['config']->get("database.connections.$name");
if (!in_array($db['driver'] ?? '', ['mysql', 'mariadb'], true)
    || !in_array($db['host'] ?? '', ['localhost', '127.0.0.1', '::1'], true)
    || !empty($db['url']) || !empty($db['unix_socket']) || isset($db['read']) || isset($db['write'])) {
    throw new RuntimeException('Expected a local MySQL or MariaDB connection using DB_HOST and DB_PORT.');
}
foreach (['DB_HOST'=>'host', 'DB_PORT'=>'port', 'DB_DATABASE'=>'database', 'DB_USERNAME'=>'username'] as $key=>$field) {
    if (isset($env[$key]) && (string)$db[$field] !== $env[$key]) {
        throw new RuntimeException("Laravel and .env disagree on $key. Check cached configuration and environment variables.");
    }
}
$database = $env['DB_DATABASE'] ?? '';
if (!preg_match('/^[\p{L}\p{N}_-]{1,64}$/uD', $database)
    || in_array(strtolower($database), ['mysql','sys','information_schema','performance_schema','phpmyadmin'], true)) {
    throw new RuntimeException('Missing, invalid or reserved DB_DATABASE.');
}
$port = filter_var($db['port'], FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>65535]]);
if (!$port) { throw new RuntimeException('Invalid DB_PORT.'); }
$dsn = "mysql:host={$db['host']};port=$port;charset=utf8mb4";
$pdo = new PDO($dsn, $db['username'], $db['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
echo "Target: {$db['host']}:$port / $database", PHP_EOL;
$check = $pdo->prepare('SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
$check->execute([$database]);
if (!$check->fetchColumn()) {
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database created.", PHP_EOL;
} else {
    echo "Using existing database.", PHP_EOL;
}
'@ | & $php
    if ($LASTEXITCODE -ne 0) { throw 'Database setup failed. Migrations were not started.' }

    # The local project sets APP_ENV=production.
    & $php artisan migrate --force --no-interaction
    if ($LASTEXITCODE -ne 0) { throw 'Laravel migration failed.' }
} finally {
    Pop-Location
}
