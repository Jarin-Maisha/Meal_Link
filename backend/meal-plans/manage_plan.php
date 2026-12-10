<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('restaurant', $basePath);
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null) || $restaurantId <= 0) {
    setFlash('danger', 'Invalid meal plan request.');
    redirectTo('restaurant/meal-plans.php', $basePath);
}

$action = (string) ($_POST['action'] ?? 'create');
$pdo = getDB();

if ($action === 'toggle') {
    $planId = (int) ($_POST['plan_id'] ?? 0);
    $stmt = $pdo->prepare('UPDATE meal_plans SET is_active = NOT is_active WHERE id = ? AND restaurant_id = ?');
    $stmt->execute([$planId, $restaurantId]);
    setFlash('success', 'Meal plan availability updated.');
    redirectTo('restaurant/meal-plans.php', $basePath);
}

$title = trim((string) ($_POST['title'] ?? ''));
$description = trim((string) ($_POST['description'] ?? ''));
$planType = (string) ($_POST['plan_type'] ?? 'weekly');
$mealsPerDay = max(1, min(6, (int) ($_POST['meals_per_day'] ?? 2)));
$durationDays = max(1, min(90, (int) ($_POST['duration_days'] ?? 7)));
$price = (float) ($_POST['price'] ?? 0);
$dietaryTag = trim((string) ($_POST['dietary_tag'] ?? 'Balanced'));

if (!in_array($planType, ['daily', 'weekly', 'monthly'], true)) {
    $planType = 'weekly';
}

if ($title === '' || $price <= 0) {
    setFlash('danger', 'Please provide a valid meal plan title and price.');
    redirectTo('restaurant/meal-plans.php', $basePath);
}

$stmt = $pdo->prepare(
    'INSERT INTO meal_plans (restaurant_id, title, description, plan_type, meals_per_day, duration_days, price, dietary_tag, is_active)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
);
$stmt->execute([
    $restaurantId,
    $title,
    $description,
    $planType,
    $mealsPerDay,
    $durationDays,
    $price,
    $dietaryTag !== '' ? $dietaryTag : 'Balanced',
]);

setFlash('success', 'New meal plan "' . $title . '" published.');
redirectTo('restaurant/meal-plans.php', $basePath);
