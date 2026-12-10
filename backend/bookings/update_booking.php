<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole(['customer', 'restaurant'], $basePath);

$fallback = $user['role'] === 'restaurant' ? 'restaurant/bookings.php' : 'customer/meal-calendar.php';
$redirectTarget = trim((string) ($_POST['redirect_to'] ?? $fallback));
if (!in_array($redirectTarget, ['customer/meal-calendar.php', 'customer/dashboard.php', 'restaurant/bookings.php', 'restaurant/meal-confirmation.php'], true)) {
    $redirectTarget = $fallback;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid booking action request.');
    redirectTo($redirectTarget, $basePath);
}

$bookingId = (int) ($_POST['booking_id'] ?? 0);
$newStatus = (string) ($_POST['booking_status'] ?? '');

$pdo = getDB();

if ($user['role'] === 'customer') {
    if ($newStatus !== 'cancelled') {
        setFlash('danger', 'Customers can only cancel bookings.');
        redirectTo($redirectTarget, $basePath);
    }
    $stmt = $pdo->prepare(
        "UPDATE meal_bookings
         SET booking_status = 'cancelled'
         WHERE id = ? AND customer_id = ? AND booking_status IN ('pending', 'confirmed')"
    );
    $stmt->execute([$bookingId, $user['id']]);
    if ($stmt->rowCount() > 0) {
        $payVoid = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE booking_id = ? AND payment_status = 'pending'");
        $payVoid->execute([$bookingId]);
    }
    setFlash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Booking cancelled.' : 'Only pending or confirmed bookings can be cancelled.');
    redirectTo($redirectTarget, $basePath);
}

// Restaurant role: confirm or cancel bookings belonging to their restaurant
$restaurantId = (int) ($user['restaurant_id'] ?? 0);
if (!in_array($newStatus, ['confirmed', 'cancelled'], true) || $restaurantId <= 0) {
    setFlash('danger', 'Invalid status update.');
    redirectTo($redirectTarget, $basePath);
}

if ($newStatus === 'confirmed') {
    $stmt = $pdo->prepare(
        "UPDATE meal_bookings
         SET booking_status = 'confirmed', confirmed_at = NOW()
         WHERE id = ? AND restaurant_id = ? AND booking_status = 'pending'"
    );
} else {
    $stmt = $pdo->prepare(
        "UPDATE meal_bookings
         SET booking_status = 'cancelled'
         WHERE id = ? AND restaurant_id = ? AND booking_status IN ('pending', 'confirmed')"
    );
}

$stmt->execute([$bookingId, $restaurantId]);
if ($stmt->rowCount() > 0 && $newStatus === 'cancelled') {
    $payVoid = $pdo->prepare("UPDATE payments SET payment_status = 'failed' WHERE booking_id = ? AND payment_status = 'pending'");
    $payVoid->execute([$bookingId]);
}
setFlash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Booking marked as ' . $newStatus . '.' : 'Booking could not be updated.');
redirectTo($redirectTarget, $basePath);
