# HISSAB — MOBILE REST API SPECIFICATION (V1)

Welcome to the official developer documentation for the **Hissab Accounting & Business Management Platform (Mobile REST APIs)**.

---

## 1. Overview & Base URLs

All API endpoints follow RESTful standards and return strictly formatted JSON responses with standard HTTP status codes.

### Environments
| Environment | Base URL |
|---|---|
| **Local Development** | `http://localhost/hissab/api/v1` |
| **Live Production** | `https://hissab.pk/api/v1` |

### Standard HTTP Headers
Every request sent by the mobile application must include the following headers:
| Header | Value | Description |
|---|---|---|
| `Accept` | `application/json` | Enforces JSON response from Laravel backend |
| `Content-Type` | `application/json` | Required for `POST`, `PUT`, `PATCH` request bodies |
| `Authorization` | `Bearer {token}` | Required for all protected routes |

---

## 2. Standard Response Format

### Success Response (`200 OK` or `201 Created`)
```json
{
  "success": true,
  "message": "Optional descriptive human-readable message",
  "data": {
    ...
  }
}
```

### Validation Error Response (`422 Unprocessable Entity`)
```json
{
  "success": false,
  "message": "Validation error",
  "errors": {
    "email": ["The email field is required."],
    "password": ["The password field is required."]
  }
}
```

### Unauthorized Response (`401 Unauthorized`)
```json
{
  "success": false,
  "message": "Authorization Bearer token is required."
}
```

---

## 3. Authentication Endpoints

### 3.1 Mobile Login
Authenticates user credentials, registers mobile device session in `personal_access_tokens`, and returns user profile, tenant information, active branch, and granular permissions.

- **Method:** `POST`
- **Endpoint:** `/auth/login`
- **Access:** Public

#### Request Body
```json
{
  "email": "owner@abctraders.com",
  "password": "password",
  "device_name": "Pixel 8 Pro"
}
```

#### Response (`200 OK`)
```json
{
  "success": true,
  "message": "Login successful",
  "data": {
    "token": "1|DaYc6oIApj0eL8f6hP0Q...",
    "token_type": "Bearer",
    "user": {
      "id": 2,
      "name": "ABC Owner",
      "email": "owner@abctraders.com",
      "phone": "03001234567",
      "is_super_admin": false,
      "all_branches_access": true,
      "primary_role": "Tenant Owner",
      "roles": ["Tenant Owner"],
      "tenant": {
        "id": 1,
        "name": "ABC Traders",
        "company_code": "TEN-0001",
        "email": "owner@abctraders.com",
        "phone": "03001234567",
        "currency": "PKR",
        "logo_url": "http://localhost/hissab/images/hissab-logo.png"
      },
      "branch": {
        "id": 1,
        "name": "Main Branch",
        "branch_code": "BR-01",
        "phone": "03001112233",
        "address": "Main Market",
        "city": "Lahore"
      },
      "branches": [
        {
          "id": 1,
          "name": "Main Branch",
          "branch_code": "BR-01",
          "city": "Lahore"
        }
      ],
      "permissions": [
        "sales.view",
        "sales.create",
        "sales.edit",
        "sales.delete",
        "sales.return",
        "purchases.view",
        "purchases.create",
        "products.view",
        "customers.view",
        "vendors.view",
        "vouchers.view",
        "expenses.view",
        "income.view",
        "reports.view"
      ],
      "modules": [
        "dashboard",
        "sales",
        "purchases",
        "products",
        "inventory",
        "customers",
        "vendors",
        "vouchers",
        "expenses",
        "incomes",
        "reports",
        "settings"
      ],
      "module_permissions": {
        "dashboard": { "view": true },
        "sales": { "view": true, "create": true, "edit": true, "delete": true, "return": true },
        "purchases": { "view": true, "create": true, "edit": true, "delete": true, "return": true },
        "products": { "view": true, "create": true, "edit": true, "delete": true },
        "inventory": { "manage": true, "transfer": true, "adjustment": true },
        "customers": { "view": true, "create": true, "edit": true, "delete": true },
        "vendors": { "view": true, "create": true, "edit": true, "delete": true },
        "vouchers": { "view": true, "create": true, "edit": true, "delete": true, "crv": true, "cpv": true, "brv": true, "bpv": true },
        "expenses": { "view": true, "create": true, "edit": true, "delete": true },
        "incomes": { "view": true, "create": true, "edit": true, "delete": true },
        "reports": { "view": true, "sales": true, "purchases": true, "stock": true, "customer_ledger": true, "vendor_ledger": true, "profit_loss": true },
        "settings": { "manage": true, "branches": true, "users": true, "roles": true, "audit_logs": true }
      }
    }
  }
}
```

---

### 3.2 Forgot Password
Generates a secure password reset token in `password_resets` and sends a branded HTML email to the user through SMTP (`mail.hissab.pk:465`).

- **Method:** `POST`
- **Endpoint:** `/auth/forgot-password`
- **Access:** Public

#### Request Body
```json
{
  "email": "owner@abctraders.com"
}
```

