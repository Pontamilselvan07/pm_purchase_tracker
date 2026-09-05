<?php /** @var array $products @var int $page @var int $totalPages @var int $totalRecords */ ?>
<?php use App\Core\View; ?>
<?php $stylesheets = ['/css/purchase-cart.css']; ?>

<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
    <h1 style="margin:0;">Products</h1>
    <a href="<?= base_path('/products/create') ?>" class="btn btn-success">+ Add Product</a>
</div>

<div class="table-wrapper">
<table class="table">
    <thead>
        <tr>
            <th>Product</th>
            <th class="hide-mobile">Short Name</th>
            <th>Unit</th>
            <th class="hide-mobile">Default Rate</th>
            <th>Status</th>
            <th style="text-align:right;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($products as $i => $product): ?>
            <?php
                $unit = $product['unit'] === 'piece' ? 'pcs' : $product['unit'];
                $shortName = !empty($product['short_name'])
                    ? $product['short_name']
                    : mb_substr($product['name'], 0, 2);
            ?>
            <tr>
                <td>
                    <div style="display:flex; align-items:center; gap:8px;">
                        <span class="product-avatar c-<?= ($i % 5) + 1 ?>" style="width:30px; height:30px; font-size:12px;"><?= View::e($shortName) ?></span>
                        <strong><?= View::e($product['name']) ?></strong>
                    </div>
                </td>
                <td class="hide-mobile">
                    <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;"><?= View::e($product['short_name'] ?? '-') ?></span>
                </td>
                <td><?= View::e($unit) ?></td>
                <td class="hide-mobile"><?= $product['default_rate'] !== null ? View::money($product['default_rate']) : '-' ?></td>
                <td>
                    <span class="badge <?= $product['status'] === 'active' ? 'badge-success' : 'badge-danger' ?>">
                        <?= View::e(ucfirst($product['status'])) ?>
                    </span>
                </td>
                <td style="text-align:right;">
                    <div class="action-btn-group">
                        <a href="<?= base_path('/products/' . (int) $product['id'] . '/edit') ?>" class="btn-action btn-action-edit" title="Edit Product">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                            <span>Edit</span>
                        </a>
                        <a href="<?= base_path('/products/' . (int) $product['id']) ?>" class="btn-action btn-action-view" title="View Product Details">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <span>View</span>
                        </a>
                        <form method="POST" action="<?= base_path('/products/' . (int) $product['id'] . '/delete') ?>" onsubmit="return confirm('Delete this product?');">
                            <?= \App\Core\CSRF::field() ?>
                            <button type="submit" class="btn-action btn-action-delete" title="Delete Product">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>Delete</span>
                            </button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($products)): ?>
        <tr>
            <td colspan="6" class="text-center text-muted">No products found.</td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>
</div>

<?php if (!empty($totalPages) && $totalPages > 1): ?>
<div class="pagination-bar">
    <span class="pagination-info">Page <?= (int) $page ?> of <?= (int) $totalPages ?> (<?= (int) $totalRecords ?> total products)</span>
    <div class="pagination-controls">
        <?php $queryParams = $_GET; ?>
        <?php if ($page > 1): ?>
            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page - 1])) ?>" class="btn-page">&lt; Prev</a>
        <?php else: ?>
            <span class="btn-page disabled">&lt; Prev</span>
        <?php endif; ?>

        <span class="btn-page active"><?= (int) $page ?></span>

        <?php if ($page < $totalPages): ?>
            <a href="?<?= http_build_query(array_merge($queryParams, ['page' => $page + 1])) ?>" class="btn-page">Next &gt;</a>
        <?php else: ?>
            <span class="btn-page disabled">Next &gt;</span>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>