<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('restaurant', $basePath);
$pageTitle = 'Food Preparation';
$isDashboard = true;
$activePage = 'food-preparation';

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$staffStmt = $pdo->prepare("SELECT id, full_name FROM users WHERE role = 'staff' AND (restaurant_id = ? OR restaurant_id IS NULL) AND status = 'active' ORDER BY full_name ASC");
$staffStmt->execute([$restaurantId]);
$staffMembers = $staffStmt->fetchAll();

$prepStmt = $pdo->prepare(
    "SELECT mb.*, m.item_name, u.full_name AS customer_name, s.full_name AS staff_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN users u ON u.id = mb.customer_id
     LEFT JOIN users s ON s.id = mb.assigned_staff_id
     WHERE mb.restaurant_id = ? AND mb.booking_status IN ('confirmed', 'preparing', 'ready')
     ORDER BY mb.booking_date ASC, FIELD(mb.meal_slot, 'breakfast', 'lunch', 'dinner', 'snack')"
);
$prepStmt->execute([$restaurantId]);
$prepQueue = $prepStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Food Preparation Queue</h1>
                <p class="page-subtitle">Assign kitchen staff and advance confirmed bookings through preparation and readiness.</p>
            </div>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Kitchen Queue</h2>
            </div>
            <?php if (empty($prepQueue)): ?>
                <p class="text-muted">No confirmed or active preparation orders right now.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Dish &amp; Qty</th>
                                <th>Customer</th>
                                <th>Assigned Staff</th>
                                <th>Current Stage</th>
                                <th>Update Stage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($prepQueue as $item): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($item['booking_date']) ?></strong>
                                        <div class="form-hint"><?= e(ucfirst($item['meal_slot'])) ?></div>
                                    </td>
                                    <td>
                                        <strong><?= e($item['item_name']) ?></strong> (x<?= e($item['quantity']) ?>)
                                        <?php if (!empty($item['special_instructions'])): ?>
                                            <div class="form-hint"><?= e($item['special_instructions']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($item['customer_name']) ?></td>
                                    <td><?= e($item['staff_name'] ?? 'Unassigned') ?></td>
                                    <td>
                                        <span class="badge <?= e(statusBadgeClass($item['booking_status'])) ?>">
                                            <?= e(statusLabel($item['booking_status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form action="../backend/preparation/update_preparation.php" method="POST" class="inline-form">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="booking_id" value="<?= e($item['id']) ?>">
                                            <input type="hidden" name="redirect_to" value="restaurant/food-preparation.php">

                                            <select name="assigned_staff_id" class="form-control">
                                                <option value="">Keep staff</option>
                                                <?php foreach ($staffMembers as $st): ?>
                                                    <option value="<?= e($st['id']) ?>"<?= (int) ($item['assigned_staff_id'] ?? 0) === (int) $st['id'] ? ' selected' : '' ?>>
                                                        <?= e($st['full_name']) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <select name="booking_status" class="form-control">
                                                <option value="confirmed"<?= $item['booking_status'] === 'confirmed' ? ' selected' : '' ?>>Confirmed</option>
                                                <option value="preparing"<?= $item['booking_status'] === 'preparing' ? ' selected' : '' ?>>Preparing</option>
                                                <option value="ready"<?= $item['booking_status'] === 'ready' ? ' selected' : '' ?>>Ready</option>
                                            </select>

                                            <button type="submit" class="btn btn-primary btn-sm">Update</button>
                                        </form>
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
