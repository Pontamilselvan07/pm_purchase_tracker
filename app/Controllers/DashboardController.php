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
     * Outstanding balance = per customer, the balance_due of their MOST RECENT
     * invoice only, summed across customers (never a naive SUM across invoices,
     * which would double-count carried-forward balances).
     */
    public function index(): void
    {
        $db = Database::getInstance();

        $stats = [
            'total_customers' => (int) $db->fetchOne(
                "SELECT COUNT(*) AS c FROM users WHERE role = 'customer'"
            )['c'],
            'total_products' => (int) $db->fetchOne('SELECT COUNT(*) AS c FROM products')['c'],
            'outstanding_total' => 0.0,
        ];

        // [FIXED #1] Corrected outstanding: most recent invoice per customer only.
        $stats['outstanding_total'] = (float) $db->fetchOne(
            "SELECT COALESCE(SUM(i.balance_due), 0) AS total
             FROM invoices i
             INNER JOIN (
                 SELECT customer_id, MAX(invoice_no) AS latest_no
                 FROM invoices
                 GROUP BY customer_id
             ) latest ON latest.customer_id = i.customer_id AND latest.latest_no = i.invoice_no"
        )['total'];

        $recentSettlements = $db->query(
            "SELECT i.*, u.name AS customer_name
             FROM invoices i
             JOIN users u ON u.id = i.customer_id
             ORDER BY i.invoice_no DESC
             LIMIT 5"
        );

        $this->view('dashboard/admin', [
            'title' => 'Admin Dashboard',
            'stats' => $stats,
            'recentSettlements' => $recentSettlements,
        ]);
    }

    /**
     * Manager dashboard — read-only view of everything, no user management.
     */
    public function managerIndex(): void
    {
        $db = Database::getInstance();

        $stats = [
            'today_count' => 0,
            'today_qty' => 0.0,
            'unsettled_count' => 0,
            'outstanding_total' => 0.0,
        ];

        $today = $db->fetchOne(
            'SELECT COUNT(*) AS c, COALESCE(SUM(quantity), 0) AS q FROM purchases WHERE purchase_date = ?',
            [date('Y-m-d')]
        );
        $stats['today_count'] = (int) $today['c'];
        $stats['today_qty'] = (float) $today['q'];

        $stats['unsettled_count'] = (int) $db->fetchOne(
            'SELECT COUNT(*) AS c FROM purchases WHERE invoice_no IS NULL'
        )['c'];

        // Same corrected rule as admin dashboard.
        $stats['outstanding_total'] = (float) $db->fetchOne(
            "SELECT COALESCE(SUM(i.balance_due), 0) AS total
             FROM invoices i
             INNER JOIN (
                 SELECT customer_id, MAX(invoice_no) AS latest_no
                 FROM invoices
                 GROUP BY customer_id
             ) latest ON latest.customer_id = i.customer_id AND latest.latest_no = i.invoice_no"
        )['total'];

        $recentPurchases = $db->query(
            "SELECT p.*, u.name AS customer_name, pr.name AS product_name, pr.unit
             FROM purchases p
             JOIN users u ON u.id = p.customer_id
             JOIN products pr ON pr.id = p.product_id
             ORDER BY p.purchase_date DESC, p.purchase_time DESC, p.id DESC
             LIMIT 10"
        );

        $recentSettlements = $db->query(
            "SELECT i.*, u.name AS customer_name
             FROM invoices i
             JOIN users u ON u.id = i.customer_id
             ORDER BY i.invoice_no DESC
             LIMIT 5"
        );

        $this->view('dashboard/manager', [
            'title' => 'Manager Dashboard',
            'stats' => $stats,
            'recentPurchases' => $recentPurchases,
            'recentSettlements' => $recentSettlements,
        ]);
    }

    /**
     * Customer dashboard — own recent purchases + own outstanding balance
     * (latest invoice balance_due; 0 when no invoice exists yet).
     */
    public function customerIndex(): void
    {
        $db = Database::getInstance();
        $customerId = Auth::id();

        // Latest invoice only → its balance_due is the outstanding amount.
        $latestInvoice = $db->fetchOne(
            'SELECT * FROM invoices WHERE customer_id = ? ORDER BY invoice_no DESC LIMIT 1',
            [$customerId]
        );
        $outstanding = $latestInvoice ? (float) $latestInvoice['balance_due'] : 0.0;

        $recentPurchases = $db->query(
            "SELECT p.*, pr.name AS product_name, pr.unit
             FROM purchases p
             JOIN products pr ON pr.id = p.product_id
             WHERE p.customer_id = ?
             ORDER BY p.purchase_date DESC, p.purchase_time DESC, p.id DESC
             LIMIT 10",
            [$customerId]
        );

        $myInvoices = $db->query(
            'SELECT * FROM invoices WHERE customer_id = ? ORDER BY invoice_no DESC LIMIT 5',
            [$customerId]
        );

        $this->view('dashboard/customer', [
            'title' => 'My Dashboard',
            'outstanding' => $outstanding,
            'latestInvoice' => $latestInvoice,
            'recentPurchases' => $recentPurchases,
            'myInvoices' => $myInvoices,
        ]);
    }
}