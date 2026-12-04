<?php
declare(strict_types=1);

function save_purchase_order(PDO $pdo, array $input, int $userId): void
{
    $supplierId = filter_var($input['supplier_id'] ?? null, FILTER_VALIDATE_INT);
    $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($input['quantity'] ?? null, FILTER_VALIDATE_INT);
    $requestId = (string)($input['request_id'] ?? '');
    if ($supplierId < 1 || $productId < 1 || $quantity < 1 || $quantity > 1000000 ||
        !preg_match('/^[a-f0-9]{32}$/D', $requestId)) {
        throw new RuntimeException('Select a supplier or distributor and a product, then enter 1 to 1,000,000 units.');
    }

    $statement = $pdo->prepare(
        'INSERT INTO purchase_orders (supplier_id, product_id, user_id, quantity, request_id)
         SELECT s.id, p.id, ?, ?, ? FROM suppliers s CROSS JOIN products p
         WHERE s.id=? AND p.id=? AND p.is_active=1
         ON DUPLICATE KEY UPDATE id=purchase_orders.id'
    );
    $statement->execute([$userId, $quantity, $requestId, $supplierId, $productId]);
    if ($statement->rowCount() === 0) {
        $existing = $pdo->prepare('SELECT id FROM purchase_orders WHERE request_id=? AND user_id=?');
        $existing->execute([$requestId, $userId]);
        if (!$existing->fetchColumn()) {
            throw new RuntimeException('Select an existing supply partner and an active product.');
        }
    }
}

function purchase_order_number(int $id): string
{
    return 'PO-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

function delivery_reference(int $id): string
{
    return 'DR-' . str_pad((string)$id, 6, '0', STR_PAD_LEFT);
}

// The caller holds the product lock and commits the receipt with the stock change.
function record_stock_delivery(PDO $pdo, int $productId, int $userId, int $quantity, string $requestId): ?int
{
    $statement = $pdo->prepare(
        "INSERT INTO stock_receipts (product_id, user_id, quantity, reference, request_id)
         VALUES (?, ?, ?, '', ?) ON DUPLICATE KEY UPDATE id=id"
    );
    $statement->execute([$productId, $userId, $quantity, $requestId]);
    if ($statement->rowCount() !== 1) {
        return null;
    }

    $receiptId = (int)$pdo->lastInsertId();
    $statement = $pdo->prepare('UPDATE stock_receipts SET reference=? WHERE id=?');
    $statement->execute([delivery_reference($receiptId), $receiptId]);
    $statement = $pdo->prepare('UPDATE products SET stock_quantity=stock_quantity+? WHERE id=?');
    $statement->execute([$quantity, $productId]);
    return $receiptId;
}

function close_purchase_order(PDO $pdo, int $orderId, int $userId, bool $receive): void
{
    $pdo->beginTransaction();
    $statement = $pdo->prepare('SELECT product_id, quantity, status FROM purchase_orders WHERE id=? FOR UPDATE');
    $statement->execute([$orderId]);
    $order = $statement->fetch();
    $status = $receive ? 'received' : 'cancelled';
    if ($order && $order['status'] === $status) {
        $pdo->commit();
        return;
    }
    if (!$order || $order['status'] !== 'pending') {
        throw new RuntimeException('Only pending purchase orders can be received or cancelled.');
    }

    $receiptId = null;
    if ($receive) {
        $statement = $pdo->prepare('SELECT id FROM products WHERE id=? AND is_active=1 FOR UPDATE');
        $statement->execute([$order['product_id']]);
        if (!$statement->fetchColumn()) {
            throw new RuntimeException('The product must be active before receiving this order.');
        }
        $receiptId = record_stock_delivery(
            $pdo, (int)$order['product_id'], $userId, (int)$order['quantity'], bin2hex(random_bytes(16))
        );
        if ($receiptId === null) {
            throw new RuntimeException('The delivery could not be saved. Try again.');
        }
    }

    $statement = $pdo->prepare('UPDATE purchase_orders SET status=?, stock_receipt_id=? WHERE id=?');
    $statement->execute([$status, $receiptId, $orderId]);
    $pdo->commit();
}
