<?php
declare(strict_types=1);

$basePath = resolveBasePath($basePath ?? null);
$user = currentUser();
$isDashboard = $isDashboard ?? false;
?>
<header class="top-navbar">
    <div class="navbar-left">
        <?php if ($isDashboard && $user !== null): ?>
            <button type="button" class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle navigation sidebar" aria-expanded="false">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </button>
        <?php endif; ?>

        <a href="<?= e($basePath) ?>index.php" class="brand-link">
            <img src="<?= e($basePath) ?>assets/images/logo.svg" alt="MealLink Logo" class="brand-logo">
            <span class="brand-text">Meal<span class="brand-accent">Link</span></span>
        </a>
    </div>

    <nav class="navbar-right" aria-label="Primary Navigation">
        <?php if ($user !== null): ?>
            <a href="<?= e($basePath . roleDashboardPath($user['role'])) ?>" class="nav-link">Dashboard</a>
            <span class="user-pill">
                <span class="user-role-tag"><?= e(ucfirst($user['role'])) ?></span>
                <span class="user-name"><?= e($user['full_name']) ?></span>
            </span>
            <a href="<?= e($basePath) ?>logout.php" class="btn btn-outline btn-sm">Logout</a>
        <?php else: ?>
            <a href="<?= e($basePath) ?>index.php#features" class="nav-link">Features</a>
            <a href="<?= e($basePath) ?>index.php#roles" class="nav-link">Portals</a>
            <a href="<?= e($basePath) ?>login.php" class="btn btn-outline btn-sm">Login</a>
            <a href="<?= e($basePath) ?>register.php" class="btn btn-primary btn-sm">Get Started</a>
        <?php endif; ?>
    </nav>
</header>
