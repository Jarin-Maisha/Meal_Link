<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Meal Feedback';
$isDashboard = true;
$activePage = 'feedback';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();

$restaurants = $pdo->query('SELECT id, name FROM restaurants WHERE is_active = 1 ORDER BY name ASC')->fetchAll();

$bookingsStmt = $pdo->prepare(
    'SELECT mb.id, mb.booking_date, m.item_name, r.name AS restaurant_name
     FROM meal_bookings mb
     INNER JOIN menus m ON m.id = mb.menu_id
     INNER JOIN restaurants r ON r.id = mb.restaurant_id
     WHERE mb.customer_id = ?
     ORDER BY mb.booking_date DESC
     LIMIT 15'
);
$bookingsStmt->execute([$user['id']]);
$myBookings = $bookingsStmt->fetchAll();

$fbStmt = $pdo->prepare(
    'SELECT f.*, r.name AS restaurant_name
     FROM feedback f
     INNER JOIN restaurants r ON r.id = f.restaurant_id
     WHERE f.customer_id = ?
     ORDER BY f.created_at DESC'
);
$fbStmt->execute([$user['id']]);
$feedbackList = $fbStmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Feedback &amp; Reviews</h1>
                <p class="page-subtitle">Rate your meals and view responses from partner restaurants.</p>
            </div>
        </div>

        <section class="dashboard-grid-sidebar">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">My Submitted Reviews</h2>
                </div>
                <?php if (empty($feedbackList)): ?>
                    <p class="text-muted">No feedback submitted yet.</p>
                <?php else: ?>
                    <?php foreach ($feedbackList as $fb): ?>
                        <article class="feedback-item">
                            <div class="feedback-meta">
                                <div>
                                    <strong><?= e($fb['restaurant_name']) ?></strong>
                                    <span class="badge badge-info"><?= e(statusLabel($fb['category'])) ?></span>
                                </div>
                                <div>
                                    <span class="rating-stars"><?= e($fb['rating']) ?> / 5 ★</span>
                                    <span class="badge <?= e(statusBadgeClass($fb['status'])) ?>"><?= e(ucfirst($fb['status'])) ?></span>
                                </div>
                            </div>
                            <p><?= e($fb['comment']) ?></p>
                            <p class="form-hint">Submitted on <?= e(substr((string) $fb['created_at'], 0, 16)) ?></p>
                            <?php if (!empty($fb['restaurant_reply'])): ?>
                                <div class="feedback-reply-box">
                                    <strong>Restaurant Reply:</strong> <?= e($fb['restaurant_reply']) ?>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Submit Feedback</h2>
                </div>
                <form action="../backend/feedback/submit_feedback.php" method="POST" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                    <div class="form-group">
                        <label for="fbRestaurant" class="form-label">Restaurant</label>
                        <select id="fbRestaurant" name="restaurant_id" class="form-control" required>
                            <?php foreach ($restaurants as $r): ?>
                                <option value="<?= e($r['id']) ?>"><?= e($r['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="fbBooking" class="form-label">Related Meal Booking (Optional)</label>
                        <select id="fbBooking" name="booking_id" class="form-control">
                            <option value="">General restaurant feedback</option>
                            <?php foreach ($myBookings as $bk): ?>
                                <option value="<?= e($bk['id']) ?>">
                                    <?= e($bk['booking_date']) ?> — <?= e($bk['item_name']) ?> (<?= e($bk['restaurant_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="fbRating" class="form-label">Rating (1-5)</label>
                            <select id="fbRating" name="rating" class="form-control" required>
                                <option value="5" selected>5 — Excellent</option>
                                <option value="4">4 — Good</option>
                                <option value="3">3 — Average</option>
                                <option value="2">2 — Needs Improvement</option>
                                <option value="1">1 — Poor</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="fbCategory" class="form-label">Category</label>
                            <select id="fbCategory" name="category" class="form-control">
                                <option value="food_quality">Food Quality</option>
                                <option value="delivery">Delivery</option>
                                <option value="packaging">Packaging</option>
                                <option value="value">Value</option>
                                <option value="service">Service</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fbComment" class="form-label">Your Review</label>
                        <textarea id="fbComment" name="comment" rows="4" class="form-control" placeholder="Share what you liked or what could be improved..." minlength="5" required></textarea>
                        <span class="field-error"></span>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Submit Review</button>
                </form>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
