<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

$role = Auth::primaryRole();
$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect($role === 'ETUDIANT' ? '/mes-requetes.php' : '/requetes.php');

$api = new ApiClient(Auth::token());
$res = $api->get("/api/requetes/{$id}");

if ($res['status'] !== 200 || !is_array($res['body'])) {
    flash('danger', 'Requête introuvable.');
    redirect($role === 'ETUDIANT' ? '/mes-requetes.php' : '/requetes.php');
}

$r = $res['body'];
$flash = consumeFlash();

if ($role === 'ETUDIANT') {
    $mes = $api->get('/api/requetes/mes-requetes')['body'] ?? [];
    $ids = array_map(fn($x) => (int)$x['id'], is_array($mes) ? $mes : []);
    if (!in_array($id, $ids, true)) {
        flash('danger', 'Accès interdit à cette requête.');
        redirect('/mes-requetes.php');
    }
}

$statut = $r['statutCode'] ?? '';
$couleur = $r['statutCouleur'] ?? '#64748B';

$etapes = [
    'SOUMISE' => ['label' => 'Soumise', 'date' => $r['dateSoumission'] ?? null],
    'VALIDEE_SCOLARITE' => ['label' => 'Validée par la scolarité', 'date' => $r['dateValidationScolarite'] ?? null],
    'TRANSMISE_INFORMATIQUE' => ['label' => 'Transmise à la cellule info', 'date' => $r['dateTransmissionInformatique'] ?? null],
    'TRAITEE_INFORMATIQUE' => ['label' => 'Traitement terminé', 'date' => $r['dateTraitementInformatique'] ?? null],
    'PRETE' => ['label' => 'Prête pour retrait', 'date' => $r['dateDisponibilite'] ?? null],
    'RETIREE' => ['label' => 'Retirée', 'date' => $r['dateRetrait'] ?? null],
];

$ordreStatuts = ['SOUMISE', 'VALIDEE_SCOLARITE', 'TRANSMISE_INFORMATIQUE', 'TRAITEE_INFORMATIQUE', 'PRETE', 'RETIREE'];
$indexActuel = array_search($statut, $ordreStatuts, true);

$estEtudiant = $role === 'ETUDIANT';
$enAttenteDocs = $statut === 'EN_ATTENTE_DOCUMENTS';
$peutAjouterDocs = $estEtudiant && in_array($statut, ['SOUMISE', 'EN_ATTENTE_DOCUMENTS'], true);
$peutAnnuler = $estEtudiant && in_array($statut, ['SOUMISE', 'EN_ATTENTE_DOCUMENTS', 'VALIDEE_SCOLARITE'], true);

$staffActions = [];
if (in_array($role, ['SCOLARITE', 'ADMIN'], true)) {
    if ($statut === 'SOUMISE') {
        $staffActions[] = ['action' => 'VALIDER_SCOLARITE', 'label' => 'Valider la requête', 'icon' => 'bi-check-circle', 'style' => 'btn-sky'];
        $staffActions[] = ['action' => 'DEMANDER_DOCUMENTS', 'label' => 'Demander des documents', 'icon' => 'bi-file-earmark-plus', 'style' => 'btn-sky-outline', 'needsDescription' => true];
        $staffActions[] = ['action' => 'REJETER_SCOLARITE', 'label' => 'Rejeter la requête', 'icon' => 'bi-x-circle', 'style' => 'btn-soft-danger', 'confirm' => 'Confirmer le rejet de cette requête ?'];
    } elseif ($statut === 'EN_ATTENTE_DOCUMENTS') {
        $staffActions[] = ['action' => 'REJETER_SCOLARITE', 'label' => 'Rejeter la requête', 'icon' => 'bi-x-circle', 'style' => 'btn-soft-danger', 'confirm' => 'Confirmer le rejet de cette requête ?'];
    } elseif ($statut === 'VALIDEE_SCOLARITE') {
        $staffActions[] = ['action' => 'TRANSMETTRE_INFORMATIQUE', 'label' => 'Transmettre à la cellule info', 'icon' => 'bi-send', 'style' => 'btn-sky'];
        $staffActions[] = ['action' => 'ANNULER', 'label' => 'Annuler la requête', 'icon' => 'bi-x-octagon', 'style' => 'btn-soft-danger', 'confirm' => "Confirmer l'annulation ?"];
    } elseif ($statut === 'TRAITEE_INFORMATIQUE') {
        $staffActions[] = ['action' => 'MARQUER_PRETE', 'label' => 'Marquer comme prête', 'icon' => 'bi-bag-check', 'style' => 'btn-sky'];
    } elseif ($statut === 'PRETE') {
        $staffActions[] = ['action' => 'CONFIRMER_RETRAIT', 'label' => 'Confirmer le retrait', 'icon' => 'bi-hand-thumbs-up', 'style' => 'btn-sky'];
    }
} elseif ($role === 'CELLULE_INFO') {
    if ($statut === 'TRANSMISE_INFORMATIQUE') {
        $staffActions[] = ['action' => 'DEMARRER_TRAITEMENT_INFO', 'label' => 'Démarrer le traitement', 'icon' => 'bi-play-circle', 'style' => 'btn-sky'];
    } elseif ($statut === 'EN_TRAITEMENT_INFORMATIQUE') {
        $staffActions[] = ['action' => 'TERMINER_TRAITEMENT_INFO', 'label' => 'Terminer le traitement', 'icon' => 'bi-check2-all', 'style' => 'btn-sky'];
    }
}

