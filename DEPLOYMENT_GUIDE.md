# Deployment Guide - God's Way Stock Manager

This guide covers building, packaging, and deploying the God's Way Stock Manager desktop application.

## 🏗️ Build Requirements

### Development Environment
- **Node.js**: Version 16 or higher
- **npm**: Version 8 or higher
- **Windows**: For building Windows executables
- **Git**: For version control

### Dependencies
```bash
cd desktop
npm install
```

## 📦 Building the Application

### Pre-build Checklist
Run the automated pre-build check:
```bash
cd desktop
node pre-build-check.js
```

This verifies:
- All required files exist
- PHP executable and extensions
- Database integrity
- API endpoints
- Asset files
- Package configuration

### Build Commands

#### Development Build
```bash
cd desktop
npm start
```

#### Production Builds
```bash
# Build installer only
npm run build-installer

# Build portable executable only
npm run build-portable

# Build both installer and portable
npm run build-all
```

### Build Outputs
All builds are created in `desktop/dist/`:
- `God's Way Stock Manager Setup 0.1.0.exe` - NSIS installer (~94MB)
- `God's Way Stock Manager-0.1.0-portable.exe` - Portable executable (~94MB)

## 🚀 Deployment Process

### 1. Prepare Build Environment
```bash
# Clone repository
git clone <repository-url>
cd StockTracker-DESKTOP

# Install dependencies
cd desktop
npm install

# Verify environment
node pre-build-check.js
```

### 2. Build Application
```bash
# Clean previous builds
rm -rf dist/

# Run full build
npm run build-all
```

### 3. Test Build
```bash
# Test the built application
node test-desktop-app.js
```

### 4. Package for Distribution
The installer includes:
- Application executable
- PHP runtime and extensions
- SQLite database
- All assets and dependencies
- Auto-updater (if configured)

## 📋 Distribution Checklist

### Before Distribution
- [ ] Run pre-build checks (32/32 passed)
- [ ] Test on clean Windows machine
- [ ] Verify all features work offline
- [ ] Test database operations
- [ ] Verify receipt printing
- [ ] Check user management
- [ ] Test bulk import functionality

### Files to Distribute
**Primary Distribution:**
- `God's Way Stock Manager Setup 0.1.0.exe` (Recommended)

**Alternative Distribution:**
- `God's Way Stock Manager-0.1.0-portable.exe` (No installation required)

**Support Files:**
- `Test-PHP.bat` (Diagnostic tool)
- `TROUBLESHOOTING-GUIDE.txt` (User support)
- `INSTALL-ON-CLIENT-MACHINE.txt` (Installation instructions)

## 🔧 Configuration

### Application Settings
Edit `desktop/package.json` for build configuration:

```json
{
  "build": {
    "appId": "com.godsway.stockmanager",
    "productName": "God's Way Stock Manager",
    "directories": {
      "output": "dist"
    },
    "files": [
      "main.js",
      "splash.html",
      "company-icon.ico",
      "../index.html",
      "../config.php",
      "../api/**/*",
      "../assets/**/*",
      "../data/**/*",
      "../sql/**/*",
      "../src/**/*",
      "../bulk_import_template.txt",
      "php/**/*"
    ],
    "win": {
      "target": [
        {
          "target": "nsis",
          "arch": ["x64"]
        },
        {
          "target": "portable",
          "arch": ["x64"]
        }
      ],
      "icon": "company-icon.ico"
    },
    "nsis": {
      "oneClick": false,
      "allowToChangeInstallationDirectory": true,
      "createDesktopShortcut": true,
      "createStartMenuShortcut": true
    }
  }
}
```

### PHP Configuration
The bundled PHP configuration (`desktop/php/php.ini`) includes:
- Relative extension paths
- Required extensions enabled
- Optimized settings for desktop use
- No hardcoded paths

## 🐛 Troubleshooting Build Issues

### Common Build Problems

#### Node.js Version Issues
```bash
# Check Node.js version
node --version

# Update if needed
npm install -g n
n stable
```

#### Missing Dependencies
```bash
# Clean install
rm -rf node_modules package-lock.json
npm install
```

#### Build Failures
```bash
# Clear Electron cache
npm run clean
npx electron-builder install-app-deps

# Rebuild
npm run build-all
```

#### PHP Bundle Issues
Ensure PHP files are correctly bundled:
- `desktop/php/php.exe` exists
- `desktop/php/ext/` contains required DLLs
- `desktop/php/php.ini` has relative paths

### Build Environment Issues

#### Windows Defender/Antivirus
- Add project folder to antivirus exclusions
- Temporarily disable real-time protection during build

#### Disk Space
- Ensure 2GB+ free space for build process
- Clean temporary files regularly

#### Permissions
- Run command prompt as Administrator if needed
- Ensure write permissions to project folder

## 📊 Build Metrics

### Typical Build Times
- **Development build**: 30-60 seconds
- **Production installer**: 2-5 minutes
- **Production portable**: 2-4 minutes
- **Full build (both)**: 4-8 minutes

### File Sizes
- **Source code**: ~50MB
- **Node modules**: ~200MB
- **Built installer**: ~94MB
- **Built portable**: ~94MB

## 🔄 Version Management

### Version Updates
1. Update version in `desktop/package.json`
2. Update version in documentation
3. Create git tag for release
4. Build and test new version
5. Update distribution files

### Release Process
1. **Development** → Test locally
2. **Staging** → Test on clean machine
3. **Production** → Distribute to users

## 📞 Support

### Build Support
If builds fail:
1. Check pre-build checklist output
2. Verify all dependencies installed
3. Check Node.js and npm versions
4. Review error logs in console
5. Test on different machine if needed

### Distribution Support
For deployment issues:
1. Test installer on target OS
2. Verify antivirus compatibility
3. Check system requirements
4. Provide diagnostic tools to users

---

**Note**: This deployment guide is specific to the Windows desktop version. For web deployment, different procedures apply.