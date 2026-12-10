<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole(['restaurant', 'staff'], $basePath);

$defaultRedirect = $user['role'] === 'staff' ? 'staff/meal-tracking.php' : 'restaurant/meal-confirmation.php';
$redirectTarget = trim((string) ($_POST['redirect_to'] ?? $defaultRedirect));
if (!in_array($redirectTarget, ['staff/meal-tracking.php', 'restaurant/meal-confirmation.php'], true)) {
    $redirectTarget = $defaultRedirect;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid tracking update request.');
    redirectTo($redirectTarget, $basePath);
}

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$nextStatus = (string) ($_POST['booking_status'] ?? '');

if ($bookingId <= 0 || !in_array($nextStatus, ['out_for_delivery', 'delivered', 'consumed'], true)) {
    setFlash('danger', 'Invalid tracking state.');
    redirectTo($redirectTarget, $basePath);
}

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$staffId = $user['role'] === 'staff' ? $user['id'] : null;

if ($nextStatus === 'delivered') {
    $sql = 'UPDATE meal_bookings
            SET booking_status = ?, delivered_at = NOW(), assigned_staff_id = COALESCE(assigned_staff_id, ?)
            WHERE id = ?';
} elseif ($nextStatus === 'consumed') {
    $sql = 'UPDATE meal_bookings
            SET booking_status = ?, delivered_at = COALESCE(delivered_at, NOW()), consumed_at = NOW(), assigned_staff_id = COALESCE(assigned_staff_id, ?)
            WHERE id = ?';
} else {
    $sql = 'UPDATE meal_bookings
            SET booking_status = ?, assigned_staff_id = COALESCE(assigned_staff_id, ?)
            WHERE id = ?';
}

$params = [$nextStatus, $staffId, $bookingId];
if ($restaurantId > 0) {
    $sql .= ' AND restaurant_id = ?';
    $params[] = $restaurantId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

setFlash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Meal tracking updated to ' . statusLabel($nextStatus) . '.' : 'Unable to update tracking status.');
redirectTo($redirectTarget, $basePath);
