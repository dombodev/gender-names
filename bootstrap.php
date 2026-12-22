<?php

session_start();

require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
// Docker passes the variables in (compose env_file), so the file is optional
$dotenv->safeLoad();

// Dev environment error reporting
if ($_ENV['APP_ENV'] === 'DEV') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}
