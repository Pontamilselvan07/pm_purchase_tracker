(function () {
    'use strict';

    var form = document.getElementById('purchase-cart-form');
    if (!form) {
        return;
    }

    var productsPerPage = 5;
    var currentPage = 1;

    // Elements
    var detailsStep = document.getElementById('purchase-details-step');
    var productStep = document.getElementById('product-step');
    var cartStep = document.getElementById('cart-step');
    var productCards = Array.prototype.slice.call(document.querySelectorAll('.product-card'));
    var paginationContainer = document.getElementById('product-pagination');
    var prevBtn = document.getElementById('pagination-prev');
    var nextBtn = document.getElementById('pagination-next');
    var statusText = document.getElementById('pagination-status');

    var goToCartBtn = document.getElementById('go-to-cart');
    var backToProductsBtn = document.getElementById('back-to-products');

    var cartTable = document.getElementById('cart-table');
    var cartItemsBody = document.getElementById('cart-items');
    var cartInputs = document.getElementById('cart-inputs');
    var emptyCartNotice = document.getElementById('cart-empty');
    var createPurchaseBtn = document.getElementById('create-purchase');

    var cartDate = document.getElementById('cart-date');
    var cartTime = document.getElementById('cart-time');
    var cartTotalItemsBadge = document.getElementById('cart-total-items-badge');
    var cartBottomTotalQty = document.getElementById('cart-bottom-total-qty');

    var dateInput = document.getElementById('purchase_date');
    var timeInput = document.getElementById('purchase_time');

    var cart = {};

    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    function quantityIsValid(value) {
        var quantity = parseFloat(value);
        return !Number.isNaN(quantity) && quantity > 0;
    }

    function formatQuantity(value) {
        var quantity = parseFloat(value);
        if (Number.isNaN(quantity)) {
            return '';
        }
        return String(Math.round(quantity * 100) / 100);
    }

    function formatDatePretty(value) {
        if (!value) {
            return '-';
        }
        var parts = String(value).split('-');
        if (parts.length !== 3) {
            return value;
        }
        var day = parseInt(parts[2], 10);
        var monthIdx = parseInt(parts[1], 10) - 1;
        var year = parts[0];
        var monthName = months[monthIdx] || parts[1];
        var padDay = day < 10 ? '0' + day : String(day);
        return padDay + ' ' + monthName + ' ' + year;
    }

    function formatTimePretty(value) {
        if (!value) {
            return '-';
        }
        var parts = String(value).split(':');
        var hours = parseInt(parts[0], 10);
        var minutes = parts[1] || '00';
        if (Number.isNaN(hours)) {
            return value;
        }
        var period = hours >= 12 ? 'PM' : 'AM';
        var displayHour = hours % 12;
        displayHour = displayHour === 0 ? 12 : displayHour;
        var padHour = displayHour < 10 ? '0' + displayHour : String(displayHour);
        return padHour + ':' + minutes + ' ' + period;
    }

    function collectCartFromInputs() {
        cart = {};
        productCards.forEach(function (card) {
            var input = card.querySelector('.p-qty');
            var productId = card.getAttribute('data-id');
            if (input && quantityIsValid(input.value)) {
                cart[productId] = {
                    id: productId,
                    name: card.getAttribute('data-name') || '',
                    shortName: card.getAttribute('data-short-name') || (card.getAttribute('data-name') || '').substring(0, 2),
                    quantity: formatQuantity(input.value),
                    unit: card.getAttribute('data-unit') || 'kg',
                    avatarColor: card.getAttribute('data-color') || '1'
                };
            }
        });
    }

    function syncInputFromCart(productId, quantity) {
        var card = document.querySelector('.product-card[data-id="' + productId + '"]');
        if (card) {
            var input = card.querySelector('.p-qty');
            if (input) {
                input.value = quantity || '';
            }
        }
    }

    function renderHiddenInputs() {
        if (!cartInputs) return;
        cartInputs.innerHTML = '';
        var ids = Object.keys(cart);
        ids.forEach(function (id, index) {
            var productInput = document.createElement('input');
            var quantityInput = document.createElement('input');

            productInput.type = 'hidden';
            productInput.name = 'items[' + index + '][product_id]';
            productInput.value = id;

            quantityInput.type = 'hidden';
            quantityInput.name = 'items[' + index + '][quantity]';
            quantityInput.value = cart[id].quantity;

            cartInputs.appendChild(productInput);
            cartInputs.appendChild(quantityInput);
        });
    }

    function calculateTotals() {
        var totals = {};
        var totalItemCount = 0;
        var ids = Object.keys(cart);

        ids.forEach(function (id) {
            var item = cart[id];
            var qty = parseFloat(item.quantity);
            if (!Number.isNaN(qty) && qty > 0) {
                totalItemCount += 1;
                if (!totals[item.unit]) {
                    totals[item.unit] = 0;
                }
                totals[item.unit] += qty;
            }
        });

        var formattedTotalStr = Object.keys(totals).map(function (unit) {
            return formatQuantity(totals[unit]) + ' ' + unit;
        }).join(' | ') || '0 kg';

        return {
            itemCount: totalItemCount,
            totalsString: formattedTotalStr
        };
    }

    function updateTotalsDisplay() {
        var totalsData = calculateTotals();

        if (cartBottomTotalQty) {
            cartBottomTotalQty.textContent = totalsData.totalsString;
        }
        if (cartTotalItemsBadge) {
            cartTotalItemsBadge.textContent = totalsData.itemCount + (totalsData.itemCount === 1 ? ' Product' : ' Products');
        }
    }

    function renderCartTable() {
        if (!cartItemsBody) return;
        cartItemsBody.innerHTML = '';
        var ids = Object.keys(cart);
        var hasItems = ids.length > 0;

        if (emptyCartNotice) {
            emptyCartNotice.style.display = hasItems ? 'none' : 'block';
        }
        if (cartTable) {
            cartTable.style.display = hasItems ? 'table' : 'none';
        }
        if (createPurchaseBtn) {
            createPurchaseBtn.disabled = !hasItems;
        }

        if (cartDate && dateInput) {
            cartDate.textContent = formatDatePretty(dateInput.value);
        }
        if (cartTime && timeInput) {
            cartTime.textContent = formatTimePretty(timeInput.value);
        }

        ids.forEach(function (id) {
            var item = cart[id];
            var row = document.createElement('tr');

            // Product column
            var productCell = document.createElement('td');
            var flexDiv = document.createElement('div');
            flexDiv.style.display = 'flex';
            flexDiv.style.alignItems = 'center';
            flexDiv.style.gap = '8px';

            var avatarSpan = document.createElement('span');
            avatarSpan.className = 'product-avatar c-' + item.avatarColor;
            avatarSpan.style.width = '30px';
            avatarSpan.style.height = '30px';
            avatarSpan.style.fontSize = '12px';
            avatarSpan.textContent = item.shortName;

            var nameWrap = document.createElement('div');
            var nameStrong = document.createElement('strong');
            nameStrong.className = 'cart-pname';
            nameStrong.textContent = item.name;

            nameWrap.appendChild(nameStrong);
            flexDiv.appendChild(avatarSpan);
            flexDiv.appendChild(nameWrap);
            productCell.appendChild(flexDiv);

            // Quantity stepper column [-] [ input ] [+]
            var quantityCell = document.createElement('td');
            quantityCell.style.textAlign = 'center';

            var stepper = document.createElement('div');
            stepper.className = 'cart-stepper';

            var minusBtn = document.createElement('button');
            minusBtn.type = 'button';
            minusBtn.className = 'stepper-btn';
            minusBtn.textContent = '−';
            minusBtn.setAttribute('aria-label', 'Decrease quantity for ' + item.name);

            var qtyInput = document.createElement('input');
            qtyInput.type = 'number';
            qtyInput.step = '0.01';
            qtyInput.min = '0.01';
            qtyInput.className = 'stepper-input';
            qtyInput.value = item.quantity;
            qtyInput.setAttribute('aria-label', 'Quantity for ' + item.name);

            var plusBtn = document.createElement('button');
            plusBtn.type = 'button';
            plusBtn.className = 'stepper-btn';
            plusBtn.textContent = '+';
            plusBtn.setAttribute('aria-label', 'Increase quantity for ' + item.name);

            minusBtn.addEventListener('click', function () {
                var current = parseFloat(qtyInput.value) || 0;
                var updated = Math.max(0.01, Math.round((current - 1) * 100) / 100);
                qtyInput.value = String(updated);
                cart[id].quantity = String(updated);
                syncInputFromCart(id, String(updated));
                updateTotalsDisplay();
                renderHiddenInputs();
            });

            plusBtn.addEventListener('click', function () {
                var current = parseFloat(qtyInput.value) || 0;
                var updated = Math.round((current + 1) * 100) / 100;
                qtyInput.value = String(updated);
                cart[id].quantity = String(updated);
                syncInputFromCart(id, String(updated));
                updateTotalsDisplay();
                renderHiddenInputs();
            });

            qtyInput.addEventListener('input', function () {
                var val = qtyInput.value;
                if (quantityIsValid(val)) {
                    cart[id].quantity = val;
                    syncInputFromCart(id, val);
                    updateTotalsDisplay();
                    renderHiddenInputs();
                    if (createPurchaseBtn) {
                        createPurchaseBtn.disabled = false;
                    }
                } else {
                    if (createPurchaseBtn) {
                        createPurchaseBtn.disabled = true;
                    }
                }
            });

            stepper.appendChild(minusBtn);
            stepper.appendChild(qtyInput);
            stepper.appendChild(plusBtn);
            quantityCell.appendChild(stepper);

            // Action column (Remove button)
            var actionCell = document.createElement('td');
            actionCell.style.textAlign = 'center';

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.className = 'btn-remove';
            removeBtn.innerHTML = '&times;';
            removeBtn.setAttribute('aria-label', 'Remove ' + item.name);

            removeBtn.addEventListener('click', function () {
                delete cart[id];
                syncInputFromCart(id, '');
                renderCartTable();
                updateTotalsDisplay();
                renderHiddenInputs();
            });

            actionCell.appendChild(removeBtn);

            row.appendChild(productCell);
            row.appendChild(quantityCell);
            row.appendChild(actionCell);

            cartItemsBody.appendChild(row);
        });

        updateTotalsDisplay();
        renderHiddenInputs();
    }

    function showStep(step) {
        var isCart = step === 'cart';
        if (detailsStep) {
            detailsStep.classList.toggle('is-hidden', isCart);
        }
        if (productStep) {
            productStep.classList.toggle('is-hidden', isCart);
        }
        if (cartStep) {
            cartStep.classList.toggle('is-hidden', !isCart);
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Product pagination logic: < CurrentPage >
    function totalPages() {
        return Math.max(1, Math.ceil(productCards.length / productsPerPage));
    }

    function renderProductPage() {
        var total = totalPages();
        if (currentPage > total) {
            currentPage = total;
        }
        if (currentPage < 1) {
            currentPage = 1;
        }

        var start = (currentPage - 1) * productsPerPage;
        var end = start + productsPerPage;

        productCards.forEach(function (card, index) {
            card.style.display = (index >= start && index < end) ? 'block' : 'none';
        });

        if (statusText) {
            statusText.textContent = String(currentPage);
        }
        if (prevBtn) {
            prevBtn.disabled = (currentPage <= 1);
        }
        if (nextBtn) {
            nextBtn.disabled = (currentPage >= total);
        }
        if (paginationContainer) {
            paginationContainer.style.display = (total > 1) ? 'flex' : 'none';
        }
    }

    // Pagination arrows
    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (currentPage > 1) {
                currentPage -= 1;
                renderProductPage();
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (currentPage < totalPages()) {
                currentPage += 1;
                renderProductPage();
            }
        });
    }

    // Go to Cart navigation
    if (goToCartBtn) {
        goToCartBtn.addEventListener('click', function () {
            collectCartFromInputs();
            renderCartTable();
            showStep('cart');
        });
    }

    // Top-Right / Bottom Back button in Cart
    if (backToProductsBtn) {
        backToProductsBtn.addEventListener('click', function () {
            showStep('products');
        });
    }

    // Prevent submitting empty form
    form.addEventListener('submit', function (event) {
        collectCartFromInputs();
        renderHiddenInputs();
        if (Object.keys(cart).length === 0) {
            event.preventDefault();
            alert('Please add at least one product quantity to the cart before purchasing.');
        }
    });

    // Initial setup on page load
    collectCartFromInputs();
    renderProductPage();
})();