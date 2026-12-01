<?php

/*
|--------------------------------------------------------------------------
| DATABASE CONFIGURATION
|--------------------------------------------------------------------------
| Render provides DATABASE_URL as an environment variable.
|--------------------------------------------------------------------------
*/

$database_url = getenv('DATABASE_URL');

if (!$database_url) {
    die("DATABASE_URL is not configured.");
}

/*
|--------------------------------------------------------------------------
| PARSE DATABASE URL
|--------------------------------------------------------------------------
*/

$db = parse_url($database_url);

$db_host = $db['host'];
$db_port = $db['port'] ?? 5432;
$db_name = ltrim($db['path'], '/');
$db_user = $db['user'];
$db_password = $db['pass'];

/*
|--------------------------------------------------------------------------
| DATABASE CONNECTION
|--------------------------------------------------------------------------
*/

try {

    $pdo = new PDO(
        "pgsql:host={$db_host};port={$db_port};dbname={$db_name}",
        $db_user,
        $db_password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

} catch (PDOException $e) {

    die("Database connection failed.");

}