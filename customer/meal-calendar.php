<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Meal Calendar & Bookings';
$isDashboard = true;
$activePage = 'meal-calendar';
$extraScripts = ['assets/js/calendar.js', 'assets/js/validation.js'];

$pdo = getDB();

$menus = $pdo->query(
    'SELECT m.id, m.item_name, m.meal_slot, m.price, m.calories, r.name AS restaurant_name
     FROM menus m
     INNER JOIN restaurants r ON r.id = m.restaurant_id
     WHERE m.is_available = 1 AND r.is_active = 1
     ORDER BY r.name ASC, m.meal_slot ASC, m.item_name ASC'
)->fetchAll();

$bookingsStmt = $pdo->prepare(
    'SELECT mb.id, mb.booking_date, mb.meal_slot, mb.quantity, mb.total_price, mb.booking_status,
            mb.special_instructions, m.item_name, r.name AS restaurant_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN restaurants r ON r.id = mb.restaurant_id
     WHERE mb.customer_id = ?
     ORDER BY mb.booking_date DESC, mb.id DESC
     LIMIT 20'
);
$bookingsStmt->execute([$user['id']]);
$bookings = $bookingsStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Meal Calendar</h1>
                <p class="page-subtitle">Click any date to inspect scheduled meals and book new dishes.</p>
            </div>
        </div>

        <section class="dashboard-grid-sidebar" id="mealCalendarApp">
            <div class="card">
                <div class="calendar-toolbar">
                    <button type="button" class="btn btn-outline btn-sm" id="prevMonthBtn">&larr; Previous</button>
                    <h2 class="calendar-month-title" id="calendarMonthTitle">Loading...</h2>
                    <button type="button" class="btn btn-outline btn-sm" id="nextMonthBtn">Next &rarr;</button>
                </div>
                <div class="calendar-grid" id="calendarGrid"></div>
            </div>

            <div class="card-stack">
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title" id="selectedDayTitle">Scheduled Meals</h2>
                    </div>
                    <div id="selectedDayList">
                        <p class="text-muted">Select a date on the calendar to view details.</p>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Book a Daily Meal</h2>
                    </div>
                    <form action="../backend/bookings/create_booking.php" method="POST" data-validate="true" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                        <div class="form-group">
                            <label for="menuSelect" class="form-label">Select Dish</label>
                            <select id="menuSelect" name="menu_id" class="form-control" required>
                                <option value="">Choose a menu item...</option>
                                <?php foreach ($menus as $menu): ?>
                                    <option value="<?= e($menu['id']) ?>">
                                        <?= e($menu['item_name']) ?> — <?= e($menu['restaurant_name']) ?> (<?= e(ucfirst($menu['meal_slot'])) ?>, <?= e(formatMoney($menu['price'])) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="field-error"></span>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="bookingDateInput" class="form-label">Date</label>
                                <input type="date" id="bookingDateInput" name="booking_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
                                <span class="field-error"></span>
                            </div>
                            <div class="form-group">
                                <label for="mealSlotSelect" class="form-label">Meal Slot</label>
                                <select id="mealSlotSelect" name="meal_slot" class="form-control" required>
                                    <option value="breakfast">Breakfast</option>
                                    <option value="lunch" selected>Lunch</option>
                                    <option value="dinner">Dinner</option>
                                    <option value="snack">Snack</option>
                                </select>
                                <span class="field-error"></span>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="bookingQuantity" class="form-label">Quantity</label>
                                <input type="number" id="bookingQuantity" name="quantity" class="form-control" min="1" max="10" value="1" required>
                                <span class="field-error"></span>
                            </div>
                            <div class="form-group">
                                <label for="bookingPayMethod" class="form-label">Payment Method</label>
                                <select id="bookingPayMethod" name="payment_method" class="form-control">
                                    <option value="card">Card</option>
                                    <option value="mobile_wallet">Mobile Wallet</option>
                                    <option value="cash_on_delivery">Cash on Delivery</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="bookingNotes" class="form-label">Special Instructions</label>
                            <input type="text" id="bookingNotes" name="special_instructions" class="form-control" placeholder="e.g. Dressing on the side, ring bell">
                        </div>

                        <div class="form-group">
                            <label class="form-label">
                                <input type="checkbox" name="pay_now" value="1" checked> Mark payment completed immediately
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">Confirm Meal Booking</button>
                    </form>
                </div>
            </div>
        </section>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">All Meal Bookings</h2>
                <input type="search" class="form-control" placeholder="Filter bookings..." data-table-filter="customerBookingsTable">
            </div>
            <div class="table-responsive">
                <table class="data-table" id="customerBookingsTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Slot</th>
                            <th>Dish</th>
                            <th>Restaurant</th>
                            <th>Qty</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings as $bk): ?>
                            <tr>
                                <td><?= e($bk['booking_date']) ?></td>
                                <td><?= e(ucfirst($bk['meal_slot'])) ?></td>
                                <td>
                                    <strong><?= e($bk['item_name']) ?></strong>
                                    <?php if (!empty($bk['special_instructions'])): ?>
                                        <div class="form-hint"><?= e($bk['special_instructions']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($bk['restaurant_name']) ?></td>
                                <td><?= e($bk['quantity']) ?></td>
                                <td><?= e(formatMoney($bk['total_price'])) ?></td>
                                <td>
                                    <span class="badge <?= e(statusBadgeClass($bk['booking_status'])) ?>">
                                        <?= e(statusLabel($bk['booking_status'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (in_array($bk['booking_status'], ['pending', 'confirmed'], true)): ?>
                                        <form action="../backend/bookings/update_booking.php" method="POST" class="inline-form" data-confirm="Cancel this meal booking?">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                            <input type="hidden" name="booking_id" value="<?= e($bk['id']) ?>">
                                            <input type="hidden" name="booking_status" value="cancelled">
                                            <input type="hidden" name="redirect_to" value="customer/meal-calendar.php">
                                            <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
