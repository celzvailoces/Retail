<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/purchasing.php';
require_once __DIR__ . '/customer-accounts.php';
require_once __DIR__ . '/inventory.php';

$isCashierPortal = defined('CASHIER_PORTAL') && CASHIER_PORTAL;
$portalPath = $isCashierPortal ? 'cashier.php' : 'index.php';
$cashierPages = ['sales', 'customers', 'planning', 'profile', 'install'];

if (!$isCashierPortal && $_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['mode'] ?? '') === 'app') {
    require __DIR__ . '/public-app.php';
    exit;
}

$pdo = null;
$setupError = null;
try {
    $pdo = db();
    ensure_schema($pdo);
} catch (PDOException $exception) {
    error_log((string)$exception);
    $setupError = 'Could not connect to the RetailHubPh database. Start MySQL in XAMPP and check the database settings in config.php.';
} catch (Throwable $exception) {
    error_log((string)$exception);
    $setupError = 'Database setup could not finish. Check that MySQL is running and can create tables, or import database.sql in phpMyAdmin.';
}

function post_value(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

function action_page(): string
{
    return preg_replace('/[^a-z]/', '', (string)($_POST['return_page'] ?? 'dashboard')) ?: 'dashboard';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'login') {
            $statement = $pdo->prepare('SELECT id, name, email, password_hash, role, profile_image FROM users WHERE email = ? AND role = ? AND is_active = 1 LIMIT 1');
            $statement->execute([strtolower(post_value('email')), $isCashierPortal ? 'staff' : 'admin']);
            $user = $statement->fetch();
            if (!$user || !password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
                throw new RuntimeException('Email or password is incorrect.');
            }
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role'], 'profile_image' => $user['profile_image'] ?? null];
            flash('success', 'Welcome back, ' . $user['name'] . '.');
            redirect();
        }

        if ($action === 'register') {
            if ($isCashierPortal) {
                throw new RuntimeException('Ask your store owner to create a cashier account.');
            }
            $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($count > 0) {
                throw new RuntimeException('Initial owner registration is already complete. Ask a store owner to add your account.');
            }
            $name = post_value('name');
            $email = strtolower(post_value('email'));
            $password = (string)($_POST['password'] ?? '');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
                throw new RuntimeException('Enter a valid name and email. Passwords must be at least 8 characters.');
            }
            $statement = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, "admin")');
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => 'admin', 'profile_image' => null];
            session_regenerate_id(true);
            flash('success', 'Your owner account is ready.');
            redirect();
        }

        if ($action === 'logout') {
            $_SESSION = [];
            session_destroy();
            header('Location: ' . ($isCashierPortal ? 'cashier.php' : 'index.php'));
            exit;
        }

        require_login();
        if (current_user()['role'] === 'staff' &&
            !in_array($action, ['add_sale', 'add_customer', 'save_profile', 'change_password'], true)) {
            http_response_code(403);
            exit('This action is restricted to store owners.');
        }
        $page = action_page();
        $userId = (int)current_user()['id'];

        if ($action === 'load_sample_data') {
            require_admin();
            $businessDataCount = (int)$pdo->query(
                'SELECT (SELECT COUNT(*) FROM products) + (SELECT COUNT(*) FROM sales) + (SELECT COUNT(*) FROM expenses)'
            )->fetchColumn();
            if ($businessDataCount > 0) {
                throw new RuntimeException('Sample data can only be loaded into an empty business. Existing records were not changed.');
            }
            $allStaffIds = $pdo->query(
                "SELECT id FROM users WHERE is_active=1 ORDER BY id"
            )->fetchAll(PDO::FETCH_COLUMN);
            if (empty($allStaffIds)) {
                throw new RuntimeException('Create or activate a user account before loading sample records.');
            }
            $staffUserId = (int)$allStaffIds[0];

            $pdo->beginTransaction();
            $supplierInsert = $pdo->prepare('INSERT INTO suppliers (name, contact_person, phone, email) VALUES (?, ?, ?, ?)');
            $supplierIds = [];
            foreach ([
                ['Island Wholesale', 'Sales Contact', '09170000001', 'island@example.test'],
                ['Market Supply Co.', 'Sales Contact', '09170000002', 'market@example.test'],
            ] as $supplier) {
                $supplierInsert->execute($supplier);
                $supplierIds[] = (int)$pdo->lastInsertId();
            }
            $customerInsert = $pdo->prepare('INSERT INTO customers (name, phone, email) VALUES (?, ?, ?)');
            $customerIds = [];
            foreach ([
                ['Walk-in Customer', '09180000001', 'customer1@example.test'],
                ['Neighborhood Store', '09180000002', 'customer2@example.test'],
                ['Regular Customer', '09180000003', 'customer3@example.test'],
            ] as $customer) {
                $customerInsert->execute($customer);
                $customerIds[] = (int)$pdo->lastInsertId();
            }
            $productInsert = $pdo->prepare(
                'INSERT INTO products (sku, name, category, supplier_id, cost_price, selling_price, stock_quantity, reorder_level, expiry_date)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $sampleProducts = [
                ['RICE-001', 'Jasmine Rice 1kg', 'Rice & Grains', $supplierIds[0], 48, 62, 32, 8, null],
                ['OIL-001', 'Cooking Oil 1L', 'Pantry', $supplierIds[1], 78, 99, 18, 6, null],
                ['MILK-001', 'Fresh Milk 1L', 'Dairy', $supplierIds[0], 82, 105, 5, 6, date('Y-m-d', strtotime('+18 days'))],
            ];
            $productIds = [];
            foreach ($sampleProducts as $product) {
                $productInsert->execute($product);
                $productIds[] = (int)$pdo->lastInsertId();
            }

            $saleInsert = $pdo->prepare(
                'INSERT INTO sales (receipt_number, customer_id, user_id, subtotal, total, cost_total, payment_method, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $itemInsert = $pdo->prepare(
                'INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, unit_cost, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $saleNumber = 1;
            $currentDay = (int)date('j');
            for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
                $monthStart = (new DateTimeImmutable('first day of this month'))->modify("-$monthOffset months");
                $saleDays = $monthOffset === 0 ? [max(1, $currentDay - 7), $currentDay] : [6, 20];
                foreach ($saleDays as $saleDay) {
                    $productIndex = ($saleNumber - 1) % count($sampleProducts);
                    $product = $sampleProducts[$productIndex];
                    $quantity = 1 + ($saleNumber % 3);
                    $total = (float)$product[5] * $quantity;
                    $costTotal = (float)$product[4] * $quantity;
                    $saleDate = $monthStart->setDate(
                        (int)$monthStart->format('Y'),
                        (int)$monthStart->format('n'),
                        min($saleDay, (int)$monthStart->format('t'))
                    )->setTime(9 + ($saleNumber % 9), 15);
                    $receipt = sprintf('SB-%s-%03d', $saleDate->format('ym'), $saleNumber);
                    $saleInsert->execute([
                        $receipt,
                        $customerIds[($saleNumber - 1) % count($customerIds)],
                        (int)$allStaffIds[($saleNumber - 1) % count($allStaffIds)],
                        $total,
                        $total,
                        $costTotal,
                        ['cash', 'gcash', 'card'][$saleNumber % 3],
                        $saleDate->format('Y-m-d H:i:s'),
                    ]);
                    $itemInsert->execute([
                        (int)$pdo->lastInsertId(),
                        $productIds[$productIndex],
                        $product[1],
                        $quantity,
                        $product[5],
                        $product[4],
                        $total,
                    ]);
                    $saleNumber++;
                }
            }

            $expenseInsert = $pdo->prepare(
                'INSERT INTO expenses (title, category, amount, expense_date, notes, user_id) VALUES (?, ?, ?, ?, ?, ?)'
            );
            for ($monthOffset = 5; $monthOffset >= 0; $monthOffset--) {
                $monthStart = (new DateTimeImmutable('first day of this month'))->modify("-$monthOffset months");
                $expenseDate = $monthOffset === 0
                    ? new DateTimeImmutable('today')
                    : $monthStart->setDate((int)$monthStart->format('Y'), (int)$monthStart->format('n'), 15);
                $secondExpenseDate = $monthOffset === 0 ? $expenseDate : $expenseDate->modify('+1 day');
                $expenseInsert->execute([
                    'Store utilities',
                    'Utilities',
                    1850 + ($monthOffset * 75),
                    $expenseDate->format('Y-m-d'),
                    'Sample report data; not an actual business expense.',
                    (int)$allStaffIds[($monthOffset * 2) % count($allStaffIds)],
                ]);
                $expenseInsert->execute([
                    'Packaging and supplies',
                    'Supplies',
                    620 + ($monthOffset * 35),
                    $secondExpenseDate->format('Y-m-d'),
                    'Sample report data; not an actual business expense.',
                    (int)$allStaffIds[($monthOffset * 2 + 1) % count($allStaffIds)],
                ]);
            }
            $pdo->commit();
            flash('success', 'Sample records were added and attributed to an active staff account. They are examples, not actual business activity.');
        } elseif ($action === 'create_order') {
            require_admin();
            save_purchase_order($pdo, $_POST, $userId);
            flash('success', 'Purchase order saved.');
        } elseif ($action === 'receive_order' || $action === 'cancel_order') {
            require_admin();
            $receive = $action === 'receive_order';
            close_purchase_order($pdo, (int)($_POST['order_id'] ?? 0), $userId, $receive);
            flash('success', $receive ? 'Delivery recorded and stock updated.' : 'Purchase order cancelled.');
        } elseif ($action === 'receive_stock' || $action === 'issue_stock') {
            require_admin();
            $receiving = $action === 'receive_stock';
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            $requestId = post_value('request_id');
            if ($productId < 1 || $quantity < 1 || $quantity > 1000000 ||
                !preg_match('/^[a-f0-9]{32}$/D', $requestId)) {
                throw new RuntimeException('Select a product and enter a quantity from 1 to 1,000,000.');
            }
            $reason = post_value('reason');
            if (!$receiving && ($reason === '' || mb_strlen($reason) > 255)) {
                throw new RuntimeException('Enter a reason of up to 255 characters for removing stock.');
            }
            $pdo->beginTransaction();
            $statement = $pdo->prepare('SELECT id FROM products WHERE id=? AND is_active=1 FOR UPDATE');
            $statement->execute([$productId]);
            if (!$statement->fetchColumn()) {
                throw new RuntimeException('Select an active product.');
            }
            if ($receiving) {
                record_stock_delivery($pdo, $productId, $userId, $quantity, $requestId);
            } else {
                record_stock_issue($pdo, $productId, $userId, $quantity, $reason, $requestId);
            }
            $pdo->commit();
            flash('success', $receiving ? 'Stock receipt saved.' : 'Stock out recorded.');
        } elseif ($action === 'save_product') {
            $id = (int)($_POST['id'] ?? 0);
            $sku = strtoupper(post_value('sku'));
            $brandName = post_value('brand_name');
            if (mb_strlen($brandName) > 120) {
                throw new RuntimeException('Brand name must be 120 characters or fewer.');
            }
            $name = post_value('name');
            $category = post_value('category') ?: 'General';
            $supplierId = (int)($_POST['supplier_id'] ?? 0) ?: null;
            $cost = filter_var($_POST['cost_price'] ?? null, FILTER_VALIDATE_FLOAT);
            $price = filter_var($_POST['selling_price'] ?? null, FILTER_VALIDATE_FLOAT);
            $quantity = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT);
            $reorder = filter_var($_POST['reorder_level'] ?? null, FILTER_VALIDATE_INT);
            $expiry = post_value('expiry_date') ?: null;
            if ($sku === '' || $name === '' || $cost === false || $price === false || $quantity === false || $reorder === false || $cost < 0 || $price < 0 || $quantity < 0 || $reorder < 0) {
                throw new RuntimeException('Complete product details with valid non-negative prices and stock counts.');
            }
            $imagePath = handle_upload('product_image', 'products');
            if ($id > 0) {
                if ($imagePath) {
                    $statement = $pdo->prepare('UPDATE products SET sku=?, name=?, brand_name=?, category=?, supplier_id=?, cost_price=?, selling_price=?, stock_quantity=?, reorder_level=?, expiry_date=?, image=? WHERE id=?');
                    $statement->execute([$sku, $name, $brandName === '' ? null : $brandName, $category, $supplierId, $cost, $price, $quantity, $reorder, $expiry, $imagePath, $id]);
                } else {
                    $statement = $pdo->prepare('UPDATE products SET sku=?, name=?, brand_name=?, category=?, supplier_id=?, cost_price=?, selling_price=?, stock_quantity=?, reorder_level=?, expiry_date=? WHERE id=?');
                    $statement->execute([$sku, $name, $brandName === '' ? null : $brandName, $category, $supplierId, $cost, $price, $quantity, $reorder, $expiry, $id]);
                }
            } else {
                $statement = $pdo->prepare('INSERT INTO products (sku, name, brand_name, category, supplier_id, cost_price, selling_price, stock_quantity, reorder_level, expiry_date, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $statement->execute([$sku, $name, $brandName === '' ? null : $brandName, $category, $supplierId, $cost, $price, $quantity, $reorder, $expiry, $imagePath]);
            }
            flash('success', 'Product saved.');
        } elseif ($action === 'deactivate_product') {
            $statement = $pdo->prepare('UPDATE products SET is_active = 0 WHERE id = ?');
            $statement->execute([(int)($_POST['id'] ?? 0)]);
            flash('success', 'Product removed from active inventory.');
        } elseif ($action === 'add_supplier') {
            $name = post_value('name');
            if ($name === '') {
                throw new RuntimeException('Supplier name is required.');
            }
            $address = post_value('address');
            if (mb_strlen($address) > 255) {
                throw new RuntimeException('The supplier address must be 255 characters or fewer.');
            }
            $logoPath = handle_upload('supplier_logo', 'suppliers');
            $statement = $pdo->prepare('INSERT INTO suppliers (name, contact_person, phone, email, logo, address, partner_type) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([$name, post_value('contact_person') ?: null, post_value('phone') ?: null, post_value('email') ?: null, $logoPath, $address === '' ? null : $address, post_value('partner_type') === 'distributor' ? 'distributor' : 'supplier']);
            flash('success', 'Supplier added.');
        } elseif ($action === 'update_supplier_address') {
            require_admin();
            $id = (int)($_POST['supplier_id'] ?? 0);
            $address = post_value('address');
            if ($id < 1 || mb_strlen($address) > 255) {
                throw new RuntimeException('Select a supplier and enter an address of up to 255 characters.');
            }
            $statement = $pdo->prepare('UPDATE suppliers SET address=? WHERE id=?');
            $statement->execute([$address === '' ? null : $address, $id]);
            flash('success', 'Supplier address saved.');
        } elseif ($action === 'save_customer_account') {
            require_admin();
            save_customer_account($pdo, (int)($_POST['customer_id'] ?? 0), strtolower(post_value('email')), (string)($_POST['password'] ?? ''));
            flash('success', 'Customer portal account saved. Share the sign-in email and temporary password privately.');
        } elseif ($action === 'add_customer') {
            $name = post_value('name');
            if ($name === '') {
                throw new RuntimeException('Customer name is required.');
            }
            $statement = $pdo->prepare('INSERT INTO customers (name, phone, email, customer_type) VALUES (?, ?, ?, ?)');
            $statement->execute([$name, post_value('phone') ?: null, post_value('email') ?: null, post_value('customer_type') === 'retail_store' ? 'retail_store' : 'individual']);
            flash('success', 'Customer added.');
        } elseif ($action === 'add_expense') {
            $title = post_value('title');
            $amount = filter_var($_POST['amount'] ?? null, FILTER_VALIDATE_FLOAT);
            $date = post_value('expense_date');
            $expenseUserId = current_user()['role'] === 'admin' ? ((int)($_POST['user_id'] ?? 0) ?: $userId) : $userId;
            if ($title === '' || $amount === false || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new RuntimeException('Enter a description, valid date, and an amount greater than zero.');
            }
            $statement = $pdo->prepare('INSERT INTO expenses (title, category, amount, expense_date, notes, user_id) VALUES (?, ?, ?, ?, ?, ?)');
            $statement->execute([$title, post_value('category') ?: 'Other', $amount, $date, post_value('notes') ?: null, $expenseUserId]);
            flash('success', 'Expense recorded.');
        } elseif ($action === 'add_sale') {
            $productId = (int)($_POST['product_id'] ?? 0);
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
            $customerId = (int)($_POST['customer_id'] ?? 0) ?: null;
            $saleUserId = current_user()['role'] === 'admin' ? ((int)($_POST['user_id'] ?? 0) ?: $userId) : $userId;
            $payment = post_value('payment_method');
            if ($productId < 1 || $quantity === false || $quantity < 1 || !in_array($payment, ['cash', 'gcash', 'card', 'bank_transfer'], true)) {
                throw new RuntimeException('Select a product, valid quantity, and payment method.');
            }
            $pdo->beginTransaction();
            $statement = $pdo->prepare('SELECT id, name, stock_quantity, selling_price, cost_price FROM products WHERE id=? AND is_active=1 FOR UPDATE');
            $statement->execute([$productId]);
            $product = $statement->fetch();
            if (!$product || (int)$product['stock_quantity'] < $quantity) {
                throw new RuntimeException('Product is unavailable or there is not enough stock.');
            }
            $total = (float)$product['selling_price'] * $quantity;
            $costTotal = (float)$product['cost_price'] * $quantity;
            $receipt = 'SB-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $statement = $pdo->prepare('INSERT INTO sales (receipt_number, customer_id, user_id, subtotal, total, cost_total, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([$receipt, $customerId, $saleUserId, $total, $total, $costTotal, $payment]);
            $saleId = (int)$pdo->lastInsertId();
            $statement = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, product_name, quantity, unit_price, unit_cost, line_total) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $statement->execute([$saleId, $productId, $product['name'], $quantity, $product['selling_price'], $product['cost_price'], $total]);
            $statement = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity - ? WHERE id = ?');
            $statement->execute([$quantity, $productId]);
            $pdo->commit();
            flash('success', 'Sale recorded. Receipt ' . $receipt . '.');
        } elseif ($action === 'add_user') {
            require_admin();
            $name = post_value('name');
            $email = strtolower(post_value('email'));
            $password = (string)($_POST['password'] ?? '');
            $role = post_value('role');
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || !in_array($role, ['admin', 'staff'], true)) {
                throw new RuntimeException('Enter a valid name and email, a password of at least 8 characters, and a role.');
            }
            $statement = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
            $statement->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            flash('success', $role === 'staff' ? 'Cashier account created. ID ' . cashier_number((int)$pdo->lastInsertId()) . '.' : 'Store owner account created.');
        } elseif ($action === 'reset_user_password') {
            require_admin();
            $targetUserId = (int)($_POST['user_id'] ?? 0);
            $newPassword = (string)($_POST['new_password'] ?? '');
            if ($targetUserId < 1 || strlen($newPassword) < 8) {
                throw new RuntimeException('Choose a valid team member and a password of at least 8 characters.');
            }
            $statement = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
            $statement->execute([password_hash($newPassword, PASSWORD_DEFAULT), $targetUserId]);
            if ($statement->rowCount() === 0) {
                $statement = $pdo->prepare('SELECT id FROM users WHERE id=?');
                $statement->execute([$targetUserId]);
                if (!$statement->fetch()) {
                    throw new RuntimeException('That team member no longer exists.');
                }
            }
            flash('success', 'Team member password reset. Share the temporary password securely.');
        } elseif ($action === 'save_profile') {
            $name = post_value('name');
            $email = strtolower(post_value('email'));
            if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Enter a valid name and email.');
            }
            $profileImg = handle_upload('profile_image', 'profiles');
            if ($profileImg) {
                $statement = $pdo->prepare('UPDATE users SET name=?, email=?, profile_image=? WHERE id=?');
                $statement->execute([$name, $email, $profileImg, $userId]);
                $_SESSION['user']['profile_image'] = $profileImg;
            } else {
                $statement = $pdo->prepare('UPDATE users SET name=?, email=? WHERE id=?');
                $statement->execute([$name, $email, $userId]);
            }
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            flash('success', 'Profile updated.');
        } elseif ($action === 'change_password') {
            $currentPassword = (string)($_POST['current_password'] ?? '');
            $newPassword = (string)($_POST['new_password'] ?? '');
            $statement = $pdo->prepare('SELECT password_hash FROM users WHERE id=?');
            $statement->execute([$userId]);
            if (!password_verify($currentPassword, (string)$statement->fetchColumn())) {
                throw new RuntimeException('Current password is incorrect.');
            }
            if (strlen($newPassword) < 8) {
                throw new RuntimeException('New password must be at least 8 characters.');
            }
            $statement = $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
            $statement->execute([password_hash($newPassword, PASSWORD_DEFAULT), $userId]);
            flash('success', 'Password changed.');
        } else {
            throw new RuntimeException('That action is not available.');
        }
        redirect($page);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException && (string)$exception->getCode() === '23000') {
            flash('error', $action === 'save_customer_account' ? 'That customer sign-in email is already in use.' : 'That email or SKU is already in use, or this record is referenced by other data.');
        } elseif ($exception instanceof RuntimeException) {
            flash('error', $exception->getMessage());
        } else {
            error_log((string)$exception);
            flash('error', 'The request could not be completed. Please try again.');
        }
        if ($action === 'login' || $action === 'register') {
            header('Location: ' . $portalPath . '?mode=' . ($action === 'register' && !$isCashierPortal ? 'register' : 'login'));
            exit;
        }
        redirect(action_page());
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['page'] ?? '') === 'planning' && ($_GET['live'] ?? '') === '1') {
    header('Cache-Control: no-store, private');
    header('Content-Type: text/html; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    if (!current_user()) {
        http_response_code(401);
    } elseif (current_user()['role'] !== 'admin') {
        http_response_code(403);
    } elseif (!$pdo || $setupError) {
        http_response_code(503);
    } else {
        $page = 'planning';
        $isAdmin = true;
        $liveForecast = true;
        session_write_close();
        require __DIR__ . '/planning.php';
    }
    exit;
}