#### Response (`200 OK`)
```json
{
  "success": true,
  "message": "A password reset link has been emailed to owner@abctraders.com. Please check your inbox.",
  "data": {
    "email": "owner@abctraders.com",
    "reset_token": "Lfa3pqJCZVykgZyoFO7qGz61...",
    "expires_in_minutes": 60
  }
}
```

---

### 3.3 Reset Password
Validates the reset token and updates the user's password in the database. In addition, it revokes all previous mobile sessions for security.

- **Method:** `POST`
- **Endpoint:** `/auth/reset-password`
- **Access:** Public

#### Request Body
```json
{
  "email": "owner@abctraders.com",
  "token": "Lfa3pqJCZVykgZyoFO7qGz61...",
  "password": "NewSecretPassword123!",
  "password_confirmation": "NewSecretPassword123!"
}
```

#### Response (`200 OK`)
```json
{
  "success": true,
  "message": "Your password has been reset successfully. Please log in with your new password."
}
```

---

### 3.4 Current User Profile (`/me`)
Returns the authenticated user's profile, role, active branch, accessible branches, permissions list, and module controls.

- **Method:** `GET`
- **Endpoint:** `/auth/me`
- **Access:** Protected (`Authorization: Bearer {token}`)

#### Response (`200 OK`)
```json
{
  "success": true,
  "data": {
    "user": {
      "id": 2,
      "name": "ABC Owner",
      "email": "owner@abctraders.com",
      "phone": "03001234567",
      "is_super_admin": false,
      "all_branches_access": true,
      "primary_role": "Tenant Owner",
      "roles": ["Tenant Owner"],
      "tenant": {
        "id": 1,
        "name": "ABC Traders",
        "company_code": "TEN-0001",
        "email": "owner@abctraders.com",
        "phone": "03001234567",
        "currency": "PKR",
        "logo_url": "http://localhost/hissab/images/hissab-logo.png"
      },
      "branch": {
        "id": 1,
        "name": "Main Branch",
        "branch_code": "BR-01",
        "phone": "03001112233",
        "address": "Main Market",
        "city": "Lahore"
      },
      "branches": [
        { "id": 1, "name": "Main Branch", "branch_code": "BR-01", "city": "Lahore" }
      ],
      "permissions": [
        "sales.view",
        "sales.create",
        "sales.edit",
        "sales.delete",
        "sales.return",
        "purchases.view",
        "purchases.create",
        "products.view",
        "customers.view",
        "vendors.view",
        "vouchers.view",
        "expenses.view",
        "income.view",
        "reports.view"
      ],
      "modules": [
        "dashboard",
        "sales",
        "purchases",
        "products",
        "inventory",
        "customers",
        "vendors",
        "vouchers",
        "expenses",
        "incomes",
        "reports",
        "settings"
      ],
      "module_permissions": {
        "dashboard": { "view": true },
        "sales": { "view": true, "create": true, "edit": true, "delete": true, "return": true },
        "purchases": { "view": true, "create": true, "edit": true, "delete": true, "return": true },
        "products": { "view": true, "create": true, "edit": true, "delete": true },
        "inventory": { "manage": true, "transfer": true, "adjustment": true },
        "customers": { "view": true, "create": true, "edit": true, "delete": true },
        "vendors": { "view": true, "create": true, "edit": true, "delete": true },
        "vouchers": { "view": true, "create": true, "edit": true, "delete": true, "crv": true, "cpv": true, "brv": true, "bpv": true },
        "expenses": { "view": true, "create": true, "edit": true, "delete": true },
        "incomes": { "view": true, "create": true, "edit": true, "delete": true },
        "reports": { "view": true, "sales": true, "purchases": true, "stock": true, "customer_ledger": true, "vendor_ledger": true, "profit_loss": true },
        "settings": { "manage": true, "branches": true, "users": true, "roles": true, "audit_logs": true }
      }
    }
  }
}
```

---

### 3.5 User Permissions & Modules (`/auth/permissions`)
Returns the active user's permissions array (e.g. `["sales.view", "sales.create"]`), accessible module keys for dynamic drawer/tabs navigation (`["dashboard", "sales", ...]`), structured boolean capability flags per module, and all 123 system permissions grouped by module.

- **Method:** `GET`
- **Endpoint:** `/auth/permissions`
- **Access:** Protected (`Authorization: Bearer {token}`)

