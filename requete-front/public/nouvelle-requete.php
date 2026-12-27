<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();
Auth::requirePasswordChanged();

if (Auth::primaryRole() !== 'ETUDIANT') {
    flash('danger', 'Cette page est réservée aux étudiants.');
    redirect('/dashboard.php');
}

$api = new ApiClient(Auth::token());

// --- Chargement des référentiels (server-side) ---
$annees = $api->get('/api/referentiels/annees')['body'] ?? [];
$formations = $api->get('/api/referentiels/formations')['body'] ?? [];
$filieres = $api->get('/api/referentiels/filieres')['body'] ?? [];
$niveaux = $api->get('/api/referentiels/niveaux')['body'] ?? [];
$semestres = $api->get('/api/referentiels/semestres')['body'] ?? [];

$error = null;

// --- Conserver les valeurs en cas d'erreur de POST ---
$old = [
    'annee_id' => (int)($_POST['annee_id'] ?? 0),
    'formation_id' => (int)($_POST['formation_id'] ?? 0),
    'filiere_id' => (int)($_POST['filiere_id'] ?? 0),
    'niveau_id' => (int)($_POST['niveau_id'] ?? 0),
    'type_document_id' => (int)($_POST['type_document_id'] ?? 0),
    'semestre_id' => (int)($_POST['semestre_id'] ?? 0),
    'motif' => trim($_POST['motif'] ?? ''),
    'commentaire' => trim($_POST['commentaire'] ?? ''),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $payload = [
        'typeDocumentId' => $old['type_document_id'],
        'anneeAcademiqueId' => $old['annee_id'],
        'formationId' => $old['formation_id'],
        'filiereId' => $old['filiere_id'],
        'niveauId' => $old['niveau_id'],
        'semestreId' => $old['semestre_id'] > 0 ? $old['semestre_id'] : null,
        'motif' => $old['motif'],
        'commentaireEtudiant' => $old['commentaire'],
    ];

    if ($payload['anneeAcademiqueId'] <= 0 || $payload['formationId'] <= 0
        || $payload['filiereId'] <= 0 || $payload['niveauId'] <= 0) {
        $error = 'Veuillez renseigner tout le contexte académique.';
    } elseif ($payload['typeDocumentId'] <= 0) {
        $error = 'Veuillez sélectionner un type de document.';
    } else {
        $res = $api->post('/api/requetes', $payload);

        if ($res['status'] === 201 && is_array($res['body'])) {
            $requeteId = (int)$res['body']['id'];

            // Upload des pièces jointes (multiple)
            if (!empty($_FILES['documents']['name'][0])) {
                $count = count($_FILES['documents']['name']);
                for ($i = 0; $i < $count; $i++) {
                    if (($_FILES['documents']['error'][$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        continue;
                    }
                    $file = [
                        'name' => $_FILES['documents']['name'][$i],
                        'type' => $_FILES['documents']['type'][$i],
                        'tmp_name' => $_FILES['documents']['tmp_name'][$i],
                        'error' => $_FILES['documents']['error'][$i],
                        'size' => $_FILES['documents']['size'][$i],
                    ];
                    $api->upload("/api/documents/upload?requeteId={$requeteId}&additionnel=false", $file);
                }
            }

            flash('success', 'Votre requête ' . ($res['body']['reference'] ?? '') . ' a bien été enregistrée.');
            redirect('/requete-detail.php?id=' . $requeteId);
        } else {
            $error = is_array($res['body']) && isset($res['body']['message'])
                ? $res['body']['message']
                : 'Erreur lors de la création de la requête (code ' . $res['status'] . ').';
        }
    }
}

$pageTitle = 'Nouvelle requête';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="app-shell">
        <?php require __DIR__ . '/../src/layout/sidebar.php'; ?>

        <div class="app-main">
            <?php require __DIR__ . '/../src/layout/topbar.php'; ?>

            <main class="app-content">
                <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
                    <div>
                        <h1 class="fw-bold mb-1" style="font-size:1.4rem;">Déposer une nouvelle requête</h1>
                        <p class="text-muted mb-0" style="font-size:0.92rem;">
                            Sélectionnez le document souhaité et renseignez les informations demandées.
                        </p>
                    </div>
                    <a href="<?= url('/mes-requetes.php') ?>" class="btn btn-sky-outline">
                        <i class="bi bi-arrow-left"></i> Mes requêtes
                    </a>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="post" enctype="multipart/form-data" novalidate>
                    <div class="row g-4">
                        <!-- Colonne gauche : contexte -->
                        <div class="col-12 col-lg-7">
                            <div class="card-clean mb-4">
                                <div class="card-clean-header">
                                    <i class="bi bi-mortarboard text-primary"></i> Contexte académique
                                </div>
                                <div class="card-clean-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Année académique *</label>
                                            <select name="annee_id" class="form-select" required>
                                                <option value="">— Choisir —</option>
                                                <?php foreach ($annees as $a): ?>
                                                    <option value="<?= (int)$a['id'] ?>"
                                                        <?= $old['annee_id'] === (int)$a['id'] ? 'selected' : '' ?>>
                                                        <?= e($a['libelle']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Formation *</label>
                                            <select name="formation_id" class="form-select" required>
                                                <option value="">— Choisir —</option>
                                                <?php foreach ($formations as $f): ?>
                                                    <option value="<?= (int)$f['id'] ?>"
                                                        <?= $old['formation_id'] === (int)$f['id'] ? 'selected' : '' ?>>
                                                        <?= e($f['libelle']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Filière *</label>
                                            <select name="filiere_id" class="form-select" required>
                                                <option value="">— Choisir —</option>
                                                <?php foreach ($filieres as $f): ?>
                                                    <option value="<?= (int)$f['id'] ?>"
                                                        <?= $old['filiere_id'] === (int)$f['id'] ? 'selected' : '' ?>>
                                                        <?= e($f['libelle']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Niveau *</label>
                                            <select name="niveau_id" id="niveauSelect" class="form-select" required>
                                                <option value="">— Choisir —</option>
                                                <?php foreach ($niveaux as $n): ?>
                                                    <option value="<?= (int)$n['id'] ?>"
                                                        <?= $old['niveau_id'] === (int)$n['id'] ? 'selected' : '' ?>>
                                                        <?= e($n['libelle']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="card-clean">
                                <div class="card-clean-header">
                                    <i class="bi bi-file-earmark-text text-primary"></i> Type de document demandé
                                </div>
                                <div class="card-clean-body">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Document *</label>
                                            <select name="type_document_id" id="typeDocumentSelect" class="form-select"
                                                    required disabled>
                                                <option value="">Sélectionnez d'abord un niveau</option>
                                            </select>
                                            <div class="form-text">
                                                Seuls les documents autorisés pour le niveau choisi apparaissent.
                                            </div>
                                        </div>
                                        <div class="col-md-6" id="semestreWrapper" style="display:none;">
                                            <label class="form-label">Semestre *</label>
                                            <select name="semestre_id" id="semestreSelect" class="form-select">
                                                <option value="">— Choisir —</option>
                                                <?php foreach ($semestres as $s): ?>
                                                    <option value="<?= (int)$s['id'] ?>"
                                                        <?= $old['semestre_id'] === (int)$s['id'] ? 'selected' : '' ?>>
                                                        <?= e($s['libelle']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Colonne droite : motif + fichiers -->
                        <div class="col-12 col-lg-5">
                            <div class="card-clean mb-4">
                                <div class="card-clean-header">
                                    <i class="bi bi-chat-left-text text-primary"></i> Informations complémentaires
                                </div>
                                <div class="card-clean-body">
                                    <div class="mb-3">
                                        <label class="form-label">Motif de la demande</label>
                                        <input type="text" name="motif" class="form-control"
                                               placeholder="Ex: Dossier de stage, poursuite d'études..."
                                               value="<?= e($old['motif']) ?>">
                                    </div>
                                    <div class="mb-0">
                                        <label class="form-label">Commentaire (optionnel)</label>
                                        <textarea name="commentaire" class="form-control" rows="3"
                                                  placeholder="Précisions utiles pour la scolarité..."><?= e($old['commentaire']) ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="card-clean">
                                <div class="card-clean-header">
                                    <i class="bi bi-paperclip text-primary"></i> Pièces jointes
                                </div>
                                <div class="card-clean-body">
                                    <div class="file-drop">
                                        <i class="bi bi-cloud-arrow-up"
                                           style="font-size:2rem;color:var(--sky-500);"></i>
                                        <p class="mb-2 mt-2 fw-semibold" style="font-size:0.9rem;">
                                            Déposez vos fichiers ici
                                        </p>
                                        <input type="file" name="documents[]" class="form-control" multiple
                                               accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                        <div class="form-text mt-2">
                                            Formats acceptés : PDF, JPG, PNG, DOC, DOCX — max 10 Mo par fichier.
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="<?= url('/dashboard.php') ?>" class="btn btn-light border">Annuler</a>
                        <button type="submit" class="btn btn-sky">
                            <i class="bi bi-send"></i> Soumettre la requête
                        </button>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
        (function () {
            const niveauSelect = document.getElementById('niveauSelect');
            const typeSelect = document.getElementById('typeDocumentSelect');
            const semestreWrapper = document.getElementById('semestreWrapper');
            const semestreSelect = document.getElementById('semestreSelect');

            // Valeurs conservées après un POST en erreur
            const oldTypeId = <?= (int)$old['type_document_id'] ?>;
            const oldNiveauId = <?= (int)$old['niveau_id'] ?>;
            const oldSemestreId = <?= (int)$old['semestre_id'] ?>;

            function resetSemestre(show, required) {
                semestreWrapper.style.display = show ? '' : 'none';
                semestreSelect.required = !!required;
                if (!show) semestreSelect.value = '';
            }

            function toggleSemestreFromOption() {
                const opt = typeSelect.options[typeSelect.selectedIndex];
                const besoin = opt && opt.dataset.besoinSemestre === '1';
                resetSemestre(besoin, besoin);
            }

            async function loadTypes(niveauId, preselectId) {
                typeSelect.disabled = true;
                typeSelect.innerHTML = '<option value="">Chargement...</option>';
                resetSemestre(false, false);

                if (!niveauId) {
                    typeSelect.innerHTML = '<option value="">Sélectionnez d\'abord un niveau</option>';
                    return;
                }

                try {
                    const res = await apiFetch('/api/referentiels/types-documents?niveauId=' + encodeURIComponent(niveauId));

                    if (res.status !== 200) {
                        console.error('Erreur API types-documents', res);
                        typeSelect.innerHTML = '<option value="">Erreur API (' + res.status + ')</option>';
                        return;
                    }

                    const types = Array.isArray(res.data) ? res.data : [];
                    if (types.length === 0) {
                        typeSelect.innerHTML = '<option value="">Aucun document autorisé pour ce niveau</option>';
                        return;
                    }

                    typeSelect.innerHTML = '<option value="">— Choisir —</option>';
                    types.forEach(t => {
                        const opt = document.createElement('option');
                        opt.value = t.id;
                        opt.textContent = t.libelle;
                        opt.dataset.besoinSemestre = t.besoinSemestre ? '1' : '0';
                        typeSelect.appendChild(opt);
                    });
                    typeSelect.disabled = false;

                    if (preselectId) {
                        const existing = typeSelect.querySelector('option[value="' + preselectId + '"]');
                        if (existing) {
                            typeSelect.value = String(preselectId);
                            toggleSemestreFromOption();
                            if (oldSemestreId) {
                                const sOpt = semestreSelect.querySelector('option[value="' + oldSemestreId + '"]');
                                if (sOpt) semestreSelect.value = String(oldSemestreId);
                            }
                        }
                    }
                } catch (e) {
                    console.error('Erreur chargement types:', e);
                    typeSelect.innerHTML = '<option value="">Erreur de chargement</option>';
                }
            }

            niveauSelect.addEventListener('change', function () {
                loadTypes(this.value, null);
            });

            typeSelect.addEventListener('change', toggleSemestreFromOption);

            // Au chargement : si on revient après une erreur POST, recharger les types
            if (oldNiveauId) {
                loadTypes(String(oldNiveauId), oldTypeId || null);
            }
        })();
    </script>

<?php require __DIR__ . '/../src/layout/foot.php'; ?>