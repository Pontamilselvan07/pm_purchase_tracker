<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\Validator;
use App\Core\View;
use App\Services\PdfService;

class SettlementController extends BaseController
{
    /**
     * Settlement history.
     * Staff: all invoices (filterable by customer). Customer: own only.
     */
    public function history(): void
    {
        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        $selectedCustomerId = $this->get('customer_id');
        $currentSort = strtolower((string) ($this->get('sort') ?? 'desc'));
        if ($currentSort !== 'asc') {
            $currentSort = 'desc';
        }
        $orderDir = ($currentSort === 'asc') ? 'ASC' : 'DESC';

        $params = [];
        $where = [];

        if (!$isStaff) {
            $where[] = 'i.customer_id = ?';
            $params[] = Auth::id();
        } elseif ($selectedCustomerId !== null && $selectedCustomerId !== '' && is_numeric($selectedCustomerId)) {
            $where[] = 'i.customer_id = ?';
            $params[] = (int) $selectedCustomerId;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $page = max(1, (int) ($this->get('page') ?? 1));
        $perPage = 10;

        $countRow = $db->fetchOne(
            "SELECT COUNT(*) AS total
             FROM invoices i
             {$whereSql}",
            $params
        );
        $totalRecords = (int) ($countRow['total'] ?? 0);
        $totalPages = max(1, (int) ceil($totalRecords / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $invoices = $db->query(
            "SELECT i.*, u.name AS customer_name
             FROM invoices i
             JOIN users u ON u.id = i.customer_id
             {$whereSql}
             ORDER BY i.created_at {$orderDir}, i.invoice_no {$orderDir}
             LIMIT {$perPage} OFFSET {$offset}",
            $params
        );

        $customers = $isStaff
            ? $db->query("SELECT id, name FROM users WHERE role = 'customer' ORDER BY name")
            : [];

        $this->view('settlements/history', [
            'title' => $isStaff ? 'Settlement History' : 'My Settlements',
            'invoices' => $invoices,
            'customers' => $customers,
            'selectedCustomerId' => $selectedCustomerId,
            'currentSort' => $currentSort,
            'isStaff' => $isStaff,
            'page' => $page,
            'totalPages' => $totalPages,
            'totalRecords' => $totalRecords,
        ]);
    }

    /**
     * Show detailed on-screen view of an invoice settlement.
     */
    public function show(int $id): void
    {
        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        $invoice = $db->fetchOne(
            "SELECT i.*, u.name AS customer_name, u.phone AS customer_phone, u.email AS customer_email,
                    cb.name AS created_by_name
             FROM invoices i
             JOIN users u ON u.id = i.customer_id
             LEFT JOIN users cb ON cb.id = i.created_by
             WHERE i.invoice_no = ?",
            [$id]
        );

        if (!$invoice) {
            View::flash('error', 'Invoice not found.');
            $this->redirect('/settlements');
            return;
        }

        if (!$isStaff && (int) $invoice['customer_id'] !== (int) Auth::id()) {
            View::flash('error', 'Access denied.');
            $this->redirect('/settlements');
            return;
        }

        // Get purchases and items for this invoice
        $purchases = $db->query(
            "SELECT p.id, p.purchase_date, p.purchase_time,
                    pi.product_id, pi.quantity, pr.name AS product_name, pr.unit
             FROM purchases p
             JOIN purchase_items pi ON pi.purchase_id = p.id
             JOIN products pr ON pr.id = pi.product_id
             WHERE p.invoice_no = ?
             ORDER BY p.purchase_date ASC, p.purchase_time ASC, p.id ASC",
            [$id]
        );

        // Get payment history
        $payments = $db->query(
            "SELECT pay.*, u.name AS recorded_by_name
             FROM payments pay
             LEFT JOIN users u ON u.id = pay.created_by
             WHERE pay.invoice_no = ?
             ORDER BY pay.payment_date DESC, pay.id DESC",
            [$id]
        );

        $this->view('settlements/show', [
            'title' => 'Invoice #' . $id,
            'invoice' => $invoice,
            'purchases' => $purchases,
            'payments' => $payments,
            'isStaff' => $isStaff,
        ]);
    }

    /**
     * Create settlement form: pick customer + date range (Staff only).
     */
    public function create(): void
    {
        if (!Auth::isStaff()) {
            View::flash('error', 'Only Managers and Admins can create settlements.');
            $this->redirect('/settlements');
            return;
        }

        $db = Database::getInstance();
        $customers = $db->query(
            "SELECT id, name FROM users WHERE role = 'customer' AND status = 'active' ORDER BY name"
        );

        $this->view('settlements/create', [
            'title' => 'Create Settlement',
            'customers' => $customers,
        ]);
    }

    /**
     * Preview settlement: unsettled purchases grouped by product and by day (Staff only).
     */
    public function preview(): void
    {
        if (!Auth::isStaff()) {
            View::flash('error', 'Only Managers and Admins can create settlements.');
            $this->redirect('/settlements');
            return;
        }

        $this->csrfCheck();

        $result = $this->buildPreviewData(
            (int) $this->post('customer_id'),
            (string) $this->post('from_date'),
            (string) $this->post('to_date')
        );

        if ($result === null) {
            return; // buildPreviewData already flashed + redirected on failure
        }

        [$customer, $from, $to, $previousBalance, $products, $days] = $result;

        $this->renderPreviewView($customer, $from, $to, $previousBalance, $products, $days);
    }

    /**
     * Customer unsettled calculation/estimate.
     * Allows customers (or staff) to view an approximate estimate of all unbilled purchases
     * with standard product rates and previous balance, so they can prepare payment.
     * Strictly read-only; no invoice creation is permitted.
     */
    public function estimate(): void
    {
        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        if ($isStaff) {
            $customerId = (int) ($this->get('customer_id') ?? 0);
            if ($customerId <= 0) {
                View::flash('error', 'Please select a customer to view estimate.');
                $this->redirect('/settlements');
                return;
            }
        } else {
            $customerId = (int) Auth::id();
        }

        $customer = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$customerId]);
        if (!$customer) {
            View::flash('error', 'Customer not found.');
            $this->redirect('/settlements');
            return;
        }

        // Fetch ALL unsettled purchases for this customer
        $from = $this->get('from_date');
        $to = $this->get('to_date');

        $where = ['p.customer_id = ?', 'p.invoice_no IS NULL'];
        $params = [$customerId];

        if (!empty($from) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $from)) {
            $where[] = 'p.purchase_date >= ?';
            $params[] = (string) $from;
        }
        if (!empty($to) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $to)) {
            $where[] = 'p.purchase_date <= ?';
            $params[] = (string) $to;
        }

