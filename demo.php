<?php
declare(strict_types=1);

function demo_uses_database(): bool
{
    return !getenv('RETAIL_DEMO_LOG_DIR') && (string)ini_get('open_basedir') !== '';
}

function demo_database(): PDO
{
    require_once __DIR__ . '/config.php';
    $pdo = db();
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS demo_registrations (
            id CHAR(64) PRIMARY KEY,
            name VARCHAR(200) NOT NULL,
            email VARCHAR(254) NOT NULL,
            registered_at VARCHAR(32) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    return $pdo;
}

function demo_log_path(bool $createDirectory): ?string
{
    $root = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($root === false || empty($_SERVER['DOCUMENT_ROOT'])) {
        throw new RuntimeException('Missing web root.');
    }

    $directory = getenv('RETAIL_DEMO_LOG_DIR') ?: dirname($root) . DIRECTORY_SEPARATOR . 'retailhubph-demo';
    $parent = realpath(dirname($directory));
    $prefix = rtrim(str_replace('\\', '/', $root), '/') . '/';
    $outsideWebRoot = static function (string $path) use ($prefix): bool {
        return !str_starts_with(strtolower(rtrim(str_replace('\\', '/', $path), '/') . '/'), strtolower($prefix));
    };
    if ($parent === false || !$outsideWebRoot($parent . DIRECTORY_SEPARATOR . basename($directory))) {
        throw new RuntimeException('Demo log needs a private directory beside the web root.');
    }
    if (!is_dir($directory) && !$createDirectory) {
        return null;
    }
    if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
        throw new RuntimeException('Cannot create the demo log directory.');
    }
    $resolved = realpath($directory);
    if ($resolved === false || !$outsideWebRoot($resolved)) {
        throw new RuntimeException('Demo log directory is inside the web root.');
    }
    return $resolved . DIRECTORY_SEPARATOR . 'demo.text';
}

