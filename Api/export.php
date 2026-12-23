<?php

require __DIR__ . '/../bootstrap.php';

use Classes\Database;
use Classes\ExportCSV;
use Classes\HttpException;

$gender = in_array($_GET['gender'] ?? '', ['male', 'female'], true) ? $_GET['gender'] : null;
$fileName = $gender === null ? 'gender-names.csv' : "gender-names-$gender.csv";

try {
    ExportCSV::export($fileName, new Database(), $gender);
} catch (HttpException $e) {
    http_response_code($e->getCode());
    header('Content-type: text/plain; charset=utf-8');
    echo $e->getMessage();
}
