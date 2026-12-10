<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$basePath = '';
if (isLoggedIn()) {
    redirectTo(roleDashboardPath(currentUser()['role']), $basePath);
}

$pageTitle = 'Create Account';
$isDashboard = false;
$extraScripts = ['assets/js/validation.js'];

$restaurants = [];
try {
    $pdo = getDB();
    $restaurants = $pdo->query('SELECT id, name FROM restaurants WHERE is_active = 1 ORDER BY name ASC')->fetchAll();
} catch (Throwable $e) {
    $restaurants = [];
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="auth-wrapper">
    <section class="auth-card auth-card-wide">
        <div class="auth-header">
            <h1>Create Your MealLink Account</h1>
            <p class="text-muted">Join as a customer, partner restaurant, or preparation staff member.</p>
        </div>

        <form action="backend/auth/register_process.php" method="POST" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label for="registerName" class="form-label">Full Name</label>
                    <input type="text" id="registerName" name="full_name" class="form-control" placeholder="e.g. Nadia Rahman" minlength="2" required>
                    <span class="field-error"></span>
                </div>

                <div class="form-group">
                    <label for="registerEmail" class="form-label">Email Address</label>
                    <input type="email" id="registerEmail" name="email" class="form-control" placeholder="you@example.com" required>
                    <span class="field-error"></span>
                </div>

                <div class="form-group">
                    <label for="registerPassword" class="form-label">Password</label>
                    <input type="password" id="registerPassword" name="password" class="form-control" minlength="6" placeholder="At least 6 characters" required>
                    <span class="field-error"></span>
                </div>

                <div class="form-group">
                    <label for="registerConfirmPassword" class="form-label">Confirm Password</label>
                    <input type="password" id="registerConfirmPassword" name="confirm_password" class="form-control" minlength="6" data-match="registerPassword" placeholder="Repeat password" required>
                    <span class="field-error"></span>
                </div>

                <div class="form-group">
                    <label for="registerRole" class="form-label">Account Role</label>
                    <select id="registerRole" name="role" class="form-control" required>
                        <option value="customer">Customer</option>
                        <option value="restaurant">Restaurant Partner</option>
                        <option value="staff">Kitchen / Delivery Staff</option>
                    </select>
                    <span class="field-error"></span>
                </div>

                <div class="form-group">
                    <label for="registerPhone" class="form-label">Phone Number</label>
                    <input type="text" id="registerPhone" name="phone" class="form-control" placeholder="+1-555-0199">
                    <span class="field-error"></span>
                </div>

                <div class="form-group full-span">
                    <label for="registerAddress" class="form-label">Address / Delivery Location</label>
                    <input type="text" id="registerAddress" name="address" class="form-control" placeholder="Street address, apartment, or kitchen hub">
                    <span class="field-error"></span>
                </div>

                <div class="form-group full-span hidden" id="restaurantFields">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="restaurantName" class="form-label">Restaurant Name</label>
                            <input type="text" id="restaurantName" name="restaurant_name" class="form-control" placeholder="e.g. FreshPlate Kitchen">
                            <span class="field-error"></span>
                        </div>
                        <div class="form-group">
                            <label for="cuisineType" class="form-label">Cuisine Type</label>
                            <input type="text" id="cuisineType" name="cuisine_type" class="form-control" placeholder="e.g. Healthy Bowls &amp; Grill">
                            <span class="field-error"></span>
                        </div>
                    </div>
                </div>

                <?php if (!empty($restaurants)): ?>
                    <div class="form-group full-span hidden" id="staffFields">
                        <label for="staffRestaurantId" class="form-label">Assigned Restaurant (for Staff accounts)</label>
                        <select id="staffRestaurantId" name="staff_restaurant_id" class="form-control">
                            <?php foreach ($restaurants as $r): ?>
                                <option value="<?= e($r['id']) ?>"><?= e($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Create Account</button>
        </form>

        <p class="text-center text-muted">
            Already registered? <a href="login.php">Sign in here</a>
        </p>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
