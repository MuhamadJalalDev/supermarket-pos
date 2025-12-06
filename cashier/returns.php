<?php
// cashier/returns.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['cashier', 'admin']);
include __DIR__ . '/../includes/header.php';

global $pdo;

$error       = '';
$success     = '';
$sale        = null;
$saleItems   = [];
$saleIdInput = isset($_GET['sale_id']) ? trim($_GET['sale_id']) : '';

// If we searched by sale_id, fetch sale + items
if ($saleIdInput !== '') {
    $saleId = (int)$saleIdInput;

    if ($saleId <= 0) {
        $error = 'Invalid sale ID.';
    } else {
        // Get sale header
        $sqlSale = "SELECT s.*, u.full_name
                    FROM sales s
                    LEFT JOIN users u ON s.user_id = u.user_id
                    WHERE s.sale_id = ?
                    LIMIT 1";
        $stmtSale = $pdo->prepare($sqlSale);
        $stmtSale->execute([$saleId]);
        $sale = $stmtSale->fetch();

        if (!$sale) {
            $error = 'Sale not found.';
        } else {
            // Get sale items + how many already returned for each product
            $sqlItems = "SELECT
                            si.item_id,
                            si.product_id,
                            p.barcode,
                            p.name,
                            si.quantity AS sold_qty,
                            si.unit_price,
                            si.subtotal,
                            COALESCE(SUM(r.quantity), 0) AS returned_qty
                         FROM sale_items si
                         JOIN products p ON si.product_id = p.product_id
                         LEFT JOIN returns r
                            ON r.sale_id = si.sale_id
                           AND r.product_id = si.product_id
                         WHERE si.sale_id = ?
                         GROUP BY
                            si.item_id,
                            si.product_id,
                            p.barcode,
                            p.name,
                            si.quantity,
                            si.unit_price,
                            si.subtotal
                         ORDER BY si.item_id ASC";
            $stmtItems = $pdo->prepare($sqlItems);
            $stmtItems->execute([$saleId]);
            $saleItems = $stmtItems->fetchAll();
        }
    }
}
?>

<h1>Returns</h1>

<?php if ($error !== ''): ?>
    <div class="alert alert-error">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success">
        <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<section class="returns-section">
    <h2>Find Sale</h2>

    <form method="get" action="<?php echo BASE_URL; ?>/cashier/returns.php" class="form-inline">
        <div class="form-group">
            <label for="sale_id">Sale ID</label>
            <input
                type="number"
                id="sale_id"
                name="sale_id"
                min="1"
                required
                value="<?php echo htmlspecialchars($saleIdInput); ?>"
            >
        </div>
        <button type="submit" class="btn-primary">Search</button>
        <a href="<?php echo BASE_URL; ?>/cashier/returns.php" class="btn-secondary">Reset</a>
    </form>
</section>

<?php if ($sale): ?>
    <section class="returns-section">
        <h2>Sale Details</h2>

        <p><strong>Sale ID:</strong> <?php echo (int)$sale['sale_id']; ?></p>
        <p><strong>Cashier:</strong> <?php echo htmlspecialchars($sale['full_name']); ?></p>
        <p><strong>Date/Time:</strong> <?php echo htmlspecialchars($sale['created_at']); ?></p>
        <p><strong>Payment:</strong> <?php echo htmlspecialchars($sale['payment_method']); ?></p>
        <p><strong>Total Amount:</strong> <?php echo number_format($sale['total_amount'], 2); ?></p>
        <p><strong>Discount:</strong> <?php echo number_format($sale['discount_amount'], 2); ?></p>
    </section>

    <section class="returns-section">
        <h2>Sale Items</h2>

        <div id="return_message" class="alert" style="display:none;"></div>

        <div class="table-responsive">
            <table class="pos-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Barcode</th>
                        <th>Product</th>
                        <th>Sold Qty</th>
                        <th>Returned Qty</th>
                        <th>Available Qty</th>
                        <th>Unit Price</th>
                        <th>Return Qty</th>
                        <th>Reason</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (count($saleItems) === 0): ?>
                    <tr>
                        <td colspan="10">No items found for this sale.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($saleItems as $index => $item): ?>
                        <?php
                        $soldQty     = (int)$item['sold_qty'];
                        $returnedQty = (int)$item['returned_qty'];
                        $available   = $soldQty - $returnedQty;
                        if ($available < 0) {
                            $available = 0;
                        }
                        ?>
                        <tr>
                            <td><?php echo $index + 1; ?></td>
                            <td><?php echo htmlspecialchars($item['barcode']); ?></td>
                            <td><?php echo htmlspecialchars($item['name']); ?></td>
                            <td><?php echo $soldQty; ?></td>
                            <td><?php echo $returnedQty; ?></td>
                            <td><?php echo $available; ?></td>
                            <td><?php echo number_format($item['unit_price'], 2); ?></td>
                            <td>
                                <?php if ($available > 0): ?>
                                    <input
                                        type="number"
                                        class="return-qty-input"
                                        min="1"
                                        max="<?php echo $available; ?>"
                                        value="1"
                                        data-sale-id="<?php echo (int)$sale['sale_id']; ?>"
                                        data-product-id="<?php echo (int)$item['product_id']; ?>"
                                        data-available="<?php echo $available; ?>"
                                    >
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($available > 0): ?>
                                    <input
                                        type="text"
                                        class="return-reason-input"
                                        placeholder="Reason (optional)"
                                        data-sale-id="<?php echo (int)$sale['sale_id']; ?>"
                                        data-product-id="<?php echo (int)$item['product_id']; ?>"
                                    >
                                <?php else: ?>
                                    <span>Fully returned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($available > 0): ?>
                                    <button
                                        type="button"
                                        class="btn-small"
                                        onclick="processReturn(
                                            <?php echo (int)$sale['sale_id']; ?>,
                                            <?php echo (int)$item['product_id']; ?>,
                                            <?php echo $available; ?>
                                        )"
                                    >
                                        Return
                                    </button>
                                <?php else: ?>
                                    <span>-</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<script>