if (current_user()) {
    $isCashier = current_user()['role'] === 'staff';
    if ($isCashier !== $isCashierPortal) {
        $requestedPage = (string)($_GET['page'] ?? '');
        redirect($isCashier && in_array($requestedPage, $cashierPages, true) ? $requestedPage : 'dashboard');
    }
}

$userCount = 0;
if ($pdo) {
    try {
        $userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    } catch (PDOException $exception) {
        $setupError = 'The database is missing tables. Import database.sql into MySQL and reload this page.';
    }
}

if (!current_user() || !$pdo || $setupError) {
    if (!$isCashierPortal && !current_user() && !isset($_GET['mode']) && empty($_SESSION['flash']) && $pdo && !$setupError) {
        require __DIR__ . '/landing.php';
        exit;
    }
    $authMode = (string)($_GET['mode'] ?? (!$isCashierPortal && $userCount === 0 ? 'register' : 'login'));
    if (!in_array($authMode, ['login', 'register', 'forgot'], true)) {
        $authMode = 'login';
    }
    $notice = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    ?><!doctype html>
    <html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>RetailHubPh | Ordering and Inventory Management</title><link rel="stylesheet" href="assets/app.css"><link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css"><script src="https://cdn.tailwindcss.com"></script><?php require __DIR__ . '/mobile-head.php'; ?></head>
    <body class="auth-page">
    <main class="auth-shell">
        <section class="auth-visual"><a class="brand brand-light" href="index.php"><img src="img/logoicon.png" alt="" class="brand-img-icon"><img src="img/logotext.png" alt="RetailHubPh" class="brand-img-text"></a><div class="auth-pitch"><span class="eyebrow">YOUR BUSINESS, IN BETTER SHAPE</span><h1>Know your numbers.<br><em>Grow with confidence.</em></h1><p>Inventory, sales, expenses, and your business performance — organized in one simple workspace.</p><img class="auth-illustration" src="img/retail-inventory.svg" alt="Inventory dashboard with stock boxes and a sales chart"><div class="visual-stats"><div><strong>01</strong><span>Clear inventory</span></div><div><strong>02</strong><span>Accurate sales</span></div><div><strong>03</strong><span>Real profit</span></div></div></div><span class="auth-visual-foot">RetailHubPh · RETAIL AND SMALL BUSINESS MANAGEMENT</span></section>
        <section class="auth-panel"><div class="auth-form-wrap">
            <div style="margin-bottom:18px;"><a href="index.php" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#6b7280;text-decoration:none;"><i class="fi fi-rr-arrow-left"></i> Back to website</a></div>
            <a class="brand brand-mobile" href="index.php"><img src="img/logoicon.png" alt="" class="brand-img-icon"><img src="img/logotext.png" alt="RetailHubPh" class="brand-img-text brand-text-dark"></a>
            <span class="eyebrow">WELCOME TO RetailHubPh</span>
            <?php if ($setupError): ?><h2>Setup required</h2><p class="muted"><?= e($setupError) ?></p>
            <?php elseif (!$isCashierPortal && $authMode === 'register' && $userCount === 0): ?>
                <h2>Create your workspace</h2><p class="muted">Set up the first store owner account to get started.</p>
                <?php if ($notice): ?><div class="notice <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
                <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="register">
                    <label>Full name<input name="name" autocomplete="name" required></label><label>Work email<input type="email" name="email" autocomplete="email" required></label><label>Password<input type="password" name="password" minlength="8" autocomplete="new-password" required><small>Use at least 8 characters.</small></label><button class="button button-primary full-button">Create store owner account <i class="fi fi-rr-arrow-right" aria-hidden="true"></i></button>
                </form>
                <p class="auth-switch">Already set up? <a href="index.php?mode=login">Sign in</a></p>
            <?php elseif ($authMode === 'forgot'): ?>
                <h2>Forgot your password?</h2><p class="muted">Ask your store owner to set a temporary password from <strong>Team access</strong>. They should share it with you privately; you can then sign in and change it in My profile.</p><a class="button button-primary full-button" href="<?= e($portalPath) ?>?mode=login">Back to sign in</a>
            <?php else: ?>
                <h2><?= $isCashierPortal ? 'Cashier Portal' : 'Sign in' ?></h2><p class="muted"><?= $isCashierPortal ? 'Sign in with the account provided by your store owner.' : 'Sign in to manage your store.' ?></p>
                <?php if ($notice): ?><div class="notice <?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
                <form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="login">
                    <label>Email address<input type="email" name="email" autocomplete="username" required autofocus></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="button button-primary full-button">Sign in <i class="fi fi-rr-arrow-right" aria-hidden="true"></i></button>
                </form><div class="auth-links"><a href="<?= e($portalPath) ?>?mode=forgot">Forgot password?</a></div><p class="auth-switch"><?php if ($isCashierPortal): ?><a href="index.php?mode=login">Sign in</a><?php else: ?><a href="cashier.php">Cashier Portal</a><?php endif; ?> · <a href="customer.php">Customer Portal</a></p>
            <?php endif; ?>
            <p class="auth-switch"><a href="index.php?mode=app">Get the App</a></p>
            <div class="auth-copyright">© <?= date('Y') ?> RetailHubPh · Made for growing businesses</div>
        </div></section>
    </main></body></html><?php
    exit;
}

