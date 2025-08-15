<?php
class Product {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Create a product
    public function create($name, $description, $price, $image, $category) {
        $stmt = $this->pdo->prepare("INSERT INTO products (name, description, price, image, category) VALUES (?, ?, ?, ?, ?)");
        return $stmt->execute([$name, $description, $price, $image, $category]);
    }

    // Read all products, with optional search filter
    public function readAll($filter = null) {
        $sql = "SELECT * FROM products";
        if ($filter) {
            $sql .= " WHERE name LIKE ? OR category LIKE ?";
            $stmt = $this->pdo->prepare($sql);
            $wildcard = "%" . $filter . "%";
            $stmt->execute([$wildcard, $wildcard]);
        } else {
            $stmt = $this->pdo->query($sql);
        }
        return $stmt->fetchAll();
    }

    // Update a product
    public function update($id, $name, $description, $price, $image, $category) {
        $stmt = $this->pdo->prepare("UPDATE products SET name = ?, description = ?, price = ?, image = ?, category = ? WHERE id = ?");
        return $stmt->execute([$name, $description, $price, $image, $category, $id]);
    }

    // Delete a product
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$id]);
    }

    // Get a product by id
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
?>
