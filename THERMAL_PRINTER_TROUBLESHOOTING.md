# Thermal Printer Troubleshooting Guide

# Thermal Printer Troubleshooting Guide

## 🚀 Quick Fix Checklist (Desktop App)

Before diving into detailed troubleshooting, try these quick fixes:

1. ✅ **Preview Check**: Windows print dialog should show receipt preview (not "No preview available")
2. ✅ **Single Click**: Click "Print Receipt" only once, wait for Windows print dialog
3. ✅ **Thermal Paper**: Scratch paper with fingernail - should leave black mark
4. ✅ **Paper Direction**: Thermal coating faces the print head (usually rolls from top)
5. ✅ **Printer Selection**: Select correct thermal printer in Windows print dialog
6. ✅ **Print Density**: Set to maximum in printer properties (Control Panel → Printers)
7. ✅ **Paper Size**: Set to 80mm in both app and printer settings
8. ✅ **Clear Queue**: Control Panel → Printers → Right-click → "See what's printing" → Cancel all

**IMPORTANT**: If Windows print dialog shows "No preview available", the receipt won't print. This has been fixed - restart the app if you still see this issue.

---

## 🖨️ Common Issues: Multiple Prints & Blank Paper

### **Issue 1: Printer Prints 2-3 Copies**
**Cause**: Multiple print commands or rapid clicking
**Solutions Implemented**:
1. ✅ **Print Lock**: App prevents duplicate prints using `window.isPrinting` flag
2. ✅ **New Window Method**: Each print opens a fresh window that auto-closes
3. ✅ **Auto-Reset**: Print flag resets after 5 seconds

**User Actions**:
1. **Single Click**: Click "Print Receipt" button only once
2. **Wait for Window**: A new window will open automatically
3. **Auto Print**: Print dialog opens automatically after 1 second
4. **Auto Close**: Window closes automatically after printing
5. **Clear Queue**: If duplicates occur, clear print queue in Control Panel → Printers

### **Issue 2: Blank Paper Prints**
**Cause**: Complex modal CSS preventing Windows print preview from rendering
**Root Cause Identified**: Windows print dialog showing "No preview available" when printing from modal

**Solution Implemented**:
✅ **New Window Approach**: Receipt now opens in a separate window for printing (same method as test thermal printer)
- Opens clean window with only receipt content
- No Bootstrap modal interference
- Windows print dialog shows proper preview
- Automatically closes after printing

**How It Works Now**:
1. Click "Print Receipt" → Opens new window with receipt
2. Window automatically triggers print dialog after 1 second
3. Windows print dialog shows receipt preview
4. Print to thermal printer
5. Window closes automatically after 2 seconds

**User Actions**:
1. **Check Preview**: Windows print dialog should now show receipt preview
2. **Allow Popups**: Ensure popups are allowed for the desktop app
3. **Check Paper**: Use thermal paper (scratch test - should leave black mark)
4. **Paper Direction**: Load paper with thermal coating facing print head
5. **Printer Settings**: Set print density/darkness to maximum

## 🖨️ Common Issue: Blank Thermal Prints

If your thermal printer is connected but prints blank receipts, follow these troubleshooting steps:

### 1. **Verify Printer Setup**
- ✅ **Correct Driver**: Install the specific driver for your thermal printer model
- ✅ **Paper Type**: Use thermal paper (not regular paper)
- ✅ **Paper Size**: Set to 80mm width in printer properties
- ✅ **Default Printer**: Set thermal printer as default or select it when printing

### 2. **Check Paper and Hardware**
- ✅ **Thermal Paper**: Ensure you're using thermal paper (test by scratching with fingernail - should leave black mark)
- ✅ **Paper Direction**: Load paper with thermal side facing the print head
- ✅ **Paper Roll**: Ensure paper is loaded correctly and not jammed
- ✅ **Print Head**: Clean the thermal print head with isopropyl alcohol

### 3. **Browser Print Settings**
- ✅ **Print Backgrounds**: Enable "Print backgrounds and images" in browser print dialog
- ✅ **Color Mode**: Set to "Black and white" or "Grayscale"
- ✅ **Paper Size**: Select "Custom" and set to 80mm width
- ✅ **Margins**: Set all margins to 0mm

### 4. **Application Settings Test**
1. Go to **Settings** in the app
2. Click **"Test Thermal Printer"** button
3. Check if test receipt prints correctly
4. If test works but regular receipts don't, there may be a CSS issue

### 5. **Windows Printer Settings (Desktop App)**

**IMPORTANT**: The desktop app uses the Windows print dialog, not browser print settings.

#### Windows Print Dialog Settings:
1. When print dialog opens, select your thermal printer from the dropdown
2. Click **"More settings"** or **"Preferences"**
3. **Paper size**: Select "80mm" or "Receipt" (if available)
4. **Orientation**: Portrait
5. **Color**: Black and white
6. **Quality**: Draft or Fast (for thermal printers)
7. **Margins**: Set to "None" or "Minimum"

