<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Budget Planner';
$isDashboard = true;
$activePage = 'budget';
$extraScripts = ['assets/js/budget.js', 'assets/js/validation.js'];

$selectedMonth = trim((string) ($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $selectedMonth)) {
    $selectedMonth = date('Y-m');
}

$startDate = $selectedMonth . '-01';
$endDate = date('Y-m-t', strtotime($startDate));

$pdo = getDB();
$budgetStmt = $pdo->prepare('SELECT * FROM budgets WHERE customer_id = ? AND budget_month = ? LIMIT 1');
$budgetStmt->execute([$user['id'], $selectedMonth]);
$budget = $budgetStmt->fetch();

$monthlyLimit = $budget ? (float) $budget['monthly_limit'] : 250.00;
$thresholdPct = $budget ? (int) $budget['alert_threshold_pct'] : 80;
$budgetNotes = $budget ? (string) ($budget['notes'] ?? '') : '';

$bookStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(total_price), 0)
     FROM meal_bookings
     WHERE customer_id = ? AND subscription_id IS NULL AND booking_status <> 'cancelled'
       AND booking_date BETWEEN ? AND ?"
);
$bookStmt->execute([$user['id'], $startDate, $endDate]);
$bookingsSpend = (float) $bookStmt->fetchColumn();

$subStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(total_amount), 0)
     FROM customer_subscriptions
     WHERE customer_id = ? AND status <> 'cancelled'
       AND DATE_FORMAT(start_date, '%Y-%m') = ?"
);
$subStmt->execute([$user['id'], $selectedMonth]);
$subsSpend = (float) $subStmt->fetchColumn();

$totalSpent = $bookingsSpend + $subsSpend;
$remaining = $monthlyLimit - $totalSpent;
$usagePct = $monthlyLimit > 0 ? min(100, round(($totalSpent / $monthlyLimit) * 100)) : 0;

$progressClass = 'ml-progress';
if ($totalSpent > $monthlyLimit) {
    $progressClass .= ' is-over';
} elseif ($usagePct >= $thresholdPct) {
    $progressClass .= ' is-warning';
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout" id="budgetDashboardApp">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Food Budget Planner</h1>
                <p class="page-subtitle">Set monthly spending limits, monitor meal costs, and prevent budget overruns.</p>
            </div>
            <form method="GET" action="budget.php" class="inline-form">
                <label for="monthFilter" class="form-label">Month:</label>
                <input type="month" id="monthFilter" name="month" class="form-control" value="<?= e($selectedMonth) ?>">
                <button type="submit" class="btn btn-outline btn-sm">Load</button>
            </form>
        </div>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-label">Monthly Limit</div>
                <div class="kpi-value"><?= e(formatMoney($monthlyLimit)) ?></div>
                <div class="kpi-note">Alert at <?= e($thresholdPct) ?>%</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Total Committed</div>
                <div class="kpi-value"><?= e(formatMoney($totalSpent)) ?></div>
                <div class="kpi-note"><?= e($usagePct) ?>% of monthly limit</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Remaining Balance</div>
                <div class="kpi-value"><?= e(formatMoney($remaining)) ?></div>
                <div class="kpi-note"><?= $remaining >= 0 ? 'Within budget' : 'Over budget' ?></div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Subscriptions vs À La Carte</div>
                <div class="kpi-value"><?= e(formatMoney($subsSpend)) ?></div>
                <div class="kpi-note">+ <?= e(formatMoney($bookingsSpend)) ?> single bookings</div>
            </article>
        </section>

        <?php if ($totalSpent > $monthlyLimit): ?>
            <div class="alert alert-danger" role="alert">
                <span>Budget Alert: You have exceeded your <?= e($selectedMonth) ?> meal budget by <?= e(formatMoney(abs($remaining))) ?>.</span>
            </div>
        <?php elseif ($usagePct >= $thresholdPct): ?>
            <div class="alert alert-warning" role="alert">
                <span>Threshold Notice: You have used <?= e($usagePct) ?>% of your monthly meal budget.</span>
            </div>
        <?php endif; ?>

        <section class="dashboard-grid-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Spending Breakdown Chart</h2>
                </div>
                <div class="form-group">
                    <label class="form-label">Budget Utilization (<?= e($usagePct) ?>%)</label>
                    <progress class="<?= e($progressClass) ?>" value="<?= e($usagePct) ?>" max="100"></progress>
                </div>
                <div class="chart-canvas-wrap">
                    <canvas id="budgetChartCanvas" class="budget-chart-canvas"></canvas>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Update Monthly Budget</h2>
                </div>
                <form action="../backend/budget/save_budget.php" method="POST" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                    <div class="form-group">
                        <label for="budgetMonthInput" class="form-label">Budget Month</label>
                        <input type="month" id="budgetMonthInput" name="budget_month" class="form-control" value="<?= e($selectedMonth) ?>" required>
                        <span class="field-error"></span>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="monthlyLimitInput" class="form-label">Monthly Limit ($)</label>
                            <input type="number" id="monthlyLimitInput" name="monthly_limit" class="form-control" step="0.01" min="10" value="<?= e($monthlyLimit) ?>" required>
                            <span class="field-error"></span>
                        </div>
                        <div class="form-group">
                            <label for="alertThresholdInput" class="form-label">Alert Threshold (%)</label>
                            <input type="number" id="alertThresholdInput" name="alert_threshold_pct" class="form-control" min="10" max="100" value="<?= e($thresholdPct) ?>" required>
                            <span class="field-error"></span>
                        </div>
                    </div>

                    <p class="form-hint" id="budgetPreviewRemaining"></p>

                    <div class="form-group">
                        <label for="budgetNotesInput" class="form-label">Budget Notes</label>
                        <textarea id="budgetNotesInput" name="notes" rows="3" class="form-control" placeholder="Goals or meal cost limits..."><?= e($budgetNotes) ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Save Budget Settings</button>
                </form>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
