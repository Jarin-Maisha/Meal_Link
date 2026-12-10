<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('customer', $basePath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid preferences submission.');
    redirectTo('customer/preferences.php', $basePath);
}

$dietary = (string) ($_POST['dietary_preference'] ?? 'none');
$allergies = trim((string) ($_POST['allergies'] ?? ''));
$spice = (string) ($_POST['spice_level'] ?? 'medium');
$window = trim((string) ($_POST['preferred_delivery_window'] ?? '12:00 PM - 01:00 PM'));
$avoid = trim((string) ($_POST['avoid_ingredients'] ?? ''));
$calorieTarget = max(1000, min(5000, (int) ($_POST['calorie_target'] ?? 2000)));

$allowedDiets = ['none', 'vegetarian', 'vegan', 'halal', 'keto', 'high_protein', 'low_carb'];
$allowedSpice = ['mild', 'medium', 'spicy'];

if (!in_array($dietary, $allowedDiets, true)) {
    $dietary = 'none';
}
if (!in_array($spice, $allowedSpice, true)) {
    $spice = 'medium';
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'INSERT INTO customer_preferences
     (customer_id, dietary_preference, allergies, spice_level, preferred_delivery_window, avoid_ingredients, calorie_target)
     VALUES (?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
       dietary_preference = VALUES(dietary_preference),
       allergies = VALUES(allergies),
       spice_level = VALUES(spice_level),
       preferred_delivery_window = VALUES(preferred_delivery_window),
       avoid_ingredients = VALUES(avoid_ingredients),
       calorie_target = VALUES(calorie_target)'
);
$stmt->execute([
    $user['id'],
    $dietary,
    $allergies,
    $spice,
    $window !== '' ? $window : '12:00 PM - 01:00 PM',
    $avoid,
    $calorieTarget,
]);

setFlash('success', 'Your dietary preferences have been saved.');
redirectTo('customer/preferences.php', $basePath);
