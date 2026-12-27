<?php
$u = Auth::user();
$role = Auth::primaryRole();
$roleLabel = match ($role) {
    'ETUDIANT' => 'Étudiant',
    'SCOLARITE' => 'Scolarité',
    'CELLULE_INFO' => 'Cellule informatique',
    'ADMIN' => 'Administrateur',
    default => 'Utilisateur',
};
$initiales = strtoupper(substr($u['prenom'] ?: 'U', 0, 1) . substr($u['nom'] ?: '', 0, 1));
$notifNonLues = unreadNotificationsCount();
?>
<aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
        <div class="sidebar-brand-icon"><i class="bi bi-file-earmark-check"></i></div>
        <span><?= e(APP_NAME) ?></span>
        <button type="button" class="sidebar-close-btn" id="sidebarCloseBtn" aria-label="Fermer le menu">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <nav class="sidebar-nav">
        <div class="sidebar-section-label">Navigation</div>

        <a href="<?= url('/dashboard.php') ?>" class="sidebar-link <?= isActive('dashboard.php') ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2"></i> Tableau de bord
        </a>

        <?php if ($role === 'ETUDIANT'): ?>
            <a href="<?= url('/nouvelle-requete.php') ?>"
               class="sidebar-link <?= isActive('nouvelle-requete.php') ? 'active' : '' ?>">
                <i class="bi bi-plus-circle"></i> Nouvelle requête
            </a>
            <a href="<?= url('/mes-requetes.php') ?>"
               class="sidebar-link <?= isActive('mes-requetes.php') ? 'active' : '' ?>">
                <i class="bi bi-list-check"></i> Mes requêtes
            </a>
        <?php endif; ?>

        <?php if (in_array($role, ['SCOLARITE', 'ADMIN'], true)): ?>
            <a href="<?= url('/requetes.php') ?>" class="sidebar-link <?= isActive('requetes.php') ? 'active' : '' ?>">
                <i class="bi bi-inbox"></i> Toutes les requêtes
            </a>
            <a href="<?= url('/statistiques.php') ?>"
               class="sidebar-link <?= isActive('statistiques.php') ? 'active' : '' ?>">
                <i class="bi bi-bar-chart"></i> Statistiques
            </a>
        <?php endif; ?>

        <?php if ($role === 'CELLULE_INFO'): ?>
            <a href="<?= url('/requetes.php') ?>" class="sidebar-link <?= isActive('requetes.php') ? 'active' : '' ?>">
                <i class="bi bi-cpu"></i> Requêtes à traiter
            </a>
        <?php endif; ?>

        <?php if ($role === 'ADMIN'): ?>
            <a href="<?= url('/admin-import.php') ?>"
               class="sidebar-link <?= isActive('admin-import.php') ? 'active' : '' ?>">
                <i class="bi bi-upload"></i> Importer étudiants
            </a>
        <?php endif; ?>

        <div class="sidebar-section-label mt-3">Compte</div>
        <a href="<?= url('/notifications.php') ?>"
           class="sidebar-link <?= isActive('notifications.php') ? 'active' : '' ?>">
            <i class="bi bi-bell"></i> Notifications
            <?php if ($notifNonLues > 0): ?>
                <span class="sidebar-badge"><?= $notifNonLues > 99 ? '99+' : $notifNonLues ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= url('/change-password.php') ?>"
           class="sidebar-link <?= isActive('change-password.php') ? 'active' : '' ?>">
            <i class="bi bi-shield-lock"></i> Mot de passe
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user mb-0">
            <div class="sidebar-avatar"><?= e($initiales) ?></div>
            <div class="overflow-hidden">
                <div class="sidebar-user-name"><?= e($u['prenom'] . ' ' . $u['nom']) ?></div>
                <div class="sidebar-user-role"><?= e($roleLabel) ?></div>
            </div>
        </div>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>