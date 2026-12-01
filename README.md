# God's Way Stock Manager

A comprehensive desktop inventory management system built with Electron, PHP, and SQLite. Designed for small to medium businesses to manage products, track stock levels, create receipts, and generate analytics reports.

## 🚀 Features

### Core Functionality
- **Product Management**: Add, edit, delete products with SKU generation
- **Stock Management**: Track inventory levels, set initial stock, restock items
- **Receipt Creation**: Generate professional receipts with customer information
- **Cash Tracking**: Manual cash input with automatic change calculation
- **Bulk Import**: Import multiple products with quantities from text format
- **User Management**: Multi-user support with admin/user roles
- **Analytics & Reports**: Sales analytics, stock reports, and business insights

### Desktop App Features
- **Offline Operation**: Works without internet connection
- **Professional Receipts**: Print-ready receipt formatting
- **Performance Optimized**: Handles 1000+ products efficiently
- **Auto-refresh**: Real-time data updates across all sections
- **Keyboard Navigation**: Full keyboard support for faster operation

## 📋 System Requirements

- **Operating System**: Windows 10 or Windows 11
- **Memory**: 4GB RAM minimum, 8GB recommended
- **Storage**: 500MB free space
- **No additional software required** (PHP and SQLite bundled)

## 🛠 Installation

### For End Users
1. Download `God's Way Stock Manager Setup 0.1.0.exe`
2. Right-click installer → "Run as Administrator"
3. Follow installation wizard
4. Launch from desktop shortcut or Start Menu

### Default Login
- **Username**: `admin`
- **Password**: `Admin@123`
- **⚠️ Change password after first login**

## 📖 User Guide

### Getting Started
1. **Login** with admin credentials
2. **Add Products** in Product Management section
3. **Set Initial Stock** in Stock Management
4. **Create Receipts** for sales transactions
5. **View Analytics** for business insights

### Product Management
- **Add Products**: Name, price, auto-generated SKU
- **Bulk Import**: Format: `Product Name, Price, Quantity`
- **Edit Products**: Update details, prices
- **Delete Products**: Remove unused items

### Stock Management
- **View Stock Levels**: Current quantity, initial stock, total received
- **Set Initial Stock**: Starting inventory quantities
- **Restock Items**: Add new inventory
- **Low Stock Alerts**: Automatic notifications

### Receipt Creation
- **Search Products**: Type to find items quickly
- **Add Items**: Quantity and automatic totals
- **Customer Info**: Name, dealer, company details
- **Cash Handling**: Manual cash input, automatic change
- **Print Receipts**: Professional formatting

### User Management (Admin Only)
- **Add Users**: Create staff accounts
- **Edit Users**: Update roles, passwords, status
- **User Roles**: Admin (full access) or User (limited)
- **Account Status**: Active/Inactive control

## 🔧 Technical Details

### Architecture
- **Frontend**: HTML5, CSS3, Bootstrap 5, JavaScript
- **Backend**: PHP 8.2.12 with built-in server
- **Database**: SQLite 3 (file-based, no server required)
- **Desktop**: Electron 28.3.3 framework

### Database Schema
- **products**: Product catalog (id, sku, name, unit_price)
- **stock**: Inventory levels (product_id, quantity, initial_quantity, total_received)
- **receipts**: Sales transactions (invoice_number, customer_info, totals)
- **receipt_items**: Line items (receipt_id, product_id, quantity, prices)
- **users**: User accounts (username, password_hash, role, status)

### File Structure
```
├── api/                    # PHP API endpoints
├── assets/                 # CSS, JS, images
├── data/                   # SQLite database
├── desktop/                # Electron app files
├── sql/                    # Database migrations
├── src/                    # PHP database connection
├── config.php              # Configuration
├── index.html              # Main application
└── bulk_import_template.txt # Import format example
```

## 🚨 Troubleshooting

### App Won't Start
1. Run `Test-PHP.bat` (in installation folder)
2. Check Windows Event Viewer for errors
3. Ensure antivirus isn't blocking the app
4. Try running as Administrator

### Database Issues
1. Close app completely
2. Delete user data folder: `%APPDATA%\gods-way-stock-manager`
3. Restart app (will recreate database)

### Performance Issues
- Close other applications to free memory
- Restart the app periodically
- Use search filters for large product catalogs

## 📞 Support

### Getting Help
1. Check this documentation first
2. Run diagnostic tools (Test-PHP.bat)
3. Collect error messages from Event Viewer
4. Contact support with system details

### Reporting Issues
Include:
- Windows version
- Error messages (full text)
- Steps to reproduce the problem
- Screenshots if applicable

## 🔄 Updates & Maintenance

### Regular Maintenance
- **Backup Database**: Copy `data/stocktracker.sqlite` regularly
- **Update Passwords**: Change default admin password
- **Clean Data**: Remove old receipts periodically
- **Monitor Storage**: Ensure adequate disk space

### Version History
- **v0.1.0**: Initial release with core functionality
  - Product and stock management
  - Receipt creation with cash tracking
  - User management system
  - Bulk import with quantities
  - Analytics and reporting
  - Desktop app optimization

## 📄 License

Proprietary software. All rights reserved.

---

**God's Way Stock Manager** - Professional inventory management for your business.