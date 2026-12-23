<?php

header("Content-type: application/json; charset=utf-8");

require __DIR__ . '/../bootstrap.php';

use Classes\Api;
use Classes\Database;
use Classes\JsonError;

// A printed warning would break the JSON
ini_set('display_errors', '0');
set_exception_handler(JsonError::respond(...));

// Only POST requests are accepted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['message' => 'Only POST requests are accepted']);
    return;
}

$name = trim((string) ($_POST['search'] ?? ''));
$name = mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1);
$database = new Database();

if (!$database->validName($name)) {
    http_response_code(422);
    echo json_encode(['message' => 'Enter one first name: letters only (accents are fine), 3 to 25 characters.']);
    return;
}

$storedAnswer = fn (array $stored): array => [
    'id' => $stored['id'],
    'name' => $stored['firstName'],
    'gender' => $stored['gender'],
    'probability' => (float) $stored['probability'],
    'count' => (int) $stored['counter'],
    'status' => 'exists'
];

// Names we already have are answered from the database, the API has a small daily quota
$stored = $database->find($name);
if ($stored !== null) {
    echo json_encode($storedAnswer($stored));
    return;
}

$response = (new Api())->requestGenderizeIO([$name]);
$response['status'] = 'rejected';

if ($response['eligible']) {
    $id = $database->save($response);

    // Stored by another request in the meantime
    if ($id === null) {
        echo json_encode($storedAnswer($database->find($response['name'])));
        return;
    }

    if (!$id) {
        http_response_code(500);
        echo json_encode(['message' => 'The name could not be saved, please try again.']);
        return;
    }

    http_response_code(201);
    $response['id'] = (int) $id;
    $response['status'] = 'stored';
}

echo json_encode($response);
