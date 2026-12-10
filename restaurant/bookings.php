<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('restaurant', $basePath);
$pageTitle = 'Customer Bookings';
$isDashboard = true;
$activePage = 'bookings';

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);
$statusFilter = trim((string) ($_GET['status'] ?? ''));

$sql = 'SELECT mb.*, m.item_name, u.full_name AS customer_name, u.address AS customer_address,
               cp.dietary_preference, cp.allergies
        FROM meal_bookings mb
        INNER JOIN menus m ON m.id = mb.menu_id
        INNER JOIN users u ON u.id = mb.customer_id
        LEFT JOIN customer_preferences cp ON cp.customer_id = u.id
        WHERE mb.restaurant_id = ?';
$params = [$restaurantId];

if ($statusFilter !== '') {
    $sql .= ' AND mb.booking_status = ?';
    $params[] = $statusFilter;
}

$sql .= ' ORDER BY mb.booking_date DESC, mb.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Customer Bookings</h1>
                <p class="page-subtitle">Review incoming meal requests, verify dietary notes, and confirm orders for kitchen prep.</p>
            </div>
            <form method="GET" action="bookings.php" class="inline-form">
                <select name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <?php foreach (['pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery', 'delivered', 'consumed', 'cancelled'] as $st): ?>
                        <option value="<?= e($st) ?>"<?= $statusFilter === $st ? ' selected' : '' ?>><?= e(statusLabel($st)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-outline btn-sm">Filter</button>
            </form>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Booking Requests</h2>
                <input type="search" class="form-control" placeholder="Search customer or dish..." data-table-filter="restaurantBookingsTable">
            </div>
            <?php if (empty($bookings)): ?>
                <p class="text-muted">No bookings found for the selected filter.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table" id="restaurantBookingsTable">
                        <thead>
                            <tr>
                                <th>Date &amp; Slot</th>
                                <th>Customer</th>
                                <th>Dish</th>
                                <th>Dietary / Notes</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $bk): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($bk['booking_date']) ?></strong>
                                        <div class="form-hint"><?= e(ucfirst($bk['meal_slot'])) ?></div>
                                    </td>
                                    <td>
                                        <?= e($bk['customer_name']) ?>
                                        <div class="form-hint"><?= e($bk['customer_address'] ?? '') ?></div>
                                    </td>
                                    <td><?= e($bk['item_name']) ?> (x<?= e($bk['quantity']) ?>)</td>
                                    <td>
                                        <div><?= e(statusLabel($bk['dietary_preference'] ?? 'none')) ?></div>
                                        <?php if (!empty($bk['allergies'])): ?>
                                            <div class="form-hint">Allergies: <?= e($bk['allergies']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($bk['special_instructions'])): ?>
                                            <div class="form-hint">Note: <?= e($bk['special_instructions']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e(formatMoney($bk['total_price'])) ?></td>
                                    <td>
                                        <span class="badge <?= e(statusBadgeClass($bk['booking_status'])) ?>">
                                            <?= e(statusLabel($bk['booking_status'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-row">
                                            <?php if ($bk['booking_status'] === 'pending'): ?>
                                                <form action="../backend/bookings/update_booking.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= e($bk['id']) ?>">
                                                    <input type="hidden" name="booking_status" value="confirmed">
                                                    <input type="hidden" name="redirect_to" value="restaurant/bookings.php">
                                                    <button type="submit" class="btn btn-primary btn-sm">Confirm</button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (in_array($bk['booking_status'], ['pending', 'confirmed'], true)): ?>
                                                <form action="../backend/bookings/update_booking.php" method="POST" class="inline-form" data-confirm="Cancel this customer booking?">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="booking_id" value="<?= e($bk['id']) ?>">
                                                    <input type="hidden" name="booking_status" value="cancelled">
                                                    <input type="hidden" name="redirect_to" value="restaurant/bookings.php">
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
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
