-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql111.infinityfree.com
-- Generation Time: Apr 01, 2026 at 10:26 AM
-- Server version: 11.4.10-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_41389973_rastaurant_pos`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_restaurant_access`
--

CREATE TABLE `admin_restaurant_access` (
  `id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `restaurant_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_restaurant_access`
--

INSERT INTO `admin_restaurant_access` (`id`, `admin_id`, `restaurant_id`, `created_at`) VALUES
(1, 1, 1, '2026-03-14 12:40:51'),
(2, 5, 5, '2026-03-14 12:40:51'),
(3, 6, 6, '2026-03-14 12:40:51'),
(4, 7, 7, '2026-03-14 12:40:51'),
(5, 8, 8, '2026-03-14 12:40:51'),
(8, 10, 6, '2026-03-14 12:48:19'),
(9, 10, 8, '2026-03-14 12:48:19'),
(10, 10, 1, '2026-03-14 12:48:19');

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','owner','manager') DEFAULT 'owner',
  `name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `restaurant_id`, `username`, `password`, `role`, `name`, `created_at`) VALUES
(1, 1, 'admin', '$2y$10$3p7yG0A3jY5VYhMiEV8bjerILRssdJA8gALcjcHksapmevqJ1gXuq', 'super_admin', 'Administrator', '2026-03-09 04:57:58'),
(5, 5, 'vedant', '$2y$10$YueYg0rxU8E2cNkJnGQMauhRp9iXlvz137IYybtqBVYLGctz0JT.e', 'owner', 'vedant', '2026-03-13 09:16:44'),
(6, 6, 'Garden', '$2y$10$pClKHc.EClbaPjRCFXg.fuc4vxZQka/UpCtCAXFas9IMD9.eQoTv6', 'owner', 'vedant', '2026-03-13 10:00:45'),
(7, 7, 'vedant_founder', '$2y$10$My8UNlLXZ6TzybYU5q8Sre81KytijQugUUzoSoedrjYF/rZvsRqte', 'owner', 'Vedant Founder', '2026-03-13 10:15:07'),
(8, 8, 'Mukund', '$2y$10$PXV.zhjlTquYlpKai5voBuagbD5bU1yE1pE/9yeniILkHAAbnvTVS', 'owner', 'mukund', '2026-03-14 03:58:03');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT 'fa-utensils',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `restaurant_id`, `name`, `icon`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 1, 'All Items', 'fa-th', 0, 1, '2026-03-09 04:57:58'),
(2, 1, 'Starters', 'fa-fire', 1, 1, '2026-03-09 04:57:58'),
(3, 1, 'Main Course', 'fa-bowl-food', 2, 1, '2026-03-09 04:57:58'),
(4, 1, 'Momos', 'fa-circle-dot', 3, 1, '2026-03-09 04:57:58'),
(5, 1, 'Beverages', 'fa-mug-hot', 4, 1, '2026-03-09 04:57:58'),
(6, 1, 'Desserts', 'fa-ice-cream', 5, 1, '2026-03-09 04:57:58'),
(7, 1, 'Thukpa', 'fa-bowl-rice', 6, 1, '2026-03-09 04:57:58'),
(8, 5, 'vedant', '', 0, 1, '2026-03-13 09:43:07'),
(9, 7, 'Main Course', 'fa-utensils', 0, 1, '2026-03-13 10:15:07'),
(10, 7, 'Starters', 'fa-hotdog', 1, 1, '2026-03-13 10:15:07'),
(11, 7, 'Beverages', 'fa-glass-cheers', 2, 1, '2026-03-13 10:15:07'),
(12, 7, 'Desserts', 'fa-ice-cream', 3, 1, '2026-03-13 10:15:07'),
(13, 8, 'Main Course', 'fa-utensils', 0, 1, '2026-03-14 03:58:03'),
(14, 8, 'Starters', 'fa-hotdog', 1, 1, '2026-03-14 03:58:03'),
(15, 8, 'Beverages', 'fa-glass-cheers', 2, 1, '2026-03-14 03:58:03'),
(16, 8, 'Desserts', 'fa-ice-cream', 3, 1, '2026-03-14 03:58:03');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `restaurant_id`, `name`, `phone`, `address`, `created_at`) VALUES
(1, 1, 'vedant', '', '', '2026-03-09 05:36:40'),
(10, 1, 'vedant', '09016991596', '', '2026-03-09 06:07:58'),
(11, 1, 'QR Guest', '', '', '2026-03-09 08:09:44'),
(12, 1, 'QR Guest', '', '', '2026-03-09 08:10:06'),
(13, 1, 'Vedant Dayala', '9016991596', '', '2026-03-09 08:11:54'),
(14, 1, 'vedant', '8548456456', '', '2026-03-09 08:23:08'),
(15, 1, 'vedant', '9015498236', '', '2026-03-09 08:23:43'),
(16, 1, 'vedant dayala', '+91 9274381016', '', '2026-03-09 08:43:04'),
(17, 1, 'Vedant Dayala', '9016991595', '', '2026-03-09 08:50:42'),
(18, 1, 'vedant dayala', '+91 9016991596', '', '2026-03-09 11:13:17'),
(19, 1, 'Kr', '8511644201', '', '2026-03-09 11:25:09'),
(20, 1, 'Simulated Swiggy User', '9932607678', '123 Test Lane, Food City', '2026-03-13 05:27:26'),
(21, 1, 'Simulated Zomato User', '9973517493', '123 Test Lane, Food City', '2026-03-13 05:29:47'),
(22, 1, 'Simulated Swiggy User', '9921154734', '123 Test Lane, Food City', '2026-03-13 05:34:01'),
(23, 1, 'Simulated Swiggy User', '9959476237', '123 Test Lane, Food City', '2026-03-13 05:43:43'),
(24, 1, 'Simulated Swiggy User', '9994592091', '123 Test Lane, Food City', '2026-03-13 06:01:03'),
(25, 1, 'Simulated Swiggy User', '9975926240', '123 Test Lane, Food City', '2026-03-13 06:06:14'),
(26, 5, 'vedant dayala', '+91 9016991596', '', '2026-03-13 09:44:19'),
(27, 1, 'Harsh', '9999999999', '', '2026-03-14 13:21:31');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT '',
  `is_veg` tinyint(1) DEFAULT 1,
  `is_available` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `restaurant_id`, `category_id`, `name`, `description`, `price`, `image`, `is_veg`, `is_available`, `sort_order`, `created_at`) VALUES
