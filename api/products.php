<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
header('Content-Type: application/json');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

$pdo = get_pdo();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['error' => 'unauthenticated']); exit; }

function json_input(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

try {
    if ($method === 'GET') {
        // Optional query params: q (search), page, pageSize, count
        $q = $_GET['q'] ?? '';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $pageSize = max(1, min(100, (int)($_GET['pageSize'] ?? 20)));
        $offset = ($page - 1) * $pageSize;

        // Return total count only
        if (isset($_GET['count'])) {
            if ($q !== '') {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE (name LIKE :q OR sku LIKE :q) AND id != 0 AND sku != 'DELETED'");
                $stmt->bindValue(':q', '%' . $q . '%');
                $stmt->execute();
            } else {
                $stmt = $pdo->query("SELECT COUNT(*) FROM products WHERE id != 0 AND sku != 'DELETED'");
            }
            echo json_encode(['count' => (int)$stmt->fetchColumn()]);
            exit;
        }

        // Return single product by ID
        if (isset($_GET['id'])) {
            $id = (int)$_GET['id'];
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND id != 0 AND sku != 'DELETED'");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            if (!$product) {
                http_response_code(404);
                echo json_encode(['error' => 'Product not found']);
                exit;
            }
            echo json_encode(['item' => $product]);
            exit;
        }

        if ($q !== '') {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE (name LIKE :q OR sku LIKE :q) AND id != 0 AND sku != 'DELETED' ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':q', '%' . $q . '%');
            $stmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id != 0 AND sku != 'DELETED' ORDER BY id DESC LIMIT :limit OFFSET :offset");
            $stmt->bindValue(':limit', $pageSize, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
        }
        echo json_encode(['items' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'POST') {
        $data = json_input();
        $sku = trim((string)($data['sku'] ?? ''));
        $name = trim((string)($data['name'] ?? ''));
        $unit_price = (float)($data['unit_price'] ?? 0);
        if ($sku === '' || $name === '') {
            http_response_code(400);
            echo json_encode(['error' => 'sku and name are required']);
            exit;
        }

        // Check for duplicate product name
        $nameCheckStmt = $pdo->prepare("SELECT id FROM products WHERE LOWER(name) = LOWER(?) AND id != 0 AND sku != 'DELETED'");
        $nameCheckStmt->execute([$name]);
        if ($nameCheckStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['error' => 'A product with this name already exists']);
            exit;
        }

        $pdo->beginTransaction();
        try {
            $ins = $pdo->prepare('INSERT INTO products (sku, name, unit_price) VALUES (?, ?, ?)');
            $ins->execute([$sku, $name, $unit_price]);
            $pid = (int)$pdo->lastInsertId();
            // Ensure stock row exists with initial_quantity set to 0
            $stk = $pdo->prepare('INSERT INTO stock (product_id, quantity, initial_quantity) VALUES (?, 0, 0)');
            $stk->execute([$pid]);
            $pdo->commit();
            echo json_encode(['id' => $pid]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Product create error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create product']);
        }
        exit;
    }

    if ($method === 'PUT') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) { 
            http_response_code(400); 
            echo json_encode(['error' => 'id is required']); 
            exit; 
        }
        
        $data = json_input();
        $name = trim((string)($data['name'] ?? ''));
        $unit_price = (float)($data['unit_price'] ?? 0);
        
        if ($name === '') {
            http_response_code(400);
            echo json_encode(['error' => 'name is required']);
            exit;
        }
        
        // Check for duplicate product name (excluding current product)
        $nameCheckStmt = $pdo->prepare("SELECT id FROM products WHERE LOWER(name) = LOWER(?) AND id != ? AND id != 0 AND sku != 'DELETED'");
        $nameCheckStmt->execute([$name, $id]);
        if ($nameCheckStmt->fetch()) {
            http_response_code(409);
            echo json_encode(['error' => 'A product with this name already exists']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare('UPDATE products SET name = ?, unit_price = ? WHERE id = ?');
            $stmt->execute([$name, $unit_price, $id]);
            echo json_encode(['updated' => $stmt->rowCount()]);
        } catch (Throwable $e) {
            error_log("Product update error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update product']);
        }
        exit;
    }

    if ($method === 'DELETE') {
        // Only admins can delete products
        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Only administrators can delete products']);
            exit;
        }

        // Delete ALL products at once
        if (isset($_GET['all']) && $_GET['all'] === 'true') {
            try {
                $pdo->beginTransaction();

                // Get or create deleted product placeholder
                $placeholderStmt = $pdo->prepare("SELECT id FROM products WHERE sku = 'DELETED' OR name = '[DELETED PRODUCT]'");
                $placeholderStmt->execute();
                $placeholder = $placeholderStmt->fetch();

                if (!$placeholder) {
                    $pdo->prepare('INSERT INTO products (sku, name, unit_price) VALUES (?, ?, ?)')->execute(['DELETED-' . time(), '[DELETED PRODUCT]', 0.00]);
                    $placeholderId = (int)$pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO stock (product_id, quantity) VALUES (?, 0)')->execute([$placeholderId]);
                } else {
                    $placeholderId = (int)$placeholder['id'];
                }

                // Preserve product names in receipt_items and point to placeholder
                $pdo->prepare('
                    UPDATE receipt_items 
                    SET product_name = COALESCE((SELECT name FROM products WHERE id = receipt_items.product_id), product_name),
                        product_id = ?
                    WHERE product_id IN (SELECT id FROM products WHERE id != 0 AND id != ? AND sku != \'DELETED\')
                ')->execute([$placeholderId, $placeholderId]);

                // Delete all stock rows
                $pdo->prepare("DELETE FROM stock WHERE product_id IN (SELECT id FROM products WHERE id != 0 AND id != ? AND sku != 'DELETED')")->execute([$placeholderId]);

                // Delete all products
                $stmt = $pdo->prepare("DELETE FROM products WHERE id != 0 AND id != ? AND sku != 'DELETED'");
                $stmt->execute([$placeholderId]);
                $deleted = $stmt->rowCount();

                $pdo->commit();
                echo json_encode(['deleted' => $deleted]);
            } catch (Throwable $e) {
                $pdo->rollBack();
                error_log("Delete-all products error: " . $e->getMessage());
                http_response_code(500);
                echo json_encode(['error' => 'Failed to delete all products']);
            }
            exit;
        }
        
        $id = (int)($_GET['id'] ?? 0);
        $force = isset($_GET['force']) && $_GET['force'] === 'true';
        
        if ($id <= 0) { 
            http_response_code(400); 
            echo json_encode(['error' => 'id is required']); 
            exit; 
        }
        
        try {
            $pdo->beginTransaction();
            
            // Get product info before deletion for historical records
            $productStmt = $pdo->prepare('SELECT name FROM products WHERE id = ?');
            $productStmt->execute([$id]);
            $product = $productStmt->fetch();
            
            if (!$product) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Product not found']);
                exit;
            }
            
            if (!$force) {
                // Normal delete - check if referenced in receipt_items
                $chk = $pdo->prepare('SELECT COUNT(*) FROM receipt_items WHERE product_id = ?');
                $chk->execute([$id]);
                if ((int)$chk->fetchColumn() > 0) {
                    $pdo->rollBack();
                    http_response_code(409);
                    echo json_encode(['error' => 'Product is referenced in receipts']);
                    exit;
                }
            } else {
                // Force delete - preserve product name in receipt_items and point to deleted product placeholder
                // First, ensure we have a deleted product placeholder
                $placeholderStmt = $pdo->prepare('SELECT id FROM products WHERE sku = ? OR name = ?');
                $placeholderStmt->execute(['DELETED', '[DELETED PRODUCT]']);
                $placeholder = $placeholderStmt->fetch();
                
                if (!$placeholder) {
                    // Create deleted product placeholder if it doesn't exist
                    $pdo->prepare('INSERT INTO products (sku, name, unit_price) VALUES (?, ?, ?)')->execute(['DELETED-' . time(), '[DELETED PRODUCT]', 0.00]);
                    $placeholderId = $pdo->lastInsertId();
                    $pdo->prepare('INSERT INTO stock (product_id, quantity) VALUES (?, 0)')->execute([$placeholderId]);
                } else {
                    $placeholderId = $placeholder['id'];
                }
                
                // Update receipt_items to preserve product name and point to placeholder
                $updateStmt = $pdo->prepare('UPDATE receipt_items SET product_name = ?, product_id = ? WHERE product_id = ?');
                $updateStmt->execute([$product['name'], $placeholderId, $id]);
            }
            
            // Delete stock row then product
            $pdo->prepare('DELETE FROM stock WHERE product_id = ?')->execute([$id]);
            $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
            $stmt->execute([$id]);
            
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Product not found']);
                exit;
            }
            
            $pdo->commit();
            echo json_encode(['deleted' => 1, 'force' => $force, 'product_name' => $product['name']]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Product delete error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete product']);
        }
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    error_log("Products API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unexpected server error']);
}