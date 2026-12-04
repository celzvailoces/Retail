<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Manila');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

const DB_HOST = '127.0.0.1';
const DB_NAME = 'retail';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        $dsn = 'mysql:host=' . DB_HOST . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
        } catch (PDOException $databaseException) {
            $server = new PDO($dsn, DB_USER, DB_PASS, $options);
            $server->exec(
                'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
            $pdo = new PDO($dsn . ';dbname=' . DB_NAME, DB_USER, DB_PASS, $options);
        }
    }
    return $pdo;
}

function ensure_schema(PDO $pdo): void
{
    $requiredTables = ['users', 'suppliers', 'customers', 'customer_accounts', 'products', 'sales', 'sale_items', 'expenses', 'stock_receipts', 'purchase_orders', 'stock_issues'];
    $statement = $pdo->prepare(
        'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?'
    );
    $statement->execute([DB_NAME]);
    $existingTables = $statement->fetchAll(PDO::FETCH_COLUMN);
    if (count(array_intersect($requiredTables, $existingTables)) !== count($requiredTables)) {
        $schemaPath = __DIR__ . '/database.sql';
        if (!is_file($schemaPath) || !is_readable($schemaPath)) {
            throw new RuntimeException('database.sql is missing or unreadable.');
        }
        $schema = file_get_contents($schemaPath);
        if ($schema === false) {
            throw new RuntimeException('Could not read database.sql.');
        }

        foreach (explode(';', $schema) as $sql) {
            $sql = trim($sql);
            if ($sql === '' || preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $sql)) {
                continue;
            }
            $pdo->exec($sql);
        }
    }

    $addCol = function (string $table, string $column, string $def) use ($pdo) {
        $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?');
        $s->execute([DB_NAME, $table, $column]);
        if ((int)$s->fetchColumn() === 0) {
            try {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $def");
            } catch (PDOException $exception) {
                if ((int)($exception->errorInfo[1] ?? 0) !== 1060) {
                    throw $exception;
                }
            }
        }
    };
    $addCol('products', 'image', 'VARCHAR(255) NULL');
    $addCol('suppliers', 'logo', 'VARCHAR(255) NULL');
    $addCol('users', 'profile_image', 'VARCHAR(255) NULL');
    $addCol('products', 'brand_name', 'VARCHAR(120) NULL');
    $addCol('suppliers', 'partner_type', "ENUM('supplier', 'distributor') NOT NULL DEFAULT 'supplier'");
    $addCol('suppliers', 'address', 'VARCHAR(255) NULL');
    $addCol('customers', 'customer_type', "ENUM('individual', 'retail_store') NOT NULL DEFAULT 'individual'");
}

function role_label(string $role): string
{
    return $role === 'admin' ? 'Store owner' : 'Cashier';
}

function cashier_number(int $id): string
{
    return 'CSH-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $provided = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals(csrf_token(), $provided)) {
        http_response_code(419);
        exit('Your session expired. Refresh the page and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        header('Location: index.php');
        exit;
    }
}

function require_admin(): void
{
    require_login();
    if (current_user()['role'] !== 'admin') {
        http_response_code(403);
        exit('You do not have permission to perform this action.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function redirect(string $page = 'dashboard'): never
{
    $cashier = (current_user()['role'] ?? null) === 'staff';
    $entry = $cashier ? 'cashier.php' : 'index.php';
    if ($cashier && $page === 'dashboard') {
        $page = 'sales';
    }
    header('Location: ' . $entry . '?page=' . rawurlencode($page));
    exit;
}

function money(mixed $amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

function handle_upload(string $field, string $subdir, int $maxSizeMb = 2): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('File upload failed. Please try again.');
    }
    if ($file['size'] > $maxSizeMb * 1024 * 1024) {
        throw new RuntimeException("File must be smaller than {$maxSizeMb}MB.");
    }
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!in_array($mime, $allowed, true)) {
        throw new RuntimeException('Only JPEG, PNG, GIF, and WebP images are allowed.');
    }
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        default => 'jpg',
    };
    $uploadDir = __DIR__ . '/uploads/' . $subdir;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $filename)) {
        throw new RuntimeException('Could not save the uploaded file.');
    }
    return 'uploads/' . $subdir . '/' . $filename;
}
