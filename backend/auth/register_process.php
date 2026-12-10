<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('register.php', $basePath);
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid security token. Please try registering again.');
    redirectTo('register.php', $basePath);
}

$fullName = trim((string) ($_POST['full_name'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$confirmPassword = (string) ($_POST['confirm_password'] ?? '');
$role = (string) ($_POST['role'] ?? 'customer');
$phone = trim((string) ($_POST['phone'] ?? ''));
$address = trim((string) ($_POST['address'] ?? ''));
$restaurantName = trim((string) ($_POST['restaurant_name'] ?? ''));
$cuisineType = trim((string) ($_POST['cuisine_type'] ?? 'Healthy & Fresh'));
$staffRestaurantId = isset($_POST['staff_restaurant_id']) ? (int) $_POST['staff_restaurant_id'] : null;

$allowedRoles = ['customer', 'restaurant', 'staff'];
if (!in_array($role, $allowedRoles, true)) {
    $role = 'customer';
}

if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
    setFlash('danger', 'Please provide a valid name, email address, and a password of at least 6 characters.');
    redirectTo('register.php', $basePath);
}

if ($password !== $confirmPassword) {
    setFlash('danger', 'Passwords do not match.');
    redirectTo('register.php', $basePath);
}

if ($role === 'restaurant' && $restaurantName === '') {
    setFlash('danger', 'Please enter your restaurant name.');
    redirectTo('register.php', $basePath);
}

$pdo = getDB();

$checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$checkStmt->execute([$email]);
if ($checkStmt->fetch()) {
    setFlash('warning', 'An account with this email already exists.');
    redirectTo('register.php', $basePath);
}

try {
    $pdo->beginTransaction();

    $linkedRestaurantId = null;
    if ($role === 'restaurant') {
        $restStmt = $pdo->prepare(
            'INSERT INTO restaurants (name, cuisine_type, description, address, phone)
             VALUES (?, ?, ?, ?, ?)'
        );
        $restStmt->execute([
            $restaurantName,
            $cuisineType !== '' ? $cuisineType : 'Healthy & Fresh',
            'Partner restaurant on MealLink.',
            $address !== '' ? $address : 'Local Kitchen',
            $phone,
        ]);
        $linkedRestaurantId = (int) $pdo->lastInsertId();
    } elseif ($role === 'staff' && $staffRestaurantId) {
        $existsStmt = $pdo->prepare('SELECT id FROM restaurants WHERE id = ? LIMIT 1');
        $existsStmt->execute([$staffRestaurantId]);
        if ($existsStmt->fetch()) {
            $linkedRestaurantId = $staffRestaurantId;
        }
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $userStmt = $pdo->prepare(
        'INSERT INTO users (full_name, email, password_hash, role, phone, address, restaurant_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $userStmt->execute([
        $fullName,
        $email,
        $hash,
        $role,
        $phone !== '' ? $phone : null,
        $address !== '' ? $address : null,
        $linkedRestaurantId,
    ]);
    $newUserId = (int) $pdo->lastInsertId();

    if ($role === 'customer') {
        $prefStmt = $pdo->prepare('INSERT INTO customer_preferences (customer_id) VALUES (?)');
        $prefStmt->execute([$newUserId]);

        $budgetStmt = $pdo->prepare(
            'INSERT INTO budgets (customer_id, budget_month, monthly_limit, alert_threshold_pct)
             VALUES (?, ?, 250.00, 80)'
        );
        $budgetStmt->execute([$newUserId, date('Y-m')]);
    }

    $pdo->commit();

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => $newUserId,
        'full_name' => $fullName,
        'email' => $email,
        'role' => $role,
        'restaurant_id' => $linkedRestaurantId,
    ];

    setFlash('success', 'Account created successfully! Welcome to MealLink.');
    redirectTo(roleDashboardPath($role), $basePath);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('danger', 'Could not complete registration. Please try again.');
    redirectTo('register.php', $basePath);
}
