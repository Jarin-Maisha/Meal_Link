<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$basePath = '../';
$user = requireRole('restaurant', $basePath);
$pageTitle = 'Manage Menus';
$isDashboard = true;
$activePage = 'menus';
$extraScripts = ['assets/js/validation.js'];

$pdo = getDB();
$restaurantId = (int) ($user['restaurant_id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM menus WHERE restaurant_id = ? ORDER BY meal_slot ASC, item_name ASC');
$stmt->execute([$restaurantId]);
$menus = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<div class="dashboard-layout">
    <?php require_once __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="dashboard-main">
        <div class="page-header">
            <div>
                <h1 class="page-title">Daily Menus</h1>
                <p class="page-subtitle">Add dishes, nutrition metadata, allergens, and control availability.</p>
            </div>
        </div>

        <section class="dashboard-grid-sidebar">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Menu Catalog</h2>
                    <input type="search" class="form-control" placeholder="Filter menu items..." data-table-filter="restaurantMenusTable">
                </div>
                <?php if (empty($menus)): ?>
                    <p class="text-muted">No menu items added yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table" id="restaurantMenusTable">
                            <thead>
                                <tr>
                                    <th>Dish</th>
                                    <th>Slot</th>
                                    <th>Calories</th>
                                    <th>Price</th>
                                    <th>Tags / Allergens</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($menus as $item): ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($item['item_name']) ?></strong>
                                            <div class="form-hint"><?= e($item['description']) ?></div>
                                        </td>
                                        <td><?= e(ucfirst($item['meal_slot'])) ?></td>
                                        <td><?= e($item['calories']) ?> kcal</td>
                                        <td><?= e(formatMoney($item['price'])) ?></td>
                                        <td>
                                            <div><?= e($item['dietary_tags']) ?></div>
                                            <div class="form-hint">Allergens: <?= e($item['allergens']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge <?= $item['is_available'] ? 'badge-success' : 'badge-warning' ?>">
                                                <?= $item['is_available'] ? 'Available' : 'Paused' ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form action="../backend/meal-plans/manage_menu.php" method="POST" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                                                <input type="hidden" name="action" value="toggle">
                                                <input type="hidden" name="menu_id" value="<?= e($item['id']) ?>">
                                                <button type="submit" class="btn btn-secondary btn-sm">
                                                    <?= $item['is_available'] ? 'Pause' : 'Enable' ?>
                                                </button>
                                            </form>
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
                    <h2 class="card-title">Add Menu Item</h2>
                </div>
                <form action="../backend/meal-plans/manage_menu.php" method="POST" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="action" value="create">

                    <div class="form-group">
                        <label for="dishName" class="form-label">Dish Name</label>
                        <input type="text" id="dishName" name="item_name" class="form-control" placeholder="e.g. Herb Grilled Salmon Bowl" required>
                        <span class="field-error"></span>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="dishSlot" class="form-label">Meal Slot</label>
                            <select id="dishSlot" name="meal_slot" class="form-control">
                                <option value="breakfast">Breakfast</option>
                                <option value="lunch" selected>Lunch</option>
                                <option value="dinner">Dinner</option>
                                <option value="snack">Snack</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="dishPrice" class="form-label">Price ($)</label>
                            <input type="number" id="dishPrice" name="price" class="form-control" step="0.01" min="0.50" placeholder="12.50" required>
                            <span class="field-error"></span>
                        </div>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="dishCalories" class="form-label">Calories (kcal)</label>
                            <input type="number" id="dishCalories" name="calories" class="form-control" min="50" max="2500" value="520" required>
                        </div>
                        <div class="form-group">
                            <label for="dishDay" class="form-label">Available Day</label>
                            <select id="dishDay" name="available_day" class="form-control">
                                <option value="all">Every Day</option>
                                <option value="monday">Monday</option>
                                <option value="tuesday">Tuesday</option>
                                <option value="wednesday">Wednesday</option>
                                <option value="thursday">Thursday</option>
                                <option value="friday">Friday</option>
                                <option value="saturday">Saturday</option>
                                <option value="sunday">Sunday</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="dishTags" class="form-label">Dietary Tags</label>
                        <input type="text" id="dishTags" name="dietary_tags" class="form-control" value="Balanced, Fresh">
                    </div>

                    <div class="form-group">
                        <label for="dishAllergens" class="form-label">Allergens</label>
                        <input type="text" id="dishAllergens" name="allergens" class="form-control" value="None">
                    </div>

                    <div class="form-group">
                        <label for="dishDesc" class="form-label">Description</label>
                        <textarea id="dishDesc" name="description" rows="2" class="form-control" placeholder="Ingredients and preparation highlights..."></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">Add Dish to Menu</button>
                </form>
            </div>
        </section>
    </main>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
