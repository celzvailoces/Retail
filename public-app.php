<?php
if (!isset($portalPath)) {
    http_response_code(404);
    exit;
}
$page = 'install';
$installBackUrl = 'index.php';
$installBackLabel = 'Back to homepage';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="apple-mobile-web-app-title" content="RetailHubPh">
    <title>Get the App · RetailHubPh</title>
    <link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>">
    <?php require __DIR__ . '/mobile-head.php'; ?>
</head>
<body class="app-page">
<main class="page-content public-install">
    <div class="public-install-brand">
        <a class="brand" href="index.php">
            <img src="img/logoicon.png" alt="" class="brand-img-icon">
            <img src="img/logotext.png" alt="RetailHubPh home" class="brand-img-text">
        </a>
    </div>
    <?php require __DIR__ . '/mobile-install.php'; ?>
</main>
</body>
</html>
