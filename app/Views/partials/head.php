<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($pageTitle ?? 'Home') . ' · ' . app_name()) ?></title>
    <?php if (!empty($metaDescription)): ?>
        <meta name="description" content="<?= e($metaDescription) ?>">
    <?php endif; ?>
    <?php if (!empty($noindex)): ?>
        <meta name="robots" content="noindex,nofollow,noarchive">
    <?php endif; ?>
    <meta name="csrf-token" content="<?= e(\App\Core\Csrf::token()) ?>">
    <meta property="og:title" content="<?= e(($pageTitle ?? '') . ' · ' . app_name()) ?>">
    <meta property="og:type" content="website">
    <link rel="stylesheet" href="<?= asset('css/main.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/print.css') ?>" media="print">
</head>
<body class="<?= e($bodyClass ?? 'layout-public') ?>">
