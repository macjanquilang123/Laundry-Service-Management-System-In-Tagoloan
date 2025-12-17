-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2025 at 04:40 AM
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
-- Database: `lsms`
--

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `total_orders` int(11) DEFAULT 0,
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `phone_number`, `password`, `address`, `total_orders`, `status`, `created_at`) VALUES
(14, 'justin bredondo ', '09676651082', '$2y$10$Y0.l3IhE9ML4vE0PNI3t3.aTYNdxYxj3pbLGIbikbhYy7SBDKmoK2', 'sanmartin', 2, 'Active', '2025-12-06 11:19:56'),
(15, 'glen mark monares ', '09631374632', '$2y$10$JFwedPmZ2d4Kt0Q2XtUme.SMl31Id.Pkt2DsGNKrKSMo8e/5jprGa', 'agusan,balubal', 1, 'Active', '2025-12-06 11:34:53'),
(16, 'justin bregundo', '09123456789', '$2y$10$XtkjCi9zHTqBhI/4J0qObea.xocinAEwxOpMGw7Sn5Wr0uQxwALZC', 'tagoloan ', 1, 'Active', '2025-12-06 12:29:26'),
(17, 'vivian tecson ', '09987654321', '$2y$10$RJhnkS59ju0uDKdZ2IKFgu26F2DkZliNx1MQhbBxKwMst1zDwzw0O', 'sta ana tagoloan ', 1, 'Active', '2025-12-07 03:35:28');

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `item_id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `stock_level` decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit` varchar(20) NOT NULL,
  `cost_per_unit` decimal(10,2) NOT NULL DEFAULT 0.00,
  `low_stock_threshold` decimal(10,2) NOT NULL DEFAULT 5.00,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`item_id`, `item_name`, `stock_level`, `unit`, `cost_per_unit`, `low_stock_threshold`, `updated_at`) VALUES
(1, 'downy', 19.00, 'pcs', 12.00, 5.00, '2025-12-05 08:03:07'),
(2, 'Premium Detergent (Ariel/Tide)', 9.00, 'pcs', 12.00, 5.00, '2025-12-05 15:32:14'),
(3, 'Detergent Powder', 16.00, 'kg', 60.00, 5.00, '2025-12-05 15:37:15'),
(4, 'Fabric Conditioner', 5.00, 'Liters', 150.00, 1.00, '2025-12-05 08:18:56'),
(5, 'Bleach', 10.00, 'Liters', 50.00, 1.00, '2025-12-05 13:07:01'),
(6, 'Premium Detergent (Ariel/Tide/downy)', 493.00, 'Liters', 20.00, 5.00, '2025-12-06 12:29:26');

-- --------------------------------------------------------

--
-- Table structure for table `laundry_orders`
--

