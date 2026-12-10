<?php
declare(strict_types=1);

$basePath = resolveBasePath($basePath ?? null);
$pageTitle = $pageTitle ?? APP_NAME;
$isDashboard = $isDashboard ?? false;
$bodyClass = $isDashboard ? 'app-body dashboard-body' : 'app-body public-body';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/dashboard.css">
    <link rel="stylesheet" href="<?= e($basePath) ?>assets/css/responsive.css">
</head>
<body class="<?= e($bodyClass) ?>" data-base-path="<?= e($basePath) ?>">
<?php
$flash = getFlash();
if ($flash !== null):
?>
<div class="flash-container" id="flashContainer">
    <div class="alert alert-<?= e($flash['type']) ?>" role="alert">
        <span><?= e($flash['message']) ?></span>
        <button type="button" class="alert-close" data-dismiss="alert" aria-label="Close notification">&times;</button>
    </div>
</div>
<?php endif; ?>
