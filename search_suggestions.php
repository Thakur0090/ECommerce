<?php
// search_suggestions.php
// Returns JSON: { items: [ {id, name, price, image} ] }

require 'includes/config.php';
require 'classes/Product.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$out = ['items' => []];

if ($q !== '') {
    $productObj = new Product($pdo);

    // Use your existing method
    $products = $productObj->readAll($q);

    // Fallback query if readAll doesn't filter on description/etc.:
    // $stmt = $pdo->prepare("SELECT id, name, price, image FROM products WHERE name LIKE ? OR description LIKE ? LIMIT 8");
    // $stmt->execute(['%'.$q.'%', '%'.$q.'%']);
    // $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach (array_slice($products, 0, 8) as $p) {
        $id    = (int)($p['id'] ?? 0);
        $name  = (string)($p['name'] ?? 'Untitled');
        $img   = (string)($p['image'] ?? '');
        $price = (float)($p['price'] ?? 0);

        $out['items'][] = [
            'id'    => $id,
            'name'  => $name,                              // no htmlspecialchars here
            'price' => number_format($price, 2),          // formatted string
            'image' => $img ? "assets/images/{$img}" : "assets/images/placeholder.png",
        ];
    }
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
