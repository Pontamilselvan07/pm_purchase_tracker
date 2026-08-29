# Purchase Tracker Web App — DB Schema & AI Agent Build Prompt

---

## 1. Revised Database Schema (DDL)

Key changes from your version, explained inline as comments.

```sql
CREATE DATABASE IF NOT EXISTS purchase_tracker;
USE purchase_tracker;

-- =========================================================
-- USERS (admin + customers)
-- =========================================================
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(150) NULL UNIQUE,
    username VARCHAR(100) NOT NULL UNIQUE,      -- customers log in with username, not phone/email
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'customer') NOT NULL DEFAULT 'customer',
                                        -- 'manager' has real, defined permissions —
                                        -- see the Role Permission Matrix below.
                                        -- Do not leave it half-wired.
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =========================================================
-- PRODUCTS
-- =========================================================
CREATE TABLE products (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    unit ENUM('kg', 'piece') NOT NULL DEFAULT 'kg',
    default_rate DECIMAL(10,2) NULL,   -- optional pre-fill only; actual rate always
                                        -- re-entered manually at settlement time
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- =========================================================
-- PURCHASES (daily entries customers/admin log)
-- =========================================================
CREATE TABLE purchases (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    quantity DECIMAL(10,2) NOT NULL,
    purchase_date DATE NOT NULL,
    purchase_time TIME NOT NULL,
    invoice_no INT UNSIGNED NULL,      -- NULL = not yet settled. Set once included
                                        -- in a settlement, so it's excluded from
                                        -- future date-range queries.
    created_by BIGINT UNSIGNED NOT NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (product_id) REFERENCES products(id),
    FOREIGN KEY (created_by) REFERENCES users(id),
    FOREIGN KEY (updated_by) REFERENCES users(id),

    INDEX idx_purchase_customer_datetime (customer_id, purchase_date, purchase_time),
    INDEX idx_purchase_product_date (product_id, purchase_date),
    INDEX idx_purchase_invoice (invoice_no)
);

-- =========================================================
-- INVOICES / SETTLEMENTS (one per settlement action)
-- No line-item breakdown is stored in the DB — the per-date,
-- per-product calculation is done in-memory at settlement time,
-- rendered straight into the downloadable PDF, and NOT persisted
-- as rows. Only the settlement totals are kept here. The PDF
-- itself (saved to disk, path stored below) is the permanent
-- record of how the total was calculated.
-- =========================================================
CREATE TABLE invoices (
    invoice_no INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id BIGINT UNSIGNED NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,

    previous_balance DECIMAL(12,2) NOT NULL DEFAULT 0,  -- carried from prior invoice's balance_due
    current_amount DECIMAL(12,2) NOT NULL,              -- sum of this period's purchases at settlement rates
    total_due DECIMAL(12,2) NOT NULL,                   -- previous_balance + current_amount
    amount_paid DECIMAL(12,2) NOT NULL DEFAULT 0,
    balance_due DECIMAL(12,2) NOT NULL DEFAULT 0,        -- total_due - amount_paid; feeds next invoice

    pdf_path VARCHAR(255) NULL,        -- where the generated settlement PDF is stored;
                                        -- this file is the only record of the day-by-day
                                        -- breakdown; back it up.
                                        -- NOTE: invoice_no is AUTO_INCREMENT and does not
                                        -- exist until this row is inserted, so pdf_path
                                        -- cannot be filled in on the initial INSERT — it's
                                        -- set via an UPDATE immediately after, once
                                        -- lastInsertId() is known. See the settlement
                                        -- workflow's atomic save sequence below.
    rate_snapshot JSON NULL,           -- quick-reference snapshot of the rate applied per
                                        -- product in THIS settlement, e.g.
                                        -- {"Product 1": {"unit": "kg", "rate": 10}, ...}
                                        -- lets you check "what rate did I charge" without
                                        -- opening the PDF. Does NOT include quantity/date
                                        -- breakdown — that's PDF-only, per rule above.

    payment_method ENUM('cash', 'upi', 'bank_transfer', 'other') NULL,
    payment_date DATE NULL,
    notes TEXT NULL,

    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (customer_id) REFERENCES users(id),
    FOREIGN KEY (created_by) REFERENCES users(id),

    INDEX idx_invoice_customer_date (customer_id, from_date, to_date)
);

-- Now that invoices exists, add the FK from purchases
ALTER TABLE purchases
    ADD CONSTRAINT fk_purchase_invoice
    FOREIGN KEY (invoice_no) REFERENCES invoices(invoice_no);
```

