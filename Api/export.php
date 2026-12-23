<?php

require __DIR__ . '/../bootstrap.php';

use Classes\Database;
use Classes\ExportCSV;
use Classes\HttpException;

try {
    ExportCSV::export('gender-names.csv', new Database());
} catch (HttpException $e) {
    http_response_code($e->getCode());
    header('Content-type: text/plain; charset=utf-8');
    echo $e->getMessage();
}
