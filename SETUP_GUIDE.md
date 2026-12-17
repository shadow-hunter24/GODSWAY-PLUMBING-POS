# God's Way Stock Manager — Setup & Installation Guide

**God's Way Building & Plumbing Ltd**
Nkawkaw — TEL: 0246 227 979 / 0246 227 981

---

## Table of Contents

1. [Install the Desktop App](#1-install-the-desktop-app)
2. [First Login](#2-first-login)
3. [Add Employee Accounts](#3-add-employee-accounts)
4. [Install Tailscale on the PC](#4-install-tailscale-on-the-pc)
5. [Enable HTTPS for Mobile (One-Time)](#5-enable-https-for-mobile-one-time)
6. [Generate an Auth Key for Employees](#6-generate-an-auth-key-for-employees)
7. [Connect Employee Phones](#7-connect-employee-phones)
8. [Access the Mobile App](#8-access-the-mobile-app)
9. [Install Mobile App on Home Screen (PWA)](#9-install-mobile-app-on-home-screen-pwa)
10. [Daily Startup](#10-daily-startup)
11. [Troubleshooting](#11-troubleshooting)

---

## 1. Install the Desktop App

Two versions are available — download from the GitHub Releases page:
**https://github.com/shadow-hunter24/GODSWAY-PLUMBING-POS/releases/latest**

| File | When to use |
|---|---|
| `Gods_Way_Stock_Manager_Setup_0.1.0.exe` | Standard install — creates desktop & Start Menu shortcuts |
| `God.s_Way_Stock_Manager-0.1.0-portable.exe` | No install needed — run directly from any folder or USB |

**To install:**

1. Double-click the Setup file
2. Click **Next** through the installer steps
3. Click **Install**
4. Once complete, a shortcut appears on the desktop — double-click it to launch

> **Note:** Windows may show a SmartScreen warning ("Windows protected your PC"). Click **More info** → **Run anyway**. This is normal for apps not from the Microsoft Store.

---

## 2. First Login

1. Launch the desktop app — the splash screen appears briefly then the login page loads
2. Log in with the default admin account:
   - **Username:** `admin`
   - **Password:** `Admin@123`
3. **Change the admin password immediately** — go to **Users** in the sidebar → find the admin account → Edit → set a strong new password

---

## 3. Add Employee Accounts

Each employee needs their own account. Do this before handing out phones.

1. Log in as admin on the desktop app
2. Click **Users** in the left sidebar
3. Click **Add User** and fill in:
   - **Username** — use the employee's first name (e.g. `kwame`, `abena`)
   - **Password** — set a temporary password and ask them to change it
   - **Role** — choose `user` for regular staff, `admin` for supervisors
4. Click **Add User**
5. Repeat for each employee

> Staff with the `user` role can create estimates, make sales, and view their own receipts.
> Staff with the `admin` role can also manage users, delete records, and view analytics.

---

## 4. Install Tailscale on the PC

Tailscale creates a private network between the PC and employee phones so they can reach the system from anywhere — even on mobile data, no same Wi-Fi required.

1. Go to **https://tailscale.com/download/windows**
2. Download and run the Windows installer
3. Click **Sign up** and create a free Tailscale account (use your business email)
4. After signing in, Tailscale connects automatically — you will see a Tailscale icon in the system tray (bottom-right of the taskbar)
5. Click the tray icon — note your **machine name** (looks like `shadow-hunter-1809.tailcde656.ts.net`) and **IP address** (looks like `100.xx.xx.xx`)

> Write down both — you'll need them for the mobile app URL.

---

## 5. Enable HTTPS for Mobile (One-Time)

Chrome on Android requires HTTPS to show the proper **Install App** prompt. Run this **once** in PowerShell on the PC:

```powershell
& "C:\Program Files\Tailscale\tailscale.exe" serve --bg 8000
```

This automatically creates a trusted HTTPS tunnel:
```
https://[your-machine-name].ts.net → http://127.0.0.1:8000
```

For example:
```
https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html
```

> This persists across PC reboots — you only run it once ever. To stop it later: `tailscale serve --https=443 off`

---

## 6. Generate an Auth Key for Employees

An auth key lets employees connect their phones to your Tailscale network without needing your account password.

1. Go to **https://login.tailscale.com/admin/settings/keys**
2. Click **Generate auth key**
3. Set the following options:
   - ✅ **Reusable** — all employees use the same key
   - ✅ **No expiry** (or set a long expiry like 1 year)
   - **Ephemeral: OFF** — devices stay registered permanently
   - **Tags** — leave empty
4. Click **Generate key**
5. **Copy the key** — it looks like `tskey-auth-kxxxxxxxxxxxxxxx-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`

> ⚠️ This key is shown only once. Save it somewhere safe — a note on your phone or a printed slip.

---

## 7. Connect Employee Phones

Each employee does this **once** on their phone:

### Android

1. Go to the **Play Store** → search **Tailscale** → install (free)
2. Open Tailscale → tap **Sign in**
3. Tap **Sign in with auth key** (at the bottom)
4. Paste the auth key → tap **Connect**
5. Accept the VPN permission prompt → tap **OK**
6. Tailscale is now connected (green icon in the notification bar)

### iPhone

1. Go to the **App Store** → search **Tailscale** → install
2. Open Tailscale → tap **Sign in**
3. Tap **Use auth key** → paste the key → tap **Continue**
4. Accept the VPN permission → tap **Allow**
5. Tailscale is now connected

> Employees do **not** need a Tailscale account. The auth key is all they need.

---

## 8. Access the Mobile App

Once Tailscale is connected on the phone and the desktop app is running:

**Primary URL (HTTPS — use this):**
```
https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html
```

**Fallback URL (HTTP — if HTTPS not set up yet):**
```
http://100.69.188.68:8000/mobile/estimate.html
```

> Replace with your actual machine name and IP. The HTTPS URL is preferred — it enables proper PWA install and is more secure.

1. Open **Chrome** (Android) or **Safari** (iPhone) on the phone
2. Go to the HTTPS URL above
3. Log in with the employee's username and password
4. The app opens with two tabs — **Estimate** and **Sale**

---

## 9. Install Mobile App on Home Screen (PWA)

Installing the app means staff tap an icon — no browser, no typing URLs, full screen like a real app.

### Android (Chrome) — Recommended

1. Open Chrome and go to the **HTTPS URL** (Step 8)
2. Log in
3. Tap the **⋮ menu** (three dots, top right)
4. Tap **Install app** (shows the God's Way icon and "GW Stock")
5. Tap **Install**
6. The **GW Stock** icon with the God's Way logo appears on the home screen

> If you see "Add to Home screen" instead of "Install app" — make sure you are using the HTTPS URL, not HTTP.

**Shortcut tip:** Long-press the GW Stock icon on the home screen to see two shortcuts — **New Estimate** and **New Sale** — that jump straight to the right tab.

### iPhone (Safari)

1. Open Safari and go to the HTTPS or HTTP URL
2. Log in
3. Tap the **Share button** (box with arrow at the bottom)
4. Tap **Add to Home Screen**
5. Tap **Add**
6. The **GW Stock** icon appears on the home screen

### If the icon shows the wrong logo (cache issue)

If the app was previously installed with an old icon:
1. Uninstall the old icon from the home screen
2. In Chrome → Settings → Privacy → **Clear browsing data** → tick **Cached images and files** → Clear
3. Reopen the HTTPS URL and reinstall

---

## 10. Daily Startup

For the mobile app to work, the desktop app must be running. Follow this every morning:

1. **Turn on the shop PC**
2. **Double-click the God's Way Stock Manager icon** — wait for it to load fully
3. Employees open the **GW Stock** app icon on their phones

Employees need:
- Tailscale connected (green icon in notification bar)
- The GW Stock app icon (or open the browser URL)

> At the end of the day, you can close the desktop app. Mobile stops working until it's reopened.

---

## 11. Troubleshooting

### Mobile app shows "Cannot connect" or won't load

- Check the **desktop app is running** on the PC
- Check **Tailscale is connected** on the phone (green icon — not just installed)
- Try the HTTP fallback: `http://100.69.188.68:8000/mobile/estimate.html`
- Restart Tailscale on the phone

### "Install app" not showing on Android

- Make sure you are using the **HTTPS URL** (`https://shadow-hunter-1809...`)
- Run `tailscale serve --bg 8000` on the PC if you haven't already (Step 5)
- Use Chrome, not another browser

### Wrong icon showing after install

- Uninstall the PWA from the home screen
- Clear Chrome cache: Chrome → Settings → Privacy → Clear browsing data → Cached images and files
- Reinstall from the HTTPS URL

### "Invalid username or password" on the phone

- Usernames are case-sensitive
- Ask the admin to reset the password from the desktop app (Users section)

### Desktop app doesn't open / blank screen

- Wait 15–20 seconds for PHP to start
- Press **Ctrl+R** to refresh if the window is blank
- Make sure XAMPP is not running on port 8000 — close it first

### Tailscale disconnects on the phone

- Android: Tailscale Settings → enable **Run in background**
- iPhone: reconnects automatically when you open the app
- If still disconnecting: reinstall Tailscale on the phone

### Can't find the Tailscale machine name or IP

- Open Tailscale on the PC (system tray icon)
- Or go to **https://login.tailscale.com/admin/machines**

### Auth key expired or stopped working

- Go to **https://login.tailscale.com/admin/settings/keys** → generate a new key
- Employees repeat Step 7 with the new key

### License screen appears (app locked)

- The software license has been deactivated
- Contact your software vendor to reactivate
- Once reactivated, tap **Retry** on the lock screen or refresh the app

---

## Quick Reference Card

Print this and keep it at the counter.

```
DESKTOP APP
  Default admin login:   admin / Admin@123
  Change password:       Users → Edit

MOBILE APP — PRIMARY URL (HTTPS)
  https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html

MOBILE APP — FALLBACK URL (HTTP)
  http://100.69.188.68:8000/mobile/estimate.html

ENABLE HTTPS (run once on PC):
  tailscale serve --bg 8000

TAILSCALE AUTH KEY (for employee phones)
  Generated at: https://login.tailscale.com/admin/settings/keys
  Key: _______________________________________________

PC TAILSCALE IP:   100.69.188.68
PC TAILSCALE NAME: shadow-hunter-1809.tailcde656.ts.net

DAILY CHECKLIST
  □ Turn on PC
  □ Open God's Way Stock Manager app
  □ Tailscale connected on employee phones (green icon)
  □ Ready to sell

MANAGE LICENSE
  Gist: https://gist.github.com/shadow-hunter24/1fd75b1595996b2413cf3ff21552be43
  Client ID: godsway-nkawkaw
  Set active: false to lock, true to unlock
```

---

*God's Way Building & Plumbing Ltd — Stock Management System v0.1.0*
*Last updated: December 2026*
