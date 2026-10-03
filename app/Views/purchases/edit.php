<?php /** @var array $purchase @var array $items @var array $customers @var array $products @var bool $isStaff */ ?>
<?php use App\Core\View; ?>
<?php $stylesheets = ['/css/purchase-cart.css']; ?>
<?php $scripts = ['/js/purchase-cart.js']; ?>

<?php
// Map existing quantities by product_id
$existingQty = [];
foreach ($items as $it) {
    $existingQty[(int) $it['product_id']] = (float) $it['quantity'];
}
?>

<div class="purchase-container">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h1 style="margin:0; font-size:1.4rem;">Edit Purchase</h1>
        <a href="<?= base_path('/purchases') ?>" class="btn-action" data-back style="border:1px solid #cbd5e1; border-radius:6px; padding:6px 12px; display:inline-flex; align-items:center;">
            &larr; Back
        </a>
    </div>

    <form method="post" action="<?= base_path('/purchases/' . (int) $purchase['id'] . '/update') ?>" id="purchase-cart-form">
        <?= \App\Core\CSRF::field() ?>

        <div class="purchase-panels">
            <!-- Step 1: Purchase Details -->
            <div class="panel-card" id="purchase-details-step">
                <div class="panel-header">
                    <span class="panel-icon purple">📋</span>
                    <div>
                        <h2>Purchase Details</h2>
                        <p class="panel-sub">Edit customer, date, and time</p>
                    </div>
                </div>

                <?php if ($isStaff): ?>
                    <div class="form-group">
                        <label for="customer_id">Customer *</label>
                        <select name="customer_id" id="customer_id" required>
                            <option value="">-- Select customer --</option>
                            <?php foreach ($customers as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= ((int) $purchase['customer_id'] === (int) $c['id']) ? 'selected' : '' ?>>
                                    <?= View::e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div class="grid-2">
                    <div class="form-group">
                        <label for="purchase_date">Date *</label>
                        <input type="date" name="purchase_date" id="purchase_date"
                               value="<?= View::e($purchase['purchase_date']) ?>" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="purchase_time">Time *</label>
                        <input type="time" name="purchase_time" id="purchase_time"
                               value="<?= View::e(substr((string) $purchase['purchase_time'], 0, 5)) ?>" required>
                    </div>
                </div>
            </div>

            <!-- Step 1: Products -->
            <div class="panel-card" id="product-step">
                <div class="panel-header">
                    <span class="panel-icon green">📦</span>
                    <div>
                        <h2>Products</h2>
                        <p class="panel-sub">Select or adjust quantity for each product</p>
                    </div>
                </div>

                <?php if (empty($products)): ?>
                    <p class="text-muted">No active products available.</p>
                <?php else: ?>
                    <div class="product-list">
                        <?php foreach ($products as $i => $product): ?>
                            <?php
                                $pid = (int) $product['id'];
                                $unit = $product['unit'] === 'piece' ? 'pcs' : $product['unit'];
                                $shortName = !empty($product['short_name'])
                                    ? $product['short_name']
                                    : mb_substr($product['name'], 0, 2);
                                $qtyVal = isset($existingQty[$pid]) && $existingQty[$pid] > 0
                                    ? rtrim(rtrim(number_format($existingQty[$pid], 2), '0'), '.')
                                    : '';
                            ?>
                            <div class="product-card" data-id="<?= $pid ?>" data-name="<?= View::e($product['name']) ?>" data-short-name="<?= View::e($shortName) ?>" data-unit="<?= View::e($unit) ?>" data-color="<?= ($i % 5) + 1 ?>">
                                <div class="product-main">
                                    <div class="product-name-wrap">
                                        <span class="product-avatar c-<?= ($i % 5) + 1 ?>"><?= View::e($shortName) ?></span>
                                        <label for="p-qty-<?= $pid ?>" class="p-name"><?= View::e($product['name']) ?></label>
                                    </div>
                                    <div class="qty-input-wrap">
                                        <input type="number" class="p-qty" id="p-qty-<?= $pid ?>" step="0.01" min="0" value="<?= View::e($qtyVal) ?>" placeholder="0">
                                        <span class="unit-tag"><?= View::e($unit) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Simple < CurrentPage > Pagination -->
                    <div class="simple-pagination" id="product-pagination">
                        <button type="button" class="page-arrow" id="pagination-prev" aria-label="Previous">&lt;</button>
                        <span class="page-current" id="pagination-status">1</span>
                        <button type="button" class="page-arrow" id="pagination-next" aria-label="Next">&gt;</button>
                    </div>

                    <!-- Side-by-side bottom buttons -->
                    <div class="bottom-btns">
                        <a href="<?= base_path('/purchases') ?>" class="btn btn-cancel" data-back>Cancel</a>
                        <button type="button" class="btn btn-primary" id="go-to-cart">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="9" cy="21" r="1"></circle>
                                <circle cx="20" cy="21" r="1"></circle>
                                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                            </svg>
                            <span>Go to Cart</span>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Step 2: Cart Review -->
            <div class="panel-card is-hidden" id="cart-step">
                <div class="panel-header">
                    <span class="panel-icon blue">🛒</span>
                    <div>
                        <h2>Review Purchase Items</h2>
                        <p class="panel-sub">Review and update quantities before saving</p>
                    </div>
                </div>

                <!-- Meta Summary Strip (Date & Time only) -->
                <div class="cart-meta-strip">
                    <div class="meta-item"><span>📅 Date</span><strong id="cart-date">-</strong></div>
                    <div class="meta-item" style="text-align: right;"><span>🕒 Time</span><strong id="cart-time">-</strong></div>
                </div>

                <div id="cart-empty" class="text-muted text-center" style="padding: 20px;">No items selected.</div>

                <div class="table-wrap">
                    <table class="cart-table" id="cart-table">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th style="text-align:center;">QUANTITY</th>
                                <th style="text-align:center;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody id="cart-items"></tbody>
                    </table>
                </div>

                <!-- Simple < CurrentPage > Pagination for Cart (10 per page) -->
                <div class="simple-pagination" id="cart-pagination" style="display: none; margin-top: 0; margin-bottom: 14px;">
                    <button type="button" class="page-arrow" id="cart-pagination-prev" aria-label="Previous">&lt;</button>
                    <span class="page-current" id="cart-pagination-status">1</span>
                    <button type="button" class="page-arrow" id="cart-pagination-next" aria-label="Next">&gt;</button>
                </div>

                <div class="cart-bottom-summary">
                    <div class="summary-left">
                        <span class="summary-box-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                                <line x1="12" y1="22.08" x2="12" y2="12"></line>
                            </svg>
                        </span>
                        <div>
                            <span class="summary-label">Total Items</span>
                            <strong id="cart-total-items-badge" class="summary-val-blue">0 Products</strong>
                        </div>
                    </div>
                    <div class="summary-right">
                        <span class="summary-label">Total Quantity</span>
                        <strong id="cart-bottom-total-qty" class="summary-val-blue">0 kg</strong>
                    </div>
                </div>

                <div id="cart-inputs"></div>

                <!-- Side-by-side bottom buttons: Back on Left, Update Purchase on Right -->
                <div class="bottom-btns">
                    <button type="button" class="btn btn-cancel" id="back-to-products">&larr; Back</button>
                    <button type="submit" class="btn btn-primary" id="create-purchase" disabled>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="9" cy="21" r="1"></circle>
                            <circle cx="20" cy="21" r="1"></circle>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                        </svg>
                        <span>Update Purchase</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
</div>