function demo_record_guest(string $name, string $email): void
{
    if (demo_uses_database()) {
        $statement = demo_database()->prepare('INSERT INTO demo_registrations (id, name, email, registered_at) VALUES (?, ?, ?, ?)');
        $statement->execute([bin2hex(random_bytes(32)), $name, $email, gmdate(DATE_ATOM)]);
        return;
    }
    $file = demo_log_path(true);
    $entry = json_encode([
        'name' => $name,
        'email' => $email,
        'registered_at' => gmdate(DATE_ATOM),
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    demo_with_log_lock($file, LOCK_EX, static function () use ($file, $entry): void {
        if (@file_put_contents($file, $entry, FILE_APPEND) !== strlen($entry)) {
            throw new RuntimeException('Cannot save the demo registration.');
        }
    });
}

function demo_with_log_lock(string $file, int $mode, callable $operation): mixed
{
    $lockPath = $file . '.lock';
    $lock = is_link($lockPath) ? false : @fopen($lockPath, 'c');
    if ($lock === false) {
        throw new RuntimeException('Cannot open the demo log lock.');
    }
    try {
        if (!flock($lock, $mode) || is_link($file)) {
            throw new RuntimeException('Cannot lock the demo visitor log.');
        }
        return $operation();
    } finally {
        fclose($lock);
    }
}

function demo_read_lines(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }
    $lines = @file($file);
    if ($lines === false) {
        throw new RuntimeException('Cannot read the demo visitor log.');
    }
    return $lines;
}

function demo_remove_guest(string $key): bool
{
    if (!preg_match('/\A[a-f0-9]{64}\z/', $key)) {
        return false;
    }
    if (demo_uses_database()) {
        $statement = demo_database()->prepare('DELETE FROM demo_registrations WHERE id=?');
        $statement->execute([$key]);
        return $statement->rowCount() === 1;
    }
    $file = demo_log_path(false);
    if ($file === null) {
        return false;
    }
    return demo_with_log_lock($file, LOCK_EX, static function () use ($file, $key): bool {
        $lines = demo_read_lines($file);
        foreach ($lines as $index => $line) {
            if (hash('sha256', $line) !== $key) {
                continue;
            }
            unset($lines[$index]);
            $contents = implode('', $lines);
            $temporary = @tempnam(dirname($file), 'demo-');
            if ($temporary === false) {
                throw new RuntimeException('Cannot prepare the updated demo log.');
            }
            try {
                if (realpath(dirname($temporary)) !== realpath(dirname($file)) ||
                    @file_put_contents($temporary, $contents) !== strlen($contents) ||
                    !@rename($temporary, $file)) {
                    throw new RuntimeException('Cannot update the demo visitor log.');
                }
            } finally {
                if (is_file($temporary)) {
                    @unlink($temporary);
                }
            }
            return true;
        }
        return false;
    });
}

function demo_guest_entries(): array
{
    if (demo_uses_database()) {
        return demo_database()->query(
            'SELECT id AS `key`, name, email, registered_at FROM demo_registrations ORDER BY registered_at, id'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    $file = demo_log_path(false);
    if ($file === null || (!is_link($file) && !file_exists($file))) {
        return [];
    }
    $entries = [];
    foreach (demo_with_log_lock($file, LOCK_SH, static fn(): array => demo_read_lines($file)) as $line) {
        $entry = json_decode($line, true);
        if (is_string($entry['name'] ?? null) && is_string($entry['email'] ?? null) &&
            is_string($entry['registered_at'] ?? null)) {
            $entry['key'] = hash('sha256', $line);
            $entries[] = $entry;
        }
    }
    return $entries;
}

if (($demoRender ?? '') === 'homepage') {
    ?>
    <dialog id="guest-demo-popup" aria-label="RetailHubPh guest demo">
        <iframe src="demo.php?embed=1" title="Guest demo registration"></iframe>
    </dialog>
    <style>
        #guest-demo-popup {
            position: fixed; inset: 0; width: min(450px, calc(100% - 24px)); max-height: 90vh;
            margin: auto; padding: 0; border: 1px solid #dbe4e9; border-radius: 14px;
            background: white; overflow: auto; box-shadow: 0 18px 50px #142d4926;
        }
        #guest-demo-popup::backdrop { background: #142d4999; }
        #guest-demo-popup iframe { display: block; width: 100%; height: 365px; max-height: 84vh; border: 0; }
    </style>
    <script>
        (() => {
            const popup = document.getElementById('guest-demo-popup');
            if (typeof popup.showModal !== 'function') return;
            const demoFrame = popup.querySelector('iframe');
            window.addEventListener('message', (event) => {
                if (event.origin === window.location.origin && event.source === demoFrame.contentWindow &&
                    event.data === 'retailhub-close-demo' && popup.open) {
                    popup.close();
                }
            });
            popup.addEventListener('click', (event) => {
                if (event.target === popup) popup.close();
            });
            document.getElementById('open-guest-demo').addEventListener('click', (event) => {
                event.preventDefault();
                if (!popup.open) popup.showModal();
            });
            popup.showModal();
        })();
    </script>
    <?php
    return;
}

if (($demoRender ?? '') === 'visitors') {
    if (($page ?? '') !== 'demovisitors' || empty($isAdmin) || (current_user()['role'] ?? '') !== 'admin') {
        http_response_code(404);
        return;
    }

$logError = false;
try {
    $visitors = demo_guest_entries();
} catch (RuntimeException $exception) {
    error_log('RetailHubPh demo: ' . $exception->getMessage());
    $logError = true;
}
?>
<div class="page-heading">
    <div><h1>Demo visitors</h1><p>Guests who registered to enter the RetailHubPh demo.</p></div>
    <?php if (!$logError && $visitors): ?>
        <a class="button button-quiet" href="demo.php?mode=visitors&amp;download=1">Download demo.text</a>
    <?php endif; ?>
</div>
<?php if ($logError): ?>
    <p class="notice error" role="alert">The demo visitor log could not be opened.</p>
<?php else: ?>
    <section class="panel table-panel">
        <div class="table-wrap"><table>
            <thead><tr><th scope="col">FULL NAME</th><th scope="col">EMAIL</th><th scope="col">REGISTERED (PHILIPPINE TIME)</th><th scope="col">ACTION</th></tr></thead>
            <tbody>
            <?php if (!$visitors): ?><tr><td colspan="4" class="empty-cell">No demo registrations yet.</td></tr><?php endif; ?>
            <?php foreach (array_reverse($visitors) as $visitor): ?>
                <?php
                $displayTime = $visitor['registered_at'];
                try {
                    $displayTime = (new DateTimeImmutable($displayTime))
                        ->setTimezone(new DateTimeZone('Asia/Manila'))->format('M j, Y · g:i:s A');
                } catch (Exception) {
                    // Display the saved text for older timestamps that cannot be parsed.
                }
                ?>
                <tr>
                    <td><?= e($visitor['name']) ?></td>
                    <td><?php if (filter_var($visitor['email'], FILTER_VALIDATE_EMAIL)): ?>
                        <a class="text-link" href="mailto:<?= e(str_replace('%40', '@', rawurlencode($visitor['email']))) ?>"><?= e($visitor['email']) ?></a>
                    <?php else: ?><?= e($visitor['email']) ?><?php endif; ?></td>
                    <td><time datetime="<?= e($visitor['registered_at']) ?>"><?= e($displayTime) ?></time></td>
                    <td>
                        <form method="post" action="demo.php?mode=visitors" onsubmit="return confirm('Remove this demo registration?');">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="visitor_key" value="<?= e($visitor['key']) ?>">
                            <button class="button button-quiet" name="action" value="remove_demo_visitor">Remove</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
<?php endif; ?>
<?php
    return;
}

if (($_GET['mode'] ?? '') === 'visitors') {
    require_once __DIR__ . '/config.php';
    require_admin();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET' && ($_GET['download'] ?? '') === '1') {
        try {
            $entries = demo_guest_entries();
        } catch (RuntimeException $exception) {
            error_log('RetailHubPh demo: ' . $exception->getMessage());
            flash('error', 'The demo visitor log could not be downloaded.');
            header('Location: index.php?page=demovisitors', true, 303);
            exit;
        }
        header('Cache-Control: no-store, private');
        header('Content-Type: text/plain; charset=UTF-8');
        header('Content-Disposition: attachment; filename="demo.text"');
        foreach ($entries as $entry) {
            unset($entry['key']);
            echo json_encode($entry, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), PHP_EOL;
        }
        exit;
    }
    if ($method === 'POST') {
        verify_csrf();
        $key = $_POST['visitor_key'] ?? '';
        try {
            if (($_POST['action'] ?? '') !== 'remove_demo_visitor' || !is_string($key) || !demo_remove_guest($key)) {
                flash('error', 'This demo registration could not be found.');
            } else {
                flash('success', 'Demo registration removed.');
            }
        } catch (RuntimeException $exception) {
            error_log('RetailHubPh demo: ' . $exception->getMessage());
            flash('error', 'The demo registration could not be removed.');
        }
    }
    header('Location: index.php?page=demovisitors', true, 303);
    exit;
}

ini_set('session.use_strict_mode', '1');
session_name('RetailHubDemo');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
]);
session_start();
header('Cache-Control: no-store, private');