        $whereSql = implode(' AND ', $where);

        $purchases = $db->query(
            "SELECT p.id, p.purchase_date, p.purchase_time,
                    pi.product_id, pi.quantity,
                    pr.name AS product_name, pr.unit, pr.default_rate, pr.short_name
             FROM purchases p
             JOIN purchase_items pi ON pi.purchase_id = p.id
             JOIN products pr ON pr.id = pi.product_id
             WHERE {$whereSql}
             ORDER BY p.purchase_date ASC, p.purchase_time ASC, p.id ASC",
            $params
        );

        $previousBalance = $this->lookupPreviousBalance($db, $customerId);

        // Group purchases by product and by order
        $products = [];
        $orders = [];
        $days = [];
        $totalEstimatedAmount = 0.0;
        $totalEstimatedQuantity = 0.0;

        foreach ($purchases as $p) {
            $prodId = (int) $p['product_id'];
            $qty = (float) $p['quantity'];
            $rate = (float) ($p['default_rate'] ?? 0.0);
            $amount = round($qty * $rate, 2);

            if (!isset($products[$prodId])) {
                $products[$prodId] = [
                    'id' => $prodId,
                    'name' => $p['product_name'],
                    'unit' => $p['unit'],
                    'short_name' => $p['short_name'],
                    'default_rate' => $rate,
                    'qty' => 0.0,
                    'estimated_amount' => 0.0,
                ];
            }
            $products[$prodId]['qty'] += $qty;
            $products[$prodId]['estimated_amount'] += $amount;
            $totalEstimatedAmount += $amount;
            $totalEstimatedQuantity += $qty;

            $orderId = (int) $p['id'];
            if (!isset($orders[$orderId])) {
                $orders[$orderId] = [
                    'id' => $orderId,
                    'date' => $p['purchase_date'],
                    'time' => $p['purchase_time'],
                    'items' => [],
                    'order_total' => 0.0,
                ];
            }
            $orders[$orderId]['items'][] = [
                'product_name' => $p['product_name'],
                'unit' => $p['unit'],
                'qty' => $qty,
                'rate' => $rate,
                'amount' => $amount,
            ];
            $orders[$orderId]['order_total'] += $amount;
        }

