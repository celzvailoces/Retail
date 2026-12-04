<?php
if (($page ?? '') !== 'stocks' || empty($isAdmin)) {
    http_response_code(404);
    exit;
}

$products = $pdo->query(
    'SELECT id, sku, name, brand_name, stock_quantity, reorder_level FROM products WHERE is_active=1 ORDER BY name, id'
)->fetchAll();
$onlyOutOfStock = ($_GET['filter'] ?? '') === 'out';
$outOfStock = array_filter($products, static fn(array $product): bool => (int)$product['stock_quantity'] === 0);
$visibleProducts = $onlyOutOfStock ? $outOfStock : $products;
$movements = $pdo->query(
    "SELECT m.*, p.name AS product_name, p.sku, u.name AS recorded_by
     FROM (
         (SELECT id, product_id, user_id, quantity, created_at, 'in' AS kind, NULL AS detail
          FROM stock_receipts ORDER BY created_at DESC, id DESC LIMIT 50)
         UNION ALL
         (SELECT id, product_id, user_id, quantity, created_at, 'out', reason COLLATE utf8mb4_general_ci
          FROM stock_issues ORDER BY created_at DESC, id DESC LIMIT 50)
         UNION ALL
         (SELECT i.id, i.product_id, s.user_id, i.quantity, s.created_at, 'sale', CONVERT(s.receipt_number USING utf8mb4) COLLATE utf8mb4_general_ci
          FROM sale_items i JOIN sales s ON s.id=i.sale_id
          ORDER BY s.created_at DESC, i.id DESC LIMIT 50)
     ) m JOIN products p ON p.id=m.product_id JOIN users u ON u.id=m.user_id
     ORDER BY m.created_at DESC, m.kind, m.id DESC LIMIT 50"
)->fetchAll();
?>
<div class="page-heading">
    <div><h1>Stocks</h1><p>Check quantities on hand and record stock coming in or going out.</p></div>
    <?php if ($products): ?>
        <div class="row-actions">
            <button type="button" class="button button-primary" data-modal-open="stockInModal">Stock in</button>
            <button type="button" class="button button-quiet" data-modal-open="stockOutModal">Stock out</button>
        </div>
    <?php endif; ?>
</div>
<section class="panel table-panel stock-balances">
    <div class="table-toolbar stock-filters">
        <h2><?= $onlyOutOfStock ? 'Out of stock' : 'On hand' ?></h2>
        <nav class="row-actions" aria-label="Filter stock">
            <a href="index.php?page=stocks" class="button <?= $onlyOutOfStock ? 'button-quiet' : 'button-primary' ?>" <?= $onlyOutOfStock ? '' : 'aria-current="page"' ?>>All stock</a>
            <a href="index.php?page=stocks&amp;filter=out" class="button <?= $onlyOutOfStock ? 'button-primary' : 'button-quiet' ?>" <?= $onlyOutOfStock ? 'aria-current="page"' : '' ?>>Out of stock (<?= count($outOfStock) ?>)</a>
        </nav>
    </div>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">PRODUCT</th><th scope="col">SKU</th><th scope="col">BRAND</th><th scope="col">UNITS</th></tr></thead>
        <tbody>
        <?php if (!$visibleProducts): ?><tr><td colspan="4" class="empty-cell"><?= $onlyOutOfStock ? 'No products are out of stock.' : 'Add a product to start tracking stock.' ?></td></tr><?php endif; ?>
        <?php foreach ($visibleProducts as $product): ?>
            <tr>
                <td><strong><?= e($product['name']) ?></strong></td>
                <td><?= e($product['sku']) ?></td>
                <td><?= e($product['brand_name'] ?? '—') ?></td>
                <td><span class="stock-badge <?= $product['stock_quantity'] <= $product['reorder_level'] ? 'stock-low' : '' ?>"><?= (int)$product['stock_quantity'] === 0 ? '0 · Out of stock' : (int)$product['stock_quantity'] ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<section class="panel table-panel">
    <div class="table-toolbar"><h2>Recent stock movements</h2><span class="result-count">Latest 50 movements</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th scope="col">DATE</th><th scope="col">PRODUCT</th><th scope="col">TYPE</th><th scope="col">UNITS</th><th scope="col">REFERENCE OR REASON</th><th scope="col">RECORDED BY</th></tr></thead>
        <tbody>
        <?php if (!$movements): ?><tr><td colspan="6" class="empty-cell">No stock movements recorded yet.</td></tr><?php endif; ?>
        <?php foreach ($movements as $movement): ?>
            <?php $incoming = $movement['kind'] === 'in'; ?>
            <tr>
                <td><?= e($movement['created_at']) ?></td>
                <td><?= e($movement['product_name']) ?><small class="cell-sub"><?= e($movement['sku']) ?></small></td>
                <td><?= $incoming ? 'Stock in' : ($movement['kind'] === 'sale' ? 'Sale' : 'Stock out') ?></td>
                <td><?= $incoming ? '+' : '−' ?><?= (int)$movement['quantity'] ?></td>
                <td><?= e($incoming ? delivery_reference((int)$movement['id']) : $movement['detail']) ?></td>
                <td><?= e($movement['recorded_by']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php if ($products): ?>
    <?php foreach ([true, false] as $incoming): ?>
        <dialog class="modal" id="<?= $incoming ? 'stockInModal' : 'stockOutModal' ?>">
            <form method="post" class="modal-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="<?= $incoming ? 'receive_stock' : 'issue_stock' ?>">
                <input type="hidden" name="return_page" value="stocks">
                <input type="hidden" name="request_id" value="<?= e(bin2hex(random_bytes(16))) ?>">
                <div class="modal-heading">
                    <h2><?= $incoming ? 'Stock in' : 'Stock out' ?></h2>
                    <button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button>
                </div>
                <div class="modal-fields one-column">
                    <label>Product<select name="product_id" required>
                        <option value="">Select a product</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int)$product['id'] ?>"><?= e($product['name'] . ' · ' . $product['sku'] . ' (' . $product['stock_quantity'] . ' on hand)') ?></option>
                        <?php endforeach; ?>
                    </select></label>
                    <label>Units<input type="number" name="quantity" min="1" max="1000000" step="1" required></label>
                    <?php if (!$incoming): ?>
                        <label>Reason<input name="reason" maxlength="255" required placeholder="For example, damaged or expired stock"></label>
                    <?php endif; ?>
                </div>
                <?php if ($incoming): ?><p class="modal-hint">RetailHubPh assigns the delivery reference when you save.</p><?php endif; ?>
                <div class="modal-actions">
                    <button type="button" class="button button-quiet" data-modal-close>Cancel</button>
                    <button class="button button-primary"><?= $incoming ? 'Add stock' : 'Remove stock' ?></button>
                </div>
            </form>
        </dialog>
    <?php endforeach; ?>
<?php endif; ?>
