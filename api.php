<?php
header('Content-Type: application/json');
require 'includes/config.php';
require 'classes/Product.php';

$productObj = new Product($pdo);
$products = $productObj->readAll();

echo json_encode($products);
?>
