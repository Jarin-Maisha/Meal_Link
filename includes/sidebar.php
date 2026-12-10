<?php
declare(strict_types=1);

$basePath = resolveBasePath($basePath ?? null);
$user = currentUser();
$activePage = $activePage ?? 'dashboard';

$menusByRole = [
    'customer' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'customer/dashboard.php'],
        ['key' => 'meal-calendar', 'label' => 'Meal Calendar', 'href' => 'customer/meal-calendar.php'],
        ['key' => 'meal-plans', 'label' => 'Meal Plans', 'href' => 'customer/meal-plans.php'],
        ['key' => 'budget', 'label' => 'Budget Planner', 'href' => 'customer/budget.php'],
        ['key' => 'payments', 'label' => 'Payments', 'href' => 'customer/payments.php'],
        ['key' => 'consumption', 'label' => 'Consumption Log', 'href' => 'customer/consumption.php'],
        ['key' => 'preferences', 'label' => 'Preferences', 'href' => 'customer/preferences.php'],
        ['key' => 'feedback', 'label' => 'Feedback', 'href' => 'customer/feedback.php'],
    ],
    'restaurant' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'restaurant/dashboard.php'],
        ['key' => 'meal-plans', 'label' => 'Meal Plans', 'href' => 'restaurant/meal-plans.php'],
        ['key' => 'menus', 'label' => 'Menus', 'href' => 'restaurant/menus.php'],
        ['key' => 'bookings', 'label' => 'Bookings', 'href' => 'restaurant/bookings.php'],
        ['key' => 'food-preparation', 'label' => 'Food Preparation', 'href' => 'restaurant/food-preparation.php'],
        ['key' => 'meal-confirmation', 'label' => 'Meal Confirmation', 'href' => 'restaurant/meal-confirmation.php'],
        ['key' => 'feedback-management', 'label' => 'Feedback', 'href' => 'restaurant/feedback-management.php'],
    ],
    'staff' => [
        ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'staff/dashboard.php'],
        ['key' => 'preparation-list', 'label' => 'Preparation List', 'href' => 'staff/preparation-list.php'],
        ['key' => 'meal-tracking', 'label' => 'Meal Tracking', 'href' => 'staff/meal-tracking.php'],
    ],
];

$roleItems = $user !== null ? ($menusByRole[$user['role']] ?? []) : [];
?>
<aside class="app-sidebar" id="appSidebar" aria-label="Portal Sidebar">
    <div class="sidebar-header">
        <p class="sidebar-role-title"><?= e(ucfirst($user['role'] ?? 'portal')) ?> Portal</p>
        <p class="sidebar-user-email"><?= e($user['email'] ?? '') ?></p>
    </div>

    <ul class="sidebar-menu">
        <?php foreach ($roleItems as $item): ?>
            <li>
                <a href="<?= e($basePath . $item['href']) ?>"
                   class="sidebar-link<?= $activePage === $item['key'] ? ' active' : '' ?>">
                    <span class="sidebar-dot"></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="sidebar-footer">
        <a href="<?= e($basePath) ?>logout.php" class="sidebar-link sidebar-logout">
            <span class="sidebar-dot"></span>
            <span>Sign Out</span>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
