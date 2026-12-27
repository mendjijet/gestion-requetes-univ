<?php
$pageTitle = $pageTitle ?? 'Tableau de bord';
$roleLabel = match (Auth::primaryRole()) {
    'ETUDIANT' => 'Étudiant',
    'SCOLARITE' => 'Scolarité',
    'CELLULE_INFO' => 'Cellule informatique',
    'ADMIN' => 'Administrateur',
    default => 'Utilisateur',
};
$notifNonLues = unreadNotificationsCount();
?>
<header class="app-topbar">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Menu">
            <i class="bi bi-list"></i>
        </button>
        <h1 class="topbar-title"><?= e($pageTitle) ?></h1>
    </div>
    <div class="topbar-right">
        <a href="<?= url('/notifications.php') ?>" class="topbar-icon-btn" title="Notifications">
            <i class="bi bi-bell"></i>
            <?php if ($notifNonLues > 0): ?>
                <span class="badge-count"><?= $notifNonLues > 99 ? '99+' : $notifNonLues ?></span>
            <?php endif; ?>
        </a>
        <span class="role-chip d-none d-md-inline-flex"><i
                    class="bi bi-person-badge me-1"></i><?= e($roleLabel) ?></span>
        <a href="<?= url('/logout.php') ?>" class="topbar-logout" title="Se déconnecter">
            <i class="bi bi-box-arrow-right"></i>
            <span class="d-none d-sm-inline">Déconnexion</span>
        </a>
    </div>
</header>