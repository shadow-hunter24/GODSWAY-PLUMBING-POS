-- Add initial_quantity column to stock table to track original quantity before sales
ALTER TABLE stock ADD COLUMN initial_quantity INTEGER DEFAULT 0;

-- Set initial_quantity to current quantity for existing records
UPDATE stock SET initial_quantity = quantity WHERE initial_quantity = 0 OR initial_quantity IS NULL;
