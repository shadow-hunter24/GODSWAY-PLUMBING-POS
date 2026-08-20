/**
 * Desktop App Functionality Test Script
 * Run this to verify all desktop app features are working correctly
 */

const { app, BrowserWindow } = require('electron');
const path = require('path');
const fs = require('fs');

let testWindow = null;
let testResults = [];

function log(message, type = 'info') {
  const timestamp = new Date().toISOString();
  const logMessage = `[${timestamp}] [${type.toUpperCase()}] ${message}`;
  console.log(logMessage);
  testResults.push({ timestamp, type, message });
}

function runDesktopTests() {
  log('Starting desktop app functionality tests...');
  
  // Test 1: Check if all required files exist
  testFileStructure();
  
  // Test 2: Check PHP bundling
  testPhpBundling();
  
  // Test 3: Check database
  testDatabase();
  
  // Test 4: Create test window
  createTestWindow();
}

function testFileStructure() {
  log('Testing file structure...');
  
  const requiredFiles = [
    'main.js',
    'package.json',
    'company-icon.ico',
    '../index.html',
    '../config.php',
    '../api/products.php',
    '../api/receipts.php',
    '../src/db.php',
    'php/php.exe'
  ];
  
  let allFilesExist = true;
  
  requiredFiles.forEach(file => {
    const filePath = path.join(__dirname, file);
    if (fs.existsSync(filePath)) {
      log(`✓ Found: ${file}`, 'success');
    } else {
      log(`✗ Missing: ${file}`, 'error');
      allFilesExist = false;
    }
  });
  
  if (allFilesExist) {
    log('File structure test: PASSED', 'success');
  } else {
    log('File structure test: FAILED', 'error');
  }
}

function testPhpBundling() {
  log('Testing PHP bundling...');
  
  const phpExe = path.join(__dirname, 'php', 'php.exe');
  const phpIni = path.join(__dirname, 'php', 'php.ini');
  
  if (fs.existsSync(phpExe)) {
    log('✓ PHP executable found', 'success');
    
    // Check PHP extensions
    const requiredExtensions = [
      'php_pdo_sqlite.dll',
      'php_sqlite3.dll',
      'php_openssl.dll',
      'php_curl.dll'
    ];
    
    const extDir = path.join(__dirname, 'php', 'ext');
    let allExtensionsExist = true;
    
    requiredExtensions.forEach(ext => {
      const extPath = path.join(extDir, ext);
      if (fs.existsSync(extPath)) {
        log(`✓ Found extension: ${ext}`, 'success');
      } else {
        log(`✗ Missing extension: ${ext}`, 'error');
        allExtensionsExist = false;
      }
    });
    
    if (allExtensionsExist) {
      log('PHP bundling test: PASSED', 'success');
    } else {
      log('PHP bundling test: FAILED - Missing extensions', 'error');
    }
  } else {
    log('✗ PHP executable not found', 'error');
    log('PHP bundling test: FAILED', 'error');
  }
}

function testDatabase() {
  log('Testing database...');
  
  const dbPath = path.join(__dirname, '..', 'data', 'stocktracker.sqlite');
  
  if (fs.existsSync(dbPath)) {
    log('✓ Database file found', 'success');
    
    // Check database size
    const stats = fs.statSync(dbPath);
    log(`Database size: ${(stats.size / 1024).toFixed(2)} KB`, 'info');
    
    if (stats.size > 0) {
      log('Database test: PASSED', 'success');
    } else {
      log('Database test: FAILED - Empty database', 'error');
    }
  } else {
    log('✗ Database file not found', 'error');
    log('Database test: FAILED', 'error');
  }
}

function createTestWindow() {
  log('Creating test window...');
  
  testWindow = new BrowserWindow({
    width: 800,
    height: 600,
    show: false,
    title: 'Desktop App Test Window',
    webPreferences: {
      nodeIntegration: false,
      contextIsolation: true,
      webSecurity: false
    }
  });
  
  // Test loading the app
  testWindow.loadURL('http://127.0.0.1:8000/');
  
  testWindow.webContents.on('did-finish-load', () => {
    log('✓ Test window loaded successfully', 'success');
    
    // Test desktop app detection
    testWindow.webContents.executeJavaScript(`
      window.navigator.userAgent.includes('Electron')
    `).then(isElectron => {
      if (isElectron) {
        log('✓ Desktop app detection working', 'success');
      } else {
        log('✗ Desktop app detection failed', 'error');
      }
      
      // Run final tests
      runFinalTests();
    });
  });
  
  testWindow.webContents.on('did-fail-load', (event, errorCode, errorDescription) => {
    log(`✗ Test window failed to load: ${errorDescription}`, 'error');
    log('Window test: FAILED', 'error');
    generateTestReport();
  });
}

function runFinalTests() {
  log('Running final functionality tests...');
  
  // Test JavaScript execution
  testWindow.webContents.executeJavaScript(`
    // Test if main functions exist
    const tests = {
      apiCall: typeof apiCall === 'function',
      loadProducts: typeof loadProducts === 'function',
      loadReceiptProducts: typeof loadReceiptProducts === 'function',
      addReceiptItem: typeof addReceiptItem === 'function',
      isDesktopApp: typeof isDesktopApp !== 'undefined'
    };
    
    return tests;
  `).then(tests => {
    Object.entries(tests).forEach(([testName, passed]) => {
      if (passed) {
        log(`✓ ${testName} function available`, 'success');
      } else {
        log(`✗ ${testName} function missing`, 'error');
      }
    });
    
    log('Desktop app functionality tests completed', 'info');
    generateTestReport();
  }).catch(error => {
    log(`✗ JavaScript execution test failed: ${error.message}`, 'error');
    generateTestReport();
  });
}

function generateTestReport() {
  log('Generating test report...');
  
  const report = {
    timestamp: new Date().toISOString(),
    totalTests: testResults.length,
    passed: testResults.filter(r => r.type === 'success').length,
    failed: testResults.filter(r => r.type === 'error').length,
    results: testResults
  };
  
  const reportPath = path.join(__dirname, 'test-report.json');
  fs.writeFileSync(reportPath, JSON.stringify(report, null, 2));
  
  log(`Test report saved to: ${reportPath}`, 'info');
  log(`Tests completed: ${report.passed} passed, ${report.failed} failed`, 'info');
  
  if (testWindow) {
    testWindow.close();
  }
  
  // Exit with appropriate code
  process.exit(report.failed > 0 ? 1 : 0);
}

// Run tests when app is ready
app.whenReady().then(() => {
  runDesktopTests();
});

app.on('window-all-closed', () => {
  app.quit();
});