<?php
declare(strict_types=1);

// Simple PDO connection helper. Usage: $pdo = get_pdo();
$cfgPath = __DIR__ . '/../config.php';
if (!file_exists($cfgPath)) {
    http_response_code(500);
    echo 'Missing config.php. Please create config.php with $DB_CONFIG.';
    exit;
}
require $cfgPath; // defines $DB_CONFIG

function ensure_sqlite_initialized(PDO $pdo, string $dbFile): void {
    // Create tables if they don't exist (SQLite DDL)
    // Note: SQLite supports FOREIGN KEYs but they need PRAGMA foreign_keys = ON
    $pdo->exec('PRAGMA foreign_keys = ON');

    // Products
    $pdo->exec('CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        sku TEXT NOT NULL UNIQUE,
        name TEXT NOT NULL,
        unit_price REAL NOT NULL DEFAULT 0.0,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');

    // Stock
    $pdo->exec('CREATE TABLE IF NOT EXISTS stock (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER NOT NULL UNIQUE,
        quantity INTEGER NOT NULL DEFAULT 0,
        initial_quantity INTEGER NOT NULL DEFAULT 0,
        total_received INTEGER NOT NULL DEFAULT 0,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY(product_id) REFERENCES products(id) ON UPDATE CASCADE ON DELETE RESTRICT
    )');

    // Add initial_quantity column if it doesn't exist (for existing databases)
    try {
        $pdo->exec('ALTER TABLE stock ADD COLUMN initial_quantity INTEGER NOT NULL DEFAULT 0');
    } catch (Exception $e) {
        // Column already exists, ignore
    }
    
    // Add total_received column if it doesn't exist (for restocking tracking)
    try {
        $pdo->exec('ALTER TABLE stock ADD COLUMN total_received INTEGER NOT NULL DEFAULT 0');
    } catch (Exception $e) {
        // Column already exists, ignore
    }
    
    // Update existing records where initial_quantity is 0
    $pdo->exec('UPDATE stock SET initial_quantity = quantity WHERE initial_quantity = 0');
    
    // Initialize total_received with initial_quantity for existing records
    $pdo->exec('UPDATE stock SET total_received = initial_quantity WHERE total_received = 0');

    // Receipts - Create with all columns
    $pdo->exec('CREATE TABLE IF NOT EXISTS receipts (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        invoice_number TEXT NOT NULL UNIQUE,
        customer_name TEXT,
        customer_phone TEXT,
        customer_address TEXT,
        dealer_name TEXT,
        company_name TEXT,
        company_location TEXT,
        subtotal REAL NOT NULL DEFAULT 0.0,
        total REAL NOT NULL DEFAULT 0.0,
        cash_received REAL DEFAULT NULL,
        change_amount REAL DEFAULT NULL,
        created_by INTEGER,
        created_by_username TEXT,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');

    // Add missing columns to existing receipts table if they don't exist
    try {
        $pdo->exec('ALTER TABLE receipts ADD COLUMN customer_phone TEXT');
    } catch (Exception $e) {
        // Column already exists, ignore
    }
    try {
        $pdo->exec('ALTER TABLE receipts ADD COLUMN customer_address TEXT');
    } catch (Exception $e) {
        // Column already exists, ignore
    }
    try {
        $pdo->exec('ALTER TABLE receipts ADD COLUMN cash_received REAL DEFAULT NULL');
    } catch (Exception $e) {
        // Column already exists, ignore
    }
    try {
        $pdo->exec('ALTER TABLE receipts ADD COLUMN change_amount REAL DEFAULT NULL');
    } catch (Exception $e) {
        // Column already exists, ignore
    }
    try {
        $pdo->exec('ALTER TABLE receipts ADD COLUMN created_by INTEGER');
    } catch (Exception $e) {
        // Column already exists, ignore
    }
    try {
        $pdo->exec('ALTER TABLE receipts ADD COLUMN created_by_username TEXT');
    } catch (Exception $e) {
        // Column already exists, ignore
    }

    // Receipt items - Create with all columns
    $pdo->exec('CREATE TABLE IF NOT EXISTS receipt_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        receipt_id INTEGER NOT NULL,
        product_id INTEGER,
        product_name TEXT,
        quantity INTEGER NOT NULL,
        unit_price REAL NOT NULL,
        total_price REAL NOT NULL,
        FOREIGN KEY(receipt_id) REFERENCES receipts(id) ON UPDATE CASCADE ON DELETE CASCADE,
        FOREIGN KEY(product_id) REFERENCES products(id) ON UPDATE CASCADE ON DELETE SET NULL
    )');

    // Add missing columns to existing receipt_items table if they don't exist
    try {
        $pdo->exec('ALTER TABLE receipt_items ADD COLUMN product_name TEXT');
    } catch (Exception $e) {
        // Column already exists, ignore
    }

    // Estimates (quotations) - created from a scanned/pasted list, no stock deduction
    // status values: 'draft' (default), 'printed' (sent to customer), 'sold' (converted to a receipt)
    $pdo->exec('CREATE TABLE IF NOT EXISTS estimates (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        estimate_number TEXT NOT NULL UNIQUE,
        customer_name TEXT,
        customer_phone TEXT,
        subtotal REAL NOT NULL DEFAULT 0.0,
        total REAL NOT NULL DEFAULT 0.0,
        status TEXT NOT NULL DEFAULT \'draft\',
        created_by INTEGER,
        created_by_username TEXT,
        source TEXT NOT NULL DEFAULT \'desktop\',
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');

    try {
        $pdo->exec('ALTER TABLE estimates ADD COLUMN receipt_id INTEGER DEFAULT NULL');
    } catch (Exception $e) {
        // Column already exists, ignore
    }

    $pdo->exec('CREATE TABLE IF NOT EXISTS estimate_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        estimate_id INTEGER NOT NULL,
        product_id INTEGER,
        product_name TEXT,
        quantity INTEGER NOT NULL DEFAULT 1,
        unit_price REAL NOT NULL DEFAULT 0.0,
        total_price REAL NOT NULL DEFAULT 0.0,
        note TEXT,
        FOREIGN KEY(estimate_id) REFERENCES estimates(id) ON UPDATE CASCADE ON DELETE CASCADE,
        FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL
    )');

    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_estimate_items_estimate_id ON estimate_items(estimate_id)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_estimates_created_at ON estimates(created_at)');

    // Settings — key/value store for company info and other configuration
    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (
        key   TEXT PRIMARY KEY,
        value TEXT NOT NULL DEFAULT \'\'
    )');

    // Seed default company settings (INSERT OR IGNORE so existing values are preserved)
    $defaults = [
        'company_name'     => "GOD'S WAY BUILDING & PLUMBING LTD.",
        'company_subtitle' => 'Dealers In: Plumbing Materials and Plumbing Services',
        'company_location' => 'Location: Nkawkaw Opposite Unity Oil, Savings & Loan Ltd.',
        'company_phone'    => 'TEL: 0246 227 979 / 0246 227 981',
        'company_email'    => '',
        'company_website'  => '',
    ];
    $ins = $pdo->prepare('INSERT OR IGNORE INTO settings (key, value) VALUES (?, ?)');
    foreach ($defaults as $k => $v) {
        $ins->execute([$k, $v]);
    }

    // Users
    $pdo->exec('CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        role TEXT NOT NULL DEFAULT \'user\',
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )');
}

function seed_admin_if_missing(PDO $pdo): void {
    // Create a default admin if none exists
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'");
    $count = (int)$stmt->fetchColumn();
    if ($count === 0) {
        $username = 'admin';
        $passwordHash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $role = 'admin';
        $ins = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
        $ins->execute([$username, $passwordHash, $role]);
    }
}

function ensure_deleted_product_placeholder(PDO $pdo): void {
    // Create a special "deleted product" placeholder with ID 0 if it doesn't exist
    // This placeholder is used to maintain referential integrity when products are force-deleted
    // It should never appear in normal product listings (filtered out by APIs)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE id = 0");
    $stmt->execute();
    $count = (int)$stmt->fetchColumn();
    
    if ($count === 0) {
        try {
            // Insert with explicit ID 0 for deleted products placeholder
            $pdo->exec("INSERT INTO products (id, sku, name, unit_price) VALUES (0, 'DELETED', '[DELETED PRODUCT]', 0.00)");
            // Also create stock entry for the deleted product placeholder
            $pdo->exec("INSERT INTO stock (product_id, quantity) VALUES (0, 0)");
        } catch (Exception $e) {
            // If ID 0 insertion fails, use a high negative number
            try {
                $pdo->exec("INSERT INTO products (sku, name, unit_price) VALUES ('DELETED-PLACEHOLDER', '[DELETED PRODUCT]', 0.00)");
                $lastId = $pdo->lastInsertId();
                $pdo->exec("INSERT INTO stock (product_id, quantity) VALUES ($lastId, 0)");
            } catch (Exception $e2) {
                // Placeholder creation failed, continue without it
                error_log("Could not create deleted product placeholder: " . $e2->getMessage());
            }
        }
    }
}

function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    global $DB_CONFIG;
    $driver = $DB_CONFIG['driver'] ?? 'mysql';

    if ($driver === 'sqlite') {
        $dbFile = $DB_CONFIG['sqlite_path'] ?? (__DIR__ . '/../data/stocktracker.sqlite');
        $dir = dirname($dbFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }
        $dsn = 'sqlite:' . $dbFile;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $pdo = new PDO($dsn, null, null, $options);
            ensure_sqlite_initialized($pdo, $dbFile);
            seed_admin_if_missing($pdo);
            ensure_deleted_product_placeholder($pdo);
        } catch (Throwable $e) {
            http_response_code(500);
            echo 'SQLite connection failed.';
            exit;
        }
        return $pdo;
    }

    // Fallback to MySQL (legacy mode)
    $host = $DB_CONFIG['host'] ?? '127.0.0.1';
    $db   = $DB_CONFIG['name'] ?? 'stocktracker';
    $user = $DB_CONFIG['user'] ?? 'root';
    $pass = $DB_CONFIG['pass'] ?? '';
    $charset = $DB_CONFIG['charset'] ?? 'utf8mb4';

    $dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (Throwable $e) {
        http_response_code(500);
        echo 'Database connection failed.';
        exit;
    }

    return $pdo;
}