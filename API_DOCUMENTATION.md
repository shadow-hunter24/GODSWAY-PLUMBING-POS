# API Documentation - God's Way Stock Manager

This document describes the REST API endpoints used by the God's Way Stock Manager application.

## Base URL
All API endpoints are relative to the application root: `/api/`

## Authentication
All API endpoints require session-based authentication. Users must login through the web interface first.

## Response Format
All responses are in JSON format with the following structure:

### Success Response
```json
{
  "items": [...],     // For list endpoints
  "id": 123,          // For create operations
  "updated": 1,       // For update operations
  "deleted": 1        // For delete operations
}
```

### Error Response
```json
{
  "error": "error_code",
  "message": "Human readable error message"
}
```

## Endpoints

### Authentication

#### POST /api/login.php
Login user and create session.

**Request Body:**
```json
{
  "username": "admin",
  "password": "Admin@123"
}
```

**Response:**
```json
{
  "ok": true,
  "role": "admin"
}
```

#### POST /api/logout.php
Logout user and destroy session.

**Response:**
```json
{
  "ok": true
}
```

#### GET /api/me.php
Get current user information. Returns `{"authenticated": false}` when not logged in.

**Response:**
```json
{
  "authenticated": true,
  "user_id": 1,
  "username": "admin",
  "role": "admin"
}
```

### Products

#### GET /api/products.php
Get list of products with pagination.

**Query Parameters:**
- `page` (optional): Page number (default: 1)
- `pageSize` (optional): Items per page (default: 50)
- `q` (optional): Search query (minimum 2 characters)

**Response:**
```json
{
  "items": [
    {
      "id": 1,
      "sku": "PRE-PIPE-1234",
      "name": "Pressure Pipe 3\"",
      "unit_price": "270.00",
      "created_at": "2026-02-18 10:30:00"
    }
  ]
}
```

#### POST /api/products.php
Create new product.

**Request Body:**
```json
{
  "sku": "PRE-PIPE-1234",
  "name": "Pressure Pipe 3\"",
  "unit_price": 270.00
}
```

**Response:**
```json
{
  "id": 1
}
```

#### PUT /api/products.php?id={id}
Update existing product.

**Request Body:**
```json
{
  "name": "Updated Product Name",
  "unit_price": 280.00
}
```

**Response:**
```json
{
  "updated": 1
}
```

#### DELETE /api/products.php?id={id}
Delete product.

**Query Parameters:**
- `force` (optional): Force delete even if referenced in receipts

**Response:**
```json
{
  "deleted": 1
}
```

### Stock Management

#### GET /api/stock.php
Get stock levels for all products.

**Response:**
```json
{
  "items": [
    {
      "id": 1,
      "product_id": 1,
      "sku": "PRE-PIPE-1234",
      "name": "Pressure Pipe 3\"",
      "unit_price": "270.00",
      "quantity": 50,
      "initial_quantity": 100,
      "total_received": 150,
      "updated_at": "2026-02-18 10:30:00"
    }
  ]
}
```

#### PUT /api/stock.php?product_id={id}
Update stock levels for a product.

**Request Body:**
```json
{
  "quantity": 75,
  "initial_quantity": 100,
  "total_received": 150
}
```

**Response:**
```json
{
  "updated": 1
}
```

### Receipts

#### GET /api/receipts.php
Get list of receipts.

**Response:**
```json
{
  "items": [
    {
      "id": 1,
      "invoice_number": "INV-20260218-001",
      "customer_name": "John Doe",
      "dealer_name": "ABC Hardware",
      "company_name": "Construction Co",
      "company_location": "Accra",
      "subtotal": "540.00",
      "total": "540.00",
      "cash_received": "600.00",
      "change_amount": "60.00",
      "created_at": "2026-02-18 10:30:00"
    }
  ]
}
```

#### GET /api/receipts.php?id={id}
Get specific receipt with items.

**Response:**
```json
{
  "id": 1,
  "invoice_number": "INV-20260218-001",
  "customer_name": "John Doe",
  "subtotal": "540.00",
  "total": "540.00",
  "cash_received": "600.00",
  "change_amount": "60.00",
  "created_at": "2026-02-18 10:30:00",
  "items": [
    {
      "id": 1,
      "product_id": 1,
      "product_name": "Pressure Pipe 3\"",
      "sku": "PRE-PIPE-1234",
      "quantity": 2,
      "unit_price": "270.00",
      "total_price": "540.00"
    }
  ]
}
```

#### POST /api/receipts.php
Create new receipt.

