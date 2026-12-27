<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/helpers.php';
require __DIR__ . '/../src/Auth.php';
require __DIR__ . '/../src/ApiClient.php';

Auth::start();

if (Auth::isLogged() && !Auth::mustChangePassword()) {
    redirect('/dashboard.php');
}

$error = null;
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($identifier === '' || $password === '') {
        $error = 'Veuillez renseigner tous les champs.';
    } elseif (preg_match('/^12345$/', $identifier) || str_starts_with($identifier, 'agent')) {
        // Petit garde-fou UX si l'utilisateur tape son mot de passe dans le champ identifiant
        $error = "L'identifiant saisi ne correspond pas à un matricule ou un email. Vérifiez le champ « Matricule ou email ».";
    } else {
        $api = new ApiClient();
        $res = $api->post('/api/auth/login', [
            'username' => $identifier,
            'password' => $password,
        ]);

        if ($res['status'] === 200 && is_array($res['body']) && isset($res['body']['token'])) {
            Auth::login($res['body']);
            if (!empty($res['body']['mustChangePassword'])) {
                redirect('/change-password.php');
            }
            redirect('/dashboard.php');

        } elseif ($res['status'] === 0) {
            // Serveur réellement injoignable (réseau / Spring Boot arrêté)
            error_log('[LOGIN] API unreachable: ' . ($res['error'] ?? ''));
            $error = 'Connexion momentanément indisponible. Veuillez réessayer dans quelques instants.';

        } elseif ($res['status'] >= 500) {
            // Erreur interne serveur -> message neutre
            error_log('[LOGIN] API 5xx status=' . $res['status']);
            $error = 'Connexion momentanément indisponible. Veuillez réessayer dans quelques instants.';

        } elseif (is_array($res['body']) && !empty($res['body']['message'])) {
            // 400 / 401 / 403 / 404 renvoyés par Spring Boot avec un message clair
            $error = $res['body']['message'];

        } elseif ($res['status'] === 401) {
            $error = 'Identifiants incorrects.';
        } elseif ($res['status'] === 404) {
            $error = 'Utilisateur introuvable.';
        } else {
            $error = 'Identifiants incorrects ou accès refusé (code ' . $res['status'] . ').';
        }
    }
}

$pageTitle = 'Connexion';
$bodyClass = 'auth-page';
require __DIR__ . '/../src/layout/head.php';
?>
    <div class="auth-wrapper">
        <div class="auth-card">
            <div class="auth-logo">
                <i class="bi bi-file-earmark-check text-white" style="font-size: 1.9rem;"></i>
            </div>
            <h1 class="auth-title"><?= e(APP_NAME) ?></h1>
            <p class="auth-subtitle">Université de Douala — ENSPD</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2 mb-3" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= e($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" novalidate>
                <div class="mb-3">
                    <label class="form-label">Matricule ou email</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control"
                               placeholder="Ex: TEST001 ou scolarite@univ-douala.cm"
                               value="<?= e($identifier) ?>" autofocus required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Mot de passe</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control"
                               placeholder="Votre mot de passe" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-sky w-100 py-2">
                    <i class="bi bi-box-arrow-in-right"></i> Se connecter
                </button>
            </form>
        </div>
    </div>
<?php require __DIR__ . '/../src/layout/foot.php'; ?>