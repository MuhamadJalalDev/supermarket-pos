<?php
// cashier/pos.php

require_once __DIR__ . '/../includes/auth.php';
requireRole(['cashier', 'admin']);

include __DIR__ . '/../includes/header.php';
?>

<h1>
    <i class="fa-solid fa-cart-shopping"></i>
    Point of Sale
</h1>

<div class="pos-layout pos-screen">
    <!-- LEFT SIDE: Barcode + Cart -->
    <div class="pos-left">
        <section class="pos-section">
            <div class="pos-barcode-row">
                <div>
                    <h2><i class="fa-solid fa-barcode"></i> Scan / Enter Barcode</h2>
                    <p class="text-muted" style="font-size:0.8rem;">
                        Use the scanner or type the code and press Enter.
                    </p>
                </div>
            </div>
            <div class="pos-barcode-input">
                <input
                    type="text"
                    id="barcode_input"
                    placeholder="Scan barcode or type and press Enter"
                    autofocus
                >
            </div>

            <div class="pos-keypad">
                <button type="button" onclick="appendToBarcode('7')">7</button>
                <button type="button" onclick="appendToBarcode('8')">8</button>
                <button type="button" onclick="appendToBarcode('9')">9</button>

                <button type="button" onclick="appendToBarcode('4')">4</button>
                <button type="button" onclick="appendToBarcode('5')">5</button>
                <button type="button" onclick="appendToBarcode('6')">6</button>

                <button type="button" onclick="appendToBarcode('1')">1</button>
                <button type="button" onclick="appendToBarcode('2')">2</button>
                <button type="button" onclick="appendToBarcode('3')">3</button>

                <button type="button" onclick="clearBarcode()" class="kp-func">
                    <i class="fa-solid fa-delete-left"></i>
                </button>
                <button type="button" onclick="appendToBarcode('0')">0</button>
                <button type="button" onclick="triggerBarcodeEnter()" class="kp-func">
                    <i class="fa-solid fa-arrow-turn-down"></i>
                </button>
            </div>
        </section>

        <section class="pos-section">
            <h2><i class="fa-solid fa-list-ul"></i> Cart</h2>
            <div class="table-responsive">
                <table class="pos-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Unit Price</th>
                            <th>Qty</th>
                            <th>Subtotal</th>
                            <th>Remove</th>
                        </tr>
                    </thead>
                    <tbody id="cart-body">
                        <!-- JS fills rows -->
                    </tbody>
                </table>
            </div>
        </section>
    </div>

    <!-- RIGHT SIDE: Totals + Payment -->
    <div class="pos-right">
        <section class="pos-section pos-summary-section">
            <div class="pos-total-display">
                <div class="pos-total-label">TOTAL</div>
                <div class="pos-total-amount">
                    <span id="total_display">0.00</span>
                </div>
            </div>

            <div class="summary-row">
                <span>Subtotal:</span>
                <span id="subtotal_display">0.00</span>
            </div>

            <div class="summary-row">
                <label for="discount_amount">
                    <i class="fa-solid fa-percent"></i> Discount:
                </label>
                <input
                    type="number"
                    step="0.01"
                    min="0"
                    id="discount_amount"
                    value="0"
                >
            </div>

            <div class="summary-row">
                <label for="payment_method">
                    <i class="fa-regular fa-credit-card"></i> Payment:
                </label>
                <select id="payment_method">
                    <option value="Cash">Cash</option>
                    <option value="Card">Card</option>
                </select>
            </div>

            <div class="summary-actions">
                <button type="button" id="complete_sale_btn" class="btn-primary">
                    <i class="fa-solid fa-receipt"></i>
                    Complete Sale
                </button>
                <button type="button" id="clear_cart_btn" class="btn-secondary">
                    <i class="fa-solid fa-trash-can"></i>
                    Clear
                </button>
            </div>

            <div id="pos_message" class="alert" style="display:none;margin-top:0.6rem;"></div>
        </section>
    </div>
</div>

<script>
// Fallback if BASE_URL is not defined
if (typeof BASE_URL === 'undefined') {
    var BASE_URL = '<?php echo BASE_URL; ?>';
}

// Simple in-memory cart
// Each item: { product_id, name, unit_price, quantity, subtotal }
var cartItems = [];

// ======== BEEP SOUND (Web Audio API) ========