**Request Body:**
```json
{
  "invoice_number": "INV-20260218-001",
  "customer_name": "John Doe",
  "dealer_name": "ABC Hardware",
  "company_name": "Construction Co",
  "company_location": "Accra",
  "cash_received": 600.00,
  "change_amount": 60.00,
  "items": [
    {
      "product_id": 1,
      "quantity": 2,
      "unit_price": 270.00,
      "total_price": 540.00
    }
  ]
}
```

**Response:**
```json
{
  "id": 1,
  "invoice_number": "INV-20260218-001"
}
```

#### DELETE /api/receipts.php?id={id}
Delete receipt.

**Response:**
```json
{
  "deleted": 1
}
```

### Estimates

All estimate endpoints require a valid session (any logged-in user, admin or user role, may create, view and update estimates). **DELETE is admin-only.** Estimates do not deduct stock.

#### POST /api/estimates.php (action: parse)
Parse a pasted (scanned) item list and attempt to match each line to a product. Matching tries exact SKU first, then name search, ranked by text similarity; unmatched lines return `match: null`.

**Request Body:**
```json
{
  "action": "parse",
  "text": "2 x PPR pipe 20mm\nPVC elbow 90 degrees\nrandom thing 1"
}
```

**Response:**
```json
{
  "success": true,
  "lines": [
    {
      "raw": "2 x PPR pipe 20mm",
      "qty": 2,
      "match": {
        "id": 12,
        "name": "PPR Pipe 20mm",
        "sku": "PPR-PIPE-0020",
        "unit_price": 15
      },
      "confidence": 92
    },
    {
      "raw": "PVC elbow 90 degrees",
      "qty": 1,
      "match": null,
      "confidence": 0
    }
  ]
}
```

A leading quantity (`2 x ...`, `3 pcs ...`) is extracted as `qty` (default 1).

#### POST /api/estimates.php (create)
Create a new estimate. `customer_name` and a non-empty `items` array are required; each item needs `quantity > 0` and `unit_price >= 0`. Items with a `product_id` snapshot the product name at save time; items without one (unmatched lines) keep their raw text in `product_name`/`note`. The server computes subtotal/total; stock is not deducted. `estimate_number` is generated as `EST-0001`-style. `source` is `mobile` or `desktop`.

**Request Body:**
```json
{
  "customer_name": "Kofi Mensah",
  "customer_phone": "0240000000",
  "source": "mobile",
  "items": [
    {
      "product_id": 12,
      "quantity": 2,
      "unit_price": 15.00
    },
    {
      "product_name": "random thing 1",
      "quantity": 1,
      "unit_price": 5.00,
      "note": "unmatched"
    }
  ]
}
```

**Response:**
```json
{
  "success": true,
  "message": "Estimate created",
  "id": 1,
  "estimate_number": "EST-0001",
  "total": 35
}
```

#### GET /api/estimates.php
List estimates (newest first, max 100).

**Query Parameters:**
- `q` (optional): Filter by estimate number or customer name

**Response:**
```json
{
  "items": [
    {
      "id": 1,
      "estimate_number": "EST-0001",
      "customer_name": "Kofi Mensah",
      "customer_phone": "0240000000",
      "subtotal": 35,
      "total": 35,
      "status": "draft",
      "created_by": 1,
      "created_by_username": "admin",
      "source": "mobile",
      "created_at": "2026-02-18 10:30:00"
    }
  ]
}
```

#### GET /api/estimates.php?id={id}
Get a single estimate with its items. Returns 404 `{"error": "Estimate not found"}` if the id does not exist.

**Response:**
```json
{
  "id": 1,
  "estimate_number": "EST-0001",
  "customer_name": "Kofi Mensah",
  "customer_phone": "0240000000",
  "subtotal": 35,
  "total": 35,
  "status": "draft",
  "created_by": 1,
  "created_by_username": "admin",
  "source": "mobile",
  "created_at": "2026-02-18 10:30:00",
  "items": [
    {
      "id": 1,
      "estimate_id": 1,
      "product_id": 12,
      "product_name": "PPR Pipe 20mm",
      "quantity": 2,
      "unit_price": 15,
      "total_price": 30,
      "note": null,
      "sku": "PPR-PIPE-0020"
    }
  ]
}
```

#### PUT /api/estimates.php?id={id}
Update an estimate. Two forms:

Status-only update (the desktop app uses this after printing a quotation):
```json
{
  "status": "printed"
}
```
`status` must be `draft` or `printed`.

