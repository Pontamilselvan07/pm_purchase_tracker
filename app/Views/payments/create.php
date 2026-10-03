<?php /** @var array $invoices @var mixed $selectedInvoiceNo */ ?>
<?php use App\Core\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
    <h1 style="margin:0; font-size:1.4rem;">Record Payment</h1>
    <a href="<?= base_path('/settlements') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
</div>

<div class="card" style="max-width:620px;">
    <?php if (count($invoices) === 0): ?>
        <p class="text-muted">No open invoices — every invoice is fully paid.</p>
        <p><a href="<?= base_path('/settlements') ?>" class="btn">View Settlement History</a></p>
    <?php else: ?>
    <form method="post" action="<?= base_path('/payments/store') ?>" id="payment-form">
        <?= \App\Core\CSRF::field() ?>

        <div class="form-group">
            <label for="invoice_no">Invoice *</label>
            <select name="invoice_no" id="invoice_no" required>
                <option value="">-- Select invoice --</option>
                <?php foreach ($invoices as $i): ?>
                    <option value="<?= (int) $i['invoice_no'] ?>"
                            data-balance="<?= View::e($i['balance_due']) ?>"
                            <?= ($selectedInvoiceNo !== null && (string) $selectedInvoiceNo === (string) $i['invoice_no']) ? 'selected' : '' ?>>
                        #<?= (int) $i['invoice_no'] ?> — <?= View::e($i['customer_name']) ?>
                        (<?= View::date($i['from_date']) ?> – <?= View::date($i['to_date']) ?>)
                        | Balance <?= View::money($i['balance_due']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <p class="text-muted">Payments are ADDED to the amount already paid on the invoice.</p>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="amount">Payment Amount (₹) *</label>
                <input type="number" name="amount" id="amount" step="0.01" min="0.01" required>
                <p>Remaining after this payment: <strong id="remaining-preview">—</strong></p>
            </div>
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select name="payment_method" id="payment_method">
                    <option value="">-- Optional --</option>
                    <option value="cash">Cash</option>
                    <option value="upi">UPI</option>
                    <option value="bank_transfer">Bank Transfer</option>
                    <option value="other">Other</option>
                </select>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="payment_date">Payment Date</label>
                <input type="date" name="payment_date" id="payment_date" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group">
                <label for="notes">Notes</label>
                <input type="text" name="notes" id="notes" placeholder="Optional notes">
            </div>
        </div>

        <button type="submit" class="btn btn-success">Record Payment</button>
        <a href="<?= base_path('/settlements') ?>" class="btn" data-back style="background:#95a5a6;">Cancel</a>
    </form>

    <script>
    (function () {
        var select = document.getElementById('invoice_no');
        var amount = document.getElementById('amount');
        var remaining = document.getElementById('remaining-preview');

        function balance() {
            var opt = select.options[select.selectedIndex];
            return opt && opt.getAttribute('data-balance') ? parseFloat(opt.getAttribute('data-balance')) : null;
        }

        function update() {
            var bal = balance();
            if (bal === null) { remaining.textContent = '—'; return; }
            var paid = parseFloat(amount.value);
            if (isNaN(paid)) { paid = 0; }
            var left = Math.round((bal - paid) * 100) / 100;
            remaining.textContent = '₹' + left.toLocaleString('en-IN', {minimumFractionDigits: 2});
            remaining.className = left < 0 ? 'text-danger' : '';
        }

        select.addEventListener('change', function () {
            var bal = balance();
            if (bal !== null) { amount.value = bal.toFixed(2); } // pre-fill with full balance
            update();
        });
        amount.addEventListener('input', update);
        if (select.selectedIndex > 0) { update(); }
    })();
    </script>
    <?php endif; ?>
</div>