var posAudioCtx = null;
function playBeep() {
    try {
        if (!window.AudioContext && !window.webkitAudioContext) {
            return; // Browser too old, just skip sound
        }
        if (!posAudioCtx) {
            posAudioCtx = new (window.AudioContext || window.webkitAudioContext)();
        }
        var ctx = posAudioCtx;
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        osc.type = 'square';
        osc.frequency.value = 880; // Hz
        gain.gain.value = 0.12;    // volume

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start();
        setTimeout(function () {
            osc.stop();
        }, 120);
    } catch (e) {
        // ignore errors
    }
}

// ===== POS Helper UI Functions =====

function showPosMessage(text, isError) {
    var box = document.getElementById('pos_message');
    if (!box) return;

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

function clearPosMessage() {
    var box = document.getElementById('pos_message');
    if (!box) return;
    box.style.display = 'none';
    box.textContent = '';
    box.classList.remove('alert-error', 'alert-success');
}

function findCartIndex(productId) {
    for (var i = 0; i < cartItems.length; i++) {
        if (cartItems[i].product_id === productId) {
            return i;
        }
    }
    return -1;
}

function addProductToCart(product) {
    clearPosMessage();

    var productId = parseInt(product.product_id, 10);
    var unitPrice = parseFloat(product.selling_price);
    var index = findCartIndex(productId);

    if (isNaN(unitPrice)) {
        unitPrice = 0;
    }

    if (index === -1) {
        cartItems.push({
            product_id: productId,
            name: product.name,
            unit_price: unitPrice,
            quantity: 1,
            subtotal: unitPrice
        });
    } else {
        cartItems[index].quantity++;
        cartItems[index].subtotal = cartItems[index].quantity * cartItems[index].unit_price;
    }

    renderCart();
}

function removeCartItem(index) {
    if (index >= 0 && index < cartItems.length) {
        cartItems.splice(index, 1);
        renderCart();
    }
}

function updateQuantity(index, newQty) {
    if (index < 0 || index >= cartItems.length) return;

    var qty = parseInt(newQty, 10);
    if (isNaN(qty) || qty <= 0) {
        removeCartItem(index);
        return;
    }

    cartItems[index].quantity = qty;
    cartItems[index].subtotal = cartItems[index].quantity * cartItems[index].unit_price;
    renderCart();
}

function renderCart() {
    var tbody = document.getElementById('cart-body');
    if (!tbody) return;

    tbody.innerHTML = '';

    for (var i = 0; i < cartItems.length; i++) {
        var item = cartItems[i];
        var tr = document.createElement('tr');

        // #
        var tdIndex = document.createElement('td');
        tdIndex.textContent = i + 1;
        tr.appendChild(tdIndex);

        // Product name
        var tdName = document.createElement('td');
        tdName.textContent = item.name;
        tr.appendChild(tdName);

        // Unit price
        var tdPrice = document.createElement('td');
        tdPrice.textContent = item.unit_price.toFixed(2);
        tr.appendChild(tdPrice);

        // Qty
        var tdQty = document.createElement('td');
        var inputQty = document.createElement('input');
        inputQty.type = 'number';
        inputQty.min = '1';
        inputQty.value = item.quantity;
        inputQty.className = 'qty-input';
        (function (idx) {
            inputQty.addEventListener('change', function () {
                updateQuantity(idx, this.value);
            });
        })(i);
        tdQty.appendChild(inputQty);
        tr.appendChild(tdQty);

        // Subtotal
        var tdSubtotal = document.createElement('td');
        tdSubtotal.textContent = item.subtotal.toFixed(2);
        tr.appendChild(tdSubtotal);

        // Remove
        var tdRemove = document.createElement('td');
        var btnRemove = document.createElement('button');
        btnRemove.type = 'button';
        btnRemove.textContent = 'X';
        btnRemove.className = 'btn-small-danger';
        (function (idx) {
            btnRemove.addEventListener('click', function () {
                removeCartItem(idx);
            });
        })(i);
        tdRemove.appendChild(btnRemove);
        tr.appendChild(tdRemove);

        tbody.appendChild(tr);
    }

    updateTotals();
}

function updateTotals() {
    var subtotal = 0;
    for (var i = 0; i < cartItems.length; i++) {
        subtotal += cartItems[i].subtotal;
    }

    var discountInput = document.getElementById('discount_amount');
    var discount = 0;

    if (discountInput) {
        discount = parseFloat(discountInput.value);
        if (isNaN(discount) || discount < 0) {
            discount = 0;
        }
        if (discount > subtotal) {
            discount = subtotal;
            discountInput.value = subtotal.toFixed(2);
        }
    }

    var total = subtotal - discount;

    var subtotalDisplay = document.getElementById('subtotal_display');
    var totalDisplay = document.getElementById('total_display');

    if (subtotalDisplay) subtotalDisplay.textContent = subtotal.toFixed(2);
    if (totalDisplay) totalDisplay.textContent = total.toFixed(2);
}

function clearCart() {
    cartItems = [];
    renderCart();
    var discountInput = document.getElementById('discount_amount');
    if (discountInput) discountInput.value = '0';
    clearPosMessage();
}

// ===== Barcode helpers & keypad =====

function handleBarcodeEnter() {
    var input = document.getElementById('barcode_input');
    if (!input) return;

    var code = input.value.trim();
    if (code === '') return;

    // lookupProductByBarcode is defined in assets/js/main.js
    lookupProductByBarcode(code, function (res) {
        if (res.success && res.product) {
            addProductToCart(res.product);
            playBeep(); // 🔊 successful scan
            input.value = '';
            input.focus();
        } else {
            showPosMessage(res.message || 'Product not found.', true);
        }
    });
}

function triggerBarcodeEnter() {
    handleBarcodeEnter();
}

function appendToBarcode(char) {
    var input = document.getElementById('barcode_input');
    if (!input) return;
    input.value = (input.value || '') + char;
    input.focus();
}

function clearBarcode() {
    var input = document.getElementById('barcode_input');
    if (!input) return;
    input.value = '';
    input.focus();
}

// ===== Printable receipt =====

function openReceiptWindow(saleId, paymentMethod, discountAmount, subtotal, total, items) {
    var win = window.open('', 'receiptWindow', 'width=400,height=650');
    if (!win) {
        showPosMessage('Popup blocked: please allow popups to print receipt.', true);
        return;
    }

    var now = new Date();
    var dateStr = now.toLocaleString();

    var saleNumber = saleId ? String(saleId) : '-';

    var html = '';
    html += '<!DOCTYPE html><html><head><meta charset="UTF-8">';
    html += '<title>Receipt #' + saleNumber + '</title>';
    html += '<style>';
    html += 'body{font-family:Arial,Helvetica,sans-serif;font-size:12px;padding:8px;color:#111;}';
    html += 'h1,h2,h3,p{margin:0;padding:0;}';
    html += '.center{text-align:center;}';
    html += '.small{font-size:10px;}';
    html += 'table{width:100%;border-collapse:collapse;margin-top:6px;}';
    html += 'th,td{padding:4px;border-bottom:1px solid #ddd;font-size:11px;text-align:left;}';
    html += '.totals td{border:none;font-size:12px;}';
    html += '</style>';
    html += '</head><body>';
    html += '<div class="center">';
    html += '<h2>Supermarket POS</h2>';
    html += '<p class="small">Simple Receipt</p>';
    html += '</div>';
    html += '<hr>';
    html += '<p><strong>Sale ID:</strong> ' + saleNumber + '<br>';
    html += '<strong>Date:</strong> ' + dateStr + '<br>';
    html += '<strong>Payment:</strong> ' + paymentMethod + '</p>';

    html += '<table>';
    html += '<thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>';
    html += '<tbody>';

    for (var i = 0; i < items.length; i++) {
        var it = items[i];
        var lineTotal = it.unit_price * it.quantity;
        html += '<tr>';
        html += '<td>' + String(it.name) + '</td>';
        html += '<td>' + it.quantity + '</td>';
        html += '<td>' + it.unit_price.toFixed(2) + '</td>';
        html += '<td>' + lineTotal.toFixed(2) + '</td>';
        html += '</tr>';
    }

    html += '</tbody>';
    html += '</table>';

    html += '<table class="totals">';
    html += '<tr><td style="text-align:right;width:70%;">Subtotal:</td><td style="text-align:right;">' + subtotal.toFixed(2) + '</td></tr>';
    html += '<tr><td style="text-align:right;">Discount:</td><td style="text-align:right;">' + discountAmount.toFixed(2) + '</td></tr>';
    html += '<tr><td style="text-align:right;"><strong>Total:</strong></td><td style="text-align:right;"><strong>' + total.toFixed(2) + '</strong></td></tr>';
    html += '</table>';

    html += '<p class="center small" style="margin-top:8px;">Thank you for your purchase!</p>';

    html += '</body></html>';

    win.document.open();
    win.document.write(html);
    win.document.close();

    // Give browser a moment to render, then print
    win.focus();
    setTimeout(function () {
        win.print();
        // You can close automatically if you want:
        // win.close();
    }, 400);
}

// ===== Complete sale =====

function completeSale() {
    clearPosMessage();

    if (cartItems.length === 0) {
        showPosMessage('Cart is empty.', true);
        return;
    }

    var discountInput = document.getElementById('discount_amount');
    var paymentSelect = document.getElementById('payment_method');

    var discountAmount = 0;
    if (discountInput) {
        discountAmount = parseFloat(discountInput.value);
        if (isNaN(discountAmount) || discountAmount < 0) {
            discountAmount = 0;
        }
    }

    var paymentMethod = 'Cash';
    if (paymentSelect) {
        paymentMethod = paymentSelect.value;
    }

    // Compute subtotal and total (for receipt)
    var subtotal = 0;
    for (var i = 0; i < cartItems.length; i++) {
        subtotal += cartItems[i].unit_price * cartItems[i].quantity;
    }
    if (discountAmount > subtotal) {
        discountAmount = subtotal;
        if (discountInput) {
            discountInput.value = subtotal.toFixed(2);
        }
    }
    var total = subtotal - discountAmount;

    // Copy items for receipt before we clear cart
    var receiptItems = [];
    for (var j = 0; j < cartItems.length; j++) {
        receiptItems.push({
            product_id: cartItems[j].product_id,
            name: cartItems[j].name,
            unit_price: cartItems[j].unit_price,
            quantity: cartItems[j].quantity
        });
    }

    // Payload for server
    var itemsPayload = [];
    for (var k = 0; k < cartItems.length; k++) {
        itemsPayload.push({
            product_id: cartItems[k].product_id,
            quantity: cartItems[k].quantity,
            unit_price: cartItems[k].unit_price
        });
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/complete_sale.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                var res;
                try {
                    res = JSON.parse(xhr.responseText);
                } catch (e) {
                    showPosMessage('Invalid response from server.', true);
                    return;
                }
                if (res.success) {
                    var msg = 'Sale completed. ';
                    if (res.sale_id) {
                        msg += 'Sale ID: ' + res.sale_id + '. ';
                    }
                    if (res.total !== undefined) {
                        msg += 'Total: ' + parseFloat(res.total).toFixed(2);
                    }
                    showPosMessage(msg, false);

                    // 🧾 Open printable receipt (use server sale_id if provided)
                    var receiptSaleId = res.sale_id ? res.sale_id : null;
                    openReceiptWindow(
                        receiptSaleId,
                        paymentMethod,
                        discountAmount,
                        subtotal,
                        total,
                        receiptItems
                    );

                    clearCart();
                } else {
                    showPosMessage(res.message || 'Failed to complete sale.', true);
                }
            } else {
                showPosMessage('Request failed with status ' + xhr.status + '.', true);
            }
        }
    };

    var params = 'payment_method=' + encodeURIComponent(paymentMethod)
        + '&discount_amount=' + encodeURIComponent(discountAmount)
        + '&items=' + encodeURIComponent(JSON.stringify(itemsPayload));

    xhr.send(params);
}

// Init
document.addEventListener('DOMContentLoaded', function () {
    var barcodeInput = document.getElementById('barcode_input');
    if (barcodeInput) {
        barcodeInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                handleBarcodeEnter();
            }
        });
        barcodeInput.focus();
    }

    var discountInput = document.getElementById('discount_amount');
    if (discountInput) {
        discountInput.addEventListener('input', function () {
            updateTotals();
        });
    }

    var btnComplete = document.getElementById('complete_sale_btn');
    if (btnComplete) {
        btnComplete.addEventListener('click', completeSale);
    }

    var btnClear = document.getElementById('clear_cart_btn');
    if (btnClear) {
        btnClear.addEventListener('click', clearCart);
    }
});
</script>

<?php
include __DIR__ . '/../includes/footer.php';
