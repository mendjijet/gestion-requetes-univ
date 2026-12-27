<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

$api = new ApiClient(Auth::token());
$res = $api->get('/api/notifications');
$notifs = is_array($res['body']) ? $res['body'] : [];

$countRes = $api->get('/api/notifications/count');
$nonLues = (int)($countRes['body']['nonLues'] ?? 0);

$pageTitle = 'Notifications';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="app-shell">
        <?php require __DIR__ . '/../src/layout/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/../src/layout/topbar.php'; ?>

            <main class="app-content">
                <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                    <div>
                        <h1 class="fw-bold mb-1" style="font-size:1.4rem;">Notifications</h1>
                        <p class="text-muted mb-0" style="font-size:0.92rem;">
                            <?= $nonLues ?> notification<?= $nonLues > 1 ? 's' : '' ?> non
                            lue<?= $nonLues > 1 ? 's' : '' ?>.
                        </p>
                    </div>
                    <?php if ($nonLues > 0): ?>
                        <form method="post" action="<?= url('/notification-action.php') ?>">
                            <input type="hidden" name="action" value="lues">
                            <button type="submit" class="btn btn-sky-outline">
                                <i class="bi bi-check2-all"></i> Tout marquer comme lu
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if (empty($notifs)): ?>
                    <div class="card-clean">
                        <div class="card-clean-body text-center py-5">
                            <i class="bi bi-bell-slash" style="font-size:3rem;color:var(--slate-400);"></i>
                            <h5 class="mt-3 fw-semibold">Aucune notification</h5>
                            <p class="text-muted mb-0">Vous n'avez pas encore reçu de notification.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="d-grid gap-2">
                        <?php foreach ($notifs as $n):
                            $lue = !empty($n['lue']);
                            ?>
                            <div class="card-clean" style="<?= $lue ? '' : 'border-left: 4px solid var(--sky-500);' ?>">
                                <div class="card-clean-body d-flex gap-3 align-items-start">
                                    <div class="stat-icon"
                                         style="width:42px;height:42px;font-size:1.05rem; <?= $lue ? 'background:var(--slate-100);color:var(--slate-500);' : '' ?>">
                                        <i class="bi <?= $lue ? 'bi-bell' : 'bi-bell-fill' ?>"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-start gap-2 flex-wrap">
                                            <div class="fw-semibold"><?= e($n['titre'] ?? '') ?></div>
                                            <span class="text-muted" style="font-size:0.78rem;">
                                            <?= e(date('d/m/Y H:i', strtotime($n['dateCreation'] ?? 'now'))) ?>
                                        </span>
                                        </div>
                                        <div class="text-muted"
                                             style="font-size:0.9rem;"><?= e($n['message'] ?? '') ?></div>
                                        <div class="mt-2 d-flex gap-2 flex-wrap">
                                            <?php if (!empty($n['requeteId'])): ?>
                                                <a href="<?= url('/requete-detail.php?id=' . (int)$n['requeteId']) ?>"
                                                   class="btn btn-sm btn-sky-outline">
                                                    <i class="bi bi-eye"></i> Voir la requête
                                                    <?php if (!empty($n['requeteReference'])): ?>
                                                        (<?= e($n['requeteReference']) ?>)
                                                    <?php endif; ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!$lue): ?>
                                                <form method="post" action="<?= url('/notification-action.php') ?>">
                                                    <input type="hidden" name="action" value="lue">
                                                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-light border">
                                                        <i class="bi bi-check2"></i> Marquer comme lue
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>