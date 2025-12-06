// assets/js/main.js

// Absolute URL to the project (must match your folder name).
// If your folder name/path is different, update this:
var BASE_URL = '/supermarket-pos';

/**
 * AJAX helper to look up a product by barcode.
 * It calls callback(responseObject) where responseObject is the parsed JSON.
 *
 * Example usage (later in POS page):
 *   lookupProductByBarcode('123456', function (res) {
 *       if (res.success) {
 *           console.log(res.product.name);
 *       } else {
 *           alert(res.message);
 *       }
 *   });
 */
function lookupProductByBarcode(barcode, callback) {
    if (!barcode) {
        if (typeof callback === 'function') {
            callback({
                success: false,
                message: 'Barcode is empty.'
            });
        }
        return;
    }

    var xhr = new XMLHttpRequest();
    xhr.open('POST', BASE_URL + '/ajax/get_product.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            var res;

            if (xhr.status === 200) {
                try {
                    res = JSON.parse(xhr.responseText);
                } catch (e) {
                    res = {
                        success: false,
                        message: 'Invalid JSON response from server.'
                    };
                }
            } else {
                res = {
                    success: false,
                    message: 'Request failed with status ' + xhr.status + '.'
                };
            }

            if (typeof callback === 'function') {
                callback(res);
            }
        }
    };

    var params = 'barcode=' + encodeURIComponent(barcode);
    xhr.send(params);
}

/**
 * Optional helper to wire an input to barcode lookup.
 * You can call this later from the POS page.
 *
 * Example (in cashier/pos.php, inside a <script> tag):
 *   setupBarcodeInput('barcode_input');
 */
function setupBarcodeInput(inputId) {
    var input = document.getElementById(inputId);
    if (!input) {
        return;
    }

    input.addEventListener('keydown', function (e) {
        // Many scanners send Enter at the end
        if (e.key === 'Enter') {
            e.preventDefault();
            var code = input.value.trim();
            if (code !== '') {
                lookupProductByBarcode(code, function (res) {
                    // For now, just log. In STEP 5 we will integrate with POS UI.
                    if (res.success) {
                        console.log('Product found:', res.product);
                    } else {
                        console.log('Lookup error:', res.message);
                        alert(res.message);
                    }
                });
            }
        }
    });
}
