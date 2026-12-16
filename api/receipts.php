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
    if ($method === 'POST') {
        $data = json_input();
        // Expected payload: { invoice_number, customer_name, customer_phone, customer_address, company_name, company_location, cash_received, change_amount, items: [{product_id, quantity, unit_price}] }
        $invoice_number = trim((string)($data['invoice_number'] ?? ''));
        $customer_name = trim((string)($data['customer_name'] ?? ''));
        $customer_phone = trim((string)($data['customer_phone'] ?? ''));
        $customer_address = trim((string)($data['customer_address'] ?? ''));
        $dealer_name = trim((string)($data['dealer_name'] ?? ''));
        $company_name = trim((string)($data['company_name'] ?? ''));
        $company_location = trim((string)($data['company_location'] ?? ''));
        $cash_received = isset($data['cash_received']) ? (float)$data['cash_received'] : null;
        $change_amount = isset($data['change_amount']) ? (float)$data['change_amount'] : null;
        $items = $data['items'] ?? [];
        if ($invoice_number === '' || !is_array($items) || count($items) === 0) {
            http_response_code(400);
            echo json_encode(['error' => 'invoice_number and items are required']);
            exit;
        }

        // Calculate totals and validate stock
        $subtotal = 0.0;
        foreach ($items as $idx => $it) {
            $pid = (int)($it['product_id'] ?? 0);
            $qty = (int)($it['quantity'] ?? 0);
            $price = (float)($it['unit_price'] ?? 0);
            if ($pid <= 0 || $qty <= 0) {
                http_response_code(400);
                echo json_encode(['error' => "Invalid item at index {$idx}"]); exit;
            }
            $subtotal += $qty * $price;
            // Check available stock
            $st = $pdo->prepare('SELECT s.quantity, p.name FROM stock s JOIN products p ON p.id = s.product_id WHERE s.product_id = ?');
            $st->execute([$pid]);
            $row = $st->fetch();
            $available = (int)(($row['quantity']) ?? 0);
            $productName = $row ? (string)$row['name'] : "Product #$pid";
            if ($available < $qty) {
                http_response_code(409);
                echo json_encode([
                    'error' => "Insufficient stock for \"{$productName}\" — only {$available} available, you requested {$qty}.",
                    'product_id' => $pid,
                    'product_name' => $productName,
                    'available' => $available,
                    'requested' => $qty
                ]);
                exit;
            }
        }
        $total = $subtotal; // Placeholder; add taxes/discounts if needed

        try {
            $pdo->beginTransaction();
            // Create receipt
            $insR = $pdo->prepare('INSERT INTO receipts (invoice_number, customer_name, customer_phone, customer_address, dealer_name, company_name, company_location, subtotal, total, cash_received, change_amount, created_by, created_by_username) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insR->execute([$invoice_number, $customer_name, $customer_phone, $customer_address, $dealer_name, $company_name, $company_location, $subtotal, $total, $cash_received, $change_amount, $_SESSION['user_id'], $_SESSION['username']]);
            $rid = (int)$pdo->lastInsertId();

            // Insert items and deduct stock
            $insI = $pdo->prepare('INSERT INTO receipt_items (receipt_id, product_id, product_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)');
            $updS = $pdo->prepare('UPDATE stock SET quantity = quantity - ? WHERE product_id = ?');
            $getProductName = $pdo->prepare('SELECT name FROM products WHERE id = ?');
            
            foreach ($items as $it) {
                $pid = (int)$it['product_id'];
                $qty = (int)$it['quantity'];
                $price = (float)$it['unit_price'];
                
                // Get product name for storage
                $getProductName->execute([$pid]);
                $productName = $getProductName->fetchColumn();
                
                $insI->execute([$rid, $pid, $productName, $qty, $price, $qty * $price]);
                $updS->execute([$qty, $pid]);
            }

            $pdo->commit();
            echo json_encode(['id' => $rid, 'receipt_id' => $rid]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Receipt creation error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create receipt']);
        }
        exit;
    }

    if ($method === 'GET') {
        // Check if requesting a specific receipt by ID
        $receiptId = (int)($_GET['id'] ?? 0);
        
        if ($receiptId > 0) {
            // Get specific receipt with items
            $stmt = $pdo->prepare('SELECT * FROM receipts WHERE id = ?');
            $stmt->execute([$receiptId]);
            $receipt = $stmt->fetch();
            
            if (!$receipt) {
                http_response_code(404);
                echo json_encode(['error' => 'Receipt not found']);
                exit;
            }
            
            // Get receipt items with product names (handle deleted products)
            $itemsStmt = $pdo->prepare('
                SELECT ri.*, 
                       COALESCE(ri.product_name, p.name, \'Deleted Product\') as product_name,
                       COALESCE(p.sku, \'N/A\') as sku 
                FROM receipt_items ri 
                LEFT JOIN products p ON ri.product_id = p.id 
                WHERE ri.receipt_id = ?
            ');
            $itemsStmt->execute([$receiptId]);
            $receipt['items'] = $itemsStmt->fetchAll();
            
            echo json_encode($receipt);
            exit;
        }
        
        // List receipts with optional search
        $q = $_GET['q'] ?? '';
        
        // Filter receipts based on user role
        $userRole = $_SESSION['role'] ?? 'user';
        $userId = $_SESSION['user_id'];
        
        if ($userRole === 'admin') {
            // Admin sees all receipts
            if ($q !== '') {
                $stmt = $pdo->prepare('SELECT * FROM receipts WHERE invoice_number LIKE :q OR customer_name LIKE :q ORDER BY id DESC LIMIT 100');
                $stmt->bindValue(':q', '%' . $q . '%');
                $stmt->execute();
            } else {
                $stmt = $pdo->query('SELECT * FROM receipts ORDER BY id DESC LIMIT 100');
            }
        } else {
            // Regular users see only their own receipts
            if ($q !== '') {
                $stmt = $pdo->prepare('SELECT * FROM receipts WHERE created_by = ? AND (invoice_number LIKE :q OR customer_name LIKE :q) ORDER BY id DESC LIMIT 100');
                $stmt->bindValue(':q', '%' . $q . '%');
                $stmt->execute([$userId]);
            } else {
                $stmt = $pdo->prepare('SELECT * FROM receipts WHERE created_by = ? ORDER BY id DESC LIMIT 100');
                $stmt->execute([$userId]);
            }
        }
        $receipts = $stmt->fetchAll();
        echo json_encode(['items' => $receipts]);
        exit;
    }

    if ($method === 'DELETE') {
        // Only admins can delete receipts
        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Only administrators can delete receipts']);
            exit;
        }
        
        $receiptId = (int)($_GET['id'] ?? 0);
        if ($receiptId <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Receipt ID is required']);
            exit;
        }
        
        try {
            $pdo->beginTransaction();

            // Fetch receipt items BEFORE deleting so we can restock
            $items = $pdo->prepare('SELECT product_id, quantity FROM receipt_items WHERE receipt_id = ?');
            $items->execute([$receiptId]);
            $itemRows = $items->fetchAll();

            // Restock each product — reverse the deduction made at sale time
            $restock = $pdo->prepare('UPDATE stock SET quantity = quantity + ? WHERE product_id = ?');
            foreach ($itemRows as $item) {
                if ((int)$item['product_id'] > 0) {
                    $restock->execute([(int)$item['quantity'], (int)$item['product_id']]);
                }
            }

            // Delete receipt items (foreign key)
            $pdo->prepare('DELETE FROM receipt_items WHERE receipt_id = ?')->execute([$receiptId]);

            // Delete the receipt
            $stmt = $pdo->prepare('DELETE FROM receipts WHERE id = ?');
            $stmt->execute([$receiptId]);

            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Receipt not found']);
                exit;
            }

            $pdo->commit();
            echo json_encode(['deleted' => true, 'message' => 'Receipt deleted and stock restocked successfully']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Receipt delete error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete receipt']);
        }
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Unexpected server error']);
}