// Fallback if BASE_URL is not defined
if (typeof BASE_URL === 'undefined') {
    var BASE_URL = '<?php echo BASE_URL; ?>';
}

function showReturnMessage(text, isError) {
    var box = document.getElementById('return_message');
    if (!box) {
        return;
    }

    box.style.display = 'block';
    box.textContent = text;

    if (isError) {
        box.classList.remove('alert-success');
        box.classList.add('alert-error');
    } else {
        box.classList.remove('alert-error');
        box.classList.add('alert-success');
    }
}

function processReturn(saleId, productId, maxAvailable) {
    var qtyInputs = document.getElementsByClassName('return-qty-input');
    var reasonInputs = document.getElementsByClassName('return-reason-input');

    var quantityValue = null;
    var reasonValue   = '';

    // Find corresponding inputs by saleId + productId
    for (var i = 0; i < qtyInputs.length; i++) {
        var el = qtyInputs[i];
        var sId = parseInt(el.getAttribute('data-sale-id'), 10);
        var pId = parseInt(el.getAttribute('data-product-id'), 10);

        if (sId === saleId && pId === productId) {
            quantityValue = el.value;
            break;
        }
    }

    for (var j = 0; j < reasonInputs.length; j++) {
        var rEl = reasonInputs[j];
        var sId2 = parseInt(rEl.getAttribute('data-sale-id'), 10);
        var pId2 = parseInt(rEl.getAttribute('data-product-id'), 10);

        if (sId2 === saleId && pId2 === productId) {
            reasonValue = rEl.value;
            break;
        }
    }

    if (quantityValue === null) {
        showReturnMessage('Quantity input not found for this item.', true);
        return;
    }

    var qty = parseInt(quantityValue, 10);

    if (isNaN(qty) || qty <= 0) {
        showReturnMessage('Please enter a valid quantity to return.', true);
        return;
    }

    if (qty > maxAvailable) {
        showReturnMessage('Return quantity exceeds available quantity.', true);
        return;
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/process_return.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                var res;
                try {
                    res = JSON.parse(xhr.responseText);
                } catch (e) {
                    showReturnMessage('Invalid response from server.', true);
                    return;
                }

                if (res.success) {
                    var msg = res.message || 'Return processed successfully.';
                    if (res.refund_amount !== undefined) {
                        msg += ' Refund: ' + parseFloat(res.refund_amount).toFixed(2);
                    }
                    showReturnMessage(msg, false);

                    // Reload page to update returned quantities
                    setTimeout(function () {
                        window.location.reload();
                    }, 1200);
                } else {
                    showReturnMessage(res.message || 'Failed to process return.', true);
                }
            } else {
                showReturnMessage('Request failed with status ' + xhr.status + '.', true);
            }
        }
    };

    var params = 'sale_id=' + encodeURIComponent(saleId)
        + '&product_id=' + encodeURIComponent(productId)
        + '&quantity=' + encodeURIComponent(qty)
        + '&reason=' + encodeURIComponent(reasonValue || '');

    xhr.send(params);
}
</script>

<?php
include __DIR__ . '/../includes/footer.php';
