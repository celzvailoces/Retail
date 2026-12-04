<?php
declare(strict_types=1);

function out_of_stock_count(PDO $pdo): int
{
    return (int)$pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1 AND stock_quantity=0')->fetchColumn();
}

// The caller locks the active product and commits these changes together.
function record_stock_issue(PDO $pdo, int $productId, int $userId, int $quantity, string $reason, string $requestId): void
{
    $statement = $pdo->prepare(
        'INSERT INTO stock_issues (product_id, user_id, quantity, reason, request_id)
         VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE id=id'
    );
    $statement->execute([$productId, $userId, $quantity, $reason, $requestId]);
    if ($statement->rowCount() !== 1) {
        return;
    }

    $statement = $pdo->prepare('UPDATE products SET stock_quantity=stock_quantity-? WHERE id=? AND stock_quantity>=?');
    $statement->execute([$quantity, $productId, $quantity]);
    if ($statement->rowCount() !== 1) {
        throw new RuntimeException('There is not enough stock to remove that quantity.');
    }
}
