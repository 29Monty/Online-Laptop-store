-- Complete Database Schema for Laptop Store E-commerce
-- Run this SQL script to create all necessary tables

CREATE DATABASE IF NOT EXISTS `laptop-store` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `laptop-store`;

-- Users table
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL UNIQUE,
  `email` varchar(100) NOT NULL UNIQUE,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `zip_code` varchar(10) DEFAULT NULL,
  `country` varchar(50) DEFAULT 'USA',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categories table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Products table
CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `short_description` varchar(500) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `sku` varchar(100) UNIQUE DEFAULT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `category` varchar(100) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `brand` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `processor` varchar(100) DEFAULT NULL,
  `ram` varchar(50) DEFAULT NULL,
  `storage` varchar(100) DEFAULT NULL,
  `graphics` varchar(100) DEFAULT NULL,
  `screen_size` varchar(50) DEFAULT NULL,
  `operating_system` varchar(50) DEFAULT NULL,
  `weight` varchar(50) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `warranty` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `gallery` text DEFAULT NULL, -- JSON array of additional images
  `features` text DEFAULT NULL, -- JSON array of features
  `specifications` text DEFAULT NULL, -- JSON object of detailed specs
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Cart table
CREATE TABLE IF NOT EXISTS `cart` (
  `cart_id` int(11) NOT NULL AUTO_INCREMENT,
  `user` int(11) NOT NULL,
  `item` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_id`),
  KEY `user` (`user`),
  KEY `item` (`item`),
  FOREIGN KEY (`user`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`item`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Orders table
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL UNIQUE,
  `status` enum('pending','processing','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
  `total_amount` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax_amount` decimal(10,2) DEFAULT 0.00,
  `shipping_amount` decimal(10,2) DEFAULT 0.00,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `shipping_address` text NOT NULL,
  `billing_address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Order items table
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Wishlist table
CREATE TABLE IF NOT EXISTS `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_product` (`user_id`, `product_id`),
  KEY `user_id` (`user_id`),
  KEY `product_id` (`product_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Reviews table
CREATE TABLE IF NOT EXISTS `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL CHECK (rating >= 1 AND rating <= 5),
  `title` varchar(255) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `is_approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`),
  KEY `user_id` (`user_id`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Coupons table
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL UNIQUE,
  `type` enum('percentage','fixed') NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `minimum_amount` decimal(10,2) DEFAULT 0.00,
  `usage_limit` int(11) DEFAULT NULL,
  `used_count` int(11) DEFAULT 0,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert sample categories
INSERT INTO `categories` (`name`, `description`, `is_active`) VALUES
('Gaming Laptops', 'High-performance laptops for gaming enthusiasts', 1),
('Business Laptops', 'Professional laptops for business and productivity', 1),
('Ultrabooks', 'Thin and lightweight laptops for portability', 1),
('Budget Laptops', 'Affordable laptops for everyday use', 1),
('Workstations', 'Powerful laptops for creative professionals', 1);

-- Insert sample products
INSERT INTO `products` (`name`, `description`, `short_description`, `price`, `sale_price`, `sku`, `stock_quantity`, `category`, `brand`, `model`, `processor`, `ram`, `storage`, `graphics`, `screen_size`, `operating_system`, `weight`, `color`, `warranty`, `image`, `is_featured`, `is_active`) VALUES
('ASUS ROG Strix G15', 'High-performance gaming laptop with AMD Ryzen 7 processor and NVIDIA RTX 3060 graphics card. Perfect for gaming and content creation.', 'Gaming laptop with RTX 3060 and Ryzen 7', 1299.99, 1199.99, 'ASUS-ROG-G15-001', 15, 'Gaming Laptops', 'ASUS', 'ROG Strix G15', 'AMD Ryzen 7 5800H', '16GB DDR4', '512GB NVMe SSD', 'NVIDIA RTX 3060', '15.6" FHD 144Hz', 'Windows 11', '2.3 kg', 'Eclipse Gray', '2 Years', 'asus-rog-strix-g15.jpg', 1, 1),

('Dell XPS 13', 'Premium ultrabook with Intel Core i7 processor and stunning InfinityEdge display. Ultra-portable design for professionals.', 'Premium ultrabook with InfinityEdge display', 1499.99, NULL, 'DELL-XPS13-001', 20, 'Ultrabooks', 'Dell', 'XPS 13', 'Intel Core i7-1165G7', '16GB LPDDR4x', '512GB NVMe SSD', 'Intel Iris Xe', '13.3" FHD+', 'Windows 11', '1.2 kg', 'Platinum Silver', '3 Years', 'dell-xps-13.jpg', 1, 1),

('HP Pavilion 15', 'Affordable laptop perfect for students and everyday computing. Great balance of performance and value.', 'Budget-friendly laptop for everyday use', 649.99, 599.99, 'HP-PAV15-001', 25, 'Budget Laptops', 'HP', 'Pavilion 15', 'Intel Core i5-1135G7', '8GB DDR4', '256GB NVMe SSD', 'Intel Iris Xe', '15.6" FHD', 'Windows 11', '1.75 kg', 'Natural Silver', '1 Year', 'hp-pavilion-15.jpg', 0, 1),

('MacBook Pro 14"', 'Apple MacBook Pro with M2 Pro chip. Professional-grade performance for creative workflows and development.', 'MacBook Pro with M2 Pro chip', 2399.99, NULL, 'APPLE-MBP14-001', 10, 'Workstations', 'Apple', 'MacBook Pro 14"', 'Apple M2 Pro', '16GB Unified Memory', '512GB SSD', 'Apple M2 Pro GPU', '14.2" Liquid Retina XDR', 'macOS', '1.6 kg', 'Space Gray', '1 Year', 'macbook-pro-14.jpg', 1, 1),

('Lenovo ThinkPad X1 Carbon', 'Business ultrabook with enterprise-grade security and durability. Perfect for professionals on the go.', 'Enterprise ultrabook with premium build', 1899.99, 1799.99, 'LENOVO-X1C-001', 12, 'Business Laptops', 'Lenovo', 'ThinkPad X1 Carbon', 'Intel Core i7-1165G7', '16GB LPDDR4x', '1TB NVMe SSD', 'Intel Iris Xe', '14" WUXGA', 'Windows 11 Pro', '1.13 kg', 'Black', '3 Years', 'lenovo-thinkpad-x1.jpg', 1, 1),

('MSI Creator Z16', 'Content creation laptop with RTX 3070 Ti and 4K display. Designed for video editing and 3D rendering.', 'Creator laptop with 4K display and RTX 3070 Ti', 2299.99, NULL, 'MSI-CZ16-001', 8, 'Workstations', 'MSI', 'Creator Z16', 'Intel Core i7-11800H', '32GB DDR4', '1TB NVMe SSD', 'NVIDIA RTX 3070 Ti', '16" 4K UHD+', 'Windows 11', '2.2 kg', 'Lunar Gray', '2 Years', 'msi-creator-z16.jpg', 0, 1);

-- Insert sample coupon
INSERT INTO `coupons` (`code`, `type`, `value`, `minimum_amount`, `usage_limit`, `expires_at`, `is_active`) VALUES
('WELCOME10', 'percentage', 10.00, 500.00, 100, DATE_ADD(NOW(), INTERVAL 30 DAY), 1),
('SAVE50', 'fixed', 50.00, 200.00, 50, DATE_ADD(NOW(), INTERVAL 15 DAY), 1);