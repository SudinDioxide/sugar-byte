-- ============================================================================
-- Sugar Byte E-Commerce Database Schema & Seed Data
-- Target DBMS: MySQL 8.0+ / MariaDB 10.4+ (XAMPP Localhost)
-- UN SDG 9 (Target 9.c) & Academic Web Development Standards
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `sugar_byte_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sugar_byte_db`;

-- Drop tables in reverse dependency order for clean re-import
DROP TABLE IF EXISTS `community_feedback`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) NOT NULL DEFAULT '',
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `role` ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Categories Table
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(80) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_categories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Products Table
-- ----------------------------------------------------------------------------
CREATE TABLE `products` (
  `product_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(140) NOT NULL,
  `description` TEXT NOT NULL,
  `price` DECIMAL(8,2) NOT NULL,
  `calories` INT UNSIGNED NOT NULL DEFAULT 0,
  `allergens` VARCHAR(180) NOT NULL DEFAULT 'None',
  `spice_or_flavor_options` VARCHAR(255) NOT NULL DEFAULT 'Standard',
  `image_path` VARCHAR(255) NOT NULL,
  `stock_qty` INT UNSIGNED NOT NULL DEFAULT 0,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `idx_products_category` (`category_id`),
  KEY `idx_products_featured` (`is_featured`),
  CONSTRAINT `fk_products_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Orders Table
-- ----------------------------------------------------------------------------
CREATE TABLE `orders` (
  `order_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `order_code` VARCHAR(24) NOT NULL,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `delivery_method` ENUM('Campus/Local Pickup', 'Standard Delivery') NOT NULL DEFAULT 'Campus/Local Pickup',
  `delivery_address` VARCHAR(255) NOT NULL DEFAULT '',
  `status` ENUM('Pending', 'Preparing', 'Ready', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Pending',
  `order_notes` VARCHAR(255) NOT NULL DEFAULT '',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `uq_orders_code` (`order_code`),
  KEY `idx_orders_user` (`user_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `fk_orders_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Order Items Table
-- ----------------------------------------------------------------------------
CREATE TABLE `order_items` (
  `order_item_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL,
  `product_id` INT UNSIGNED NOT NULL,
  `selected_option` VARCHAR(100) NOT NULL DEFAULT 'Standard',
  `quantity` INT UNSIGNED NOT NULL DEFAULT 1,
  `unit_price` DECIMAL(8,2) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  KEY `idx_order_items_order` (`order_id`),
  KEY `idx_order_items_product` (`product_id`),
  CONSTRAINT `fk_order_items_order`
    FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product`
    FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
    ON DELETE RESTRICT
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Community Feedback & SDG 9.c Accessibility Tracker Table
-- ----------------------------------------------------------------------------
CREATE TABLE `community_feedback` (
  `feedback_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `sender_name` VARCHAR(120) NOT NULL,
  `feedback_type` ENUM(
    'Product Review',
    'OKU / Accessibility Issue',
    'Low-Bandwidth / Tech Feedback',
    'Delivery Coverage Request'
  ) NOT NULL,
  `subject` VARCHAR(160) NOT NULL,
  `message` TEXT NOT NULL,
  `rating` TINYINT UNSIGNED NULL,
  `admin_reply` TEXT NULL,
  `status` ENUM('Open', 'In Progress', 'Resolved') NOT NULL DEFAULT 'Open',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`feedback_id`),
  KEY `idx_feedback_user` (`user_id`),
  KEY `idx_feedback_type` (`feedback_type`),
  KEY `idx_feedback_status` (`status`),
  CONSTRAINT `fk_feedback_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data
-- ============================================================================

-- Seed Users:
-- Note: On first page load, config/db.php replaces SEED_NEEDS_HASH:* markers
-- with PHP's native password_hash(..., PASSWORD_DEFAULT) so credentials work
-- immediately with password_verify() on any PHP 8+ environment.
--   Admin:    admin@sugarbyte.my / Admin@1234
--   Customer: alia@student.my  / Customer@1234
INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `phone`, `address`, `role`) VALUES
(1, 'Sugar Byte Admin', 'admin@sugarbyte.my', 'SEED_NEEDS_HASH:Admin@1234', '012-3456789', 'Sugar Byte Kitchen, Block B Campus Hub', 'admin'),
(2, 'Alia Nuraini', 'alia@student.my', 'SEED_NEEDS_HASH:Customer@1234', '019-8765432', 'Kolej Kediaman Tun Fatimah, Parit Raja', 'customer');

-- Seed Categories
INSERT INTO `categories` (`category_id`, `name`, `slug`, `description`) VALUES
(1, 'Donut Bytes', 'donut-bytes', 'Bite-sized warm artisanal donut balls tossed in signature glazes and toppings, packed fresh in 6-pc or 12-pc boxes.'),
(2, 'Corn Cups', 'corn-cups', 'Steaming sweet golden kernel corn cups tossed with savory, cheesy, or sweet-heat seasonings.'),
(3, 'Japanese Curry Rice', 'japanese-curry-rice', 'Slow-simmered aromatic Japanese curry over fluffy steamed short-grain rice with crispy Halal proteins or tofu.');

-- Seed Products (12 Signature Items)
INSERT INTO `products` (
  `product_id`, `category_id`, `name`, `description`, `price`, `calories`,
  `allergens`, `spice_or_flavor_options`, `image_path`, `stock_qty`, `is_featured`
) VALUES
-- Category 1: Donut Bytes
(1, 1, 'Classic Cinnamon Sugar Bytes',
 'Fluffy golden mini donut bytes rolled warm in aromatic Ceylon cinnamon and fine cane sugar. Lightly crisp outside, pillowy inside.',
 8.90, 320, 'Wheat, Milk, Eggs', '6-pc Box, 12-pc Box (+RM 6.00)', 'assets/images/donut-cinnamon.svg', 38, 1),

(2, 1, 'Belgian Chocolate Drizzle Bytes',
 'Warm brioche donut bytes generously drizzled with rich 54% Belgian dark chocolate ganache and cocoa nibs.',
 10.90, 390, 'Wheat, Milk, Eggs, Soy', '6-pc Box, 12-pc Box (+RM 7.50)', 'assets/images/donut-chocolate.svg', 30, 1),

(3, 1, 'Matcha White Choc Bytes',
 'Soft donut bytes glazed in ceremonial-grade Uji matcha cream and finished with silky white chocolate ribbons.',
 11.50, 370, 'Wheat, Milk, Eggs, Soy', '6-pc Box, 12-pc Box (+RM 8.00)', 'assets/images/donut-matcha.svg', 24, 0),

(4, 1, 'Salted Caramel Crunch Bytes',
 'Bite-sized donuts coated in house-cooked burnt caramel glaze, sea salt flakes, and toasted biscuit crunch.',
 11.90, 410, 'Wheat, Milk, Eggs', '6-pc Box, 12-pc Box (+RM 8.00)', 'assets/images/donut-caramel.svg', 18, 1),

-- Category 2: Corn Cups
(5, 2, 'Classic Butter & Salt Sweet Corn Cup',
 'Steamed Grade-A sweet corn kernels folded with creamy cultured butter and a pinch of flaky sea salt.',
 5.50, 210, 'Milk', 'Regular Cup, Jumbo Cup', 'assets/images/corn-classic.svg', 45, 1),

(6, 2, 'Cheesy Jalapeño Corn Cup',
 'Warm sweet corn smothered in velvety aged cheddar sauce and topped with pickled jalapeño slices for a tangy kick.',
 7.50, 290, 'Milk', 'Mild Jalapeño, Extra Spicy Jalapeño', 'assets/images/corn-jalapeno.svg', 28, 0),

(7, 2, 'Spicy Korean BBQ Corn Cup',
 'Sweet corn tossed in smoky gochujang-inspired Korean BBQ glaze, toasted sesame seeds, and spring onions.',
 7.90, 275, 'Soy, Sesame, Wheat', 'Medium Heat, Fiery Heat', 'assets/images/corn-korean.svg', 22, 1),

(8, 2, 'Honey Butter Milk Corn Cup',
 'Creamy sweet corn glazed with wildflower honey, whipped butter, and a drizzle of sweetened condensed milk.',
 6.90, 260, 'Milk', 'Regular Sweetness, Light Honey', 'assets/images/corn-honey.svg', 34, 0),

-- Category 3: Japanese Curry Rice
(9, 3, 'Chicken Katsu Japanese Curry Rice',
 'Crispy panko-breaded Halal chicken cutlet sliced over steamed Japanese rice with rich 18-spice curry, carrots, and potatoes.',
 15.90, 680, 'Wheat, Soy, Sesame', 'Mild, Medium, Spicy', 'assets/images/curry-katsu.svg', 26, 1),

(10, 3, 'Crispy Karaage Curry Rice',
 'Juicy ginger-garlic marinated Japanese fried chicken bites paired with slow-simmered golden curry and pickled radish.',
 15.50, 650, 'Wheat, Soy, Eggs', 'Mild, Medium, Spicy', 'assets/images/curry-karaage.svg', 20, 0),

(11, 3, 'Beef Croquette Japanese Curry Rice',
 'Two golden-fried Hokkaido-style spiced beef and potato korokke served alongside velvety Japanese curry rice.',
 16.50, 710, 'Wheat, Milk, Soy, Eggs', 'Mild, Medium, Spicy', 'assets/images/curry-croquette.svg', 7, 1),

(12, 3, 'Vegetable & Tofu Japanese Curry Rice',
 'Plant-forward crispy organic tofu, roasted pumpkin, eggplant, and edamame in our signature dairy-free Japanese curry.',
 13.90, 520, 'Soy, Wheat', 'Mild, Medium, Spicy', 'assets/images/curry-tofu.svg', 19, 0);

-- Seed Sample Orders
INSERT INTO `orders` (`order_id`, `user_id`, `order_code`, `total_amount`, `delivery_method`, `delivery_address`, `status`, `order_notes`, `created_at`) VALUES
(1, 2, 'SB-2026-1001', 26.80, 'Campus/Local Pickup', 'Sugar Byte Kitchen, Block B Campus Hub', 'Completed', 'Extra napkins please', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 2, 'SB-2026-1002', 22.00, 'Standard Delivery', 'Kolej Kediaman Tun Fatimah, Parit Raja', 'Ready', 'Call upon arrival at guardhouse', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 2, 'SB-2026-1003', 15.90, 'Campus/Local Pickup', 'Sugar Byte Kitchen, Block B Campus Hub', 'Pending', 'Less rice, extra curry sauce', NOW());

-- Seed Order Items
INSERT INTO `order_items` (`order_id`, `product_id`, `selected_option`, `quantity`, `unit_price`) VALUES
(1, 9, 'Medium', 1, 15.90),
(1, 2, '6-pc Box', 1, 10.90),
(2, 11, 'Spicy', 1, 16.50),
(2, 5, 'Regular Cup', 1, 5.50),
(3, 9, 'Mild', 1, 15.90);

-- Seed Community Feedback & SDG 9.c Tracker Items
INSERT INTO `community_feedback` (`user_id`, `sender_name`, `feedback_type`, `subject`, `message`, `rating`, `admin_reply`, `status`, `created_at`) VALUES
(2, 'Alia Nuraini', 'Product Review', 'Chicken Katsu Curry is super crispy!',
 'Ordered the Medium spice Chicken Katsu Japanese Curry Rice for lunch. Even after 15 minutes of pickup, the panko crust stayed crunchy and the curry was rich.',
 5, 'Thank you Alia! We double-fry our katsu right before packing so it stays crispy.', 'Resolved', DATE_SUB(NOW(), INTERVAL 4 DAY)),

(NULL, 'Hafizuddin (Screen Reader User)', 'OKU / Accessibility Issue', 'Keyboard focus indicator on cart quantity buttons',
 'Tested the site using NVDA and Tab navigation. Would love an even clearer high-contrast outline when tabbing through the cart and utility bar.',
 NULL, 'Added 3px high-contrast focus-visible rings and a dedicated WCAG AAA High-Contrast Mode toggle in the top utility bar.', 'Resolved', DATE_SUB(NOW(), INTERVAL 3 DAY)),

(NULL, 'Siti Mariam (Kampung Parit Bengkok)', 'Low-Bandwidth / Tech Feedback', 'Lite Mode works smoothly on 2G/3G rural signal',
 'My hostel edge connection drops below 300 kbps at night. Switching on Lite Mode hid the heavy graphics and let me place my Donut Bytes order in under 5 seconds.',
 5, 'Glad to hear Lite Mode helped! We also keep all product SVGs under 3 KB so even Standard Mode stays fast.', 'Resolved', DATE_SUB(NOW(), INTERVAL 2 DAY)),

(NULL, 'Daniel Tan', 'Delivery Coverage Request', 'Add pickup locker at Taman Universiti',
 'Many off-campus students live in Taman Universiti. Could Sugar Byte add an evening pickup drop-off point near the main bus stop?',
 NULL, 'We are currently evaluating a 6:00 PM campus-shuttle drop-off pilot at Taman Universiti starting next month.', 'In Progress', DATE_SUB(NOW(), INTERVAL 1 DAY)),

(NULL, 'Nurul Izzah', 'Product Review', 'Salted Caramel Crunch Bytes are addictive',
 'The balance of sea salt and warm caramel glaze on the 6-pc box is spot on. Hope you add a 12-pc party combo soon!',
 5, NULL, 'Open', NOW());
