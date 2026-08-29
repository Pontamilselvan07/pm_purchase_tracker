<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

class PaymentController extends BaseController
{
    /**
     * Record payment form (admin/manager only).
     * Lists open invoices (balance_due > 0) to pay against.
     */
    public function create(): void
    {
        $db = Database::getInstance();

        $invoices = $db->query(
            "SELECT i.invoice_no, i.total_due, i.amount_paid, i.balance_due,
                    i.from_date, i.to_date, u.name AS customer_name
             FROM invoices i
             JOIN users u ON u.id = i.customer_id
             WHERE i.balance_due > 0
             ORDER BY i.invoice_no DESC"
        );

        $selectedInvoiceNo = $this->get('invoice_no');

        $this->view('payments/create', [
            'title' => 'Record Payment',
            'invoices' => $invoices,
            'selectedInvoiceNo' => $selectedInvoiceNo,
        ]);
    }

    /**
     * Store a payment against an existing invoice.
     *
     * [FIXED #2] Additive accumulation, NOT overwrite:
     *   new_amount_paid = existing amount_paid + this payment
     *   balance_due     = total_due - new_amount_paid
     * Validation: payment > 0 AND new_amount_paid <= total_due.
     *
     * Also inserts a row into the payments table for full audit trail.
     */
    public function store(): void
    {
        $this->csrfCheck();
        $db = Database::getInstance();

        $invoiceNo = (int) $this->post('invoice_no');
        $amountRaw = $this->post('amount');
        $paymentMethod = (string) $this->post('payment_method', '');
        $paymentDate = (string) $this->post('payment_date', '');
        $notes = trim((string) $this->post('notes', ''));

        $invoice = $db->fetchOne('SELECT * FROM invoices WHERE invoice_no = ?', [$invoiceNo]);
        if (!$invoice) {
            View::flash('error', 'Invoice not found.');
            $this->redirect('/payments/create');
            return;
        }

        if ($amountRaw === null || trim((string) $amountRaw) === '' || !is_numeric($amountRaw)) {
            View::flash('error', 'Payment amount must be a number.');
            $this->redirect('/payments/create?invoice_no=' . $invoiceNo);
            return;
        }

        $amount = round((float) $amountRaw, 2);

        // Must be a positive payment.
        if ($amount <= 0) {
            View::flash('error', 'Payment amount must be greater than 0.');
            $this->redirect('/payments/create?invoice_no=' . $invoiceNo);
            return;
        }

        // Cumulative payments can never exceed total_due.
        $newAmountPaid = round((float) $invoice['amount_paid'] + $amount, 2);
        $totalDue = round((float) $invoice['total_due'], 2);

        if ($newAmountPaid > $totalDue) {
            View::flash(
                'error',
                'Payment rejected: total paid would be ' . View::money($newAmountPaid)
                . ' which exceeds the total due of ' . View::money($totalDue)
                . '. Maximum allowed now: ' . View::money(round($totalDue - (float) $invoice['amount_paid'], 2)) . '.'
            );
            $this->redirect('/payments/create?invoice_no=' . $invoiceNo);
            return;
        }

        $allowedMethods = ['cash', 'upi', 'bank_transfer', 'other'];
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $paymentMethod = '';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
            $paymentDate = date('Y-m-d');
        }

        $balanceDue = round($totalDue - $newAmountPaid, 2);

        // Append an audit line to notes so earlier payments are never lost.
        $logLine = sprintf(
            '%s payment of Rs. %s via %s on %s',
            ucfirst(Auth::name() ?? 'staff'),
            number_format($amount, 2),
            $paymentMethod !== '' ? str_replace('_', ' ', $paymentMethod) : 'unspecified',
            $paymentDate
        );
        if ($notes !== '') {
            $logLine .= ' — ' . $notes;
        }
        $updatedNotes = trim(((string) $invoice['notes']) . "
" . $logLine);

        $db->beginTransaction();
        try {
            // 1. Insert payment record into payments table
            $db->execute(
                'INSERT INTO payments
                 (invoice_no, amount, payment_method, payment_date, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [
                    $invoiceNo,
                    $amount,
                    $paymentMethod !== '' ? $paymentMethod : null,
                    $paymentDate,
                    $notes !== '' ? $notes : null,
                    Auth::id(),
                ]
            );

            // 2. Update invoice summary
            $db->execute(
                'UPDATE invoices
                 SET amount_paid = ?, balance_due = ?, payment_method = ?, payment_date = ?, notes = ?
                 WHERE invoice_no = ?',
                [
                    $newAmountPaid,
                    $balanceDue,
                    $paymentMethod !== '' ? $paymentMethod : $invoice['payment_method'],
                    $paymentDate,
                    $updatedNotes,
                    $invoiceNo,
                ]
            );

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollBack();
            View::flash('error', 'Payment recording failed: ' . $e->getMessage());
            $this->redirect('/payments/create?invoice_no=' . $invoiceNo);
            return;
        }

        View::flash(
            'success',
            'Payment recorded. Total paid: ' . View::money($newAmountPaid)
            . ', remaining balance: ' . View::money($balanceDue) . '.'
        );
        $this->redirect('/settlements');
    }

    /**
     * Payment history for a specific invoice.
     */
    public function history(): void
    {
        $db = Database::getInstance();
        $isStaff = Auth::isStaff();

        $invoiceNo = (int) ($this->get('invoice_no') ?? 0);
        if ($invoiceNo <= 0) {
            View::flash('error', 'Invalid invoice number.');
            $this->redirect('/settlements');
            return;
        }

        $invoice = $db->fetchOne(
            'SELECT i.*, u.name AS customer_name
             FROM invoices i
             JOIN users u ON u.id = i.customer_id
             WHERE i.invoice_no = ?',
            [$invoiceNo]
        );

        if (!$invoice) {
            View::flash('error', 'Invoice not found.');
            $this->redirect('/settlements');
            return;
        }

        // Customers can only view their own payment history
        if (!$isStaff && (int) $invoice['customer_id'] !== Auth::id()) {
            View::flash('error', 'You are not allowed to view this payment history.');
            $this->redirect('/settlements');
            return;
        }

        $payments = $db->query(
            'SELECT p.*, u.name AS created_by_name
             FROM payments p
             JOIN users u ON u.id = p.created_by
             WHERE p.invoice_no = ?
             ORDER BY p.payment_date ASC, p.id ASC',
            [$invoiceNo]
        );

        $this->view('payments/history', [
            'title' => 'Payment History — Invoice #' . $invoiceNo,
            'invoice' => $invoice,
            'payments' => $payments,
            'isStaff' => $isStaff,
        ]);
    }
}
