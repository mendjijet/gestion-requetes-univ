<?php
$u = Auth::user();
$roleLabel = match(Auth::primaryRole()) {
    'ETUDIANT'     => 'Étudiant',
    'SCOLARITE'    => 'Scolarité',
    'CELLULE_INFO' => 'Cellule informatique',
    'ADMIN'        => 'Administrateur',
    default        => 'Utilisateur',
};
?>
<nav class="app-navbar">
    <a href="/dashboard.php" class="brand">
        <!-- Logo SVG intégré -->
        <svg width="36" height="36" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect x="4" y="2" width="28" height="32" rx="4" fill="#FFFFFF"/>
            <rect x="8" y="8" width="20" height="2" rx="1" fill="#0EA5E9"/>
            <rect x="8" y="13" width="20" height="2" rx="1" fill="#0EA5E9" opacity="0.6"/>
            <rect x="8" y="18" width="12" height="2" rx="1" fill="#0EA5E9" opacity="0.6"/>
            <circle cx="26" cy="26" r="6" fill="#FFFFFF"/>
            <path d="M23 26l2 2 4-4" stroke="#0EA5E9" stroke-width="2"
                  stroke-linecap="round" stroke-linejoin="round" fill="none"/>
        </svg>
        <span><?= e(APP_NAME) ?></span>
    </a>

    <div class="user-info">
        <span class="role-badge"><?= e($roleLabel) ?></span>
        <span class="user-name">
            <i class="bi bi-person-circle"></i>
            <?= e($u['prenom'] . ' ' . $u['nom']) ?>
        </span>
        <a href="/logout.php" class="btn-logout" title="Se déconnecter">
            <i class="bi bi-box-arrow-right"></i>
            <span class="d-none d-md-inline">Déconnexion</span>
        </a>
    </div>
</nav>