<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('customer', $basePath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid feedback submission.');
    redirectTo('customer/feedback.php', $basePath);
}

$restaurantId = (int) ($_POST['restaurant_id'] ?? 0);
$bookingId = !empty($_POST['booking_id']) ? (int) $_POST['booking_id'] : null;
$rating = max(1, min(5, (int) ($_POST['rating'] ?? 5)));
$category = (string) ($_POST['category'] ?? 'food_quality');
$comment = trim((string) ($_POST['comment'] ?? ''));

$allowedCategories = ['food_quality', 'delivery', 'packaging', 'value', 'service'];
if (!in_array($category, $allowedCategories, true)) {
    $category = 'food_quality';
}

if ($restaurantId <= 0 || $comment === '') {
    setFlash('danger', 'Please select a restaurant and write your feedback.');
    redirectTo('customer/feedback.php', $basePath);
}

$pdo = getDB();
if ($bookingId !== null) {
    $chk = $pdo->prepare('SELECT restaurant_id FROM meal_bookings WHERE id = ? AND customer_id = ? LIMIT 1');
    $chk->execute([$bookingId, $user['id']]);
    $row = $chk->fetch();
    if ($row) {
        $restaurantId = (int) $row['restaurant_id'];
    } else {
        $bookingId = null;
    }
}

$stmt = $pdo->prepare(
    'INSERT INTO feedback (customer_id, restaurant_id, booking_id, rating, category, comment, status)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $user['id'],
    $restaurantId,
    $bookingId,
    $rating,
    $category,
    $comment,
    'open',
]);

setFlash('success', 'Thank you! Your feedback has been submitted.');
redirectTo('customer/feedback.php', $basePath);
