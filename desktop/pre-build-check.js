/**
 * Pre-Build Checklist for Desktop App
 * Ensures everything is ready before building the executable
 */

const fs = require('fs');
const path = require('path');

console.log('🔍 Running pre-build checklist...\n');

let checksPassed = 0;
let checksTotal = 0;

function check(description, condition, fix = null) {
  checksTotal++;
  if (condition) {
    console.log(`✅ ${description}`);
    checksPassed++;
  } else {
    console.log(`❌ ${description}`);
    if (fix) {
      console.log(`   Fix: ${fix}`);
    }
  }
}

// 1. Check required files
console.log('📁 Checking required files...');
check('main.js exists', fs.existsSync(path.join(__dirname, 'main.js')));
check('package.json exists', fs.existsSync(path.join(__dirname, 'package.json')));
check('company-icon.ico exists', fs.existsSync(path.join(__dirname, 'company-icon.ico')));
check('index.html exists', fs.existsSync(path.join(__dirname, '..', 'index.html')));
check('config.php exists', fs.existsSync(path.join(__dirname, '..', 'config.php')));

// 2. Check PHP bundling
console.log('\n🐘 Checking PHP bundling...');
const phpExe = path.join(__dirname, 'php', 'php.exe');
check('PHP executable exists', fs.existsSync(phpExe));
check('PHP SQLite extension exists', fs.existsSync(path.join(__dirname, 'php', 'ext', 'php_pdo_sqlite.dll')));
check('PHP OpenSSL extension exists', fs.existsSync(path.join(__dirname, 'php', 'ext', 'php_openssl.dll')));

// 3. Check database
console.log('\n🗄️ Checking database...');
const dbPath = path.join(__dirname, '..', 'data', 'stocktracker.sqlite');
const dbExists = fs.existsSync(dbPath);
check('Database file exists', dbExists);
if (dbExists) {
  const dbStats = fs.statSync(dbPath);
  check('Database is not empty', dbStats.size > 0, 'Run the app once to initialize the database');
}

// 4. Check API endpoints
console.log('\n🔌 Checking API endpoints...');
const apiDir = path.join(__dirname, '..', 'api');
check('API directory exists', fs.existsSync(apiDir));
check('products.php exists', fs.existsSync(path.join(apiDir, 'products.php')));
check('receipts.php exists', fs.existsSync(path.join(apiDir, 'receipts.php')));
check('login.php exists', fs.existsSync(path.join(apiDir, 'login.php')));

// 5. Check assets
console.log('\n🎨 Checking assets...');
const assetsDir = path.join(__dirname, '..', 'assets');
check('Assets directory exists', fs.existsSync(assetsDir));
check('Bootstrap CSS exists', fs.existsSync(path.join(assetsDir, 'css', 'bootstrap.min.css')));
check('Bootstrap JS exists', fs.existsSync(path.join(assetsDir, 'js', 'bootstrap.bundle.min.js')));
check('Company logo exists', fs.existsSync(path.join(assetsDir, 'logo.jpeg')));

// 6. Check package.json configuration
console.log('\n📦 Checking package.json configuration...');
try {
  const packageJson = JSON.parse(fs.readFileSync(path.join(__dirname, 'package.json'), 'utf8'));
  check('Build configuration exists', packageJson.build !== undefined);
  check('Windows target configured', packageJson.build?.win !== undefined);
  check('NSIS installer configured', packageJson.build?.nsis !== undefined);
  check('App ID configured', packageJson.build?.appId !== undefined);
  check('Product name configured', packageJson.build?.productName !== undefined);
} catch (error) {
  check('package.json is valid JSON', false, 'Fix JSON syntax errors');
}

// 7. Check node_modules
console.log('\n📚 Checking dependencies...');
check('node_modules exists', fs.existsSync(path.join(__dirname, 'node_modules')));
check('Electron installed', fs.existsSync(path.join(__dirname, 'node_modules', 'electron')));
check('Electron Builder installed', fs.existsSync(path.join(__dirname, 'node_modules', 'electron-builder')));

// 8. Check desktop app features
console.log('\n🖥️ Checking desktop app features...');
try {
  const indexHtml = fs.readFileSync(path.join(__dirname, '..', 'index.html'), 'utf8');
  check('Desktop app detection code present', indexHtml.includes('isDesktopApp'));
  check('Desktop keyboard shortcuts present', indexHtml.includes('keydown'));
  check('Desktop print optimizations present', indexHtml.includes('Desktop app optimized printing'));
  check('Desktop styling present', indexHtml.includes('desktop-app'));
} catch (error) {
  check('index.html readable', false, 'Check file permissions');
}

// 9. Check config.php settings
console.log('\n⚙️ Checking configuration...');
try {
  const configPhp = fs.readFileSync(path.join(__dirname, '..', 'config.php'), 'utf8');
  check('SQLite driver configured', configPhp.includes("'driver' => 'sqlite'"));
  check('Environment variable support', configPhp.includes('STOCKTRACKER_DB_PATH'));
} catch (error) {
  check('config.php readable', false, 'Check file permissions');
}

// Summary
console.log('\n📊 Pre-build checklist summary:');
console.log(`✅ Passed: ${checksPassed}/${checksTotal} checks`);

if (checksPassed === checksTotal) {
  console.log('\n🎉 All checks passed! Ready to build the desktop app.');
  console.log('\nNext steps:');
  console.log('1. npm run build-installer  (for installer)');
  console.log('2. npm run build-portable   (for portable exe)');
  console.log('3. npm run build-all        (for both)');
  process.exit(0);
} else {
  console.log(`\n⚠️  ${checksTotal - checksPassed} checks failed. Please fix the issues above before building.`);
  process.exit(1);
}