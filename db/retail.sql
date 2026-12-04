-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 24, 2026 at 09:14 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `retail`
--

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `customer_type` enum('individual','retail_store') NOT NULL DEFAULT 'individual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `phone`, `email`, `created_at`, `customer_type`) VALUES
(1, 'Walk-in Customer', '09180000001', 'customer1@example.test', '2026-11-23 12:16:07', 'individual'),
(2, 'Neighborhood Store', '09180000002', 'customer2@example.test', '2026-11-23 12:16:07', 'individual'),
(3, 'Regular Customer', '09180000003', 'customer3@example.test', '2026-11-23 12:16:07', 'individual');

-- --------------------------------------------------------

--
-- Table structure for table `customer_accounts`
--

CREATE TABLE `customer_accounts` (
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_accounts`
--

INSERT INTO `customer_accounts` (`customer_id`, `email`, `password_hash`) VALUES
(1, 'customer1@example.test', '$2y$10$o6hPLmc5B07R2AWwz31dV.F/BVOn5xDOzChsyWZe3dE0TWJwNowIG');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(180) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'Other',
  `amount` decimal(12,2) NOT NULL,
  `expense_date` date NOT NULL,
  `notes` text DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`id`, `title`, `category`, `amount`, `expense_date`, `notes`, `user_id`, `created_at`) VALUES
(1, 'Store utilities', 'Utilities', 2225.00, '2026-06-15', 'Sample report data; not an actual business expense.', 2, '2026-11-23 12:16:07'),
(2, 'Packaging and supplies', 'Supplies', 795.00, '2026-06-16', 'Sample report data; not an actual business expense.', 3, '2026-11-23 12:16:07'),
(3, 'Store utilities', 'Utilities', 2150.00, '2026-07-15', 'Sample report data; not an actual business expense.', 1, '2026-11-23 12:16:07'),
(4, 'Packaging and supplies', 'Supplies', 760.00, '2026-07-16', 'Sample report data; not an actual business expense.', 2, '2026-11-23 12:16:07'),
(5, 'Store utilities', 'Utilities', 2075.00, '2026-08-15', 'Sample report data; not an actual business expense.', 3, '2026-11-23 12:16:07'),
(6, 'Packaging and supplies', 'Supplies', 725.00, '2026-08-16', 'Sample report data; not an actual business expense.', 1, '2026-11-23 12:16:07'),
(7, 'Store utilities', 'Utilities', 2000.00, '2026-09-15', 'Sample report data; not an actual business expense.', 2, '2026-11-23 12:16:07'),
(8, 'Packaging and supplies', 'Supplies', 690.00, '2026-09-16', 'Sample report data; not an actual business expense.', 3, '2026-11-23 12:16:07'),
(9, 'Store utilities', 'Utilities', 1925.00, '2026-10-15', 'Sample report data; not an actual business expense.', 1, '2026-11-23 12:16:07'),
(10, 'Packaging and supplies', 'Supplies', 655.00, '2026-10-16', 'Sample report data; not an actual business expense.', 2, '2026-11-23 12:16:07'),
(11, 'Store utilities', 'Utilities', 1850.00, '2026-11-23', 'Sample report data; not an actual business expense.', 3, '2026-11-23 12:16:07'),
(12, 'Packaging and supplies', 'Supplies', 620.00, '2026-11-23', 'Sample report data; not an actual business expense.', 1, '2026-11-23 12:16:07');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sku` varchar(80) NOT NULL,
  `name` varchar(180) NOT NULL,
  `category` varchar(100) NOT NULL DEFAULT 'General',
  `supplier_id` bigint(20) UNSIGNED DEFAULT NULL,
  `cost_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `selling_price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `reorder_level` int(10) UNSIGNED NOT NULL DEFAULT 5,
  `expiry_date` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `image` varchar(255) DEFAULT NULL,
  `brand_name` varchar(120) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `sku`, `name`, `category`, `supplier_id`, `cost_price`, `selling_price`, `stock_quantity`, `reorder_level`, `expiry_date`, `is_active`, `created_at`, `updated_at`, `image`, `brand_name`) VALUES
(1, 'RICE-001', 'Jasmine Rice 25kg', 'Rice & Grains', 1, 48.00, 62.00, 32, 8, '2026-12-10', 1, '2026-11-23 12:16:07', '2026-11-24 03:05:32', 'uploads/products/92b7ba737de524afa02c7581ac5b7475.jpg', NULL),
(2, 'OIL-001', 'Cooking Oil 1L', 'Pantry', 2, 78.00, 99.00, 15, 6, NULL, 1, '2026-11-23 12:16:07', '2026-11-24 05:04:15', NULL, NULL),
(3, 'MILK-001', 'Fresh Milk 1L', 'Dairy', 1, 82.00, 105.00, 0, 6, '2026-12-11', 1, '2026-11-23 12:16:07', '2026-11-24 04:43:14', NULL, NULL),
(4, 'MSB-026', 'Mega Sardines Box', 'Can Goods', 3, 22.00, 25.00, 30, 50, '2030-12-10', 1, '2026-11-24 02:58:55', '2026-11-24 03:08:00', 'uploads/products/ce9b7d53740dd8a00423b58d16f1829a.jpg', 'Mega Sardnines');

