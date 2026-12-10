<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$basePath = '';
$pageTitle = 'Smart Meal Planning & Restaurant Coordination';
$isDashboard = false;

$user = currentUser();

// Load a few live counts & active plans safely for the landing showcase
$stats = ['restaurants' => 2, 'plans' => 4, 'menus' => 8];
$featuredPlans = [];
try {
    $pdo = getDB();
    $stats['restaurants'] = (int) $pdo->query('SELECT COUNT(*) FROM restaurants WHERE is_active = 1')->fetchColumn();
    $stats['plans'] = (int) $pdo->query('SELECT COUNT(*) FROM meal_plans WHERE is_active = 1')->fetchColumn();
    $stats['menus'] = (int) $pdo->query('SELECT COUNT(*) FROM menus WHERE is_available = 1')->fetchColumn();

    $stmt = $pdo->query(
        'SELECT mp.title, mp.plan_type, mp.meals_per_day, mp.duration_days, mp.price, mp.dietary_tag, r.name AS restaurant_name
         FROM meal_plans mp
         INNER JOIN restaurants r ON r.id = mp.restaurant_id
         WHERE mp.is_active = 1
         ORDER BY mp.id ASC
         LIMIT 3'
    );
    $featuredPlans = $stmt->fetchAll();
} catch (Throwable $e) {
    // Landing page still renders cleanly before database import
}

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
?>

<main>
    <section class="hero-section">
        <div class="container hero-grid">
            <div>
                <span class="hero-badge">Unified Meal Subscription &amp; Kitchen Ops</span>
                <h1 class="hero-title">Plan Daily Meals, Control Your Budget, and Link Every Kitchen Step.</h1>
                <p class="hero-subtitle">
                    MealLink connects customers, partner restaurants, and preparation staff in one modular platform—from calendar meal scheduling and monthly budget tracking to kitchen prep and delivery confirmation.
                </p>
                <div class="hero-actions">
                    <?php if ($user !== null): ?>
                        <a href="<?= e(roleDashboardPath($user['role'])) ?>" class="btn btn-primary btn-lg">Go to My Portal</a>
                    <?php else: ?>
                        <a href="register.php" class="btn btn-primary btn-lg">Create Free Account</a>
                        <a href="login.php" class="btn btn-outline btn-lg">Sign In</a>
                    <?php endif; ?>
                </div>
                <div class="hero-metrics">
                    <div class="hero-metric-item">
                        <strong><?= e($stats['restaurants']) ?>+</strong>
                        <span>Partner Kitchens</span>
                    </div>
                    <div class="hero-metric-item">
                        <strong><?= e($stats['plans']) ?>+</strong>
                        <span>Flexible Meal Plans</span>
                    </div>
                    <div class="hero-metric-item">
                        <strong><?= e($stats['menus']) ?>+</strong>
                        <span>Curated Daily Dishes</span>
                    </div>
                </div>
            </div>
            <div>
                <img src="assets/images/hero-meals.svg" alt="MealLink meal calendar and nutrition dashboard illustration">
            </div>
        </div>
    </section>

    <section class="section-block" id="features">
        <div class="container">
            <div class="section-header">
                <h2>Everything Needed for Seamless Daily Dining</h2>
                <p class="text-muted">Built for clarity across customers, restaurants, and kitchen/delivery teams.</p>
            </div>

            <div class="feature-grid">
                <article class="feature-card">
                    <div class="feature-icon">01</div>
                    <h3>Interactive Meal Calendar</h3>
                    <p class="text-muted">Schedule breakfast, lunch, dinner, or snacks on an intuitive monthly calendar and inspect daily status updates.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">02</div>
                    <h3>Budget &amp; Payment Tracking</h3>
                    <p class="text-muted">Set monthly food spending limits with threshold alerts, live spend charts, and clear payment transaction logs.</p>
                </article>
                <article class="feature-card">
                    <div class="feature-icon">03</div>
                    <h3>Kitchen Prep &amp; Delivery Sync</h3>
                    <p class="text-muted">Restaurants confirm orders and manage prep queues while staff update live delivery and handoff milestones.</p>
                </article>
            </div>
        </div>
    </section>

    <?php if (!empty($featuredPlans)): ?>
        <section class="section-block">
            <div class="container">
                <div class="section-header">
                    <h2>Popular Meal Plans</h2>
                    <p class="text-muted">Ready-to-subscribe daily, weekly, and monthly meal bundles from verified kitchens.</p>
                </div>
                <div class="plan-grid">
                    <?php foreach ($featuredPlans as $plan): ?>
                        <article class="plan-card">
                            <div>
                                <span class="badge badge-info"><?= e(ucfirst($plan['plan_type'])) ?></span>
                                <span class="badge badge-success"><?= e($plan['dietary_tag']) ?></span>
                                <h3><?= e($plan['title']) ?></h3>
                                <p class="text-muted"><?= e($plan['restaurant_name']) ?></p>
                                <ul class="plan-meta-list">
                                    <li><?= e($plan['meals_per_day']) ?> meals per day</li>
                                    <li><?= e($plan['duration_days']) ?> days duration</li>
                                </ul>
                            </div>
                            <div>
                                <div class="plan-price"><?= e(formatMoney($plan['price'])) ?></div>
                                <a href="<?= $user ? e(roleDashboardPath($user['role'])) : 'register.php' ?>" class="btn btn-primary btn-block">Explore Plan</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="section-block" id="roles">
        <div class="container">
            <div class="section-header">
                <h2>Three Dedicated Portals</h2>
                <p class="text-muted">Role-based access keeps every workflow focused and fast.</p>
            </div>

            <div class="role-grid">
                <article class="role-card">
                    <h3>Customer Portal</h3>
                    <ul>
                        <li>Monthly meal calendar &amp; instant bookings</li>
                        <li>Meal plan subscriptions &amp; payments</li>
                        <li>Budget planner, consumption &amp; dietary profile</li>
                        <li>Restaurant ratings &amp; feedback</li>
                    </ul>
                    <a href="login.php" class="btn btn-outline btn-sm">Customer Login</a>
                </article>
                <article class="role-card">
                    <h3>Restaurant Portal</h3>
                    <ul>
                        <li>Publish meal plans &amp; daily menus</li>
                        <li>Review &amp; confirm customer bookings</li>
                        <li>Coordinate food preparation &amp; handoffs</li>
                        <li>Respond to customer feedback</li>
                    </ul>
                    <a href="login.php" class="btn btn-outline btn-sm">Restaurant Login</a>
                </article>
                <article class="role-card">
                    <h3>Staff Portal</h3>
                    <ul>
                        <li>Daily kitchen preparation checklist</li>
                        <li>Update preparation &amp; readiness states</li>
                        <li>Track out-for-delivery &amp; delivered meals</li>
                        <li>Confirm final meal handoff</li>
                    </ul>
                    <a href="login.php" class="btn btn-outline btn-sm">Staff Login</a>
                </article>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