require_login();
$isAdmin = current_user()['role'] === 'admin';
$outOfStockCount = $isAdmin ? out_of_stock_count($pdo) : 0;
$defaultPage = $isAdmin ? 'dashboard' : 'sales';
$requestedPage = (string)($_GET['page'] ?? $defaultPage);
$allowedPages = $isAdmin
    ? ['dashboard', 'products', 'stocks', 'sales', 'expenses', 'suppliers', 'customers', 'reports', 'planning', 'team', 'profile', 'install', 'orders', 'deliveries']
    : $cashierPages;
$demoAvailable = $isAdmin && is_file(__DIR__ . '/demo.php');
if ($demoAvailable) {
    $allowedPages[] = 'demovisitors';
}
$page = in_array($requestedPage, $allowedPages, true) ? $requestedPage : $defaultPage;
if (!$isAdmin && $requestedPage !== $page) {
    http_response_code(403);
}
$search = trim((string)($_GET['q'] ?? ''));
$flashNotice = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$metrics = ['revenue' => 0, 'expenses' => 0, 'profit' => 0, 'inventory' => 0, 'sales_count' => 0];
$monthRows = [];
$salesScope = $isAdmin ? '' : ' AND user_id=' . (int)current_user()['id'];
try {
    $stmt = $pdo->query("SELECT COALESCE(SUM(total),0) revenue, COALESCE(SUM(cost_total),0) costs, COUNT(*) sales_count FROM sales WHERE created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')" . $salesScope);
    $monthSales = $stmt->fetch();
    $metrics['revenue'] = (float)$monthSales['revenue'];
    $metrics['sales_count'] = (int)$monthSales['sales_count'];
    if ($isAdmin) {
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') AND expense_date <= CURRENT_DATE");
        $metrics['expenses'] = (float)$stmt->fetchColumn();
        $metrics['profit'] = $metrics['revenue'] - (float)$monthSales['costs'] - $metrics['expenses'];
        $metrics['inventory'] = (int)$pdo->query('SELECT COALESCE(SUM(stock_quantity),0) FROM products WHERE is_active=1')->fetchColumn();
        $chartStmt = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') month_key, COALESCE(SUM(total),0) revenue FROM sales WHERE created_at >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 5 MONTH), '%Y-%m-01') GROUP BY month_key ORDER BY month_key");
        foreach ($chartStmt as $row) {
            $monthRows[$row['month_key']] = (float)$row['revenue'];
        }
    }
} catch (PDOException $exception) {
    error_log((string)$exception);
}
$chartLabels = [];
$chartValues = [];
for ($i = 5; $i >= 0; $i--) {
    $date = new DateTimeImmutable('first day of this month');
    $month = $date->modify("-$i months");
    $key = $month->format('Y-m');
    $chartLabels[] = $month->format('M');
    $chartValues[] = $monthRows[$key] ?? 0;
}