(1, 1, 2, 'Paneer Tikka', 'Grilled cottage cheese with spices', '180.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(2, 1, 2, 'Veg Spring Roll', 'Crispy rolls with mixed vegetables', '120.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(3, 1, 2, 'Chicken Wings', 'Spicy fried chicken wings', '200.00', '', 0, 1, 0, '2026-03-09 04:57:58'),
(4, 1, 2, 'Mushroom Pepper Fry', 'Sautéed mushrooms with pepper', '150.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(5, 1, 3, 'Butter Chicken', 'Creamy tomato-based chicken curry', '280.00', '', 0, 1, 0, '2026-03-09 04:57:58'),
(6, 1, 3, 'Paneer Butter Masala', 'Rich paneer in tomato gravy', '220.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(7, 1, 3, 'Dal Tadka', 'Yellow lentils with tempering', '140.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(8, 1, 3, 'Veg Biryani', 'Fragrant rice with mixed vegetables', '180.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(9, 1, 3, 'Chicken Biryani', 'Aromatic rice with spiced chicken', '280.00', '', 0, 1, 0, '2026-03-09 04:57:58'),
(10, 1, 4, 'Veg Steam Momos', 'Steamed dumplings with veg filling', '100.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(11, 1, 4, 'Chicken Steam Momos', 'Steamed dumplings with chicken', '120.00', '', 0, 1, 0, '2026-03-09 04:57:58'),
(12, 1, 4, 'Veg Fried Momos', 'Crispy fried momos with veg', '110.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(13, 1, 4, 'Paneer Momos', 'Stuffed with spiced paneer', '130.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(14, 1, 5, 'Masala Chai', 'Indian spiced tea', '40.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(15, 1, 5, 'Cold Coffee', 'Chilled blended coffee', '80.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(16, 1, 5, 'Mango Lassi', 'Yogurt-based mango drink', '90.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(17, 1, 5, 'Fresh Lime Soda', 'Refreshing lime with soda', '60.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(18, 1, 5, 'Mineral Water', '500ml mineral water bottle', '20.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(19, 1, 6, 'Gulab Jamun', 'Sweet milk solids in sugar syrup', '80.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(20, 1, 6, 'Kulfi', 'Traditional Indian ice cream', '90.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(21, 1, 6, 'Brownie with Ice Cream', 'Warm brownie with vanilla scoop', '120.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(22, 1, 7, 'Veg Thukpa', 'Tibetan noodle soup with vegetables', '140.00', '', 1, 1, 0, '2026-03-09 04:57:58'),
(23, 1, 7, 'Chicken Thukpa', 'Hearty noodle soup with chicken', '160.00', '', 0, 1, 0, '2026-03-09 04:57:58'),
(24, 1, 6, 'French Fries', '', '850.00', 'item_69ae636fb5c2f.jpg', 1, 1, 0, '2026-03-09 06:06:39'),
(25, 1, 5, 'Soda', '', '80.00', '', 1, 1, 0, '2026-03-09 11:44:28'),
(26, 5, 8, 'French Fries', '', '850.00', '', 1, 1, 0, '2026-03-13 09:43:27');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `order_number` varchar(20) NOT NULL,
  `external_order_id` varchar(50) DEFAULT NULL,
  `order_type` enum('dine_in','takeaway','delivery') NOT NULL,
  `order_source` enum('pos','swiggy','zomato') DEFAULT 'pos',
  `status` enum('received','preparing','ready','dispatched','settled','cancelled') DEFAULT 'received',
  `table_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `rider_id` int(11) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT 0.00,
  `discount_type` enum('fixed','percent') DEFAULT 'fixed',
  `discount_value` decimal(10,2) DEFAULT 0.00,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `tax_amount` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) DEFAULT 0.00,
  `payment_method` enum('cash','upi','card','other') DEFAULT NULL,
  `kot_printed` tinyint(1) DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `restaurant_id`, `order_number`, `external_order_id`, `order_type`, `order_source`, `status`, `table_id`, `staff_id`, `customer_id`, `rider_id`, `subtotal`, `discount_type`, `discount_value`, `discount_amount`, `tax_amount`, `total_amount`, `payment_method`, `kot_printed`, `notes`, `created_at`, `updated_at`) VALUES
(24, 1, 'ORD-20260309-8211', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 10, NULL, '380.00', 'fixed', '0.00', '0.00', '19.00', '399.00', NULL, 0, '', '2026-03-09 06:07:58', '2026-03-13 09:00:36'),
(25, 1, 'ORD-20260309-7182', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 10, NULL, '300.00', 'fixed', '0.00', '0.00', '15.00', '315.00', 'cash', 0, '', '2026-03-09 06:08:22', '2026-03-13 09:00:36'),
(26, 1, 'ORD-20260309-9826', NULL, 'dine_in', 'pos', 'settled', 5, NULL, 10, NULL, '280.00', 'fixed', '0.00', '0.00', '14.00', '294.00', 'cash', 0, '', '2026-03-09 06:20:54', '2026-03-13 09:00:36'),
(27, 1, 'ORD-20260309-0595', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 10, NULL, '280.00', 'fixed', '0.00', '0.00', '14.00', '294.00', 'cash', 0, '', '2026-03-09 06:26:00', '2026-03-13 09:00:36'),
(28, 1, 'ORD-20260309-3670', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 10, NULL, '380.00', 'fixed', '0.00', '0.00', '19.00', '399.00', 'cash', 0, '', '2026-03-09 06:27:18', '2026-03-13 09:00:36'),
(45, 1, 'ORD-20260309-1002', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 14, NULL, '80.00', 'fixed', '0.00', '0.00', '0.00', '80.00', NULL, 0, '', '2026-03-09 08:23:08', '2026-03-13 09:00:36'),
(46, 1, 'ORD-20260309-1872', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 14, NULL, '80.00', 'fixed', '0.00', '0.00', '0.00', '80.00', 'cash', 0, '', '2026-03-09 08:23:16', '2026-03-13 09:00:36'),
(47, 1, 'ORD-20260309-4821', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 14, NULL, '60.00', 'fixed', '0.00', '0.00', '0.00', '60.00', 'cash', 0, '', '2026-03-09 08:23:30', '2026-03-13 09:00:36'),
(48, 1, 'ORD-20260309-2614', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 15, NULL, '60.00', 'fixed', '0.00', '0.00', '0.00', '60.00', 'cash', 0, '', '2026-03-09 08:23:44', '2026-03-13 09:00:36'),
(49, 1, 'ORD-20260309-9150', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 16, NULL, '460.00', 'fixed', '0.00', '0.00', '23.00', '483.00', 'cash', 0, '', '2026-03-09 08:43:04', '2026-03-13 09:00:36'),
(50, 1, 'ORD-20260309-1147', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 10, NULL, '480.00', 'fixed', '50.00', '50.00', '21.50', '451.50', 'cash', 0, '', '2026-03-09 08:43:32', '2026-03-13 09:00:36'),
(51, 1, 'ORD-20260309-2884', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 13, NULL, '140.00', 'fixed', '0.00', '0.00', '0.00', '140.00', 'cash', 0, '', '2026-03-09 08:50:25', '2026-03-13 09:00:36'),
(52, 1, 'ORD-20260309-8224', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 17, NULL, '120.00', 'fixed', '0.00', '0.00', '0.00', '120.00', 'cash', 0, '', '2026-03-09 08:50:43', '2026-03-13 09:00:36'),
(53, 1, 'ORD-20260309-2034', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 10, NULL, '380.00', 'fixed', '0.00', '0.00', '19.00', '399.00', 'cash', 0, '', '2026-03-09 11:10:59', '2026-03-13 09:00:36'),
(54, 1, 'ORD-20260309-9909', NULL, 'dine_in', 'pos', 'settled', 11, NULL, 13, NULL, '180.00', 'fixed', '0.00', '0.00', '9.00', '189.00', 'cash', 0, '', '2026-03-09 11:12:22', '2026-03-13 09:00:36'),
(55, 1, 'ORD-20260309-7769', NULL, 'dine_in', 'pos', 'settled', 11, NULL, 18, NULL, '430.00', 'fixed', '0.00', '0.00', '21.50', '451.50', 'cash', 0, '', '2026-03-09 11:13:17', '2026-03-13 09:00:36'),
(56, 1, 'ORD-20260309-9168', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 13, NULL, '60.00', 'fixed', '0.00', '0.00', '0.00', '60.00', 'cash', 0, '', '2026-03-09 11:15:16', '2026-03-13 09:00:36'),
(57, 1, 'ORD-20260309-0387', NULL, 'dine_in', 'pos', 'settled', 11, NULL, 13, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', 'cash', 0, '', '2026-03-09 11:19:24', '2026-03-13 09:00:36'),
(58, 1, 'ORD-20260309-7507', NULL, 'dine_in', 'pos', 'settled', 11, NULL, 18, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', 'cash', 0, '', '2026-03-09 11:20:51', '2026-03-13 09:00:36'),
(59, 1, 'ORD-20260309-2256', NULL, 'dine_in', 'pos', 'cancelled', 1, NULL, 19, NULL, '440.00', 'fixed', '0.00', '0.00', '0.00', '440.00', NULL, 0, '', '2026-03-09 11:25:09', '2026-03-13 09:00:36'),
(60, 1, 'ORD-20260309-8516', NULL, 'dine_in', 'pos', 'cancelled', 1, NULL, 19, NULL, '80.00', 'fixed', '0.00', '0.00', '0.00', '80.00', NULL, 0, '', '2026-03-09 11:25:38', '2026-03-13 09:00:36'),
(61, 1, 'ORD-20260309-4190', NULL, 'dine_in', 'pos', 'settled', 1, NULL, 15, NULL, '80.00', 'fixed', '0.00', '0.00', '0.00', '80.00', 'cash', 0, '', '2026-03-09 11:30:38', '2026-03-13 09:00:36'),
(62, 1, 'ORD-20260309-8773', NULL, 'dine_in', 'pos', 'settled', 11, NULL, 16, NULL, '380.00', 'fixed', '0.00', '0.00', '19.00', '399.00', 'cash', 0, '', '2026-03-09 11:43:46', '2026-03-13 09:00:36'),
(63, 1, 'ORD-20260309-3037', NULL, 'dine_in', 'pos', 'settled', 11, NULL, 18, NULL, '120.00', 'fixed', '50.00', '50.00', '3.50', '73.50', 'cash', 0, '', '2026-03-09 11:48:50', '2026-03-13 09:00:36'),
(64, 1, 'ORD-20260313-5222', NULL, 'dine_in', 'pos', 'settled', 5, NULL, 18, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', 'cash', 0, '', '2026-03-13 05:13:54', '2026-03-13 09:00:36'),
(65, 1, 'ORD-20260313-9833', 'S23792', 'delivery', 'swiggy', 'settled', NULL, NULL, 20, 1, '220.00', 'fixed', '0.00', '0.00', '11.00', '231.00', NULL, 0, 'Order from swiggy (Simulated)', '2026-03-13 05:27:26', '2026-03-13 09:00:36'),
(66, 1, 'ORD-20260313-8295', 'Z62327', 'delivery', 'zomato', 'settled', NULL, NULL, 21, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', 'other', 0, 'Order from zomato (Simulated)', '2026-03-13 05:29:47', '2026-03-13 09:00:36'),
(67, 1, 'ORD-20260313-2332', 'S63535', 'delivery', 'swiggy', 'settled', NULL, NULL, 22, 2, '180.00', 'fixed', '0.00', '0.00', '9.00', '189.00', NULL, 0, 'Order from swiggy (Simulated)', '2026-03-13 05:34:01', '2026-03-13 09:00:36'),
(68, 1, 'ORD-20260313-2618', 'S77016', 'delivery', 'swiggy', 'settled', NULL, NULL, 23, 2, '90.00', 'fixed', '0.00', '0.00', '4.50', '94.50', NULL, 0, 'Order from swiggy (Simulated)', '2026-03-13 05:43:43', '2026-03-13 09:00:36'),
(69, 1, 'ORD-20260313-2271', 'S69761', 'delivery', 'swiggy', 'settled', NULL, NULL, 24, 2, '150.00', 'fixed', '0.00', '0.00', '7.50', '157.50', 'other', 0, 'Order from swiggy (Simulated)', '2026-03-13 06:01:03', '2026-03-13 09:00:36'),
(70, 1, 'ORD-20260313-0348', 'S92184', 'delivery', 'swiggy', 'settled', NULL, NULL, 25, 1, '280.00', 'fixed', '0.00', '0.00', '14.00', '294.00', 'other', 0, 'Order from swiggy (Simulated)', '2026-03-13 06:06:14', '2026-03-13 09:00:36'),
(71, 1, 'ORD-20260313-6572', NULL, 'dine_in', 'pos', 'settled', 11, 1, 18, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', 'cash', 0, '', '2026-03-13 07:48:53', '2026-03-13 09:00:36'),
(72, 1, 'ORD-20260313-0240', NULL, 'dine_in', 'pos', 'cancelled', 6, 1, 18, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', NULL, 0, '', '2026-03-13 07:50:09', '2026-03-13 09:00:36'),
(73, NULL, 'ORD-20260313-8301', NULL, 'dine_in', 'pos', 'received', 11, 6, 18, NULL, '80.00', 'fixed', '0.00', '0.00', '4.00', '84.00', NULL, 0, '', '2026-03-13 09:36:20', '2026-03-13 09:36:20'),
(74, 5, 'ORD-20260313-9005', NULL, 'dine_in', 'pos', 'received', 12, 6, 26, NULL, '850.00', 'fixed', '0.00', '0.00', '42.50', '892.50', NULL, 0, '', '2026-03-13 09:44:19', '2026-03-13 09:44:19'),
(75, 1, 'ORD-20260313-2745', NULL, 'dine_in', 'pos', 'preparing', 11, 1, 10, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', NULL, 0, '', '2026-03-13 09:44:31', '2026-03-14 15:04:26'),
(76, 5, 'ORD-20260313-2901', NULL, 'dine_in', 'pos', 'received', 12, 6, 26, NULL, '850.00', 'fixed', '0.00', '0.00', '42.50', '892.50', NULL, 0, '', '2026-03-13 09:49:36', '2026-03-13 09:49:36'),
(77, 1, 'ORD-20260314-8610', NULL, 'dine_in', 'pos', 'settled', 1, 1, 18, NULL, '280.00', 'fixed', '0.00', '0.00', '14.00', '294.00', 'cash', 0, '', '2026-03-14 12:07:59', '2026-03-14 12:59:21'),
(78, 1, 'ORD-20260314-6622', NULL, 'dine_in', 'pos', 'ready', 1, 1, 18, NULL, '100.00', 'fixed', '0.00', '0.00', '5.00', '105.00', NULL, 0, '', '2026-03-14 12:58:47', '2026-03-14 13:01:14'),
(79, 1, 'ORD-20260314-5600', NULL, 'dine_in', 'pos', 'received', 1, 1, 18, NULL, '220.00', 'fixed', '0.00', '0.00', '11.00', '231.00', NULL, 0, '', '2026-03-14 13:18:24', '2026-03-14 13:18:24'),
(80, 1, 'ORD-20260314-0532', NULL, 'dine_in', 'pos', 'received', 1, 1, 18, NULL, '120.00', 'fixed', '0.00', '0.00', '6.00', '126.00', NULL, 0, '', '2026-03-14 13:18:56', '2026-03-14 13:18:56'),
(81, 1, 'ORD-20260314-9641', NULL, 'dine_in', 'pos', 'received', 1, NULL, 27, NULL, '80.00', 'fixed', '0.00', '0.00', '0.00', '80.00', NULL, 0, '', '2026-03-14 13:21:31', '2026-03-14 13:21:31'),
(82, 1, 'ORD-20260314-4143', NULL, 'dine_in', 'pos', 'received', 1, 1, 13, NULL, '540.00', 'fixed', '0.00', '0.00', '27.00', '567.00', NULL, 0, '', '2026-03-14 15:04:00', '2026-03-14 15:04:00'),
(83, 1, 'ORD-20260314-0229', NULL, 'delivery', 'pos', 'settled', NULL, 1, 13, 2, '160.00', 'fixed', '0.00', '0.00', '8.00', '168.00', NULL, 0, '', '2026-03-14 15:07:44', '2026-03-14 15:07:59'),
(84, 1, 'ORD-20260314-8385', NULL, 'delivery', 'pos', 'settled', NULL, 1, 13, 2, '80.00', 'fixed', '0.00', '0.00', '4.00', '84.00', NULL, 0, '', '2026-03-14 15:08:12', '2026-03-14 15:08:37');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `item_name` varchar(150) NOT NULL,
  `item_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `total_price` decimal(10,2) NOT NULL,
  `notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_item_id`, `item_name`, `item_price`, `quantity`, `total_price`, `notes`) VALUES
(28, 24, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(29, 24, 9, 'Chicken Biryani', '280.00', 1, '280.00', ''),
(31, 25, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(32, 25, 3, 'Chicken Wings', '200.00', 1, '200.00', ''),
(33, 26, 5, 'Butter Chicken', '280.00', 1, '280.00', ''),
(34, 27, 5, 'Butter Chicken', '280.00', 1, '280.00', ''),
(35, 28, 9, 'Chicken Biryani', '280.00', 1, '280.00', ''),
(36, 28, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(60, 45, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(61, 46, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(62, 47, 17, 'Fresh Lime Soda', '60.00', 1, '60.00', ''),
(63, 48, 17, 'Fresh Lime Soda', '60.00', 1, '60.00', ''),
(64, 49, 8, 'Veg Biryani', '180.00', 1, '180.00', ''),
(65, 49, 9, 'Chicken Biryani', '280.00', 1, '280.00', ''),
(67, 50, 10, 'Veg Steam Momos', '100.00', 2, '200.00', ''),
(68, 50, 5, 'Butter Chicken', '280.00', 1, '280.00', ''),
(69, 51, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(70, 51, 17, 'Fresh Lime Soda', '60.00', 1, '60.00', ''),
(71, 52, 21, 'Brownie with Ice Cream', '120.00', 1, '120.00', ''),
(72, 53, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(73, 53, 9, 'Chicken Biryani', '280.00', 1, '280.00', ''),
(74, 54, 8, 'Veg Biryani', '180.00', 1, '180.00', ''),
(75, 55, 5, 'Butter Chicken', '280.00', 1, '280.00', ''),
(76, 55, 4, 'Mushroom Pepper Fry', '150.00', 1, '150.00', ''),
(77, 56, 17, 'Fresh Lime Soda', '60.00', 1, '60.00', ''),
(78, 57, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(79, 58, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(80, 59, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(81, 59, 17, 'Fresh Lime Soda', '60.00', 3, '180.00', ''),
(82, 59, 16, 'Mango Lassi', '90.00', 2, '180.00', ''),
(83, 60, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(84, 61, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(85, 62, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(86, 62, 9, 'Chicken Biryani', '280.00', 1, '280.00', ''),
(87, 63, 14, 'Masala Chai', '40.00', 1, '40.00', ''),
(88, 63, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(89, 64, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(90, 65, 6, 'Paneer Butter Masala', '220.00', 1, '220.00', ''),
(91, 66, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(92, 67, 1, 'Paneer Tikka', '180.00', 1, '180.00', ''),
(93, 68, 16, 'Mango Lassi', '90.00', 1, '90.00', ''),
(94, 69, 4, 'Mushroom Pepper Fry', '150.00', 1, '150.00', ''),
(95, 70, 5, 'Butter Chicken', '280.00', 1, '280.00', ''),
(96, 71, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(97, 72, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(98, 73, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(99, 74, 26, 'French Fries', '850.00', 1, '850.00', ''),
(100, 75, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(101, 76, 26, 'French Fries', '850.00', 1, '850.00', ''),
(102, 77, 9, 'Chicken Biryani', '280.00', 1, '280.00', ''),
(103, 78, 10, 'Veg Steam Momos', '100.00', 1, '100.00', ''),
(104, 79, 6, 'Paneer Butter Masala', '220.00', 1, '220.00', ''),
(105, 80, 2, 'Veg Spring Roll', '120.00', 1, '120.00', ''),
(106, 81, 15, 'Cold Coffee', '80.00', 1, '80.00', ''),
(107, 82, 8, 'Veg Biryani', '180.00', 1, '180.00', ''),
(108, 82, 7, 'Dal Tadka', '140.00', 1, '140.00', ''),
(109, 82, 6, 'Paneer Butter Masala', '220.00', 1, '220.00', ''),
(110, 83, 19, 'Gulab Jamun', '80.00', 1, '80.00', ''),
(111, 83, 25, 'Soda', '80.00', 1, '80.00', ''),
(112, 84, 19, 'Gulab Jamun', '80.00', 1, '80.00', '');

-- --------------------------------------------------------

--
-- Table structure for table `restaurants`
--

CREATE TABLE `restaurants` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `features` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurants`
--

INSERT INTO `restaurants` (`id`, `name`, `email`, `phone`, `address`, `is_active`, `features`, `created_at`) VALUES
(1, 'Spice Garden Restaurant', NULL, '+91 9876543210', '123 Food Street, Mumbai, India', 1, '{\"pos_terminal\":true,\"online_orders\":true,\"rider_portal\":true,\"orders\":true,\"dashboard\":true,\"menu_items\":true,\"categories\":true,\"dine_in\":true,\"takeaway\":true,\"delivery\":true,\"riders\":true,\"staff\":true,\"reports\":true,\"shifts\":true,\"settings\":true}', '2026-03-13 09:00:36'),
(5, 'Vedant\'s Restro', NULL, '9016991596', 'A-701 Brown Stone Nikol', 1, '{\"dine_in\":true,\"takeaway\":true,\"delivery\":true,\"online_orders\":true,\"reports\":true,\"rider_management\":true}', '2026-03-13 09:16:44'),
(6, 'Garden Cafe', NULL, '9016991596', 'A-701 Brown Stone Nikol', 1, '{\"dine_in\":true,\"takeaway\":true,\"delivery\":true,\"online_orders\":true,\"reports\":true,\"rider_management\":true}', '2026-03-13 10:00:44'),
(7, 'LogiPOS Cafe', NULL, '', '', 1, '{\"dine_in\":true,\"takeaway\":true,\"delivery\":true,\"online_orders\":true,\"reports\":true,\"rider_management\":true}', '2026-03-13 10:15:06'),
(8, 'Mukund\'s Restaurant', NULL, '9016991596', 'A-701 Brown Stone Nikol', 1, '{\"pos_terminal\":true,\"online_orders\":true,\"rider_portal\":true,\"orders\":true,\"dashboard\":true,\"menu_items\":true,\"categories\":true,\"dine_in\":true,\"takeaway\":true,\"delivery\":true,\"riders\":true,\"staff\":true,\"staff2\":true,\"reports\":true,\"shifts\":true,\"settings\":true}', '2026-03-14 03:58:03');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_tables`
--

CREATE TABLE `restaurant_tables` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `table_number` varchar(20) NOT NULL,
  `capacity` int(11) DEFAULT 4,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurant_tables`
--

INSERT INTO `restaurant_tables` (`id`, `restaurant_id`, `table_number`, `capacity`, `is_active`) VALUES
(1, 1, 'T1', 2, 1),
(2, 1, 'T2', 4, 1),
(3, 1, 'T3', 4, 1),
(4, 1, 'T4', 6, 1),
(5, 1, 'T5', 2, 1),
(6, 1, 'T6', 4, 1),
(7, 1, 'T7', 8, 1),
(8, 1, 'T8', 4, 1),
(9, 1, 'T9', 6, 1),
(10, 1, 'T10', 4, 1),
(11, 1, 'VIP 1', 5, 1),
(12, 5, 'T1', 4, 1),
(13, 7, 'Table 01', 4, 1),
(14, 7, 'Table 02', 4, 1),
(15, 7, 'Table 03', 2, 1),
(16, 8, 'Table 01', 4, 1),
(17, 8, 'Table 02', 4, 1),
(18, 8, 'Table 03', 2, 1);

-- --------------------------------------------------------

--
-- Table structure for table `riders`
--

CREATE TABLE `riders` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `login_id` varchar(50) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `pin` varchar(4) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `riders`
--

INSERT INTO `riders` (`id`, `restaurant_id`, `login_id`, `name`, `phone`, `pin`, `is_active`, `created_at`) VALUES
(1, 1, '1', 'Rahul Singh', '9876543001', '1111', 1, '2026-03-09 04:57:58'),
(2, 1, '2', 'Amit Kumar', '9876543002', '1234', 1, '2026-03-09 04:57:58'),
(3, 1, '3', 'Priya Sharma', '9876543003', NULL, 1, '2026-03-09 04:57:58'),
(5, 5, '1', 'John Doe', '+919016991596', '1234', 1, '2026-03-13 09:38:42');

-- --------------------------------------------------------

--
-- Table structure for table `rider_sessions`
--

CREATE TABLE `rider_sessions` (
  `id` int(11) NOT NULL,
  `rider_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_seen` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rider_sessions`
--

INSERT INTO `rider_sessions` (`id`, `rider_id`, `token`, `ip`, `created_at`, `last_seen`) VALUES
(1, 2, '0d94e4f802f4dcd3de87cab47d2ce229a3d570347a32e223b1e0232222b63230', '::1', '2026-03-13 05:34:29', '2026-03-13 05:34:29'),
(2, 2, 'a57f76aaac44e7a78e236bbb5eb82a163e4b71061f23b5eeb14c1ad7066e8704', '::1', '2026-03-13 05:38:54', '2026-03-13 05:38:54'),
(3, 2, 'c92267a033dbb2da6a276d8f17785ae591b621331177a4ffe72a91228d5ae9b1', '::1', '2026-03-13 05:43:21', '2026-03-13 05:43:21'),
(4, 2, 'e628480cd78960e2bcd13b2699d4d7b92d5f04b5f8764a57861d2e55009bb512', '::1', '2026-03-13 05:49:53', '2026-03-13 05:49:53'),
(5, 2, '45e89176642543ca999b1a1a15032dfe153c8d545b5d85300632f35ff8e6eb21', '::1', '2026-03-13 05:56:28', '2026-03-13 05:56:28'),
(6, 2, '9563854df81cedab322cd89d8e4a1b42618fce81abd4dd2ad5b6a5c06044d020', '::1', '2026-03-13 05:59:24', '2026-03-13 05:59:24'),
(7, 1, '59dbc5560eea0b486750c2b4c57563127fb5dc5386abcd60b13081af9ef63469', '::1', '2026-03-13 06:06:07', '2026-03-13 06:06:07'),
(8, 2, '5520bb217f29b4bcd7ec39e36c23aa910f73c501bdfa54ebc449873b068b1711', '::1', '2026-03-13 06:06:39', '2026-03-13 06:06:39'),
(9, 2, 'ad7b29e603c8640029bb1de4ed2677571bd80304872ae55a09cd5ea52ca11bfb', '::1', '2026-03-13 15:59:02', '2026-03-13 15:59:02'),
(10, 2, '0e32ed2af294bb376e6a6dfd9c9f14fb5a75e32657b227ad23845b85d677a898', '152.58.34.159', '2026-03-14 15:06:27', '2026-03-14 15:06:27'),
(11, 2, '858e17fa77c3cc4ebba23ba479a0d516b46864b1dfa127298b66f947ca096705', '152.59.38.106', '2026-04-01 14:16:07', '2026-04-01 14:16:07');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `key_name` varchar(100) NOT NULL,
  `key_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `restaurant_id`, `key_name`, `key_value`) VALUES
(1, 1, 'restaurant_name', 'Vedant\'s Garden Restaurant'),
(2, 1, 'currency_symbol', '₹'),
(3, 1, 'tax_rate', '5'),
(4, 1, 'tax_label', 'GST'),
(5, 1, 'address', '123 Food Street, Mumbai, India'),
(6, 1, 'phone', '+91 9876543210'),
(17, 5, 'restaurant_name', 'Vedant\'s Restro'),
(18, 5, 'currency_symbol', '₹'),
(19, 5, 'tax_rate', '5'),
(20, 5, 'tax_label', 'GST'),
(21, 5, 'address', 'A-701 Brown Stone Nikol'),
(22, 5, 'phone', '9016991596'),
(23, 6, 'restaurant_name', 'Garden Cafe'),
(24, 6, 'currency_symbol', '₹'),
(25, 6, 'tax_rate', '5'),
(26, 6, 'tax_label', 'GST'),
(27, 6, 'address', 'A-701 Brown Stone Nikol'),
(28, 6, 'phone', '9016991596'),
(29, 7, 'restaurant_name', 'LogiPOS Cafe'),
(30, 7, 'currency_symbol', '₹'),
(31, 7, 'tax_rate', '5'),
(32, 7, 'tax_label', 'GST'),
(33, 7, 'address', ''),
(34, 7, 'phone', ''),
(35, 7, 'theme_color', '#00b894'),
(36, 8, 'restaurant_name', 'Mukund\'s Restaurant'),
(37, 8, 'currency_symbol', '₹'),
(38, 8, 'tax_rate', '5'),
(39, 8, 'tax_label', 'GST'),
(40, 8, 'address', 'A-701 Brown Stone Nikol'),
(41, 8, 'phone', '9016991596'),
(42, 8, 'theme_color', '#00b894'),
(43, NULL, 'restaurant_name', 'Vedant\'s Garden Restaurant'),
(44, NULL, 'address', '123 Food Street, Mumbai, India'),
(45, NULL, 'phone', '+91 9876543210'),
(46, NULL, 'currency_symbol', '₹'),
(47, NULL, 'tax_rate', '5'),
(48, NULL, 'tax_label', '9465121'),
(49, NULL, 'restaurant_name', 'Vedant\'s Garden Restauran'),
(50, NULL, 'address', '123 Food Street, Mumbai, India'),
(51, NULL, 'phone', '+91 9876543210'),
(52, NULL, 'currency_symbol', '₹'),
(53, NULL, 'tax_rate', '5'),
(54, NULL, 'tax_label', 'GST');

-- --------------------------------------------------------

--
-- Table structure for table `shifts`
--

CREATE TABLE `shifts` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `rider_id` int(11) DEFAULT NULL,
  `start_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `end_time` timestamp NULL DEFAULT NULL,
  `status` enum('active','completed') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shifts`
--

INSERT INTO `shifts` (`id`, `restaurant_id`, `staff_id`, `rider_id`, `start_time`, `end_time`, `status`) VALUES
(2, 1, NULL, 2, '2026-03-13 05:46:05', '2026-03-13 05:46:17', 'completed'),
(3, 1, NULL, 2, '2026-03-13 05:49:23', '2026-03-13 05:49:31', 'completed'),
(4, 1, NULL, 2, '2026-03-13 05:49:39', '2026-03-13 05:55:05', 'completed'),
(5, 1, 4, NULL, '2026-03-13 05:55:53', '2026-03-13 07:03:39', 'completed'),
(6, 1, 2, NULL, '2026-03-13 05:56:51', '2026-03-13 07:03:16', 'completed'),
(7, 1, NULL, 2, '2026-03-13 05:58:25', '2026-03-13 05:58:55', 'completed'),
(8, 1, NULL, 2, '2026-03-13 05:58:58', '2026-03-13 05:59:45', 'completed'),
(9, 1, NULL, 2, '2026-03-13 06:00:07', '2026-03-13 07:02:39', 'completed'),
(10, 1, NULL, 1, '2026-03-13 06:06:08', '2026-03-13 07:03:36', 'completed'),
(11, 1, 4, NULL, '2026-03-13 07:21:40', '2026-03-13 07:28:25', 'completed'),
(12, 1, 2, NULL, '2026-03-13 07:28:31', '2026-03-13 07:32:34', 'completed'),
(13, 1, 4, NULL, '2026-03-13 07:30:05', '2026-03-13 07:38:21', 'completed'),
(14, 1, 2, NULL, '2026-03-13 07:40:07', '2026-03-13 07:48:22', 'completed'),
(15, 1, 4, NULL, '2026-03-13 08:06:43', '2026-03-13 08:06:54', 'completed'),
(16, 1, 4, NULL, '2026-03-13 08:07:34', '2026-03-13 08:07:59', 'completed'),
(17, 1, 4, NULL, '2026-03-13 08:09:47', '2026-03-13 08:10:50', 'completed'),
(18, NULL, 1, NULL, '2026-03-13 09:02:52', '2026-03-13 09:02:59', 'completed'),
(19, NULL, 6, NULL, '2026-03-13 09:31:18', '2026-03-13 09:31:43', 'completed'),
(20, NULL, NULL, 2, '2026-03-13 09:45:22', '2026-03-13 09:45:27', 'completed'),
(21, 5, NULL, 2, '2026-03-13 09:48:54', '2026-03-13 09:48:58', 'completed'),
(22, 5, 7, NULL, '2026-03-13 09:57:13', '2026-03-13 09:57:19', 'completed'),
(23, 6, 8, NULL, '2026-03-13 10:00:55', '2026-03-13 10:01:02', 'completed'),
(24, 6, 8, NULL, '2026-03-13 10:01:03', '2026-03-13 10:01:11', 'completed'),
(25, 1, 4, NULL, '2026-03-14 13:54:43', '2026-03-14 13:57:27', 'completed'),
(26, 1, 2, NULL, '2026-03-14 14:02:35', '2026-03-14 14:02:51', 'completed'),
(27, 1, 4, NULL, '2026-03-14 14:03:13', '2026-03-14 14:03:26', 'completed'),
(28, 1, NULL, 2, '2026-03-14 15:06:30', '2026-03-14 15:06:39', 'completed'),
(29, 1, NULL, 2, '2026-03-14 15:07:51', '2026-03-14 15:08:40', 'completed'),
(30, 1, NULL, 2, '2026-04-01 14:16:11', NULL, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) DEFAULT NULL,
  `login_id` varchar(50) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `pin` varchar(10) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(50) DEFAULT 'cashier',
  `shift_mandatory` tinyint(1) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `permissions` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `restaurant_id`, `login_id`, `name`, `pin`, `phone`, `role`, `shift_mandatory`, `is_active`, `created_at`, `permissions`) VALUES
(1, 1, '1', 'Admin', NULL, NULL, 'admin', 0, 1, '2026-03-09 06:39:05', NULL),
(2, 1, '2', 'Cashier 1', '1904', NULL, 'cashier', 1, 1, '2026-03-09 06:39:05', '[\"pos_terminal\",\"online_orders\",\"orders\",\"dashboard\",\"menu_items\",\"categories\",\"riders\",\"reports\"]'),
(3, 1, '3', 'Vedant', '1904', NULL, 'manager', 1, 1, '2026-03-09 06:47:49', '[\"pos_terminal\",\"online_orders\",\"orders\",\"rider_portal\",\"dashboard\",\"menu_items\",\"categories\",\"tables\",\"riders\",\"staff\",\"reports\",\"shifts\",\"settings\"]'),
(4, 1, '4', 'Vedant', '1904', NULL, 'waiter', 1, 1, '2026-03-09 06:48:14', '[\"pos_terminal\",\"orders\"]'),
(5, 1, '5', 'vedant', NULL, NULL, 'Supervisior', 0, 1, '2026-03-13 08:00:06', '[\"pos_terminal\",\"online_orders\",\"orders\",\"rider_portal\",\"dashboard\",\"menu_items\",\"categories\",\"tables\",\"riders\",\"staff\",\"reports\",\"shifts\",\"settings\"]'),
(6, 5, '1', 'vedant', NULL, NULL, 'admin', 0, 1, '2026-03-13 09:31:05', NULL),
(7, 5, '2', 'John doe', '1111', NULL, 'cashier', 1, 1, '2026-03-13 09:39:09', NULL),
(8, 6, '1', 'vedant', NULL, NULL, 'admin', 0, 1, '2026-03-13 10:00:45', NULL),
(9, 7, NULL, 'Vedant Founder', NULL, NULL, 'admin', 0, 1, '2026-03-13 10:15:07', NULL),
(10, 8, '1', 'mukund', NULL, NULL, 'admin', 0, 1, '2026-03-14 03:58:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `staff_sessions`
--

CREATE TABLE `staff_sessions` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `ip` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_seen` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_sessions`
--

INSERT INTO `staff_sessions` (`id`, `staff_id`, `token`, `ip`, `created_at`, `last_seen`) VALUES
(2, 4, '1d3181399e7c7e0f05a65e167b86dbf705c94ceab1e7288d0b1abfc1a40d0aba', '::1', '2026-03-09 06:55:20', '2026-03-09 06:55:20'),
(7, 1, 'c5d570df5b853378511adf7ca30c50f0d07559aeefafd19d4257211a8c383edc', '::1', '2026-03-09 06:56:37', '2026-03-09 07:04:56'),
(8, 2, 'b6502b0e52c57594f8c788cc489d1700c52ab4a9a8472a95f75c2e9f70aeeb12', '::1', '2026-03-09 07:03:15', '2026-03-09 07:04:57'),
(10, 1, '527508eb17fda9462d5764a0964fab9d60992cdd82841850e21dd9647ef761b5', '::1', '2026-03-09 07:09:08', '2026-03-09 07:59:31'),
(15, 1, '7f60ddf78fb7d395879d0130ad7201d3d2e5a61e4d89ee88b4c5e17fe371e42f', '::1', '2026-03-09 08:03:30', '2026-03-09 08:03:51'),
(18, 1, '93cca3c8533955008433f9e6e82d6912a772ca6d5414efad5e670e2ec4bdee29', '::1', '2026-03-09 08:34:09', '2026-03-09 08:43:06'),
(19, 1, 'eaa718bdf68bf1c69c1cebfef7e7c4b74d11be046d5f8d02776424d51fb8dd69', '::1', '2026-03-09 08:42:03', '2026-03-09 08:50:17'),
(20, 1, '3e5b71de8fc75d5b484bb4cdc70b820b937f4bdbb5fe08e55a4a75926abbf3fb', '::1', '2026-03-09 11:03:45', '2026-03-09 13:03:24'),
(22, 1, '4695b8297cb136f2e77c72d34d459b7d9b1bf2ed1ae1dd4722c417554c2ad367', '::1', '2026-03-09 11:12:03', '2026-03-09 11:12:26'),
(23, 1, '88ff0b999da55fcb4791de0f23bdc74e25da706d818aa8548d25f88eb06d6a73', '::1', '2026-03-09 11:26:38', '2026-03-09 11:27:33'),
(27, 1, '0c1619047e64ef5d75d3068cc89344f538042933adfa862821c14d52b402c21b', '::1', '2026-03-09 11:54:15', '2026-03-09 12:29:35'),
(28, 1, 'b382122269d501992b0927e6c7f0ec2df6fcebd80f3648c106099f0d160850b0', '::1', '2026-03-10 12:40:08', '2026-03-10 13:34:23'),
(31, 1, '1ae410912d477ac4dddb7fac2bac97552d3dd04a90ed237b5584cefc3f5aa4dd', '::1', '2026-03-13 05:17:02', '2026-03-13 05:17:02'),
(32, 1, '93d41a350210e5ceb50edc2acf8073222c9ff93b3cfa27e417273921944b5b46', '127.0.0.1', '2026-03-13 05:19:01', '2026-03-13 05:21:11'),
(33, 1, 'b7989b6d15b840b130f5354f88f908488aeae5af1a2a92632cd92ed64ccbacc1', '::1', '2026-03-13 05:31:48', '2026-03-13 05:32:08'),
(64, 4, '7b5da3d551c7783b159fcc9616047e0fd4e1289020d205423dc71cb22e817601', '::1', '2026-03-13 07:25:08', '2026-03-13 07:26:15'),
(76, 2, '09259ae703b91ea502af42e2e2dd4c828e97540787ee7afd0abb14d61f71cab4', '::1', '2026-03-13 07:40:07', '2026-03-13 07:42:20'),
(77, 5, '281edc5a5baaf22d0326b42cf3ba01ead0d6ae84cbd25eacfd2a10baddfc9e9e', '::1', '2026-03-13 08:00:27', '2026-03-13 08:00:47'),
(82, 5, '555066159dc113035ab0f7b6f7f821b1ec56c1d521a51aa9c9c969afa3169686', '::1', '2026-03-13 08:11:17', '2026-03-13 08:11:51'),
(89, 1, '9d788657675daab4fd58173c0addb030ea8bdcd1d40fd98ed7e11b93aa130964', '::1', '2026-03-13 09:34:05', '2026-03-13 09:44:44'),
(90, 1, '8270a7f25e67d62ccf7278f321bc4f69ee5aafd07f32fa0e4ce81ee7c41461a0', '::1', '2026-03-13 09:48:10', '2026-03-13 09:58:49'),
(95, 9, 'c3b8b130297e92f4fce684a0b75a3016f395b3627a52909eb14bbffc7f14ef3c', '::1', '2026-03-13 10:16:40', '2026-03-13 10:17:39'),
(96, 1, 'b34898c559e3e9b084008d2b79f3752c3056d7630d3eb0dc332764371d1027e1', '::1', '2026-03-13 15:58:43', '2026-03-13 16:01:24'),
(97, 1, '48e2db138c39b09320cdefb76f3b7240cff9d93c83186b00033ffd8471bf3192', '::1', '2026-03-13 16:27:17', '2026-03-13 16:29:52'),
(103, 10, 'bc4e5e6f2a0cae5be244621e5928d113de044c2e7dd3f8b7859bdde2806018ec', '::1', '2026-03-14 05:50:25', '2026-03-14 05:50:27'),
(104, 10, '132b677523142eb48f34330a8534cfc2e5e96ba85dd346180f3ff4dd763f76d6', '::1', '2026-03-14 05:50:44', '2026-03-14 05:56:31'),
(105, 10, '8781d6c1dabc4c0f5d75e18e5f16b883b6f10a025ae1d7a5c0c7548f194c620d', '::1', '2026-03-14 06:04:12', '2026-03-14 12:06:17'),
(112, 1, 'f5a593e1817725a753e830f43baaeacd86aa55fcab13e0a1a6c0a205963acd24', '::1', '2026-03-14 12:33:57', '2026-03-14 12:56:20'),
(116, 1, '917002dc034d27bf0030eb0e034b0999a6b4009bb0767ad196d3a4721c089339', '::1', '2026-03-14 12:47:57', '2026-03-14 12:48:12'),
(117, 8, 'c5b178eff5162e96b6f046d659e268c6b92ab80978d86352e15c8eeff1b356eb', NULL, '2026-03-14 12:52:03', '2026-03-14 12:52:03'),
(118, 10, '39ae2bff644f68de57a563acf6ed4d0ea2ade1ff5ca6a0a6aa1ce52e15cda93b', NULL, '2026-03-14 12:52:05', '2026-03-14 12:52:05'),
(119, 1, '933d02c06a9b98672ee57804edac9e66c7b1e0ef9db1d77180f460e98df98457', NULL, '2026-03-14 12:52:06', '2026-03-14 12:52:06'),
(125, 1, '89f8942d9dd733a7396a208d505543a7d0584066754447ee36dcf08a1242a0ae', '::1', '2026-03-14 12:53:59', '2026-03-14 12:57:34'),
(126, 6, 'd43f1416e2d8f4490f956be491cd34117b8e5bfbdf1ef707f615ca458b94302f', '::1', '2026-03-14 12:57:14', '2026-03-14 12:57:14'),
(127, 1, 'fc29ad010e6e330040ef5fb5554acdbedb04739133c3931229e52ded1285cfd6', '::1', '2026-03-14 12:58:00', '2026-03-14 13:19:55'),
(128, 6, 'efe8c64434ae234a04d4b8a6f4612fdbf2ebe65a11d8e524a8fe53de29282a5e', '::1', '2026-03-14 12:58:24', '2026-03-14 12:58:55'),
(129, 1, 'a1ebb3af3530126222aadb67ee9a117f1acdaa442104c14b9631c4418fa03b4d', '::1', '2026-03-14 13:20:19', '2026-03-14 13:21:45'),
(131, 10, '7bf9f13f20fa1750a5da1119d631312477f9e213a85e65670572f185f32ec7d3', '::1', '2026-03-14 13:23:26', '2026-03-14 13:23:30'),
(139, 1, '4348f5f35f96e35562b70c6fcb68fc99fe1c609b1c118ac61954f3aa565fa0dc', '49.36.117.126', '2026-03-15 03:05:23', '2026-03-15 05:51:58'),
(140, 1, 'd5fc7b3656879bda11f15f8425f7ca9fd4c01c94ac54b0eec80a318723e3cf88', '152.59.38.106', '2026-04-01 14:10:36', '2026-04-01 14:18:15');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_restaurant_access`
--
ALTER TABLE `admin_restaurant_access`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admin_res_unique` (`admin_id`,`restaurant_id`);

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `table_id` (`table_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `rider_id` (`rider_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `menu_item_id` (`menu_item_id`);

--
-- Indexes for table `restaurants`
--
ALTER TABLE `restaurants`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `riders`
--
ALTER TABLE `riders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `rider_sessions`
--
ALTER TABLE `rider_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `rider_id` (`rider_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_setting_per_restaurant` (`restaurant_id`,`key_name`);

--
-- Indexes for table `shifts`
--
ALTER TABLE `shifts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `rider_id` (`rider_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff_sessions`
--
ALTER TABLE `staff_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `staff_id` (`staff_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_restaurant_access`
--
ALTER TABLE `admin_restaurant_access`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT for table `restaurants`
--
ALTER TABLE `restaurants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `riders`
--
ALTER TABLE `riders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `rider_sessions`
--
ALTER TABLE `rider_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `shifts`
--
ALTER TABLE `shifts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `staff_sessions`
--
ALTER TABLE `staff_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=141;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `menu_items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`table_id`) REFERENCES `restaurant_tables` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`rider_id`) REFERENCES `riders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rider_sessions`
--
ALTER TABLE `rider_sessions`
  ADD CONSTRAINT `rider_sessions_ibfk_1` FOREIGN KEY (`rider_id`) REFERENCES `riders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `shifts`
--
ALTER TABLE `shifts`
  ADD CONSTRAINT `shifts_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `shifts_ibfk_2` FOREIGN KEY (`rider_id`) REFERENCES `riders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `staff_sessions`
--
ALTER TABLE `staff_sessions`
  ADD CONSTRAINT `staff_sessions_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
