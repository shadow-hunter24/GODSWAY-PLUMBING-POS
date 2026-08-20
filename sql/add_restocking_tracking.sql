-- Add restocking tracking to stock table
-- This allows proper tracking of stock additions without losing sales history

-- Add total_received column to track all stock additions over time
ALTER TABLE stock ADD COLUMN total_received INTEGER NOT NULL DEFAULT 0;

-- Initialize total_received with initial_quantity for existing records
UPDATE stock SET total_received = initial_quantity WHERE total_received = 0;