$pageTitles = ['dashboard' => 'Overview', 'products' => 'Products', 'sales' => 'Sales', 'expenses' => 'Expenses', 'suppliers' => 'Suppliers & distributors', 'customers' => 'Customers', 'reports' => 'Reports', 'team' => 'Team access', 'profile' => 'My profile', 'install' => 'Install app', 'orders' => 'Purchase orders', 'deliveries' => 'Deliveries'];
$rows = [];
$pageTitles['stocks'] = 'Stocks';
$pageTitles['demovisitors'] = 'Demo visitors';
$pageTitles['planning'] = $isAdmin ? 'AI Prediction Report' : 'Daily worklist';
if (!$isAdmin) {
    $pageTitles['sales'] = 'My sales';
}
if ($page === 'products') {
    $stmt = $pdo->prepare('SELECT p.*, s.name supplier_name FROM products p LEFT JOIN suppliers s ON s.id=p.supplier_id WHERE p.is_active=1 AND (p.name LIKE ? OR p.sku LIKE ? OR p.category LIKE ? OR p.brand_name LIKE ?) ORDER BY p.name');
    $like = '%' . $search . '%';
    $stmt->execute([$like, $like, $like, $like]); $rows = $stmt->fetchAll();
} elseif ($page === 'sales') {
    $stmt = $pdo->prepare('SELECT s.*, c.name customer_name, u.name staff_name, (SELECT COUNT(*) FROM sale_items si WHERE si.sale_id=s.id) item_count FROM sales s LEFT JOIN customers c ON c.id=s.customer_id JOIN users u ON u.id=s.user_id WHERE (s.receipt_number LIKE ? OR COALESCE(c.name,"") LIKE ?)' . ($isAdmin ? '' : ' AND s.user_id=?') . ' ORDER BY s.created_at DESC LIMIT 100');
    $like = '%' . $search . '%'; $stmt->execute($isAdmin ? [$like, $like] : [$like, $like, (int)current_user()['id']]); $rows = $stmt->fetchAll();
} elseif ($page === 'expenses') {
    $stmt = $pdo->prepare('SELECT e.*, u.name staff_name FROM expenses e JOIN users u ON u.id=e.user_id WHERE e.title LIKE ? OR e.category LIKE ? ORDER BY e.expense_date DESC, e.id DESC LIMIT 100');
    $like = '%' . $search . '%'; $stmt->execute([$like, $like]); $rows = $stmt->fetchAll();
} elseif ($page === 'suppliers') {
    $stmt = $pdo->prepare('SELECT s.*, (SELECT COUNT(*) FROM products p WHERE p.supplier_id=s.id AND p.is_active=1) product_count FROM suppliers s WHERE s.name LIKE ? OR COALESCE(s.contact_person,"") LIKE ? OR s.address LIKE ? ORDER BY s.name');
    $like = '%' . $search . '%'; $stmt->execute([$like, $like, $like]); $rows = $stmt->fetchAll();
    $supplierProducts = [];
    $spStmt = $pdo->query('SELECT id, name, sku, category, stock_quantity, selling_price, supplier_id FROM products WHERE is_active=1 AND supplier_id IS NOT NULL ORDER BY name');
    foreach ($spStmt as $p) {
        $supplierProducts[(int)$p['supplier_id']][] = $p;
    }
    foreach ($rows as &$r) {
        $r['products'] = $supplierProducts[(int)$r['id']] ?? [];
    }
    unset($r);
} elseif ($page === 'customers') {
    $portalEmail = $isAdmin ? ', a.email AS portal_email' : '';
    $portalJoin = $isAdmin ? ' LEFT JOIN customer_accounts a ON a.customer_id=c.id' : '';
    $stmt = $pdo->prepare('SELECT c.*' . $portalEmail . ', (SELECT COUNT(*) FROM sales s WHERE s.customer_id=c.id' . ($isAdmin ? '' : ' AND s.user_id=' . (int)current_user()['id']) . ') sales_count FROM customers c' . $portalJoin . ' WHERE c.name LIKE ? OR COALESCE(c.phone,"") LIKE ? ORDER BY c.name');
    $like = '%' . $search . '%'; $stmt->execute([$like, $like]); $rows = $stmt->fetchAll();
} elseif ($page === 'dashboard' && $isAdmin) {
    $cashiers = $pdo->query("SELECT id, name, is_active FROM users WHERE role='staff' ORDER BY is_active DESC, name, id")->fetchAll();
} elseif ($page === 'team' && $isAdmin) {
    $rows = $pdo->query('SELECT id, name, email, role, is_active, created_at FROM users ORDER BY created_at DESC')->fetchAll();
}

$productOptions = $pdo->query('SELECT id, sku, name, stock_quantity, selling_price FROM products WHERE is_active=1 AND stock_quantity>0 ORDER BY name')->fetchAll();
$supplierOptions = $pdo->query('SELECT id, name, partner_type FROM suppliers ORDER BY name')->fetchAll();
$customerOptions = $pdo->query('SELECT id, name FROM customers ORDER BY name')->fetchAll();
$userOptions = $pdo->query('SELECT id, name, role FROM users WHERE is_active=1 ORDER BY name')->fetchAll();
$lowStock = $pdo->query('SELECT name, sku, stock_quantity, reorder_level FROM products WHERE is_active=1 AND stock_quantity<=reorder_level ORDER BY stock_quantity ASC LIMIT 6')->fetchAll();
$expiring = $pdo->query('SELECT name, expiry_date, stock_quantity FROM products WHERE is_active=1 AND expiry_date BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY) ORDER BY expiry_date LIMIT 6')->fetchAll();
$latestSales = $pdo->query('SELECT s.receipt_number,s.total,s.created_at,c.name customer_name FROM sales s LEFT JOIN customers c ON c.id=s.customer_id ORDER BY s.created_at DESC LIMIT 5')->fetchAll();
$recentExpenses = $pdo->query('SELECT title, category, amount, expense_date FROM expenses ORDER BY expense_date DESC, id DESC LIMIT 5')->fetchAll();

$monthExpenses = $pdo->query("SELECT category, COALESCE(SUM(amount),0) amount FROM expenses WHERE expense_date >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') AND expense_date <= CURRENT_DATE GROUP BY category ORDER BY amount DESC")->fetchAll();
$todaySales = (float)$pdo->query('SELECT COALESCE(SUM(total),0) FROM sales WHERE DATE(created_at)=CURRENT_DATE' . $salesScope)->fetchColumn();
$allTimeSales = (float)$pdo->query('SELECT COALESCE(SUM(total),0) FROM sales')->fetchColumn();
$allTimeCosts = (float)$pdo->query('SELECT COALESCE(SUM(cost_total),0) FROM sales')->fetchColumn();
$allTimeExpenses = (float)$pdo->query('SELECT COALESCE(SUM(amount),0) FROM expenses')->fetchColumn();
$allTimeProfit = $allTimeSales - $allTimeCosts - $allTimeExpenses;
$businessDataCount = 0;
if ($isAdmin && in_array($page, ['dashboard', 'reports'], true)) {
    $businessDataCount = (int)$pdo->query(
        'SELECT (SELECT COUNT(*) FROM products) + (SELECT COUNT(*) FROM sales) + (SELECT COUNT(*) FROM expenses)'
    )->fetchColumn();
}

