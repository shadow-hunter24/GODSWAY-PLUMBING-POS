const { app, BrowserWindow, Menu, powerSaveBlocker } = require('electron');
const path = require('path');
const fs = require('fs');
const http = require('http');
const https = require('https');
const { spawn } = require('child_process');

let phpServer = null;
let httpsProxy = null;
let mainWindow = null;
let splashWindow = null;
let serverUrl = 'http://127.0.0.1:8000/';
let isServerStarting = false;
let windowCreated = false;
let powerSaveBlockerId = null;

function createSplashWindow() {
  splashWindow = new BrowserWindow({
    width: 400,
    height: 500,
    frame: false,
    alwaysOnTop: true,
    transparent: true,
    webPreferences: {
      nodeIntegration: false,
      contextIsolation: true
    }
  });

  splashWindow.loadFile(path.join(__dirname, 'splash.html'));
  
  splashWindow.on('closed', () => {
    splashWindow = null;
  });
  
  // Auto-close splash after 8 seconds as fallback
  setTimeout(() => {
    if (splashWindow && !splashWindow.isDestroyed()) {
      splashWindow.close();
    }
  }, 8000);
}

function closeSplash() {
  if (splashWindow && !splashWindow.isDestroyed()) {
    splashWindow.close();
  }
}

function startPhpServer() {
  if (isServerStarting) {
    console.log('Server startup already in progress, skipping...');
    return;
  }
  
  isServerStarting = true;
  
  const isDev = !app.isPackaged;
  const appDir = isDev ? path.resolve(__dirname, '..') : path.join(process.resourcesPath, 'app');

  console.log('App directory:', appDir);
  console.log('Is development:', isDev);

  // Verify app directory exists and has required files
  if (!fs.existsSync(appDir)) {
    console.error('App directory does not exist:', appDir);
    isServerStarting = false;
    return;
  }

  const indexPath = path.join(appDir, 'index.html');
  if (!fs.existsSync(indexPath)) {
    console.error('index.html not found in app directory:', indexPath);
    isServerStarting = false;
    return;
  }

  // DB path: Use the main project database for desktop executable
  // In development, use the project's data folder
  // In production (packaged), copy database to a writable location but use project data as source
  const projectDbPath = path.join(appDir, 'data', 'stocktracker.sqlite');
  let dbPath;
  
  if (isDev) {
    // Development: use project database directly
    dbPath = projectDbPath;
  } else {
    // Production: copy project database to writable location on first run only
    // (never overwrite existing user data, so updates/reinstalls preserve it)
    const userDbPath = path.join(app.getPath('userData'), 'stocktracker.sqlite');
    
    if (!fs.existsSync(userDbPath) && fs.existsSync(projectDbPath)) {
      
      console.log('Copying project database to user data directory...');
      try {
        // Ensure user data directory exists
        const userDataDir = path.dirname(userDbPath);
        if (!fs.existsSync(userDataDir)) {
          fs.mkdirSync(userDataDir, { recursive: true });
        }
        
        // Copy database
        fs.copyFileSync(projectDbPath, userDbPath);
        console.log('Database copied successfully');
      } catch (error) {
        console.error('Failed to copy database:', error);
        // Fallback to project database if copy fails
        dbPath = projectDbPath;
      }
    }
    
    dbPath = dbPath || userDbPath;
  }
  
  const env = { ...process.env, STOCKTRACKER_DB_PATH: dbPath };

  console.log('Database path:', dbPath);

  // Use bundled PHP for standalone executable
  let phpExe;
  
  if (isDev) {
    // Development: try XAMPP first, then system PHP
    if (process.platform === 'win32') {
      const xamppPhp = 'C:\\xampp\\php\\php.exe';
      phpExe = fs.existsSync(xamppPhp) ? xamppPhp : 'php';
    } else {
      phpExe = 'php';
    }
  } else {
    // Production: use bundled PHP
    phpExe = process.platform === 'win32'
      ? path.join(process.resourcesPath, 'php', 'php.exe')
      : path.join(process.resourcesPath, 'php', 'php');
  }

  console.log('Using PHP executable:', phpExe);
  console.log('PHP executable exists:', fs.existsSync(phpExe));

  // Test PHP executable before proceeding (only in development)
  if (isDev) {
    const testPhp = spawn(phpExe, ['--version'], { stdio: 'pipe' });
    testPhp.on('error', (error) => {
      console.error('PHP executable test failed:', error);
      const { dialog } = require('electron');
      dialog.showErrorBox('PHP Error', 'PHP is not available. Please install PHP or check your PATH.');
      isServerStarting = false;
      app.quit();
      return;
    });

    testPhp.on('close', (code) => {
      if (code !== 0) {
        console.error('PHP test failed with code:', code);
        const { dialog } = require('electron');
        dialog.showErrorBox('PHP Error', 'PHP test failed. Please check your PHP installation.');
        isServerStarting = false;
        app.quit();
        return;
      }
      console.log('PHP test successful, proceeding with server startup...');
      actuallyStartServer();
    });
  } else {
    // Production: skip PHP test and proceed directly
    console.log('Production mode: skipping PHP test, using bundled PHP...');
    actuallyStartServer();
  }

  function actuallyStartServer() {

  try {
    console.log('Starting PHP server with command:', phpExe, '-S', '0.0.0.0:8000');
    console.log('Working directory:', appDir);
    
    // In production, verify PHP can load extensions before starting server
    if (!isDev) {
      const phpDir = path.dirname(phpExe);
      const phpIniPath = path.join(phpDir, 'php.ini');
      console.log('PHP directory:', phpDir);
      console.log('PHP ini path:', phpIniPath);
      console.log('PHP ini exists:', fs.existsSync(phpIniPath));
      
      // Check if ext directory exists
      const extDir = path.join(phpDir, 'ext');
      console.log('Extension directory:', extDir);
      console.log('Extension directory exists:', fs.existsSync(extDir));
      
      if (fs.existsSync(extDir)) {
        const extFiles = fs.readdirSync(extDir);
        console.log('Extension files found:', extFiles.length);
        console.log('Sample extensions:', extFiles.slice(0, 5).join(', '));
      }
      
      // Test PHP with ini file explicitly
      console.log('Testing PHP configuration...');
      const testPhpConfig = spawn(phpExe, ['-c', phpIniPath, '-m'], { stdio: 'pipe' });
      
      testPhpConfig.stdout.on('data', (data) => {
        console.log('[PHP modules]', data.toString());
      });
      
      testPhpConfig.stderr.on('data', (data) => {
        console.error('[PHP config error]', data.toString());
      });
    }

    // PHP_CLI_SERVER_WORKERS forks N worker processes so concurrent requests
    // from multiple users (staff on mobile, desktop) are handled in parallel.
    // Forking is not supported on Windows, so we only set this on other platforms.
    const serverEnv = { ...env };
    if (process.platform !== 'win32') {
      serverEnv.PHP_CLI_SERVER_WORKERS = '8';
    }

    phpServer = spawn(phpExe, ['-S', '0.0.0.0:8000'], { 
      cwd: appDir, 
      env: serverEnv,
      stdio: ['pipe', 'pipe', 'pipe']
    });

    phpServer.stdout.on('data', (data) => {
      console.log('[PHP stdout]', data.toString());
    });

    phpServer.stderr.on('data', (data) => {
      const message = data.toString();
      console.log('[PHP stderr]', message);
      
      // Check for server ready message and create window only once
      if (message.includes('Development Server') && message.includes('started') && !windowCreated) {
        console.log('PHP server startup detected, creating window...');
        windowCreated = true;
        // Start HTTPS proxy for PWA install support
        const sslDir = isDev
          ? path.join(__dirname, 'ssl')
          : path.join(process.resourcesPath, 'ssl');
        console.log('SSL directory:', sslDir);
        startHttpsProxy(sslDir);
        // Give the server a moment to fully initialize
        setTimeout(() => {
          createWindow();
        }, 1500);
      }
    });

    phpServer.on('error', (error) => {
      console.error('PHP server error:', error);
      isServerStarting = false;
      // Show error dialog instead of infinite restart loop
      const { dialog } = require('electron');
      dialog.showErrorBox('Server Error', 'PHP server failed to start: ' + error.message);
      app.quit();
    });

    phpServer.on('close', (code) => {
      console.log('PHP server closed with code:', code);
      if (code !== null && code !== 0 && code !== 15) { // 15 is SIGTERM (normal shutdown)
        console.log('PHP server crashed, attempting restart...');
        isServerStarting = false;
        windowCreated = false;
        setTimeout(() => startPhpServer(), 2000);
      }
    });

    // Fallback: if window not created after 10 seconds, try anyway
    setTimeout(() => {
      if (!windowCreated) {
        console.log('Fallback: Creating window after timeout...');
        windowCreated = true;
        createWindow();
      }
      isServerStarting = false;
    }, 10000);

  } catch (error) {
    console.error('Failed to start PHP server:', error);
    const { dialog } = require('electron');
    dialog.showErrorBox('Startup Error', 'Failed to start PHP server: ' + error.message);
    app.quit();
  }
  } // End of actuallyStartServer function
}

