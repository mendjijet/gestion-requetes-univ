<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('/mes-requetes.php');

$requeteId   = (int)($_POST['requete_id'] ?? 0);
$action      = $_POST['action'] ?? '';
$commentaire = trim($_POST['commentaire'] ?? '');
$description = trim($_POST['description'] ?? '');

if ($requeteId <= 0 || $action === '') {
    flash('danger', 'Action invalide.');
    redirect('/mes-requetes.php');
}

$body = ['action' => $action];
if ($commentaire !== '') $body['commentaire'] = $commentaire;
if ($description !== '') $body['description'] = $description;

// Pour DEMANDER_DOCUMENTS : si commentaire vide, copier la description
// pour que l'observation côté étudiant affiche le texte demandé
if ($action === 'DEMANDER_DOCUMENTS' && $commentaire === '' && $description !== '') {
    $body['commentaire'] = $description;
}

$api = new ApiClient(Auth::token());
$res = $api->post("/api/requetes/{$requeteId}/actions", $body);

if ($res['status'] === 200) {
    flash('success', 'Action effectuée avec succès.');
} else {
    $msg = is_array($res['body']) && isset($res['body']['message'])
        ? $res['body']['message']
        : 'Erreur (code ' . $res['status'] . ').';
    flash('danger', $msg);
}

redirect('/requete-detail.php?id=' . $requeteId);