<?php
declare(strict_types=1);
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();
require __DIR__ . '/../src/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$pdo = get_pdo();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function json_input(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function generateSKUFromName(string $productName): string {
    if (!$productName) return '';
    
    // Convert to uppercase, remove special characters, take first 3 words
    $cleanName = preg_replace('/[^A-Z0-9\s]/', '', strtoupper($productName));
    $words = array_slice(explode(' ', $cleanName), 0, 3);
    $sku = implode('', array_map(fn($word) => substr($word, 0, 3), $words));
    
    // Add random suffix for uniqueness
    $suffix = strtoupper(substr(uniqid(), -5));
    return $sku . '-' . $suffix;
}

function generateUniqueSKU(string $productName, \PDO $pdo): string {
    $attempts = 0;
    do {
        $sku = generateSKUFromName($productName);
        $stmt = $pdo->prepare('SELECT id FROM products WHERE sku = ?');
        $stmt->execute([$sku]);
        $attempts++;
    } while ($stmt->fetch() && $attempts < 10);
    return $sku;
}

try {
    if ($method === 'POST') {
        $data = json_input();
        $products = $data['products'] ?? [];
        
        if (!is_array($products) || empty($products)) {
            http_response_code(400);
            echo json_encode(['error' => 'products array is required']);
            exit;
        }
        
        $results = [
            'success' => [],
            'errors' => [],
            'duplicates' => [],
            'total' => count($products)
        ];
        
        $pdo->beginTransaction();
        
        try {
            foreach ($products as $index => $product) {
                $name = trim((string)($product['name'] ?? ''));
                $price = (float)($product['price'] ?? 0);
                $quantity = (int)($product['quantity'] ?? 0);
                $sku = trim((string)($product['sku'] ?? ''));
                $action = trim((string)($product['action'] ?? 'add')); // add | update | skip
                $newName = trim((string)($product['new_name'] ?? ''));
                
                if ($name === '') {
                    $results['errors'][] = ['index' => $index + 1, 'name' => $name, 'error' => 'Product name is required'];
                    continue;
                }
                if ($price <= 0) {
                    $results['errors'][] = ['index' => $index + 1, 'name' => $name, 'error' => 'Price must be greater than 0'];
                    continue;
                }
                if ($quantity < 0) {
                    $results['errors'][] = ['index' => $index + 1, 'name' => $name, 'error' => 'Quantity cannot be negative'];
                    continue;
                }
                
                // Check if product name already exists
                $nameCheckStmt = $pdo->prepare("SELECT id FROM products WHERE LOWER(name) = LOWER(?) AND id != 0 AND sku != 'DELETED'");
                $nameCheckStmt->execute([$name]);
                $existing = $nameCheckStmt->fetch();
                
                if ($existing && $action === 'add') {
                    // Duplicate found - return it for user resolution
                    $results['duplicates'][] = [
                        'index' => $index + 1,
                        'name' => $name,
                        'price' => $price,
                        'quantity' => $quantity,
                        'existing_id' => $existing['id']
                    ];
                    continue;
                }
                
                if ($action === 'skip') {
                    continue;
                }
                
                if ($action === 'update' && $existing) {
                    // Update existing product price and stock
                    $pdo->prepare('UPDATE products SET unit_price = ? WHERE id = ?')->execute([$price, $existing['id']]);
                    if ($quantity > 0) {
                        $pdo->prepare('INSERT OR REPLACE INTO stock (product_id, quantity, initial_quantity, total_received) VALUES (?, ?, ?, ?)')->execute([$existing['id'], $quantity, $quantity, $quantity]);
                    }
                    $results['success'][] = ['index' => $index + 1, 'id' => $existing['id'], 'name' => $name, 'price' => $price, 'quantity' => $quantity, 'action' => 'updated'];
                    continue;
                }
                
                if ($action === 'rename') {
                    // Use new name provided by user
                    $name = $newName !== '' ? $newName : $name . ' (2)';
                    // Re-check new name isn't also a duplicate
                    $nameCheckStmt->execute([$name]);
                    if ($nameCheckStmt->fetch()) {
                        $results['errors'][] = ['index' => $index + 1, 'name' => $name, 'error' => 'Renamed product name also already exists'];
                        continue;
                    }
                }
                
                // Generate SKU if not provided
                if ($sku === '') {
                    $sku = generateUniqueSKU($name, $pdo);
                }
                
                try {
                    $checkStmt = $pdo->prepare('SELECT id FROM products WHERE sku = ?');
                    $checkStmt->execute([$sku]);
                    if ($checkStmt->fetch()) {
                        $sku = generateUniqueSKU($name, $pdo);
                    }
                    
                    $insertStmt = $pdo->prepare('INSERT INTO products (sku, name, unit_price) VALUES (?, ?, ?)');
                    $insertStmt->execute([$sku, $name, $price]);
                    $productId = (int)$pdo->lastInsertId();
                    
                    $stockStmt = $pdo->prepare('INSERT INTO stock (product_id, quantity, initial_quantity, total_received) VALUES (?, ?, ?, ?)');
                    $stockStmt->execute([$productId, $quantity, $quantity, $quantity]);
                    
                    $results['success'][] = ['index' => $index + 1, 'id' => $productId, 'name' => $name, 'sku' => $sku, 'price' => $price, 'quantity' => $quantity, 'action' => 'added'];
                } catch (Throwable $e) {
                    $results['errors'][] = ['index' => $index + 1, 'name' => $name, 'error' => 'Failed to create product'];
                    error_log("Bulk import product error: " . $e->getMessage());
                }
            }
            
            $pdo->commit();
            
            echo json_encode([
                'message' => 'Bulk import completed',
                'results' => $results
            ]);
            
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Bulk import failed: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Bulk import failed']);
        }
        
        exit;
    }
    
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    
} catch (Throwable $e) {
    error_log("Bulk import server error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
?>