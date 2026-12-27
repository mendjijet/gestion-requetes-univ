<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

if (Auth::primaryRole() !== 'ETUDIANT') {
    redirect('/dashboard.php');
}

$api = new ApiClient(Auth::token());
$res = $api->get('/api/requetes/mes-requetes');
$requetes = is_array($res['body']) ? $res['body'] : [];

$pageTitle = 'Mes requêtes';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="app-shell">
        <?php require __DIR__ . '/../src/layout/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/../src/layout/topbar.php'; ?>

            <main class="app-content">
                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                    <div>
                        <h1 class="fw-bold mb-1" style="font-size:1.4rem;">Mes requêtes</h1>
                        <p class="text-muted mb-0" style="font-size:0.92rem;">
                            Suivez l'évolution de vos demandes de documents.
                        </p>
                    </div>
                    <a href="<?= url('/nouvelle-requete.php') ?>" class="btn btn-sky">
                        <i class="bi bi-plus-circle"></i> Nouvelle requête
                    </a>
                </div>

                <?php if (empty($requetes)): ?>
                    <div class="card-clean">
                        <div class="card-clean-body text-center py-5">
                            <i class="bi bi-inbox" style="font-size:3rem;color:var(--slate-400);"></i>
                            <h5 class="mt-3 fw-semibold">Aucune requête pour le moment</h5>
                            <p class="text-muted">Vous n'avez encore déposé aucune demande de document.</p>
                            <a href="<?= url('/nouvelle-requete.php') ?>" class="btn btn-sky mt-2">
                                <i class="bi bi-plus-circle"></i> Déposer ma première requête
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($requetes as $r): ?>
                            <?php $couleur = $r['statutCouleur'] ?? '#64748B'; ?>
                            <div class="col-12 col-md-6">
                                <a href="<?= url('/requete-detail.php?id=' . (int)$r['id']) ?>" class="requete-card">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <span class="requete-ref"><?= e($r['reference'] ?? '') ?></span>
                                        <span class="status-badge"
                                              style="background: <?= e($couleur) ?>1A; color: <?= e($couleur) ?>; border: 1px solid <?= e($couleur) ?>44;">
                                        <?= e($r['statutLibelle'] ?? '') ?>
                                    </span>
                                    </div>
                                    <div class="requete-title"><?= e($r['typeDocumentLibelle'] ?? '') ?></div>
                                    <div class="requete-meta">
                                        <span><i class="bi bi-calendar3"></i> <?= e($r['anneeAcademique'] ?? '—') ?></span>
                                        <span><i class="bi bi-diagram-3"></i> <?= e($r['filiere'] ?? '—') ?></span>
                                        <span><i class="bi bi-layers"></i> <?= e($r['niveau'] ?? '—') ?></span>
                                        <?php if (!empty($r['semestre'])): ?>
                                            <span><i class="bi bi-clock-history"></i> <?= e($r['semestre']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center"
                                         style="font-size:0.8rem;color:var(--slate-500);">
                                    <span><i class="bi bi-send"></i> Déposée le
                                        <?= e(date('d/m/Y H:i', strtotime($r['dateSoumission'] ?? 'now'))) ?>
                                    </span>
                                        <span class="fw-semibold text-primary">Voir détail <i class="bi bi-arrow-right"></i></span>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>