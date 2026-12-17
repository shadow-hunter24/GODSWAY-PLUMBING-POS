# God's Way Stock Manager — Setup & Installation Guide

**God's Way Building & Plumbing Ltd**
Nkawkaw — TEL: 0246 227 979 / 0246 227 981

---

## Table of Contents

1. [Install the Desktop App](#1-install-the-desktop-app)
2. [First Login](#2-first-login)
3. [Add Employee Accounts](#3-add-employee-accounts)
4. [Install Tailscale on the PC](#4-install-tailscale-on-the-pc)
5. [Generate an Auth Key for Employees](#5-generate-an-auth-key-for-employees)
6. [Connect Employee Phones](#6-connect-employee-phones)
7. [Access the Mobile App](#7-access-the-mobile-app)
8. [Add Mobile App to Home Screen](#8-add-mobile-app-to-home-screen)
9. [Daily Startup](#9-daily-startup)
10. [Troubleshooting](#10-troubleshooting)

---

## 1. Install the Desktop App

Two versions are available in the `desktop\dist\` folder:

| File | When to use |
|---|---|
| `God's Way Stock Manager Setup 0.1.0.exe` | Standard install — creates desktop & Start Menu shortcuts |
| `God's Way Stock Manager-0.1.0-portable.exe` | No install needed — run directly from any folder or USB |

**To install:**

1. Double-click `God's Way Stock Manager Setup 0.1.0.exe`
2. Click **Next** through the installer steps
3. Click **Install**
4. Once complete, a shortcut appears on the desktop — double-click it to launch

> **Note:** Windows may show a SmartScreen warning ("Windows protected your PC"). Click **More info** → **Run anyway**. This is normal for apps that are not from the Microsoft Store.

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

Tailscale creates a private network between the PC and employee phones so they can reach the system from anywhere — even on mobile data.

1. Go to **https://tailscale.com/download/windows**
2. Download and run the Windows installer
3. Click **Sign up** and create a free Tailscale account (use your business email)
4. After signing in, Tailscale connects automatically — you will see a Tailscale icon in the system tray (bottom-right of the taskbar)
5. Click the tray icon — note your **machine IP address** (looks like `100.xx.xx.xx`) — this is your PC's Tailscale address

> The PC's Tailscale IP stays the same as long as you use the same account. Write it down.

---

## 5. Generate an Auth Key for Employees

An auth key lets employees connect their phones to your Tailscale network without needing your account password.

1. Go to **https://login.tailscale.com/admin/settings/keys**
2. Click **Generate auth key**
3. Set the following options:
   - ✅ **Reusable** — all employees use the same key
   - ✅ **No expiry** (or set a long expiry like 1 year) — so it doesn't stop working
   - **Ephemeral: OFF** — devices stay registered permanently
   - **Tags** — leave empty
4. Click **Generate key**
5. **Copy the key** — it looks like `tskey-auth-kxxxxxxxxxxxxxxx-xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx`

> ⚠️ This key is shown only once. Save it somewhere safe (e.g. a note on your phone or a printed slip).

---

## 6. Connect Employee Phones

Each employee does this once on their phone:

### Android

1. Go to the **Play Store** and search for **Tailscale** — install it (it's free)
2. Open Tailscale
3. Tap **Sign in**
4. Tap **Sign in with auth key** (at the bottom of the screen)
5. Paste the auth key you generated in Step 5
6. Tap **Connect**
7. Accept the VPN permission prompt — tap **OK**
8. Tailscale is now connected (green icon in the notification bar)

### iPhone

1. Go to the **App Store** and search for **Tailscale** — install it
2. Open Tailscale
3. Tap **Sign in**
4. Tap **Use auth key**
5. Paste the auth key
6. Tap **Continue**
7. Accept the VPN permission — tap **Allow**
8. Tailscale is now connected

> Employees do **not** need a Tailscale account. The auth key is all they need.

---

## 7. Access the Mobile App

Once Tailscale is connected on the phone and the desktop app is running on the PC:

1. Open **Chrome** (Android) or **Safari** (iPhone) on the phone
2. Go to:

```
http://100.xx.xx.xx:8000/mobile/estimate.html
```

> Replace `100.xx.xx.xx` with your actual PC Tailscale IP from Step 4.

3. Log in with the employee's username and password (created in Step 3)
4. The app opens with two tabs — **Estimate** and **Sale**

> **Bookmark this URL** in the browser so employees don't have to type it every time.

---

## 8. Add Mobile App to Home Screen

This makes the app open like a native app — full screen, no browser bar, just like installing from the Play Store.

### Android (Chrome)

1. Open the app URL in Chrome
2. Tap the **⋮ menu** (three dots, top right)
3. Tap **Add to Home screen**
4. Tap **Add**
5. The **GW Stock** icon appears on the home screen

### iPhone (Safari)

1. Open the app URL in Safari
2. Tap the **Share button** (box with arrow, bottom of screen)
3. Tap **Add to Home Screen**
4. Tap **Add**
5. The **GW Stock** icon appears on the home screen

> From now on, employees tap the icon to open the app — no need to type the URL.

### Enable the Android install prompt (HTTPS — one-time setup on the PC)

Chrome on Android only shows the full app install (icon, full screen, no browser bar) when the page is served over **HTTPS**. The plain `http://100.xx.xx.xx:8000/...` address still works for browsing, but the install prompt needs HTTPS. Tailscale provides it with one command. Run this **once** on the PC:

```powershell
tailscale serve --bg 8000
```

This automatically creates `https://shadow-hunter-1809.tailcde656.ts.net → http://127.0.0.1:8000` with a trusted Let's Encrypt certificate, and it persists across reboots. After running it, the mobile URL for PWA install becomes:

```
https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html
```

Use that HTTPS URL in Chrome when doing the "Add to Home screen" steps above. On iPhone (Safari), install works over HTTP as well, but the HTTPS address also works there.

---

## 9. Daily Startup

For the mobile app to work, the desktop app must be running on the PC. Follow this routine every morning:

1. **Turn on the shop PC**
2. **Double-click the God's Way Stock Manager icon** on the desktop — wait for it to load fully
3. Employees can now open the mobile app on their phones as long as:
   - Tailscale is connected on their phone (check the green Tailscale icon in the notification bar)
   - The desktop app is running on the PC

> At the end of the day, you can close the desktop app. The mobile app will stop working until it is opened again.

---

## 10. Troubleshooting

### Mobile app shows "Cannot connect" or won't load

- Check that the **desktop app is running** on the PC
- Check that **Tailscale is connected** on the phone (green icon in notification bar — not just installed)
- Make sure both the PC and phone are on the **same Tailscale account** (or using the auth key from the same account)
- Try opening the URL in the browser manually: `http://100.xx.xx.xx:8000/mobile/estimate.html`

### "Invalid username or password" on the phone

- Double-check the username and password — usernames are case-sensitive
- Ask the admin to reset the password from the desktop app (Users section)

### Desktop app doesn't start / blank screen

- Wait 10–15 seconds for PHP to start in the background
- If it stays blank, close and reopen the app
- Check that XAMPP is not already running on port 8000 (it conflicts) — close XAMPP before opening the stock manager

### Tailscale disconnects on the phone

- Tailscale may disconnect when the phone has been idle for a long time — tap the Tailscale icon and reconnect
- On Android, go to Tailscale Settings → enable **Run in background** to keep it always connected
- On iPhone, Tailscale reconnects automatically when you open the app

### Can't find the Tailscale IP

- Open Tailscale on the PC (system tray icon) — your IP is shown at the top
- Or go to **https://login.tailscale.com/admin/machines** — your PC is listed there with its IP

### Auth key expired or stopped working

- Go to **https://login.tailscale.com/admin/settings/keys**
- Generate a new key and distribute it to employees
- Employees repeat Step 6 with the new key

---

## Quick Reference Card

Print this and keep it at the counter.

```
DESKTOP APP
  Default admin login:   admin / Admin@123
  Change password at:    Users → Edit

MOBILE APP URL
  http://[PC Tailscale IP]:8000/mobile/estimate.html

MOBILE APP URL (HTTPS — for Add to Home screen install)
  https://shadow-hunter-1809.tailcde656.ts.net/mobile/estimate.html
  (enabled once on the PC with: tailscale serve --bg 8000)

TAILSCALE AUTH KEY (for employee phones)
  Generated at: https://login.tailscale.com/admin/settings/keys
  Key: _______________________________________________

PC TAILSCALE IP
  _______________________________________________

DAILY CHECKLIST
  □ Turn on PC
  □ Open God's Way Stock Manager app
  □ Tailscale connected on employee phones (green icon)
  □ Ready to sell
```

---

*God's Way Building & Plumbing Ltd — Stock Management System v0.1.0*
