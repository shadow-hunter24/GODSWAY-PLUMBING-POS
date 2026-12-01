<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
header('Content-Type: application/json');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

$pdo = get_pdo();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function json_input(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'unauthenticated']);
    exit;
}

try {
    if ($method === 'GET') {
        // Get stock quantities joined to product catalog (exclude deleted product placeholder)
        $stmt = $pdo->query("SELECT p.id, p.sku, p.name, p.unit_price, COALESCE(s.quantity, 0) as quantity, COALESCE(s.initial_quantity, 0) as initial_quantity, COALESCE(s.total_received, 0) as total_received FROM products p LEFT JOIN stock s ON s.product_id = p.id WHERE p.id != 0 AND p.sku != 'DELETED' ORDER BY p.id DESC");
        echo json_encode(['items' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'PUT') {
        // Update stock for a product
        $id = (int)($_GET['product_id'] ?? 0);
        if ($id <= 0) { http_response_code(400); echo json_encode(['error' => 'product_id is required']); exit; }
        $data = json_input();
        $quantity = (int)($data['quantity'] ?? 0);
        $initial_quantity = isset($data['initial_quantity']) ? (int)$data['initial_quantity'] : null;
        $total_received = isset($data['total_received']) ? (int)$data['total_received'] : null;
        
        // If all three values provided (for restocking), update all
        if ($initial_quantity !== null && $total_received !== null) {
            $stmt = $pdo->prepare('INSERT OR REPLACE INTO stock (product_id, quantity, initial_quantity, total_received) VALUES (?, ?, ?, ?)');
            $stmt->execute([$id, $quantity, $initial_quantity, $total_received]);
        }
        // If initial_quantity is provided, update both quantity and initial_quantity
        else if ($initial_quantity !== null) {
            $stmt = $pdo->prepare('INSERT OR REPLACE INTO stock (product_id, quantity, initial_quantity, total_received) VALUES (?, ?, ?, ?)');
            $stmt->execute([$id, $quantity, $initial_quantity, $initial_quantity]);
        } 
        // Otherwise just update quantity
        else {
            $stmt = $pdo->prepare('INSERT OR REPLACE INTO stock (product_id, quantity) VALUES (?, ?)');
            $stmt->execute([$id, $quantity]);
        }
        
        echo json_encode(['updated' => $stmt->rowCount()]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Unexpected server error']);
}