<?php
// ajax/process_return.php

require_once __DIR__ . '/../includes/auth.php';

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

$userId    = (int)$_SESSION['user_id'];
$saleId    = isset($_POST['sale_id']) ? (int)$_POST['sale_id'] : 0;
$productId = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$quantity  = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
$reason    = isset($_POST['reason']) ? trim($_POST['reason']) : '';

if ($saleId <= 0 || $productId <= 0 || $quantity <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid sale, product, or quantity.'
    ]);
    exit;
}

global $pdo;

try {
    $pdo->beginTransaction();

    // Check that the sale exists
    $sqlSale = "SELECT sale_id FROM sales WHERE sale_id = ? LIMIT 1 FOR UPDATE";
    $stmtSale = $pdo->prepare($sqlSale);
    $stmtSale->execute([$saleId]);
    $sale = $stmtSale->fetch();

    if (!$sale) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Sale not found.'
        ]);
        exit;
    }

    // Get the original sale item (quantity + unit price)
    $sqlItem = "SELECT quantity, unit_price
                FROM sale_items
                WHERE sale_id = ? AND product_id = ?
                LIMIT 1";
    $stmtItem = $pdo->prepare($sqlItem);
    $stmtItem->execute([$saleId, $productId]);
    $item = $stmtItem->fetch();

    if (!$item) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Product not found in this sale.'
        ]);
        exit;
    }

    $soldQty   = (int)$item['quantity'];
    $unitPrice = (float)$item['unit_price'];

    // How many already returned for this sale/product
    $sqlReturned = "SELECT COALESCE(SUM(quantity), 0) AS returned_qty
                    FROM returns
                    WHERE sale_id = ? AND product_id = ?";
    $stmtReturned = $pdo->prepare($sqlReturned);
    $stmtReturned->execute([$saleId, $productId]);
    $rowReturned = $stmtReturned->fetch();
    $alreadyReturned = (int)$rowReturned['returned_qty'];

    $availableToReturn = $soldQty - $alreadyReturned;

    if ($availableToReturn <= 0) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Nothing left to return for this item.'
        ]);
        exit;
    }

    if ($quantity > $availableToReturn) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Return quantity exceeds available quantity.'
        ]);
        exit;
    }

    if ($reason === '') {
        $reasonValue = null;
    } else {
        $reasonValue = $reason;
    }

    $refundAmount = $unitPrice * $quantity;

    // Insert into returns table
    $sqlInsertReturn = "INSERT INTO returns
                        (sale_id, product_id, quantity, reason, refund_amount, processed_by)
                        VALUES (?, ?, ?, ?, ?, ?)";
    $stmtInsert = $pdo->prepare($sqlInsertReturn);
    $stmtInsert->execute([
        $saleId,
        $productId,
        $quantity,
        $reasonValue,
        $refundAmount,
        $userId
    ]);

    // Update product stock (add returned items back)
    $sqlUpdateStock = "UPDATE products
                       SET stock_quantity = stock_quantity + ?
                       WHERE product_id = ?";
    $stmtStock = $pdo->prepare($sqlUpdateStock);
    $stmtStock->execute([
        $quantity,
        $productId
    ]);

    $pdo->commit();

    echo json_encode([
        'success'       => true,
        'message'       => 'Return processed successfully.',
        'refund_amount' => $refundAmount
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'success' => false,
        'message' => 'Server error while processing return.'
    ]);
}
