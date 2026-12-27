<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();
Auth::requireLogin();

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current === '' || $new === '' || $confirm === '') {
        $error = 'Tous les champs sont obligatoires.';
    } elseif ($new !== $confirm) {
        $error = 'Les deux nouveaux mots de passe ne correspondent pas.';
    } elseif (strlen($new) < 6) {
        $error = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
    } else {
        $api = new ApiClient(Auth::token());
        $res = $api->post('/api/auth/change-password', [
            'currentPassword' => $current,
            'newPassword'     => $new,
        ]);

        if ($res['status'] === 200) {
            Auth::markPasswordChanged();
            flash('success', 'Mot de passe modifié avec succès.');
            redirect('/dashboard.php');
        } elseif ($res['status'] === 400) {
            $error = is_array($res['body']) ? ($res['body']['message'] ?? 'Erreur') : 'Erreur';
        } else {
            $error = 'Erreur lors du changement (' . $res['status'] . ').';
        }
    }
}

$pageTitle = 'Changer mon mot de passe';
$bodyClass = 'auth-page';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-logo">
                <i class="bi bi-shield-lock text-white" style="font-size: 1.8rem;"></i>
            </div>
            <h1 class="auth-title">Nouveau mot de passe</h1>
            <p class="auth-subtitle">
                <?php if (Auth::mustChangePassword()): ?>
                    Vous utilisez le mot de passe par défaut. Changez-le pour continuer.
                <?php else: ?>
                    Modifier votre mot de passe de connexion.
                <?php endif; ?>
            </p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 mb-3"><i class="bi bi-exclamation-triangle me-1"></i> <?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" novalidate>
                <div class="mb-3">
                    <label class="form-label">Mot de passe actuel</label>
                    <input type="password" name="current_password" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nouveau mot de passe</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                </div>
                <div class="mb-4">
                    <label class="form-label">Confirmer le nouveau mot de passe</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-sky w-100 py-2">
                    <i class="bi bi-check-circle"></i> Enregistrer
                </button>
            </form>

            <div class="text-center mt-3">
                <a href="<?= url('/logout.php') ?>" class="text-muted small">
                    <i class="bi bi-box-arrow-right"></i> Se déconnecter
                </a>
            </div>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>