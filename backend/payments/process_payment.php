<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('customer', $basePath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid payment request.');
    redirectTo('customer/payments.php', $basePath);
}

$action = (string) ($_POST['action'] ?? 'settle');
$paymentMethod = (string) ($_POST['payment_method'] ?? 'card');
if (!in_array($paymentMethod, ['card', 'mobile_wallet', 'bank_transfer', 'cash_on_delivery'], true)) {
    $paymentMethod = 'card';
}

$pdo = getDB();

if ($action === 'settle') {
    $paymentId = (int) ($_POST['payment_id'] ?? 0);
    $stmt = $pdo->prepare(
        "UPDATE payments
         SET payment_status = 'paid', payment_method = ?, paid_at = NOW()
         WHERE id = ? AND customer_id = ? AND payment_status = 'pending'"
    );
    $stmt->execute([$paymentMethod, $paymentId, $user['id']]);
    setFlash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Payment completed successfully.' : 'Payment record could not be settled.');
    redirectTo('customer/payments.php', $basePath);
}

// Manual top-up or standalone payment entry
$amount = (float) ($_POST['amount'] ?? 0);
$notes = trim((string) ($_POST['notes'] ?? 'Direct MealLink meal payment'));
if ($amount <= 0) {
    setFlash('danger', 'Please enter a valid payment amount.');
    redirectTo('customer/payments.php', $basePath);
}

$txRef = 'TXN-PAY-' . date('YmdHis') . '-' . random_int(100, 999);
$stmt = $pdo->prepare(
    'INSERT INTO payments (customer_id, amount, payment_method, transaction_ref, payment_status, notes)
     VALUES (?, ?, ?, ?, ?, ?)'
);
$stmt->execute([$user['id'], $amount, $paymentMethod, $txRef, 'paid', $notes !== '' ? $notes : 'Direct payment']);

setFlash('success', 'Payment of ' . formatMoney($amount) . ' recorded (' . $txRef . ').');
redirectTo('customer/payments.php', $basePath);
