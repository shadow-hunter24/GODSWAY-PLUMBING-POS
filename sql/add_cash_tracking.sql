-- Add cash tracking fields to receipts table
-- This migration adds cash_received and change_amount fields to track payment details

USE `stocktracker`;

-- Add cash_received and change_amount columns to receipts table
ALTER TABLE `receipts` 
ADD COLUMN `cash_received` DECIMAL(10,2) DEFAULT NULL AFTER `total`,
ADD COLUMN `change_amount` DECIMAL(10,2) DEFAULT NULL AFTER `cash_received`;

-- Update existing receipts to have cash_received equal to total (assuming exact payment)
UPDATE `receipts` SET `cash_received` = `total`, `change_amount` = 0.00 WHERE `cash_received` IS NULL;