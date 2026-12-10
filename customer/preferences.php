<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('customer', $basePath);
$pageTitle = 'Dietary Preferences';
$isDashboard = true;
$activePage = 'preferences';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();
$stmt = $pdo->prepare('SELECT * FROM customer_preferences WHERE customer_id = ? LIMIT 1');
$stmt->execute([$user['id']]);
$prefs = $stmt->fetch() ?: [
    'dietary_preference' => 'none',
    'allergies' => '',
    'spice_level' => 'medium',
    'preferred_delivery_window' => '12:00 PM - 01:00 PM',
    'avoid_ingredients' => '',
    'calorie_target' => 2000,
];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Dietary Preferences</h1>
                <p class="page-subtitle">Personalize your meal nutrition target, allergies, spice tolerance, and delivery window.</p>
            </div>
        </div>

        <section class="dashboard-grid-2">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Update Preference Profile</h2>
                </div>
                <form action="../backend/preferences/save_preferences.php" method="POST" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="dietSelect" class="form-label">Dietary Style</label>
                            <select id="dietSelect" name="dietary_preference" class="form-control">
                                <?php
                                $diets = [
                                    'none' => 'No Restriction',
                                    'vegetarian' => 'Vegetarian',
                                    'vegan' => 'Vegan',
                                    'halal' => 'Halal',
                                    'keto' => 'Keto',
                                    'high_protein' => 'High Protein',
                                    'low_carb' => 'Low Carb',
                                ];
                                foreach ($diets as $val => $label):
                                ?>
                                    <option value="<?= e($val) ?>"<?= $prefs['dietary_preference'] === $val ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="spiceSelect" class="form-label">Spice Level</label>
                            <select id="spiceSelect" name="spice_level" class="form-control">
                                <?php foreach (['mild' => 'Mild', 'medium' => 'Medium', 'spicy' => 'Spicy'] as $val => $label): ?>
                                    <option value="<?= e($val) ?>"<?= $prefs['spice_level'] === $val ? ' selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="calorieTargetInput" class="form-label">Daily Calorie Target (kcal)</label>
                            <input type="number" id="calorieTargetInput" name="calorie_target" class="form-control" min="1000" max="5000" value="<?= e($prefs['calorie_target']) ?>" required>
                            <span class="field-error"></span>
                        </div>

                        <div class="form-group">
                            <label for="deliveryWindowInput" class="form-label">Preferred Delivery Window</label>
                            <input type="text" id="deliveryWindowInput" name="preferred_delivery_window" class="form-control" value="<?= e($prefs['preferred_delivery_window']) ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="allergiesInput" class="form-label">Food Allergies</label>
                        <input type="text" id="allergiesInput" name="allergies" class="form-control" value="<?= e($prefs['allergies']) ?>" placeholder="e.g. Peanuts, Shellfish, Dairy">
                    </div>

                    <div class="form-group">
                        <label for="avoidInput" class="form-label">Ingredients to Avoid</label>
                        <input type="text" id="avoidInput" name="avoid_ingredients" class="form-control" value="<?= e($prefs['avoid_ingredients']) ?>" placeholder="e.g. Cilantro, Refined Sugar">
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Save Preferences</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Current Kitchen Summary</h2>
                </div>
                <p class="text-muted">Partner kitchens and staff reference this summary before preparing your booked meals.</p>
                <ul class="plan-meta-list">
                    <li><strong>Diet Style:</strong> <?= e(statusLabel($prefs['dietary_preference'])) ?></li>
                    <li><strong>Spice Tolerance:</strong> <?= e(ucfirst($prefs['spice_level'])) ?></li>
                    <li><strong>Daily Calorie Goal:</strong> <?= e($prefs['calorie_target']) ?> kcal</li>
                    <li><strong>Delivery Window:</strong> <?= e($prefs['preferred_delivery_window']) ?></li>
                    <li><strong>Allergies:</strong> <?= e($prefs['allergies'] !== '' ? $prefs['allergies'] : 'None listed') ?></li>
                    <li><strong>Avoid Ingredients:</strong> <?= e($prefs['avoid_ingredients'] !== '' ? $prefs['avoid_ingredients'] : 'None listed') ?></li>
                </ul>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
