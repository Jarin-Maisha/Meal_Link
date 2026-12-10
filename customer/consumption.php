<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Meal Consumption Log';
$isDashboard = true;
$activePage = 'consumption';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();

$targetStmt = $pdo->prepare('SELECT calorie_target FROM customer_preferences WHERE customer_id = ? LIMIT 1');
$targetStmt->execute([$user['id']]);
$calorieTarget = (int) ($targetStmt->fetchColumn() ?: 2000);

$todayCalStmt = $pdo->prepare('SELECT COALESCE(SUM(calories), 0) FROM consumption_logs WHERE customer_id = ? AND consumed_date = CURDATE()');
$todayCalStmt->execute([$user['id']]);
$todayCalories = (int) $todayCalStmt->fetchColumn();

$deliverableStmt = $pdo->prepare(
    "SELECT mb.id, mb.booking_date, mb.meal_slot, m.item_name, m.calories
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     WHERE mb.customer_id = ? AND mb.booking_status IN ('ready', 'out_for_delivery', 'delivered')
     ORDER BY mb.booking_date DESC"
);
$deliverableStmt->execute([$user['id']]);
$pendingConsumptionBookings = $deliverableStmt->fetchAll();

$logsStmt = $pdo->prepare(
    'SELECT * FROM consumption_logs WHERE customer_id = ? ORDER BY consumed_date DESC, id DESC LIMIT 25'
);
$logsStmt->execute([$user['id']]);
$logs = $logsStmt->fetchAll();

$caloriePct = $calorieTarget > 0 ? min(100, round(($todayCalories / $calorieTarget) * 100)) : 0;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Consumption Log</h1>
                <p class="page-subtitle">Track daily calorie intake, portion completion, and confirm delivered meals as consumed.</p>
            </div>
        </div>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-label">Today's Intake</div>
                <div class="kpi-value"><?= e($todayCalories) ?> kcal</div>
                <div class="kpi-note">Daily goal: <?= e($calorieTarget) ?> kcal</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Goal Progress</div>
                <div class="kpi-value"><?= e($caloriePct) ?>%</div>
                <div class="kpi-note"><progress class="ml-progress" value="<?= e($caloriePct) ?>" max="100"></progress></div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Awaiting Check-off</div>
                <div class="kpi-value"><?= e(count($pendingConsumptionBookings)) ?></div>
                <div class="kpi-note">Delivered/ready bookings</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Total Logged Meals</div>
                <div class="kpi-value"><?= e(count($logs)) ?></div>
                <div class="kpi-note">Recent nutrition entries</div>
            </article>
        </section>

        <section class="dashboard-grid-sidebar">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Recent Consumption History</h2>
                </div>
                <?php if (empty($logs)): ?>
                    <p class="text-muted">No meals logged yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Slot</th>
                                    <th>Meal</th>
                                    <th>Calories</th>
                                    <th>Portion</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?= e($log['consumed_date']) ?></td>
                                        <td><?= e(ucfirst($log['meal_slot'])) ?></td>
                                        <td><strong><?= e($log['meal_name']) ?></strong></td>
                                        <td><?= e($log['calories']) ?> kcal</td>
                                        <td><span class="badge badge-info"><?= e(statusLabel($log['portion_consumed'])) ?></span></td>
                                        <td><?= e($log['notes'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Log Meal Consumption</h2>
                </div>
                <form action="../backend/consumption/log_consumption.php" method="POST" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                    <?php if (!empty($pendingConsumptionBookings)): ?>
                        <div class="form-group">
                            <label for="bookingIdSelect" class="form-label">Link to Delivered Meal (Optional)</label>
                            <select id="bookingIdSelect" name="booking_id" class="form-control">
                                <option value="">-- Custom / Manual Meal --</option>
                                <?php foreach ($pendingConsumptionBookings as $bk): ?>
                                    <option value="<?= e($bk['id']) ?>">
                                        <?= e($bk['booking_date']) ?> · <?= e(ucfirst($bk['meal_slot'])) ?> — <?= e($bk['item_name']) ?> (<?= e($bk['calories']) ?> kcal)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="form-hint">If selected, meal name &amp; calories auto-fill from the booking if left blank.</span>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="mealNameInput" class="form-label">Meal Name</label>
                        <input type="text" id="mealNameInput" name="meal_name" class="form-control" placeholder="e.g. Herb Grilled Chicken Quinoa Bowl">
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="consumedDateInput" class="form-label">Date</label>
                            <input type="date" id="consumedDateInput" name="consumed_date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="consumedSlotSelect" class="form-label">Meal Slot</label>
                            <select id="consumedSlotSelect" name="meal_slot" class="form-control">
                                <option value="breakfast">Breakfast</option>
                                <option value="lunch" selected>Lunch</option>
                                <option value="dinner">Dinner</option>
                                <option value="snack">Snack</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="caloriesInput" class="form-label">Calories (kcal)</label>
                            <input type="number" id="caloriesInput" name="calories" class="form-control" min="0" max="4000" value="500">
                        </div>
                        <div class="form-group">
                            <label for="portionSelect" class="form-label">Portion Eaten</label>
                            <select id="portionSelect" name="portion_consumed" class="form-control">
                                <option value="full">Full Portion</option>
                                <option value="three_quarters">3/4 Portion</option>
                                <option value="half">Half Portion</option>
                                <option value="skipped">Skipped</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="consumptionNotes" class="form-label">Notes</label>
                        <input type="text" id="consumptionNotes" name="notes" class="form-control" placeholder="How was the portion size or taste?">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Save Consumption Entry</button>
                </form>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