CREATE TABLE `laundry_orders` (
  `order_id` int(11) NOT NULL COMMENT 'Unique ID para sa bawat order',
  `customer_id` int(11) DEFAULT NULL COMMENT 'Reference ID sa Customer table (kung meron)',
  `full_name` varchar(255) NOT NULL COMMENT 'Pangalan ng customer',
  `contact` varchar(50) NOT NULL COMMENT 'Contact number ng customer',
  `address` text DEFAULT NULL COMMENT 'Complete address ng customer (Optional)',
  `service_type` varchar(100) NOT NULL COMMENT 'Uri ng serbisyo (e.g., WashDryFold, PerKilo)',
  `weight_kg` decimal(10,2) NOT NULL COMMENT 'Timbang ng labada sa kilo',
  `due_date` datetime NOT NULL COMMENT 'Target na oras at petsa ng pag-kuha',
  `notes` text DEFAULT NULL COMMENT 'Special instructions/remarks',
  `status` enum('Pending','Received','Sorting','Washing','Drying','Ironing','Ready for Pickup','Completed','Cancelled') DEFAULT 'Pending',
  `total_amount` decimal(10,2) DEFAULT NULL COMMENT 'Kalkuladong kabuuang presyo',
  `created_at` datetime NOT NULL DEFAULT current_timestamp() COMMENT 'Petsa at oras ng pag-gawa ng order',
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Petsa at oras ng huling pag-update',
  `created_by` varchar(100) DEFAULT NULL COMMENT 'User na gumawa ng order',
  `payment_method` varchar(50) NOT NULL,
  `amount_paid_recorded` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Naglalaman ng lahat ng order ng labada';

--
-- Dumping data for table `laundry_orders`
--

INSERT INTO `laundry_orders` (`order_id`, `customer_id`, `full_name`, `contact`, `address`, `service_type`, `weight_kg`, `due_date`, `notes`, `status`, `total_amount`, `created_at`, `updated_at`, `created_by`, `payment_method`, `amount_paid_recorded`) VALUES
(1, NULL, 'aaa', '12323', 'adsadasd', 'WashDryFold', 123.00, '2025-11-29 12:12:00', 'dsad', 'Completed', NULL, '2025-11-29 12:13:00', '2025-12-05 14:10:20', 'Admin', '', 0.00),
(2, NULL, 'glenn monares ', '24444444444', 'balubal', 'WashFold', 23.00, '2025-12-11 11:42:00', 'Cloth Type: pants, shirt. Add-ons: Express Service. Notes: None.', 'Completed', 2810.00, '2025-12-05 11:43:22', '2025-12-05 15:01:55', 'Admin', 'Cash', 2810.00),
(3, NULL, 'wwww', '22222222222', 'dsadsa', 'WashFold', 2.00, '2025-12-05 19:00:00', 'Cloth Type: all . Add-ons: None. Notes: None.', 'Completed', 240.00, '2025-12-05 13:11:53', '2025-12-05 15:02:30', 'Admin', 'Cash', 240.00),
(4, NULL, 'aaa', '23333333333', 'dsadas', 'WashFold', 2.00, '2025-12-05 13:13:00', 'Cloth Type: all . Add-ons: None. Notes: None.', 'Completed', 240.00, '2025-12-05 13:14:08', '2025-12-05 15:04:36', 'Admin', 'Cash', 240.00),
(5, NULL, 'dantoy burmotad', '22222222222', 'asdasd', 'WashFold', 5.00, '2025-12-05 18:12:00', 'Cloth Type: N/A. Products/Add-ons: Standard Detergent, Premium Detergent (Ariel/Tide). Notes: sdsd', 'Completed', 620.00, '2025-12-05 14:09:29', '2025-12-05 15:07:21', 'Admin', 'Cash', 620.00),
(6, NULL, 'aaa', '22222222222', 'ewe', 'WashFold', 12.00, '2025-12-05 14:22:00', 'Cloth Type: N/A. Products/Add-ons: Standard Detergent, Premium Detergent (Ariel/Tide). Notes: None.', 'Completed', 1460.00, '2025-12-05 14:32:08', '2025-12-07 11:13:58', 'Admin', 'Cash', 1460.00),
(7, NULL, 'wwww', '22222222222', 'dsad', 'WashFold', 2.00, '2025-12-06 18:40:00', 'Cloth Type: N/A. Products/Add-ons: Standard Detergent, Premium Detergent (Ariel/Tide), Premium Fabric Conditioner (Downy). Notes: None.', 'Pending', 290.00, '2025-12-05 14:40:48', '2025-12-05 14:40:48', 'Admin', 'Cash', 290.00),
(8, NULL, 'adams hermocilla ', '44444444444', 'wqeqwdd', 'WashFold', 5.00, '2025-12-05 21:51:00', 'Cloth Type: N/A. Products/Add-ons: Standard Detergent, Premium Fabric Conditioner (Downy). Notes: None.', 'Pending', 630.00, '2025-12-05 15:50:51', '2025-12-05 15:50:51', 'Admin', 'Cash', 630.00),
(9, NULL, 'aaa', '23222222222', 'ewe2', 'DryClean', 12.00, '2025-12-05 20:51:00', 'Cloth Type: N/A. Products/Add-ons: Standard Detergent, Premium Fabric Conditioner (Downy). Notes: None.', 'Pending', 2430.00, '2025-12-05 15:52:25', '2025-12-05 15:52:25', 'Admin', 'Cash', 2430.00),
(10, NULL, 'aaa', '22222222222', '233123', 'WashFold', 1.00, '2025-12-05 16:02:00', 'Cloth: . Product: downy (Qty: 1). Notes: ', 'Pending', 132.00, '2025-12-05 16:03:07', '2025-12-05 16:03:07', 'Admin', 'Cash', 0.00),
(11, NULL, 'adams hermocilla ', '33333333333', 'asdsad', 'WashFold', 2.00, '2025-12-05 16:20:00', 'Cloth: . Product: Detergent Powder (Qty: 1). Notes: ', 'Ready for Pickup', 300.00, '2025-12-05 16:21:44', '2025-12-07 11:13:13', 'Admin', 'Cash', 250.00),
(12, NULL, 'aaa', '22222222222', 'wwewe', 'WashFold', 2.00, '2025-12-05 16:27:00', 'Cloth: . Product: Bleach (Qty: 1). Notes: ', 'Pending', 290.00, '2025-12-05 16:27:30', '2025-12-05 16:27:30', 'Admin', 'Cash', 0.00),
(13, NULL, 'dantoy burmotad', '23333333333', 'sadas', 'WashFold', 3.00, '2025-12-06 20:33:00', 'Cloth: . Product: Detergent Powder (Qty: 1). Notes: ', 'Pending', 420.00, '2025-12-05 16:33:48', '2025-12-05 16:33:48', 'Admin', 'Cash', 0.00),
(14, NULL, 'dantoy burmotad', '23333333333', 'sadas', 'WashFold', 3.00, '2025-12-06 20:33:00', 'Cloth: . Product: Detergent Powder (Qty: 1). Notes: ', 'Pending', 420.00, '2025-12-05 16:38:23', '2025-12-05 16:38:23', 'Admin', 'Cash', 0.00),
(15, NULL, '312312', '22222222222', 'dsadad', 'Wash &#38; Fold', 3.00, '2025-12-06 03:09:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide/downy) (Qty: 1). Notes: owowowoowow', 'Completed', 470.00, '2025-12-05 23:06:23', '2025-12-05 23:07:36', 'GLENN', 'Cash', 470.00),
(16, NULL, 'adams hermocilla ', '09232323232', 'sdadasd', 'Wash &#38; Fold', 3.00, '2025-12-06 14:31:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide) (Qty: 1). Notes: ', 'Pending', 462.00, '2025-12-05 23:32:14', '2025-12-05 23:32:14', 'GLENN', 'NotYetPaid', 0.00),
(17, NULL, 'glennn', '09737333333', 'agusan ', 'Wash &#38; Fold', 3.00, '2025-12-05 23:32:00', 'Cloth: . Product: Detergent Powder (Qty: 1). Notes: ', 'Pending', 510.00, '2025-12-05 23:37:15', '2025-12-05 23:37:15', 'GLENN', 'NotYetPaid', 0.00),
(18, NULL, 'glen mark monares', '22222222222', 'asdasdasd', 'Wash &#38; Fold', 3.00, '2025-12-06 13:24:00', 'Cloth: . Product: None. Notes: ', 'Pending', 450.00, '2025-12-06 00:22:08', '2025-12-06 00:22:08', 'GLENN', 'NotYetPaid', 0.00),
(19, NULL, 'justin bregondo', '09786323232', 'san martin', 'Wash &#38; Fold', 4.00, '2025-12-06 02:26:00', 'Cloth: . Product: None. Notes: ', 'Pending', 600.00, '2025-12-06 00:29:42', '2025-12-06 00:29:42', 'GLENN', 'NotYetPaid', 0.00),
(20, NULL, 'justin bregondo', '09786323232', 'san martin', 'Wash &#38; Fold', 4.00, '2025-12-06 02:26:00', 'Cloth: . Product: None. Notes: ', 'Pending', 600.00, '2025-12-06 00:34:14', '2025-12-06 00:34:14', 'GLENN', 'NotYetPaid', 0.00),
(21, NULL, 'aaa', '22222222222', 'wdasda', 'Wash &#38; Fold', 2.00, '2025-12-11 00:39:00', 'Cloth: . Product: None. Notes: ewqeq', 'Pending', 300.00, '2025-12-06 00:40:23', '2025-12-06 00:40:23', 'GLENN', 'NotYetPaid', 0.00),
(22, NULL, 'aaa', '22222222222', 'wdasda', 'Wash &#38; Fold', 2.00, '2025-12-11 00:39:00', 'Cloth: . Product: None. Notes: ewqeq', 'Pending', 300.00, '2025-12-06 00:40:38', '2025-12-06 00:40:38', 'GLENN', 'NotYetPaid', 0.00),
(23, NULL, 'aaa', '22222222222', 'wdasda', 'Wash &#38; Fold', 2.00, '2025-12-11 00:39:00', 'Cloth: . Product: None. Notes: ewqeq', 'Pending', 300.00, '2025-12-06 00:41:50', '2025-12-06 00:41:50', 'GLENN', 'NotYetPaid', 0.00),
(24, NULL, 'weq', '22222222222', 'dasd', 'Wash &#38; Fold', 3.00, '2025-12-06 00:57:00', 'Cloth: . Product: None. Notes: ', 'Pending', 450.00, '2025-12-06 00:59:52', '2025-12-06 00:59:52', 'GLENN', 'NotYetPaid', 0.00),
(25, NULL, 'alica bolivar ', '09676651082', 'baloy', 'Wash &#38; Fold', 2.00, '2025-12-06 10:56:00', 'Cloth: . Product: None. Notes: ', 'Pending', 300.00, '2025-12-06 18:57:26', '2025-12-06 18:57:26', 'GLENN', 'NotYetPaid', 0.00),
(26, NULL, 'alica bolivar ', '09676651082', 'baloy', 'Wash &#38; Fold', 2.00, '2025-12-06 10:56:00', 'Cloth: . Product: None. Notes: ', 'Pending', 300.00, '2025-12-06 19:02:43', '2025-12-06 19:02:43', 'GLENN', 'NotYetPaid', 0.00),
(27, NULL, 'glenn mark monares ', '09786665233', 'agusan, balubal', 'Wash &#38; Fold', 3.00, '2025-12-06 00:12:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide/downy) (Qty: 1). Notes: ', 'Pending', 470.00, '2025-12-06 19:13:24', '2025-12-06 19:13:24', 'GLENN', 'Cash', 0.00),
(28, NULL, 'glenn mark monares ', '09786665233', 'agusan, balubal', 'Wash &#38; Fold', 3.00, '2025-12-06 00:12:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide/downy) (Qty: 1). Notes: ', 'Pending', 470.00, '2025-12-06 19:13:50', '2025-12-06 19:13:50', 'GLENN', 'Cash', 0.00),
(29, NULL, 'glenn mark monares ', '09786665233', 'agusan, balubal', 'Wash &#38; Fold', 3.00, '2025-12-06 00:12:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide/downy) (Qty: 1). Notes: ', 'Pending', 470.00, '2025-12-06 19:13:59', '2025-12-06 19:13:59', 'GLENN', 'Cash', 0.00),
(30, NULL, 'glen ', '09333222312', 'agusan ', 'Wash &#38; Iron', 3.00, '2025-12-06 19:15:00', 'Cloth: . Product: None. Notes: ', 'Pending', 480.00, '2025-12-06 19:15:28', '2025-12-06 19:15:28', 'GLENN', 'Cash', 0.00),
(31, NULL, 'alica sachi fern', '09676651082', 'tablon ', 'Wash &#38; Iron', 3.00, '2025-12-06 19:19:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide/downy) (Qty: 1). Notes: ', 'Pending', 500.00, '2025-12-06 19:19:56', '2025-12-06 19:19:56', 'GLENN', 'Cash', 0.00),
(32, 15, 'glen mark monares ', '09631374632', 'agusan,balubal', 'Wash &#38; Iron', 3.00, '2025-12-06 00:33:00', 'Cloth: . Product: None. Notes: ', 'Received', 480.00, '2025-12-06 19:34:53', '2025-12-06 19:58:57', 'GLENN', 'NotYetPaid', 0.00),
(33, 14, 'justin bredondo ', '09676651082', 'sanmartin', 'Wash &#38; Fold', 3.00, '2025-12-06 10:00:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide/downy) (Qty: 1). Notes: ', 'Pending', 470.00, '2025-12-06 20:03:38', '2025-12-06 20:03:38', 'GLENN', 'Cash', 0.00),
(34, 16, 'justin bregundo', '09123456789', 'tagoloan ', 'Wash &#38; Iron', 3.00, '2025-12-06 20:28:00', 'Cloth: . Product: Premium Detergent (Ariel/Tide/downy) (Qty: 1). Notes: ', 'Pending', 500.00, '2025-12-06 20:29:26', '2025-12-06 20:29:26', 'GLENN', 'Cash', 0.00),
(35, 17, 'vivian tecson ', '09987654321', 'sta ana tagoloan ', 'Wash &#38; Fold', 3.00, '2025-12-07 13:30:00', 'Cloth: . Product: None. Notes: ', 'Pending', 450.00, '2025-12-07 11:35:28', '2025-12-07 11:35:28', 'GLENN', 'NotYetPaid', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `service_rates`
--

CREATE TABLE `service_rates` (
  `id` int(11) NOT NULL,
  `service_name` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `unit` varchar(10) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service_rates`
--

INSERT INTO `service_rates` (`id`, `service_name`, `price`, `unit`, `updated_at`) VALUES
(1, 'Wash & Fold', 150.00, 'kg', '2025-12-05 14:54:37'),
(2, 'Wash & Iron', 160.00, 'kg', '2025-12-05 14:54:37'),
(3, 'Dry Cleaning', 111.00, 'pc', '2025-12-05 14:54:37');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` varchar(50) DEFAULT 'User',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `created_at`) VALUES
(1, 'admin@gmail.com', '$2y$10$6ahqyHt0v/2pZWV860t7TeVWGuKmjrddS72Zh7qZIg/29Ra/AQ1Ne', 'Glenn', 'Admin', '2025-11-29 00:40:43'),
(2, 'admin', '$2y$10$VTqOOr8AN6ZXifE5TuiNdOJNwXalh5jKv6ChoHSbhbGNpYyiQvnyq', 'GLENN', 'Admin', '2025-11-29 00:46:05');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`item_id`);

--
-- Indexes for table `laundry_orders`
--
ALTER TABLE `laundry_orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `idx_customer_id` (`customer_id`),
  ADD KEY `idx_due_date` (`due_date`);

--
-- Indexes for table `service_rates`
--
ALTER TABLE `service_rates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `service_name` (`service_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `laundry_orders`
--
ALTER TABLE `laundry_orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'Unique ID para sa bawat order', AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `service_rates`
--
ALTER TABLE `service_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
