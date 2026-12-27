<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();

header('Content-Type: application/json; charset=utf-8');

$path = $_GET['path'] ?? '';
if (!str_starts_with($path, '/api/')) {
    http_response_code(400);
    echo json_encode(['error' => 'Chemin invalide']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$query = $_GET;
unset($query['path']);
if (!empty($query)) {
    $path .= (str_contains($path, '?') ? '&' : '?') . http_build_query($query);
}

$body = null;
if ($method !== 'GET') {
    $raw = file_get_contents('php://input');
    if ($raw) {
        $body = json_decode($raw, true);
    }
}

$api = new ApiClient(Auth::token());
$res = $api->request($method, $path, $body);

http_response_code($res['status']);
if ($res['body'] !== null) {
    echo json_encode($res['body']);
}