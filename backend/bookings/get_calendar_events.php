<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');

if (!isLoggedIn() || currentUser()['role'] !== 'customer') {
    http_response_code(401);
    echo json_encode(['events' => [], 'error' => 'Unauthorized']);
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
$stmt = $pdo->prepare(
    'SELECT mb.id, mb.booking_date, mb.meal_slot, mb.quantity, mb.total_price, mb.booking_status,
            m.item_name, r.name AS restaurant_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN restaurants r ON r.id = mb.restaurant_id
     WHERE mb.customer_id = ? AND mb.booking_date BETWEEN ? AND ?
     ORDER BY mb.booking_date ASC, FIELD(mb.meal_slot, "breakfast", "lunch", "dinner", "snack")'
);
$stmt->execute([$user['id'], $startDate, $endDate]);

echo json_encode([
    'month' => $month,
    'events' => $stmt->fetchAll(),
]);
