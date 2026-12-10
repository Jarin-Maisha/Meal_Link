<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('customer', $basePath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid subscription request.');
    redirectTo('customer/meal-plans.php', $basePath);
}

$action = (string) ($_POST['action'] ?? 'subscribe');
$pdo = getDB();

if ($action === 'update_status') {
    $subscriptionId = (int) ($_POST['subscription_id'] ?? 0);
    $newStatus = (string) ($_POST['status'] ?? '');
    if (!in_array($newStatus, ['active', 'paused', 'cancelled'], true)) {
        setFlash('danger', 'Invalid subscription status.');
        redirectTo('customer/meal-plans.php', $basePath);
    }
    $stmt = $pdo->prepare('UPDATE customer_subscriptions SET status = ? WHERE id = ? AND customer_id = ?');
    $stmt->execute([$newStatus, $subscriptionId, $user['id']]);
    setFlash('success', 'Subscription updated to ' . $newStatus . '.');
    redirectTo('customer/meal-plans.php', $basePath);
}

$planId = (int) ($_POST['meal_plan_id'] ?? 0);
$startDate = trim((string) ($_POST['start_date'] ?? date('Y-m-d')));
$paymentMethod = (string) ($_POST['payment_method'] ?? 'card');

if ($planId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    setFlash('danger', 'Please select a valid meal plan and start date.');
    redirectTo('customer/meal-plans.php', $basePath);
}

if (!in_array($paymentMethod, ['card', 'mobile_wallet', 'bank_transfer', 'cash_on_delivery'], true)) {
    $paymentMethod = 'card';
}

$planStmt = $pdo->prepare('SELECT id, title, duration_days, price FROM meal_plans WHERE id = ? AND is_active = 1 LIMIT 1');
$planStmt->execute([$planId]);
$plan = $planStmt->fetch();

if (!$plan) {
    setFlash('danger', 'Meal plan not found.');
    redirectTo('customer/meal-plans.php', $basePath);
}

$endDate = date('Y-m-d', strtotime($startDate . ' +' . max(0, ((int) $plan['duration_days'] - 1)) . ' days'));

try {
    $pdo->beginTransaction();

    $subStmt = $pdo->prepare(
        'INSERT INTO customer_subscriptions (customer_id, meal_plan_id, start_date, end_date, total_amount, status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $subStmt->execute([
        $user['id'],
        (int) $plan['id'],
        $startDate,
        $endDate,
        (float) $plan['price'],
        'active',
    ]);
    $subId = (int) $pdo->lastInsertId();

    $txRef = 'TXN-SUB-' . date('YmdHis') . '-' . $subId;
    $payStmt = $pdo->prepare(
        'INSERT INTO payments (customer_id, subscription_id, amount, payment_method, transaction_ref, payment_status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $payStmt->execute([
        $user['id'],
        $subId,
        (float) $plan['price'],
        $paymentMethod,
        $txRef,
        'paid',
        'Subscription: ' . $plan['title'],
    ]);

    $pdo->commit();
    setFlash('success', 'Subscribed to "' . $plan['title'] . '" starting ' . $startDate . '!');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Failed to activate meal plan subscription.');
}

redirectTo('customer/meal-plans.php', $basePath);
