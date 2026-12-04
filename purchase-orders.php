<?php
if (($page ?? '') !== 'orders' || empty($isAdmin)) {
    http_response_code(404);
    exit;
}

$orderProducts = $pdo->query('SELECT id, name, brand_name, sku FROM products WHERE is_active=1 ORDER BY name')->fetchAll();
$orders = $pdo->query(
    "SELECT o.*, s.name AS partner, p.name AS product, p.sku, u.name AS ordered_by
     FROM purchase_orders o JOIN suppliers s ON s.id=o.supplier_id JOIN products p ON p.id=o.product_id
     JOIN users u ON u.id=o.user_id
     ORDER BY (o.status='pending') DESC, o.id DESC"
)->fetchAll();
?>
<div class="page-heading">
    <div><h1>Purchase orders</h1><p>Record purchases from suppliers and distributors. Stock updates when you receive the delivery.</p></div>
    <?php if ($supplierOptions && $orderProducts): ?>
        <button type="button" class="button button-primary" data-modal-open="purchaseOrderModal">New purchase order</button>
    <?php endif; ?>
</div>
<?php if (!$supplierOptions || !$orderProducts): ?>
    <p class="notice">Add an active product and a supply partner before creating a purchase order.</p>
<?php endif; ?>
<section class="panel table-panel"><div class="table-wrap">
    <table>
        <thead><tr><th>ORDER</th><th>SUPPLY PARTNER</th><th>PRODUCT</th><th>UNITS</th><th>STATUS</th><th>DELIVERY / ACTIONS</th></tr></thead>
        <tbody>
        <?php if (!$orders): ?><tr><td colspan="6" class="empty-cell">No purchase orders yet.</td></tr><?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><strong><?= e(purchase_order_number((int)$order['id'])) ?></strong><small class="cell-sub"><?= e($order['created_at']) ?> · <?= e($order['ordered_by']) ?></small></td>
                <td><?= e($order['partner']) ?></td>
                <td><?= e($order['product']) ?><small class="cell-sub"><?= e($order['sku']) ?></small></td>
                <td><?= (int)$order['quantity'] ?></td>
                <td><span class="category-pill"><?= e(ucfirst($order['status'])) ?></span></td>
                <td>
                    <?php if ($order['status'] === 'pending'): ?>
                        <form method="post" class="stack-form">
                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                            <input type="hidden" name="return_page" value="orders">
                            <input type="hidden" name="order_id" value="<?= (int)$order['id'] ?>">
                            <div class="row-actions">
                                <button class="button button-primary" name="action" value="receive_order">Receive in full</button>
                                <button class="button button-quiet" name="action" value="cancel_order">Cancel order</button>
                            </div>
                        </form>
                    <?php else: ?><?= $order['stock_receipt_id'] ? e(delivery_reference((int)$order['stock_receipt_id'])) : '—' ?><?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div></section>
<?php if ($supplierOptions && $orderProducts): ?>
    <dialog class="modal" id="purchaseOrderModal">
        <form method="post" class="modal-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="return_page" value="orders">
            <input type="hidden" name="action" value="create_order">
            <input type="hidden" name="request_id" value="<?= e(bin2hex(random_bytes(16))) ?>">
            <div class="modal-heading"><h2>New purchase order</h2><button type="button" class="modal-close" data-modal-close aria-label="Close">&times;</button></div>
            <div class="modal-fields one-column">
                <label>Supplier or distributor<select name="supplier_id" required>
                    <option value="">Select a supply partner</option>
                    <?php foreach ($supplierOptions as $partner): ?>
                        <option value="<?= (int)$partner['id'] ?>"><?= e($partner['name'] . ' (' . ucfirst($partner['partner_type']) . ')') ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Product<select name="product_id" required>
                    <option value="">Select a product</option>
                    <?php foreach ($orderProducts as $product): ?>
                        <option value="<?= (int)$product['id'] ?>"><?= e($product['name'] . ' · ' . $product['sku'] . ($product['brand_name'] ? ' · ' . $product['brand_name'] : '')) ?></option>
                    <?php endforeach; ?>
                </select></label>
                <label>Units to order<input name="quantity" type="number" min="1" max="1000000" required></label>
            </div>
            <div class="modal-actions">
                <button type="button" class="button button-quiet" data-modal-close>Close</button>
                <button class="button button-primary">Save purchase order</button>
            </div>
        </form>
    </dialog>
<?php endif; ?>
