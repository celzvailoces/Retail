<?php
if (($page ?? '') !== 'deliveries' || empty($isAdmin)) {
    http_response_code(404);
    exit;
}

$products = $pdo->query('SELECT id, name, sku FROM products WHERE is_active=1 ORDER BY name')->fetchAll();
$receipts = $pdo->query(
    'SELECT r.id, p.name, r.quantity, r.reference, u.name AS recorded_by, r.created_at, o.id AS order_id
     FROM stock_receipts r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id
     LEFT JOIN purchase_orders o ON o.stock_receipt_id=r.id
     ORDER BY r.id DESC LIMIT 100'
)->fetchAll();
?>
<div class="page-heading">
    <div><h1>Deliveries</h1><p>View the latest 100 receipts and record stock received without a purchase order.</p></div>
    <a class="button button-quiet" href="index.php?page=orders">Purchase orders</a>
</div>
<section class="panel table-panel">
        <div class="table-toolbar"><div><h2>Recent deliveries</h2></div>
            <?php if ($products): ?><button type="button" class="button button-primary" data-modal-open="stockReceiptModal">Add delivery</button><?php endif; ?>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th>PRODUCT</th><th>UNITS</th><th>PURCHASE ORDER</th><th>DELIVERY REFERENCE</th><th>RECORDED BY</th><th>DATE</th></tr></thead>
            <tbody>
            <?php if (!$receipts): ?><tr><td colspan="6" class="empty-cell">No stock receipts recorded.</td></tr><?php endif; ?>
            <?php foreach ($receipts as $receipt): ?>
                <?php $reference = delivery_reference((int)$receipt['id']); ?>
                <tr>
                    <td><?= e($receipt['name']) ?></td>
                    <td><?= (int)$receipt['quantity'] ?></td>
                    <td><?= $receipt['order_id'] ? e(purchase_order_number((int)$receipt['order_id'])) : '—' ?></td>
                    <td><?= e($reference) ?>
                        <?php if ($receipt['reference'] !== '' && $receipt['reference'] !== $reference): ?>
                            <small class="cell-sub">Original: <?= e($receipt['reference']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= e($receipt['recorded_by']) ?></td>
                    <td><?= e($receipt['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
    <?php if ($products): ?>
        <dialog class="modal" id="stockReceiptModal">
            <form method="post" class="modal-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="receive_stock">
                <input type="hidden" name="return_page" value="deliveries">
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
