<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';

Auth::start();
Auth::requireLogin();

$docId = (int)($_GET['id'] ?? 0);
if ($docId <= 0) redirect('/mes-requetes.php');

$url = rtrim(API_URL, '/') . "/api/documents/{$docId}/download";

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HEADER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Authorization: Bearer ' . Auth::token(),
]);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

$response = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE) ?: 'application/octet-stream';
curl_close($ch);

if ($response === false || $status !== 200) {
    flash('danger', 'Document introuvable.');
    redirect('/mes-requetes.php');
}

$headers = substr($response, 0, $headerSize);
$body = substr($response, $headerSize);

$filename = 'document-' . $docId;
if (preg_match('/filename\*=UTF-8\'\'([^\r\n;]+)/i', $headers, $m)) {
    $filename = urldecode($m[1]);
} elseif (preg_match('/filename="?([^"\r\n;]+)"?/i', $headers, $m)) {
    $filename = $m[1];
}

header('Content-Type: ' . $contentType);
header('Content-Disposition: attachment; filename="' . addslashes($filename) . '"');
header('Content-Length: ' . strlen($body));
echo $body;
exit;