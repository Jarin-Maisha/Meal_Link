<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('customer', $basePath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('customer/meal-calendar.php', $basePath);
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid security token.');
    redirectTo('customer/meal-calendar.php', $basePath);
}

$menuId = (int) ($_POST['menu_id'] ?? 0);
$bookingDate = trim((string) ($_POST['booking_date'] ?? ''));
$mealSlot = (string) ($_POST['meal_slot'] ?? 'lunch');
$quantity = max(1, min(10, (int) ($_POST['quantity'] ?? 1)));
$instructions = trim((string) ($_POST['special_instructions'] ?? ''));
$payNow = !empty($_POST['pay_now']);
$paymentMethod = (string) ($_POST['payment_method'] ?? 'card');

$allowedSlots = ['breakfast', 'lunch', 'dinner', 'snack'];
$allowedMethods = ['card', 'mobile_wallet', 'bank_transfer', 'cash_on_delivery'];

if ($menuId <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $bookingDate) || !in_array($mealSlot, $allowedSlots, true)) {
    setFlash('danger', 'Please select a valid menu item, booking date, and meal slot.');
    redirectTo('customer/meal-calendar.php', $basePath);
}

if (!in_array($paymentMethod, $allowedMethods, true)) {
    $paymentMethod = 'card';
}

$pdo = getDB();
$menuStmt = $pdo->prepare('SELECT id, restaurant_id, item_name, price FROM menus WHERE id = ? AND is_available = 1 LIMIT 1');
$menuStmt->execute([$menuId]);
$menu = $menuStmt->fetch();

if (!$menu) {
    setFlash('danger', 'Selected menu item is unavailable.');
    redirectTo('customer/meal-calendar.php', $basePath);
}

$unitPrice = (float) $menu['price'];
$totalPrice = round($unitPrice * $quantity, 2);

try {
    $pdo->beginTransaction();

    $insertStmt = $pdo->prepare(
        'INSERT INTO meal_bookings
         (customer_id, restaurant_id, menu_id, booking_date, meal_slot, quantity, unit_price, total_price, special_instructions, booking_status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insertStmt->execute([
        $user['id'],
        (int) $menu['restaurant_id'],
        (int) $menu['id'],
        $bookingDate,
        $mealSlot,
        $quantity,
        $unitPrice,
        $totalPrice,
        $instructions !== '' ? $instructions : null,
        'pending',
    ]);
    $bookingId = (int) $pdo->lastInsertId();

    $txRef = 'TXN-ML-' . date('YmdHis') . '-' . $bookingId;
    $payStatus = $payNow ? 'paid' : 'pending';
    $payStmt = $pdo->prepare(
        'INSERT INTO payments (customer_id, booking_id, amount, payment_method, transaction_ref, payment_status, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $payStmt->execute([
        $user['id'],
        $bookingId,
        $totalPrice,
        $paymentMethod,
        $txRef,
        $payStatus,
        'Meal booking: ' . $menu['item_name'] . ' (' . $bookingDate . ')',
    ]);

    $pdo->commit();
    setFlash('success', 'Meal booked for ' . $bookingDate . ' (' . ucfirst($mealSlot) . ').');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Unable to create booking. Please try again.');
}

redirectTo('customer/meal-calendar.php', $basePath);
