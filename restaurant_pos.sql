-- ============================================
-- Restaurant POS System - Modernized Database Schema
-- Supports Multi-Restaurant (SaaS) Architecture
-- ============================================

CREATE DATABASE IF NOT EXISTS `restaurant_pos` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `restaurant_pos`;

-- ============================================
-- Table: restaurants
-- ============================================
CREATE TABLE IF NOT EXISTS `restaurants` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20),
  `address` TEXT,
  `is_active` TINYINT(1) DEFAULT 1,
  `features` TEXT NULL, -- JSON stored features
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `restaurants` (`id`, `name`, `phone`, `address`, `features`) VALUES
(1, 'Spice Garden Restaurant', '+91 9876543210', '123 Food Street, Mumbai, India', '{"dine_in":true,"takeaway":true,"delivery":true,"online_orders":true,"reports":true,"rider_management":true}');

-- ============================================
-- Table: admin_users
-- ============================================
CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT DEFAULT NULL, -- NULL for Super Admin
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `name` VARCHAR(100),
  `role` ENUM('superadmin', 'owner', 'manager') DEFAULT 'owner',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: admin / admin123
INSERT INTO `admin_users` (`username`, `password`, `name`, `role`, `restaurant_id`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'owner', 1);

-- ============================================
-- Table: admin_restaurant_access (Mapping for multi-access)
-- ============================================
CREATE TABLE IF NOT EXISTS `admin_restaurant_access` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `admin_id` INT NOT NULL,
  `restaurant_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`admin_id`) REFERENCES `admin_users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `admin_restaurant_access` (`admin_id`, `restaurant_id`) VALUES (1, 1);

-- ============================================
-- Table: staff
-- ============================================
CREATE TABLE IF NOT EXISTS `staff` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `role` VARCHAR(50) DEFAULT 'waiter',
  `pin` VARCHAR(10) NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `shift_mandatory` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `staff` (`restaurant_id`, `name`, `role`, `pin`) VALUES 
(1, 'Administrator', 'admin', NULL);

-- ============================================
-- Table: staff_sessions
-- ============================================
CREATE TABLE IF NOT EXISTS `staff_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `staff_id` INT NOT NULL,
  `restaurant_id` INT NOT NULL,
  `login_time` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `last_seen` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`staff_id`) REFERENCES `staff`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: settings
-- ============================================
CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `key_name` VARCHAR(100) NOT NULL,
  `key_value` VARCHAR(255) NOT NULL,
  UNIQUE(`restaurant_id`, `key_name`),
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`restaurant_id`, `key_name`, `key_value`) VALUES
(1, 'restaurant_name', 'Spice Garden Restaurant'),
(1, 'currency_symbol', '₹'),
(1, 'tax_rate', '5'),
(1, 'tax_label', 'GST'),
(1, 'address', '123 Food Street, Mumbai, India'),
(1, 'phone', '+91 9876543210'),
(1, 'theme_color', '#00b894');

-- ============================================
-- Table: categories
-- ============================================
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `icon` VARCHAR(50) DEFAULT 'fa-utensils',
  `sort_order` INT DEFAULT 0,
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `categories` (`id`, `restaurant_id`, `name`, `icon`, `sort_order`) VALUES
(1, 1, 'All Items', 'fa-th', 0),
(2, 1, 'Starters', 'fa-fire', 1),
(3, 1, 'Main Course', 'fa-bowl-food', 2),
(4, 1, 'Momos', 'fa-circle-dot', 3),
(5, 1, 'Beverages', 'fa-mug-hot', 4),
(6, 1, 'Desserts', 'fa-ice-cream', 5),
(7, 1, 'Thukpa', 'fa-bowl-rice', 6);

-- ============================================
-- Table: menu_items
-- ============================================
CREATE TABLE IF NOT EXISTS `menu_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `category_id` INT NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT,
  `price` DECIMAL(10,2) NOT NULL,
  `image` VARCHAR(255) DEFAULT '',
  `is_veg` TINYINT(1) DEFAULT 1,
  `is_available` TINYINT(1) DEFAULT 1,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `menu_items` (`restaurant_id`, `category_id`, `name`, `description`, `price`, `is_veg`) VALUES
