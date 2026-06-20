-- Migration: Add full_name and phone columns to admins table
-- This script updates the existing admins table structure

ALTER TABLE admins ADD COLUMN full_name VARCHAR(140) NOT NULL AFTER id;
ALTER TABLE admins ADD COLUMN phone VARCHAR(20) NOT NULL AFTER email;

-- Note: If you get a "Duplicate column" error, the columns already exist in your table.
-- Update existing admin records with placeholder values if needed:
-- UPDATE admins SET full_name = 'Admin', phone = '000-0000' WHERE full_name IS NULL;
