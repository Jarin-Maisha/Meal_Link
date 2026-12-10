<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('restaurant', $basePath);
$pageTitle = 'Manage Meal Plans';
$isDashboard = true;
$activePage = 'meal-plans';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM meal_plans WHERE restaurant_id = ? ORDER BY created_at DESC');
$stmt->execute([$restaurantId]);
$plans = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Restaurant Meal Plans</h1>
                <p class="page-subtitle">Create subscription bundles and manage active meal plan offerings.</p>
            </div>
        </div>

        <section class="dashboard-grid-sidebar">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Published Meal Plans</h2>
                </div>
                <?php if (empty($plans)): ?>
                    <p class="text-muted">No meal plans published yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Meals / Day</th>
                                    <th>Duration</th>
                                    <th>Price</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($plans as $plan): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($plan['title']) ?></strong>
                                            <div class="form-hint"><?= e($plan['dietary_tag']) ?></div>
                                        </td>
                                        <td><?= e(ucfirst($plan['plan_type'])) ?></td>
                                        <td><?= e($plan['meals_per_day']) ?></td>
                                        <td><?= e($plan['duration_days']) ?> days</td>
                                        <td><?= e(formatMoney($plan['price'])) ?></td>
                                        <td>
                                            <span class="badge <?= $plan['is_active'] ? 'badge-success' : 'badge-warning' ?>">
                                                <?= $plan['is_active'] ? 'Active' : 'Inactive' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form action="../backend/meal-plans/manage_plan.php" method="POST" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="plan_id" value="<?= e($plan['id']) ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm">
                                                    <?= $plan['is_active'] ? 'Deactivate' : 'Activate' ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Create Meal Plan</h2>
                </div>
                <form action="../backend/meal-plans/manage_plan.php" method="POST" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="create">

                    <div class="form-group">
                        <label for="planTitle" class="form-label">Plan Title</label>
                        <input type="text" id="planTitle" name="title" class="form-control" placeholder="e.g. Executive Lunch & Dinner" required>
                        <span class="field-error"></span>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="planType" class="form-label">Plan Frequency</label>
                            <select id="planType" name="plan_type" class="form-control">
                                <option value="daily">Daily</option>
                                <option value="weekly" selected>Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="planPrice" class="form-label">Price ($)</label>
                            <input type="number" id="planPrice" name="price" class="form-control" step="0.01" min="1" placeholder="89.00" required>
                            <span class="field-error"></span>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="mealsPerDay" class="form-label">Meals Per Day</label>
                            <input type="number" id="mealsPerDay" name="meals_per_day" class="form-control" min="1" max="6" value="2" required>
                        </div>
                        <div class="form-group">
                            <label for="durationDays" class="form-label">Duration (Days)</label>
                            <input type="number" id="durationDays" name="duration_days" class="form-control" min="1" max="90" value="7" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="dietaryTag" class="form-label">Dietary Tag</label>
                        <input type="text" id="dietaryTag" name="dietary_tag" class="form-control" value="Balanced" placeholder="e.g. High Protein, Halal">
                    </div>

                    <div class="form-group">
                        <label for="planDesc" class="form-label">Description</label>
                        <textarea id="planDesc" name="description" rows="3" class="form-control" placeholder="Describe what meals are included..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Publish Meal Plan</button>
                </form>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
