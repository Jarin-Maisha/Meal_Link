<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole(['restaurant', 'staff'], $basePath);

$defaultRedirect = $user['role'] === 'staff' ? 'staff/preparation-list.php' : 'restaurant/food-preparation.php';
$redirectTarget = trim((string) ($_POST['redirect_to'] ?? $defaultRedirect));
if (!in_array($redirectTarget, ['restaurant/food-preparation.php', 'restaurant/meal-confirmation.php', 'staff/preparation-list.php'], true)) {
    $redirectTarget = $defaultRedirect;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid preparation update request.');
    redirectTo($redirectTarget, $basePath);
}

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$nextStatus = (string) ($_POST['booking_status'] ?? '');
$assignedStaffId = !empty($_POST['assigned_staff_id']) ? (int) $_POST['assigned_staff_id'] : null;

$allowedStatuses = ['confirmed', 'preparing', 'ready'];
if ($bookingId <= 0 || !in_array($nextStatus, $allowedStatuses, true)) {
    setFlash('danger', 'Invalid preparation status.');
    redirectTo($redirectTarget, $basePath);
}

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

if ($user['role'] === 'staff' && $assignedStaffId === null) {
    $assignedStaffId = $user['id'];
}

if ($nextStatus === 'ready') {
    $sql = 'UPDATE meal_bookings
            SET booking_status = ?, prepared_at = NOW(), assigned_staff_id = COALESCE(?, assigned_staff_id)
            WHERE id = ?';
} elseif ($nextStatus === 'confirmed') {
    $sql = 'UPDATE meal_bookings
            SET booking_status = ?, confirmed_at = COALESCE(confirmed_at, NOW()), assigned_staff_id = COALESCE(?, assigned_staff_id)
            WHERE id = ?';
} else {
    $sql = 'UPDATE meal_bookings
            SET booking_status = ?, assigned_staff_id = COALESCE(?, assigned_staff_id)
            WHERE id = ?';
}

$params = [$nextStatus, $assignedStaffId, $bookingId];
if ($restaurantId > 0) {
    $sql .= ' AND restaurant_id = ?';
    $params[] = $restaurantId;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

setFlash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Preparation status updated to ' . statusLabel($nextStatus) . '.' : 'No changes made.');
redirectTo($redirectTarget, $basePath);
