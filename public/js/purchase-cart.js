(function () {
    'use strict';

    var form = document.getElementById('purchase-cart-form');
    if (!form) return;

    var perPage = 5, page = 1, cartPerPage = 10, cartPage = 1, cart = {};
    var cards = Array.prototype.slice.call(document.querySelectorAll('.product-card'));
    var detailsStep = document.getElementById('purchase-details-step');
    var productStep = document.getElementById('product-step');
    var cartStep = document.getElementById('cart-step');
    var prevBtn = document.getElementById('pagination-prev');
    var nextBtn = document.getElementById('pagination-next');
    var pageStatus = document.getElementById('pagination-status');
    var cartPagination = document.getElementById('cart-pagination');
    var cartPrevBtn = document.getElementById('cart-pagination-prev');
    var cartNextBtn = document.getElementById('cart-pagination-next');
    var cartPageStatus = document.getElementById('cart-pagination-status');
    var goToCartBtn = document.getElementById('go-to-cart');
    var backBtn = document.getElementById('back-to-products');
    var cartTable = document.getElementById('cart-table');
    var cartItems = document.getElementById('cart-items');
    var cartInputs = document.getElementById('cart-inputs');
    var cartEmpty = document.getElementById('cart-empty');
    var submitBtn = document.getElementById('create-purchase');
    var cartDate = document.getElementById('cart-date');
    var cartTime = document.getElementById('cart-time');
    var bottomItems = document.getElementById('cart-total-items-badge');
    var bottomQty = document.getElementById('cart-bottom-total-qty');
    var dateIn = document.getElementById('purchase_date');
    var timeIn = document.getElementById('purchase_time');

    function validQty(v) { var n = parseFloat(v); return !isNaN(n) && n > 0; }
    function fmtQty(v) { var n = parseFloat(v); return isNaN(n) ? '' : String(Math.round(n * 100) / 100); }

    function collectCart() {
        cart = {};
        cards.forEach(function (c) {
            var qty = c.querySelector('.p-qty').value;
            if (validQty(qty)) {
                var id = c.dataset.id;
                cart[id] = { id: id, name: c.dataset.name, unit: c.dataset.unit, qty: fmtQty(qty) };
            }
        });
    }

    function syncCardInput(id, val) {
        var c = document.querySelector('.product-card[data-id="' + id + '"]');
        if (c) {
            var inEl = c.querySelector('.p-qty');
            if (inEl) inEl.value = val || '';
        }
    }

    function updateTotals() {
        var totals = {}, count = 0;
        Object.keys(cart).forEach(function (id) {
            var item = cart[id], q = parseFloat(item.qty);
            if (q > 0) {
                count++;
                totals[item.unit] = (totals[item.unit] || 0) + q;
            }
        });
        var str = Object.keys(totals).map(function (u) { return fmtQty(totals[u]) + ' ' + u; }).join(' | ') || '0 kg';
        if (bottomQty) bottomQty.textContent = str;
        if (bottomItems) bottomItems.textContent = count + (count === 1 ? ' Product' : ' Products');
    }

    function renderCartInputs() {
        cartInputs.innerHTML = '';
        Object.keys(cart).forEach(function (id, idx) {
            cartInputs.innerHTML += '<input type="hidden" name="items[' + idx + '][product_id]" value="' + id + '">' +
                '<input type="hidden" name="items[' + idx + '][quantity]" value="' + cart[id].qty + '">';
        });
    }

    function formatTime12(val) {
        if (!val) return '-';
        var parts = String(val).split(':');
        var h = parseInt(parts[0], 10);
        var m = parts[1] || '00';
        if (isNaN(h)) return val;
        var ampm = h >= 12 ? 'PM' : 'AM';
        h = h % 12;
        if (h === 0) h = 12;
        var hStr = h < 10 ? '0' + h : String(h);
        return hStr + ':' + m + ' ' + ampm;
    }

    function renderCart() {
        cartItems.innerHTML = '';
        var ids = Object.keys(cart), has = ids.length > 0;
        if (cartEmpty) cartEmpty.style.display = has ? 'none' : 'block';
        if (cartTable) cartTable.style.display = has ? 'table' : 'none';
        if (submitBtn) submitBtn.disabled = !has;
        if (cartDate && dateIn) cartDate.textContent = dateIn.value;
        if (cartTime && timeIn) cartTime.textContent = formatTime12(timeIn.value);

        var totalCartPages = Math.max(1, Math.ceil(ids.length / cartPerPage));
        cartPage = Math.max(1, Math.min(cartPage, totalCartPages));

        if (cartPagination) {
            cartPagination.style.display = ids.length > cartPerPage ? 'flex' : 'none';
            if (cartPageStatus) cartPageStatus.textContent = cartPage;
            if (cartPrevBtn) cartPrevBtn.disabled = cartPage <= 1;
            if (cartNextBtn) cartNextBtn.disabled = cartPage >= totalCartPages;
        }

        var start = (cartPage - 1) * cartPerPage;
        var pagedIds = ids.slice(start, start + cartPerPage);

        pagedIds.forEach(function (id) {
            var item = cart[id];
            var tr = document.createElement('tr');
            tr.innerHTML = '<td><span class="cart-pname">' + item.name + '</span> <span style="color:#64748b; font-size:12px;">(' + item.unit + ')</span></td>' +
                '<td><div class="cart-stepper">' +
                '<button type="button" class="stepper-btn s-min" aria-label="Decrease">&minus;</button>' +
                '<input type="number" step="any" min="0.01" class="stepper-input" value="' + item.qty + '">' +
                '<button type="button" class="stepper-btn s-plus" aria-label="Increase">&plus;</button>' +
                '</div></td>' +
                '<td><button type="button" class="btn-remove" aria-label="Remove item">&times;</button></td>';

            var qIn = tr.querySelector('.stepper-input');
            tr.querySelector('.s-min').onclick = function () {
                var current = parseFloat(qIn.value) || 0;
                var v = Math.max(1, Math.round((current - 1) * 100) / 100);
                qIn.value = v; item.qty = String(v); syncCardInput(id, v); updateTotals(); renderCartInputs();
            };
            tr.querySelector('.s-plus').onclick = function () {
                var current = parseFloat(qIn.value) || 0;
                var v = Math.round((current + 1) * 100) / 100;
                qIn.value = v; item.qty = String(v); syncCardInput(id, v); updateTotals(); renderCartInputs();
            };
            qIn.oninput = function () {
                if (validQty(qIn.value)) {
                    item.qty = qIn.value; syncCardInput(id, qIn.value); updateTotals(); renderCartInputs();
                    submitBtn.disabled = false;
                } else {
                    submitBtn.disabled = true;
                }
            };
            tr.querySelector('.btn-remove').onclick = function () {
                delete cart[id]; syncCardInput(id, ''); renderCart();
            };
            cartItems.appendChild(tr);
        });
        updateTotals();
        renderCartInputs();
    }

    function showStep(s) {
        var isCart = s === 'cart';
        if (detailsStep) detailsStep.classList.toggle('is-hidden', isCart);
        if (productStep) productStep.classList.toggle('is-hidden', isCart);
        if (cartStep) cartStep.classList.toggle('is-hidden', !isCart);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function renderPage() {
        var total = Math.max(1, Math.ceil(cards.length / perPage));
        page = Math.max(1, Math.min(page, total));
        var start = (page - 1) * perPage, end = start + perPage;
        cards.forEach(function (c, i) { c.style.display = (i >= start && i < end) ? 'block' : 'none'; });
        if (pageStatus) pageStatus.textContent = page;
        if (prevBtn) prevBtn.disabled = page <= 1;
        if (nextBtn) nextBtn.disabled = page >= total;
    }

    function validateHeader() {
        var cust = document.getElementById('customer_id');
        if (cust && (!cust.value || cust.value.trim() === '')) {
            showStep('products');
            cust.focus();
            alert('Please select a customer.');
            return false;
        }
        if (!dateIn || !dateIn.value) {
            showStep('products');
            if (dateIn) dateIn.focus();
            alert('Please enter a purchase date.');
            return false;
        }
        if (!timeIn || !timeIn.value) {
            showStep('products');
            if (timeIn) timeIn.focus();
            alert('Please enter a purchase time.');
            return false;
        }
        return true;
    }

    if (prevBtn) prevBtn.onclick = function () { page--; renderPage(); };
    if (nextBtn) nextBtn.onclick = function () { page++; renderPage(); };
    if (cartPrevBtn) cartPrevBtn.onclick = function () { if (cartPage > 1) { cartPage--; renderCart(); } };
    if (cartNextBtn) cartNextBtn.onclick = function () { cartPage++; renderCart(); };
    if (goToCartBtn) goToCartBtn.onclick = function () {
        if (!validateHeader()) return;
        collectCart();
        if (Object.keys(cart).length === 0) {
            alert('Please enter a quantity for at least one product.');
            return;
        }
        cartPage = 1;
        renderCart();
        showStep('cart');
    };
    if (backBtn) backBtn.onclick = function () { showStep('products'); };

    form.onsubmit = function (e) {
        if (!validateHeader()) {
            e.preventDefault();
            return;
        }
        collectCart();
        renderCartInputs();
        if (Object.keys(cart).length === 0) {
            e.preventDefault();
            showStep('products');
            alert('Please add at least one product quantity.');
        }
    };

    renderPage();
})();




