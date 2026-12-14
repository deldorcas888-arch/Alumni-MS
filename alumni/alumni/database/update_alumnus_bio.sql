-- Update alumnus_bio table to include all required fields
USE UNREConnect_db;

-- Add missing fields if they don't exist
ALTER TABLE alumnus_bio ADD COLUMN IF NOT EXISTS password VARCHAR(255) NOT NULL DEFAULT '';
ALTER TABLE alumnus_bio ADD COLUMN IF NOT EXISTS contact VARCHAR(50) DEFAULT '';
ALTER TABLE alumnus_bio ADD COLUMN IF NOT EXISTS address TEXT DEFAULT '';
ALTER TABLE alumnus_bio ADD COLUMN IF NOT EXISTS dob DATE DEFAULT NULL;

-- Update existing records to have default values
UPDATE alumnus_bio SET 
    contact = '' WHERE contact IS NULL;
UPDATE alumnus_bio SET 
    address = '' WHERE address IS NULL;
UPDATE alumnus_bio SET 
    connected_to = '' WHERE connected_to IS NULL;
UPDATE alumnus_bio SET 
    password = '' WHERE password IS NULL;

-- Verify the table structure
DESCRIBE alumnus_bio;

-- Show sample data
SELECT * FROM alumnus_bio LIMIT 1; 