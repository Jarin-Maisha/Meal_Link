<?php
declare(strict_types=1);

require_once __DIR__ . '/../../includes/auth.php';

$basePath = '../../';
$user = requireRole('customer', $basePath);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Invalid budget submission.');
    redirectTo('customer/budget.php', $basePath);
}

$budgetMonth = trim((string) ($_POST['budget_month'] ?? date('Y-m')));
$monthlyLimit = (float) ($_POST['monthly_limit'] ?? 0);
$alertPct = max(10, min(100, (int) ($_POST['alert_threshold_pct'] ?? 80)));
$notes = trim((string) ($_POST['notes'] ?? ''));

if (!preg_match('/^\d{4}-\d{2}$/', $budgetMonth) || $monthlyLimit <= 0) {
    setFlash('danger', 'Please provide a valid month and positive budget limit.');
    redirectTo('customer/budget.php', $basePath);
}

$pdo = getDB();
$stmt = $pdo->prepare(
    'INSERT INTO budgets (customer_id, budget_month, monthly_limit, alert_threshold_pct, notes)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
       monthly_limit = VALUES(monthly_limit),
       alert_threshold_pct = VALUES(alert_threshold_pct),
       notes = VALUES(notes)'
);
$stmt->execute([$user['id'], $budgetMonth, $monthlyLimit, $alertPct, $notes !== '' ? $notes : null]);

setFlash('success', 'Monthly budget for ' . $budgetMonth . ' saved.');
redirectTo('customer/budget.php?month=' . urlencode($budgetMonth), $basePath);