-- --------------------------------------------------------

--
-- Table structure for table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `supplier_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `request_id` char(32) NOT NULL,
  `status` enum('pending','received','cancelled') NOT NULL DEFAULT 'pending',
  `stock_receipt_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `supplier_id`, `product_id`, `user_id`, `quantity`, `request_id`, `status`, `stock_receipt_id`, `created_at`) VALUES
(1, 3, 4, 1, 5, '6f2f0150ddae5ac856a4b06ffc527144', 'received', 3, '2026-11-24 03:07:34'),
(2, 3, 4, 1, 15, 'b7f228723fd7b6ee6bda14c0685b521c', 'pending', NULL, '2026-11-24 03:08:36');

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `receipt_number` varchar(40) NOT NULL,
  `customer_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `cost_total` decimal(12,2) NOT NULL,
  `payment_method` enum('cash','gcash','card','bank_transfer') NOT NULL DEFAULT 'cash',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `receipt_number`, `customer_id`, `user_id`, `subtotal`, `total`, `cost_total`, `payment_method`, `created_at`) VALUES
(1, 'SB-2606-001', 1, 1, 124.00, 124.00, 96.00, 'gcash', '2026-06-06 02:15:00'),
(2, 'SB-2606-002', 2, 2, 297.00, 297.00, 234.00, 'card', '2026-06-20 03:15:00'),
(3, 'SB-2607-001', 3, 3, 105.00, 105.00, 82.00, 'cash', '2026-07-06 04:15:00'),
(4, 'SB-2607-002', 1, 1, 124.00, 124.00, 96.00, 'gcash', '2026-07-20 05:15:00'),
(5, 'SB-2608-001', 2, 2, 297.00, 297.00, 234.00, 'card', '2026-08-06 06:15:00'),
(6, 'SB-2608-002', 3, 3, 105.00, 105.00, 82.00, 'cash', '2026-08-20 07:15:00'),
(7, 'SB-2609-001', 1, 1, 124.00, 124.00, 96.00, 'gcash', '2026-09-06 08:15:00'),
(8, 'SB-2609-002', 2, 2, 297.00, 297.00, 234.00, 'card', '2026-09-20 09:15:00'),
(9, 'SB-2610-001', 3, 3, 105.00, 105.00, 82.00, 'cash', '2026-10-06 01:15:00'),
(10, 'SB-2610-002', 1, 1, 124.00, 124.00, 96.00, 'gcash', '2026-10-20 02:15:00'),
(11, 'SB-2611-001', 2, 2, 297.00, 297.00, 234.00, 'card', '2026-11-16 03:15:00'),
(12, 'SB-2611-002', 3, 3, 105.00, 105.00, 82.00, 'cash', '2026-11-23 04:15:00'),
(13, 'SB-261124-49719D', 3, 2, 12500.00, 12500.00, 11000.00, 'card', '2026-11-24 03:02:34');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sale_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `product_name` varchar(180) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `unit_cost` decimal(12,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `unit_cost`, `line_total`) VALUES
(1, 1, 1, 'Jasmine Rice 1kg', 2, 62.00, 48.00, 124.00),
(2, 2, 2, 'Cooking Oil 1L', 3, 99.00, 78.00, 297.00),
(3, 3, 3, 'Fresh Milk 1L', 1, 105.00, 82.00, 105.00),
(4, 4, 1, 'Jasmine Rice 1kg', 2, 62.00, 48.00, 124.00),
(5, 5, 2, 'Cooking Oil 1L', 3, 99.00, 78.00, 297.00),
(6, 6, 3, 'Fresh Milk 1L', 1, 105.00, 82.00, 105.00),
(7, 7, 1, 'Jasmine Rice 1kg', 2, 62.00, 48.00, 124.00),
(8, 8, 2, 'Cooking Oil 1L', 3, 99.00, 78.00, 297.00),
(9, 9, 3, 'Fresh Milk 1L', 1, 105.00, 82.00, 105.00),
(10, 10, 1, 'Jasmine Rice 1kg', 2, 62.00, 48.00, 124.00),
(11, 11, 2, 'Cooking Oil 1L', 3, 99.00, 78.00, 297.00),
(12, 12, 3, 'Fresh Milk 1L', 1, 105.00, 82.00, 105.00),
(13, 13, 4, 'Mega Sardines Box', 500, 25.00, 22.00, 12500.00);

-- --------------------------------------------------------

--
-- Table structure for table `stock_issues`
--

CREATE TABLE `stock_issues` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `reason` varchar(255) NOT NULL,
  `request_id` char(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_issues`