#### Printer Properties (One-time Setup):
1. **Control Panel** → **Devices and Printers**
2. Right-click your thermal printer → **Printer Properties**
3. **General** tab → **Preferences** button:
   - Paper size: 80mm width (or 3.15 inches)
   - Paper type: Receipt or Continuous
   - Print quality: Draft
4. **Advanced** tab:
   - Print Processor: Select "RAW" (for direct thermal printing)
   - Paper size: 80mm x continuous
5. **Device Settings** tab:
   - Form to Tray Assignment: Set to 80mm paper
   - Print Density: Maximum (for darker prints)
   - Print Speed: Medium or Slow (for better quality)

#### Thermal Printer Specific Settings:
- ✅ **Temperature/Density**: Increase to maximum for darker text
- ✅ **Speed**: Reduce speed for better print quality
- ✅ **Paper Type**: Set to "Thermal" or "Receipt"
- ✅ **Darkness**: Set to highest level

### 6. **Test Different Print Methods**

#### Method 1: Direct Browser Print
1. Open receipt in app
2. Press **Ctrl+P**
3. Select thermal printer
4. Check "Print backgrounds"
5. Print

#### Method 2: Use Test Function
1. Go to **Settings**
2. Click **"Test Thermal Printer"**
3. This uses optimized thermal print CSS

#### Method 3: Print to PDF First
1. Print receipt to PDF
2. Open PDF in Adobe Reader
3. Print PDF to thermal printer
4. This bypasses browser CSS issues

### 7. **Common Thermal Printer Models**

#### **Epson TM Series (TM-T20, TM-T82, etc.)**
- Driver: Download from Epson website
- Settings: 80mm paper, ESC/POS mode
- Test: Use Epson utilities to test

#### **Star Micronics (TSP100, TSP650, etc.)**
- Driver: Download Star Micronics driver
- Settings: 80mm paper, Star mode
- Test: Use Star utilities

#### **Citizen CT-S Series**
- Driver: Download Citizen driver
- Settings: 80mm paper, ESC/POS compatible
- Test: Use Citizen utilities

#### **Generic POS Printers**
- Driver: Try "Generic/Text Only" driver
- Settings: 80mm custom paper size
- Test: Print plain text first

### 8. **Advanced Troubleshooting**

#### Check Print Spooler
1. **Windows + R** → type `services.msc`
2. Find **"Print Spooler"** service
3. Right-click → **Restart**

#### Clear Print Queue
1. **Control Panel** → **Devices and Printers**
2. Double-click thermal printer
3. **Printer** menu → **Cancel All Documents**

#### Test with Notepad
1. Open **Notepad**
2. Type some text
3. **File** → **Print**
4. Select thermal printer
5. If this doesn't work, it's a driver/hardware issue

### 9. **CSS Print Optimization**

The desktop app includes enhanced thermal printer CSS optimized for Windows print dialog:

```css
@media print {
  /* 80mm thermal paper setup */
  @page {
    margin: 0 !important;
    size: 80mm auto !important;
  }
  
  /* Force black text on white background */
  .receipt-print,
  .receipt-print * {
    color: #000000 !important;
    background: white !important;
    font-family: 'Courier New', monospace !important;
    font-weight: bold !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
  
  /* Optimized sizing for thermal printers */
  .receipt-print {
    width: 80mm !important;
    padding: 2mm !important;
    font-size: 11px !important;
    line-height: 1.2 !important;
  }
}
```

**Key Features**:
- Pure black text (#000000) for maximum thermal printer visibility
- White background for proper contrast
- Bold font weight for darker thermal prints
- 80mm paper width with auto height
- Courier New monospace font for consistent character width

### 10. **Emergency Workarounds**

#### Workaround 1: Screenshot Method
1. Take screenshot of receipt
2. Print screenshot as image
3. Crop to receipt area

#### Workaround 2: Copy to Word
1. Copy receipt text
2. Paste into Microsoft Word
3. Format for 80mm width
4. Print from Word

#### Workaround 3: Use Different Browser
- Try Chrome, Firefox, or Edge
- Some browsers handle thermal printing better

### 11. **Prevention Tips**
- ✅ **Regular Cleaning**: Clean print head monthly
- ✅ **Quality Paper**: Use high-quality thermal paper
- ✅ **Proper Storage**: Store thermal paper away from heat/light
- ✅ **Driver Updates**: Keep printer drivers updated
- ✅ **Test Regularly**: Use the test function weekly

### 12. **When to Contact Support**
Contact technical support if:
- Test function prints blank
- All troubleshooting steps completed
- Hardware tests fail
- Multiple browsers don't work

### 13. **Diagnostic Information to Collect**
When reporting issues, include:
- Thermal printer model and manufacturer
- Windows version
- Browser type and version
- Error messages (if any)
- Results of test function
- Whether plain text prints work

---

**Remember**: Thermal printers are sensitive to CSS styling. The app includes optimized thermal printer CSS, but some printers may need specific adjustments.