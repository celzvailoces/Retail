<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/customer-accounts.php';

header('Cache-Control: no-store, private');
$notice = $_SESSION['customer_notice'] ?? null;
unset($_SESSION['customer_notice']);
$account = null;
$purchases = [];
$setupError = false;
$showRegistration = ($_GET['mode'] ?? '') === 'register';
$returnPath = 'customer.php';

try {
    $pdo = db();
    ensure_schema($pdo);
    if (isset($_SESSION['customer_portal'])) {
        $identity = $_SESSION['customer_portal'];
        $statement = $pdo->prepare(
            'SELECT a.customer_id, a.email, a.password_hash, c.name
             FROM customer_accounts a JOIN customers c ON c.id=a.customer_id WHERE a.customer_id=?'
        );
        $statement->execute([$identity['id']]);
        $account = $statement->fetch() ?: null;
        if (!$account || !hash_equals($identity['version'], hash('sha256', $account['password_hash']))) {
            unset($_SESSION['customer_portal']);
            $account = null;
        }
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $action = (string)($_POST['action'] ?? '');
        if ($action === 'login') {
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $statement = $pdo->prepare('SELECT customer_id, password_hash FROM customer_accounts WHERE email=?');
            $statement->execute([$email]);
            $login = $statement->fetch();
            if ($login && valid_customer_password($password) && password_verify($password, $login['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['customer_portal'] = [
                    'id' => (int)$login['customer_id'],
                    'version' => hash('sha256', $login['password_hash']),
                ];
            } else {
                $_SESSION['customer_notice'] = ['error', 'Email or password is incorrect.'];
            }
        } elseif ($action === 'register' && !$account) {
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            try {
                if ($password !== (string)($_POST['confirm_password'] ?? '')) {
                    throw new DomainException('The passwords must match.');
                }
                register_customer_account($pdo, $name, $email, $password);
                $_SESSION['customer_notice'] = ['success', 'Your account is ready. Sign in with your email and password.'];
            } catch (DomainException $exception) {
                $_SESSION['customer_notice'] = ['error', $exception->getMessage()];
                $returnPath .= '?mode=register';
            }
        } elseif ($action === 'logout') {
            unset($_SESSION['customer_portal']);
            session_regenerate_id(true);
        } elseif ($action === 'change_password' && $account) {
            $current = (string)($_POST['current_password'] ?? '');
            $new = (string)($_POST['new_password'] ?? '');
            if (!valid_customer_password($current) || !password_verify($current, $account['password_hash']) ||
                !valid_customer_password($new)) {
                $_SESSION['customer_notice'] = ['error', 'Check your current password and use 8 to 72 bytes for the new password.'];
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);
                $statement = $pdo->prepare('UPDATE customer_accounts SET password_hash=? WHERE customer_id=? AND password_hash=?');
                $statement->execute([$hash, $account['customer_id'], $account['password_hash']]);
                if ($statement->rowCount() === 1) {
                    session_regenerate_id(true);
                    $_SESSION['customer_portal']['version'] = hash('sha256', $hash);
                    $_SESSION['customer_notice'] = ['success', 'Password updated.'];
                }
            }
        } else {
            http_response_code(403);
            exit('Sign in to your customer account to continue.');
        }
        header('Location: ' . $returnPath, true, 303);
        exit;
    }

    if ($account) {
        $statement = $pdo->prepare(
            'SELECT receipt_number, total, payment_method, created_at FROM sales
             WHERE customer_id=? ORDER BY created_at DESC, id DESC LIMIT 100'
        );
        $statement->execute([$account['customer_id']]);
        $purchases = $statement->fetchAll();
    }
} catch (PDOException | RuntimeException $exception) {
    error_log((string)$exception);
    http_response_code(503);
    $setupError = true;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Customer Portal · RetailHubPh</title>
    <link rel="icon" type="image/png" sizes="96x96" href="img/favicon.png">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body class="app-page">
<main class="page-content<?= !$account && !$setupError ? ' customer-auth' : '' ?>">
    <div class="page-heading">
        <div>
            <a class="brand" href="index.php"><img src="img/logoicon.png" alt="" class="brand-img-icon">RetailHubPh</a>
            <h1>Customer Portal</h1>
        </div>
        <?php if ($account && !$setupError): ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <button class="button button-quiet" name="action" value="logout">Sign out</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if ($notice): ?>
        <p class="notice <?= e($notice[0]) ?>" role="status"><?= e($notice[1]) ?></p>
    <?php endif; ?>
    <?php if ($setupError): ?>
        <p class="notice error">The Customer Portal is temporarily unavailable.</p>
    <?php elseif (!$account): ?>
        <div class="customer-auth-card">
            <section class="panel form-panel">
                <?php if ($showRegistration): ?>
                    <div class="panel-heading"><h2>Create an account</h2></div>
                    <form method="post" class="stack-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <label>Full name<input name="name" maxlength="150" autocomplete="name" required></label>
                        <label>Email address<input type="email" name="email" maxlength="190" autocomplete="username" required></label>
                        <label>Password<input type="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                        <label>Confirm password<input type="password" name="confirm_password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                        <button class="button button-primary" name="action" value="register">Create account</button>
                    </form>
                    <p class="auth-switch">Already have an account? <a href="customer.php">Sign in</a></p>
                <?php else: ?>
                    <div class="panel-heading"><div><h2>Sign in</h2><p>Use your customer email and password.</p></div></div>
                    <form method="post" class="stack-form">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <label>Email address<input type="email" name="email" maxlength="190" autocomplete="username" required></label>
                        <label>Password<input type="password" name="password" autocomplete="current-password" required></label>
                        <button class="button button-primary" name="action" value="login">Sign in</button>
                    </form>
                    <p class="auth-switch">New customer? <a href="customer.php?mode=register">Create an account</a></p>
                    <p class="muted">Forgot your password? Ask the store to reset it.</p>
                <?php endif; ?>
            </section>
        </div>
    <?php else: ?>
        <p>Signed in as <strong><?= e($account['name']) ?></strong> (<?= e($account['email']) ?>)</p>
        <section class="panel table-panel">
            <div class="table-toolbar"><h2>My purchases</h2><span class="result-count">Latest 100 transactions</span></div>
            <div class="table-wrap"><table>
                <thead><tr><th>RECEIPT</th><th>DATE</th><th>PAYMENT</th><th>TOTAL</th></tr></thead>
                <tbody>
                <?php if (!$purchases): ?><tr><td colspan="4" class="empty-cell">No purchases linked to your account yet.</td></tr><?php endif; ?>
                <?php foreach ($purchases as $purchase): ?>
                    <tr>
                        <td><?= e($purchase['receipt_number']) ?></td>
                        <td><?= e($purchase['created_at']) ?></td>
                        <td><?= e(ucfirst(str_replace('_', ' ', $purchase['payment_method']))) ?></td>
                        <td><?= money($purchase['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </section>
        <div class="profile-grid">
            <section class="panel form-panel">
                <div class="panel-heading"><h2>Change password</h2></div>
                <form method="post" class="stack-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>
                    <label>New password<input type="password" name="new_password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
                    <button class="button button-primary" name="action" value="change_password">Update password</button>
                </form>
            </section>
        </div>
    <?php endif; ?>
</main>
</body>
</html>
