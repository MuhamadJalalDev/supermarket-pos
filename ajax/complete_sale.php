<?php
// ajax/complete_sale.php

require_once __DIR__ . '/../includes/auth.php';

// Only cashiers and admins can complete sales
requireRole(['cashier', 'admin']);

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid request method.'
    ]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode([
        'success' => false,
        'message' => 'User not logged in.'
    ]);
    exit;
}

$userId = (int)$_SESSION['user_id'];

// Expected POST data:
// items           = JSON string or array of items
//                   each item: { product_id, quantity, unit_price }
// discount_amount = optional, decimal
// payment_method  = 'Cash' or 'Card'
$rawItems        = isset($_POST['items']) ? $_POST['items'] : null;
$discountAmount  = isset($_POST['discount_amount']) ? $_POST['discount_amount'] : 0;
$paymentMethod   = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';

if ($rawItems === null) {
    echo json_encode([
        'success' => false,
        'message' => 'No sale items provided.'
    ]);
    exit;
}

// Decode items (support JSON string or direct array)
if (is_string($rawItems)) {
    $items = json_decode($rawItems, true);
} else {
    $items = $rawItems;
}

if (!is_array($items) || count($items) === 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Sale items are invalid or empty.'
    ]);
    exit;
}

$discountAmount = (float)$discountAmount;

if ($paymentMethod !== 'Cash' && $paymentMethod !== 'Card') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid payment method.'
    ]);
    exit;
}

global $pdo;

try {
    // Start transaction
    $pdo->beginTransaction();

    $grandTotal = 0;

    // First pass: validate stock, compute grand total
    foreach ($items as $item) {
        if (!isset($item['product_id'], $item['quantity'], $item['unit_price'])) {
            $pdo->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Each item must include product_id, quantity, and unit_price.'
            ]);
            exit;
        }

        $productId = (int)$item['product_id'];
        $quantity  = (int)$item['quantity'];
        $unitPrice = (float)$item['unit_price'];

        if ($productId <= 0 || $quantity <= 0 || $unitPrice < 0) {
            $pdo->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Invalid product data or quantity.'
            ]);
            exit;
        }

        // Lock the product row FOR UPDATE to safely check and update stock
        $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE product_id = ? FOR UPDATE");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            $pdo->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Product not found (ID: ' . $productId . ').'
            ]);
            exit;
        }

        $currentStock = (int)$product['stock_quantity'];

        if ($currentStock < $quantity) {
            $pdo->rollBack();
            echo json_encode([
                'success' => false,
                'message' => 'Not enough stock for product ID ' . $productId . '.'
            ]);
            exit;
        }

        $subtotal    = $quantity * $unitPrice;
        $grandTotal += $subtotal;
    }

    // Apply discount
    if ($discountAmount < 0) {
        $discountAmount = 0;
    }

    if ($discountAmount > $grandTotal) {
        $discountAmount = $grandTotal;
    }

    $finalTotal = $grandTotal - $discountAmount;

    // Insert into sales table
    $insertSaleSql = "INSERT INTO sales (user_id, total_amount, discount_amount, payment_method)
                      VALUES (?, ?, ?, ?)";
    $stmtSale = $pdo->prepare($insertSaleSql);
    $stmtSale->execute([
        $userId,
        $finalTotal,
        $discountAmount,
        $paymentMethod
    ]);

    $saleId = (int)$pdo->lastInsertId();

    // Insert sale_items and update stock
    $insertItemSql = "INSERT INTO sale_items (sale_id, product_id, quantity, unit_price, subtotal)
                      VALUES (?, ?, ?, ?, ?)";
    $stmtItem = $pdo->prepare($insertItemSql);

    $updateStockSql = "UPDATE products
                       SET stock_quantity = stock_quantity - ?
                       WHERE product_id = ?";
    $stmtUpdateStock = $pdo->prepare($updateStockSql);

    foreach ($items as $item) {
        $productId = (int)$item['product_id'];
        $quantity  = (int)$item['quantity'];
        $unitPrice = (float)$item['unit_price'];

        $subtotal = $quantity * $unitPrice;

        // Insert sale item
        $stmtItem->execute([
            $saleId,
            $productId,
            $quantity,
            $unitPrice,
            $subtotal
        ]);

        // Update stock
        $stmtUpdateStock->execute([
            $quantity,
            $productId
        ]);
    }

    // Commit transaction
    $pdo->commit();

    echo json_encode([
        'success'  => true,
        'message'  => 'Sale completed successfully.',
        'sale_id'  => $saleId,
        'total'    => $finalTotal,
        'discount' => $discountAmount
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'success' => false,
        'message' => 'Server error while completing sale.'
        // You can log $e->getMessage() to a file if needed.
    ]);
}
