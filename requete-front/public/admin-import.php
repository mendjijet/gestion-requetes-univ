<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

if (Auth::primaryRole() !== 'ADMIN') {
    flash('danger', 'Accès réservé à l\'administrateur.');
    redirect('/dashboard.php');
}

$report = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Veuillez sélectionner un fichier CSV valide.';
    } else {
        $api = new ApiClient(Auth::token());
        $res = $api->upload('/api/admin/etudiants/import', $_FILES['file']);
        if ($res['status'] === 200 && is_array($res['body'])) {
            $report = $res['body'];
        } else {
            $error = is_array($res['body']) && isset($res['body']['message'])
                ? $res['body']['message']
                : 'Erreur lors de l\'import (code ' . $res['status'] . ').';
        }
    }
}

$pageTitle = 'Importer des étudiants';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="app-shell">
        <?php require __DIR__ . '/../src/layout/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/../src/layout/topbar.php'; ?>

            <main class="app-content">
                <div class="mb-4">
                    <h1 class="fw-bold mb-1" style="font-size:1.4rem;">Importer des étudiants</h1>
                    <p class="text-muted mb-0" style="font-size:0.92rem;">
                        Téléversez un fichier CSV pour créer en masse les comptes étudiants.
                    </p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-12 col-lg-7">
                        <div class="card-clean mb-4">
                            <div class="card-clean-header"><i class="bi bi-upload text-primary"></i> Fichier CSV</div>
                            <div class="card-clean-body">
                                <form method="post" enctype="multipart/form-data">
                                    <div class="file-drop mb-3">
                                        <i class="bi bi-cloud-arrow-up"
                                           style="font-size:2rem;color:var(--sky-500);"></i>
                                        <p class="mb-2 mt-2 fw-semibold" style="font-size:0.9rem;">Sélectionnez votre
                                            fichier .csv</p>
                                        <input type="file" name="file" class="form-control" accept=".csv" required>
                                    </div>
                                    <button type="submit" class="btn btn-sky w-100">
                                        <i class="bi bi-play-circle"></i> Lancer l'import
                                    </button>
                                </form>
                            </div>
                        </div>

                        <?php if ($report): ?>
                            <div class="card-clean">
                                <div class="card-clean-header"><i class="bi bi-clipboard-check text-primary"></i>
                                    Rapport d'import
                                </div>
                                <div class="card-clean-body">
                                    <div class="row g-3 mb-3">
                                        <div class="col-4">
                                            <div class="text-muted small">Lignes lues</div>
                                            <div class="fw-bold"
                                                 style="font-size:1.3rem;"><?= (int)($report['totalLignes'] ?? 0) ?></div>
                                        </div>
                                        <div class="col-4">
                                            <div class="text-muted small">Succès</div>
                                            <div class="fw-bold text-success"
                                                 style="font-size:1.3rem;"><?= (int)($report['successCount'] ?? 0) ?></div>
                                        </div>
                                        <div class="col-4">
                                            <div class="text-muted small">Ignorées</div>
                                            <div class="fw-bold text-danger"
                                                 style="font-size:1.3rem;"><?= (int)($report['skippedCount'] ?? 0) ?></div>
                                        </div>
                                    </div>

                                    <?php if (!empty($report['errors'])): ?>
                                        <h6 class="fw-semibold mt-3">Erreurs détaillées</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm align-middle mb-0" style="font-size:0.85rem;">
                                                <thead style="background:var(--slate-50);">
                                                <tr>
                                                    <th>Ligne</th>
                                                    <th>Matricule</th>
                                                    <th>Raison</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                <?php foreach ($report['errors'] as $er): ?>
                                                    <tr>
                                                        <td><?= (int)($er['ligne'] ?? 0) ?></td>
                                                        <td><?= e($er['matricule'] ?? '') ?></td>
                                                        <td class="text-danger"><?= e($er['raison'] ?? '') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12 col-lg-5">
                        <div class="card-clean">
                            <div class="card-clean-header"><i class="bi bi-info-circle text-primary"></i> Format attendu
                            </div>
                            <div class="card-clean-body">
                                <p class="small text-muted">Séparateur point-virgule <code>;</code>, encodage UTF-8,
                                    avec en-tête :</p>
                                <pre class="p-3 rounded mb-3" style="background:var(--slate-50); font-size:0.78rem;">matricule;nom;prenom;email;telephone;date_naissance;sexe
24A12345;MBALLA;Jean;;699000001;2000-05-15;M
24A12346;NGO;Marie;marie.ngo@univ-douala.cm;699000002;;F</pre>
                                <ul class="small text-muted mb-0">
                                    <li><strong>matricule</strong>, <strong>nom</strong>, <strong>prenom</strong> :
                                        obligatoires
                                    </li>
                                    <li><strong>email</strong> : si vide → généré (<code>matricule@univ-douala.cm</code>)
                                    </li>
                                    <li><strong>date_naissance</strong> : format <code>yyyy-MM-dd</code></li>
                                    <li><strong>sexe</strong> : <code>M</code> ou <code>F</code></li>
                                    <li>Mot de passe par défaut : <code>12345</code> (changement obligatoire à la 1re
                                        connexion)
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>