#### Response (`200 OK`)
```json
{
  "success": true,
  "data": {
    "permissions": [
      "sales.view",
      "sales.create",
      "sales.edit",
      "sales.delete",
      "sales.return",
      "purchases.view",
      "purchases.create",
      "purchases.edit",
      "purchases.delete",
      "purchases.return",
      "products.view",
      "products.create",
      "products.edit",
      "products.delete",
      "inventory.manage",
      "inventory.adjustment",
      "customers.view",
      "customers.create",
      "customers.edit",
      "customers.delete",
      "vendors.view",
      "vendors.create",
      "vendors.edit",
      "vendors.delete",
      "vouchers.view",
      "vouchers.crv",
      "vouchers.cpv",
      "vouchers.brv",
      "vouchers.bpv",
      "expenses.view",
      "expenses.create",
      "incomes.view",
      "incomes.create",
      "reports.view",
      "reports.sales",
      "reports.purchases",
      "reports.stock",
      "reports.customer_ledger",
      "reports.vendor_ledger",
      "reports.profit_loss",
      "settings.manage"
    ],
    "modules": [
      "dashboard",
      "sales",
      "purchases",
      "products",
      "inventory",
      "customers",
      "vendors",
      "vouchers",
      "expenses",
      "incomes",
      "reports",
      "settings"
    ],
    "module_permissions": {
      "dashboard": { "view": true },
      "sales": { "view": true, "create": true, "edit": true, "delete": true, "return": true },
      "purchases": { "view": true, "create": true, "edit": true, "delete": true, "return": true },
      "products": { "view": true, "create": true, "edit": true, "delete": true },
      "inventory": { "manage": true, "transfer": true, "adjustment": true },
      "customers": { "view": true, "create": true, "edit": true, "delete": true },
      "vendors": { "view": true, "create": true, "edit": true, "delete": true },
      "vouchers": { "view": true, "create": true, "edit": true, "delete": true, "crv": true, "cpv": true, "brv": true, "bpv": true },
      "expenses": { "view": true, "create": true, "edit": true, "delete": true },
      "incomes": { "view": true, "create": true, "edit": true, "delete": true },
      "reports": { "view": true, "sales": true, "purchases": true, "stock": true, "customer_ledger": true, "vendor_ledger": true, "profit_loss": true },
      "settings": { "manage": true, "branches": true, "users": true, "roles": true, "audit_logs": true }
    },
    "all_system_permissions": {
      "sales": [
        { "id": 1, "name": "View Sales Invoices", "slug": "sales.view" },
        { "id": 2, "name": "Create Sales Invoice", "slug": "sales.create" },
        { "id": 3, "name": "Edit Sales Invoice", "slug": "sales.edit" },
        { "id": 4, "name": "Delete Sales Invoice", "slug": "sales.delete" },
        { "id": 5, "name": "Sales Returns", "slug": "sales.return" }
      ],
      "purchases": [
        { "id": 6, "name": "View Purchases", "slug": "purchases.view" },
        { "id": 7, "name": "Create Purchase", "slug": "purchases.create" },
        { "id": 8, "name": "Edit Purchase", "slug": "purchases.edit" },
        { "id": 9, "name": "Delete Purchase", "slug": "purchases.delete" }
      ],
      "customers": [
        { "id": 10, "name": "View Customers", "slug": "customers.view" },
        { "id": 11, "name": "Create Customer", "slug": "customers.create" }
      ]
    }
  }
}
```

---

### 3.6 Mobile Logout
Revokes the calling Bearer token from the `personal_access_tokens` database table.

- **Method:** `POST`
- **Endpoint:** `/auth/logout`
- **Access:** Protected (`Authorization: Bearer {token}`)

#### Response (`200 OK`)
```json
{
  "success": true,
  "message": "Logged out successfully."
}
```

---

## 4. Dashboard Endpoints

### 4.1 Dashboard Home Page
Returns complete operational dashboard data: KPIs, 14-day timeline charts, 6-month comparisons, recent invoices, recent purchases, and low stock inventory alerts.

- **Method:** `GET`
- **Endpoint:** `/dashboard`
- **Access:** Protected (`Authorization: Bearer {token}`)

#### Query Parameters
| Parameter | Type | Default | Description |
|---|---|---|---|
| `branch_id` | integer / string | active branch | Specific branch ID (e.g. `?branch_id=1`), or `?branch_id=all` for aggregated statistics |

#### Response (`200 OK`)
```json
{
  "success": true,
  "data": {
    "currency": "PKR",
    "active_branch": {
      "id": 1,
      "name": "Main Branch",
      "code": "BR-01",
      "city": "Lahore"
    },
    "is_all_branches": false,
    "accessible_branches": [
      {
        "id": 1,
        "name": "Main Branch",
        "branch_code": "BR-01",
        "city": "Lahore"
      }
    ],
    "kpis": {
      "today_sales": 0,
      "month_sales": 190000.00,
      "today_purchases": 0,
      "today_expenses": 0,
      "today_incomes": 0,
      "today_net_profit": 0,
      "today_receipts": 0,
      "today_payments": 0,
      "total_receivables": 106000.00,
      "total_payables": 71600.00,
      "cash_balance": 622700.00,
      "bank_balance": 3500.00
    },
    "counts": {
      "customers": 2,
      "vendors": 2,
      "products": 4
    },
    "charts": {
      "daily_trend": [
        {
          "date": "2026-11-05",
          "label": "05 Nov",
          "sales": 15000.00,
          "purchases": 8000.00
        },
        {
          "date": "2026-11-18",
          "label": "18 Nov",
          "sales": 0,
          "purchases": 0
        }
      ],
      "monthly_comparison": [
        {
          "month": "2026-06-01",
          "label": "Jun 2026",
          "sales": 0,
          "purchases": 0
        },
        {
          "month": "2026-11-01",
          "label": "Nov 2026",
          "sales": 190000.00,
          "purchases": 75000.00
        }
      ]
    },
    "top_products": [
      {
        "id": 1,
        "name": "Super Basmati Rice 25kg",
        "sku": "PRD-0001",
        "quantity_sold": 50,
        "revenue": 190000.00
      }
    ],
    "recent_sales": [
      {
        "id": 2,
        "invoice_no": "INV-000002",
        "customer_name": "Ali Enterprises",
        "date": "2026-11-10",
        "amount": 90000.00,
        "paid_amount": 90000.00,
        "due_amount": 0,
        "payment_status": "paid"
      }
    ],
    "recent_purchases": [],
    "low_stock_alerts": [
      {
        "id": 2,
        "name": "Cooking Oil 5L",
        "sku": "PRD-0002",
        "reorder_level": 10,
        "current_stock": 2,
        "unit": "Bottles"
      }
    ]
  }
}
```