**Why `invoice_no` on `purchases` instead of a `paid/not_paid` status:** your rule is that a whole date range gets settled together, and if payment is partial, you don't reallocate it back onto individual product/date rows — you just carry the shortfall forward as a lump `balance_due`. Tying settlement to `invoice_no` (not a payment status) matches that exactly. Whether payment was full or partial doesn't affect whether purchases are "settled" — it only affects `balance_due` on the invoice.

---

## 2. Role Permission Matrix

`users.role` has three values: `admin`, `manager`, `customer`. Every one of them must have explicit, wired-up permissions — a role sitting in the DB enum with no defined behavior is a bug waiting to happen. Manager = admin minus user management, plus their own read-only dashboard.

| Capability | admin | manager | customer |
|---|---|---|---|
| Manage users (CRUD) | ✅ | ❌ | ❌ |
| Manage products (CRUD) | ✅ | ✅ | ❌ |
| Log purchase (any customer) | ✅ | ✅ | ❌ |
| Log purchase (self only) | ❌ | ❌ | ✅ |
| Edit/delete unsettled purchases | ✅ | ✅ | ❌ |
| Create settlement / invoice | ✅ | ✅ | ❌ |
| Record payment | ✅ | ✅ | ❌ |
| Download PDF | ✅ | ✅ | ✅ (own only) |
| Admin dashboard | ✅ | ❌ | ❌ |
| Manager dashboard (read-only, all customers) | ❌ | ✅ | ❌ |
| Customer dashboard | ❌ | ❌ | ✅ |

Route middleware needs (at least) `requireAdmin`, `requireManagerOrAdmin`, `requireCustomer`. Anywhere this document says "admin only" below, check it against this table — most such rules actually mean "admin/manager"; only user management is truly admin-exclusive.

---

## 3. Prompt to Hand to an AI Coding Agent

