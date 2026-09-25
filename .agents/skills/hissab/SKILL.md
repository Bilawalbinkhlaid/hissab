---
name: hissab-dev
description: Guidelines, architecture, database design, accounting engine rules, multi-tenant isolation standards, and development roadmap for Hissab Multi-Tenant Business Management & Accounting System built with Laravel Query Builder.
---

# HISSAB — MULTI-TENANT BUSINESS MANAGEMENT & ACCOUNTING SYSTEM

## 1. PROJECT OVERVIEW & ARCHITECTURE PRINCIPLES
Hissab is a multi-tenant business management and accounting SaaS platform designed for organizations with single or multiple branches.

### Core Architectural Rules
- **Laravel Query Builder (`DB::table()`) ONLY**: Do not rely on Eloquent models for database operations unless specifically required.
- **Tenant & Branch Isolation**: Enforce backend-level tenant (`tenant_id`) and branch (`branch_id`) isolation on EVERY query. Never trust `tenant_id` or `branch_id` from client payloads.
- **Accounting & Inventory Consistency**: All financial, ledger, inventory, cash, and bank updates MUST take place within database transactions (`DB::beginTransaction()`, `DB::commit()`, `DB::rollBack()`).
- **No Physical Deletion of Posted Financial Transactions**: Cancelled/voided transactions are recorded with audit trails and status flags (`Draft`, `Posted`, `Cancelled`).
- **Concurrency & Document Sequence Safety**: Strict atomic operations and database locks for sequence numbering and stock deductions.

---

## 2. SYSTEM STACK & TECH DEBT PREVENTION
- **Backend**: PHP / Laravel, MySQL, Laravel Query Builder (`DB::table()`), RESTful internal API endpoints.
- **Frontend**: Blade, HTML5, CSS3, JavaScript, Bootstrap, jQuery, Select2, DataTables, SweetAlert2.
- **Precision**: Money (`DECIMAL(18,2)`), Quantity (`DECIMAL(18,3)`). Never use `FLOAT`.

---

## 3. CORE MODULES & TRANSACTION FLOWS
1. **Super Admin**: Tenant lifecycle management, tenant configuration overrides, global metrics, and system audit logs.
2. **Tenant Management & Settings**: Tenant profile, multi-branch control, dynamic key-value settings (`tenant_settings`).
3. **RBAC**: Roles (`Super Admin`, `Tenant Owner`, `Tenant Admin`, `Branch Manager`, `Accountant`, `Sales User`, `Purchase User`, `Inventory User`, `Viewer`) with granular permission flags.
4. **Master Data**: Customers, Vendors, Categories, Brands, Units, Products (SKU, Barcode, Reorder levels).
5. **Inventory Engine**: Branch-aware stock, stock transaction history, stock adjustments, stock transfers.
6. **Sales & Return Engine**: Invoices, split payments (Cash, Bank, Credit), stock deductions, customer ledger posting, accounting transactions.
7. **Purchase & Return Engine**: Purchase orders, vendor ledger posting, stock additions, accounting transactions.
8. **Cash & Bank Accounts**: Account heads, Cash Receipts, Cash Payments, Bank Receipts, Bank Payments.
9. **Expense Engine**: Custom Expense Heads, expense vouchers, accounting postings.
10. **Central Accounting Engine**: Double-entry financial transactions (`financial_transactions`), customer/vendor ledgers, cash/bank logs.
11. **Reporting Engine**: Server-side dynamic aggregation (Daily/Monthly Sales, Purchases, Stock Valuation, Party Ledgers, Cash Book, Income/Expense Summaries) printable & exportable (Excel, PDF, CSV).
12. **Audit Logging**: Comprehensive payload logging for all structural and financial modifications.

---

## 4. DEVELOPMENT ROADMAP
- **Phase 1**: Core Architecture, Auth, Super Admin, Tenant & Branch Setup, RBAC, Settings.
- **Phase 2**: Master Data (Customers, Vendors, Categories, Brands, Units, Products).
- **Phase 3**: Inventory Management & Stock Transactions.
- **Phase 4**: Sales Engine, Sales Returns, Customer Ledgers.
- **Phase 5**: Purchase Engine, Purchase Returns, Vendor Ledgers.
- **Phase 6**: Financial Accounts, Receipts, Payments, Expenses, Accounting Engine.
- **Phase 7**: Dynamic Reporting Engine & PDF/Excel Exports.
- **Phase 8**: Executive Dashboard & Analytics.
- **Phase 9**: Security, Multi-Tenant Auditing, Query Optimization & Verification.
