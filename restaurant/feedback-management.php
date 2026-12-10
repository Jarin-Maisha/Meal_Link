<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('restaurant', $basePath);
$pageTitle = 'Feedback Management';
$isDashboard = true;
$activePage = 'feedback-management';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$stmt = $pdo->prepare(
    'SELECT f.*, u.full_name AS customer_name, m.item_name
     FROM feedback f
     INNER JOIN users u ON u.id = f.customer_id
     LEFT JOIN meal_bookings mb ON mb.id = f.booking_id
     LEFT JOIN menus m ON m.id = mb.menu_id
     WHERE f.restaurant_id = ?
     ORDER BY FIELD(f.status, "open", "reviewed", "resolved"), f.created_at DESC'
);
$stmt->execute([$restaurantId]);
$reviews = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Feedback Management</h1>
                <p class="page-subtitle">Read customer reviews, respond promptly, and resolve service issues.</p>
            </div>
        </div>

        <section class="card">
            <div class="card-header">
                <h2 class="card-title">Customer Reviews</h2>
            </div>

            <?php if (empty($reviews)): ?>
                <p class="text-muted">No customer feedback received yet.</p>
            <?php else: ?>
                <?php foreach ($reviews as $rev): ?>
                    <article class="feedback-item">
                        <div class="feedback-meta">
                            <div>
                                <strong><?= e($rev['customer_name']) ?></strong>
                                <?php if (!empty($rev['item_name'])): ?>
                                    <span class="text-muted"> · <?= e($rev['item_name']) ?></span>
                                <?php endif; ?>
                                <span class="badge badge-info"><?= e(statusLabel($rev['category'])) ?></span>
                            </div>
                            <div>
                                <span class="rating-stars"><?= e($rev['rating']) ?> / 5 ★</span>
                                <span class="badge <?= e(statusBadgeClass($rev['status'])) ?>"><?= e(ucfirst($rev['status'])) ?></span>
                            </div>
                        </div>

                        <p><?= e($rev['comment']) ?></p>

                        <?php if (!empty($rev['restaurant_reply'])): ?>
                            <div class="feedback-reply-box">
                                <strong>Your Reply:</strong> <?= e($rev['restaurant_reply']) ?>
                            </div>
                        <?php endif; ?>

                        <form action="../backend/feedback/reply_feedback.php" method="POST" data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                            <input type="hidden" name="feedback_id" value="<?= e($rev['id']) ?>">

                            <div class="form-grid">
                                <div class="form-group">
                                    <label class="form-label">Response Message</label>
                                    <input type="text" name="restaurant_reply" class="form-control" value="<?= e($rev['restaurant_reply'] ?? '') ?>" placeholder="Write a polite response..." required>
                                    <span class="field-error"></span>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Ticket Status</label>
                                    <div class="inline-form">
                                        <select name="status" class="form-control">
                                            <option value="reviewed"<?= $rev['status'] === 'reviewed' ? ' selected' : '' ?>>Reviewed</option>
                                            <option value="resolved"<?= $rev['status'] === 'resolved' ? ' selected' : '' ?>>Resolved</option>
                                            <option value="open"<?= $rev['status'] === 'open' ? ' selected' : '' ?>>Open</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Send Reply</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
