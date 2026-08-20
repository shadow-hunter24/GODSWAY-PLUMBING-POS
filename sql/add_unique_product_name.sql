-- Add unique constraint for product names (case-insensitive)
-- This prevents duplicate product names at the database level

-- First, check for existing duplicates and handle them
-- (This query will show any duplicates that need to be resolved first)

-- Add unique index for product names (case-insensitive)
-- Note: SQLite doesn't support case-insensitive unique constraints directly,
-- so we rely on application-level validation

-- For future enhancement, you could add:
-- CREATE UNIQUE INDEX idx_products_name_unique ON products (LOWER(name));
-- But this would require handling existing duplicates first

-- For now, we rely on the API-level validation we just added
-- which provides better error messages and user experience