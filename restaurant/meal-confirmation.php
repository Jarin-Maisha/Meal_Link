<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('restaurant', $basePath);
$pageTitle = 'Meal Confirmation';
$isDashboard = true;
$activePage = 'meal-confirmation';

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$stmt = $pdo->prepare(
    "SELECT mb.*, m.item_name, u.full_name AS customer_name, u.phone AS customer_phone,
            u.address AS customer_address, s.full_name AS staff_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN users u ON u.id = mb.customer_id
     LEFT JOIN users s ON s.id = mb.assigned_staff_id
     WHERE mb.restaurant_id = ? AND mb.booking_status IN ('ready', 'out_for_delivery', 'delivered', 'consumed')
     ORDER BY mb.booking_date DESC, mb.id DESC
     LIMIT 30"
);
$stmt->execute([$restaurantId]);
$handoffs = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Meal Confirmation &amp; Handoff</h1>
                <p class="page-subtitle">Track ready meals through dispatch, delivery confirmation, and completion.</p>
            </div>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Ready &amp; Dispatched Meals</h2>
            </div>
            <?php if (empty($handoffs)): ?>
                <p class="text-muted">No meals are ready or dispatched yet.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Meal</th>
                                <th>Customer &amp; Address</th>
                                <th>Staff</th>
                                <th>Status</th>
                                <th>Confirm Step</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($handoffs as $row): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($row['booking_date']) ?></strong>
                                        <div class="form-hint"><?= e(ucfirst($row['meal_slot'])) ?></div>
                                    </td>
                                    <td><?= e($row['item_name']) ?> (x<?= e($row['quantity']) ?>)</td>
                                    <td>
                                        <?= e($row['customer_name']) ?>
                                        <div class="form-hint"><?= e($row['customer_address'] ?? '') ?></div>
                                    </td>
                                    <td><?= e($row['staff_name'] ?? 'Kitchen Desk') ?></td>
                                    <td>
                                        <span class="badge <?= e(statusBadgeClass($row['booking_status'])) ?>">
                                            <?= e(statusLabel($row['booking_status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['booking_status'] !== 'consumed'): ?>
                                            <form action="../backend/tracking/update_tracking.php" method="POST" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="booking_id" value="<?= e($row['id']) ?>">
                                                <input type="hidden" name="redirect_to" value="restaurant/meal-confirmation.php">

                                                <select name="booking_status" class="form-control">
                                                    <option value="out_for_delivery"<?= $row['booking_status'] === 'out_for_delivery' ? ' selected' : '' ?>>Out for Delivery</option>
                                                    <option value="delivered"<?= $row['booking_status'] === 'delivered' ? ' selected' : '' ?>>Delivered</option>
                                                    <option value="consumed">Confirmed Consumed</option>
                                                </select>
                                                <button type="submit" class="btn btn-primary btn-sm">Confirm</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">Completed</span>
                                        <?php endif; ?>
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
