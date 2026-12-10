<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('staff', $basePath);
$pageTitle = 'Preparation List';
$isDashboard = true;
$activePage = 'preparation-list';

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$sql = "SELECT mb.*, m.item_name, u.full_name AS customer_name,
               cp.allergies, cp.dietary_preference, r.name AS restaurant_name
        FROM meal_bookings mb
        INNER JOIN menus m ON m.id = mb.menu_id
        INNER JOIN users u ON u.id = mb.customer_id
        INNER JOIN restaurants r ON r.id = mb.restaurant_id
        LEFT JOIN customer_preferences cp ON cp.customer_id = u.id
        WHERE mb.booking_status IN ('confirmed', 'preparing', 'ready')";
$params = [];
if ($restaurantId > 0) {
    $sql .= ' AND mb.restaurant_id = ?';
    $params[] = $restaurantId;
}
$sql .= " ORDER BY mb.booking_date ASC, FIELD(mb.meal_slot, 'breakfast', 'lunch', 'dinner', 'snack')";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$prepItems = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Kitchen Preparation List</h1>
                <p class="page-subtitle">Check dietary notes, start cooking, and mark meals ready for pickup or dispatch.</p>
            </div>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Meals to Prepare</h2>
                <input type="search" class="form-control" placeholder="Filter prep list..." data-table-filter="staffPrepTable">
            </div>
            <?php if (empty($prepItems)): ?>
                <p class="text-muted">No meals pending preparation.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table" id="staffPrepTable">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Dish</th>
                                <th>Customer &amp; Dietary Alerts</th>
                                <th>Status</th>
                                <th>Kitchen Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prepItems as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($item['booking_date']) ?></strong>
                                        <div class="form-hint"><?= e(ucfirst($item['meal_slot'])) ?></div>
                                    </td>
                                    <td>
                                        <strong><?= e($item['item_name']) ?></strong> (x<?= e($item['quantity']) ?>)
                                        <div class="form-hint"><?= e($item['restaurant_name']) ?></div>
                                    </td>
                                    <td>
                                        <div><?= e($item['customer_name']) ?></div>
                                        <div class="form-hint">
                                            Diet: <?= e(statusLabel($item['dietary_preference'] ?? 'none')) ?>
                                            <?php if (!empty($item['allergies'])): ?>
                                                · Allergies: <?= e($item['allergies']) ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($item['special_instructions'])): ?>
                                            <div class="form-hint">Note: <?= e($item['special_instructions']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= e(statusBadgeClass($item['booking_status'])) ?>">
                                            <?= e(statusLabel($item['booking_status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-row">
                                            <?php if ($item['booking_status'] === 'confirmed'): ?>
                                                <form action="../backend/preparation/update_preparation.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= e($item['id']) ?>">
                                                    <input type="hidden" name="booking_status" value="preparing">
                                                    <input type="hidden" name="redirect_to" value="staff/preparation-list.php">
                                                    <button type="submit" class="btn btn-secondary btn-sm">Start Prep</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (in_array($item['booking_status'], ['confirmed', 'preparing'], true)): ?>
                                                <form action="../backend/preparation/update_preparation.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= e($item['id']) ?>">
                                                    <input type="hidden" name="booking_status" value="ready">
                                                    <input type="hidden" name="redirect_to" value="staff/preparation-list.php">
                                                    <button type="submit" class="btn btn-primary btn-sm">Mark Ready</button>
                                                </form>
                                            <?php else: ?>
                                                <a href="meal-tracking.php" class="btn btn-outline btn-sm">Go to Tracking</a>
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
