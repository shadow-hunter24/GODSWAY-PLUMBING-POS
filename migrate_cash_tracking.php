<?php
/**
 * Migration script to add cash tracking fields to existing databases
 * Run this once to update your database with the new cash_received and change_amount fields
 */

require_once 'src/db.php';

try {
    $pdo = get_pdo();
    
    echo "Starting cash tracking migration...\n";
    
    // The database initialization in src/db.php will automatically add the columns
    // This script just ensures the migration runs and provides feedback
    
    // Check if columns exist
    $result = $pdo->query("PRAGMA table_info(receipts)");
    $columns = $result->fetchAll(PDO::FETCH_ASSOC);
    
    $hasCashReceived = false;
    $hasChangeAmount = false;
    
    foreach ($columns as $column) {
        if ($column['name'] === 'cash_received') {
            $hasCashReceived = true;
        }
        if ($column['name'] === 'change_amount') {
            $hasChangeAmount = true;
        }
    }
    
    if ($hasCashReceived && $hasChangeAmount) {
        echo "✓ Cash tracking columns already exist\n";
        
        // Update existing receipts that don't have cash_received set
        $updateStmt = $pdo->prepare("UPDATE receipts SET cash_received = total, change_amount = 0.00 WHERE cash_received IS NULL");
        $updateStmt->execute();
        $updatedRows = $updateStmt->rowCount();
        
        if ($updatedRows > 0) {
            echo "✓ Updated $updatedRows existing receipts with default cash values\n";
        } else {
            echo "✓ All existing receipts already have cash tracking data\n";
        }
        
        echo "Migration completed successfully!\n";
    } else {
        echo "✗ Migration failed - columns not created\n";
        echo "Missing columns: ";
        if (!$hasCashReceived) echo "cash_received ";
        if (!$hasChangeAmount) echo "change_amount ";
        echo "\n";
    }
    
} catch (Exception $e) {
    echo "✗ Migration failed: " . $e->getMessage() . "\n";
}