function stopPhpServer() {
  if (phpServer) {
    phpServer.kill();
    phpServer = null;
  }
  if (httpsProxy) {
    httpsProxy.close();
    httpsProxy = null;
  }
}

// HTTPS reverse proxy — forwards all requests from :8443 (HTTPS) to :8000 (PHP HTTP)
// This lets mobile devices install the PWA (requires HTTPS) while PHP serves HTTP internally.
function startHttpsProxy(sslDir) {
  // Prefer Tailscale-issued cert (trusted by browsers) over self-signed fallback
  const tailscaleCert = path.join(process.env.USERPROFILE || process.env.HOME || '', 'tailscale.crt');
  const tailscaleKey  = path.join(process.env.USERPROFILE || process.env.HOME || '', 'tailscale.key');
  const selfCert = path.join(sslDir, 'server.crt');
  const selfKey  = path.join(sslDir, 'server.key');

  let certPath, keyPath;
  if (fs.existsSync(tailscaleCert) && fs.existsSync(tailscaleKey)) {
    certPath = tailscaleCert;
    keyPath  = tailscaleKey;
    console.log('HTTPS proxy: using Tailscale cert:', tailscaleCert);
  } else if (fs.existsSync(selfCert) && fs.existsSync(selfKey)) {
    certPath = selfCert;
    keyPath  = selfKey;
    console.log('HTTPS proxy: using self-signed cert (fallback):', selfCert);
  } else {
    console.log('No SSL cert found — HTTPS proxy not started. PWA install will not work.');
    return;
  }

  const options = {
    cert: fs.readFileSync(certPath),
    key:  fs.readFileSync(keyPath),
  };
  httpsProxy = https.createServer(options, (req, res) => {
    const proxyReq = http.request({
      hostname: '127.0.0.1',
      port: 8000,
      path: req.url,
      method: req.method,
      headers: { ...req.headers, host: '127.0.0.1:8000' },
    }, (proxyRes) => {
      res.writeHead(proxyRes.statusCode, proxyRes.headers);
      proxyRes.pipe(res);
    });
    proxyReq.on('error', (e) => {
      res.writeHead(502);
      res.end('PHP server not ready: ' + e.message);
    });
    req.pipe(proxyReq);
  });
  httpsProxy.listen(8443, '0.0.0.0', () => {
    console.log('HTTPS proxy started on 0.0.0.0:8443 → http://127.0.0.1:8000');
  });
  httpsProxy.on('error', (e) => {
    console.error('HTTPS proxy error:', e.message);
  });
}

