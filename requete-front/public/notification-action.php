<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/notifications.php');

$action = $_POST['action'] ?? '';
$id = (int)($_POST['id'] ?? 0);

$api = new ApiClient(Auth::token());

if ($action === 'lue' && $id > 0) {
    $api->post("/api/notifications/{$id}/lue");
} elseif ($action === 'lues') {
    $api->post('/api/notifications/lues');
}

redirect('/notifications.php');