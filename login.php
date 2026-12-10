<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$basePath = '';
if (isLoggedIn()) {
    redirectTo(roleDashboardPath(currentUser()['role']), $basePath);
}

$pageTitle = 'Login';
$isDashboard = false;
$extraScripts = ['assets/js/validation.js'];

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="auth-wrapper">
    <section class="auth-card">
        <div class="auth-header">
            <h1>Sign In to MealLink</h1>
            <p class="text-muted">Access your customer, restaurant, or staff portal.</p>
        </div>

        <form action="backend/auth/login_process.php" method="POST" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="form-group">
                <label for="loginEmail" class="form-label">Email Address</label>
                <input type="email" id="loginEmail" name="email" class="form-control" placeholder="you@example.com" required>
                <span class="field-error"></span>
            </div>

            <div class="form-group">
                <label for="loginPassword" class="form-label">Password</label>
                <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Enter your password" minlength="6" required>
                <span class="field-error"></span>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign In</button>
        </form>

        <div class="demo-box">
            <p class="demo-box-title">Quick Demo Credentials (Password: password123)</p>
            <div class="demo-buttons">
                <button type="button" class="btn btn-secondary btn-sm" data-demo-email="amina@meallink.local" data-demo-password="password123">Customer Demo</button>
                <button type="button" class="btn btn-secondary btn-sm" data-demo-email="chef@greenbowl.local" data-demo-password="password123">Restaurant Demo</button>
                <button type="button" class="btn btn-secondary btn-sm" data-demo-email="tarek@meallink.local" data-demo-password="password123">Staff Demo</button>
            </div>
        </div>

        <p class="text-center text-muted">
            Don't have an account? <a href="register.php">Create one here</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
