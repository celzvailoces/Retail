<?php
declare(strict_types=1);

function save_customer_account(PDO $pdo, int $id, string $email, string $password): void
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !valid_customer_password($password)) {
        throw new RuntimeException('Enter a valid email and a password between 8 and 72 bytes.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $pdo->beginTransaction();
    $statement = $pdo->prepare('SELECT id FROM customers WHERE id=? FOR UPDATE');
    $statement->execute([$id]);
    if (!$statement->fetchColumn()) {
        throw new RuntimeException('Select an existing customer.');
    }

    $statement = $pdo->prepare('SELECT customer_id FROM customer_accounts WHERE customer_id=?');
    $statement->execute([$id]);
    $sql = $statement->fetchColumn()
        ? 'UPDATE customer_accounts SET email=?, password_hash=? WHERE customer_id=?'
        : 'INSERT INTO customer_accounts (email, password_hash, customer_id) VALUES (?, ?, ?)';
    $statement = $pdo->prepare($sql);
    $statement->execute([$email, $hash, $id]);
    $pdo->commit();
}

function valid_customer_password(string $password): bool
{
    return strlen($password) >= 8 && strlen($password) <= 72 && !str_contains($password, "\0");
}

function register_customer_account(PDO $pdo, string $name, string $email, string $password): void
{
    if ($name === '' || mb_strlen($name) > 150 || strlen($email) > 190 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || !valid_customer_password($password)) {
        throw new DomainException('Enter your name, a valid email address, and a password between 8 and 72 bytes.');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $existingEmail = 'If you already have an account, sign in or ask the store for help.';
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare('SELECT 1 FROM customers WHERE email=? LIMIT 1');
        $statement->execute([$email]);
        if ($statement->fetchColumn()) {
            throw new DomainException($existingEmail);
        }

        $statement = $pdo->prepare('INSERT INTO customers (name, email) VALUES (?, ?)');
        $statement->execute([$name, $email]);
        $customerId = $pdo->lastInsertId();
        $statement = $pdo->prepare('INSERT INTO customer_accounts (customer_id, email, password_hash) VALUES (?, ?, ?)');
        $statement->execute([$customerId, $email, $hash]);
        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($exception instanceof PDOException && (int)($exception->errorInfo[1] ?? 0) === 1062) {
            throw new DomainException($existingEmail);
        }
        throw $exception;
    }
}
