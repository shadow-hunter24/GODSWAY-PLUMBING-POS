<?php
declare(strict_types=1);
require __DIR__ . '/../src/db.php';
header('Content-Type: application/json');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
session_start();

if (!isset($_SESSION['user_id']) && $_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(401);
    echo json_encode(['error' => 'unauthenticated']);
    exit;
}

$pdo    = get_pdo();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function json_input(): array {
    $raw  = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

try {
    // GET — return all settings as a flat {key: value} object (any authenticated user)
    if ($method === 'GET') {
        $rows = $pdo->query('SELECT key, value FROM settings')->fetchAll();
        $out  = [];
        foreach ($rows as $r) {
            $out[$r['key']] = $r['value'];
        }
        echo json_encode($out);
        exit;
    }

    // POST — update one or more settings (admin only)
    if ($method === 'POST') {
        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Only administrators can update settings']);
            exit;
        }

        $data    = json_input();
        $allowed = ['company_name', 'company_subtitle', 'company_location', 'company_phone', 'company_email', 'company_website'];
        $upd     = $pdo->prepare('INSERT INTO settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value');
        $saved   = 0;

        foreach ($allowed as $key) {
            if (array_key_exists($key, $data)) {
                $upd->execute([$key, (string)$data[$key]]);
                $saved++;
            }
        }

        if ($saved === 0) {
            http_response_code(400);
            echo json_encode(['error' => 'No valid settings keys provided']);
            exit;
        }

        echo json_encode(['success' => true, 'message' => 'Settings saved', 'updated' => $saved]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    error_log('Settings API error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error']);
}