Full replace of customer and items (all existing items are replaced and totals recomputed):
```json
{
  "customer_name": "Kofi Mensah",
  "customer_phone": "0240000000",
  "items": [
    { "product_id": 12, "quantity": 3, "unit_price": 15.00 }
  ]
}
```

**Response (both forms):**
```json
{
  "success": true,
  "message": "Estimate updated",
  "updated": 1
}
```

#### DELETE /api/estimates.php?id={id}
Delete an estimate and its items. **Admin only**; non-admins receive 403 `{"error": "Only administrators can delete estimates"}`.

**Response:**
```json
{
  "success": true,
  "message": "Estimate deleted"
}
```

**Estimate Error Codes:**
| HTTP | Error | Cause |
|------|-------|-------|
| 400 | `customer_name and items are required` | Missing customer name or empty items array |
| 400 | `Invalid item at index N` | Item quantity <= 0 or unit_price < 0 |
| 400 | `Invalid status` | Status not `draft`/`printed` |
| 400 | `Estimate ID is required` | Missing/invalid `id` query parameter |
| 401 | `unauthenticated` | Not logged in |
| 403 | `Only administrators can delete estimates` | DELETE by a non-admin |
| 404 | `Estimate not found` | Unknown estimate id |
| 405 | `Method not allowed` | Unsupported HTTP method |
| 500 | `Unexpected server error` | Server-side failure (details only in the error log) |

### User Management

#### GET /api/users.php
Get list of users (Admin only).

**Response:**
```json
{
  "items": [
    {
      "id": 1,
      "username": "admin",
      "role": "admin",
      "status": "active",
      "created_at": "2026-02-18 10:30:00"
    }
  ]
}
```

#### POST /api/users.php
Create new user (Admin only).

**Request Body:**
```json
{
  "username": "newuser",
  "password": "password123",
  "role": "user"
}
```

**Response:**
```json
{
  "id": 2
}
```

#### PUT /api/users.php?id={id}
Update user (Admin only).

**Request Body:**
```json
{
  "username": "updateduser",
  "role": "admin",
  "status": "inactive",
  "password": "newpassword123"
}
```

**Response:**
```json
{
  "updated": 1
}
```

#### DELETE /api/users.php?id={id}
Delete user (Admin only).

**Response:**
```json
{
  "deleted": 1
}
```

### Bulk Import

#### POST /api/bulk_import.php
Import multiple products (Admin only).

**Request Body:**
```json
{
  "products": [
    {
      "name": "Pressure Pipe 3\"",
      "price": 270.00,
      "quantity": 50,
      "sku": "PRE-PIPE-1234"
    }
  ]
}
```

**Response:**
```json
{
  "message": "Bulk import completed",
  "results": {
    "success": [
      {
        "index": 1,
        "id": 1,
        "name": "Pressure Pipe 3\"",
        "sku": "PRE-PIPE-1234",
        "price": 270.00,
        "quantity": 50
      }
    ],
    "errors": [],
    "total": 1
  }
}
```

### Analytics

#### GET /api/analytics.php
Get analytics data.

**Query Parameters:**
- `date` (optional): Specific date (YYYY-MM-DD format)

**Response:**
```json
{
  "daily_sales": {
    "total_receipts": 5,
    "total_revenue": "2700.00",
    "total_items_sold": 15
  },
  "top_products": [
    {
      "product_id": 1,
      "name": "Pressure Pipe 3\"",
      "total_sold": 10,
      "revenue": "2700.00"
    }
  ],
  "recent_receipts": [
    {
      "id": 1,
      "invoice_number": "INV-20260218-001",
      "total": "540.00",
      "created_at": "2026-02-18 10:30:00"
    }
  ]
}
```

## Error Codes

| Code | Description |
|------|-------------|
| `forbidden` | Access denied (not logged in or insufficient permissions) |
| `invalid input` | Request data validation failed |
| `not found` | Requested resource not found |
| `username exists` | Username already taken |
| `username already exists` | Duplicate username in user update |
| `cannot delete yourself` | User trying to delete their own account |
| `referenced in receipts` | Product cannot be deleted (has receipt references) |
| `Estimate not found` | Estimate id does not exist |
| `Only administrators can delete estimates` | DELETE /api/estimates.php by a non-admin user |

## Rate Limiting
No rate limiting is currently implemented as this is a desktop application with local API calls.

## Security Notes
- All endpoints require valid session authentication
- Admin-only endpoints check user role
- SQL injection protection via prepared statements
- Password hashing using PHP's `password_hash()` function
- Input validation and sanitization on all endpoints