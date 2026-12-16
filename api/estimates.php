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

// Fetch candidate products visible for matching (placeholder/deleted rows filtered out).
function matchable_products(PDO $pdo): array {
    $stmt = $pdo->query('SELECT id, sku, name, unit_price FROM products WHERE id != 0 AND sku != \'DELETED\'');
    return $stmt->fetchAll();
}

// Best fuzzy match for a single line of pasted text against the product list.
// Returns up to $limit ranked candidates so the caller can present a choice.
// Order: exact SKU (confidence 100), full-name LIKE, longest-token fallback; ranked with similar_text.
function find_product_matches(string $line, array $products, int $limit = 5): array {
    $line = trim($line);
    if ($line === '') return [];
    $lower = mb_strtolower($line, 'UTF-8');

    // (a) exact SKU match — return immediately as the only candidate at 100%
    foreach ($products as $p) {
        if (mb_strtolower((string)$p['sku'], 'UTF-8') === $lower) {
            return [['product' => $p, 'confidence' => 100]];
        }
    }

    $candidates = [];

    // (b) whole-line name LIKE
    foreach ($products as $p) {
        if (stripos((string)$p['name'], $line) !== false) {
            $candidates[] = $p;
        }
    }

    // (c) longest alphabetic token fallback
    if (count($candidates) === 0) {
        $tokens = preg_split('/[^[:alpha:]]+/u', $line, -1, PREG_SPLIT_NO_EMPTY);
        if ($tokens) {
            usort($tokens, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
            $token = $tokens[0];
            if (mb_strlen($token) >= 3) {
                foreach ($products as $p) {
                    if (stripos((string)$p['name'], $token) !== false) {
                        $candidates[] = $p;
                    }
                }
            }
        }
    }

    if (count($candidates) === 0) return [];

    // Rank all candidates with similar_text, deduplicate by id
    $scored = [];
    $seen = [];
    foreach ($candidates as $p) {
        $id = (int)$p['id'];
        if (isset($seen[$id])) continue;
        $seen[$id] = true;
        $pct = 0;
        similar_text($lower, mb_strtolower((string)$p['name'], 'UTF-8'), $pct);
        $scored[] = ['product' => $p, 'confidence' => (int)round($pct)];
    }
    usort($scored, fn($a, $b) => $b['confidence'] <=> $a['confidence']);
    return array_slice($scored, 0, $limit);
}

try {
    if ($method === 'POST') {
        $data = json_input();
        $action = (string)($data['action'] ?? '');

        // ---- Parse a pasted list into per-line product matches ----
        if ($action === 'parse') {
            $text = (string)($data['text'] ?? '');
            $products = matchable_products($pdo);
            $lines = [];
            $rawLines = preg_split('/\r\n|\r|\n/', $text);
            foreach ($rawLines as $rawLine) {
                $rawLine = trim($rawLine);
                if ($rawLine === '') continue;
                $line = $rawLine;
                $qty = 1;
                // leading quantity: "2 x ...", "3 pcs ...", "10 ..."
                if (preg_match('/^(\d+)\s*(?:x|X|pcs?\.?|pieces?)?\s+(.+)$/u', $line, $m)) {
                    $q = (int)$m[1];
                    if ($q > 0 && $q <= 9999) { $qty = $q; $line = trim($m[2]); }
                } else {
                    // hyphen or equals: "product name - 5" or "product name = 5"
                    if (preg_match('/^(.+?)\s+[-=]\s*(\d+)$/', $line, $mhe)) {
                        $q = (int)$mhe[2];
                        if ($q > 0 && $q <= 9999) { $qty = $q; $line = trim($mhe[1]); }
                    } else {
                        // trailing "x 3"
                        if (preg_match('/^(.+?)\s+[xX]\s*(\d+)$/u', $line, $m2)) {
                            $q = (int)$m2[2];
                            if ($q > 0 && $q <= 9999) { $qty = $q; $line = trim($m2[1]); }
                        }
                    }
                }
                $found = find_product_matches($line, $products);
                if (count($found) > 0) {
                    $best = $found[0];
                    $p = $best['product'];
                    $candidates = array_map(fn($c) => [
                        'id'         => (int)$c['product']['id'],
                        'name'       => (string)$c['product']['name'],
                        'sku'        => (string)$c['product']['sku'],
                        'unit_price' => (float)$c['product']['unit_price'],
                        'confidence' => $c['confidence'],
                    ], $found);
                    $lines[] = [
                        'raw'        => $rawLine,
                        'qty'        => $qty,
                        'match'      => $candidates[0],       // best match, pre-selected
                        'candidates' => $candidates,          // full ranked list for dropdown
                        'confidence' => $best['confidence'],
                    ];
                } else {
                    $lines[] = ['raw' => $rawLine, 'qty' => $qty, 'match' => null, 'candidates' => [], 'confidence' => 0];
                }
            }
            echo json_encode(['success' => true, 'lines' => $lines]);
            exit;
        }

        // ---- Create an estimate ----
        $customer_name = trim((string)($data['customer_name'] ?? ''));
        $customer_phone = trim((string)($data['customer_phone'] ?? ''));
        $source = (($data['source'] ?? '') === 'mobile') ? 'mobile' : 'desktop';
        $items = $data['items'] ?? [];
        if ($customer_name === '' || !is_array($items) || count($items) === 0) {
            http_response_code(400);
            echo json_encode(['error' => 'customer_name and items are required']);
            exit;
        }

        $subtotal = 0.0;
        $clean = [];
        foreach ($items as $idx => $it) {
            if (!is_array($it)) {
                http_response_code(400);
                echo json_encode(['error' => "Invalid item at index {$idx}"]);
                exit;
            }
            $pid = isset($it['product_id']) ? (int)$it['product_id'] : 0;
            $qty = (int)($it['quantity'] ?? 0);
            $price = (float)($it['unit_price'] ?? 0);
            if ($qty <= 0 || $price < 0) {
                http_response_code(400);
                echo json_encode(['error' => "Invalid item at index {$idx}"]);
                exit;
            }
            $pname = trim((string)($it['product_name'] ?? ''));
            $note = trim((string)($it['note'] ?? ''));
            $rawText = trim((string)($it['raw_text'] ?? ''));
            if ($pid <= 0 && $note === '') $note = ($pname !== '' ? $pname : $rawText);
            if ($pid <= 0 && $pname === '') $pname = ($rawText !== '' ? $rawText : 'Item');
            $clean[] = [
                'product_id' => $pid > 0 ? $pid : null,
                'product_name' => $pname,
                'quantity' => $qty,
                'unit_price' => $price,
                'note' => $note,
            ];
            $subtotal += $qty * $price;
        }
        $total = $subtotal;

        try {
            $pdo->beginTransaction();
            $getProductName = $pdo->prepare('SELECT name FROM products WHERE id = ? AND id != 0 AND sku != \'DELETED\'');

            // estimate_number is derived from the new row's own AUTOINCREMENT id, so numbers
            // are never reused even after earlier estimates were deleted.
            $ins = $pdo->prepare('INSERT INTO estimates (estimate_number, customer_name, customer_phone, subtotal, total, status, created_by, created_by_username, source) VALUES (?, ?, ?, ?, ?, \'draft\', ?, ?, ?)');
            $placeholder = 'EST-TMP-' . bin2hex(random_bytes(8));
            $ins->execute([$placeholder, $customer_name, $customer_phone, $subtotal, $total, $_SESSION['user_id'], $_SESSION['username'] ?? '', $source]);
            $estimateId = (int)$pdo->lastInsertId();
            $estimateNumber = sprintf('EST-%04d', $estimateId);
            $pdo->prepare('UPDATE estimates SET estimate_number = ? WHERE id = ?')->execute([$estimateNumber, $estimateId]);

            $insI = $pdo->prepare('INSERT INTO estimate_items (estimate_id, product_id, product_name, quantity, unit_price, total_price, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($clean as $c) {
                $pname = $c['product_name'];
                if ($c['product_id'] !== null) {
                    $getProductName->execute([$c['product_id']]);
                    $dbPname = $getProductName->fetchColumn();
                    if (is_string($dbPname) && $dbPname !== '') $pname = $dbPname;
                }
                $insI->execute([$estimateId, $c['product_id'], $pname, $c['quantity'], $c['unit_price'], $c['quantity'] * $c['unit_price'], $c['note']]);
            }

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Estimate created', 'id' => $estimateId, 'estimate_number' => $estimateNumber, 'total' => $total]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Estimate creation error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to create estimate']);
        }
        exit;
    }

    if ($method === 'GET') {
        $estimateId = (int)($_GET['id'] ?? 0);

        if ($estimateId > 0) {
            $stmt = $pdo->prepare('SELECT * FROM estimates WHERE id = ?');
            $stmt->execute([$estimateId]);
            $estimate = $stmt->fetch();
            if (!$estimate) {
                http_response_code(404);
                echo json_encode(['error' => 'Estimate not found']);
                exit;
            }
            $itemsStmt = $pdo->prepare('SELECT ei.*, p.sku FROM estimate_items ei LEFT JOIN products p ON ei.product_id = p.id WHERE ei.estimate_id = ?');
            $itemsStmt->execute([$estimateId]);
            $estimate['items'] = $itemsStmt->fetchAll();
            echo json_encode($estimate);
            exit;
        }

        $q = trim((string)($_GET['q'] ?? ''));
        if ($q !== '') {
            $stmt = $pdo->prepare('SELECT * FROM estimates WHERE estimate_number LIKE :q OR customer_name LIKE :q ORDER BY id DESC LIMIT 100');
            $stmt->bindValue(':q', '%' . $q . '%');
            $stmt->execute();
        } else {
            $stmt = $pdo->query('SELECT * FROM estimates ORDER BY id DESC LIMIT 100');
        }
        echo json_encode(['items' => $stmt->fetchAll()]);
        exit;
    }

    if ($method === 'PUT') {
        $estimateId = (int)($_GET['id'] ?? 0);
        if ($estimateId <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Estimate ID is required']);
            exit;
        }
        $data = json_input();

        $stmt = $pdo->prepare('SELECT id FROM estimates WHERE id = ?');
        $stmt->execute([$estimateId]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Estimate not found']);
            exit;
        }

        // Status-only update
        if (isset($data['status']) && !isset($data['items'])) {
            $status = (string)$data['status'];
            if (!in_array($status, ['draft', 'printed', 'sold'], true)) {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid status']);
                exit;
            }
            $receiptId = isset($data['receipt_id']) ? (int)$data['receipt_id'] : null;
            if ($status === 'sold' && $receiptId !== null && $receiptId > 0) {
                $pdo->prepare('UPDATE estimates SET status = ?, receipt_id = ? WHERE id = ?')->execute([$status, $receiptId, $estimateId]);
            } else {
                $pdo->prepare('UPDATE estimates SET status = ? WHERE id = ?')->execute([$status, $estimateId]);
            }
            echo json_encode(['success' => true, 'message' => 'Estimate updated', 'updated' => 1]);
            exit;
        }

        // Full replace: customer fields + items, recompute totals
        $customer_name = trim((string)($data['customer_name'] ?? ''));
        $customer_phone = trim((string)($data['customer_phone'] ?? ''));
        $items = $data['items'] ?? [];
        if ($customer_name === '' || !is_array($items) || count($items) === 0) {
            http_response_code(400);
            echo json_encode(['error' => 'customer_name and items are required']);
            exit;
        }

        $subtotal = 0.0;
        $clean = [];
        foreach ($items as $idx => $it) {
            if (!is_array($it)) {
                http_response_code(400);
                echo json_encode(['error' => "Invalid item at index {$idx}"]);
                exit;
            }
            $pid = isset($it['product_id']) ? (int)$it['product_id'] : 0;
            $qty = (int)($it['quantity'] ?? 0);
            $price = (float)($it['unit_price'] ?? 0);
            if ($qty <= 0 || $price < 0) {
                http_response_code(400);
                echo json_encode(['error' => "Invalid item at index {$idx}"]);
                exit;
            }
            $pname = trim((string)($it['product_name'] ?? ''));
            $note = trim((string)($it['note'] ?? ''));
            $rawText = trim((string)($it['raw_text'] ?? ''));
            if ($pid <= 0 && $note === '') $note = ($pname !== '' ? $pname : $rawText);
            if ($pid <= 0 && $pname === '') $pname = ($rawText !== '' ? $rawText : 'Item');
            $clean[] = [
                'product_id' => $pid > 0 ? $pid : null,
                'product_name' => $pname,
                'quantity' => $qty,
                'unit_price' => $price,
                'note' => $note,
            ];
            $subtotal += $qty * $price;
        }

        try {
            $pdo->beginTransaction();
            $pdo->prepare('UPDATE estimates SET customer_name = ?, customer_phone = ?, subtotal = ?, total = ? WHERE id = ?')
                ->execute([$customer_name, $customer_phone, $subtotal, $subtotal, $estimateId]);
            $pdo->prepare('DELETE FROM estimate_items WHERE estimate_id = ?')->execute([$estimateId]);

            $getProductName = $pdo->prepare('SELECT name FROM products WHERE id = ? AND id != 0 AND sku != \'DELETED\'');
            $insI = $pdo->prepare('INSERT INTO estimate_items (estimate_id, product_id, product_name, quantity, unit_price, total_price, note) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($clean as $c) {
                $pname = $c['product_name'];
                if ($c['product_id'] !== null) {
                    $getProductName->execute([$c['product_id']]);
                    $dbPname = $getProductName->fetchColumn();
                    if (is_string($dbPname) && $dbPname !== '') $pname = $dbPname;
                }
                $insI->execute([$estimateId, $c['product_id'], $pname, $c['quantity'], $c['unit_price'], $c['quantity'] * $c['unit_price'], $c['note']]);
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Estimate updated', 'updated' => 1]);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Estimate update error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to update estimate']);
        }
        exit;
    }

    if ($method === 'DELETE') {
        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Only administrators can delete estimates']);
            exit;
        }
        $estimateId = (int)($_GET['id'] ?? 0);
        if ($estimateId <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Estimate ID is required']);
            exit;
        }
        try {
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM estimate_items WHERE estimate_id = ?')->execute([$estimateId]);
            $stmt = $pdo->prepare('DELETE FROM estimates WHERE id = ?');
            $stmt->execute([$estimateId]);
            if ($stmt->rowCount() === 0) {
                $pdo->rollBack();
                http_response_code(404);
                echo json_encode(['error' => 'Estimate not found']);
                exit;
            }
            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Estimate deleted']);
        } catch (Throwable $e) {
            $pdo->rollBack();
            error_log("Estimate delete error: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete estimate']);
        }
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    error_log("Estimates API error: " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unexpected server error']);
}
