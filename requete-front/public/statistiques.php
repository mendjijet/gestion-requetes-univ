<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

$role = Auth::primaryRole();
if (!in_array($role, ['SCOLARITE', 'ADMIN'], true)) {
    redirect('/dashboard.php');
}

$api = new ApiClient(Auth::token());
$stats = $api->get('/api/requetes/stats')['body'] ?? [];
$statuts = $api->get('/api/referentiels/statuts')['body'] ?? [];

$total = (int)($stats['total'] ?? 0);
$counts = [];
foreach (($stats['parStatut'] ?? []) as $ps) {
    $counts[$ps['code']] = (int)$ps['count'];
}
$delais = $stats['delaisMoyens'] ?? [];

$max = 1;
foreach ($statuts as $st) {
    $max = max($max, $counts[$st['code']] ?? 0);
}

$pageTitle = 'Statistiques';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="app-shell">
        <?php require __DIR__ . '/../src/layout/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/../src/layout/topbar.php'; ?>

            <main class="app-content">
                <div class="mb-4">
                    <h1 class="fw-bold mb-1" style="font-size:1.4rem;">Statistiques</h1>
                    <p class="text-muted mb-0" style="font-size:0.92rem;">
                        Vue d'ensemble des requêtes traitées par la scolarité.
                    </p>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-4">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-collection"></i></div>
                            <div>
                                <div class="stat-label">Total des requêtes</div>
                                <div class="stat-value"><?= number_format($total) ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <h2 class="fw-bold mb-3" style="font-size:1.1rem;">Répartition par statut</h2>
                <div class="row g-3 mb-4">
                    <?php foreach ($statuts as $st):
                        $c = $st['couleur'] ?? '#64748B';
                        $n = $counts[$st['code']] ?? 0;
                        $pct = $total > 0 ? round(($n / $total) * 100, 1) : 0;
                        $barWidth = $max > 0 ? round(($n / $max) * 100) : 0;
                        ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <div class="card-clean h-100">
                                <div class="card-clean-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                    <span class="status-badge"
                                          style="background: <?= e($c) ?>1A; color: <?= e($c) ?>; border: 1px solid <?= e($c) ?>44;">
                                        <?= e($st['libelle']) ?>
                                    </span>
                                        <span class="fw-bold" style="font-size:1.35rem;"><?= number_format($n) ?></span>
                                    </div>
                                    <div class="progress" style="height:8px; border-radius:999px;">
                                        <div class="progress-bar"
                                             style="width:<?= (int)$barWidth ?>%; background: <?= e($c) ?>;"></div>
                                    </div>
                                    <div class="text-muted mt-2" style="font-size:0.78rem;"><?= $pct ?>% du total</div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <h2 class="fw-bold mb-3" style="font-size:1.1rem;">Délai moyen de traitement</h2>
                <div class="card-clean">
                    <div class="card-clean-body p-0">
                        <?php if (empty($delais)): ?>
                            <div class="p-4 text-center text-muted">
                                <i class="bi bi-clock-history" style="font-size:2rem;"></i>
                                <p class="mb-0 mt-2">Aucune requête terminée pour le moment.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle mb-0">
                                    <thead style="background:var(--slate-50);">
                                    <tr>
                                        <th class="ps-3">Type de document</th>
                                        <th class="text-end pe-3">Délai moyen (soumission → disponibilité)</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($delais as $d): ?>
                                        <tr>
                                            <td class="ps-3 fw-semibold"><?= e($d['typeDocument'] ?? '') ?></td>
                                            <td class="text-end pe-3">
                                            <span class="status-badge"
                                                  style="background:var(--sky-50); color:var(--sky-700); border:1px solid var(--sky-200);">
                                                <i class="bi bi-hourglass-split"></i>
                                                <?= e(formatDureeHeures((float)($d['heuresMoyennes'] ?? 0))) ?>
                                            </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>