---

---

## 5. Setups — Customers API

Base Endpoint: `/customers`  
Authentication: Protected (`Authorization: Bearer {token}`)

### 5.1 List Customers
Returns paginated or complete customer list with real-time calculated running balance (`debit - credit`).

- **Method:** `GET`
- **Endpoint:** `/customers`
- **Query Parameters:**
  - `search` (string, optional): Matches customer name, phone, code, city.
  - `customer_type` (string, optional): `retail`, `wholesale`, `corporate`, `other`.
  - `status` (string, optional): `active` or `inactive`.
  - `city` (string, optional): Filter by city.
  - `all` (boolean, optional): Set `all=true` for full unpaginated dropdown list.
  - `per_page` (integer, optional): Defaults to 15.

#### Response (`200 OK`)
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "customer_code": "CUST-00001",
      "name": "Ali Enterprises",
      "contact_person": "Ali Raza",
      "phone": "03001234567",
      "alt_phone": "03217654321",
      "email": "ali@example.com",
      "city": "Lahore",
      "address": "Shop 12, Main Market",
      "cnic_tax_no": "35201-1234567-1",
      "customer_type": "retail",
      "opening_balance": "5000.00",
      "opening_balance_type": "debit",
      "credit_limit": "50000.00",
      "status": "active",
      "current_balance": 45000.00
    }
  ],
  "pagination": {
    "total": 1,
    "per_page": 15,
    "current_page": 1,
    "last_page": 1
  }
}
```

### 5.2 Create Customer
- **Method:** `POST`
- **Endpoint:** `/customers`

#### Request Body
```json
{
  "name": "Haji Traders",
  "phone": "03009876543",
  "customer_type": "wholesale",
  "customer_code": "CUST-00008",
  "contact_person": "Muhammad Haji",
  "alt_phone": "03214567890",
  "email": "haji@example.com",
  "city": "Lahore",
  "address": "Shop 4, Shah Alam Market",
  "cnic_tax_no": "35201-1234567-1",
  "opening_balance": 15000.00,
  "opening_balance_type": "debit",
  "credit_limit": 100000.00,
  "status": "active",
  "notes": "Key wholesale buyer"
}
```

### 5.3 Customer Profile & Ledger Details
- **Method:** `GET`
- **Endpoint:** `/customers/{id}`

Returns customer details, real-time balance status (`Receivable` vs `Advance`), sales order summary (total orders & total spent), and latest 10 ledger entries.

### 5.4 Update Customer
- **Method:** `PUT`
- **Endpoint:** `/customers/{id}`

Updates customer record and synchronizes opening balance in `customer_ledger` if modified.

### 5.5 Delete Customer
- **Method:** `DELETE`
- **Endpoint:** `/customers/{id}`

Safety: Blocked with `400 Bad Request` if customer has recorded sales invoices or active transactions.

---

## 6. Setups — Vendors API

Base Endpoint: `/vendors`  
Authentication: Protected (`Authorization: Bearer {token}`)

### 6.1 List Vendors
- **Method:** `GET`
- **Endpoint:** `/vendors`
- **Query Parameters:** `search`, `status`, `city`, `all`, `per_page`

Returns vendor accounts with calculated balance (`credit - debit` -> positive means payable to vendor).

### 6.2 Create Vendor
- **Method:** `POST`
- **Endpoint:** `/vendors`

#### Request Body
```json
{
  "name": "Pak Mill Corporation",
  "phone": "03211234567",
  "vendor_code": "VEND-00010",
  "contact_person": "Usman Shah",
  "city": "Faisalabad",
  "address": "Chiniot Bazar",
  "tax_no": "1234567-8",
  "opening_balance": 25000.00,
  "opening_balance_type": "credit",
  "credit_limit": 200000.00,
  "status": "active"
}
```

### 6.3 Vendor Details & Ledger
- **Method:** `GET`
- **Endpoint:** `/vendors/{id}`

Returns vendor info, current payable balance, purchase history totals, and recent ledger entries.

### 6.4 Update Vendor
- **Method:** `PUT`
- **Endpoint:** `/vendors/{id}`

### 6.5 Delete Vendor
- **Method:** `DELETE`
- **Endpoint:** `/vendors/{id}`

Safety: Blocked if vendor has purchase bills or financial vouchers recorded.

---

## 7. Setups — Products Catalog API

Base Endpoint: `/products`  
Authentication: Protected (`Authorization: Bearer {token}`)

### 7.1 List Products
Returns catalog products with category, brand, measurement unit, and current stock for active branch.

- **Method:** `GET`
- **Endpoint:** `/products`
- **Query Parameters:**
  - `search`: Name, SKU, or Barcode match.
  - `barcode`: Exact barcode scanner lookup.
  - `category_id`: Category filter.
  - `brand_id`: Brand filter.
  - `status`: `active` or `inactive`.
  - `low_stock`: Boolean (`true` filters items where `current_stock <= reorder_level`).
  - `all`: Boolean (`true` returns unpaginated list for POS invoice selector).

#### Response (`200 OK`)
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "sku": "PRD-0001",
      "barcode": "8964001234567",
      "name": "Super Basmati Rice 25kg",
      "category_id": 1,
      "category_name": "Rice & Grains",
      "brand_id": 1,
      "brand_name": "Guard",
      "unit_id": 1,
      "unit_name": "Bag",
      "unit_short_name": "Bag",
      "purchase_price": "3800.00",
      "sale_price": "4200.00",
      "current_stock": 50.000,
      "reorder_level": 10.000,
      "status": "active"
    }
  ],
  "pagination": { "total": 1, "per_page": 15, "current_page": 1, "last_page": 1 }
}
```