        $totalEstimatedPayable = round($previousBalance + $totalEstimatedAmount, 2);

        $this->view('settlements/estimate', [
            'title' => 'Purchase Estimate',
            'customer' => $customer,
            'purchases' => $purchases,
            'products' => array_values($products),
            'orders' => array_values($orders),
            'previousBalance' => $previousBalance,
            'totalEstimatedAmount' => $totalEstimatedAmount,
            'totalEstimatedPayable' => $totalEstimatedPayable,
            'totalEstimatedQuantity' => $totalEstimatedQuantity,
            'isStaff' => $isStaff,
        ]);
    }

    /**
     * Confirm settlement: validate rates, compute totals, run the atomic
     * DB transaction + staged-PDF sequence, then move the PDF into place (Staff only).
     */
    public function confirm(): void
    {
        if (!Auth::isStaff()) {
            View::flash('error', 'Only Managers and Admins can create and confirm settlements.');
            $this->redirect('/settlements');
            return;
        }

        $this->csrfCheck();
        $db = Database::getInstance();

        $payload = $_SESSION['settlement_preview'] ?? null;
        if (!$payload || (time() - (int) $payload['created_at']) > 1800) {
            unset($_SESSION['settlement_preview']);
            View::flash('error', 'Settlement preview expired. Please start again.');
            $this->redirect('/settlements/create');
            return;
        }

        $customerId = (int) $payload['customer_id'];
        $from = (string) $payload['from_date'];
        $to = (string) $payload['to_date'];

        // Re-pull purchases at confirm time (source of truth; nothing stale).
        $purchases = $this->collectUnsettledPurchases($db, $customerId, $from, $to);

        // [FIXED #5b] Empty range can never produce an invoice.
        if (count($purchases) === 0) {
            unset($_SESSION['settlement_preview']);
            View::flash('error', 'No unsettled purchases in this date range.');
            $this->redirect('/settlements/create');
            return;
        }

        [$products, $days] = $this->groupPurchases($purchases);

        // ---- Validate a rate was entered for EVERY product in range ----
        $rates = [];
        $ratesValid = true;
        foreach ($products as $prod) {
            $raw = $this->post('rate_' . $prod['id']);
            if ($raw === null || trim((string) $raw) === '' || !is_numeric($raw) || (float) $raw < 0) {
                $ratesValid = false;
                break;
            }
            $rates[$prod['id']] = (float) $raw;
        }

        if (!$ratesValid) {
            View::flash('error', 'Please enter a valid rate (0 or more) for every product.');
            $customer = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$customerId]);
            $previousBalance = $this->lookupPreviousBalance($db, $customerId);
            $this->renderPreviewView($customer, $from, $to, $previousBalance, $products, $days, $rates);
            return;
        }

        // ---- Compute amounts ----
        $currentAmount = 0.0;
        foreach ($products as &$prod) {
            $prod['rate'] = $rates[$prod['id']];
            $prod['amount'] = round($prod['qty'] * $prod['rate'], 2);
            $currentAmount += $prod['amount'];
        }
        unset($prod);
        foreach ($days as &$day) {
            $day['total'] = 0.0;
            foreach ($day['rows'] as &$row) {
                $row['rate'] = $rates[$row['product_id']];
                $row['amount'] = round($row['qty'] * $row['rate'], 2);
                $day['total'] += $row['amount'];
            }
            unset($row);
            $day['total'] = round($day['total'], 2);
        }
        unset($day);

        $previousBalance = $this->lookupPreviousBalance($db, $customerId);
        $totalDue = round($previousBalance + $currentAmount, 2);

        // ---- amount_paid: full or partial, 0 <= paid <= total_due ----
        $amountPaidRaw = $this->post('amount_paid', '0');
        $paymentMethod = (string) $this->post('payment_method', '');
        $paymentDate = (string) $this->post('payment_date', '');
        $notes = trim((string) $this->post('notes', ''));

        if ($amountPaidRaw === '' || !is_numeric($amountPaidRaw) || (float) $amountPaidRaw < 0) {
            View::flash('error', 'Amount paid must be a number greater than or equal to 0.');
            $customer = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$customerId]);
            $this->renderPreviewView($customer, $from, $to, $previousBalance, $products, $days, $rates);
            return;
        }

        $amountPaid = round((float) $amountPaidRaw, 2);
        if ($amountPaid > $totalDue) {
            View::flash('error', 'Amount paid cannot exceed total due (' . View::money($totalDue) . ').');
            $customer = $db->fetchOne('SELECT * FROM users WHERE id = ?', [$customerId]);
            $this->renderPreviewView($customer, $from, $to, $previousBalance, $products, $days, $rates);
            return;
        }

        $balanceDue = round($totalDue - $amountPaid, 2);

        $allowedMethods = ['cash', 'upi', 'bank_transfer', 'other'];
        if ($paymentMethod !== '' && !in_array($paymentMethod, $allowedMethods, true)) {
            $paymentMethod = '';
        }
        if ($paymentDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
            $paymentDate = '';
        }
        if ($amountPaid > 0 && $paymentDate === '') {
            $paymentDate = date('Y-m-d');
        }

        $customerRow = $db->fetchOne('SELECT name FROM users WHERE id = ?', [$customerId]);

        // =========================================================
        // [FIXED #4] Atomic sequence:
        //   BEGIN TXN -> INSERT invoice -> generate PDF to TEMP path ->
        //   stamp purchases -> verify stamp count -> COMMIT ->
        //   move PDF temp -> permanent.
        //   On ANY failure: ROLLBACK + delete temp PDF (no orphans).
        // =========================================================
        $config = require __DIR__ . '/../../config/config.php';
        $tmpDir = $config['paths']['pdf_temp'];
        $finalDir = $config['paths']['pdf_storage'];

        // [FIXED #6] Ensure both directories exist and are writable by the
        // web-server user. If the configured temp dir is not writable, fall
        // back to the system temp directory so PDF generation never fails
        // due to a permissions problem.
        if (!is_dir($tmpDir)) {
            if (!@mkdir($tmpDir, 0775, true) && !is_dir($tmpDir)) {
                $tmpDir = sys_get_temp_dir();
            }
        }
        if (!is_dir($finalDir)) {
            if (!@mkdir($finalDir, 0775, true) && !is_dir($finalDir)) {
                View::flash('error', 'PDF storage directory is not writable. Please check server permissions.');
                $this->redirect('/settlements/create');
                return;
            }
        }

        if (!is_writable($tmpDir)) {
            $tmpDir = sys_get_temp_dir();
        }
        if (!is_writable($finalDir)) {
            View::flash('error', 'PDF storage directory is not writable. Please check server permissions.');
            $this->redirect('/settlements/create');
            return;
        }

        $invoiceNo = null;
        $tmpPath = null;

        $db->beginTransaction();
        try {
            $ratesJson = json_encode($rates);

            $invoiceNo = $db->insert(
                'INSERT INTO invoices
                    (customer_id, from_date, to_date, previous_balance, current_amount, total_due,
                     amount_paid, balance_due, rate_snapshot, payment_method, payment_date, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $customerId,
                    $from,
                    $to,
                    $previousBalance,
                    $currentAmount,
                    $totalDue,
                    $amountPaid,
                    $balanceDue,
                    $ratesJson,
                    $paymentMethod !== '' ? $paymentMethod : null,
                    $paymentDate !== '' ? $paymentDate : null,
                    $notes !== '' ? $notes : null,
                    Auth::id(),
                ]
            );

            // Audit record in payments table for initial payment
            if ($amountPaid > 0) {
                $db->execute(
                    'INSERT INTO payments (invoice_no, amount, payment_method, payment_date, notes, created_by)
                     VALUES (?, ?, ?, ?, ?, ?)',
                    [
                        $invoiceNo,
                        $amountPaid,
                        $paymentMethod !== '' ? $paymentMethod : null,
                        $paymentDate !== '' ? $paymentDate : date('Y-m-d'),
                        $notes !== '' ? $notes : 'Initial settlement payment',
                        Auth::id(),
                    ]
                );
            }

            // Mark previous open invoices for this customer as rolled over into this new invoice
            if ($previousBalance > 0) {
                $db->execute(
                    'UPDATE invoices
                     SET carried_forward_to = ?
                     WHERE customer_id = ?
                       AND invoice_no < ?
                       AND carried_forward_to IS NULL
                       AND balance_due > 0',
                    [$invoiceNo, $customerId, $invoiceNo]
                );
            }

            // Generate PDF to the TEMP location (NOT final yet).
            $tmpPath = rtrim($tmpDir, '/') . '/invoice_' . $invoiceNo . '.pdf';
            $pdfBytes = PdfService::generateSettlement([
                'invoice_no' => $invoiceNo,
                'customer_name' => $customerRow['name'] ?? '',
                'from_date' => $from,
                'to_date' => $to,
                'previous_balance' => $previousBalance,
                'current_amount' => $currentAmount,
                'total_due' => $totalDue,
                'amount_paid' => $amountPaid,
                'balance_due' => $balanceDue,
                'products' => array_map(fn ($p) => [
                    'name' => $p['name'],
                    'unit' => $p['unit'],
                    'qty' => $p['qty'],
                    'rate' => $p['rate'],
                    'amount' => $p['amount'],
                ], $products),
                'days' => array_map(fn ($d) => [
                    'date' => $d['date'],
                    'day' => $d['day'],
                    'rows' => array_map(fn ($r) => [
                        'product' => $r['product'],
                        'qty' => $r['qty'],
                        'rate' => $r['rate'],
                        'amount' => $r['amount'],
                    ], $d['rows']),
                    'total' => $d['total'],
                ], $days),
            ]);

            if (@file_put_contents($tmpPath, $pdfBytes) === false) {
                throw new \RuntimeException('Unable to write temporary PDF file.');
            }

            // Record final pdf_path (file moves there right after commit).
            $relativePath = 'storage/pdfs/invoice_' . $invoiceNo . '.pdf';
            $db->execute('UPDATE invoices SET pdf_path = ? WHERE invoice_no = ?', [$relativePath, $invoiceNo]);

            // Stamp all included purchases with the new invoice number.
            $purchaseIds = array_values(array_unique(array_map('intval', array_column($purchases, 'purchase_id'))));
            $placeholders = implode(',', array_fill(0, count($purchaseIds), '?'));
            $stamped = $db->execute(
                "UPDATE purchases SET invoice_no = ? WHERE id IN ({$placeholders}) AND invoice_no IS NULL",
                array_merge([$invoiceNo], $purchaseIds)
            );

            if ($stamped !== count($purchaseIds)) {
                throw new \RuntimeException('Purchase stamping mismatch — rolling back.');
            }

            $db->commit();
        } catch (\Throwable $e) {
            if ($db->getPdo()->inTransaction()) {
                $db->rollBack();
            }
            // No orphaned temp PDF.
            if ($tmpPath !== null && is_file($tmpPath)) {
                @unlink($tmpPath);
            }
            View::flash('error', 'Settlement failed: ' . $e->getMessage());
            $this->redirect('/settlements/create');
            return;
        }

        // Commit succeeded -> move PDF from temp to permanent storage.
        $finalPath = rtrim($finalDir, '/') . '/invoice_' . $invoiceNo . '.pdf';
        if (!@rename($tmpPath, $finalPath)) {
            // Fallback: copy + delete.
            if (!(@copy($tmpPath, $finalPath) && @unlink($tmpPath))) {
                // Invoice row is committed and intact; surface a warning that
                // the file still needs moving (download will report if absent).
                View::flash('error', "Settlement #{$invoiceNo} created, but the PDF could not be moved into permanent storage.");
                unset($_SESSION['settlement_preview']);
                $this->redirect('/settlements');
                return;
            }
        }

        unset($_SESSION['settlement_preview']);
        View::flash('success', "Settlement #{$invoiceNo} created successfully.");
        $this->redirect('/settlements');
    }

    /**
     * Download stored PDF (customers may download their own invoices only).
     */
    public function download(int $id): void
    {
        $db = Database::getInstance();
        $invoice = $db->fetchOne('SELECT * FROM invoices WHERE invoice_no = ?', [$id]);

        if (!$invoice) {
            View::flash('error', 'Invoice not found.');
            $this->redirect('/settlements');
            return;
        }

        if (Auth::isCustomer() && (int) $invoice['customer_id'] !== Auth::id()) {
            View::flash('error', 'You are not allowed to download this invoice.');
            $this->redirect('/settlements');
            return;
        }

        if (empty($invoice['pdf_path'])) {
            View::flash('error', 'PDF is not available for this invoice.');
            $this->redirect('/settlements');
            return;
        }

        $config = require __DIR__ . '/../../config/config.php';
        $projectRoot = dirname(__DIR__, 2);
        $path = $projectRoot . '/' . ltrim((string) $invoice['pdf_path'], '/');
        $storageReal = realpath($config['paths']['pdf_storage']);
        $real = realpath($path);

        // Serve ONLY files inside the persistent PDF directory.
        if (!$real || !$storageReal || strpos($real, $storageReal) !== 0 || !is_file($real)) {
            View::flash('error', 'PDF file is missing on the server.');
            $this->redirect('/settlements');
            return;
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="invoice_' . $invoice['invoice_no'] . '.pdf"');
        header('Content-Length: ' . (string) filesize($real));
        header('Cache-Control: private, max-age=0, must-revalidate');
        readfile($real);
        exit;
    }

    // ------------------------------------------------------------------
    // Internal helpers
    // ------------------------------------------------------------------

    /**
     * Shared preview builder used by both preview() and confirm().
     * Returns [customer, from, to, previousBalance, products, days] or null
     * after flashing + redirecting on validation failure.
     */
    private function buildPreviewData(int $customerId, string $from, string $to): ?array
    {
        $db = Database::getInstance();

        $validator = new Validator();
        $valid = $validator->validate(
            ['customer_id' => $customerId, 'from_date' => $from, 'to_date' => $to],
            [
                'customer_id' => 'required|numeric',
                'from_date' => 'required|date',
                'to_date' => 'required|date',
            ]
        );

        if (!$valid) {
            View::flash('error', $validator->firstError());
            $this->redirect('/settlements/create');
            return null;
        }

        if ($from > $to) {
            View::flash('error', 'From date must be before or equal to To date.');
            $this->redirect('/settlements/create');
            return null;
        }

        if ($to > date('Y-m-d')) {
            View::flash('error', 'Date range cannot extend into the future.');
            $this->redirect('/settlements/create');
            return null;
        }

        $customer = $db->fetchOne(
            "SELECT * FROM users WHERE id = ? AND role = 'customer'",
            [$customerId]
        );
        if (!$customer) {
            View::flash('error', 'Customer not found.');
            $this->redirect('/settlements/create');
            return null;
        }

        $purchases = $this->collectUnsettledPurchases($db, $customerId, $from, $to);

        // [FIXED #5b] Block empty ranges — never create a ₹0 invoice.
        if (count($purchases) === 0) {
            View::flash('error', 'No unsettled purchases in this date range.');
            $this->redirect('/settlements/create');
            return null;
        }

        [$products, $days] = $this->groupPurchases($purchases);
        $previousBalance = $this->lookupPreviousBalance($db, $customerId);

        // Persist context for the confirm step.
        $_SESSION['settlement_preview'] = [
            'customer_id' => $customerId,
            'from_date' => $from,
            'to_date' => $to,
            'created_at' => time(),
        ];

        return [$customer, $from, $to, $previousBalance, $products, $days];
    }

    /** All unsettled purchases for a customer within a date range. */
    private function collectUnsettledPurchases(Database $db, int $customerId, string $from, string $to): array
    {
        return $db->query(
            "SELECT p.id AS purchase_id, p.customer_id, p.purchase_date, p.purchase_time, p.invoice_no,
                    pi.id AS item_id, pi.product_id, pi.quantity,
                    pr.name AS product_name, pr.unit
             FROM purchases p
             JOIN purchase_items pi ON pi.purchase_id = p.id
             JOIN products pr ON pr.id = pi.product_id
             WHERE p.customer_id = ?
               AND p.invoice_no IS NULL
               AND p.purchase_date BETWEEN ? AND ?
             ORDER BY p.purchase_date ASC, p.purchase_time ASC, p.id ASC, pi.id ASC",
            [$customerId, $from, $to]
        );
    }

    /**
     * Group purchases into per-product totals and per-day breakdown rows.
     */
    private function groupPurchases(array $purchases): array
    {
        $products = [];
        $days = [];

        foreach ($purchases as $p) {
            $pid = (int) $p['product_id'];

            if (!isset($products[$pid])) {
                $products[$pid] = [
                    'id' => $pid,
                    'name' => $p['product_name'],
                    'unit' => $p['unit'],
                    'qty' => 0.0,
                ];
            }
            $products[$pid]['qty'] += (float) $p['quantity'];

            $date = $p['purchase_date'];
            if (!isset($days[$date])) {
                $days[$date] = [
                    'date' => $date,
                    'day' => date('l', strtotime($date)),
                    'rows' => [],
                ];
            }
            $days[$date]['rows'][] = [
                'product_id' => $pid,
                'product' => $p['product_name'],
                'unit' => $p['unit'],
                'qty' => (float) $p['quantity'],
            ];
        }

        return [array_values($products), array_values($days)];
    }

    /**
     * [FIXED #1 / #5a] Previous balance = balance_due of the customer's MOST
     * RECENT invoice only. First-ever settlement => explicitly 0, never null.
     */
    private function lookupPreviousBalance(Database $db, int $customerId): float
    {
        $latest = $db->fetchOne(
            'SELECT balance_due FROM invoices WHERE customer_id = ? ORDER BY invoice_no DESC LIMIT 1',
            [$customerId]
        );
        return $latest ? (float) $latest['balance_due'] : 0.0;
    }

    /**
     * Render the preview screen (optionally preserving entered rates).
     */
    private function renderPreviewView(
        array $customer,
        string $from,
        string $to,
        float $previousBalance,
        array $products,
        array $days,
        array $enteredRates = []
    ): void {
        $this->view('settlements/preview', [
            'title' => 'Settlement Preview',
            'customer' => $customer,
            'from' => $from,
            'to' => $to,
            'previousBalance' => $previousBalance,
            'products' => $products,
            'days' => $days,
            'enteredRates' => $enteredRates,
        ]);
    }
}