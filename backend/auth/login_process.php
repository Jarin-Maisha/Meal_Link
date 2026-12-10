<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirectTo('login.php', $basePath);
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid security token. Please try signing in again.');
    redirectTo('login.php', $basePath);
}

$email = trim((string) ($_POST['email'] ?? ''));
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    setFlash('danger', 'Email and password are required.');
    redirectTo('login.php', $basePath);
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'SELECT id, full_name, email, password_hash, role, restaurant_id, status
     FROM users
     WHERE email = ?
     LIMIT 1'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password_hash'])) {
    setFlash('danger', 'Invalid email or password.');
    redirectTo('login.php', $basePath);
}

if ($user['status'] !== 'active') {
    setFlash('danger', 'Your account is currently inactive.');
    redirectTo('login.php', $basePath);
}

session_regenerate_id(true);
$_SESSION['user'] = [
    'id' => (int) $user['id'],
    'full_name' => $user['full_name'],
    'email' => $user['email'],
    'role' => $user['role'],
    'restaurant_id' => $user['restaurant_id'] !== null ? (int) $user['restaurant_id'] : null,
];

setFlash('success', 'Welcome back, ' . $user['full_name'] . '!');
redirectTo(roleDashboardPath($user['role']), $basePath);