### 7.2 Create Product
- **Method:** `POST`
- **Endpoint:** `/products`

Registers product, saves base measurement unit along with **Unit Quantity (Pcs/Pack) \*** conversion ratio, initializes multi-branch stock in `product_branch`, and posts opening stock transactions.

#### Request Body Fields
- `sku` (string, required): Unique SKU code within organization.
- `name` (string, required): Product title / description.
- `unit_id` (integer, required): Base measurement unit ID.
- `unit_qty` (numeric, required *): **Unit Quantity (Pcs/Pack) \*** — Conversion multiplier (e.g. `1.000` for Piece/Bag, `12.000` for Dozen, `24.000` for Carton).
- `purchase_price` (numeric, required): Purchase cost price per unit.
- `sale_price` (numeric, required): Retail sale price per unit.
- `wholesale_price` (numeric, optional): Wholesale price.
- `min_sale_price` (numeric, optional): Minimum allowed selling price.
- `category_id` (integer, optional): Product Category ID.
- `brand_id` (integer, optional): Brand ID.
- `barcode` (string, optional): Barcode string for scanner.
- `reorder_level` (numeric, optional): Low stock alert threshold.
- `opening_stock` (numeric, optional): Initial stock quantity for active branch.
- `status` (string, optional): `active` or `inactive`.

#### Request Body (JSON)
```json
{
  "sku": "PRD-RICE-25KG",
  "name": "Super Kernel Basmati Rice 25kg",
  "unit_id": 1,
  "unit_qty": 1.000,
  "purchase_price": 5200.00,
  "sale_price": 6000.00,
  "wholesale_price": 5800.00,
  "min_sale_price": 5500.00,
  "category_id": 1,
  "brand_id": 1,
  "barcode": "8964001234567",
  "reorder_level": 10.000,
  "opening_stock": 40.000,
  "status": "active"
}
```

### 7.3 Product Details & Multi-Branch Stocks
- **Method:** `GET`
- **Endpoint:** `/products/{id}`

Returns complete product specifications, breakdown of stock in each tenant branch (`branch_stocks`), and latest inventory transactions (`recent_stock_transactions`).

### 7.4 Update Product
- **Method:** `PUT`
- **Endpoint:** `/products/{id}`

### 7.5 Delete Product
- **Method:** `DELETE`
- **Endpoint:** `/products/{id}`

Safety: Blocked if product exists in sales invoices, purchase bills, or inventory movements.

---

## 8. Setups — Categories API

Base Endpoint: `/categories`  
Authentication: Protected (`Authorization: Bearer {token}`)

### 8.1 List Categories (`GET /categories`)
Supports parent-child hierarchy, filter by `status`, `parent_id` (e.g. `?parent_id=null` for root categories), and `search`.

### 8.2 Create Category (`POST /categories`)
```json
{
  "name": "Cooking Oil & Ghee",
  "parent_id": null,
  "status": "active"
}
```

### 8.3 Get Category (`GET /categories/{id}`)
Returns category, `parent_name`, `products_count`, and `subcategories`.

### 8.4 Update Category (`PUT /categories/{id}`)

### 8.5 Delete Category (`DELETE /categories/{id}`)
Safety: Blocked if linked to catalog products or child subcategories.

---

## 9. Setups — Brands API

Base Endpoint: `/brands`  
Authentication: Protected (`Authorization: Bearer {token}`)

### 9.1 List Brands (`GET /brands`)
Query params: `search`, `status`, `all`, `per_page`.

### 9.2 Create Brand (`POST /brands`)
```json
{
  "name": "Dalda",
  "status": "active"
}
```

### 9.3 Get Brand (`GET /brands/{id}`)
Returns brand details and `products_count`.

### 9.4 Update Brand (`PUT /brands/{id}`)

