<?php
if (!isset($page) || $page !== 'install') {
    http_response_code(404);
    exit;
}

$apk = 'downloads/retailhubph.apk';
$installBackUrl ??= $isCashierPortal ? 'cashier.php?page=sales' : 'index.php?page=dashboard';
$installBackLabel ??= $isCashierPortal ? 'Back to My sales' : 'Back to Overview';
?>
<section class="mobile-install" aria-labelledby="install-title">
    <a class="button button-quiet install-back" href="<?= e($installBackUrl) ?>"><span aria-hidden="true">←</span> <?= e($installBackLabel) ?></a>
    <header class="install-heading">
        <h1 id="install-title">Install RetailHubPh</h1>
        <p>Use your existing RetailHubPh account on your phone.</p>
    </header>
    <div class="install-platforms">
        <section class="panel install-platform install-platform-android" aria-labelledby="install-android">
            <h2 id="install-android">Android</h2>
            <?php if (is_file(__DIR__ . '/' . $apk)): ?>
                <ol class="install-steps">
                    <li>Download the APK and open it to install RetailHubPh.</li>
                    <li>Open RetailHubPh and enter your store’s HTTPS address.</li>
                    <li>Open the site and sign in with your account.</li>
                </ol>
                <a class="button button-primary install-download" href="<?= e($apk) ?>" download>Download Android APK</a>
            <?php else: ?>
                <p>The Android APK is currently unavailable.</p>
            <?php endif; ?>
        </section>
        <section class="panel install-platform install-platform-ios" aria-labelledby="install-ios">
            <h2 id="install-ios">iPhone and iPad</h2>
            <ol class="install-steps">
                <li>Open your RetailHubPh site in Safari.</li>
                <li>Tap <strong>Share</strong>, then <strong>Add to Home Screen</strong>.</li>
                <li>Enable <strong>Open as Web App</strong> if offered, then tap <strong>Add</strong>.</li>
                <li>Open RetailHubPh from your Home Screen and sign in.</li>
            </ol>
        </section>
    </div>
</section>
