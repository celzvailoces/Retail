<?php
if (!isset($page) || $page !== 'planning') {
    http_response_code(404);
    exit;
}

$today = new DateTimeImmutable($pdo->query('SELECT CURRENT_DATE')->fetchColumn());
$todayKey = $today->format('Y-m-d');
$expiryCutoff = $today->modify('+30 days')->format('Y-m-d');
$products = $pdo->query('SELECT id, name, sku, stock_quantity, reorder_level, expiry_date, cost_price, created_at
    FROM products WHERE is_active = 1 ORDER BY name, id')->fetchAll();
$liveForecast = $liveForecast ?? false;
if ($isAdmin) {
    require_once __DIR__ . '/forecasting.php';
    $predictionDashboard = planning_forecasts($pdo, $products, $today);
    if (!$liveForecast) {
        $receipts = $pdo->query('SELECT r.id, p.name, r.quantity, u.name AS recorded_by, r.created_at
            FROM stock_receipts r JOIN products p ON p.id = r.product_id JOIN users u ON u.id = r.user_id
            ORDER BY r.id DESC LIMIT 20')->fetchAll();
    }
} else {
    $statement = $pdo->prepare('SELECT payment_method, COUNT(*) AS transactions, SUM(total) AS total
        FROM sales WHERE user_id = ? AND created_at >= ? AND created_at < ?
        GROUP BY payment_method ORDER BY payment_method');
    $statement->execute([(int)current_user()['id'], $todayKey, $today->modify('+1 day')->format('Y-m-d')]);
    $shiftSales = $statement->fetchAll();
}

?>
<?php if (!$liveForecast): ?>
<div class="page-heading">
    <div>
        <h1><?= e($pageTitles[$page]) ?></h1>
        <p><?= $isAdmin ? 'See expected sales and check which items need restocking.' : 'Review your sales today and see which products need attention.' ?></p>
    </div>
    <?php if (!$isAdmin): ?><a class="button button-primary" href="index.php?page=sales">Go to sales</a><?php endif; ?>
    <?php if ($isAdmin): ?>
        <div class="prediction-actions">
            <button class="button button-primary" type="button" id="runPrediction">Run prediction</button>
            <small class="muted" id="forecastStatus" role="status">Forecast updates automatically</small>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($isAdmin): ?>
    <?php require __DIR__ . '/prediction-dashboard.php'; ?>
<?php else: ?>
    <section class="panel table-panel">
        <div class="table-toolbar"><div><h2>My sales today</h2><p class="muted"><?= e($today->format('M j, Y')) ?></p></div><strong><?= money(array_sum(array_column($shiftSales, 'total'))) ?></strong></div>
        <div class="table-wrap"><table>
            <thead><tr><th>PAYMENT</th><th>TRANSACTIONS</th><th class="align-right">TOTAL</th></tr></thead>
            <tbody>
            <?php if (!$shiftSales): ?><tr><td colspan="3" class="empty-cell">You have no sales recorded today.</td></tr><?php endif; ?>
            <?php foreach ($shiftSales as $sale): ?>
                <tr><td><?= e(ucfirst(str_replace('_', ' ', $sale['payment_method']))) ?></td><td><?= (int)$sale['transactions'] ?></td><td class="align-right"><?= money($sale['total']) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
<?php endif; ?>

<?php if (!$isAdmin): ?>
<?php $stockWork = array_filter($products, static fn(array $product): bool =>
    (int)$product['stock_quantity'] <= (int)$product['reorder_level'] ||
    ((int)$product['stock_quantity'] > 0 && $product['expiry_date'] && $product['expiry_date'] <= $expiryCutoff)); ?>
<section class="panel table-panel">
    <div class="table-toolbar"><div><h2>Items to check</h2><p class="muted">Review low stock and products expiring within 30 days.</p></div></div>
    <div class="table-wrap"><table>
        <thead><tr><th>PRODUCT</th><th>IN STOCK</th><th>MINIMUM STOCK</th><th>EXPIRY</th></tr></thead>
        <tbody>
        <?php if (!$stockWork): ?><tr><td colspan="4" class="empty-cell">No products need attention.</td></tr><?php endif; ?>
        <?php foreach ($stockWork as $product): ?>
            <tr>
                <td><strong><?= e($product['name']) ?></strong><br><span class="muted"><?= e($product['sku']) ?></span></td>
                <td><?= (int)$product['stock_quantity'] ?></td>
                <td><?= (int)$product['reorder_level'] ?></td>
                <td><?= e($product['expiry_date'] ?: 'No expiry date') ?><?= $product['expiry_date'] && $product['expiry_date'] < $todayKey ? ' (expired)' : '' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<?php if ($isAdmin && !$liveForecast): ?>
    <section class="panel table-panel">
        <div class="table-toolbar"><div><h2>Recent deliveries</h2></div>
            <?php if ($products): ?><button type="button" class="button button-primary" data-modal-open="stockReceiptModal">Add delivery</button><?php endif; ?>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th>PRODUCT</th><th>UNITS</th><th>DELIVERY REFERENCE</th><th>RECORDED BY</th><th>DATE</th></tr></thead>
            <tbody>
            <?php if (!$receipts): ?><tr><td colspan="5" class="empty-cell">No stock receipts recorded.</td></tr><?php endif; ?>
            <?php foreach ($receipts as $receipt): ?><tr><td><?= e($receipt['name']) ?></td><td><?= (int)$receipt['quantity'] ?></td><td><?= e(delivery_reference((int)$receipt['id'])) ?></td><td><?= e($receipt['recorded_by']) ?></td><td><?= e($receipt['created_at']) ?></td></tr><?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
    <?php if ($products): ?>
        <dialog class="modal" id="stockReceiptModal">
            <form method="post" class="modal-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="receive_stock">
                <input type="hidden" name="return_page" value="planning">
                <input type="hidden" name="request_id" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <div class="modal-heading"><h2>Receive stock</h2><button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button></div>
                <div class="modal-fields one-column">
                    <label>Product<select name="product_id" required><option value="">Select a product</option>
                        <?php foreach ($products as $product): ?><option value="<?= (int)$product['id'] ?>"><?= e($product['name'] . ' · ' . $product['sku']) ?></option><?php endforeach; ?>
                    </select></label>
                    <label>Delivered units<input type="number" name="quantity" min="1" max="1000000" step="1" required></label>
                    <p class="modal-hint">RetailHubPh assigns the delivery reference when you save.</p>
                </div>
                <div class="modal-actions"><button type="button" class="button button-quiet" data-modal-close>Cancel</button><button class="button button-primary">Save receipt</button></div>
            </form>
        </dialog>
    <?php endif; ?>
<?php endif; ?>