### 9.5 Delete Brand (`DELETE /brands/{id}`)
Safety: Blocked if linked to existing products.

---

## 10. Setups — Measurement Units API

Base Endpoint: `/units`  
Authentication: Protected (`Authorization: Bearer {token}`)

### 10.1 List Units (`GET /units`)
Lists measurement units (e.g. Kg, Pcs, Bag, Carton). Supports `all=true`.

### 10.2 Create Unit (`POST /units`)
```json
{
  "name": "Carton",
  "short_name": "Ctn",
  "allow_decimal": false
}
```

### 10.3 Get Unit (`GET /units/{id}`)
Returns unit details and `products_count`.

### 10.4 Update Unit (`PUT /units/{id}`)

### 10.5 Delete Unit (`DELETE /units/{id}`)
Safety: Blocked if assigned to existing products.

## 11. Cash Accounts (`/cash-accounts`)
### 11.1 List Cash Account (`GET /cash-accounts`)
Returns the primary cash account (only one allowed) with current balance and recent transactions.
```json
{
  "success": true,
  "data": {
    "cash_account": {
      "id": 3,
      "account_name": "Cash",
      "current_balance": 622700,
      "recent_transactions": []
    },
    "has_account": true,
    "max_allowed": 1
  }
}
```
### 11.2 Create Cash Account (`POST /cash-accounts`)
Creates the primary cash account **only if none exists**. Returns 400 if a cash account already exists.
```json
{
  "account_name": "Cash",
  "opening_balance": 0
}
```
### 11.3 Get Cash Account (`GET /cash-accounts/{id}`)
Returns details of the cash account.
### 11.4 Update Cash Account (`PUT /cash-accounts/{id}`)
Edit name, status or opening balance. Synchronizes balance in `financial_transactions`.
### 11.5 Delete Cash Account (`DELETE /cash-accounts/{id}`)
**Prohibited** – returns 400. The cash account cannot be deleted.

## 12. Bank Accounts (`/bank-accounts`)
### 12.1 List Bank Accounts (`GET /bank-accounts`)
Paginated list of bank accounts with current balances.
### 12.2 Create Bank Account (`POST /bank-accounts`)
```json
{
  "account_name": "Business Account",
  "bank_name": "Meezan Bank",
  "account_number": "PK00MEZN123456",
  "branch_code": "0102",
  "branch_name": "Main Blvd",
  "iban": "PK99MEZN000000",
  "opening_balance": 50000,
  "contact_number": "03001234567"
}
```
### 12.3 Get Bank Account (`GET /bank-accounts/{id}`)
Returns account details and recent transactions.
### 12.4 Update Bank Account (`PUT /bank-accounts/{id}`)
Edit details and opening balance.
### 12.5 Delete Bank Account (`DELETE /bank-accounts/{id}`)
Allowed only if no non-opening transactions exist.

## 13. Expense Heads (`/expense-heads`)
### 13.1 List Expense Heads (`GET /expense-heads`)
Returns list with total spent and expense count.
### 13.2 Create Expense Head (`POST /expense-heads`)
```json
{
  "name": "Office Refreshment",
  "description": "Tea, coffee, snacks"
}
```
### 13.3 Get Expense Head (`GET /expense-heads/{id}`)
Details, total spent and recent expense records.
### 13.4 Update Expense Head (`PUT /expense-heads/{id}`)
Edit name, description, status.
### 13.5 Delete Expense Head (`DELETE /expense-heads/{id}`)
Prohibited if linked to expense records.

## 14. Income Heads (`/income-heads`)
### 14.1 List Income Heads (`GET /income-heads`)
Returns list with total received and count.
### 14.2 Create Income Head (`POST /income-heads`)
```json
{
  "name": "Consulting Services",
  "description": "Advisory fees"
}
```
### 14.3 Get Income Head (`GET /income-heads/{id}`)
Details, total received and recent income records.
### 14.4 Update Income Head (`PUT /income-heads/{id}`)
Edit fields.
### 14.5 Delete Income Head (`DELETE /income-heads/{id}`)
Prohibited if linked to income records.

