<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Payments & Invoices';
$isDashboard = true;
$activePage = 'payments';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();

$paymentsStmt = $pdo->prepare(
    'SELECT * FROM payments WHERE customer_id = ? ORDER BY paid_at DESC, id DESC'
);
$paymentsStmt->execute([$user['id']]);
$payments = $paymentsStmt->fetchAll();

$totalPaid = 0.0;
$totalPending = 0.0;
foreach ($payments as $p) {
    if ($p['payment_status'] === 'paid') {
        $totalPaid += (float) $p['amount'];
    } elseif ($p['payment_status'] === 'pending') {
        $totalPending += (float) $p['amount'];
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Payments</h1>
                <p class="page-subtitle">Settle pending meal invoices, record direct payments, and review receipts.</p>
            </div>
        </div>

        <section class="kpi-grid">
            <article class="kpi-card">
                <div class="kpi-label">Total Paid</div>
                <div class="kpi-value"><?= e(formatMoney($totalPaid)) ?></div>
                <div class="kpi-note">Completed transactions</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Pending Balance</div>
                <div class="kpi-value"><?= e(formatMoney($totalPending)) ?></div>
                <div class="kpi-note">Awaiting settlement</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Transactions</div>
                <div class="kpi-value"><?= e(count($payments)) ?></div>
                <div class="kpi-note">Total payment entries</div>
            </article>
            <article class="kpi-card">
                <div class="kpi-label">Account Status</div>
                <div class="kpi-value"><?= $totalPending > 0 ? 'Due' : 'Clear' ?></div>
                <div class="kpi-note">Billing summary</div>
            </article>
        </section>

        <section class="dashboard-grid-sidebar">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Payment History</h2>
                    <input type="search" class="form-control" placeholder="Search transactions..." data-table-filter="paymentsTable">
                </div>
                <?php if (empty($payments)): ?>
                    <p class="text-muted">No payment transactions recorded yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table" id="paymentsTable">
                            <thead>
                                <tr>
                                    <th>Ref</th>
                                    <th>Date</th>
                                    <th>Method</th>
                                    <th>Description</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $pay): ?>
                                    <tr>
                                        <td><strong><?= e($pay['transaction_ref']) ?></strong></td>
                                        <td><?= e(substr((string) $pay['paid_at'], 0, 16)) ?></td>
                                        <td><?= e(statusLabel($pay['payment_method'])) ?></td>
                                        <td><?= e($pay['notes'] ?? 'MealLink Payment') ?></td>
                                        <td><?= e(formatMoney($pay['amount'])) ?></td>
                                        <td>
                                            <span class="badge <?= e(statusBadgeClass($pay['payment_status'])) ?>">
                                                <?= e(statusLabel($pay['payment_status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($pay['payment_status'] === 'pending'): ?>
                                                <form action="../backend/payments/process_payment.php" method="POST" class="inline-form">
                                                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                    <input type="hidden" name="action" value="settle">
                                                    <input type="hidden" name="payment_id" value="<?= e($pay['id']) ?>">
                                                    <input type="hidden" name="payment_method" value="card">
                                                    <button type="submit" class="btn btn-primary btn-sm">Pay Now</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">Paid</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Record Direct Payment</h2>
                </div>
                <form action="../backend/payments/process_payment.php" method="POST" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="direct">

                    <div class="form-group">
                        <label for="payAmount" class="form-label">Amount ($)</label>
                        <input type="number" id="payAmount" name="amount" class="form-control" step="0.01" min="1" placeholder="25.00" required>
                        <span class="field-error"></span>
                    </div>

                    <div class="form-group">
                        <label for="payMethod" class="form-label">Payment Method</label>
                        <select id="payMethod" name="payment_method" class="form-control" required>
                            <option value="card">Credit / Debit Card</option>
                            <option value="mobile_wallet">Mobile Wallet</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="cash_on_delivery">Cash on Delivery</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="payNotes" class="form-label">Payment Note</label>
                        <input type="text" id="payNotes" name="notes" class="form-control" placeholder="e.g. Monthly wallet top-up">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Submit Payment</button>
                </form>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