?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#142d49"><title><?= e($pageTitles[$page]) ?> · RetailHubPh</title><link rel="stylesheet" href="assets/app.css?v=<?= filemtime(__DIR__ . '/assets/app.css') ?>"><link rel="stylesheet" href="https://cdn-uicons.flaticon.com/3.0.0/uicons-regular-rounded/css/uicons-regular-rounded.css"><script src="https://cdn.tailwindcss.com"></script><?php require __DIR__ . '/mobile-head.php'; ?></head>
<body class="app-page">
<div class="app-shell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="<?= e($portalPath) ?>"><img src="img/logoicon.png" alt="" class="brand-img-icon"><img src="img/logotext.png" alt="RetailHubPh" class="brand-img-text"></a>
        <div class="workspace-label"><?= $isAdmin ? 'STORE OWNER' : 'CASHIER PORTAL' ?></div>
        <nav class="side-nav">
            <?php if (!$isAdmin): ?>
                <a class="<?= $page==='sales'?'active':' ' ?>" href="cashier.php?page=sales">My sales</a>
                <a class="<?= $page==='customers'?'active':' ' ?>" href="cashier.php?page=customers">Customers</a>
                <a class="<?= $page==='planning'?'active':' ' ?>" href="cashier.php?page=planning">Daily worklist</a>
            <?php else: ?>
            <a class="<?= $page==='dashboard'?'active':'' ?>" href="index.php?page=dashboard"><span class="nav-icon"><i class="fi fi-rr-home" aria-hidden="true"></i></span>Overview</a>
            <div class="nav-caption">MANAGE</div>
            <a class="<?= $page==='products'?'active':'' ?>" href="index.php?page=products"><span class="nav-icon"><i class="fi fi-rr-boxes" aria-hidden="true"></i></span>Products</a>
            <a class="<?= $page==='sales'?'active':'' ?>" href="index.php?page=sales"><span class="nav-icon"><i class="fi fi-rr-shopping-cart" aria-hidden="true"></i></span>Sales</a>
            <a class="<?= $page==='expenses'?'active':'' ?>" href="index.php?page=expenses"><span class="nav-icon"><i class="fi fi-rr-receipt" aria-hidden="true"></i></span>Expenses</a>
            <a class="<?= $page==='suppliers'?'active':'' ?>" href="index.php?page=suppliers"><span class="nav-icon"><i class="fi fi-rr-truck-side" aria-hidden="true"></i></span>Suppliers &amp; distributors</a>
            <a class="<?= $page==='customers'?'active':'' ?>" href="index.php?page=customers"><span class="nav-icon"><i class="fi fi-rr-users" aria-hidden="true"></i></span>Customers</a>
            <?php if ($isAdmin): ?>
                <a class="<?= $page==='stocks'?'active':'' ?>" href="index.php?page=stocks"><span class="nav-icon"><i class="fi fi-rr-boxes" aria-hidden="true"></i></span>Stocks</a>
                <a id="sidebarStockNotice" class="sidebar-stock-notice"
                    href="index.php?page=stocks&amp;filter=out" <?= $outOfStockCount === 0 ? 'hidden' : '' ?>>
                    <span class="nav-icon"><i class="fi fi-rr-bell" aria-hidden="true"></i></span>
                    Out of stock <span class="sidebar-stock-count" data-live="out_of_stock_count"><?= $outOfStockCount ?></span>
                </a>
                <a class="<?= $page==='orders'?'active':'' ?>" href="index.php?page=orders"><span class="nav-icon"><i class="fi fi-rr-list-check" aria-hidden="true"></i></span>Purchase orders</a>
                <a class="<?= $page==='deliveries'?'active':'' ?>" href="index.php?page=deliveries"><span class="nav-icon"><i class="fi fi-rr-truck-side" aria-hidden="true"></i></span>Deliveries</a>
                <?php if ($demoAvailable): ?><a class="<?= $page==='demovisitors'?'active':'' ?>" href="index.php?page=demovisitors"><span class="nav-icon"><i class="fi fi-rr-users" aria-hidden="true"></i></span>Demo visitors</a><?php endif; ?>
            <?php endif; ?>
            <div class="nav-caption">INSIGHTS</div>
            <a class="<?= $page==='planning'?'active':'' ?>" href="index.php?page=planning"><span class="nav-icon"><i class="fi <?= $isAdmin ? 'fi-rr-bulb' : 'fi-rr-list-check' ?>" aria-hidden="true"></i></span><?= e($pageTitles['planning']) ?></a>
            <a class="<?= $page==='reports'?'active':'' ?>" href="index.php?page=reports"><span class="nav-icon"><i class="fi fi-rr-chart-histogram" aria-hidden="true"></i></span>Reports</a>
            <?php endif; ?>
            <a class="<?= $page==='install'?'active':' ' ?>" href="<?= e($portalPath) ?>?page=install"><span class="nav-icon"><i class="fi fi-rr-mobile" aria-hidden="true"></i></span>Install app</a>
        </nav>
    </aside>
    <main class="main-content">
        <header class="topbar"><button class="mobile-menu" id="sidebarToggle" aria-label="Open navigation"><i class="fi fi-rr-menu-burger" aria-hidden="true"></i></button><div class="breadcrumb"><?= $isAdmin ? 'Store owner' : 'Cashier Portal' ?> <span>/</span> <strong><?= e($pageTitles[$page]) ?></strong></div><div class="topbar-right"><span class="today-label"><?= date('D, M j, Y') ?></span><button type="button" class="theme-toggle" id="themeToggle" aria-label="Enable dark mode" title="Enable dark mode"><i class="fi fi-rr-moon" aria-hidden="true"></i></button><div class="user-menu-wrap" id="userMenuWrap"><a class="top-avatar" href="<?= e($portalPath) ?>?page=profile" id="userMenuTrigger" title="<?= e(current_user()['name']) ?> · Account menu"><?php if (!empty(current_user()['profile_image'])): ?><img src="<?= e(current_user()['profile_image']) ?>" alt="Avatar" class="avatar-img"><?php else: ?><?= e(strtoupper(substr(current_user()['name'], 0, 1))) ?><?php endif; ?></a><div class="user-menu-dropdown" id="userMenuDropdown"><div class="user-dropdown-header"><span class="avatar"><?php if (!empty(current_user()['profile_image'])): ?><img src="<?= e(current_user()['profile_image']) ?>" alt="Avatar" class="avatar avatar-img"><?php else: ?><?= e(strtoupper(substr(current_user()['name'], 0, 1))) ?><?php endif; ?></span><div class="user-dropdown-meta"><strong><?= e(current_user()['name']) ?></strong><small><?= e(role_label(current_user()['role'])) ?> account</small></div></div><div class="user-dropdown-divider"></div><a class="user-dropdown-item <?= $page==='profile'?'active':'' ?>" href="<?= e($portalPath) ?>?page=profile"><i class="fi fi-rr-user" aria-hidden="true"></i><span>My Profile</span></a><?php if ($isAdmin): ?><a class="user-dropdown-item" href="index.php?page=team"><i class="fi fi-rr-user-gear" aria-hidden="true"></i><span>Team access</span></a><?php endif; ?><div class="user-dropdown-divider"></div><form method="post" class="user-dropdown-logout-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="logout"><button type="submit" class="user-dropdown-item user-dropdown-logout"><i class="fi fi-rr-sign-out-alt" aria-hidden="true"></i><span>Logout</span></button></form></div></div></div></header>
        <div class="page-content">
            <?php if ($flashNotice): ?><div class="toast <?= e($flashNotice['type']) ?>" role="status"><?= e($flashNotice['message']) ?><button class="toast-close" aria-label="Dismiss"><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><?php endif; ?>
            <?php if ($isAdmin && $businessDataCount === 0 && in_array($page, ['dashboard', 'reports'], true)): ?>
                <section class="panel empty-data-panel"><div><span class="eyebrow">NO BUSINESS RECORDS YET</span><h2>Start with sample data or enter your own</h2><p>Your database has no products, sales, or expenses yet, so reports are empty. Load a sample set to preview the dashboard and reports, or add your real records from the menu.</p></div><form method="post" onsubmit="return confirm('Add sample products, sales, and expenses attributed to an active staff account? This is only allowed while your business records are empty.')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="load_sample_data"><input type="hidden" name="return_page" value="<?= e($page) ?>"><button class="button button-primary">Load sample data</button></form></section>
            <?php endif; ?>
            <?php if ($page === 'dashboard'): ?>
                <div class="page-heading"><div><span class="eyebrow">YOUR DAILY BUSINESS SNAPSHOT</span><h1 id="dashboardGreeting">Good <span id="greetingTime"><?= (int)date('G') < 12 ? 'morning' : ((int)date('G') < 18 ? 'afternoon' : 'evening') ?></span>, <?= e(explode(' ', current_user()['name'])[0]) ?> <span class="wave"></i></span></h1><p>Here’s what’s happening with your business today.</p><div class="live-meta"><span class="live-dot" id="liveDot"></span><span id="liveStatus" role="status" aria-live="polite">Live updates every 30 seconds</span><button type="button" id="refreshDashboard">Refresh now</button></div></div><a class="button button-primary" href="index.php?page=sales"><i class="fi fi-rr-plus" aria-hidden="true"></i> Record a sale</a></div>
                <div class="stock-notification" role="status">
                    <p class="notice error" id="outOfStockNotice" <?= $outOfStockCount === 0 ? 'hidden' : '' ?>>
                        <strong><span data-live="out_of_stock_count"><?= $outOfStockCount ?></span> out of stock</strong>
                        <a href="index.php?page=stocks&amp;filter=out">View out-of-stock products</a>
                    </p>
                </div>
                <section class="metric-grid">
                    <article class="metric-card"><div class="metric-top"><span>Revenue this month</span><span class="metric-icon green"><i class="fi fi-rr-chart-histogram" aria-hidden="true"></i></span></div><strong data-live="revenue"><?= money($metrics['revenue']) ?></strong><small>From <span data-live="sales_count"><?= number_format($metrics['sales_count']) ?></span> transactions</small><div class="metric-accent"></div></article>
                    <article class="metric-card"><div class="metric-top"><span>Net profit this month</span><span class="metric-icon blue"><i class="fi fi-rr-coins" aria-hidden="true"></i></span></div><strong data-live="profit" class="<?= $metrics['profit'] < 0 ? 'negative' : '' ?>"><?= money($metrics['profit']) ?></strong><small>After product costs and expenses</small><div class="metric-accent accent-blue"></div></article>
                    <article class="metric-card"><div class="metric-top"><span>Expenses this month</span><span class="metric-icon orange"><i class="fi fi-rr-wallet" aria-hidden="true"></i></span></div><strong data-live="expenses"><?= money($metrics['expenses']) ?></strong><small>Recorded business spending</small><div class="metric-accent accent-orange"></div></article>
                    <article class="metric-card"><div class="metric-top"><span>Units in stock</span><span class="metric-icon purple"><i class="fi fi-rr-boxes" aria-hidden="true"></i></span></div><strong data-live="inventory"><?= number_format($metrics['inventory']) ?></strong><small><span data-live="low_stock_count"><?= count($lowStock) ?></span> products need attention</small><div class="metric-accent accent-purple"></div></article>
                </section>
                <section class="panel table-panel cashier-directory">
                    <div class="table-toolbar">
                        <h2>Cashiers</h2>
                        <a class="button button-quiet" href="index.php?page=team">Manage cashier accounts</a>
                    </div>
                    <div class="table-wrap"><table>
                        <thead><tr><th scope="col">NAME</th><th scope="col">CASHIER ID</th><th scope="col">STATUS</th></tr></thead>
                        <tbody>
                        <?php if (!$cashiers): ?><tr><td colspan="3" class="empty-cell">No cashier accounts yet.</td></tr><?php endif; ?>
                        <?php foreach ($cashiers as $cashier): ?>
                            <tr>
                                <td><strong><?= e($cashier['name']) ?></strong></td>
                                <td><?= e(cashier_number((int)$cashier['id'])) ?></td>
                                <td><?= (int)$cashier['is_active'] ? 'Active' : 'Inactive' ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                </section>
                <section class="dashboard-grid">
                    <article class="panel chart-panel"><div class="panel-heading"><div><h2>Sales overview</h2><p>Revenue trend over the last six months</p></div><span class="range-pill">6 months <i class="fi fi-rr-angle-small-down" aria-hidden="true"></i></span></div><div class="chart-wrap"><canvas id="salesChart" aria-label="Sales revenue for the last six months" role="img"></canvas><div class="chart-labels"><?php foreach ($chartLabels as $label): ?><span><?= e($label) ?></span><?php endforeach; ?></div></div><script type="application/json" id="chartData"><?= json_encode(['labels' => $chartLabels, 'values' => $chartValues], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script></article>
                    <article class="panel"><div class="panel-heading"><div><h2>Stock alerts</h2><p>Products at or below reorder level</p></div><a class="text-link" href="index.php?page=products">View all <i class="fi fi-rr-arrow-right" aria-hidden="true"></i></a></div><div class="alert-list" id="dashboardLowStock"><?php if (!$lowStock): ?><div class="empty-inline"><span><i class="fi fi-rr-check-circle" aria-hidden="true"></i></span><div><strong>Stock looks healthy</strong><small>No products need restocking.</small></div></div><?php else: foreach ($lowStock as $product): ?><div class="alert-row"><span class="product-dot"><?= e(strtoupper(substr($product['name'],0,1))) ?></span><span class="alert-copy"><strong><?= e($product['name']) ?></strong><small><?= e($product['sku']) ?></small></span><span class="stock-badge"><?= (int)$product['stock_quantity'] ?> left</span></div><?php endforeach; endif; ?></div></article>
                </section>
                <section class="dashboard-grid lower-grid">
                    <article class="panel"><div class="panel-heading"><div><h2>Recent sales</h2><p>Your latest completed transactions</p></div><a class="text-link" href="index.php?page=sales">See all <i class="fi fi-rr-arrow-right" aria-hidden="true"></i></a></div><div class="table-wrap"><table><thead><tr><th>RECEIPT</th><th>CUSTOMER</th><th>DATE</th><th class="align-right">TOTAL</th></tr></thead><tbody id="dashboardRecentSales"><?php if (!$latestSales): ?><tr><td colspan="4" class="empty-cell">No sales recorded yet.</td></tr><?php else: foreach ($latestSales as $sale): ?><tr><td><strong class="receipt"><?= e($sale['receipt_number']) ?></strong></td><td><?= e($sale['customer_name'] ?: 'Walk-in') ?></td><td><?= e(date('M j, g:i a', strtotime($sale['created_at']))) ?></td><td class="align-right"><?= money($sale['total']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div></article>
                    <article class="panel"><div class="panel-heading"><div><h2>Expiry watch</h2><p>Products expiring in the next 30 days</p></div><span class="soft-count" id="expiringCount"><?= count($expiring) ?> products</span></div><div class="alert-list" id="dashboardExpiring"><?php if (!$expiring): ?><div class="empty-inline"><span><i class="fi fi-rr-check-circle" aria-hidden="true"></i></span><div><strong>Nothing expiring soon</strong><small>No products expire within 30 days.</small></div></div><?php else: foreach ($expiring as $product): ?><div class="alert-row"><span class="product-dot expiry-dot"><i class="fi fi-rr-exclamation" aria-hidden="true"></i></span><span class="alert-copy"><strong><?= e($product['name']) ?></strong><small><?= (int)$product['stock_quantity'] ?> units on hand</small></span><span class="expiry-date"><?= e(date('M j', strtotime($product['expiry_date']))) ?></span></div><?php endforeach; endif; ?></div></article>
                </section>
            <?php elseif ($page === 'products'): ?>
                <div class="page-heading"><div><span class="eyebrow">INVENTORY CONTROL</span><h1>Products</h1><p>Keep stock, prices, and expiration dates up to date.</p></div><button class="button button-primary" data-modal-open="productModal"><i class="fi fi-rr-plus" aria-hidden="true"></i> Add product</button></div>
                <section class="panel table-panel"><div class="table-toolbar"><form class="search-form"><input type="hidden" name="page" value="products"><span><i class="fi fi-rr-search" aria-hidden="true"></i></span><input name="q" value="<?= e($search) ?>" placeholder="Search name, SKU, or category"><button>Search</button></form><span class="result-count"><?= count($rows) ?> products</span></div><div class="table-wrap"><table><thead><tr><th style="width:48px">IMAGE</th><th>PRODUCT</th><th>SKU</th><th>BRAND</th><th>CATEGORY</th><th>COST / PRICE</th><th>STOCK</th><th>EXPIRY</th><th></th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="9" class="empty-cell">No products found. Add your first product to start tracking inventory.</td></tr><?php else: foreach ($rows as $product): $isLow = (int)$product['stock_quantity'] <= (int)$product['reorder_level']; ?><tr><td><?php if (!empty($product['image'])): ?><img src="<?= e($product['image']) ?>" alt="" class="table-thumb"><?php else: ?><div class="thumb-placeholder"><i class="fi fi-rr-boxes" aria-hidden="true"></i></div><?php endif; ?></td><td><strong><?= e($product['name']) ?></strong><small class="cell-sub"><?= e($product['supplier_name'] ?: 'No supplier') ?></small></td><td><?= e($product['sku']) ?></td><td><?= e($product['brand_name'] ?: '—') ?></td><td><span class="category-pill"><?= e($product['category']) ?></span></td><td><?= money($product['cost_price']) ?><small class="cell-sub">Sell <?= money($product['selling_price']) ?></small></td><td><span class="stock-badge <?= $isLow?'stock-low':'' ?>"><?= (int)$product['stock_quantity'] ?><?= $isLow?' · low':'' ?></span></td><td><?= e($product['expiry_date'] ? date('M j, Y', strtotime($product['expiry_date'])) : '—') ?></td><td><div class="row-actions"><button type="button" class="icon-action edit-product" data-product="<?= e(json_encode($product, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>" aria-label="Edit <?= e($product['name']) ?>"><i class="fi fi-rr-pencil" aria-hidden="true"></i></button><form method="post" onsubmit="return confirm('Remove this product from active inventory?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="deactivate_product"><input type="hidden" name="return_page" value="products"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button class="icon-action danger-action" title="Deactivate product"><i class="fi fi-rr-cross" aria-hidden="true"></i></button></form></div></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
            <?php elseif ($page === 'sales'): ?>
                <div class="page-heading"><div><span class="eyebrow">POINT OF SALE</span><h1><?= $isAdmin ? 'Sales' : 'My sales' ?></h1><p>Record transactions and keep your product quantities accurate.</p></div><button class="button button-primary" data-modal-open="saleModal"><i class="fi fi-rr-plus" aria-hidden="true"></i> Record a sale</button></div>
                <section class="metric-grid compact-metrics"><article class="metric-card"><div class="metric-top"><span>Today's sales</span><span class="metric-icon green"><i class="fi fi-rr-chart-histogram" aria-hidden="true"></i></span></div><strong><?= money($todaySales) ?></strong><small>Completed today</small></article><article class="metric-card"><div class="metric-top"><span>This month's sales</span><span class="metric-icon blue"><i class="fi fi-rr-chart-histogram" aria-hidden="true"></i></span></div><strong><?= money($metrics['revenue']) ?></strong><small><?= $metrics['sales_count'] ?> transactions</small></article></section>
                <section class="panel table-panel"><div class="table-toolbar"><form class="search-form"><input type="hidden" name="page" value="sales"><span><i class="fi fi-rr-search" aria-hidden="true"></i></span><input name="q" value="<?= e($search) ?>" placeholder="Search receipt or customer"><button>Search</button></form><span class="result-count">Latest 100 transactions</span></div><div class="table-wrap"><table><thead><tr><th>RECEIPT</th><th>CUSTOMER</th><th>ITEMS</th><th>PAYMENT</th><th>CASHIER</th><th>DATE</th><th class="align-right">TOTAL</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="7" class="empty-cell">No sales recorded. Use “Record a sale” to start.</td></tr><?php else: foreach ($rows as $sale): ?><tr><td><strong class="receipt"><?= e($sale['receipt_number']) ?></strong></td><td><?= e($sale['customer_name'] ?: 'Walk-in') ?></td><td><?= (int)$sale['item_count'] ?> item<?= (int)$sale['item_count']===1?'':'s' ?></td><td><span class="category-pill"><?= e(ucfirst(str_replace('_',' ',$sale['payment_method']))) ?></span></td><td><?= e($sale['staff_name']) ?></td><td><?= e(date('M j, Y g:i a', strtotime($sale['created_at']))) ?></td><td class="align-right"><strong><?= money($sale['total']) ?></strong></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
            <?php elseif ($page === 'expenses'): ?>
                <div class="page-heading"><div><span class="eyebrow">COST CONTROL</span><h1>Expenses</h1><p>Record business spending so your profit stays accurate.</p></div><button class="button button-primary" data-modal-open="expenseModal"><i class="fi fi-rr-plus" aria-hidden="true"></i> Add expense</button></div>
                <section class="metric-grid compact-metrics"><article class="metric-card"><div class="metric-top"><span>This month's expenses</span><span class="metric-icon orange"><i class="fi fi-rr-wallet" aria-hidden="true"></i></span></div><strong><?= money($metrics['expenses']) ?></strong><small>Month-to-date</small></article><article class="metric-card"><div class="metric-top"><span>All-time expenses</span><span class="metric-icon blue">₱</span></div><strong><?= money($allTimeExpenses) ?></strong><small>Across all recorded entries</small></article></section>
                <section class="panel table-panel"><div class="table-toolbar"><form class="search-form"><input type="hidden" name="page" value="expenses"><span><i class="fi fi-rr-search" aria-hidden="true"></i></span><input name="q" value="<?= e($search) ?>" placeholder="Search description or category"><button>Search</button></form><span class="result-count"><?= count($rows) ?> recent entries</span></div><div class="table-wrap"><table><thead><tr><th>DESCRIPTION</th><th>CATEGORY</th><th>RECORDED BY</th><th>DATE</th><th class="align-right">AMOUNT</th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="5" class="empty-cell">No expense entries yet.</td></tr><?php else: foreach ($rows as $expense): ?><tr><td><strong><?= e($expense['title']) ?></strong></td><td><span class="category-pill"><?= e($expense['category']) ?></span></td><td><?= e($expense['staff_name']) ?></td><td><?= e(date('M j, Y', strtotime($expense['expense_date']))) ?></td><td class="align-right"><strong><?= money($expense['amount']) ?></strong></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
            <?php elseif ($page === 'suppliers'): ?>
                <div class="page-heading"><div><span class="eyebrow">SUPPLIER</span><h1>Suppliers and distributors</h1><p>Keep the people and businesses that stock your shelves organized.</p></div><button class="button button-primary" data-modal-open="supplierModal"><i class="fi fi-rr-plus" aria-hidden="true"></i> Add supplier or distributor</button></div>
                <section class="panel table-panel"><div class="table-toolbar"><form class="search-form"><input type="hidden" name="page" value="suppliers"><span><i class="fi fi-rr-search" aria-hidden="true"></i></span><input name="q" value="<?= e($search) ?>" placeholder="Search name, contact or address"><button>Search</button></form><span class="result-count"><?= count($rows) ?> supply partners</span></div><div class="table-wrap"><table><thead><tr><th style="width:48px">LOGO</th><th>SUPPLY PARTNER</th><th>ADDRESS</th><th>CONTACT PERSON</th><th>PHONE</th><th>EMAIL</th><th>PRODUCTS</th><th></th></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="8" class="empty-cell">No suppliers or distributors found.</td></tr><?php else: foreach ($rows as $supplier): ?><tr><td><?php if (!empty($supplier['logo'])): ?><img src="<?= e($supplier['logo']) ?>" alt="" class="table-thumb"><?php else: ?><div class="thumb-placeholder"><i class="fi fi-rr-truck-side" aria-hidden="true"></i></div><?php endif; ?></td><td><strong><?= e($supplier['name']) ?></strong><small class="cell-sub"><?= e(ucfirst($supplier['partner_type'])) ?></small></td><td class="supplier-address"><?= e($supplier['address'] ?? '—') ?></td><td><?= e($supplier['contact_person'] ?: '—') ?></td><td><?= e($supplier['phone'] ?: '—') ?></td><td><?= e($supplier['email'] ?: '—') ?></td><td><?= (int)$supplier['product_count'] ?></td><td><button type="button" class="icon-action view-supplier" data-supplier="<?= e(json_encode($supplier, JSON_HEX_APOS | JSON_HEX_QUOT)) ?>" title="View supplier details" aria-label="View supplier details"><i class="fi fi-rr-eye" aria-hidden="true"></i></button></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
            <?php elseif ($page === 'customers'): ?>
                <div class="page-heading"><div><span class="eyebrow">CUSTOMER DIRECTORY</span><h1>Customers</h1><p>Build stronger relationships and find customer sales history easily.</p></div><button class="button button-primary" data-modal-open="customerModal"><i class="fi fi-rr-plus" aria-hidden="true"></i> Add customer</button></div>
                <section class="panel table-panel"><div class="table-toolbar"><form class="search-form"><input type="hidden" name="page" value="customers"><span><i class="fi fi-rr-search" aria-hidden="true"></i></span><input name="q" value="<?= e($search) ?>" placeholder="Search customers"><button>Search</button></form><span class="result-count"><?= count($rows) ?> customers</span></div><div class="table-wrap"><table><thead><tr><th>CUSTOMER</th><th>PHONE</th><th>EMAIL</th><th>SALES</th><th>ADDED</th><?php if ($isAdmin): ?><th>PORTAL ACCOUNT</th><?php endif; ?></tr></thead><tbody><?php if (!$rows): ?><tr><td colspan="<?= $isAdmin ? 6 : 5 ?>" class="empty-cell">No customers added yet. Walk-in sales do not require a customer profile.</td></tr><?php else: foreach ($rows as $customer): ?><tr><td><strong><?= e($customer['name']) ?></strong><small class="cell-sub"><?= $customer['customer_type'] === 'retail_store' ? 'Retail store' : 'Individual' ?></small></td><td><?= e($customer['phone'] ?: '—') ?></td><td><?= e($customer['email'] ?: '—') ?></td><td><?= (int)$customer['sales_count'] ?></td><td><?= e(date('M j, Y', strtotime($customer['created_at']))) ?></td>
<?php if ($isAdmin): ?>
    <td>
        <?php if ($customer['portal_email']): ?><small class="cell-sub"><?= e($customer['portal_email']) ?></small><?php endif; ?>
        <button type="button" class="button button-quiet manage-customer-account" data-modal-open="customerAccountModal"
            data-customer-id="<?= (int)$customer['id'] ?>" data-customer-name="<?= e($customer['name']) ?>"
            data-customer-email="<?= e($customer['portal_email'] ?? $customer['email'] ?? '') ?>">
            <?= $customer['portal_email'] ? 'Reset sign-in' : 'Create account' ?>
        </button>
    </td>
<?php endif; ?>
</tr><?php endforeach; endif; ?></tbody></table></div></section>
            <?php elseif ($page === 'reports'): ?>
                <div class="page-heading"><div><span class="eyebrow">BUSINESS PERFORMANCE</span><h1>Reports</h1><p>Understand the money coming in, going out, and what you keep.</p></div><span class="range-pill">All time</span></div>
                <section class="metric-grid"><article class="metric-card"><div class="metric-top"><span>Gross sales</span><span class="metric-icon green"><i class="fi fi-rr-chart-histogram" aria-hidden="true"></i></span></div><strong><?= money($allTimeSales) ?></strong><small>Revenue recorded</small></article><article class="metric-card"><div class="metric-top"><span>Product costs</span><span class="metric-icon orange"><i class="fi fi-rr-boxes" aria-hidden="true"></i></span></div><strong><?= money($allTimeCosts) ?></strong><small>Cost of goods sold</small></article><article class="metric-card"><div class="metric-top"><span>Operating expenses</span><span class="metric-icon blue"><i class="fi fi-rr-wallet" aria-hidden="true"></i></span></div><strong><?= money($allTimeExpenses) ?></strong><small>Expense entries</small></article><article class="metric-card"><div class="metric-top"><span>Net profit</span><span class="metric-icon purple"><i class="fi fi-rr-coins" aria-hidden="true"></i></span></div><strong class="<?= $allTimeProfit<0?'negative':'' ?>"><?= money($allTimeProfit) ?></strong><small>Sales less product costs and expenses</small></article></section>
                <section class="dashboard-grid"><article class="panel chart-panel"><div class="panel-heading"><div><h2>Revenue trend</h2><p>Monthly sales for the last six months</p></div></div><div class="chart-wrap report-chart"><canvas id="salesChart" aria-label="Monthly revenue chart" role="img"></canvas><div class="chart-labels"><?php foreach ($chartLabels as $label): ?><span><?= e($label) ?></span><?php endforeach; ?></div></div><script type="application/json" id="chartData"><?= json_encode(['labels' => $chartLabels, 'values' => $chartValues], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script></article><article class="panel"><div class="panel-heading"><div><h2>Expenses by category</h2><p>This month</p></div></div><?php if (!$monthExpenses): ?><div class="empty-inline"><span><i class="fi fi-rr-coins" aria-hidden="true"></i></span><div><strong>No expense data</strong><small>Recorded expenses appear here.</small></div></div><?php else: $maxExpense = max(array_column($monthExpenses, 'amount')); foreach ($monthExpenses as $expense): ?><div class="expense-breakdown"><div><span><?= e($expense['category']) ?></span><strong><?= money($expense['amount']) ?></strong></div><div class="progress-track"><span style="width:<?= $maxExpense > 0 ? round((float)$expense['amount'] / $maxExpense * 100) : 0 ?>%"></span></div></div><?php endforeach; endif; ?></article></section>
            <?php elseif ($page === 'orders'): ?>
                <?php require __DIR__ . '/purchase-orders.php'; ?>
            <?php elseif ($page === 'stocks'): ?>
                <?php require __DIR__ . '/stocks.php'; ?>
            <?php elseif ($page === 'demovisitors'): ?>
                <?php $demoRender = 'visitors'; require __DIR__ . '/demo.php'; ?>
            <?php elseif ($page === 'deliveries'): ?>
                <?php require __DIR__ . '/deliveries.php'; ?>
            <?php elseif ($page === 'planning'): ?>
                <?php require __DIR__ . '/planning.php'; ?>
            <?php elseif ($page === 'team'): ?>
                <div class="page-heading"><div><span class="eyebrow">WORKSPACE SETTINGS</span><h1>Team access</h1><p>Add cashiers and store owners to this workspace.</p></div><button class="button button-primary" data-modal-open="userModal"><i class="fi fi-rr-plus" aria-hidden="true"></i> Add team member</button></div>
                <section class="panel table-panel"><div class="table-toolbar"><div><strong>People with access</strong><p class="muted">Only store owners can manage team accounts.</p></div><span class="result-count"><?= count($rows) ?> users</span></div><div class="table-wrap"><table><thead><tr><th>NAME</th><th>CASHIER ID</th><th>EMAIL</th><th>ROLE</th><th>STATUS</th><th>ADDED</th><th></th></tr></thead><tbody><?php foreach ($rows as $member): ?><tr><td><div style="display:flex;align-items:center;gap:10px;"><?php if (!empty($member['profile_image'])): ?><img src="<?= e($member['profile_image']) ?>" alt="" class="table-thumb" style="width:28px;height:28px;border-radius:50%"><?php else: ?><span class="avatar" style="width:28px;height:28px;font-size:11px"><?= e(strtoupper(substr($member['name'],0,1))) ?></span><?php endif; ?><strong><?= e($member['name']) ?><?= (int)$member['id'] === (int)current_user()['id'] ? ' (you)' : '' ?></strong></div></td><td><?= $member['role'] === 'staff' ? e(cashier_number((int)$member['id'])) : '—' ?></td><td><?= e($member['email']) ?></td><td><span class="category-pill"><?= e(role_label($member['role'])) ?></span></td><td><span class="status-dot"><?= (int)$member['is_active'] ? 'Active' : 'Inactive' ?></span></td><td><?= e(date('M j, Y', strtotime($member['created_at']))) ?></td><td><button type="button" class="icon-action reset-user" data-user-id="<?= (int)$member['id'] ?>" data-user-name="<?= e($member['name']) ?>" aria-label="Reset password for <?= e($member['name']) ?>"><i class="fi fi-rr-lock-alt" aria-hidden="true"></i></button></td></tr><?php endforeach; ?></tbody></table></div></section>
            <?php elseif ($page === 'install'): ?>
                <?php require __DIR__ . '/mobile-install.php'; ?>
            <?php elseif ($page === 'profile'): ?>
                <div class="page-heading"><div><span class="eyebrow">ACCOUNT SETTINGS</span><h1>My profile</h1><p>Manage your sign-in details and personal information.</p></div></div>
                <div class="profile-grid"><section class="panel form-panel"><div class="panel-heading"><div><h2>Personal information</h2><p>Update your account details and profile photo.</p></div></div><form method="post" class="stack-form" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_profile"><input type="hidden" name="return_page" value="profile"><div class="profile-avatar-row"><?php if (!empty(current_user()['profile_image'])): ?><img src="<?= e(current_user()['profile_image']) ?>" alt="Avatar" class="profile-preview-avatar"><?php else: ?><span class="avatar profile-preview-initials"><?= e(strtoupper(substr(current_user()['name'], 0, 1))) ?></span><?php endif; ?><label style="flex:1">Profile photo <small class="optional">(optional)</small><input type="file" name="profile_image" accept="image/*"></label></div><label>Full name<input name="name" value="<?= e(current_user()['name']) ?>" required></label><label>Email address<input type="email" name="email" value="<?= e(current_user()['email']) ?>" required></label><div class="profile-role">Account role <span class="category-pill"><?= e(role_label(current_user()['role'])) ?></span></div><?php if (!$isAdmin): ?><div class="profile-role">Cashier ID <strong><?= e(cashier_number((int)current_user()['id'])) ?></strong></div><?php endif; ?><button class="button button-primary">Save changes</button></form></section><section class="panel form-panel"><div class="panel-heading"><div><h2>Change password</h2><p>Choose a strong password with at least 8 characters.</p></div></div><form method="post" class="stack-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="change_password"><input type="hidden" name="return_page" value="profile"><label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label><label>New password<input type="password" name="new_password" minlength="8" autocomplete="new-password" required></label><button class="button button-primary">Update password</button></form></section></div>
            <?php endif; ?>
        </div>
    </main>
</div>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
<?php if ($page === 'products'): ?>
<dialog class="modal" id="productModal"><form method="post" class="modal-form" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_product"><input type="hidden" name="return_page" value="products"><input type="hidden" name="id" id="productId" value=""><div class="modal-heading"><div><span class="eyebrow">INVENTORY ITEM</span><h2 id="productModalTitle">Add product</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><div class="modal-fields"><label>Product name<input id="productName" name="name" required></label><label>SKU / code<input id="productSku" name="sku" required></label><label>Brand name<input id="productBrand" name="brand_name" maxlength="120"></label><label>Category<input id="productCategory" name="category" value="General"></label><label>Supplier<select id="productSupplier" name="supplier_id"><option value="">No supplier</option><?php foreach ($supplierOptions as $supplier): ?><option value="<?= (int)$supplier['id'] ?>"><?= e($supplier['name']) ?></option><?php endforeach; ?></select></label><label>Cost price (₱)<input id="productCost" type="number" name="cost_price" min="0" step="0.01" required></label><label>Selling price (₱)<input id="productPrice" type="number" name="selling_price" min="0" step="0.01" required></label><label>Stock quantity<input id="productStock" type="number" name="stock_quantity" min="0" step="1" required></label><label>Reorder level<input id="productReorder" type="number" name="reorder_level" min="0" step="1" value="5" required></label><label>Expiry date <small class="optional">(optional)</small><input id="productExpiry" type="date" name="expiry_date"></label><label>Product photo <small class="optional">(optional)</small><input id="productImage" type="file" name="product_image" accept="image/*"></label></div><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Save product</button></div></form></dialog>
<?php elseif ($page === 'sales'): ?>
<dialog class="modal" id="saleModal"><form method="post" class="modal-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_sale"><input type="hidden" name="return_page" value="sales"><div class="modal-heading"><div><span class="eyebrow">NEW TRANSACTION</span><h2>Record a sale</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><div class="modal-fields one-column"><label>Product<select name="product_id" required><option value="">Select in-stock product</option><?php foreach ($productOptions as $product): ?><option value="<?= (int)$product['id'] ?>"><?= e($product['name']) ?> · <?= e($product['sku']) ?> · <?= (int)$product['stock_quantity'] ?> available · <?= money($product['selling_price']) ?></option><?php endforeach; ?></select></label><label>Quantity<input type="number" name="quantity" min="1" step="1" value="1" required></label><label>Customer <small class="optional">(optional for walk-in)</small><select name="customer_id"><option value="">Walk-in customer</option><?php foreach ($customerOptions as $customer): ?><option value="<?= (int)$customer['id'] ?>"><?= e($customer['name']) ?></option><?php endforeach; ?></select></label><?php if ($isAdmin): ?><label>Recorded by / Cashier<select name="user_id"><?php foreach ($userOptions as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)$u['id'] === (int)current_user()['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e(ucfirst($u['role'])) ?>)</option><?php endforeach; ?></select></label><?php endif; ?><label>Payment method<select name="payment_method" required><option value="cash">Cash</option><option value="gcash">GCash</option><option value="card">Card</option><option value="bank_transfer">Bank transfer</option></select></label></div><p class="modal-hint">Stock is reduced automatically when the sale is saved.</p><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Complete sale</button></div></form></dialog>
<?php elseif ($page === 'expenses'): ?>
<dialog class="modal" id="expenseModal"><form method="post" class="modal-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_expense"><input type="hidden" name="return_page" value="expenses"><div class="modal-heading"><div><span class="eyebrow">BUSINESS SPENDING</span><h2>Record expense</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><div class="modal-fields one-column"><label>Description<input name="title" placeholder="e.g. Electricity bill" required></label><label>Category<select name="category"><option>Utilities</option><option>Rent</option><option>Transportation</option><option>Supplies</option><option>Payroll</option><option>Marketing</option><option>Other</option></select></label><label>Amount (₱)<input type="number" name="amount" min="0.01" step="0.01" required></label><label>Expense date<input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" required></label><?php if ($isAdmin): ?><label>Recorded by<select name="user_id"><?php foreach ($userOptions as $u): ?><option value="<?= (int)$u['id'] ?>" <?= (int)$u['id'] === (int)current_user()['id'] ? 'selected' : '' ?>><?= e($u['name']) ?> (<?= e(ucfirst($u['role'])) ?>)</option><?php endforeach; ?></select></label><?php endif; ?><label>Notes <small class="optional">(optional)</small><textarea name="notes" rows="3"></textarea></label></div><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Save expense</button></div></form></dialog>
<?php elseif ($page === 'suppliers'): ?>
<dialog class="modal" id="supplierModal"><form method="post" class="modal-form" enctype="multipart/form-data"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_supplier"><input type="hidden" name="return_page" value="suppliers"><div class="modal-heading"><div><span class="eyebrow">SUPPLIER</span><h2>Add supplier or distributor</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><div class="modal-fields one-column"><label>Business name<input name="name" required></label><label>Partner type<select name="partner_type"><option value="supplier">Supplier</option><option value="distributor">Distributor</option></select></label><label>Contact person<input name="contact_person"></label><label>Phone<input name="phone" type="tel"></label><label>Email<input name="email" type="email"></label><label>Supplier address<input name="address" maxlength="255" autocomplete="street-address"></label><label>Partner logo icon <small class="optional">(optional)</small><input name="supplier_logo" type="file" accept="image/*"></label></div><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Add supplier or distributor</button></div></form></dialog>
<dialog class="modal" id="supplierDetailsModal"><div class="modal-form"><div class="modal-heading"><div><span class="eyebrow">SUPPLIER DETAILS</span><h2 id="viewSupplierName">Supplier</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><div class="supplier-detail-card"><div id="viewSupplierLogoWrap"></div><div class="supplier-detail-info"><p><strong>Contact Person:</strong> <span id="viewSupplierContact"></span></p><p><strong>Phone:</strong> <span id="viewSupplierPhone"></span></p><p><strong>Email:</strong> <span id="viewSupplierEmail"></span></p><p><strong>Address:</strong> <span id="viewSupplierAddress"></span></p></div></div>
<form method="post" class="stack-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="update_supplier_address">
    <input type="hidden" name="return_page" value="suppliers">
    <input type="hidden" name="supplier_id" id="supplierAddressId">
    <label>Supplier address<input name="address" id="supplierAddress" maxlength="255" autocomplete="street-address"></label>
    <button class="button button-primary">Save address</button>
</form><h3 style="font-size:12px;margin:18px 0 8px;font-weight:700">Supplied Products (<span id="viewSupplierProductCount">0</span>)</h3><div class="table-wrap" style="max-height:220px;overflow-y:auto"><table><thead><tr><th>PRODUCT</th><th>SKU</th><th>CATEGORY</th><th>STOCK</th><th class="align-right">PRICE</th></tr></thead><tbody id="viewSupplierProductsList"></tbody></table></div><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Close</button></div></div></dialog>
<?php elseif ($page === 'customers'): ?>
<?php if ($isAdmin): ?>
<dialog class="modal" id="customerAccountModal">
    <form method="post" class="modal-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save_customer_account">
        <input type="hidden" name="return_page" value="customers">
        <input type="hidden" name="customer_id" id="portalCustomerId">
        <div class="modal-heading">
            <div><h2>Customer portal account</h2><p id="portalCustomerName"></p></div>
            <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
        </div>
        <div class="modal-fields one-column">
            <label>Sign-in email<input name="email" id="portalCustomerEmail" type="email" maxlength="190" required></label>
            <label>Temporary password<input name="password" type="password" minlength="8" maxlength="72" autocomplete="new-password" required></label>
        </div>
        <div class="modal-actions"><button class="button button-primary">Save customer account</button></div>
    </form>
</dialog>
<?php endif; ?>
<dialog class="modal" id="customerModal"><form method="post" class="modal-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_customer"><input type="hidden" name="return_page" value="customers"><div class="modal-heading"><div><span class="eyebrow">CUSTOMER DIRECTORY</span><h2>Add customer</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><div class="modal-fields one-column"><label>Customer or store name<input name="name" required></label><label>Customer type<select name="customer_type"><option value="individual">Individual</option><option value="retail_store">Retail store</option></select></label><label>Phone<input name="phone" type="tel"></label><label>Email<input name="email" type="email"></label></div><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Add customer</button></div></form></dialog>
<?php elseif ($page === 'team'): ?>
<dialog class="modal" id="userModal"><form method="post" class="modal-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="add_user"><input type="hidden" name="return_page" value="team"><div class="modal-heading"><div><span class="eyebrow">WORKSPACE ACCESS</span><h2>Add team member</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><div class="modal-fields one-column"><label>Full name<input name="name" required></label><label>Email address<input name="email" type="email" required></label><label>Temporary password<input name="password" type="password" minlength="8" required><small>Share this securely; the team member can change it in My profile.</small></label><label>Role<select name="role"><option value="staff">Cashier — record business activity</option><option value="admin">Store owner — manage users and business data</option></select></label></div><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Create account</button></div></form></dialog>
<dialog class="modal" id="resetPasswordModal"><form method="post" class="modal-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="reset_user_password"><input type="hidden" name="return_page" value="team"><input type="hidden" name="user_id" id="resetUserId"><div class="modal-heading"><div><span class="eyebrow">ACCOUNT RECOVERY</span><h2>Reset team password</h2></div><button type="button" class="modal-close" data-modal-close><i class="fi fi-rr-cross" aria-hidden="true"></i></button></div><p class="muted">Set a temporary password for <strong id="resetUserName"></strong> and share it with them privately.</p><div class="modal-fields one-column"><label>Temporary password<input name="new_password" type="password" minlength="8" autocomplete="new-password" required><small>At least 8 characters. The team member can update it after signing in.</small></label></div><div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Reset password</button></div></form></dialog>
<?php endif; ?>
<script src="assets/app.js"></script>
<?php if ($page === 'planning' && $isAdmin): ?>
<link rel="stylesheet" href="assets/prediction.css">
<script defer src="https://cdn.jsdelivr.net/npm/chart.js@4.4.9/dist/chart.umd.min.js"></script>
<script defer src="assets/prediction.js"></script>
<?php endif; ?>
</body></html>