function demo_escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$error = '';
$name = '';
$email = '';
$_SESSION['demo_token'] ??= bin2hex(random_bytes(32));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $token = $_POST['token'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['demo_token'], $token)) {
        http_response_code(403);
        exit('Refresh the demo page and try again.');
    }
    if (($_POST['action'] ?? '') === 'exit') {
        $_SESSION = [];
        session_destroy();
        header('Location: demo.php', true, 303);
        exit;
    }
    if (($_POST['action'] ?? '') !== 'enter') {
        http_response_code(400);
        exit('Unknown demo action.');
    }
    if (isset($_SESSION['demo_guest'])) {
        header('Location: demo.php?page=overview', true, 303);
        exit;
    }
    $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
    $email = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
    if ($name === '' || strlen($name) > 200 || preg_match('/[\x00-\x1f\x7f]/', $name) ||
        strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter your full name and a valid email address.';
    } else {
        try {
            demo_record_guest($name, $email);
            session_regenerate_id(true);
            $_SESSION['demo_guest'] = $name;
            $normalizedName = strtolower(preg_replace('/\s+/', ' ', $name));
            $_SESSION['demo_welcome'] = in_array($normalizedName, ['dule', 'delacruz', 'dulce delacruz'], true);
            header('Location: demo.php?page=overview', true, 303);
            exit;
        } catch (Throwable $exception) {
            error_log('RetailHubPh demo: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'The demo registration could not be saved. Please try again later.';
        }
    }
}

