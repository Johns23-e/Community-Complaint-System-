-- Database Migration Script
-- Update complaint categories to include new options
-- Run this script to update existing databases

USE community_complaint_system;

-- Update the category enum to include new categories
ALTER TABLE complaints 
MODIFY COLUMN category ENUM(
    'waste_management', 
    'road_infrastructure', 
    'water_supply', 
    'electricity', 
    'safety_concerns', 
    'noise_pollution', 
    'public_services', 
    'environment', 
    'health', 
    'other'
) NOT NULL;

-- Update any existing complaints with old category names to new ones
UPDATE complaints 
SET category = 'road_infrastructure' 
WHERE category = 'infrastructure';

-- Add index for better performance on new categories
CREATE INDEX IF NOT EXISTS idx_complaints_category_new ON complaints(category);

-- Show updated categories
SELECT DISTINCT category, COUNT(*) as count 
FROM complaints 
GROUP BY category 
ORDER BY category;
