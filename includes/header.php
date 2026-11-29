<?php
// ============================================================
// ConnectHub – HTML <head> and top-of-page shared markup
// ============================================================
// $pageTitle  – set before including this file
// $extraCss   – optional extra <link> tags
// ============================================================
$pageTitle  = $pageTitle  ?? 'ConnectHub';
$extraCss   = $extraCss   ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> – ConnectHub</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/responsive.css">
    <?= $extraCss ?>
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
