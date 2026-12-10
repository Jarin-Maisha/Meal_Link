<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('restaurant', $basePath);
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null) || $restaurantId <= 0) {
    setFlash('danger', 'Invalid menu request.');
    redirectTo('restaurant/menus.php', $basePath);
}

$action = (string) ($_POST['action'] ?? 'create');
$pdo = getDB();

if ($action === 'toggle') {
    $menuId = (int) ($_POST['menu_id'] ?? 0);
    $stmt = $pdo->prepare('UPDATE menus SET is_available = NOT is_available WHERE id = ? AND restaurant_id = ?');
    $stmt->execute([$menuId, $restaurantId]);
    setFlash('success', 'Menu item availability updated.');
    redirectTo('restaurant/menus.php', $basePath);
}

$itemName = trim((string) ($_POST['item_name'] ?? ''));
$mealSlot = (string) ($_POST['meal_slot'] ?? 'lunch');
$description = trim((string) ($_POST['description'] ?? ''));
$calories = max(50, min(3000, (int) ($_POST['calories'] ?? 500)));
$price = (float) ($_POST['price'] ?? 0);
$dietaryTags = trim((string) ($_POST['dietary_tags'] ?? 'Balanced'));
$allergens = trim((string) ($_POST['allergens'] ?? 'None'));
$availableDay = (string) ($_POST['available_day'] ?? 'all');

$allowedSlots = ['breakfast', 'lunch', 'dinner', 'snack'];
$allowedDays = ['all', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

if (!in_array($mealSlot, $allowedSlots, true)) {
    $mealSlot = 'lunch';
}
if (!in_array($availableDay, $allowedDays, true)) {
    $availableDay = 'all';
}

if ($itemName === '' || $price <= 0) {
    setFlash('danger', 'Item name and positive price are required.');
    redirectTo('restaurant/menus.php', $basePath);
}

$stmt = $pdo->prepare(
    'INSERT INTO menus (restaurant_id, item_name, meal_slot, description, calories, price, dietary_tags, allergens, available_day, is_available)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)'
);
$stmt->execute([
    $restaurantId,
    $itemName,
    $mealSlot,
    $description,
    $calories,
    $price,
    $dietaryTags !== '' ? $dietaryTags : 'Balanced',
    $allergens !== '' ? $allergens : 'None',
    $availableDay,
]);

setFlash('success', 'Menu item "' . $itemName . '" added.');
redirectTo('restaurant/menus.php', $basePath);
