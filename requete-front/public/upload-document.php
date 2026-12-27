<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/mes-requetes.php');

$requeteId = (int)($_POST['requete_id'] ?? 0);
$additionnel = ($_POST['additionnel'] ?? '0') === '1';

if ($requeteId <= 0 || empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    flash('danger', 'Fichier manquant ou invalide.');
    redirect('/requete-detail.php?id=' . $requeteId);
}

$api = new ApiClient(Auth::token());
$res = $api->upload(
    "/api/documents/upload?requeteId={$requeteId}&additionnel=" . ($additionnel ? 'true' : 'false'),
    $_FILES['file']
);

if ($res['status'] === 200) {
    flash('success', 'Document ajouté avec succès.');
} else {
    $msg = is_array($res['body']) && isset($res['body']['message'])
        ? $res['body']['message']
        : 'Erreur lors de l\'upload (code ' . $res['status'] . ').';
    flash('danger', $msg);
}

redirect('/requete-detail.php?id=' . $requeteId);