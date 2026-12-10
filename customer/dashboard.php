<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Customer Dashboard';
$isDashboard = true;
$activePage = 'dashboard';

$pdo = getDB();
$customerId = $user['id'];
$currentMonth = date('Y-m');
$today = date('Y-m-d');

// KPIs
$upcomingStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM meal_bookings
     WHERE customer_id = ? AND booking_date >= ? AND booking_status <> 'cancelled'"
);
$upcomingStmt->execute([$customerId, $today]);
$upcomingCount = (int) $upcomingStmt->fetchColumn();

$activeSubStmt = $pdo->prepare(
    "SELECT cs.status, mp.title, cs.end_date
     FROM customer_subscriptions cs
     INNER JOIN meal_plans mp ON mp.id = cs.meal_plan_id
     WHERE cs.customer_id = ? AND cs.status = 'active'
     ORDER BY cs.end_date DESC
     LIMIT 1"
);
$activeSubStmt->execute([$customerId]);
$activeSub = $activeSubStmt->fetch();

$budgetStmt = $pdo->prepare('SELECT monthly_limit FROM budgets WHERE customer_id = ? AND budget_month = ? LIMIT 1');
$budgetStmt->execute([$customerId, $currentMonth]);
$monthlyLimit = (float) ($budgetStmt->fetchColumn() ?: 250.00);

$spendStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount), 0) FROM payments
     WHERE customer_id = ? AND payment_status = 'paid' AND DATE_FORMAT(paid_at, '%Y-%m') = ?"
);
$spendStmt->execute([$customerId, $currentMonth]);
$monthlySpent = (float) $spendStmt->fetchColumn();

$calStmt = $pdo->prepare(
    'SELECT COALESCE(SUM(calories), 0) FROM consumption_logs WHERE customer_id = ? AND consumed_date = ?'
);
$calStmt->execute([$customerId, $today]);
$todayCalories = (int) $calStmt->fetchColumn();

// Today's & Upcoming bookings
$bookingsStmt = $pdo->prepare(
    "SELECT mb.id, mb.booking_date, mb.meal_slot, mb.quantity, mb.total_price, mb.booking_status,
            m.item_name, r.name AS restaurant_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN restaurants r ON r.id = mb.restaurant_id
     WHERE mb.customer_id = ? AND mb.booking_date >= DATE_SUB(CURDATE(), INTERVAL 1 DAY)
     ORDER BY mb.booking_date ASC, FIELD(mb.meal_slot, 'breakfast', 'lunch', 'dinner', 'snack')
     LIMIT 8"
);
$bookingsStmt->execute([$customerId]);
$recentBookings = $bookingsStmt->fetchAll();

// Recent feedback replies
$fbStmt = $pdo->prepare(
    'SELECT f.rating, f.category, f.comment, f.restaurant_reply, f.status, r.name AS restaurant_name
     FROM feedback f
     INNER JOIN restaurants r ON r.id = f.restaurant_id
     WHERE f.customer_id = ?
     ORDER BY f.created_at DESC
     LIMIT 3'
);
$fbStmt->execute([$customerId]);
$recentFeedback = $fbStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Welcome, <?= e($user['full_name']) ?></h1>
                <p class="page-subtitle">Here is your daily meal overview, budget pulse, and upcoming bookings.</p>
            </div>
            <div class="action-row">
                <a href="meal-calendar.php" class="btn btn-primary">Book a Meal</a>
                <a href="meal-plans.php" class="btn btn-outline">Browse Plans</a>
            </div>
        </div>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-label">Upcoming Meals</div>
                <div class="kpi-value"><?= e($upcomingCount) ?></div>
                <div class="kpi-note">Scheduled from today onward</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Active Plan</div>
                <div class="kpi-value"><?= $activeSub ? 'Active' : 'None' ?></div>
                <div class="kpi-note"><?= $activeSub ? e($activeSub['title']) : 'Subscribe to save on daily meals' ?></div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Monthly Spend</div>
                <div class="kpi-value"><?= e(formatMoney($monthlySpent)) ?></div>
                <div class="kpi-note">of <?= e(formatMoney($monthlyLimit)) ?> limit</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Calories Today</div>
                <div class="kpi-value"><?= e($todayCalories) ?> kcal</div>
                <div class="kpi-note"><a href="consumption.php">Log another meal</a></div>
            </article>
        </section>

        <section class="dashboard-grid-sidebar">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Upcoming &amp; Recent Meal Bookings</h2>
                    <a href="meal-calendar.php" class="btn btn-outline btn-sm">Open Calendar</a>
                </div>
                <?php if (empty($recentBookings)): ?>
                    <p class="text-muted">No meals booked yet. Head to the Meal Calendar to schedule your first meal.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Slot</th>
                                    <th>Meal</th>
                                    <th>Kitchen</th>
                                    <th>Total</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentBookings as $bk): ?>
                                    <tr>
                                        <td><?= e($bk['booking_date']) ?></td>
                                        <td><?= e(ucfirst($bk['meal_slot'])) ?></td>
                                        <td><?= e($bk['item_name']) ?> (x<?= e($bk['quantity']) ?>)</td>
                                        <td><?= e($bk['restaurant_name']) ?></td>
                                        <td><?= e(formatMoney($bk['total_price'])) ?></td>
                                        <td>
                                            <span class="badge <?= e(statusBadgeClass($bk['booking_status'])) ?>">
                                                <?= e(statusLabel($bk['booking_status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card-stack">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Quick Shortcuts</h2>
                    </div>
                    <div class="action-row">
                        <a href="budget.php" class="btn btn-secondary btn-sm">Review Budget</a>
                        <a href="payments.php" class="btn btn-secondary btn-sm">Pay Invoices</a>
                        <a href="preferences.php" class="btn btn-secondary btn-sm">Dietary Profile</a>
                        <a href="consumption.php" class="btn btn-secondary btn-sm">Log Calories</a>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Recent Feedback Status</h2>
                        <a href="feedback.php" class="btn btn-outline btn-sm">Write Review</a>
                    </div>
                    <?php if (empty($recentFeedback)): ?>
                        <p class="text-muted">You haven't submitted any reviews yet.</p>
                    <?php else: ?>
                        <?php foreach ($recentFeedback as $fb): ?>
                            <div class="feedback-item">
                                <div class="feedback-meta">
                                    <strong><?= e($fb['restaurant_name']) ?></strong>
                                    <span class="rating-stars"><?= e($fb['rating']) ?> / 5 ★</span>
                                </div>
                                <p><?= e($fb['comment']) ?></p>
                                <?php if (!empty($fb['restaurant_reply'])): ?>
                                    <div class="feedback-reply-box">
                                        <strong>Reply:</strong> <?= e($fb['restaurant_reply']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
