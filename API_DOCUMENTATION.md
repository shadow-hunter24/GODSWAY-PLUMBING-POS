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
  "user": {
    "id": 1,
    "username": "admin",
    "role": "admin"
  }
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
Get current user information.

**Response:**
```json
{
  "id": 1,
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

## Rate Limiting
No rate limiting is currently implemented as this is a desktop application with local API calls.

## Security Notes
- All endpoints require valid session authentication
- Admin-only endpoints check user role
- SQL injection protection via prepared statements
- Password hashing using PHP's `password_hash()` function
- Input validation and sanitization on all endpoints