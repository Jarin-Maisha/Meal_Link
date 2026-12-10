<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn() || currentUser()['role'] !== 'customer') {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user = currentUser();
$month = trim((string) ($_GET['month'] ?? date('Y-m')));
if (!preg_match('/^\d{4}-\d{2}$/', $month)) {
    $month = date('Y-m');
}

$startDate = $month . '-01';
$endDate = date('Y-m-t', strtotime($startDate));

$pdo = getDB();

$budgetStmt = $pdo->prepare('SELECT monthly_limit, alert_threshold_pct FROM budgets WHERE customer_id = ? AND budget_month = ? LIMIT 1');
$budgetStmt->execute([$user['id'], $month]);
$budget = $budgetStmt->fetch();

$monthlyLimit = $budget ? (float) $budget['monthly_limit'] : 250.00;
$thresholdPct = $budget ? (int) $budget['alert_threshold_pct'] : 80;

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
$subStmt->execute([$user['id'], $month]);
$subsSpend = (float) $subStmt->fetchColumn();

$totalSpent = round($bookingsSpend + $subsSpend, 2);
$remaining = round($monthlyLimit - $totalSpent, 2);

echo json_encode([
    'month' => $month,
    'monthly_limit' => $monthlyLimit,
    'alert_threshold_pct' => $thresholdPct,
    'bookings_spend' => $bookingsSpend,
    'subscriptions_spend' => $subsSpend,
    'total_spent' => $totalSpent,
    'remaining' => $remaining,
]);
