<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Meal Plans & Subscriptions';
$isDashboard = true;
$activePage = 'meal-plans';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();

$plans = $pdo->query(
    'SELECT mp.*, r.name AS restaurant_name, r.cuisine_type
     FROM meal_plans mp
     INNER JOIN restaurants r ON r.id = mp.restaurant_id
     WHERE mp.is_active = 1 AND r.is_active = 1
     ORDER BY mp.price ASC'
)->fetchAll();

$subsStmt = $pdo->prepare(
    'SELECT cs.*, mp.title AS plan_title, mp.plan_type, mp.meals_per_day, r.name AS restaurant_name
     FROM customer_subscriptions cs
     INNER JOIN meal_plans mp ON mp.id = cs.meal_plan_id
     INNER JOIN restaurants r ON r.id = mp.restaurant_id
     WHERE cs.customer_id = ?
     ORDER BY cs.created_at DESC'
);
$subsStmt->execute([$user['id']]);
$subscriptions = $subsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Meal Plans</h1>
                <p class="page-subtitle">Subscribe to structured daily, weekly, or monthly meal bundles and manage active plans.</p>
            </div>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">My Subscriptions</h2>
            </div>
            <?php if (empty($subscriptions)): ?>
                <p class="text-muted">You do not have any subscriptions yet. Choose a plan below to get started.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Plan</th>
                                <th>Restaurant</th>
                                <th>Type</th>
                                <th>Dates</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Manage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subscriptions as $sub): ?>
                                <tr>
                                    <td><strong><?= e($sub['plan_title']) ?></strong></td>
                                    <td><?= e($sub['restaurant_name']) ?></td>
                                    <td><?= e(ucfirst($sub['plan_type'])) ?> (<?= e($sub['meals_per_day']) ?>/day)</td>
                                    <td><?= e($sub['start_date']) ?> to <?= e($sub['end_date']) ?></td>
                                    <td><?= e(formatMoney($sub['total_amount'])) ?></td>
                                    <td>
                                        <span class="badge <?= e(statusBadgeClass($sub['status'])) ?>">
                                            <?= e(statusLabel($sub['status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-row">
                                            <?php if ($sub['status'] === 'active'): ?>
                                                <form action="../backend/meal-plans/subscribe_plan.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="subscription_id" value="<?= e($sub['id']) ?>">
                                                    <input type="hidden" name="status" value="paused">
                                                    <button type="submit" class="btn btn-secondary btn-sm">Pause</button>
                                                </form>
                                            <?php elseif ($sub['status'] === 'paused'): ?>
                                                <form action="../backend/meal-plans/subscribe_plan.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="subscription_id" value="<?= e($sub['id']) ?>">
                                                    <input type="hidden" name="status" value="active">
                                                    <button type="submit" class="btn btn-primary btn-sm">Resume</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (in_array($sub['status'], ['active', 'paused'], true)): ?>
                                                <form action="../backend/meal-plans/subscribe_plan.php" method="POST" class="inline-form" data-confirm="Cancel this meal plan subscription?">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="subscription_id" value="<?= e($sub['id']) ?>">
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <section class="section-block">
            <h2 class="card-title">Available Restaurant Meal Plans</h2>
            <p class="text-muted">Pick a start date and payment method to activate immediately.</p>
            <div class="plan-grid">
                <?php foreach ($plans as $plan): ?>
                    <article class="plan-card">
                        <div>
                            <div class="action-row">
                                <span class="badge badge-info"><?= e(ucfirst($plan['plan_type'])) ?></span>
                                <span class="badge badge-success"><?= e($plan['dietary_tag']) ?></span>
                            </div>
                            <h3><?= e($plan['title']) ?></h3>
                            <p class="text-muted"><?= e($plan['restaurant_name']) ?> · <?= e($plan['cuisine_type']) ?></p>
                            <p><?= e($plan['description']) ?></p>
                            <ul class="plan-meta-list">
                                <li><strong><?= e($plan['meals_per_day']) ?></strong> meals/day</li>
                                <li><strong><?= e($plan['duration_days']) ?></strong> days duration</li>
                            </ul>
                        </div>

                        <form action="../backend/meal-plans/subscribe_plan.php" method="POST" data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="action" value="subscribe">
                            <input type="hidden" name="meal_plan_id" value="<?= e($plan['id']) ?>">

                            <div class="plan-price"><?= e(formatMoney($plan['price'])) ?></div>

                            <div class="form-group">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Payment Method</label>
                                <select name="payment_method" class="form-control">
                                    <option value="card">Card</option>
                                    <option value="mobile_wallet">Mobile Wallet</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Subscribe Now</button>
                        </form>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
