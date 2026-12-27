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
    redirect('/dashboard.php');
}

$api = new ApiClient(Auth::token());

$formations = $api->get('/api/referentiels/formations')['body'] ?? [];
$filieres = $api->get('/api/referentiels/filieres')['body'] ?? [];
$niveaux = $api->get('/api/referentiels/niveaux')['body'] ?? [];
$annees = $api->get('/api/referentiels/annees')['body'] ?? [];
$semestres = $api->get('/api/referentiels/semestres')['body'] ?? [];
$statuts = $api->get('/api/referentiels/statuts')['body'] ?? [];
$typesDocs = $api->get('/api/referentiels/types-documents')['body'] ?? [];

$isFirstLoad = empty($_GET);

$f = [
    'statutCode' => trim($_GET['statutCode'] ?? ''),
    'formationId' => (int)($_GET['formationId'] ?? 0) ?: null,
    'filiereId' => (int)($_GET['filiereId'] ?? 0) ?: null,
    'niveauId' => (int)($_GET['niveauId'] ?? 0) ?: null,
    'anneeId' => (int)($_GET['anneeId'] ?? 0) ?: null,
    'typeDocId' => (int)($_GET['typeDocId'] ?? 0) ?: null,
    'semestreId' => (int)($_GET['semestreId'] ?? 0) ?: null,
    'du' => trim($_GET['du'] ?? ''),
    'au' => trim($_GET['au'] ?? ''),
];

if ($role === 'CELLULE_INFO' && $isFirstLoad) {
    $f['statutCode'] = 'TRANSMISE_INFORMATIQUE';
}

$page = max(0, (int)($_GET['page'] ?? 0));
$size = 15;

$qs = ['page' => $page, 'size' => $size];
foreach (['statutCode', 'formationId', 'filiereId', 'niveauId', 'anneeId', 'typeDocId', 'semestreId', 'du', 'au'] as $k) {
    if ($f[$k] !== '' && $f[$k] !== null) $qs[$k] = $f[$k];
}

$res = $api->get('/api/requetes/dashboard?' . http_build_query($qs));
$pageData = is_array($res['body']) ? $res['body'] : [];
$requetes = $pageData['content'] ?? [];
$totalElements = (int)($pageData['totalElements'] ?? 0);
$totalPages = (int)($pageData['totalPages'] ?? 0);
$currentPage = (int)($pageData['page'] ?? $page);

$quickChips = $role === 'CELLULE_INFO'
    ? [
        ['label' => 'À démarrer', 'code' => 'TRANSMISE_INFORMATIQUE'],
        ['label' => 'En cours', 'code' => 'EN_TRAITEMENT_INFORMATIQUE'],
        ['label' => 'Terminées', 'code' => 'TRAITEE_INFORMATIQUE'],
    ]
    : [
        ['label' => 'À valider', 'code' => 'SOUMISE'],
        ['label' => 'En attente docs', 'code' => 'EN_ATTENTE_DOCUMENTS'],
        ['label' => 'Validées', 'code' => 'VALIDEE_SCOLARITE'],
        ['label' => 'Transmises', 'code' => 'TRANSMISE_INFORMATIQUE'],
        ['label' => 'Traitement fini', 'code' => 'TRAITEE_INFORMATIQUE'],
        ['label' => 'Prêtes', 'code' => 'PRETE'],
    ];

$chipIcons = [
    'SOUMISE' => 'bi-inbox',
    'EN_ATTENTE_DOCUMENTS' => 'bi-hourglass-split',
    'VALIDEE_SCOLARITE' => 'bi-check2-circle',
    'TRANSMISE_INFORMATIQUE' => 'bi-send',
    'EN_TRAITEMENT_INFORMATIQUE' => 'bi-gear',
    'TRAITEE_INFORMATIQUE' => 'bi-check2-all',
    'PRETE' => 'bi-bag-check',
];

function buildListUrl(array $f, array $override = [], ?int $page = null): string
{
    $params = [];
    foreach (['statutCode', 'formationId', 'filiereId', 'niveauId', 'anneeId', 'typeDocId', 'semestreId', 'du', 'au'] as $k) {
        if (!empty($f[$k])) $params[$k] = $f[$k];
    }
    if ($page !== null) $params['page'] = $page;
    foreach ($override as $k => $v) {
        if ($v === null || $v === '') unset($params[$k]);
        else $params[$k] = $v;
    }
    $s = http_build_query($params);
    return url('/requetes.php' . ($s !== '' ? '?' . $s : ''));
}

