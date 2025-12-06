<?php
// ajax/end_shift.php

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

$userId = (int)$_SESSION['user_id'];

$shiftId     = isset($_POST['shift_id']) ? (int)$_POST['shift_id'] : 0;
$actualCash  = isset($_POST['actual_cash']) ? $_POST['actual_cash'] : null;
$actualValue = (float)$actualCash;

if ($shiftId <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid shift ID.'
    ]);
    exit;
}

if ($actualCash === null || $actualCash === '' || $actualValue < 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid actual cash amount.'
    ]);
    exit;
}

global $pdo;

try {
    $pdo->beginTransaction();

    // Lock the shift row for update and ensure it belongs to this user and is still open
    $sqlShift = "SELECT * FROM shifts
                 WHERE shift_id = ? AND user_id = ? AND end_time IS NULL
                 FOR UPDATE";
    $stmtShift = $pdo->prepare($sqlShift);
    $stmtShift->execute([$shiftId, $userId]);
    $shift = $stmtShift->fetch();

    if (!$shift) {
        $pdo->rollBack();
        echo json_encode([
            'success' => false,
            'message' => 'Open shift not found or already closed.'
        ]);
        exit;
    }

    $startTime = $shift['start_time'];

    // Calculate expected_cash = sum of sales.total_amount for this user between start_time and now
    $sqlSales = "SELECT COALESCE(SUM(total_amount), 0) AS expected
                 FROM sales
                 WHERE user_id = ?
                   AND created_at >= ?
                   AND created_at <= NOW()";
    $stmtSales = $pdo->prepare($sqlSales);
    $stmtSales->execute([$userId, $startTime]);
    $rowSales = $stmtSales->fetch();

    $expectedCash = (float)$rowSales['expected'];

    // Update shift with end_time, expected_cash, actual_cash
    $sqlUpdate = "UPDATE shifts
                  SET end_time = NOW(),
                      expected_cash = ?,
                      actual_cash = ?
                  WHERE shift_id = ?";
    $stmtUpdate = $pdo->prepare($sqlUpdate);
    $stmtUpdate->execute([
        $expectedCash,
        $actualValue,
        $shiftId
    ]);

    $pdo->commit();

    echo json_encode([
        'success'       => true,
        'message'       => 'Shift ended successfully.',
        'expected_cash' => $expectedCash,
        'actual_cash'   => $actualValue
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    echo json_encode([
        'success' => false,
        'message' => 'Server error while ending shift.'
    ]);
}
