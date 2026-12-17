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
- **Estimates (Quotations)**: Build quick price estimates for customers from a pasted item list, on desktop or mobile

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

### Estimates (Quotations)
- **Quick Estimates**: When a customer comes in with a list of items to purchase, paste the list and get a priced estimate
- **Paste & Match**: Paste the scanned or typed list; the system matches each line to a product (by SKU or name) and shows unit prices
- **Review & Save**: Adjust quantities and prices, add the customer's name and phone, then save the estimate
- **Print**: Print a clean quotation from the desktop app; printing marks the estimate as "printed"

## 📱 Estimates on Mobile (Tailscale)

The shop owner can create estimates on his phone while the customer is at the shop, and print them from the desktop moments later. The link between the phone and the PC is provided by Tailscale (https://tailscale.com).

### Mobile Workflow
1. The customer arrives with a list of items to purchase
2. The owner scans the list with his phone (any scanner/OCR app that produces text)
3. He opens the mobile estimate page and pastes the list
4. He taps **Match items**; matched lines show the product, SKU and price; unmatched lines can be edited by hand
5. He enters the customer's name (and optionally phone) and taps **Save**
6. Back on the desktop, the estimate appears in the **Estimates** section, where it can be viewed and printed for the customer

### Tailscale Setup
1. Install Tailscale on the PC (from https://tailscale.com) and on the phone, and sign both into the same tailnet (same Tailscale account)
2. Keep the desktop app running — its built-in PHP server hosts the mobile page, so the desktop app must be running for the mobile page to work
3. On the phone, open: `http://<pc-tailscale-hostname>:8000/mobile/estimate.html` (the PC's Tailscale hostname, e.g. `http://my-pc.tail1234.ts.net:8000/mobile/estimate.html`)
4. Log in with the desktop user's credentials (same username/password as the desktop app)
5. Estimates saved on the phone appear instantly in the desktop app's **Estimates** section

### PWA Install (HTTPS) — `tailscale serve`
Chrome on Android only offers "Add to Home screen" as a real app install when the page is served over **HTTPS**. Tailscale provides this with one command. Run once on the PC:

```powershell
tailscale serve --bg 8000
```

This automatically creates `https://shadow-hunter-1809.tailcde656.ts.net → http://127.0.0.1:8000` with a trusted Let's Encrypt certificate. After running it, the mobile URL for PWA install becomes:

```
https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html
```

Open that HTTPS URL in Chrome on Android and use ⋮ → **Add to Home screen** to install the app with its icon (GW Stock). The command persists across reboots, so it only needs to be run once.

### Notes
- As of this version the desktop app's PHP server listens on all interfaces (`0.0.0.0:8000`), which is what makes the page reachable over Tailscale
- Tailscale itself restricts access to your tailnet: only devices signed into your tailnet can reach the server. Access is still protected by the app's login, so use the same credentials as the desktop
- The app contains no Tailscale-specific code; any other secure network linking phone and PC would work the same way
- Both `admin` and `user` roles can create and view estimates; only administrators can delete them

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
- **estimates**: Quotations (estimate_number, customer info, totals, status, source)
- **estimate_items**: Quotation line items (estimate_id, product_id, quantity, prices)
- **users**: User accounts (username, password_hash, role, status)

### File Structure
```
├── api/                    # PHP API endpoints
├── assets/                 # CSS, JS, images
├── data/                   # SQLite database
├── desktop/                # Electron app files
├── mobile/                 # Mobile web pages (estimate.html)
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