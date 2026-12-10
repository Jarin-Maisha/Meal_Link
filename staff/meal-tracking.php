<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('staff', $basePath);
$pageTitle = 'Meal Tracking';
$isDashboard = true;
$activePage = 'meal-tracking';

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$sql = "SELECT mb.*, m.item_name, u.full_name AS customer_name, u.phone AS customer_phone,
               u.address AS customer_address, cp.preferred_delivery_window, r.name AS restaurant_name
        FROM meal_bookings mb
        INNER JOIN menus m ON m.id = mb.menu_id
        INNER JOIN users u ON u.id = mb.customer_id
        INNER JOIN restaurants r ON r.id = mb.restaurant_id
        LEFT JOIN customer_preferences cp ON cp.customer_id = u.id
        WHERE mb.booking_status IN ('ready', 'out_for_delivery', 'delivered', 'consumed')";
$params = [];
if ($restaurantId > 0) {
    $sql .= ' AND mb.restaurant_id = ?';
    $params[] = $restaurantId;
}
$sql .= ' ORDER BY mb.booking_date DESC, mb.id DESC LIMIT 30';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$meals = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Meal Tracking &amp; Delivery</h1>
                <p class="page-subtitle">Dispatch ready meals, log delivery completion, and confirm handoff.</p>
            </div>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Delivery &amp; Handoff Tracker</h2>
            </div>
            <?php if (empty($meals)): ?>
                <p class="text-muted">No meals ready for tracking yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Meal</th>
                                <th>Customer &amp; Address</th>
                                <th>Progress</th>
                                <th>Update Tracking</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($meals as $meal): ?>
                                <?php
                                $st = $meal['booking_status'];
                                $isReady = in_array($st, ['ready', 'out_for_delivery', 'delivered', 'consumed'], true);
                                $isOut = in_array($st, ['out_for_delivery', 'delivered', 'consumed'], true);
                                $isDeliv = in_array($st, ['delivered', 'consumed'], true);
                                ?>
                                <tr>
                                    <td>
                                        <strong><?= e($meal['booking_date']) ?></strong>
                                        <div class="form-hint"><?= e(ucfirst($meal['meal_slot'])) ?></div>
                                    </td>
                                    <td>
                                        <strong><?= e($meal['item_name']) ?></strong> (x<?= e($meal['quantity']) ?>)
                                        <div class="form-hint"><?= e($meal['restaurant_name']) ?></div>
                                    </td>
                                    <td>
                                        <div><?= e($meal['customer_name']) ?></div>
                                        <div class="form-hint"><?= e($meal['customer_address'] ?? '') ?></div>
                                        <?php if (!empty($meal['preferred_delivery_window'])): ?>
                                            <div class="form-hint">Window: <?= e($meal['preferred_delivery_window']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="status-steps">
                                            <span class="step-pill<?= $isReady ? ' is-done' : '' ?>">Ready</span>
                                            <span class="step-pill<?= $isOut ? ' is-done' : '' ?>">En Route</span>
                                            <span class="step-pill<?= $isDeliv ? ' is-done' : '' ?>">Delivered</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="action-row">
                                            <?php if ($st === 'ready'): ?>
                                                <form action="../backend/tracking/update_tracking.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= e($meal['id']) ?>">
                                                    <input type="hidden" name="booking_status" value="out_for_delivery">
                                                    <input type="hidden" name="redirect_to" value="staff/meal-tracking.php">
                                                    <button type="submit" class="btn btn-secondary btn-sm">Dispatch</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (in_array($st, ['ready', 'out_for_delivery'], true)): ?>
                                                <form action="../backend/tracking/update_tracking.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= e($meal['id']) ?>">
                                                    <input type="hidden" name="booking_status" value="delivered">
                                                    <input type="hidden" name="redirect_to" value="staff/meal-tracking.php">
                                                    <button type="submit" class="btn btn-primary btn-sm">Mark Delivered</button>
                                                </form>
                                            <?php elseif ($st === 'delivered'): ?>
                                                <form action="../backend/tracking/update_tracking.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= e($meal['id']) ?>">
                                                    <input type="hidden" name="booking_status" value="consumed">
                                                    <input type="hidden" name="redirect_to" value="staff/meal-tracking.php">
                                                    <button type="submit" class="btn btn-outline btn-sm">Confirm Handoff</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="badge badge-success">Completed</span>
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
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