function createWindow() {
  if (mainWindow) {
    console.log('Window already exists, focusing existing window...');
    mainWindow.focus();
    return;
  }

  mainWindow = new BrowserWindow({
    width: 1200,
    height: 800,
    show: false, // Don't show until ready
    title: "God's Way Building & Plumbing Ltd - Stock Management System",
    icon: path.join(__dirname, 'company-icon.ico'), // Use company icon
    webPreferences: { 
      nodeIntegration: false, 
      contextIsolation: true,
      backgroundThrottling: false, // Prevent throttling when window is in background
      disableBlinkFeatures: 'Auxclick', // Prevent some focus issues
      enableBlinkFeatures: 'FocuslessSpatialNavigation' // Improve focus handling
    }
  });

  // Prevent the app from being throttled
  mainWindow.webContents.setBackgroundThrottling(false);
  
  // Prevent system from going to sleep or throttling
  if (powerSaveBlockerId === null) {
    powerSaveBlockerId = powerSaveBlocker.start('prevent-app-suspension');
    console.log('Power save blocker started:', powerSaveBlockerId);
  }

  // Load URL with cache-busting parameter only on first load
  const urlWithCacheBuster = `${serverUrl}?t=${Date.now()}`;
  console.log('Loading URL:', urlWithCacheBuster);
  mainWindow.loadURL(urlWithCacheBuster);
  
  mainWindow.webContents.on('did-finish-load', () => {
    console.log('Window loaded successfully');
    closeSplash(); // Close splash when main window is ready
    mainWindow.show();
    mainWindow.focus(); // Ensure window has focus
  });

  mainWindow.webContents.on('did-fail-load', (event, errorCode, errorDescription) => {
    console.error('Failed to load:', errorCode, errorDescription);
    // Only retry if it's a connection error and server might be starting
    if (errorCode === -102 && !windowCreated) { // ERR_CONNECTION_REFUSED
      setTimeout(() => {
        console.log('Retrying page load...');
        if (mainWindow && !mainWindow.isDestroyed()) {
          const retryUrl = `${serverUrl}?retry=${Date.now()}`;
          mainWindow.loadURL(retryUrl);
        }
      }, 2000);
    }
  });

  mainWindow.webContents.on('console-message', (event, level, message, line, sourceId) => {
    console.log('Console:', message);
  });

  // Add keyboard shortcut for refresh (Ctrl+R or F5)
  mainWindow.webContents.on('before-input-event', (event, input) => {
    if ((input.control && input.key.toLowerCase() === 'r') || input.key === 'F5') {
      console.log('Refresh requested, reloading...');
      event.preventDefault();
      const refreshUrl = `${serverUrl}?refresh=${Date.now()}`;
      mainWindow.loadURL(refreshUrl);
    }
  });

  // Ensure window maintains focus and input capability
  mainWindow.on('focus', () => {
    console.log('Window focused');
  });

  mainWindow.on('blur', () => {
    console.log('Window blurred');
  });

  mainWindow.on('closed', () => {
    stopPhpServer();
    
    // Stop power save blocker
    if (powerSaveBlockerId !== null && powerSaveBlocker.isStarted(powerSaveBlockerId)) {
      powerSaveBlocker.stop(powerSaveBlockerId);
      console.log('Power save blocker stopped');
      powerSaveBlockerId = null;
    }
    
    mainWindow = null;
    windowCreated = false;
  });

  // Open DevTools in development
  if (!app.isPackaged) {
    mainWindow.webContents.openDevTools();
  }
}

