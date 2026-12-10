<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('customer', $basePath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid consumption log submission.');
    redirectTo('customer/consumption.php', $basePath);
}

$bookingId = !empty($_POST['booking_id']) ? (int) $_POST['booking_id'] : null;
$consumedDate = trim((string) ($_POST['consumed_date'] ?? date('Y-m-d')));
$mealSlot = (string) ($_POST['meal_slot'] ?? 'lunch');
$mealName = trim((string) ($_POST['meal_name'] ?? ''));
$calories = max(0, min(5000, (int) ($_POST['calories'] ?? 0)));
$portion = (string) ($_POST['portion_consumed'] ?? 'full');
$notes = trim((string) ($_POST['notes'] ?? ''));

$allowedSlots = ['breakfast', 'lunch', 'dinner', 'snack'];
$allowedPortions = ['full', 'three_quarters', 'half', 'skipped'];

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $consumedDate)) {
    $consumedDate = date('Y-m-d');
}
if (!in_array($mealSlot, $allowedSlots, true)) {
    $mealSlot = 'lunch';
}
if (!in_array($portion, $allowedPortions, true)) {
    $portion = 'full';
}

$pdo = getDB();

if ($bookingId !== null) {
    $bkStmt = $pdo->prepare(
        'SELECT mb.id, mb.booking_date, mb.meal_slot, m.item_name, m.calories
         FROM meal_bookings mb
         INNER JOIN menus m ON m.id = mb.menu_id
         WHERE mb.id = ? AND mb.customer_id = ?
         LIMIT 1'
    );
    $bkStmt->execute([$bookingId, $user['id']]);
    $bk = $bkStmt->fetch();
    if ($bk) {
        if ($mealName === '') {
            $mealName = $bk['item_name'];
        }
        if ($calories === 0) {
            $calories = (int) $bk['calories'];
        }
        $mealSlot = $bk['meal_slot'];
        $consumedDate = $bk['booking_date'];
    } else {
        $bookingId = null;
    }
}

if ($mealName === '') {
    setFlash('danger', 'Please enter the meal name.');
    redirectTo('customer/consumption.php', $basePath);
}

try {
    $pdo->beginTransaction();

    $ins = $pdo->prepare(
        'INSERT INTO consumption_logs (customer_id, booking_id, consumed_date, meal_slot, meal_name, calories, portion_consumed, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $user['id'],
        $bookingId,
        $consumedDate,
        $mealSlot,
        $mealName,
        $calories,
        $portion,
        $notes !== '' ? $notes : null,
    ]);

    if ($bookingId !== null) {
        $upd = $pdo->prepare(
            "UPDATE meal_bookings
             SET booking_status = 'consumed', consumed_at = NOW()
             WHERE id = ? AND customer_id = ? AND booking_status IN ('delivered', 'out_for_delivery', 'ready')"
        );
        $upd->execute([$bookingId, $user['id']]);
    }

    $pdo->commit();
    setFlash('success', 'Meal consumption logged for ' . $consumedDate . '.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Unable to log consumption.');
}

redirectTo('customer/consumption.php', $basePath);