## 15. Cash Payment Vouchers — CPV (`/cash-payments`)
- `GET /cash-payments` — List CPVs (supports `search`, `account_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /cash-payments` — Create CPV (`account_id`, `payment_date`, `notes`, `items: [{ party_type, party_id, amount, notes }]`)
- `GET /cash-payments/{id}` — Show CPV details, items & `financial_transactions`
- `PUT /cash-payments/{id}` — Update CPV (reverses & re-posts)
- `DELETE /cash-payments/{id}` — Delete CPV (reverses cash balance & party ledgers)

## 16. Cash Receipt Vouchers — CRV (`/cash-receipts`)
- `GET /cash-receipts` — List CRVs (supports `search`, `account_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /cash-receipts` — Create CRV (`account_id`, `receipt_date`, `notes`, `items: [{ party_type, party_id, amount, notes }]`)
- `GET /cash-receipts/{id}` — Show CRV details, items & `financial_transactions`
- `PUT /cash-receipts/{id}` — Update CRV (reverses & re-posts)
- `DELETE /cash-receipts/{id}` — Delete CRV (reverses cash balance & party ledgers)

## 17. Bank Payment Vouchers — BPV (`/bank-payments`)
- `GET /bank-payments` — List BPVs (supports `search`, `account_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /bank-payments` — Create BPV (`account_id`, `payment_date`, `cheque_no`, `notes`, `items: [{ party_type, party_id, bank_account_id, amount, cheque_no, notes }]`)
- `GET /bank-payments/{id}` — Show BPV details, items & `financial_transactions`
- `PUT /bank-payments/{id}` — Update BPV (reverses header & transfer accounts, then re-posts)
- `DELETE /bank-payments/{id}` — Delete BPV (reverses balances & party ledgers)

## 18. Bank Receipt Vouchers — BRV (`/bank-receipts`)
- `GET /bank-receipts` — List BRVs (supports `search`, `account_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /bank-receipts` — Create BRV (`account_id`, `receipt_date`, `cheque_no`, `notes`, `items: [{ party_type, party_id, bank_account_id, amount, cheque_no, notes }]`)
- `GET /bank-receipts/{id}` — Show BRV details, items & `financial_transactions`
- `PUT /bank-receipts/{id}` — Update BRV (reverses header & source accounts, then re-posts)
- `DELETE /bank-receipts/{id}` — Delete BRV (reverses balances & party ledgers)

## 19. Operating Expenses (`/expenses`)
- `GET /expenses` — List expenses (supports `search`, `account_id`, `expense_head_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /expenses` — Create expense (`account_id`, `expense_date`, `description`, `items: [{ expense_head_id, amount, description }]`)
- `GET /expenses/{id}` — Show expense details, items & `financial_transactions`
- `PUT /expenses/{id}` — Update expense (reverses & re-posts)
- `DELETE /expenses/{id}` — Delete expense (restores account balance)

## 20. Direct Incomes (`/incomes`)
- `GET /incomes` — List incomes (supports `search`, `account_id`, `income_head_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /incomes` — Create income (`account_id`, `income_date`, `description`, `items: [{ income_head_id, amount, description }]`)
- `GET /incomes/{id}` — Show income details, items & `financial_transactions`
- `PUT /incomes/{id}` — Update income (reverses & re-posts)
- `DELETE /incomes/{id}` — Delete income (reverses account balance)

## 21. Sale Invoices (`/sales`)
- `GET /sales` — List sale invoices (supports `search`, `customer_id`, `status=paid|partial|unpaid`, `branch_id`, `date_from`, `date_to`, `with_items=true`, `per_page`, `all=true`)
- `POST /sales` — Create sale invoice (`customer_id`, `sale_date`, `discount_amount`, `paid_amount`, `account_id`, `notes`, `items: [{ product_id, quantity, unit_price, discount_percent }]`)
- `GET /sales/{id}` — Show sale invoice details, items, linked returns & `financial_transactions`
- `PUT /sales/{id}` — Update sale invoice (reverses old stock & payment, then re-posts)
- `DELETE /sales/{id}` — Delete sale invoice & linked returns (restores stock & reverses ledgers)

## 22. Sale Returns (`/sale-returns`)
- `GET /sale-returns` — List sale returns (supports `search`, `customer_id`, `sale_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /sale-returns` — Create sale return (`customer_id`, `sale_id`, `return_date`, `refunded_amount`, `account_id`, `reason`, `items: [{ product_id, quantity, unit_price }]`)
- `GET /sale-returns/{id}` — Show sale return details, items & `financial_transactions`
- `PUT /sale-returns/{id}` — Update sale return (reverses & re-posts)
- `DELETE /sale-returns/{id}` — Delete sale return (reverses stock, refund & ledger)

## 23. Purchase Invoices (`/purchases`)
- `GET /purchases` — List purchase invoices (supports `search`, `vendor_id`, `status=paid|partial|unpaid`, `branch_id`, `date_from`, `date_to`, `with_items=true`, `per_page`, `all=true`)
- `POST /purchases` — Create purchase invoice (`vendor_id`, `vendor_invoice_no`, `purchase_date`, `discount_amount`, `paid_amount`, `account_id`, `notes`, `items: [{ product_id, quantity, unit_cost }]`)
- `GET /purchases/{id}` — Show purchase invoice details, items, linked returns & `financial_transactions`
- `PUT /purchases/{id}` — Update purchase invoice (reverses old stock & payment, then re-posts)
- `DELETE /purchases/{id}` — Delete purchase invoice & linked returns (reverses stock & ledgers)

## 24. Purchase Returns (`/purchase-returns`)
- `GET /purchase-returns` — List purchase returns (supports `search`, `vendor_id`, `purchase_id`, `branch_id`, `date_from`, `date_to`, `per_page`, `all=true`)
- `POST /purchase-returns` — Create purchase return (`vendor_id`, `purchase_id`, `return_date`, `refunded_amount`, `account_id`, `reason`, `items: [{ product_id, quantity, unit_cost }]`)
- `GET /purchase-returns/{id}` — Show purchase return details, items & `financial_transactions`
- `PUT /purchase-returns/{id}` — Update purchase return (reverses & re-posts)
- `DELETE /purchase-returns/{id}` — Delete purchase return (reverses stock, refund & ledger)

## 25. Administration — Branches (`/branches`)
- `GET /branches` — List branches (supports `search`, `status`, `per_page`, `all=true`)
- `POST /branches` — Create branch (`branch_code`, `name`, `phone`, `email`, `address`, `city`, `manager_name`, `status`)
- `GET /branches/{id}` — Show branch details & `users_count`
- `PUT /branches/{id}` — Update branch
- `DELETE /branches/{id}` — Delete branch (blocked if only branch, or has users/sales/purchases)

## 26. Administration — Users (`/users`)
- `GET /users` — List users (supports `search`, `branch_id`, `role_id`, `status`, `per_page`, `all=true`)
- `POST /users` — Create user (`name`, `email`, `password`, `phone`, `branch_id`, `role_id`, `all_branches_access`, `status`)
- `GET /users/{id}` — Show user profile, branch & role
- `PUT /users/{id}` — Update user & role assignment
- `DELETE /users/{id}` — Delete user (blocked for own account or Tenant Owner)

## 27. Administration — Roles & Permissions (`/roles`)
- `GET /roles/permissions` — List all system permissions grouped by module
- `GET /roles` — List roles with `users_count` & `permissions_count`
- `POST /roles` — Create custom role (`name`, `description`, `permissions: [id, ...]`)
- `GET /roles/{id}` — Show role & assigned permissions
- `PUT /roles/{id}` — Update role & sync permissions
- `DELETE /roles/{id}` — Delete custom role (blocked for system default roles)

## 28. Administration — System Audit & Trail (`/audit-logs`)
- `GET /audit-logs` — Paginated audit trail (supports `action`, `module`, `user_id`, `branch_id`, `date_from`, `date_to`, `search`, `per_page`)
- `GET /audit-logs/{id}` — Show single audit log entry with decoded JSON diff

## 29. Inventory — Stock Transfers (`/stock-transfers`)
- `GET /stock-transfers` — List stock transfers (`status`, `from_branch_id`, `to_branch_id`, `search`, `per_page`, `all=true`)
- `POST /stock-transfers` — Create & dispatch stock transfer (`from_branch_id`, `to_branch_id`, `transfer_date`, `notes`, `products: [{ product_id, quantity }]`)
- `GET /stock-transfers/{id}` — Show transfer & items
- `POST /stock-transfers/{id}/receive` — Receive `in_transit` transfer into destination branch

## 30. Inventory — Stock Adjustments (`/stock-adjustments`)
- `GET /stock-adjustments` — List stock adjustments (`branch_id`, `product_id`, `adjustment_type`, `per_page`, `all=true`)
- `POST /stock-adjustments` — Record adjustment (`branch_id`, `product_id`, `adjustment_type=adjustment_in|adjustment_out|damage`, `quantity`, `notes`)

## 31. Inventory — Stock Valuation & Ledger (`/stock-ledger`)
- `GET /stock-ledger` — Paginated `stock_transactions` + `stock_valuation` summary
- `GET /stock-ledger/valuation` — Product-wise & branch-wise cost/retail valuation breakdown

## 32. Reports Engine (`/reports/*`)
All 20 reports support `start_date`, `end_date`, `branch_id`, and entity-specific filters:
- `GET /reports/sales`, `GET /reports/purchases`, `GET /reports/stock`, `GET /reports/profit-loss`
- `GET /reports/customer-ledger`, `GET /reports/vendor-ledger`, `GET /reports/receivables`, `GET /reports/payables`
- `GET /reports/cash-book`, `GET /reports/bank-book`, `GET /reports/product-ledger`
- `GET /reports/expense-summary`, `GET /reports/expense-head`, `GET /reports/expenses`, `GET /reports/incomes`
- `GET /reports/cash-receipts`, `GET /reports/cash-payments`, `GET /reports/bank-receipts`, `GET /reports/bank-payments`
- `GET /reports/service-charges` — Monthly Service Charges Matrix Report (`?customer_id=`, `?years[]=2027&years[]=2026`, or `?year=`)

*(Note: `POST /customers` & `PUT /customers/{id}` accept `has_monthly_service_charges` and `monthly_service_charges`. `POST /cash-receipts` & `PUT /cash-receipts/{id}` accept `items[].service_charge_month` in `YYYY-MM` format.)*

## 33. App Version & Force Update (`/app-version`)
- `GET /app-version?platform=android&current_version=1.0.0` — Public endpoint for mobile splash screen to check `force_update`, `update_available`, `latest_version`, `min_supported_version`, and `store_url`.

## 34. Guide: Adding Future APIs to this Documentation

As new modules are built (e.g. Sales, Purchases, Customers, Inventory, Vouchers, Reports):
1. Register routes in `routes/api.php` under `Route::prefix('v1')`.
2. Add the endpoint definition to `public/api-docs/index.html` within the corresponding module container.
3. Export/update `public/api-docs/Hissab_Mobile_APIs.postman_collection.json`.
4. Append the Markdown documentation to this file (`public/api-docs/API_DOCUMENTATION.md`).
