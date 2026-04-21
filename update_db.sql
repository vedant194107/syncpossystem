-- Add order_source and external_order_id to orders table
ALTER TABLE `orders` 
ADD COLUMN `order_source` ENUM('pos', 'swiggy', 'zomato') DEFAULT 'pos' AFTER `order_type`,
ADD COLUMN `external_order_id` VARCHAR(50) DEFAULT NULL AFTER `order_number`;
