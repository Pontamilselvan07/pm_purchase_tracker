<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

class DashboardController extends BaseController
{
    /**
     * Role-aware root redirect.
     */
    public function root(): void
    {
        if (!Auth::check()) {
            $this->redirect('/login');
            return;
        }

        if (Auth::isAdmin()) {
            $this->redirect('/admin/dashboard');
        } elseif (Auth::isManager()) {
            $this->redirect('/manager/dashboard');
        } else {
            $this->redirect('/customer/dashboard');
        }
    }

    /**
     * Admin dashboard.
     * High-level business, financial health, debtor ranking, and system metrics.
     */
    public function index(): void
    {
        $db = Database::getInstance();

        $totalSales = (float) ($db->fetchOne(
            "SELECT COALESCE(SUM(current_amount), 0) AS total FROM invoices"
        )['total'] ?? 0);

        $totalReceived = (float) ($db->fetchOne(
            "SELECT COALESCE(SUM(amount), 0) AS total FROM payments"
        )['total'] ?? 0);

        // Outstanding balance: sum of most recent invoice balance_due per customer
        $pendingBalance = (float) ($db->fetchOne(
            "SELECT COALESCE(SUM(i.balance_due), 0) AS total
             FROM invoices i
             INNER JOIN (
                 SELECT customer_id, MAX(invoice_no) AS latest_no
                 FROM invoices
                 GROUP BY customer_id
             ) latest ON latest.customer_id = i.customer_id AND latest.latest_no = i.invoice_no"
        )['total'] ?? 0);

        $totalPurchases = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM purchases")['c'] ?? 0);
        $totalInvoices = (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM invoices")['c'] ?? 0);

        $kpis = [
            'total_sales' => $totalSales,
            'total_received' => $totalReceived,
            'pending_balance' => $pendingBalance,
            'total_purchases' => $totalPurchases,
            'total_invoices' => $totalInvoices,
        ];

        // Top Customers by Pending Balance (Limit 5)
        $topPendingCustomers = $db->query(
            "SELECT u.id, u.name, u.phone,
                    i.balance_due,
                    (SELECT COUNT(*) FROM invoices WHERE customer_id = u.id) AS invoice_count,
                    (SELECT COALESCE(SUM(pay.amount), 0) FROM payments pay JOIN invoices inv ON inv.invoice_no = pay.invoice_no WHERE inv.customer_id = u.id) AS total_paid
             FROM users u
             JOIN invoices i ON i.customer_id = u.id
             INNER JOIN (
                 SELECT customer_id, MAX(invoice_no) AS latest_no
                 FROM invoices
                 GROUP BY customer_id
             ) latest ON latest.customer_id = i.customer_id AND latest.latest_no = i.invoice_no
             WHERE i.balance_due > 0
             ORDER BY i.balance_due DESC
             LIMIT 5"
        );

        // Recent Open / Unpaid Invoices (Limit 5)
        $recentUnpaidInvoices = $db->query(
            "SELECT i.*, u.name AS customer_name
             FROM invoices i
             JOIN users u ON u.id = i.customer_id
             WHERE i.balance_due > 0 AND i.carried_forward_to IS NULL
             ORDER BY i.invoice_no DESC
             LIMIT 5"
        );

        // System Health Stats
        $systemStats = [
            'active_customers' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE role = 'customer' AND status = 'active'")['c'] ?? 0),
            'inactive_customers' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE role = 'customer' AND status = 'inactive'")['c'] ?? 0),
            'total_products' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM products WHERE status = 'active'")['c'] ?? 0),
            'total_managers' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE role = 'manager' AND status = 'active'")['c'] ?? 0),
            'total_admins' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE role = 'admin' AND status = 'active'")['c'] ?? 0),
        ];

        $this->view('dashboard/admin', [
            'title' => 'Admin Dashboard',
            'kpis' => $kpis,
            'topPendingCustomers' => $topPendingCustomers,
            'recentUnpaidInvoices' => $recentUnpaidInvoices,
            'systemStats' => $systemStats,
        ]);
    }

    /**
     * Manager dashboard — operational day-to-day workflow, pending customer purchases.
     */
    public function managerIndex(): void
    {
        $db = Database::getInstance();

        $today = $db->fetchOne(
            'SELECT COUNT(DISTINCT p.id) AS c, COALESCE(SUM(pi.quantity), 0) AS q
             FROM purchases p
             LEFT JOIN purchase_items pi ON pi.purchase_id = p.id
             WHERE p.purchase_date = ?',
            [date('Y-m-d')]
        );

        $stats = [
            'today_count' => (int) ($today['c'] ?? 0),
            'today_qty' => (float) ($today['q'] ?? 0),
            'unsettled_count' => (int) ($db->fetchOne('SELECT COUNT(*) AS c FROM purchases WHERE invoice_no IS NULL')['c'] ?? 0),
            'active_products' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM products WHERE status = 'active'")['c'] ?? 0),
            'active_customers' => (int) ($db->fetchOne("SELECT COUNT(*) AS c FROM users WHERE role = 'customer' AND status = 'active'")['c'] ?? 0),
        ];

        // Customer Unsettled Purchases Overview (Actionable for Manager)
        $customerOverview = $db->query(
            "SELECT u.id, u.name, u.phone,
                    COUNT(p.id) AS unsettled_count
             FROM users u
             LEFT JOIN purchases p ON p.customer_id = u.id AND p.invoice_no IS NULL
             WHERE u.role = 'customer' AND u.status = 'active'
             GROUP BY u.id
             ORDER BY unsettled_count DESC, u.name ASC
             LIMIT 8"
        );

        // Recent Purchases Activity (Limit 5)
        $recentPurchases = $db->query(
            "SELECT p.*, u.name AS customer_name,
                    COUNT(pi.id) AS total_items,
                    COALESCE(SUM(pi.quantity), 0) AS total_quantity
             FROM purchases p
             JOIN users u ON u.id = p.customer_id
             LEFT JOIN purchase_items pi ON pi.purchase_id = p.id
             GROUP BY p.id
             ORDER BY p.purchase_date DESC, p.purchase_time DESC, p.id DESC
             LIMIT 5"
        );

        $this->view('dashboard/manager', [
            'title' => 'Manager Dashboard',
            'stats' => $stats,
            'customerOverview' => $customerOverview,
            'recentPurchases' => $recentPurchases,
        ]);
    }

    /**
     * Customer dashboard — personal balance + recent 5 purchases and settlements.
     */
    public function customerIndex(): void
    {
        $db = Database::getInstance();
        $customerId = Auth::id();

        // Latest invoice balance_due
        $latestInvoice = $db->fetchOne(
            'SELECT * FROM invoices WHERE customer_id = ? ORDER BY invoice_no DESC LIMIT 1',
            [$customerId]
        );
        $outstanding = $latestInvoice ? (float) $latestInvoice['balance_due'] : 0.0;

        // Recent 5 Purchases
        $recentPurchases = $db->query(
            "SELECT p.*,
                    COUNT(pi.id) AS total_items,
                    COALESCE(SUM(pi.quantity), 0) AS total_quantity
             FROM purchases p
             LEFT JOIN purchase_items pi ON pi.purchase_id = p.id
             WHERE p.customer_id = ?
             GROUP BY p.id
             ORDER BY p.purchase_date DESC, p.purchase_time DESC, p.id DESC
             LIMIT 5",
            [$customerId]
        );

        // Unsettled purchases stats for this customer
        $unsettledStats = $db->fetchOne(
            "SELECT COUNT(DISTINCT p.id) AS order_count,
                    COALESCE(SUM(pi.quantity), 0) AS total_qty,
                    COUNT(pi.id) AS total_items,
                    COALESCE(SUM(pi.quantity * COALESCE(pr.default_rate, 0)), 0) AS approx_amount
             FROM purchases p
             LEFT JOIN purchase_items pi ON pi.purchase_id = p.id
             LEFT JOIN products pr ON pr.id = pi.product_id
             WHERE p.customer_id = ? AND p.invoice_no IS NULL",
            [$customerId]
        );

        // Recent 5 Settlements
        $myInvoices = $db->query(
            'SELECT * FROM invoices WHERE customer_id = ? ORDER BY invoice_no DESC LIMIT 5',
            [$customerId]
        );

        $this->view('dashboard/customer', [
            'title' => 'My Dashboard',
            'outstanding' => $outstanding,
            'unsettledCount' => (int) ($unsettledStats['order_count'] ?? 0),
            'unsettledApproxAmount' => (float) ($unsettledStats['approx_amount'] ?? 0.0),
            'unsettledTotalQty' => (float) ($unsettledStats['total_qty'] ?? 0.0),
            'latestInvoice' => $latestInvoice,
            'recentPurchases' => $recentPurchases,
            'myInvoices' => $myInvoices,
        ]);
    }
}