<?php
// ajax/get_product.php

require_once __DIR__ . '/../includes/auth.php';

// Only logged-in cashiers/admins can use this
requireRole(['cashier', 'admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

$barcode = isset($_POST['barcode']) ? trim($_POST['barcode']) : '';

if ($barcode === '') {
    echo json_encode([
        'success' => false,
        'message' => 'Barcode is required.'
    ]);
    exit;
}

try {
    global $pdo;

    $sql = "SELECT product_id, name, selling_price, stock_quantity, expiry_date
            FROM products
            WHERE barcode = ?
              AND stock_quantity > 0
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$barcode]);
    $product = $stmt->fetch();

    if ($product) {
        echo json_encode([
            'success' => true,
            'product' => $product
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Product not found or out of stock.'
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Server error while fetching product.'
    ]);
}
