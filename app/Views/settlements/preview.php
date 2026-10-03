<?php /** @var array $customer @var string $from @var string $to @var float $previousBalance
        @var array $products @var array $days @var array $enteredRates */ ?>
<?php use App\Core\View; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
    <div>
        <h1 style="margin:0; font-size:1.4rem;">Settlement Preview</h1>
        <p class="text-muted" style="margin:4px 0 0 0; font-size:13px;">Period: <?= View::date($from) ?> to <?= View::date($to) ?> (<?= View::dayName($from) ?> &ndash; <?= View::dayName($to) ?>)</p>
    </div>
    <div style="display:flex; align-items:center; gap:8px;">
        <span class="badge badge-primary" style="font-size:13px; padding:6px 12px;"><?= View::e($customer['name']) ?></span>
        <a href="<?= base_path('/settlements/create') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">&larr; Back</a>
    </div>
</div>

<form method="post" action="<?= base_path('/settlements/confirm') ?>" id="confirm-form">
    <?= \App\Core\CSRF::field() ?>

    <div class="card" style="margin-bottom:18px;">
        <h2 style="margin-top:0; margin-bottom:12px;">Rate Entry (per product)</h2>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th style="text-align:right;">Total Quantity</th>
                        <th style="width:160px; text-align:right;">Rate (₹) *</th>
                        <th style="text-align:right;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $p): ?>
                    <?php $unit = $p['unit'] === 'piece' ? 'pcs' : $p['unit']; ?>
                    <tr>
                        <td><strong><?= View::e($p['name']) ?></strong> <span class="text-muted" style="font-size:12px;">(<?= View::e($unit) ?>)</span></td>
                        <td style="text-align:right; font-weight:600;"><?= View::e(rtrim(rtrim(number_format($p['qty'], 2), '0'), '.')) ?> <?= View::e($unit) ?></td>
                        <td style="text-align:right;">
                            <input type="number" step="0.01" min="0"
                                   name="rate_<?= (int) $p['id'] ?>"
                                   class="rate-input"
                                   data-pid="<?= (int) $p['id'] ?>"
                                   data-qty="<?= View::e($p['qty']) ?>"
                                   value="<?= isset($enteredRates[(int) $p['id']]) ? View::e($enteredRates[(int) $p['id']]) : '' ?>"
                                   placeholder="0.00"
                                   required style="width:120px; text-align:right; display:inline-block;">
                        </td>
                        <td class="amount-cell text-bold" data-amount-for="<?= (int) $p['id'] ?>" style="text-align:right; font-weight:700;">—</td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3"><strong>Current Amount Total</strong></td>
                        <td id="grand-total" style="text-align:right; font-size:15px; font-weight:800; color:#2563eb;">—</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="card" style="margin-bottom:18px;">
        <h2 style="margin-top:0; margin-bottom:12px;">Day-wise Breakdown</h2>
        <?php foreach ($days as $d): ?>
        <div class="day-section" style="margin-bottom:16px;">
            <h3 style="font-size:14px; margin-bottom:8px;"><?= View::date($d['date']) ?> (<?= View::e($d['day']) ?>)</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th style="text-align:right;">Quantity</th>
                            <th style="text-align:right;">Rate</th>
                            <th style="text-align:right;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($d['rows'] as $r): ?>
                        <?php 
                            $rawUnit = $r['unit'] ?? '';
                            $unit = $rawUnit === 'piece' ? 'pcs' : $rawUnit; 
                        ?>
                        <tr>
                            <td><?= View::e($r['product']) ?></td>
                            <td style="text-align:right;">
                                <?= View::e(rtrim(rtrim(number_format($r['qty'], 2), '0'), '.')) ?>
                                <?php if (!empty($unit)): ?>
                                    <span class="text-muted" style="font-size:12px;"><?= View::e($unit) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="day-rate" data-day-rate-for="<?= (int) $r['product_id'] ?>" style="text-align:right;">—</td>
                            <td class="day-amount" data-day-amount-for="<?= (int) $r['product_id'] ?>" data-day-qty="<?= View::e($r['qty']) ?>" style="text-align:right; font-weight:600;">—</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="card" style="margin-bottom:18px;">
        <h2 style="margin-top:0; margin-bottom:12px;">Payment Summary</h2>
        <div class="table-wrapper">
            <table style="max-width:480px;">
                <tr><td>Previous Balance</td><td class="text-right text-bold"><?= View::money($previousBalance) ?></td></tr>
                <tr><td>Current Amount</td><td class="text-right text-bold" id="summary-current">—</td></tr>
                <tr class="total-row"><td>Total Due</td><td class="text-right" id="summary-total" style="font-size:15px; font-weight:800;">—</td></tr>
            </table>
        </div>

        <div class="grid-2 mt-20">
            <div class="form-group">
                <label for="amount_paid">Amount Paid Now (₹) *</label>
                <input type="number" name="amount_paid" id="amount_paid" step="0.01" min="0" value="0" required>
                <p class="text-muted">Full or partial payment. Cannot exceed Total Due.</p>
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

        <p style="margin-top:14px; font-size:15px;">Balance after payment: <strong id="balance-preview">—</strong></p>
    </div>

    <div style="display:flex; gap:10px; align-items:center;">
        <button type="submit" class="btn btn-success">Confirm & Generate Invoice + PDF</button>
        <a href="<?= base_path('/settlements/create') ?>" class="btn" data-back style="background:#95a5a6;">Cancel</a>
    </div>
