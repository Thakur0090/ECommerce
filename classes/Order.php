<?php
class Order {
    private $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function createOrder($user_id, $total) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO orders (user_id, total, order_date)
             VALUES (?, ?, NOW())"
        );
        $stmt->execute([$user_id, $total]);
        return $this->pdo->lastInsertId();
    }

    public function addOrderItem($order_id, $product_id, $quantity, $price) {
        $stmt = $this->pdo->prepare(
            "INSERT INTO order_items (order_id, product_id, quantity, price)
             VALUES (?, ?, ?, ?)"
        );
        return $stmt->execute([$order_id, $product_id, $quantity, $price]);
    }

    // ← New: fetch a single order
    public function getOrderById($order_id) {
        $stmt = $this->pdo->prepare(
            "SELECT o.*, u.name, u.email 
             FROM orders o
             JOIN users u ON o.user_id = u.id
             WHERE o.id = ?"
        );
        $stmt->execute([$order_id]);
        return $stmt->fetch();
    }

    // ← New: fetch all items for an order
    public function getOrderItems($order_id) {
        $stmt = $this->pdo->prepare(
            "SELECT oi.*, p.name AS product_name
             FROM order_items oi
             JOIN products p ON oi.product_id = p.id
             WHERE oi.order_id = ?"
        );
        $stmt->execute([$order_id]);
        return $stmt->fetchAll();
    }
}
?>
