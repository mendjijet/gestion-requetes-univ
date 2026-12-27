<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

$role = Auth::primaryRole();
if (!in_array($role, ['SCOLARITE', 'CELLULE_INFO', 'ADMIN'], true)) {
    http_response_code(403);
    exit('Accès refusé');
}

$api = new ApiClient(Auth::token());

$filters = [];
foreach (['statutCode', 'formationId', 'filiereId', 'niveauId', 'anneeId', 'typeDocId', 'semestreId', 'du', 'au'] as $k) {
    if (!empty($_GET[$k])) {
        $filters[$k] = trim((string)$_GET[$k]);
    }
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="requetes-' . date('Ymd-His') . '.csv"');
echo "\xEF\xBB\xBF"; // BOM UTF-8 pour Excel

$out = fopen('php://output', 'w');

fputcsv($out, [
    'Référence', 'Matricule', 'Étudiant', 'Document',
    'Année', 'Formation', 'Filière', 'Niveau', 'Semestre',
    'Statut', 'Date soumission', 'Date disponibilité'
], ';');

$page = 0;
$size = 100;
$maxPages = 50; // garde-fou : 5000 lignes max

do {
    $qs = array_merge($filters, ['page' => $page, 'size' => $size]);
    $res = $api->get('/api/requetes/dashboard?' . http_build_query($qs));
    $data = is_array($res['body']) ? $res['body'] : [];
    $content = $data['content'] ?? [];

    foreach ($content as $r) {
        fputcsv($out, [
            $r['reference'] ?? '',
            $r['matricule'] ?? '',
            trim(($r['etudiantPrenom'] ?? '') . ' ' . ($r['etudiantNom'] ?? '')),
            $r['typeDocumentLibelle'] ?? '',
            $r['anneeAcademique'] ?? '',
            $r['formation'] ?? '',
            $r['filiere'] ?? '',
            $r['niveau'] ?? '',
            $r['semestre'] ?? '',
            $r['statutLibelle'] ?? '',
            !empty($r['dateSoumission']) ? date('d/m/Y H:i', strtotime($r['dateSoumission'])) : '',
            !empty($r['dateDisponibilite']) ? date('d/m/Y H:i', strtotime($r['dateDisponibilite'])) : '',
        ], ';');
    }

    $totalPages = (int)($data['totalPages'] ?? 0);
    $page++;
} while ($page < $totalPages && $page < $maxPages);

fclose($out);
exit;