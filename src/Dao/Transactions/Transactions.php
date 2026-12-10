<?php
namespace Dao\Transactions;

use Dao\Dao;
use PDO;
use RuntimeException;

class Transactions
{
    public static function create(int $userId, string $email, array $items, string $status, string $method = 'SIMULATED'): int
    {
        if ($userId < 1 || count($items) === 0) {
            throw new RuntimeException('La compra no contiene productos válidos.');
        }
        if (!in_array($status, ['APPROVED', 'DECLINED'], true)) {
            throw new RuntimeException('El estado del pago no es válido.');
        }

        $conn = Dao::getConn();
        $conn->beginTransaction();

        try {
            $validatedItems = [];
            $total = 0.0;

            foreach ($items as $item) {
                $productId = (int)($item['productId'] ?? 0);
                $quantity = (int)($item['quantity'] ?? 0);

                if ($productId < 1 || $quantity < 1 || $quantity > 99) {
                    throw new RuntimeException('Uno de los productos tiene una cantidad inválida.');
                }

                $query = $conn->prepare('SELECT productId, productName, productPrice, productStatus, productStock FROM products WHERE productId = :id FOR UPDATE');
                $query->execute(['id' => $productId]);
                $product = $query->fetch(PDO::FETCH_ASSOC);

                if (!$product || $product['productStatus'] !== 'ACT') {
                    throw new RuntimeException('Uno de los productos ya no está disponible.');
                }
                if ($status === 'APPROVED' && (int)$product['productStock'] < $quantity) {
                    throw new RuntimeException('No hay existencias suficientes de ' . $product['productName'] . '.');
                }

                $price = (float)$product['productPrice'];
                $subtotal = $price * $quantity;
                $total += $subtotal;
                $validatedItems[] = [
                    'productId' => $productId,
                    'productName' => (string)$product['productName'],
                    'unitPrice' => $price,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal
                ];
            }

            $reference = 'MS-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $insert = $conn->prepare('INSERT INTO store_transactions (usercod, transactionReference, transactionDate, transactionTotal, paymentMethod, transactionStatus, customerEmail) VALUES (:usercod, :reference, NOW(), :total, :method, :status, :email)');
            $insert->execute([
                'usercod' => $userId,
                'reference' => $reference,
                'total' => number_format($total, 2, '.', ''),
                'method' => $method,
                'status' => $status,
                'email' => $email
            ]);

            $transactionId = (int)$conn->lastInsertId();
            $insertItem = $conn->prepare('INSERT INTO store_transaction_items (transactionId, productId, productName, unitPrice, quantity, subtotal) VALUES (:transactionId, :productId, :productName, :unitPrice, :quantity, :subtotal)');

            foreach ($validatedItems as $item) {
                $insertItem->execute([
                    'transactionId' => $transactionId,
                    'productId' => $item['productId'],
                    'productName' => $item['productName'],
                    'unitPrice' => number_format($item['unitPrice'], 2, '.', ''),
                    'quantity' => $item['quantity'],
                    'subtotal' => number_format($item['subtotal'], 2, '.', '')
                ]);

                if ($status === 'APPROVED') {
                    $updateStock = $conn->prepare('UPDATE products SET productStock = productStock - :quantity WHERE productId = :productId AND productStock >= :quantity');
                    $updateStock->execute(['quantity' => $item['quantity'], 'productId' => $item['productId']]);
                    if ($updateStock->rowCount() !== 1) {
                        throw new RuntimeException('No fue posible actualizar las existencias de ' . $item['productName'] . '.');
                    }
                }
            }

            $conn->commit();
            return $transactionId;
        } catch (\Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $ex;
        }
    }

    public static function getByUser(int $userId): array
    {
        $query = Dao::getConn()->prepare('SELECT transactionId, transactionReference, transactionDate, transactionTotal, paymentMethod, transactionStatus FROM store_transactions WHERE usercod = :usercod ORDER BY transactionDate DESC, transactionId DESC');
        $query->execute(['usercod' => $userId]);
        return $query->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getByIdAndUser(int $transactionId, int $userId)
    {
        $query = Dao::getConn()->prepare('SELECT transactionId, usercod, transactionReference, transactionDate, transactionTotal, paymentMethod, transactionStatus, customerEmail FROM store_transactions WHERE transactionId = :id AND usercod = :usercod LIMIT 1');
        $query->execute(['id' => $transactionId, 'usercod' => $userId]);
        $transaction = $query->fetch(PDO::FETCH_ASSOC);
        if (!$transaction) {
            return false;
        }

        $items = Dao::getConn()->prepare('SELECT productName, unitPrice, quantity, subtotal FROM store_transaction_items WHERE transactionId = :id ORDER BY itemId');
        $items->execute(['id' => $transactionId]);
        $transaction['items'] = $items->fetchAll(PDO::FETCH_ASSOC);
        return $transaction;
    }

    public static function getAll(string $status = ''): array
    {
        $sql = 'SELECT t.transactionId, t.transactionReference, t.transactionDate, t.transactionTotal, t.paymentMethod, t.transactionStatus, t.customerEmail, t.usercod, COALESCE(u.username, t.customerEmail) AS customerName FROM store_transactions t LEFT JOIN usuario u ON u.usercod = t.usercod';
        $params = [];
        if (in_array($status, ['APPROVED', 'DECLINED'], true)) { $sql .= ' WHERE t.transactionStatus = :status'; $params['status'] = $status; }
        $sql .= ' ORDER BY t.transactionDate DESC, t.transactionId DESC';
        $stmt = Dao::getConn()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function getById(int $transactionId)
    {
        $query = Dao::getConn()->prepare('SELECT t.transactionId, t.usercod, t.transactionReference, t.transactionDate, t.transactionTotal, t.paymentMethod, t.transactionStatus, t.customerEmail, COALESCE(u.username, t.customerEmail) AS customerName FROM store_transactions t LEFT JOIN usuario u ON u.usercod = t.usercod WHERE t.transactionId = :id LIMIT 1');
        $query->execute(['id' => $transactionId]);
        $transaction = $query->fetch(PDO::FETCH_ASSOC);
        if (!$transaction) { return false; }
        $items = Dao::getConn()->prepare('SELECT productName, unitPrice, quantity, subtotal FROM store_transaction_items WHERE transactionId = :id ORDER BY itemId');
        $items->execute(['id' => $transactionId]);
        $transaction['items'] = $items->fetchAll(PDO::FETCH_ASSOC);
        return $transaction;
    }

    public static function getDashboardSummary(): array
    {
        $conn = Dao::getConn();
        $row = $conn->query("SELECT COUNT(*) AS totalOrders, SUM(transactionStatus = 'APPROVED') AS approvedOrders, SUM(transactionStatus = 'DECLINED') AS declinedOrders, COALESCE(SUM(CASE WHEN transactionStatus = 'APPROVED' THEN transactionTotal ELSE 0 END), 0) AS totalRevenue FROM store_transactions")->fetch(PDO::FETCH_ASSOC);
        $products = $conn->query("SELECT COUNT(*) AS totalProducts, COALESCE(SUM(productStock), 0) AS totalStock FROM products WHERE productStatus = 'ACT'")->fetch(PDO::FETCH_ASSOC);
        return array_merge($row ?: [], $products ?: []);
    }
}