$guest = $_SESSION['demo_guest'] ?? null;
$embedded = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' && ($_GET['embed'] ?? '') === '1';
if ($embedded) {
    header("Content-Security-Policy: frame-ancestors 'self'");
}
$showWelcome = !empty($_SESSION['demo_welcome']);
if (!$embedded) {
    unset($_SESSION['demo_welcome']);
}
$pages = [
    'overview' => ['Overview', ['Product', 'SKU', 'Units on hand'], [['Brewed Coffee', 'COF-001', '24'], ['Oat Biscuits', 'BIS-002', '8']]],
    'products' => ['Products', ['Name', 'Brand', 'SKU'], [['Brewed Coffee', 'North Hill', 'COF-001'], ['Oat Biscuits', 'Morning Goods', 'BIS-002']]],
    'stocks' => ['Stocks', ['Product', 'Units on hand', 'Status'], [['Brewed Coffee', '24', 'In stock'], ['Oat Biscuits', '8', 'Low stock']]],
    'sales' => ['Sales', ['Receipt', 'Product', 'Total'], [['DEMO-001', 'Brewed Coffee', '₱120.00'], ['DEMO-002', 'Oat Biscuits', '₱65.00']]],
    'expenses' => ['Expenses', ['Description', 'Category', 'Amount'], [['Paper cups', 'Supplies', '₱50.00']]],
    'orders' => ['Purchase orders', ['Order', 'Supplier', 'Status'], [['PO-DEMO-001', 'Sample Supply Co.', 'Pending']]],
    'deliveries' => ['Deliveries', ['Reference', 'Product', 'Units'], [['DR-DEMO-001', 'Brewed Coffee', '12']]],
    'suppliers' => ['Suppliers & distributors', ['Business', 'Type'], [['Sample Supply Co.', 'Supplier'], ['Example Wholesale', 'Distributor']]],
    'customers' => ['Customers', ['Customer', 'Type'], [['Sample Corner Store', 'Retail store']]],
    'cashiers' => ['Cashiers', ['Cashier', 'ID', 'Status'], [['Sample Cashier', 'CSH-DEMO-001', 'Active']]],
    'planning' => ['Inventory planning', ['Product', 'Units on hand', 'Action'], [['Oat Biscuits', '8', 'Reorder soon']]],
    'reports' => ['Reports', ['Metric', 'Sample amount'], [['Sales', '₱185.00'], ['Estimated gross profit', '₱75.00']]],
];
$page = is_string($_GET['page'] ?? null) && isset($pages[$_GET['page']]) ? $_GET['page'] : 'overview';
[$title, $columns, $rows] = $pages[$page];
$navigation = [
    '' => ['overview' => 'home'],
    'Manage' => ['products' => 'boxes', 'sales' => 'shopping-cart', 'expenses' => 'receipt', 'suppliers' => 'truck-side', 'customers' => 'users', 'stocks' => 'boxes', 'orders' => 'list-check', 'deliveries' => 'truck-side'],
    'Insights' => ['planning' => 'bulb', 'reports' => 'chart-histogram', 'cashiers' => 'user-gear'],
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>RetailHubPh Guest Demo</title>
    <link rel="icon" href="img/favicon.png" type="image/png">
    <?php if ($guest !== null && !$embedded): ?>
        <link rel="stylesheet" href="assets/app.css">
        <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css">
    <?php endif; ?>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font: 16px/1.5 system-ui, sans-serif; color: #142d49; background: #f5f7fa; }
        a { color: #145d48; }
        button { font: inherit; cursor: pointer; }
        .landing .brand { align-items: center; display: flex; gap: 10px; font-weight: 750; }
        .landing .brand img { width: 36px; height: 36px; object-fit: contain; }
        .landing { max-width: 680px; margin: auto; padding: clamp(32px, 10vh, 100px) 24px; }
        .primary { border: 0; border-radius: 8px; background: #14694f; color: white; padding: 10px 16px; }
        .quiet { border: 1px solid #cbd7de; border-radius: 8px; background: white; color: #142d49; padding: 7px 12px; }
        dialog { width: min(430px, calc(100% - 32px)); border: 1px solid #dbe4e9; border-radius: 14px; padding: 24px; color: inherit; }
        dialog::backdrop { background: #142d4999; }
        dialog h2 { margin: 0; }
        #registration { padding: 28px; box-shadow: 0 18px 50px #142d4926; }
        #registration-title { font-size: 24px; line-height: 1.2; letter-spacing: -.025em; }
        .modal-form { display: grid; gap: 16px; }
        .registration-intro p { margin: 7px 0 0; font-size: 14px; color: #4c6176; }
        .modal-form label { display: grid; gap: 6px; font-size: 14px; font-weight: 650; }
        .modal-form input:not([type=hidden]) { min-height: 44px; width: 100%; padding: 10px 12px; border: 1px solid #aebfcd; border-radius: 8px; color: #142d49; font: inherit; }
        .modal-form .primary { min-height: 44px; font-weight: 700; }
        .registration-close {
            display: inline-grid; place-items: center; flex: 0 0 32px;
            width: 32px; height: 32px; padding: 0; border: 0; border-radius: 7px;
            background: #a52222; color: white;
        }
        .registration-close-icon { display: grid; place-items: center; width: 14px; height: 14px; }
        .registration-close-icon::before, .registration-close-icon::after {
            content: ""; grid-area: 1 / 1; width: 14px; height: 2px; border-radius: 1px; background: currentColor;
        }
        .registration-close-icon::before { transform: rotate(45deg); }
        .registration-close-icon::after { transform: rotate(-45deg); }
        .registration-close:hover { background: #7f1818; }
        .registration-close:focus-visible, .modal-form input:focus-visible, .modal-form .primary:focus-visible {
            outline: 2px solid #14694f; outline-offset: 2px;
        }
        .registration-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
        .error { color: #a22222; }
        .demo-records table { min-width: 0; text-align: left; }
        .demo-embed { background: white; }
        .demo-embed #registration { position: static; width: 100%; max-width: none; margin: 0; border: 0; box-shadow: none; }
    </style>
</head>
<body<?= $embedded ? ' class="demo-embed"' : ($guest !== null ? ' class="app-page"' : '') ?>>
<?php if ($embedded && $guest !== null): ?>
    <main class="landing" style="padding:28px">
        <div class="registration-heading"><h1>Guest demo</h1>
            <button class="registration-close" type="button" id="close-registration" aria-label="Close guest demo"><span class="registration-close-icon" aria-hidden="true"></span></button>
        </div>
        <p>Your demo session is ready.</p>
        <a href="demo.php?page=overview" target="_top">Continue to admin demo</a>
    </main>
<?php else: ?>
<?php if ($guest === null): ?>
    <?php if (!$embedded): ?>
    <main class="landing">
        <div class="brand"><img src="img/logoicon.png" alt="">RetailHubPh</div>
        <h1>Guest demo</h1>
        <p>Explore the store owner dashboard, inventory, and ordering pages using sample records.</p>
        <button class="primary" id="open-registration" type="button">Open guest demo</button>
        <p><a href="index.php">Back to RetailHubPh</a></p>
    </main>
    <?php endif; ?>
    <dialog id="registration" aria-labelledby="registration-title" <?= $embedded ? 'open' : '' ?>>
        <form action="demo.php" method="post" class="modal-form" <?= $embedded ? 'target="_top"' : '' ?>>
            <div class="registration-intro">
                <div class="registration-heading">
                    <h2 id="registration-title">Enter the guest demo</h2>
                    <button class="registration-close" type="button" id="close-registration" aria-label="Close guest demo"><span class="registration-close-icon" aria-hidden="true"></span></button>
                </div>
                <p>Your name and email are saved when you enter.</p>
            </div>
            <?php if ($error !== ''): ?><p class="error" role="alert"><?= demo_escape($error) ?></p><?php endif; ?>
            <input type="hidden" name="token" value="<?= demo_escape($_SESSION['demo_token']) ?>">
            <label>Full name<input name="name" maxlength="100" autocomplete="name" value="<?= demo_escape($name) ?>" required></label>
            <label>Email address<input name="email" type="email" maxlength="254" autocomplete="email" value="<?= demo_escape($email) ?>" required></label>
            <button class="primary" name="action" value="enter">View admin demo</button>
        </form>
    </dialog>
    <?php if (!$embedded): ?><script>
        const registration = document.getElementById('registration');
        document.getElementById('open-registration').addEventListener('click', () => registration.showModal());
        document.getElementById('close-registration').addEventListener('click', () => registration.close());
        registration.showModal();
    </script><?php endif; ?>
<?php else: ?>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="demo.php?page=overview">
                <img src="img/logoicon.png" class="brand-img-icon" alt="">
                <img src="img/logotext.png" class="brand-img-text" alt="RetailHubPh">
            </a>
            <div class="workspace-label">STORE OWNER DEMO</div>
            <nav class="side-nav" aria-label="Demo admin navigation">
                <?php foreach ($navigation as $group => $links): ?>
                    <?php if ($group !== ''): ?><div class="nav-caption"><?= demo_escape($group) ?></div><?php endif; ?>
                    <?php foreach ($links as $key => $icon): ?>
                        <a href="demo.php?page=<?= demo_escape($key) ?>" <?= $key === $page ? 'class="active" aria-current="page"' : '' ?>>
                            <span class="nav-icon"><i class="fi fi-rr-<?= demo_escape($icon) ?>" aria-hidden="true"></i></span>
                            <?= demo_escape($pages[$key][0]) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </nav>
        </aside>
        <main class="main-content">
            <header class="topbar">
                <button type="button" class="mobile-menu" id="sidebarToggle" aria-label="Open navigation" aria-controls="sidebar"><span aria-hidden="true">☰</span></button>
                <div class="breadcrumb">Store owner demo <span>/</span> <strong><?= demo_escape($title) ?></strong></div>
                <div class="topbar-right">
                    <form method="post">
                        <input type="hidden" name="token" value="<?= demo_escape($_SESSION['demo_token']) ?>">
                        <button class="button button-quiet" name="action" value="exit">Exit demo</button>
                    </form>
                </div>
            </header>
            <div class="page-content">
            <div class="page-heading"><div><h1><?= demo_escape($title) ?></h1><p>Read-only preview with sample data.</p></div></div>
            <?php if ($page === 'overview'): ?>
                <section class="metric-grid" aria-label="Sample business overview">
                    <?php foreach ([
                        ['Revenue this month', '₱185.00', 'green', 'chart-histogram'],
                        ['Net profit this month', '₱25.00', 'blue', 'coins'],
                        ['Expenses this month', '₱50.00', 'orange', 'wallet'],
                        ['Units in stock', '32', 'purple', 'boxes'],
                    ] as [$label, $value, $color, $icon]): ?>
                        <article class="metric-card">
                            <div class="metric-top"><?= demo_escape($label) ?><span class="metric-icon <?= $color ?>"><i class="fi fi-rr-<?= $icon ?>" aria-hidden="true"></i></span></div>
                            <strong><?= demo_escape($value) ?></strong>
                            <div class="metric-accent accent-<?= $color ?>"></div>
                        </article>
                    <?php endforeach; ?>
                </section>
                <section class="dashboard-grid">
                    <article class="panel chart-panel">
                        <div class="panel-heading"><div><h2>Sales overview</h2><p>Sample revenue over six months</p></div></div>
                        <div class="chart-wrap">
                            <canvas id="salesChart" aria-label="Sample monthly revenue from June to November" role="img"></canvas>
                            <div class="chart-labels"><span>Jun</span><span>Jul</span><span>Aug</span><span>Sep</span><span>Oct</span><span>Nov</span></div>
                        </div>
                        <script type="application/json" id="chartData">{"labels":["Jun","Jul","Aug","Sep","Oct","Nov"],"values":[110,145,125,162,158,185]}</script>
                    </article>
                    <article class="panel">
                        <div class="panel-heading"><div><h2>Stock alerts</h2><p>Products at or below reorder level</p></div><a class="text-link" href="demo.php?page=stocks">View stocks</a></div>
                        <div class="alert-row"><div class="alert-copy"><strong>Oat Biscuits</strong><small>BIS-002</small></div><span class="stock-badge stock-low">8 units</span></div>
                    </article>
                </section>
            <?php endif; ?>
            <section class="panel table-panel demo-records">
                <?php if ($page === 'overview'): ?><div class="table-toolbar"><strong>Stock on hand</strong><a class="text-link" href="demo.php?page=stocks">View stocks</a></div><?php endif; ?>
                <div class="table-wrap">
                <table aria-label="<?= demo_escape($title) ?>">
                    <thead><tr><?php foreach ($columns as $column): ?><th scope="col"><?= demo_escape($column) ?></th><?php endforeach; ?></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr><?php foreach ($row as $cell): ?><td><?= demo_escape($cell) ?></td><?php endforeach; ?></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            </section>
            </div>
        </main>
    </div>
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <script src="assets/app.js"></script>
    <?php if ($showWelcome): ?>
        <dialog id="developer-welcome" aria-labelledby="welcome-title">
            <h2 id="welcome-title">Welcome, developer!</h2>
            <p>Thank you for building RetailHubPh. We’re glad you’re here to explore the demo.</p>
            <form method="dialog"><button class="primary">Continue to the demo</button></form>
        </dialog>
        <script>document.getElementById('developer-welcome').showModal();</script>
    <?php endif; ?>
<?php endif; ?>
<?php endif; ?>
<?php if ($embedded): ?>
    <script>
        document.getElementById('close-registration').addEventListener('click', () => {
            if (window.parent === window) {
                window.location.assign('index.php');
            } else {
                window.parent.postMessage('retailhub-close-demo', window.location.origin);
            }
        });
    </script>
<?php endif; ?>
</body>
</html>
