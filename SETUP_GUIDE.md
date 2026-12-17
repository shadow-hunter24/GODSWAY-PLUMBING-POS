# God's Way Stock Manager
## Setup & User Guide

**God's Way Building & Plumbing Ltd**
Nkawkaw — TEL: 0246 227 979 / 0246 227 981

---

> This guide walks you through everything you need to get the system running — from installing the app on your PC to connecting your staff's phones. Follow the steps in order. If anything goes wrong, check the **Troubleshooting** section at the end.

---

## Table of Contents

1. [What You Need Before You Start](#1-what-you-need-before-you-start)
2. [Install the App on the PC](#2-install-the-app-on-the-pc)
3. [First Login and Password Change](#3-first-login-and-password-change)
4. [Add Staff Accounts](#4-add-staff-accounts)
5. [Update Company Information](#5-update-company-information)
6. [Import Your Products](#6-import-your-products)
7. [Install Tailscale on the PC](#7-install-tailscale-on-the-pc)
8. [Enable HTTPS for Staff Phones](#8-enable-https-for-staff-phones)
9. [Find Your Mobile App Address](#9-find-your-mobile-app-address)
10. [Generate a Staff Connection Key](#10-generate-a-staff-connection-key)
11. [Connect Staff Phones to Tailscale](#11-connect-staff-phones-to-tailscale)
12. [Open the Mobile App on Staff Phones](#12-open-the-mobile-app-on-staff-phones)
13. [Install the Mobile App on the Home Screen](#13-install-the-mobile-app-on-the-home-screen)
14. [Daily Use — Opening the System](#14-daily-use--opening-the-system)
15. [How to Use the Desktop App](#15-how-to-use-the-desktop-app)
16. [How to Use the Mobile App](#16-how-to-use-the-mobile-app)
17. [Troubleshooting](#17-troubleshooting)

---

## 1. What You Need Before You Start

Before you begin, make sure you have:

- ✅ A Windows PC or laptop (Windows 10 or 11) that stays on during working hours
- ✅ The installer file: **`Gods Way Stock Manager Setup 0.1.0.exe`**
- ✅ The installation password (provided by your software vendor)
- ✅ Internet connection on the PC
- ✅ Android or iPhone smartphones for staff (one per staff member)
- ✅ The staff connection key (provided by your software vendor — looks like `tskey-auth-...`)

---

## 2. Install the App on the PC

1. Double-click **`Gods Way Stock Manager Setup 0.1.0.exe`**

2. A password screen appears — type the installation password provided by your vendor and click **Next**

   > If the password is wrong, an error appears. Contact your software vendor for the correct password.

3. Click through the installer steps — **Next → Install → Finish**

4. A **God's Way Stock Manager** icon appears on your desktop

5. Double-click the icon to launch the app — a splash screen appears briefly then the login page loads

> **Windows SmartScreen warning:** If Windows shows "Windows protected your PC", click **More info** then **Run anyway**. This is normal for software not from the Microsoft Store.

---

## 3. First Login and Password Change

**Default login credentials:**
- Username: `admin`
- Password: `Admin@123`

**Steps:**

1. Type `admin` in the Username field
2. Type `Admin@123` in the Password field
3. Click **Sign In**

**⚠️ Change the admin password immediately:**

1. Click **Users** in the left sidebar
2. Find the `admin` account and click **Edit**
3. Enter a new strong password (at least 8 characters, mix of letters and numbers)
4. Click **Save Changes**
5. Write the new password down and keep it safe — if you forget it, you cannot log in

---

## 4. Add Staff Accounts

Each staff member needs their own account to log in on their phone and the desktop.

1. Click **Users** in the left sidebar
2. Click **Add User**
3. Fill in:
   - **Username** — use the staff member's first name in lowercase (e.g. `kwame`, `abena`, `kofi`)
   - **Password** — create a simple password they can remember (e.g. `staff123`)
   - **Role** — choose:
     - `user` — for regular sales staff (can make sales, create estimates, view their own receipts)
     - `admin` — for supervisors or the owner (can see everything, delete records, manage users)
4. Click **Add User**
5. Repeat for each staff member

> Tell each staff member their username and password so they can log in on their phone.

---

## 5. Update Company Information

The company name, location, and phone number appear on all receipts and estimates. Update these to match your business.

1. Click **Settings** in the left sidebar
2. Under **Company Information**, update:
   - **Company Name** — e.g. `GOD'S WAY BUILDING & PLUMBING LTD.`
   - **Subtitle** — e.g. `Dealers In: Plumbing Materials and Plumbing Services`
   - **Location** — e.g. `Nkawkaw Opposite Unity Oil, Savings & Loan Ltd.`
   - **Phone** — e.g. `TEL: 0246 227 979 / 0246 227 981`
3. Click **Save Company Information**

> These details automatically appear on every receipt and estimate — on both the desktop app and the mobile app.

---

## 6. Import Your Products

The system comes with sample plumbing products. You can add your own products one by one or import a list all at once.

### Add a single product

1. Click **Products** in the sidebar
2. Click **Add Product**
3. Enter the product name, price, and initial stock quantity
4. Click **Save**

### Import many products at once (Bulk Import)

1. Click **Products** in the sidebar
2. Click **Bulk Import**
3. Either:
   - Click **Import from File** and select a `.txt` or `.csv` file from your PC, **or**
   - Type or paste your product list directly into the text box
4. The format is: **Product Name, Price, Quantity** — one product per line. Example:
   ```
   Pressure Pipe 3", 270.00, 50
   Gate Valve 1", 50.00, 20
   PPR Pipe 20mm, 12.00, 100
   ```
5. Click **Preview Products** to check the list before importing
6. Click **Import Products** to add them all

---

## 7. Install Tailscale on the PC

Tailscale is a free app that lets your staff's phones connect to the shop PC from anywhere — even when they are not on the same Wi-Fi. This is required for the mobile app to work.

1. On the PC, open a web browser and go to: **https://tailscale.com/download/windows**

2. Download and run the Tailscale installer

3. After installation, Tailscale opens and asks you to sign in — click **Sign up** and create a free account using your email address

4. After signing in, Tailscale connects automatically

5. Look for the **Tailscale icon** in the system tray (bottom-right corner of the taskbar, near the clock)

6. Click the Tailscale icon — you will see your **machine name** (e.g. `shadow-hunter-1809.tailcde656.ts.net`) and your **IP address** (e.g. `100.69.188.68`)

   > **Write these down** — you will need them in Step 9.

---

## 8. Enable HTTPS for Staff Phones

This step allows Chrome on Android phones to show the **Install App** button. It is a one-time setup.

1. Click the Windows **Start** button and search for **PowerShell** — open it

2. Type this command exactly and press Enter:
   ```
   tailscale serve --bg 8000
   ```

3. You should see a message like:
   ```
   Available within your tailnet:
   https://shadow-hunter-1809.tailcde656.ts.net/
   |-- proxy http://127.0.0.1:8000
   Serve started and running in the background.
   ```

4. That's it — this runs automatically in the background and survives PC restarts. **You only do this once.**

---

## 9. Find Your Mobile App Address

The mobile app address is based on your Tailscale machine name from Step 7.

**Your mobile app address (HTTPS — use this):**
```
https://[your-machine-name]/mobile/estimate.html
```

For example:
```
https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html
```

**Write your actual address here:**
```
https://______________________________________/mobile/estimate.html
```

> You will give this address to each staff member so they can open the app on their phone.

---

## 10. Generate a Staff Connection Key

Staff phones need a connection key to join your Tailscale network. You generate one key and share it with all staff.

1. On the PC, open a browser and go to: **https://login.tailscale.com/admin/settings/keys**

2. Click **Generate auth key**

3. Set these options:
   - ✅ **Reusable** — tick this so all staff can use the same key
   - ✅ **No expiry** — tick this (or set 1 year) so it does not stop working
   - **Ephemeral: OFF** — make sure this is turned OFF
   - Leave everything else as default

4. Click **Generate key**

5. The key appears — it looks like: `tskey-auth-kxxxxxxxxxxxxxxx-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`

6. **Copy and save this key immediately** — it is only shown once. Write it down or save it in your phone as a note.

   > Share this key with each staff member when connecting their phone in the next step.

---

## 11. Connect Staff Phones to Tailscale

Each staff member does this **once** on their phone. After this, their phone is permanently connected.

### Android Phone

1. Open the **Play Store** on the phone
2. Search for **Tailscale** and install it (it is free)
3. Open Tailscale
4. Tap **Sign in**
5. At the bottom of the screen, tap **Sign in with auth key**
6. Type or paste the key from Step 10
7. Tap **Connect**
8. A VPN permission screen appears — tap **OK** or **Allow**
9. Tailscale is now connected — you will see a **green Tailscale icon** in the notification bar at the top of the phone

### iPhone

1. Open the **App Store** on the phone
2. Search for **Tailscale** and install it (it is free)
3. Open Tailscale
4. Tap **Sign in**
5. Tap **Use auth key**
6. Type or paste the key from Step 10
7. Tap **Continue**
8. A VPN permission screen appears — tap **Allow**
9. Tailscale is now connected

> **Staff do not need a Tailscale account.** The key is all they need.

---

## 12. Open the Mobile App on Staff Phones

Once Tailscale is connected on the phone and the desktop app is running on the PC:

1. Open **Chrome** (Android) or **Safari** (iPhone) on the phone

2. Type the mobile app address from Step 9 in the address bar:
   ```
   https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html
   ```

3. The login page appears — log in with the staff member's username and password from Step 4

4. The app opens with two tabs:
   - **Estimate** — create price quotes for customers
   - **Sale** — make a direct sale

> The first time can take a few seconds to load. After that it is fast.

---

## 13. Install the Mobile App on the Home Screen

Installing the app means staff tap an icon to open it — just like a regular app. No need to open the browser or type the address each time.

### Android (Chrome)

1. Open Chrome and go to the mobile app address
2. Log in
3. Tap the **⋮ menu** (three dots in the top-right corner of Chrome)
4. Tap **Install app**
5. Tap **Install** on the confirmation screen
6. The **GW Stock** icon with the God's Way logo appears on the home screen

> If you see **"Add to Home screen"** instead of **"Install app"**, make sure you are using the `https://` address (not `http://`) and that you completed Step 8.

**Shortcut tip:** Press and hold the GW Stock icon on the home screen — you will see two quick shortcuts: **New Estimate** and **New Sale**. Tap either to jump straight into that screen.

### iPhone (Safari)

1. Open Safari and go to the mobile app address
2. Log in
3. Tap the **Share button** at the bottom of the screen (the box with an arrow pointing up)
4. Scroll down and tap **Add to Home Screen**
5. Tap **Add** in the top-right corner
6. The **GW Stock** icon appears on the home screen

---

## 14. Daily Use — Opening the System

Every morning when you open the shop:

1. **Turn on the shop PC** and wait for it to fully start up

2. **Double-click the God's Way Stock Manager icon** on the desktop

3. Wait for the app to load fully (the splash screen disappears and the login page appears)

4. Log in with your username and password

5. Staff can now open the **GW Stock** app on their phones

> **Important:** The shop PC must be switched on and the desktop app must be running for the mobile app to work. If the PC is off or the app is closed, staff phones will not be able to connect.

At the end of the day, you can close the desktop app and shut down the PC normally.

---

## 15. How to Use the Desktop App

### Making a Sale (Receipt)

1. Click **New Receipt** in the sidebar
2. Fill in the customer's name
3. Search for products using the search box and click **Add** to add them to the sale
4. Adjust quantities if needed
5. Enter the cash received — the change is calculated automatically
6. Click **Create Receipt**
7. A print dialog opens — click **Print** to print on the thermal printer

### Viewing Receipt History

1. Click **Receipt History** in the sidebar
2. All past receipts are listed — click **View** to see the details
3. Click **Print Receipt** to reprint a receipt

### Managing Stock

1. Click **Stock** in the sidebar
2. Find a product and update its current stock level

### Creating an Estimate (Price Quote)

1. Click **Estimates** in the sidebar
2. Click **New Estimate** (or use the mobile app to create one)
3. Add products, set quantities
4. Enter the customer's name
5. Click **Save Estimate**
6. Click **Print** to print the estimate for the customer
7. If the customer agrees to buy, click **Sell** to convert it to a receipt

### Analytics

Click **Analytics** in the sidebar to see:
- Today's sales total
- Top-selling products
- Sales by staff member
- Weekly and monthly reports

---

## 16. How to Use the Mobile App

### Estimate Tab — Price Quote for a Customer

**When a customer brings a list of items they want to buy:**

1. Tap the **Estimate** tab
2. Type or paste the customer's item list in the text box. You can write quantities like:
   - `PPR pipe 20mm - 5` (5 pieces)
   - `Gate valve 1" = 2` (2 pieces)
   - `3 x Bend 3"` (3 pieces)
3. Tap **Match items** — the system finds the products from your stock and shows the prices
4. If multiple similar products are found, a dropdown appears — tap it to select the correct one
5. Check and adjust quantities and prices if needed
6. Enter the customer's name and phone number
7. Tap **Save estimate**
8. The estimate appears in **Recent estimates** at the bottom
9. Tap **View** to see the full estimate — tap **Save as PDF** to save it and share to WhatsApp
10. If the customer agrees to buy, tap **Sell** to complete the sale directly on the phone

### Sale Tab — Direct Sale Without an Estimate

**When a customer is ready to buy without needing a quote first:**

1. Tap the **Sale** tab
2. Type a product name or SKU in the search box
3. Tap a product from the results to add it to the cart
4. Repeat for each product
5. Adjust quantities using the **+** and **−** buttons
6. Enter the customer's name (or leave as "Walk-in Customer")
7. Enter the cash received — the change due shows automatically
8. Tap **Process Sale**
9. The receipt is created and stock is updated immediately

### View and Edit Estimates

- Tap any estimate in the **Recent estimates** list to expand it
- Tap **View** to see the full details
- Tap **Edit** to add or remove products from the estimate
- Tap **Sell** to convert the estimate to a completed sale

---

## 17. Troubleshooting

### The desktop app won't open (icon shows then disappears)

- Wait 20 seconds and try again — the app needs time to start PHP in the background
- If it still doesn't open, restart the PC and try again
- Make sure no other software is using **port 8000** (e.g. XAMPP) — close it if it is running

### The mobile app shows "Cannot connect" or won't load

1. Check the **desktop app is running** on the PC (not just the PC being on — the app itself must be open)
2. Check **Tailscale is connected** on the phone — look for the green Tailscale icon in the notification bar at the top of the phone. If it is grey or missing, open Tailscale and tap Connect
3. Make sure the address you typed is correct — it must start with `https://`
4. Try closing Chrome and reopening it, then type the address again

### "Invalid username or password" on the phone

- Usernames are case-sensitive — `Kwame` and `kwame` are different
- Ask the admin to reset the password from the desktop app: **Users → Edit → set new password**

### The mobile app shows a lock screen ("License Inactive")

- The software subscription is not active
- Contact your software vendor to reactivate the license
- Once reactivated, tap **Retry** on the lock screen

### "Install app" not showing on Android

- Make sure you are using the `https://` address (not `http://`)
- Make sure Step 8 (Enable HTTPS) was completed on the PC
- Use Chrome browser, not any other browser

### Wrong icon showing after installing the app

1. Press and hold the GW Stock icon on the home screen and uninstall it
2. Open Chrome → tap **⋮ menu** → **Settings** → **Privacy and security** → **Clear browsing data** → tick **Cached images and files** → tap **Clear data**
3. Go to the HTTPS address again and reinstall

### Tailscale keeps disconnecting on the phone

- **Android:** Open Tailscale → tap the settings icon → turn on **Run in background** and **Allow unrestricted data usage**
- **iPhone:** Tailscale reconnects automatically — just open the Tailscale app and tap Connect if needed

### The staff connection key stopped working

- Go to **https://login.tailscale.com/admin/settings/keys** on the PC
- Generate a new key (follow Step 10 again)
- Each staff member opens Tailscale on their phone, logs out, and connects again with the new key

### A product shows "Insufficient stock" when selling

- The stock level for that product is too low
- Go to **Stock** in the desktop app → find the product → update the quantity
- Then try the sale again

### A receipt was created by mistake and needs to be cancelled

- Go to **Receipt History** in the desktop app (admin only)
- Find the receipt → click **Delete**
- The stock for the items in that receipt is automatically returned to stock

---

## Quick Reference Card

*Print and keep at the counter*

```
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
  GOD'S WAY STOCK MANAGER — QUICK REFERENCE
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━

DESKTOP LOGIN
  Username: admin
  Password: (your password — change from Admin@123)

MOBILE APP ADDRESS (save as bookmark)
  https://____________________________/mobile/estimate.html

DAILY CHECKLIST
  □ Turn on shop PC
  □ Open God's Way Stock Manager app on PC
  □ Log in
  □ Staff open GW Stock app on phones
  □ Check Tailscale green icon on each phone

IF MOBILE WON'T CONNECT
  1. Is the desktop app open on the PC? → Open it
  2. Is Tailscale green on the phone? → Tap it to reconnect
  3. Still not working? → Restart Tailscale on phone

STAFF CONNECTION KEY (for new phones)
  tskey-auth-_______________________________________
  (Enter this in Tailscale when connecting a new phone)

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
```

---

*God's Way Building & Plumbing Ltd — Stock Management System v0.1.0*
*For support, contact your software vendor.*
