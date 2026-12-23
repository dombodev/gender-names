<?php

session_start();

require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
// Docker passes the variables in (compose env_file), so the file is optional
$dotenv->safeLoad();

// Errors are shown only in development, PHP itself shows them by default
error_reporting(E_ALL);
ini_set('display_errors', ($_ENV['APP_ENV'] ?? 'production') === 'development' ? '1' : '0');
