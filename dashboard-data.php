<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/inventory.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

if (!current_user()) {
    http_response_code(401);
    echo json_encode(['error' => 'Please sign in again to view live dashboard data.']);
    exit;
}
if (current_user()['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'The store owner dashboard is restricted to owners.']);
    exit;
}

try {
    $pdo = db();
    if (($_GET['stock_alert'] ?? '') === '1') {
        echo json_encode(['out_of_stock_count' => out_of_stock_count($pdo)], JSON_THROW_ON_ERROR);
        exit;
    }
    ensure_schema($pdo);

    $salesStatement = $pdo->query(
        "SELECT COALESCE(SUM(total),0) revenue, COALESCE(SUM(cost_total),0) costs, COUNT(*) sales_count
         FROM sales
         WHERE created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')"
    );
    $monthSales = $salesStatement->fetch();
    $expenses = (float)$pdo->query(
        "SELECT COALESCE(SUM(amount),0) FROM expenses
         WHERE expense_date >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01')
         AND expense_date <= CURRENT_DATE"
    )->fetchColumn();

    $monthlySales = $pdo->query(
        "SELECT DATE_FORMAT(created_at, '%Y-%m') month_key, COALESCE(SUM(total),0) revenue
         FROM sales
         WHERE created_at >= DATE_FORMAT(DATE_SUB(CURRENT_DATE, INTERVAL 5 MONTH), '%Y-%m-01')
         GROUP BY month_key ORDER BY month_key"
    )->fetchAll();
    $monthRows = [];
    foreach ($monthlySales as $row) {
        $monthRows[$row['month_key']] = (float)$row['revenue'];
    }

    $labels = [];
    $values = [];
    for ($i = 5; $i >= 0; $i--) {
        $month = (new DateTimeImmutable('first day of this month'))->modify("-$i months");
        $key = $month->format('Y-m');
        $labels[] = $month->format('M');
        $values[] = $monthRows[$key] ?? 0;
    }

    $lowStock = $pdo->query(
        'SELECT name, sku, stock_quantity, reorder_level FROM products
         WHERE is_active=1 AND stock_quantity<=reorder_level
         ORDER BY stock_quantity ASC LIMIT 6'
    )->fetchAll();
    $expiring = $pdo->query(
        'SELECT name, expiry_date, stock_quantity FROM products
         WHERE is_active=1 AND expiry_date BETWEEN CURRENT_DATE AND DATE_ADD(CURRENT_DATE, INTERVAL 30 DAY)
         ORDER BY expiry_date LIMIT 6'
    )->fetchAll();
    foreach ($expiring as &$product) {
        $product['expiry_label'] = date('M j', strtotime($product['expiry_date']));
    }
    unset($product);

    $latestSales = $pdo->query(
        'SELECT s.receipt_number, s.total, s.created_at, c.name customer_name
         FROM sales s LEFT JOIN customers c ON c.id=s.customer_id
         ORDER BY s.created_at DESC LIMIT 5'
    )->fetchAll();
    foreach ($latestSales as &$sale) {
        $sale['date_label'] = date('M j, g:i a', strtotime($sale['created_at']));
        $sale['customer_name'] = $sale['customer_name'] ?: 'Walk-in';
        $sale['total'] = (float)$sale['total'];
    }
    unset($sale);

    echo json_encode([
        'generated_at' => date('g:i:s a'),
        'metrics' => [
            'revenue' => (float)$monthSales['revenue'],
            'profit' => (float)$monthSales['revenue'] - (float)$monthSales['costs'] - $expenses,
            'expenses' => $expenses,
            'inventory' => (int)$pdo->query('SELECT COALESCE(SUM(stock_quantity),0) FROM products WHERE is_active=1')->fetchColumn(),
            'sales_count' => (int)$monthSales['sales_count'],
            'low_stock_count' => count($lowStock),
            'out_of_stock_count' => out_of_stock_count($pdo),
        ],
        'chart' => ['labels' => $labels, 'values' => $values],
        'low_stock' => $lowStock,
        'expiring' => $expiring,
        'latest_sales' => $latestSales,
    ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
} catch (Throwable $exception) {
    error_log((string)$exception);
    http_response_code(500);
    echo json_encode(['error' => 'Live dashboard data is temporarily unavailable.']);
}
