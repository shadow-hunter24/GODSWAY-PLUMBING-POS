<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../src/db.php';
header('Content-Type: application/json');

// Debug session info
error_log("Analytics API - Session user_id: " . ($_SESSION['user_id'] ?? 'not set'));
error_log("Analytics API - Session role: " . ($_SESSION['role'] ?? 'not set'));

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden', 'debug' => 'User not logged in or not admin']);
    exit;
}

$pdo = get_pdo();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $type = $_GET['type'] ?? 'dashboard';
        $date = $_GET['date'] ?? date('Y-m-d');
        
        switch ($type) {
            case 'dashboard':
                // Daily dashboard analytics
                $analytics = [];
                
                // Today's sales summary
                $stmt = $pdo->prepare('
                    SELECT 
                        COUNT(*) as total_receipts,
                        COALESCE(SUM(total), 0) as total_income,
                        COUNT(DISTINCT created_by) as active_users
                    FROM receipts 
                    WHERE DATE(created_at) = ?
                ');
                $stmt->execute([$date]);
                $analytics['daily_summary'] = $stmt->fetch();
                
                // Top selling products today
                $stmt = $pdo->prepare('
                    SELECT 
                        COALESCE(ri.product_name, p.name, "Unknown Product") as product_name,
                        COALESCE(p.sku, "N/A") as sku,
                        SUM(ri.quantity) as total_sold,
                        SUM(ri.total_price) as total_revenue
                    FROM receipt_items ri
                    JOIN receipts r ON ri.receipt_id = r.id
                    LEFT JOIN products p ON ri.product_id = p.id
                    WHERE DATE(r.created_at) = ?
                    GROUP BY ri.product_id, ri.product_name
                    ORDER BY total_sold DESC
                    LIMIT 10
                ');
                $stmt->execute([$date]);
                $analytics['top_products'] = $stmt->fetchAll();
                
                // Sales by user today
                $stmt = $pdo->prepare('
                    SELECT 
                        COALESCE(created_by_username, "Unknown") as username,
                        COUNT(*) as receipts_count,
                        SUM(total) as total_sales
                    FROM receipts 
                    WHERE DATE(created_at) = ?
                    GROUP BY created_by, created_by_username
                    ORDER BY total_sales DESC
                ');
                $stmt->execute([$date]);
                $analytics['sales_by_user'] = $stmt->fetchAll();
                
                // Hourly sales pattern
                $stmt = $pdo->prepare('
                    SELECT 
                        strftime("%H", created_at) as hour,
                        COUNT(*) as receipts_count,
                        SUM(total) as total_sales
                    FROM receipts 
                    WHERE DATE(created_at) = ?
                    GROUP BY strftime("%H", created_at)
                    ORDER BY hour
                ');
                $stmt->execute([$date]);
                $analytics['hourly_pattern'] = $stmt->fetchAll();
                
                echo json_encode($analytics);
                break;
                
            case 'weekly':
                // Weekly analytics
                $startDate = date('Y-m-d', strtotime($date . ' -6 days'));
                $endDate = $date;
                
                $stmt = $pdo->prepare('
                    SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as receipts_count,
                        SUM(total) as total_sales
                    FROM receipts 
                    WHERE DATE(created_at) BETWEEN ? AND ?
                    GROUP BY DATE(created_at)
                    ORDER BY date
                ');
                $stmt->execute([$startDate, $endDate]);
                echo json_encode(['weekly_sales' => $stmt->fetchAll()]);
                break;
                
            case 'monthly':
                // Monthly analytics
                $month = $_GET['month'] ?? date('Y-m');
                
                $stmt = $pdo->prepare('
                    SELECT 
                        DATE(created_at) as date,
                        COUNT(*) as receipts_count,
                        SUM(total) as total_sales
                    FROM receipts 
                    WHERE strftime("%Y-%m", created_at) = ?
                    GROUP BY DATE(created_at)
                    ORDER BY date
                ');
                $stmt->execute([$month]);
                echo json_encode(['monthly_sales' => $stmt->fetchAll()]);
                break;
                
            case 'user_performance':
                // User performance analytics
                $period = $_GET['period'] ?? '30'; // days
                $startDate = date('Y-m-d', strtotime("-{$period} days"));
                
                $stmt = $pdo->prepare('
                    SELECT 
                        created_by_username as username,
                        COUNT(*) as total_receipts,
                        SUM(total) as total_sales,
                        AVG(total) as avg_sale_amount,
                        MIN(created_at) as first_sale,
                        MAX(created_at) as last_sale
                    FROM receipts 
                    WHERE DATE(created_at) >= ?
                    GROUP BY created_by, created_by_username
                    ORDER BY total_sales DESC
                ');
                $stmt->execute([$startDate]);
                echo json_encode(['user_performance' => $stmt->fetchAll()]);
                break;
                
            case 'product_performance':
                // Product performance analytics
                $period = $_GET['period'] ?? '30'; // days
                $startDate = date('Y-m-d', strtotime("-{$period} days"));
                
                $stmt = $pdo->prepare('
                    SELECT 
                        ri.product_name,
                        p.sku,
                        SUM(ri.quantity) as total_sold,
                        SUM(ri.total_price) as total_revenue,
                        AVG(ri.unit_price) as avg_price,
                        COUNT(DISTINCT r.id) as times_sold
                    FROM receipt_items ri
                    JOIN receipts r ON ri.receipt_id = r.id
                    LEFT JOIN products p ON ri.product_id = p.id
                    WHERE DATE(r.created_at) >= ?
                    GROUP BY ri.product_id, ri.product_name
                    ORDER BY total_revenue DESC
                ');
                $stmt->execute([$startDate]);
                echo json_encode(['product_performance' => $stmt->fetchAll()]);
                break;
                
            default:
                http_response_code(400);
                echo json_encode(['error' => 'Invalid analytics type']);
        }
        exit;
    }

    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
} catch (Throwable $e) {
    error_log("Analytics API Error: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    http_response_code(500);
    echo json_encode(['error' => 'Unexpected server error', 'debug' => $e->getMessage()]);
}