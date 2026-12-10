<?php
declare(strict_types=1);

$basePath = resolveBasePath($basePath ?? null);
$extraScripts = $extraScripts ?? [];
?>
<footer class="site-footer">
    <div class="footer-inner">
        <p>&copy; <?= date('Y') ?> <?= e(APP_NAME) ?>. Smart Meal Subscription, Kitchen Prep &amp; Budget Tracking.</p>
        <p class="footer-meta">Powered by Apache, PHP &amp; MySQL (XAMPP)</p>
    </div>
</footer>

<script src="<?= e($basePath) ?>assets/js/main.js"></script>
<?php foreach ($extraScripts as $scriptPath): ?>
<script src="<?= e($basePath . ltrim($scriptPath, '/')) ?>"></script>
<?php endforeach; ?>
</body>
</html>