(1, 2, 'Paneer Tikka', 'Grilled cottage cheese with spices', 180.00, 1),
(1, 2, 'Veg Spring Roll', 'Crispy rolls with mixed vegetables', 120.00, 1),
(1, 2, 'Chicken Wings', 'Spicy fried chicken wings', 200.00, 0),
(1, 2, 'Mushroom Pepper Fry', 'Sautéed mushrooms with pepper', 150.00, 1),
(1, 3, 'Butter Chicken', 'Creamy tomato-based chicken curry', 280.00, 0),
(1, 3, 'Paneer Butter Masala', 'Rich paneer in tomato gravy', 220.00, 1),
(1, 3, 'Dal Tadka', 'Yellow lentils with tempering', 140.00, 1),
(1, 3, 'Veg Biryani', 'Fragrant rice with mixed vegetables', 180.00, 1),
(1, 3, 'Chicken Biryani', 'Aromatic rice with spiced chicken', 280.00, 0),
(1, 4, 'Veg Steam Momos', 'Steamed dumplings with veg filling', 100.00, 1),
(1, 4, 'Chicken Steam Momos', 'Steamed dumplings with chicken', 120.00, 0),
(1, 4, 'Veg Fried Momos', 'Crispy fried momos with veg', 110.00, 1),
(1, 4, 'Paneer Momos', 'Stuffed with spiced paneer', 130.00, 1),
(1, 5, 'Masala Chai', 'Indian spiced tea', 40.00, 1),
(1, 5, 'Cold Coffee', 'Chilled blended coffee', 80.00, 1),
(1, 5, 'Mango Lassi', 'Yogurt-based mango drink', 90.00, 1),
(1, 5, 'Fresh Lime Soda', 'Refreshing lime with soda', 60.00, 1),
(1, 5, 'Mineral Water', '500ml mineral water bottle', 20.00, 1),
(1, 6, 'Gulab Jamun', 'Sweet milk solids in sugar syrup', 80.00, 1),
(1, 6, 'Kulfi', 'Traditional Indian ice cream', 90.00, 1),
(1, 6, 'Brownie with Ice Cream', 'Warm brownie with vanilla scoop', 120.00, 1),
(1, 7, 'Veg Thukpa', 'Tibetan noodle soup with vegetables', 140.00, 1),
(1, 7, 'Chicken Thukpa', 'Hearty noodle soup with chicken', 160.00, 0);

-- ============================================
-- Table: restaurant_tables
-- ============================================
CREATE TABLE IF NOT EXISTS `restaurant_tables` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `table_number` VARCHAR(20) NOT NULL,
  `capacity` INT DEFAULT 4,
  `is_active` TINYINT(1) DEFAULT 1,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `restaurant_tables` (`restaurant_id`, `table_number`, `capacity`) VALUES
(1, 'T1', 2), (1, 'T2', 4), (1, 'T3', 4), (1, 'T4', 6),
(1, 'T5', 2), (1, 'T6', 4), (1, 'T7', 8), (1, 'T8', 4),
(1, 'T9', 6), (1, 'T10', 4);

-- ============================================
-- Table: customers
-- ============================================
CREATE TABLE IF NOT EXISTS `customers` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `address` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: riders
-- ============================================
CREATE TABLE IF NOT EXISTS `riders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(20),
  `is_active` TINYINT(1) DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `riders` (`restaurant_id`, `name`, `phone`) VALUES
(1, 'Rahul Singh', '9876543001'),
(1, 'Amit Kumar', '9876543002'),
(1, 'Priya Sharma', '9876543003');

-- ============================================
-- Table: orders
-- ============================================
CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `restaurant_id` INT NOT NULL,
  `order_number` VARCHAR(20) NOT NULL UNIQUE,
  `order_type` ENUM('dine_in', 'takeaway', 'delivery') NOT NULL,
  `order_source` ENUM('pos', 'swiggy', 'zomato') DEFAULT 'pos',
  `external_order_id` VARCHAR(50) DEFAULT NULL,
  `status` ENUM('received', 'preparing', 'ready', 'dispatched', 'settled', 'cancelled') DEFAULT 'received',
  `table_id` INT DEFAULT NULL,
  `customer_id` INT DEFAULT NULL,
  `rider_id` INT DEFAULT NULL,
  `subtotal` DECIMAL(10,2) DEFAULT 0,
  `discount_type` ENUM('fixed', 'percent') DEFAULT 'fixed',
  `discount_value` DECIMAL(10,2) DEFAULT 0,
  `discount_amount` DECIMAL(10,2) DEFAULT 0,
  `tax_amount` DECIMAL(10,2) DEFAULT 0,
  `total_amount` DECIMAL(10,2) DEFAULT 0,
  `payment_method` ENUM('cash', 'upi', 'card', 'other') DEFAULT NULL,
  `kot_printed` TINYINT(1) DEFAULT 0,
  `notes` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`customer_id`) REFERENCES `customers`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`rider_id`) REFERENCES `riders`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================
-- Table: order_items
-- ============================================
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `order_id` INT NOT NULL,
  `menu_item_id` INT NOT NULL,
  `item_name` VARCHAR(150) NOT NULL,
  `item_price` DECIMAL(10,2) NOT NULL,
  `quantity` INT NOT NULL DEFAULT 1,
  `total_price` DECIMAL(10,2) NOT NULL,
  `notes` VARCHAR(255),
  FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