// Query string pour l'export CSV (mêmes filtres, sans pagination)
$exportQs = [];
foreach (['statutCode', 'formationId', 'filiereId', 'niveauId', 'anneeId', 'typeDocId', 'semestreId', 'du', 'au'] as $k) {
    if (!empty($f[$k])) $exportQs[$k] = $f[$k];
}

$pageTitle = $role === 'CELLULE_INFO' ? 'Requêtes à traiter' : 'Toutes les requêtes';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="app-shell">
        <?php require __DIR__ . '/../src/layout/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/../src/layout/topbar.php'; ?>

            <main class="app-content">
                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                    <div>
                        <h1 class="fw-bold mb-1" style="font-size:1.4rem;">
                            <?= $role === 'CELLULE_INFO' ? 'Requêtes à traiter' : 'Toutes les requêtes' ?>
                        </h1>
                        <p class="text-muted mb-0" style="font-size:0.92rem;">
                            <?= number_format($totalElements) ?> requête<?= $totalElements > 1 ? 's' : '' ?>
                            trouvée<?= $totalElements > 1 ? 's' : '' ?>.
                        </p>
                    </div>
                    <div class="d-flex gap-2 no-print">
                        <a href="<?= url('/export-csv.php' . (!empty($exportQs) ? '?' . http_build_query($exportQs) : '')) ?>"
                           class="btn btn-sky-outline btn-sm">
                            <i class="bi bi-file-earmark-spreadsheet"></i> Exporter CSV
                        </a>
                        <button type="button" class="btn btn-sky-outline btn-sm" onclick="window.print()">
                            <i class="bi bi-printer"></i> Imprimer
                        </button>
                    </div>
                </div>

                <div class="filter-chips no-print">
                    <a href="<?= e(buildListUrl($f, ['statutCode' => null], 0)) ?>"
                       class="chip-btn <?= $f['statutCode'] === '' ? 'active' : '' ?>">
                        <i class="bi bi-collection"></i> Tous
                    </a>
                    <?php foreach ($quickChips as $chip): ?>
                        <a href="<?= e(buildListUrl($f, ['statutCode' => $chip['code']], 0)) ?>"
                           class="chip-btn <?= $f['statutCode'] === $chip['code'] ? 'active' : '' ?>">
                            <i class="bi <?= e($chipIcons[$chip['code']] ?? 'bi-dot') ?>"></i>
                            <?= e($chip['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="card-clean mb-4 no-print">
                    <div class="card-clean-body">
                        <form method="get" action="<?= url('/requetes.php') ?>" class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label">Statut</label>
                                <select name="statutCode" class="form-select form-select-sm">
                                    <option value="">Tous</option>
                                    <?php foreach ($statuts as $s): ?>
                                        <option value="<?= e($s['code']) ?>" <?= $f['statutCode'] === $s['code'] ? 'selected' : '' ?>>
                                            <?= e($s['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Année</label>
                                <select name="anneeId" class="form-select form-select-sm">
                                    <option value="">Toutes</option>
                                    <?php foreach ($annees as $a): ?>
                                        <option value="<?= (int)$a['id'] ?>" <?= (int)($f['anneeId'] ?? 0) === (int)$a['id'] ? 'selected' : '' ?>>
                                            <?= e($a['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Formation</label>
                                <select name="formationId" class="form-select form-select-sm">
                                    <option value="">Toutes</option>
                                    <?php foreach ($formations as $fo): ?>
                                        <option value="<?= (int)$fo['id'] ?>" <?= (int)($f['formationId'] ?? 0) === (int)$fo['id'] ? 'selected' : '' ?>>
                                            <?= e($fo['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Filière</label>
                                <select name="filiereId" class="form-select form-select-sm">
                                    <option value="">Toutes</option>
                                    <?php foreach ($filieres as $fi): ?>
                                        <option value="<?= (int)$fi['id'] ?>" <?= (int)($f['filiereId'] ?? 0) === (int)$fi['id'] ? 'selected' : '' ?>>
                                            <?= e($fi['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Niveau</label>
                                <select name="niveauId" class="form-select form-select-sm">
                                    <option value="">Tous</option>
                                    <?php foreach ($niveaux as $n): ?>
                                        <option value="<?= (int)$n['id'] ?>" <?= (int)($f['niveauId'] ?? 0) === (int)$n['id'] ? 'selected' : '' ?>>
                                            <?= e($n['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Type de document</label>
                                <select name="typeDocId" class="form-select form-select-sm">
                                    <option value="">Tous</option>
                                    <?php foreach ($typesDocs as $t): ?>
                                        <option value="<?= (int)$t['id'] ?>" <?= (int)($f['typeDocId'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>>
                                            <?= e($t['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Semestre</label>
                                <select name="semestreId" class="form-select form-select-sm">
                                    <option value="">Tous</option>
                                    <?php foreach ($semestres as $se): ?>
                                        <option value="<?= (int)$se['id'] ?>" <?= (int)($f['semestreId'] ?? 0) === (int)$se['id'] ? 'selected' : '' ?>>
                                            <?= e($se['libelle']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Du</label>
                                <input type="date" name="du" value="<?= e($f['du']) ?>"
                                       class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Au</label>
                                <input type="date" name="au" value="<?= e($f['au']) ?>"
                                       class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2 d-grid">
                                <button type="submit" class="btn btn-sky btn-sm">
                                    <i class="bi bi-funnel"></i> Filtrer
                                </button>
                            </div>
                            <div class="col-md-2 d-grid">
                                <a href="<?= url('/requetes.php') ?>" class="btn btn-sky-outline btn-sm">
                                    <i class="bi bi-arrow-counterclockwise"></i> Réinitialiser
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card-clean">
                    <div class="card-clean-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="font-size:0.9rem;">
                                <thead style="background: var(--slate-50);">
                                <tr>
                                    <th class="ps-3">Référence</th>
                                    <th>Étudiant</th>
                                    <th>Document</th>
                                    <th>Contexte</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th class="text-end pe-3 no-print"></th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($requetes)): ?>
                                    <tr>
                                        <td colspan="7" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox" style="font-size:2rem;"></i><br>
                                            Aucune requête trouvée pour ces critères.
                                        </td>
                                    </tr>
                                <?php else: foreach ($requetes as $r): ?>
                                    <?php $c = $r['statutCouleur'] ?? '#64748B'; ?>
                                    <tr>
                                        <td class="ps-3 fw-semibold"><?= e($r['reference'] ?? '') ?></td>
                                        <td>
                                            <?= e(trim(($r['etudiantPrenom'] ?? '') . ' ' . ($r['etudiantNom'] ?? ''))) ?>
                                            <br>
                                            <span class="text-muted"
                                                  style="font-size:0.76rem;"><?= e($r['matricule'] ?? '') ?></span>
                                        </td>
                                        <td><?= e($r['typeDocumentLibelle'] ?? '') ?></td>
                                        <td>
                                            <span class="d-block"><?= e($r['anneeAcademique'] ?? '') ?></span>
                                            <span class="text-muted" style="font-size:0.78rem;">
                                            <?= e($r['filiere'] ?? '') ?> · <?= e($r['niveau'] ?? '') ?>
                                                <?php if (!empty($r['semestre'])): ?> · <?= e($r['semestre']) ?><?php endif; ?>
                                        </span>
                                        </td>
                                        <td>
                                        <span class="status-badge"
                                              style="background: <?= e($c) ?>1A; color: <?= e($c) ?>; border: 1px solid <?= e($c) ?>44;">
                                            <?= e($r['statutLibelle'] ?? '') ?>
                                        </span>
                                        </td>
                                        <td class="text-muted" style="font-size:0.82rem;">
                                            <?= e(date('d/m/Y H:i', strtotime($r['dateSoumission'] ?? 'now'))) ?>
                                        </td>
                                        <td class="text-end pe-3 no-print">
                                            <a href="<?= url('/requete-detail.php?id=' . (int)$r['id']) ?>"
                                               class="btn btn-sm btn-sky-outline">
                                                Voir <i class="bi bi-arrow-right"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="mt-4 no-print">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?= $currentPage <= 0 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e(buildListUrl($f, [], max(0, $currentPage - 1))) ?>">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                            <?php for ($p = 0; $p < $totalPages; $p++): ?>
                                <?php if ($p === 0 || $p === $totalPages - 1 || abs($p - $currentPage) <= 2): ?>
                                    <li class="page-item <?= $p === $currentPage ? 'active' : '' ?>">
                                        <a class="page-link" href="<?= e(buildListUrl($f, [], $p)) ?>"><?= $p + 1 ?></a>
                                    </li>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <li class="page-item <?= $currentPage >= $totalPages - 1 ? 'disabled' : '' ?>">
                                <a class="page-link"
                                   href="<?= e(buildListUrl($f, [], min($totalPages - 1, $currentPage + 1))) ?>">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </main>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>