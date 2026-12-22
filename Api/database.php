<?php

header("Content-type: application/json; charset=utf-8");

require __DIR__ . '/../bootstrap.php';

use Classes\Api;
use Classes\Database;
use Classes\NameProcessor;

// Only POST requests are accepted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Only POST requests are accepted']);
    return;
}

$database = new Database();

// Process the next names from the source table
if (($_POST['process'] ?? '') === 'true') {
    // The session remembers rows that gave no new names, the database only knows those that did
    $afterId = max($_SESSION['lastSourceId'] ?? 0, $database->getLastSourceId());

    try {
        $result = (new NameProcessor($database, new Api()))->processNext($afterId);
    } catch (\RuntimeException $e) {
        http_response_code($e->getCode());
        echo json_encode(['message' => $e->getMessage()]);
        return;
    }

    $_SESSION['lastSourceId'] = $result['lastId'];

    echo json_encode($result);
    return;
}

// Load one page of the stored names
$perPage = 20;
$gender = in_array($_POST['gender'] ?? '', ['male', 'female'], true) ? $_POST['gender'] : null;
$beforeId = filter_var($_POST['before'] ?? null, FILTER_VALIDATE_INT) ?: null;

// One extra record tells us if there is a next page
$data = $database->page($gender, $beforeId, $perPage + 1);

echo json_encode([
    'data' => array_slice($data, 0, $perPage),
    'total' => $database->count($gender),
    'hasMore' => count($data) > $perPage
]);