app.whenReady().then(() => {
  console.log('Electron app ready, showing splash screen...');
  
  // Show splash screen first
  createSplashWindow();
  
  // Create application menu with refresh option
  const template = [
    {
      label: 'File',
      submenu: [
        {
          label: 'Refresh',
          accelerator: 'CmdOrCtrl+R',
          click: () => {
            if (mainWindow && !mainWindow.isDestroyed()) {
              console.log('Menu refresh requested, reloading...');
              const refreshUrl = `${serverUrl}?menu_refresh=${Date.now()}`;
              mainWindow.loadURL(refreshUrl);
            }
          }
        },
        {
          label: 'Force Reload',
          accelerator: 'CmdOrCtrl+Shift+R',
          click: () => {
            if (mainWindow && !mainWindow.isDestroyed()) {
              console.log('Force reload requested...');
              mainWindow.webContents.reloadIgnoringCache();
            }
          }
        },
        { type: 'separator' },
        {
          label: 'Quit',
          accelerator: process.platform === 'darwin' ? 'Cmd+Q' : 'Ctrl+Q',
          click: () => {
            app.quit();
          }
        }
      ]
    },
    {
      label: 'View',
      submenu: [
        { role: 'reload' },
        { role: 'forceReload' },
        { role: 'toggleDevTools' },
        { type: 'separator' },
        { role: 'resetZoom' },
        { role: 'zoomIn' },
        { role: 'zoomOut' },
        { type: 'separator' },
        { role: 'togglefullscreen' }
      ]
    }
  ];

  const menu = Menu.buildFromTemplate(template);
  Menu.setApplicationMenu(menu);
  
  // Start PHP server after showing splash
  setTimeout(() => {
    startPhpServer();
  }, 1000);

  app.on('activate', () => {
    if (BrowserWindow.getAllWindows().length === 0 && !isServerStarting) {
      if (phpServer) {
        // Server is running but no window, just create window
        if (!windowCreated) {
          windowCreated = true;
          createWindow();
        }
      } else {
        // No server running, start everything
        startPhpServer();
      }
    }
  });
});

app.on('window-all-closed', () => {
  if (process.platform !== 'darwin') {
    stopPhpServer();
    isServerStarting = false;
    windowCreated = false;
    app.quit();
  }
});