</form>

<script>
(function () {
    var previousBalance = <?= json_encode((float) $previousBalance) ?>;
    var rates = {};

    function fmt(n) { return '₹' + Number(n).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}); }

    function recalc() {
        var grand = 0;
        document.querySelectorAll('.rate-input').forEach(function (input) {
            var pid = input.getAttribute('data-pid');
            var qty = parseFloat(input.getAttribute('data-qty')) || 0;
            var rate = parseFloat(input.value);
            if (isNaN(rate)) { rate = null; }
            rates[pid] = rate;

            var cell = document.querySelector('[data-amount-for="' + pid + '"]');
            if (cell) { cell.textContent = rate === null ? '—' : fmt(qty * rate); }

            if (rate !== null) { grand += qty * rate; }

            document.querySelectorAll('[data-day-rate-for="' + pid + '"]').forEach(function (el) {
                el.textContent = rate === null ? '—' : fmt(rate);
            });
            document.querySelectorAll('[data-day-amount-for="' + pid + '"]').forEach(function (el) {
                var dq = parseFloat(el.getAttribute('data-day-qty')) || 0;
                el.textContent = rate === null ? '—' : fmt(dq * rate);
            });
        });

        grand = Math.round(grand * 100) / 100;
        var totalDue = Math.round((previousBalance + grand) * 100) / 100;

        document.getElementById('grand-total').textContent = fmt(grand);
        document.getElementById('summary-current').textContent = fmt(grand);
        document.getElementById('summary-total').textContent = fmt(totalDue);

        var paidInput = document.getElementById('amount_paid');
        var paid = parseFloat(paidInput.value);
        if (isNaN(paid)) { paid = 0; }
        var bal = document.getElementById('balance-preview');
        bal.textContent = fmt(Math.round((totalDue - paid) * 100) / 100);
        bal.className = paid > totalDue ? 'text-danger' : '';
    }

    document.querySelectorAll('.rate-input').forEach(function (i) { i.addEventListener('input', recalc); });
    document.getElementById('amount_paid').addEventListener('input', recalc);

    // Guard: block submit when any rate missing or paid > total due.
    document.getElementById('confirm-form').addEventListener('submit', function (e) {
        for (var pid in rates) {
            if (rates[pid] === null || isNaN(rates[pid])) {
                e.preventDefault();
                alert('Please enter a valid rate for every product.');
                return;
            }
        }
        var grand = parseFloat(document.getElementById('grand-total').textContent.replace(/[₹,]/g, '')) || 0;
        var totalDue = previousBalance + grand;
        var paid = parseFloat(document.getElementById('amount_paid').value) || 0;
        if (paid > totalDue) {
            e.preventDefault();
            alert('Amount paid cannot exceed the total due of ₹' + totalDue.toFixed(2));
        }
    });

    recalc();
})();
</script>