--

INSERT INTO `stock_issues` (`id`, `product_id`, `user_id`, `quantity`, `reason`, `request_id`, `created_at`) VALUES
(7, 3, 1, 5, 'product unavailable', 'e2ecc8446d472246a8b4703f4b780857', '2026-11-24 04:43:14'),
(8, 2, 1, 4, 'differnt brand', '2288a19379a3615fa373cc6d2f4782a7', '2026-11-24 05:04:15');

-- --------------------------------------------------------

--
-- Table structure for table `stock_receipts`
--

CREATE TABLE `stock_receipts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `reference` varchar(120) NOT NULL,
  `request_id` char(32) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_receipts`
--

INSERT INTO `stock_receipts` (`id`, `product_id`, `user_id`, `quantity`, `reference`, `request_id`, `created_at`) VALUES
(1, 2, 1, 1, '2', 'a8ca5f901b69578f1bd7601684ddfc46', '2026-11-23 14:40:17'),
(2, 4, 1, 25, '787899', '195b45ee6c79056828403c8b56495229', '2026-11-24 03:00:30'),
(3, 4, 1, 5, '787899', '8594e335f43b9b3e1c6893db7382c422', '2026-11-24 03:08:00');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `contact_person` varchar(120) DEFAULT NULL,
  `phone` varchar(40) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `logo` varchar(255) DEFAULT NULL,
  `partner_type` enum('supplier','distributor') NOT NULL DEFAULT 'supplier',
  `address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `phone`, `email`, `created_at`, `logo`, `partner_type`, `address`) VALUES
(1, 'Island Wholesale', 'Sample Contact', '09170000001', 'island@example.test', '2026-11-23 12:16:07', NULL, 'supplier', NULL),
(2, 'Market Supply Co.', 'Sample Contact', '09170000002', 'market@example.test', '2026-11-23 12:16:07', NULL, 'supplier', NULL),
(3, 'Mega Sardines', 'John Doe', '09066654881', 'doeailoces@gmail.com', '2026-11-24 02:51:54', 'uploads/suppliers/223210c2d3d297e1003f1d50f39c7db6.jpg', 'supplier', 'Ecozone, Ayala Zamboanga City Philippines 7000');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','staff') NOT NULL DEFAULT 'staff',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `is_active`, `created_at`, `profile_image`) VALUES
(1, 'GCF.Net', 'celsovailoces@zppsu.edu.ph', '$2y$10$3RjgJH.A40oh4dk2itu4dOASs2C9sx6GVFJm5.YG8CPyXIGY/NXoi', 'admin', 1, '2026-11-23 12:04:41', 'uploads/profiles/ec716f61e39e4473c1f6a216390b54f4.png'),
(2, 'Dulce Dela Cruz', 'delacruz@gmail.com', '$2y$10$q3OA9EJ7SPlbWZlXfYPJt.jB8nXcxS0Wn9tbixOVFoGX.QlRAn0sG', 'staff', 1, '2026-11-23 12:18:59', NULL),
(3, 'Ronalyn Villagracia', 'villagracia@gmail.com', '$2y$10$FJuHMTtTRbYna4AI7GSLJuzdHePbUBMtzKTaTz8XXVlHRVEwfxJoy', 'staff', 1, '2026-11-23 12:20:52', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_accounts`
--
ALTER TABLE `customer_accounts`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_expenses_user` (`user_id`),
  ADD KEY `idx_expenses_date` (`expense_date`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `fk_products_supplier` (`supplier_id`),
  ADD KEY `idx_products_name` (`name`),
  ADD KEY `idx_products_stock` (`stock_quantity`,`reorder_level`),
  ADD KEY `idx_products_expiry` (`expiry_date`);

--
-- Indexes for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD UNIQUE KEY `stock_receipt_id` (`stock_receipt_id`),
  ADD KEY `status` (`status`,`id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_number` (`receipt_number`),
  ADD KEY `fk_sales_customer` (`customer_id`),
  ADD KEY `fk_sales_user` (`user_id`),
  ADD KEY `idx_sales_created_at` (`created_at`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_sale_items_sale` (`sale_id`),
  ADD KEY `idx_sale_items_product` (`product_id`);

--
-- Indexes for table `stock_issues`
--
ALTER TABLE `stock_issues`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `request_id` (`request_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `stock_issues`
--
ALTER TABLE `stock_issues`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customer_accounts`
--
ALTER TABLE `customer_accounts`
  ADD CONSTRAINT `customer_accounts_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `fk_expenses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `purchase_orders_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `purchase_orders_ibfk_4` FOREIGN KEY (`stock_receipt_id`) REFERENCES `stock_receipts` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_sales_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `fk_sale_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `fk_sale_items_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_issues`
--
ALTER TABLE `stock_issues`
  ADD CONSTRAINT `stock_issues_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `stock_issues_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  ADD CONSTRAINT `stock_receipts_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `stock_receipts_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
