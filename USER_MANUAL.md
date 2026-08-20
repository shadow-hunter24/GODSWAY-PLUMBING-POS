# User Manual - God's Way Stock Manager

Complete guide for using the God's Way Stock Manager desktop application.

## 📚 Table of Contents

1. [Getting Started](#getting-started)
2. [Dashboard Overview](#dashboard-overview)
3. [Product Management](#product-management)
4. [Stock Management](#stock-management)
5. [Receipt Creation](#receipt-creation)
6. [Receipt History](#receipt-history)
7. [User Management](#user-management)
8. [Analytics & Reports](#analytics--reports)
9. [Settings](#settings)
10. [Troubleshooting](#troubleshooting)

## 🚀 Getting Started

### First Time Setup

1. **Launch Application**
   - Double-click desktop shortcut or
   - Start Menu → God's Way Stock Manager

2. **Login**
   - Username: `admin`
   - Password: `Admin@123`
   - Click "Login"

3. **Change Default Password**
   - Go to User Management
   - Edit admin user
   - Set new secure password

4. **Company Information**
   - Go to Settings
   - Enter your company details
   - Save information

### Navigation

The application has 7 main sections accessible from the top navigation:

- **Dashboard**: Overview and quick stats
- **Stock Management**: View and manage inventory
- **Product Management**: Add/edit products
- **Create Receipt**: Generate sales receipts
- **Receipt History**: View past transactions
- **Analytics**: Reports and insights
- **User Management**: Manage user accounts (Admin only)

## 📊 Dashboard Overview

The dashboard provides a quick overview of your business:

### Key Metrics
- **Total Products**: Number of products in catalog
- **Total Stock Value**: Current inventory value
- **Low Stock Items**: Products running low
- **Today's Sales**: Daily revenue and transactions

### Quick Actions
- **Refresh**: Update all dashboard data
- **Low Stock Alerts**: View items needing restocking
- **Recent Activity**: Latest receipts and transactions

## 📦 Product Management

### Adding Products

1. **Navigate** to Product Management
2. **Fill Product Form**:
   - **Product Name**: Descriptive name
   - **Unit Price**: Selling price in GH₵
   - **SKU**: Auto-generated (can be edited)
3. **Click "Add Product"**

### Bulk Import

For adding multiple products at once:

1. **Click "Bulk Import"**
2. **Enter Products** in format:
   ```
   Product Name, Price, Quantity
   Pressure Pipe 3", 270.00, 50
   Bend 3", 10.00, 25
   ```
3. **Click "Preview Products"** to verify
4. **Click "Import Products"** to add

### Editing Products

1. **Find Product** in the list
2. **Click Edit Button** (pencil icon)
3. **Update Information**
4. **Save Changes**

### Deleting Products

1. **Click Delete Button** (trash icon)
2. **Confirm Deletion**
3. **Force Delete** if product has sales history

### Search and Filters

- **Search Box**: Find products by name or SKU
- **Refresh Button**: Reload product list
- **Pagination**: Navigate through large catalogs

## 📋 Stock Management

### Viewing Stock Levels

The stock management section shows:
- **Current Quantity**: Items available for sale
- **Initial Stock**: Starting inventory amount
- **Total Received**: All stock additions over time
- **Status Indicators**: Color-coded stock levels

### Setting Initial Stock

For new products without stock:

1. **Click "Set Initial Stock"** button
2. **Enter Starting Quantity**
3. **Confirm** to set both current and initial stock

### Restocking Items

To add more inventory:

1. **Click "Add Stock"** button
2. **Enter Quantity to Add**
3. **Preview** shows new totals
4. **Confirm** to update stock

### Stock Filters

- **All Items**: Show everything
- **In Stock**: Items with quantity > 0
- **Low Stock**: Items with quantity < 10
- **Out of Stock**: Items with quantity = 0
- **No Initial Stock**: Items never stocked

### Stock Alerts

- **Red Badge**: Out of stock (0 items)
- **Yellow Badge**: Low stock (< 10 items)
- **Green Badge**: Good stock (≥ 10 items)

## 🧾 Receipt Creation

### Creating a Receipt

1. **Enter Receipt Information**:
   - **Invoice Number**: Auto-generated (can edit)
   - **Date**: Today's date (can change)
   - **Customer Name**: Optional
   - **Dealer Name**: Optional
   - **Company Name**: Optional
   - **Company Location**: Optional

2. **Add Products**:
   - **Search Products**: Type to find items
   - **Select Product**: Click from dropdown
   - **Enter Quantity**: Number of items
   - **Click "Add to Receipt"**

3. **Review Items**:
   - **Edit Quantity**: Click edit button
   - **Remove Items**: Click remove button
   - **Check Totals**: Subtotal and total

4. **Cash Handling**:
   - **Enter Cash Received**: Amount from customer
   - **Change Given**: Automatically calculated

5. **Create Receipt**:
   - **Click "Create Receipt"**
   - **Choose to Print**: View and print option

### Receipt Features

- **Auto-calculation**: Totals update automatically
- **Stock Deduction**: Inventory reduced on creation
- **Professional Format**: Print-ready layout
- **Customer Information**: Organized sections
- **Cash Tracking**: Manual input with change calculation

### Keyboard Shortcuts

- **Tab**: Navigate between fields
- **Enter**: Add product to receipt
- **Escape**: Cancel current action

## 📜 Receipt History

### Viewing Receipts

The receipt history shows all past transactions:
- **Invoice Number**: Unique identifier
- **Customer**: Customer name if provided
- **Total Amount**: Receipt total
- **Date Created**: Transaction date

### Receipt Actions

1. **View Receipt**: Click "View" to see details
2. **Print Receipt**: Click "Print" for hard copy
3. **Delete Receipt**: Click "Delete" (Admin only)

### Search and Filter

- **Search**: Find receipts by invoice number or customer
- **Date Range**: Filter by creation date
- **Amount Range**: Filter by receipt total

### Receipt Details

When viewing a receipt, you can see:
- **Complete Receipt Information**
- **All Line Items**: Products, quantities, prices
- **Customer Details**: If provided
- **Cash Information**: Amount received and change
- **Print-Ready Format**: Professional layout

## 👥 User Management

*Available to Admin users only*

### Adding Users

1. **Click "Add User"**
2. **Enter Details**:
   - **Username**: Unique identifier
   - **Password**: Secure password
   - **Role**: Admin or User
3. **Save User**

### User Roles

- **Admin**: Full access to all features
- **User**: Limited access (cannot manage products/users)

### Editing Users

1. **Click Edit Button** for user
2. **Update Information**:
   - **Username**: Can be changed
   - **Role**: Admin/User
   - **Status**: Active/Inactive
   - **Password**: Leave blank to keep current
3. **Save Changes**

### User Status

- **Active**: User can login and use system
- **Inactive**: User cannot login (account disabled)

## 📈 Analytics & Reports

### Daily Analytics

Select a date to view:
- **Sales Summary**: Total receipts and revenue
- **Top Products**: Best-selling items
- **Recent Transactions**: Latest receipts

### Key Metrics

- **Total Receipts**: Number of transactions
- **Total Revenue**: Money earned
- **Items Sold**: Total quantity sold
- **Average Receipt**: Revenue per transaction

### Product Performance

- **Top Sellers**: Most popular products
- **Revenue Leaders**: Highest earning products
- **Stock Movement**: Inventory changes

### Date Selection

- **Date Picker**: Choose specific date
- **Refresh Button**: Update analytics data
- **Default Date**: Most recent receipt date

## ⚙️ Settings

### Company Information

Update your business details:
- **Company Name**: Your business name
- **Address**: Business location
- **Phone**: Contact number
- **Email**: Business email
- **Website**: Company website

### System Settings

- **Default Currency**: GH₵ (Ghanaian Cedi)
- **Receipt Format**: Professional layout
- **Auto-backup**: Database backup settings

### Saving Settings

1. **Update Information**
2. **Click "Save Company Information"**
3. **Reset Button**: Restore previous values

## 🔧 Troubleshooting

### Common Issues

#### App Won't Start
1. **Check Installation**: Reinstall if needed
2. **Run as Administrator**: Right-click → Run as Administrator
3. **Check Antivirus**: Add to exclusions
4. **Run Diagnostics**: Use Test-PHP.bat

#### Data Not Refreshing
1. **Click Refresh Button**: On each page
2. **Restart App**: Close and reopen
3. **Check Network**: Ensure no connectivity issues

#### Receipt Printing Issues
1. **Check Printer**: Ensure printer is connected
2. **Print Preview**: Use browser print preview
3. **PDF Export**: Save as PDF if printer unavailable

#### Database Errors
1. **Restart App**: Close completely and reopen
2. **Check Permissions**: Ensure write access
3. **Backup Data**: Copy database file regularly

### Performance Tips

- **Regular Restarts**: Restart app daily
- **Clean Data**: Remove old receipts periodically
- **Search Filters**: Use filters for large datasets
- **Close Other Apps**: Free up system memory

### Getting Help

1. **Check This Manual**: Most answers are here
2. **Run Diagnostics**: Test-PHP.bat for technical issues
3. **Contact Support**: Provide error messages and system info
4. **Backup Data**: Always backup before troubleshooting

### Keyboard Shortcuts

- **Ctrl + R**: Refresh current page
- **Ctrl + P**: Print current receipt
- **Tab**: Navigate between fields
- **Enter**: Submit forms
- **Escape**: Cancel operations

---

**Need More Help?** Check the troubleshooting guide or contact support with specific error messages and system details.