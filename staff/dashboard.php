<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('staff', $basePath);
$pageTitle = 'Staff Dashboard';
$isDashboard = true;
$activePage = 'dashboard';

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$whereRest = $restaurantId > 0 ? ' AND mb.restaurant_id = ?' : '';
$baseParams = $restaurantId > 0 ? [$restaurantId] : [];

$prepCountStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM meal_bookings mb WHERE mb.booking_status IN ('confirmed', 'preparing') $whereRest"
);
$prepCountStmt->execute($baseParams);
$toPrepareCount = (int) $prepCountStmt->fetchColumn();

$readyCountStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM meal_bookings mb WHERE mb.booking_status IN ('ready', 'out_for_delivery') $whereRest"
);
$readyCountStmt->execute($baseParams);
$inTransitCount = (int) $readyCountStmt->fetchColumn();

$deliveredTodayStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM meal_bookings mb WHERE mb.booking_date = CURDATE() AND mb.booking_status IN ('delivered', 'consumed') $whereRest"
);
$deliveredTodayStmt->execute($baseParams);
$deliveredTodayCount = (int) $deliveredTodayStmt->fetchColumn();

$myAssignedStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM meal_bookings WHERE assigned_staff_id = ? AND booking_date >= CURDATE()'
);
$myAssignedStmt->execute([$user['id']]);
$myAssignedCount = (int) $myAssignedStmt->fetchColumn();

$tasksStmt = $pdo->prepare(
    "SELECT mb.*, m.item_name, u.full_name AS customer_name, u.address AS customer_address, r.name AS restaurant_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN users u ON u.id = mb.customer_id
     INNER JOIN restaurants r ON r.id = mb.restaurant_id
     WHERE mb.booking_status IN ('confirmed', 'preparing', 'ready', 'out_for_delivery') $whereRest
     ORDER BY mb.booking_date ASC, FIELD(mb.meal_slot, 'breakfast', 'lunch', 'dinner', 'snack')
     LIMIT 12"
);
$tasksStmt->execute($baseParams);
$activeTasks = $tasksStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Staff Operations Dashboard</h1>
                <p class="page-subtitle">Coordinate kitchen prep checklists and real-time meal delivery tracking.</p>
            </div>
            <div class="action-row">
                <a href="preparation-list.php" class="btn btn-primary">Preparation List</a>
                <a href="meal-tracking.php" class="btn btn-outline">Meal Tracking</a>
            </div>
        </div>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-label">To Prepare</div>
                <div class="kpi-value"><?= e($toPrepareCount) ?></div>
                <div class="kpi-note"><a href="preparation-list.php">View prep checklist</a></div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Ready / En Route</div>
                <div class="kpi-value"><?= e($inTransitCount) ?></div>
                <div class="kpi-note"><a href="meal-tracking.php">Update delivery status</a></div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Delivered Today</div>
                <div class="kpi-value"><?= e($deliveredTodayCount) ?></div>
                <div class="kpi-note">Completed handoffs</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Assigned to Me</div>
                <div class="kpi-value"><?= e($myAssignedCount) ?></div>
                <div class="kpi-note">Upcoming meals</div>
            </article>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Live Shift Board</h2>
            </div>
            <?php if (empty($activeTasks)): ?>
                <p class="text-muted">All active meals have been completed!</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Meal</th>
                                <th>Customer &amp; Location</th>
                                <th>Kitchen</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeTasks as $task): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($task['booking_date']) ?></strong>
                                        <div class="form-hint"><?= e(ucfirst($task['meal_slot'])) ?></div>
                                    </td>
                                    <td><?= e($task['item_name']) ?> (x<?= e($task['quantity']) ?>)</td>
                                    <td>
                                        <?= e($task['customer_name']) ?>
                                        <div class="form-hint"><?= e($task['customer_address'] ?? '') ?></div>
                                    </td>
                                    <td><?= e($task['restaurant_name']) ?></td>
                                    <td>
                                        <span class="badge <?= e(statusBadgeClass($task['booking_status'])) ?>">
                                            <?= e(statusLabel($task['booking_status'])) ?>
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