$pageTitle = 'Détail de la requête ' . ($r['reference'] ?? '');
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

                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                    <div>
                        <a href="<?= url($estEtudiant ? '/mes-requetes.php' : '/requetes.php') ?>"
                           class="small text-decoration-none text-muted">
                            <i class="bi bi-arrow-left"></i> <?= $estEtudiant ? 'Retour à mes requêtes' : 'Retour à la liste' ?>
                        </a>
                        <h1 class="fw-bold mb-1 mt-2" style="font-size:1.4rem;">
                            <?= e($r['typeDocumentLibelle'] ?? '') ?>
                        </h1>
                        <div class="text-muted small">
                            Référence : <strong><?= e($r['reference'] ?? '') ?></strong>
                        </div>
                    </div>
                    <span class="status-badge"
                          style="background: <?= e($couleur) ?>1A; color: <?= e($couleur) ?>; border: 1px solid <?= e($couleur) ?>44; font-size:0.88rem; padding:8px 16px;">
                    <?= e($r['statutLibelle'] ?? '') ?>
                </span>
                </div>

                <?php if ($estEtudiant && $enAttenteDocs): ?>
                    <div class="alert alert-warning d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        <div>
                            <strong>Documents complémentaires demandés :</strong>
                            <?= e($r['observationScolarite'] ?? 'Veuillez consulter la scolarité.') ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-12 col-lg-7">
                        <?php if (!$estEtudiant): ?>
                            <div class="card-clean mb-4">
                                <div class="card-clean-header"><i class="bi bi-person-vcard text-primary"></i> Étudiant
                                </div>
                                <div class="card-clean-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <div class="text-muted small">Nom complet</div>
                                            <div class="fw-semibold"><?= e(trim(($r['etudiantPrenom'] ?? '') . ' ' . ($r['etudiantNom'] ?? ''))) ?></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="text-muted small">Matricule</div>
                                            <div class="fw-semibold"><?= e($r['matricule'] ?? '—') ?></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="text-muted small">Email</div>
                                            <div class="fw-semibold"><?= e($r['etudiantEmail'] ?? '—') ?></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="text-muted small">Téléphone</div>
                                            <div class="fw-semibold"><?= e($r['etudiantTelephone'] ?? '—') ?></div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="text-muted small">Date de naissance</div>
                                            <div class="fw-semibold">
                                                <?= !empty($r['etudiantDateNaissance']) ? e(date('d/m/Y', strtotime($r['etudiantDateNaissance']))) : '—' ?>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="text-muted small">Lieu de naissance</div>
                                            <div class="fw-semibold"><?= e($r['etudiantLieuNaissance'] ?? '—') ?></div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="text-muted small">Sexe</div>
                                            <div class="fw-semibold"><?= e($r['etudiantSexe'] ?? '—') ?></div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="text-muted small">NIN</div>
                                            <div class="fw-semibold"><?= e($r['etudiantNin'] ?? '—') ?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="card-clean mb-4">
                            <div class="card-clean-header"><i class="bi bi-info-circle text-primary"></i> Informations
                                de la requête
                            </div>
                            <div class="card-clean-body">
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="text-muted small">Année académique</div>
                                        <div class="fw-semibold"><?= e($r['anneeAcademique'] ?? '—') ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Formation</div>
                                        <div class="fw-semibold"><?= e($r['formation'] ?? '—') ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Filière</div>
                                        <div class="fw-semibold"><?= e($r['filiere'] ?? '—') ?></div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-muted small">Niveau</div>
                                        <div class="fw-semibold"><?= e($r['niveau'] ?? '—') ?></div>
                                    </div>
                                    <?php if (!empty($r['semestre'])): ?>
                                        <div class="col-md-6">
                                            <div class="text-muted small">Semestre</div>
                                            <div class="fw-semibold"><?= e($r['semestre']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['motif'])): ?>
                                        <div class="col-12">
                                            <div class="text-muted small">Motif</div>
                                            <div><?= e($r['motif']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['commentaireEtudiant'])): ?>
                                        <div class="col-12">
                                            <div class="text-muted small">Commentaire étudiant</div>
                                            <div><?= e($r['commentaireEtudiant']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['observationScolarite'])): ?>
                                        <div class="col-12">
                                            <div class="text-muted small">Observation scolarité</div>
                                            <div class="p-2 rounded"
                                                 style="background:var(--sky-50);"><?= e($r['observationScolarite']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($r['observationInformatique'])): ?>
                                        <div class="col-12">
                                            <div class="text-muted small">Observation cellule informatique</div>
                                            <div class="p-2 rounded"
                                                 style="background:var(--slate-50);"><?= e($r['observationInformatique']) ?></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <div class="card-clean">
                            <div class="card-clean-header"><i class="bi bi-signpost-split text-primary"></i> Suivi du
                                traitement
                            </div>
                            <div class="card-clean-body">
                                <div class="timeline">
                                    <?php $etapeIndex = 0;
                                    foreach ($ordreStatuts as $code):
                                        $info = $etapes[$code];
                                        $etat = '';
                                        if ($indexActuel !== false && $etapeIndex < $indexActuel) $etat = 'done';
                                        elseif ($indexActuel !== false && $etapeIndex === $indexActuel) $etat = 'current';
                                        $etapeIndex++;
                                        ?>
                                        <div class="timeline-step <?= $etat ?>">
                                            <div class="timeline-title"><?= e($info['label']) ?></div>
                                            <?php if (!empty($info['date'])): ?>
                                                <div class="timeline-date">
                                                    <i class="bi bi-clock"></i> <?= e(date('d/m/Y à H:i', strtotime($info['date']))) ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12 col-lg-5">
                        <div class="card-clean mb-4">
                            <div class="card-clean-header"><i class="bi bi-paperclip text-primary"></i> Documents
                                déposés
                            </div>
                            <div class="card-clean-body">
                                <?php if (empty($r['documents'])): ?>
                                    <p class="text-muted small mb-0">Aucun document déposé pour le moment.</p>
                                <?php else: ?>
                                    <ul class="list-unstyled mb-0">
                                        <?php foreach ($r['documents'] as $doc): ?>
                                            <li class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                                <div class="d-flex align-items-center gap-2 overflow-hidden">
                                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                                    <div class="text-truncate">
                                                        <div class="fw-semibold small text-truncate"><?= e($doc['nomFichier'] ?? '') ?></div>
                                                        <div class="text-muted" style="font-size:0.75rem;">
                                                            <?= number_format(($doc['tailleOctets'] ?? 0) / 1024, 0) ?>
                                                            Ko
                                                            <?php if (!empty($doc['estAdditionnel'])): ?>
                                                                · <span class="text-warning">Complément</span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <a href="<?= url('/download-document.php?id=' . (int)$doc['id']) ?>"
                                                   class="btn btn-sm btn-sky-outline">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($staffActions)): ?>
                            <div class="card-clean mb-4 no-print">
                                <div class="card-clean-header"><i class="bi bi-lightning-charge text-primary"></i>
                                    Actions disponibles
                                </div>
                                <div class="card-clean-body d-grid gap-3">
                                    <?php foreach ($staffActions as $act): ?>
                                        <form method="post" action="<?= url('/action-requete.php') ?>"
                                              class="js-confirm-form"
                                              data-confirm="<?= e($act['confirm'] ?? '') ?>">
                                            <input type="hidden" name="requete_id" value="<?= (int)$r['id'] ?>">
                                            <input type="hidden" name="action" value="<?= e($act['action']) ?>">
                                            <?php if (!empty($act['needsDescription'])): ?>
                                                <label class="form-label">Description de la pièce demandée *</label>
                                                <textarea name="description" class="form-control mb-2" rows="2" required
                                                          placeholder="Ex: Copie de la CNI, photo d'identité..."></textarea>
                                            <?php endif; ?>
                                            <label class="form-label">Commentaire (optionnel)</label>
                                            <textarea name="commentaire" class="form-control mb-2" rows="2"
                                                      placeholder="Observation visible par l'étudiant..."></textarea>
                                            <button type="submit" class="btn <?= e($act['style']) ?> w-100">
                                                <i class="bi <?= e($act['icon']) ?>"></i> <?= e($act['label']) ?>
                                            </button>
                                        </form>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($peutAjouterDocs): ?>
                            <div class="card-clean mb-4 no-print">
                                <div class="card-clean-header">
                                    <i class="bi bi-cloud-arrow-up text-primary"></i>
                                    <?= $enAttenteDocs ? 'Déposer les documents demandés' : 'Ajouter un document' ?>
                                </div>
                                <div class="card-clean-body">
                                    <form method="post" action="<?= url('/upload-document.php') ?>"
                                          enctype="multipart/form-data">
                                        <input type="hidden" name="requete_id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="additionnel"
                                               value="<?= $enAttenteDocs ? '1' : '0' ?>">
                                        <input type="file" name="file" class="form-control mb-3" required
                                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                        <button type="submit" class="btn btn-sky w-100">
                                            <i class="bi bi-upload"></i> Envoyer le fichier
                                        </button>
                                    </form>
                                    <?php if ($enAttenteDocs): ?>
                                        <hr>
                                        <form method="post" action="<?= url('/action-requete.php') ?>">
                                            <input type="hidden" name="requete_id" value="<?= (int)$r['id'] ?>">
                                            <input type="hidden" name="action" value="FOURNIR_DOCUMENTS">
                                            <button type="submit" class="btn btn-sky w-100">
                                                <i class="bi bi-check2-circle"></i> Confirmer que j'ai fourni les
                                                documents
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($peutAnnuler): ?>
                            <div class="card-clean no-print">
                                <div class="card-clean-header"><i class="bi bi-x-octagon text-danger"></i> Annulation
                                </div>
                                <div class="card-clean-body">
                                    <p class="text-muted small">
                                        Vous pouvez annuler cette demande tant qu'elle n'est pas encore traitée par la
                                        cellule informatique.
                                    </p>
                                    <form method="post" action="<?= url('/action-requete.php') ?>"
                                          class="js-confirm-form"
                                          data-confirm="Voulez-vous vraiment annuler cette requête ?">
                                        <input type="hidden" name="requete_id" value="<?= (int)$r['id'] ?>">
                                        <input type="hidden" name="action" value="ANNULER">
                                        <input type="text" name="commentaire" class="form-control mb-3"
                                               placeholder="Motif de l'annulation (optionnel)">
                                        <button type="submit" class="btn btn-soft-danger w-100">
                                            <i class="bi bi-x-circle"></i> Annuler la requête
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        document.querySelectorAll('form.js-confirm-form').forEach(f => {
            f.addEventListener('submit', e => {
                const msg = f.dataset.confirm;
                if (msg && !confirm(msg)) e.preventDefault();
            });
        });
    </script>

<?php require __DIR__ . '/../src/layout/foot.php'; ?>