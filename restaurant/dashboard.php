<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('restaurant', $basePath);
$pageTitle = 'Restaurant Dashboard';
$isDashboard = true;
$activePage = 'dashboard';

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$restStmt = $pdo->prepare('SELECT * FROM restaurants WHERE id = ? LIMIT 1');
$restStmt->execute([$restaurantId]);
$restaurant = $restStmt->fetch();

$todayStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM meal_bookings WHERE restaurant_id = ? AND booking_date = CURDATE() AND booking_status <> 'cancelled'"
);
$todayStmt->execute([$restaurantId]);
$todayOrders = (int) $todayStmt->fetchColumn();

$pendingStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM meal_bookings WHERE restaurant_id = ? AND booking_status = 'pending'"
);
$pendingStmt->execute([$restaurantId]);
$pendingCount = (int) $pendingStmt->fetchColumn();

$plansStmt = $pdo->prepare('SELECT COUNT(*) FROM meal_plans WHERE restaurant_id = ? AND is_active = 1');
$plansStmt->execute([$restaurantId]);
$activePlansCount = (int) $plansStmt->fetchColumn();

$openFbStmt = $pdo->prepare("SELECT COUNT(*) FROM feedback WHERE restaurant_id = ? AND status = 'open'");
$openFbStmt->execute([$restaurantId]);
$openFeedbackCount = (int) $openFbStmt->fetchColumn();

$queueStmt = $pdo->prepare(
    "SELECT mb.*, m.item_name, u.full_name AS customer_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN users u ON u.id = mb.customer_id
     WHERE mb.restaurant_id = ? AND mb.booking_status <> 'cancelled'
     ORDER BY mb.booking_date ASC, FIELD(mb.meal_slot, 'breakfast', 'lunch', 'dinner', 'snack')
     LIMIT 10"
);
$queueStmt->execute([$restaurantId]);
$recentOrders = $queueStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title"><?= e($restaurant['name'] ?? 'Restaurant Portal') ?></h1>
                <p class="page-subtitle"><?= e($restaurant['cuisine_type'] ?? 'Kitchen Operations') ?> · Daily order intake and kitchen workflow.</p>
            </div>
            <div class="action-row">
                <a href="bookings.php" class="btn btn-primary">Review Bookings</a>
                <a href="menus.php" class="btn btn-outline">Manage Menus</a>
            </div>
        </div>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-label">Today's Meals</div>
                <div class="kpi-value"><?= e($todayOrders) ?></div>
                <div class="kpi-note">Active bookings for today</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Pending Confirmations</div>
                <div class="kpi-value"><?= e($pendingCount) ?></div>
                <div class="kpi-note"><a href="bookings.php">Confirm incoming orders</a></div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Active Meal Plans</div>
                <div class="kpi-value"><?= e($activePlansCount) ?></div>
                <div class="kpi-note"><a href="meal-plans.php">Configure plans</a></div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Open Feedback</div>
                <div class="kpi-value"><?= e($openFeedbackCount) ?></div>
                <div class="kpi-note"><a href="feedback-management.php">Respond to customers</a></div>
            </article>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Active Order Queue</h2>
                <a href="food-preparation.php" class="btn btn-outline btn-sm">Open Prep Board</a>
            </div>
            <?php if (empty($recentOrders)): ?>
                <p class="text-muted">No orders in the queue yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Slot</th>
                                <th>Customer</th>
                                <th>Dish</th>
                                <th>Qty</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $ord): ?>
                                <tr>
                                    <td><?= e($ord['booking_date']) ?></td>
                                    <td><?= e(ucfirst($ord['meal_slot'])) ?></td>
                                    <td><?= e($ord['customer_name']) ?></td>
                                    <td><?= e($ord['item_name']) ?></td>
                                    <td><?= e($ord['quantity']) ?></td>
                                    <td><?= e(formatMoney($ord['total_price'])) ?></td>
                                    <td>
                                        <span class="badge <?= e(statusBadgeClass($ord['booking_status'])) ?>">
                                            <?= e(statusLabel($ord['booking_status'])) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