```
Build a mobile-friendly web app in PHP using a custom MVC pattern (no framework —
plain PHP, a single front controller, and a routes file mapping URIs to
Controller@method). Database: MySQL, schema provided below — use PDO with
prepared statements throughout.

## BUSINESS CONTEXT
A small manufacturing unit sells 5–10 raw products (may grow to 10) to about
5 regular customers. Customers buy daily, in varying quantities. Payment isn't
per-purchase — it's settled periodically (e.g. every few weeks) by generating
a statement for a date range, at which point a price-per-unit is applied
retroactively to every purchase in that range.

## ROLES
Three roles exist: `admin`, `manager`, `customer`. Follow the Role Permission
Matrix in Section 2 exactly — every role must have real, wired permissions;
none should be left half-implemented.

- **Admin**: full CRUD on Users and Products, can log a purchase on behalf of
  any customer, generates settlements/invoices, records payments, sees the
  full admin dashboard. Only admin can manage users.
- **Manager**: everything admin can do EXCEPT user management (no create/edit/
  delete on Users). Has their own read-only dashboard showing all customers'
  purchases and settlements, but no user CRUD links.
- **Customer**: logs in with username + password. Can only ADD purchase entries
  for themselves (their own daily purchase log) — cannot edit or delete any
  purchase once submitted. Can view their own purchase history grouped by
  date, and view/download their own settlement history.

## CORE ENTITIES
- Users (admin / customer roles)
- Products (name, unit — kg or piece, active/inactive)
- Purchases (customer, product, quantity, date, time — entered daily,
  no price at entry time)
- Invoices/Settlements (a settlement run for one customer over a date range —
  stores only totals + a path to the generated PDF; the per-date/per-product
  breakdown is calculated in-memory at settlement time and rendered into the
  PDF, NOT stored as separate database rows)

## KEY BUSINESS RULES — IMPLEMENT THESE EXACTLY

1. **Purchases have no price at entry.** A customer or admin just logs
   date + product + quantity. Price is decided only at settlement time.

2. **Settlement workflow (admin only):**
   a. Admin picks a customer and a date range (from_date to to_date).
   b. System pulls all of that customer's UNSETTLED purchases
      (invoice_no IS NULL) within that range, grouped by product.
   c. Admin enters a rate (₹ per kg/piece) for each product that appears
      in the range — entered fresh each time, not read from a fixed price list.
   d. System computes, per date per product: amount = quantity × rate.
      Then totals per date, and a grand total for the whole range —
      matching this exact layout:

      Date Range: 24-08-2026 to 25-08-2026
      Settlement
      [grand total table: Product | Quantity | Rate | Amount, then Total row]

      Date: 24-08-2026 (Day: Monday)
      [per-day table: Product | Quantity | Rate | Amount, then Total row]

      Date: 25-08-2026 (Day: Tuesday)
      [per-day table: ...]

   e. **Previous balance lookup:**
      - If the customer has at least one prior invoice: `previous_balance`
        = `balance_due` of their SINGLE MOST RECENT invoice only (by
        invoice_no/date — see the outstanding-balance rule in point 3 below,
        the same "most recent only" logic applies here).
      - If this is the customer's FIRST-EVER settlement (no prior invoice
        exists): `previous_balance` = 0, explicitly. Must not error, must
        not leave `total_due` null.
      - Then: `total_due = previous_balance + current_amount`.
   f. **Empty date range check:** if the selected date range contains ZERO
      unsettled purchases for that customer, BLOCK settlement creation —
      show a message like "No unsettled purchases in this date range" and
      do NOT create a ₹0 invoice. A settlement with nothing in it has no
      business meaning and would pollute settlement history.
   g. Admin records how much was actually paid (`amount_paid`) — may be full
      or partial. `balance_due = total_due - amount_paid`.
   h. **Atomic save sequence — order matters, because `invoice_no` is
      AUTO_INCREMENT and does not exist until the row is inserted:**
      1. Generate the settlement PDF (see rule 4) and write it to a TEMP
         path that does NOT depend on invoice_no — use a UUID or timestamp,
         e.g. `/storage/tmp/settlement_<uuid>.pdf`. Do not use a permanent
         path yet.
      2. Begin a SQL transaction.
      3. Insert the `invoices` row WITHOUT `pdf_path` (leave it NULL for
         now), including `total_due`, `previous_balance`, `current_amount`,
         `amount_paid`, `balance_due`, and `rate_snapshot` (a JSON object
         recording the rate applied per product in this settlement, e.g.
         `{"Product 1": {"unit": "kg", "rate": 10}}` — for quick reference
         without opening the PDF). Retrieve the new `invoice_no` via
         `lastInsertId()`.
      4. UPDATE that same invoice row (still inside the transaction),
         setting `pdf_path = "/storage/pdfs/invoice_<invoice_no>.pdf"`.
      5. Stamp every included `purchases` row with the new `invoice_no` so
         it's excluded from future settlements.
      6. Commit the transaction.
      7. Only AFTER commit succeeds: move the PDF file from its temp UUID
         path to the final `/storage/pdfs/invoice_<invoice_no>.pdf` path.
      8. If the transaction fails or rolls back at any point: delete the
         temp UUID file. Never leave an orphaned PDF referencing an invoice
         that doesn't exist, and never leave an invoice row pointing at a
         PDF that was never written.
      Do NOT persist the per-date/per-product quantity breakdown as
      separate database rows anywhere in this sequence — that exists only
      inside the PDF.
   i. IMPORTANT: if payment is partial, do NOT split it back across
      individual products/dates. The shortfall is just carried forward
      as a single lump `balance_due`, which becomes next settlement's
      `previous_balance`.
   j. Since the day-by-day breakdown is never stored in the DB, the
      generated PDF file is the only permanent record of quantity-per-date
      per product. Store PDFs in a persistent, backed-up directory (not a
      temp folder) — losing the file means that settlement's day-by-day
      detail is unrecoverable (only the lump total and rate_snapshot in
      `invoices` would remain).

3. **Outstanding balance calculation (all dashboards) — do NOT sum
   `balance_due` across all of a customer's invoices.** That double-counts:
   when a customer has an unpaid balance on an old invoice, it gets carried
   forward and absorbed into the NEXT invoice's `total_due` (as
   `previous_balance`). Once that next invoice is paid off, its own
   `balance_due` correctly becomes 0 — but the OLD invoice's `balance_due`
   row still sits in the table showing its original, now-stale amount.
   Summing across all invoices adds that stale amount back in.
   CORRECT RULE: per customer, outstanding balance = `balance_due` of their
   SINGLE MOST RECENT invoice only. Admin/manager dashboard totals = sum of
   each customer's most-recent-invoice balance, one per customer — not a
   raw `SUM(balance_due)` across the whole table.
   Test case: Customer has invoice #1 (`balance_due` = ₹3,000, now stale)
   and invoice #2 (fully paid, `balance_due` = ₹0). Dashboard must show
   outstanding = ₹0, not ₹3,000.

4. **Record Payment must be additive, never an overwrite.** When a payment
   is recorded against an existing invoice:
   ```
   new_amount_paid = existing_invoice.amount_paid + new_payment_amount
   balance_due = total_due - new_amount_paid
   ```
   Validation: `new_payment_amount` must be > 0, and `new_amount_paid` must
   never exceed `total_due` — reject the payment with an error if it would.
   Test case: invoice `total_due` = ₹10,000. Paid ₹7,000 at settlement time.
   Customer pays the remaining ₹3,000 a week later against the same
   invoice. Result must be `amount_paid` = ₹10,000, `balance_due` = ₹0.
   The original ₹7,000 must never be lost or silently overwritten.

5. **Settlement document must be downloadable** (PDF) in the exact tabular
   format shown above, including the previous balance / total due / amount
   paid / balance carried forward if applicable. This PDF is generated once
   at settlement time and re-served from `pdf_path` on later downloads —
   it is not regenerated from the database afterward (the raw data needed
   to regenerate the day-by-day view, i.e. quantity per line, no longer
   exists in the DB once settled).

6. **Customers cannot edit or delete purchases** — insert-only for them.
   Admin/manager can edit/delete unsettled purchases (invoice_no IS NULL)
   only; settled purchases should be locked.

7. **Product count is small (5 now, up to ~10) and mostly priced per kg,
   occasionally per piece** — keep the unit as a simple enum, not a complex
   pricing engine.

## SCREENS NEEDED
Admin: Dashboard, Users CRUD (admin-exclusive), Products CRUD, Log Purchase
(any customer), Unsettled Purchases view (per customer), Create Settlement
(rate entry → preview → confirm), Settlement/Invoice history + PDF download,
Record Payment.

Manager: same as Admin EXCEPT no Users CRUD. Has its own read-only
dashboard (all customers' purchases/settlements, no user management links)
instead of the admin dashboard.

Customer: Login, Add Purchase (self only), My Purchases (grouped by date),
My Settlement History + PDF download.

## TECH REQUIREMENTS
- PHP MVC folders: /app/Controllers, /app/Models, /app/Views, /config,
  /public (front controller index.php + assets), routes.php for the router.
- Session-based auth, password_hash()/password_verify(), role-based route
  guards for all three roles (admin, manager, customer middleware) per the
  Role Permission Matrix in Section 2.
- PDO with prepared statements everywhere — no raw string-interpolated SQL.
- CSRF token on all POST forms.
- Server-side validation on all inputs (quantity > 0, valid dates, etc).
- Responsive/mobile-first CSS (this is used on phones day-to-day for
  logging purchases).
- PDF generation for settlement statements (e.g. dompdf), matching the
  layout above.

## TESTING CHECKLIST — verify all of these explicitly before considering
## the settlement/payment/roles logic done:
- Manager cannot access user management routes (direct URL access blocked);
  manager CAN access products/purchases/settlement/payment routes.
- Customer with invoice #1 (`balance_due` ₹3,000, stale) + invoice #2 (fully
  paid, `balance_due` ₹0) → dashboard outstanding balance shows ₹0, not ₹3,000.
- Two partial payments on one invoice (₹7,000 then ₹3,000) → `amount_paid`
  accumulates to ₹10,000; first payment is never lost or overwritten.
- A payment attempt that would push `amount_paid` above `total_due` → rejected.
- First-ever settlement for a brand-new customer → `previous_balance` = 0,
  no error, `total_due` computed correctly.
- Settlement attempt on a date range with zero unsettled purchases → blocked
  with a clear message, no invoice row created.
- Force a DB failure mid-settlement-confirm (e.g. after PDF is written to
  temp, before commit) → verify the temp PDF is deleted and no orphaned
  file remains in `/storage/pdfs`.
- Settled purchases are excluded from future date-range settlement queries.
- Customer cannot edit/delete any purchase, including their own.
- PDF download always serves the stored file from `pdf_path` — never
  regenerates it from the database.

## DATABASE
Use this exact schema (MySQL):
[paste the DDL from Section 1 above here]
```

---

### One thing worth deciding before you build
You mentioned customers "note daily what they purchase" — right now the plan has customers self-logging via the app. If in practice *you* (the admin) are usually the one who actually knows/enters the real quantities (customers might over/under-report), you may want purchase entry to be admin-only at first, with customer login limited to read-only viewing + settlement downloads. Easy to loosen later, but worth deciding upfront since it changes the trust model of the data.
