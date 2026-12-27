<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

$flash = consumeFlash();
$u = Auth::user();
$role = Auth::primaryRole();
$api = new ApiClient(Auth::token());

$roleLabel = match ($role) {
    'ETUDIANT' => 'Étudiant',
    'SCOLARITE' => 'Scolarité',
    'CELLULE_INFO' => 'Cellule informatique',
    'ADMIN' => 'Administrateur',
    default => 'Utilisateur',
};

$card1Label = 'Requêtes en cours';
$card2Label = 'Documents prêts';
$card1Value = 0;
$card2Value = 0;
$card3Label = 'Notifications';
$card3Value = unreadNotificationsCount();

if ($role === 'ETUDIANT') {
    $mes = $api->get('/api/requetes/mes-requetes')['body'] ?? [];
    $mes = is_array($mes) ? $mes : [];
    $enCours = 0;
    $pretes = 0;
    foreach ($mes as $r) {
        $code = $r['statutCode'] ?? '';
        if (in_array($code, ['SOUMISE', 'EN_ATTENTE_DOCUMENTS', 'VALIDEE_SCOLARITE', 'TRANSMISE_INFORMATIQUE', 'EN_TRAITEMENT_INFORMATIQUE', 'TRAITEE_INFORMATIQUE'], true)) {
            $enCours++;
        }
        if ($code === 'PRETE') $pretes++;
    }
    $card1Label = 'Requêtes en cours';
    $card1Value = $enCours;
    $card2Label = 'Documents prêts';
    $card2Value = $pretes;
} elseif ($role === 'CELLULE_INFO') {
    $aDemarrer = (int)($api->get('/api/requetes/dashboard?statutCode=TRANSMISE_INFORMATIQUE&size=1')['body']['totalElements'] ?? 0);
    $enCours = (int)($api->get('/api/requetes/dashboard?statutCode=EN_TRAITEMENT_INFORMATIQUE&size=1')['body']['totalElements'] ?? 0);
    $card1Label = 'À démarrer';
    $card1Value = $aDemarrer;
    $card2Label = 'En cours';
    $card2Value = $enCours;
} else {
    // SCOLARITE / ADMIN
    $aValider = (int)($api->get('/api/requetes/dashboard?statutCode=SOUMISE&size=1')['body']['totalElements'] ?? 0);
    $attenteDocs = (int)($api->get('/api/requetes/dashboard?statutCode=EN_ATTENTE_DOCUMENTS&size=1')['body']['totalElements'] ?? 0);
    $card1Label = 'À valider';
    $card1Value = $aValider;
    $card2Label = 'En attente de documents';
    $card2Value = $attenteDocs;
}

$pageTitle = 'Tableau de bord';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="app-shell">
        <?php require __DIR__ . '/../src/layout/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/../src/layout/topbar.php'; ?>

            <main class="app-content">
                <?php if ($flash): ?>
                    <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'danger' ?> alert-dismissible fade show">
                        <?= e($flash['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="hero-card">
                    <h1>Bonjour, <?= e($u['prenom']) ?> 👋</h1>
                    <p>Bienvenue sur votre espace <strong><?= e($roleLabel) ?></strong> — <?= e(APP_NAME) ?>.</p>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-12 col-md-4">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-envelope-paper"></i></div>
                            <div>
                                <div class="stat-label"><?= e($card1Label) ?></div>
                                <div class="stat-value"><?= number_format($card1Value) ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="stat-card">
                            <div class="stat-icon"><i class="bi bi-check2-circle"></i></div>
                            <div>
                                <div class="stat-label"><?= e($card2Label) ?></div>
                                <div class="stat-value"><?= number_format($card2Value) ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <a href="<?= url('/notifications.php') ?>" class="stat-card text-decoration-none text-reset">
                            <div class="stat-icon"><i class="bi bi-bell"></i></div>
                            <div>
                                <div class="stat-label"><?= e($card3Label) ?></div>
                                <div class="stat-value"><?= number_format($card3Value) ?></div>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-lg-8">
                        <div class="card-clean h-100">
                            <div class="card-clean-header">
                                <i class="bi bi-person-badge text-primary"></i> Mon profil
                            </div>
                            <div class="card-clean-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="text-muted small">Nom complet</div>
                                        <div class="fw-semibold"><?= e($u['prenom'] . ' ' . $u['nom']) ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Email</div>
                                        <div class="fw-semibold"><?= e($u['email']) ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Rôle</div>
                                        <span class="role-chip"><?= e($roleLabel) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-4">
                        <div class="card-clean h-100">
                            <div class="card-clean-header">
                                <i class="bi bi-lightning-charge text-primary"></i> Actions rapides
                            </div>
                            <div class="card-clean-body d-grid gap-2">
                                <?php if ($role === 'ETUDIANT'): ?>
                                    <a href="<?= url('/nouvelle-requete.php') ?>" class="btn btn-sky">
                                        <i class="bi bi-plus-circle"></i> Nouvelle requête
                                    </a>
                                    <a href="<?= url('/mes-requetes.php') ?>" class="btn btn-sky-outline">
                                        <i class="bi bi-list-check"></i> Mes requêtes
                                    </a>
                                <?php elseif ($role === 'SCOLARITE'): ?>
                                    <a href="<?= url('/requetes.php') ?>" class="btn btn-sky">
                                        <i class="bi bi-inbox"></i> Traiter les requêtes
                                    </a>
                                <?php elseif ($role === 'CELLULE_INFO'): ?>
                                    <a href="<?= url('/requetes.php') ?>" class="btn btn-sky">
                                        <i class="bi bi-cpu"></i> Requêtes à traiter
                                    </a>
                                <?php elseif ($role === 'ADMIN'): ?>
                                    <a href="<?= url('/admin-import.php') ?>" class="btn btn-sky">
                                        <i class="bi bi-upload"></i> Importer étudiants
                                    </a>
                                <?php endif; ?>
                                <a href="<?= url('/notifications.php') ?>" class="btn btn-sky-outline">
                                    <i class="bi bi-bell"></i> Notifications
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>