<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('restaurant', $basePath);
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null) || $restaurantId <= 0) {
    setFlash('danger', 'Invalid feedback reply request.');
    redirectTo('restaurant/feedback-management.php', $basePath);
}

$feedbackId = (int) ($_POST['feedback_id'] ?? 0);
$reply = trim((string) ($_POST['restaurant_reply'] ?? ''));
$status = (string) ($_POST['status'] ?? 'resolved');

if (!in_array($status, ['open', 'reviewed', 'resolved'], true)) {
    $status = 'reviewed';
}

if ($feedbackId <= 0 || $reply === '') {
    setFlash('danger', 'Please enter a response before saving.');
    redirectTo('restaurant/feedback-management.php', $basePath);
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'UPDATE feedback
     SET restaurant_reply = ?, status = ?, replied_at = NOW()
     WHERE id = ? AND restaurant_id = ?'
);
$stmt->execute([$reply, $status, $feedbackId, $restaurantId]);

setFlash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Reply saved and feedback updated.' : 'Feedback item not found.');
redirectTo('restaurant/feedback-management.php', $basePath);
