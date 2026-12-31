-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 31, 2026 at 12:24 PM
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
-- Database: `car_rental`
--
CREATE DATABASE IF NOT EXISTS `car_rental` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `car_rental`;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `national_id` varchar(50) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `license_number` varchar(50) NOT NULL,
  `is_blacklisted` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `full_name`, `email`, `phone`, `national_id`, `address`, `license_number`, `is_blacklisted`, `created_at`, `user_id`) VALUES
(1, 'ashack', 'ashack@gmail.com', '252614321567', '123412341234', 'mogadishu', 'LIC1234', 0, '2026-12-23 11:07:12', NULL),
(2, 'daadir', 'daada@gmail.com', '252614763080', NULL, NULL, 'DL12436', 0, '2026-12-24 04:05:21', 3),
(3, 'azad', 'azad@gmail.com', '513212131', NULL, NULL, 'CG54321', 0, '2026-12-31 10:41:06', 8);

-- --------------------------------------------------------

--
-- Table structure for table `districts`
--

CREATE TABLE `districts` (
  `district_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `distance_km` decimal(5,1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `districts`
--

INSERT INTO `districts` (`district_id`, `name`, `distance_km`) VALUES
(1, 'Heliwaa', 1.0),
(2, 'Yaqshid', 3.0),
(3, 'Karan', 4.0),
(4, 'Shibis', 6.0),
(5, 'Abdiaziz', 6.0),
(6, 'Bondhere', 7.0),
(7, 'Wardhigley', 7.0),
(8, 'Shangani', 8.0),
(9, 'Hamar Weyne', 9.0),
(10, 'Howlwadag', 9.0),
(11, 'Hodan', 10.0),
(12, 'Hamar Jajab', 10.0),
(13, 'Waberi', 11.0),
(14, 'Daynile', 12.0),
(15, 'Wadajir', 13.0),
(16, 'Dharkenley', 15.0),
(17, 'Kahda', 17.0);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `rental_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('Cash','Credit Card','Debit Card','Bank Transfer') NOT NULL,
  `status` enum('Completed','Pending','Refunded') NOT NULL DEFAULT 'Completed',
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `rental_id`, `amount`, `payment_method`, `status`, `payment_date`, `notes`) VALUES
(1, 1, 750.00, 'Debit Card', 'Completed', '2026-12-24 04:59:16', ''),
(2, 1, 44.00, 'Debit Card', 'Completed', '2026-12-24 05:03:36', 'pleasure doing bussines');

-- --------------------------------------------------------

--
-- Table structure for table `rentals`
--

CREATE TABLE `rentals` (
  `rental_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `vehicle_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `start_date` date NOT NULL,
  `expected_end_date` date NOT NULL,
  `actual_end_date` date DEFAULT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Active','Returned','Rejected') NOT NULL DEFAULT 'Pending',
  `notes` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `district_id` int(11) DEFAULT NULL,
  `delivery_address` varchar(255) DEFAULT NULL,
  `delivery_fee` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rentals`
--

INSERT INTO `rentals` (`rental_id`, `customer_id`, `vehicle_id`, `user_id`, `start_date`, `expected_end_date`, `actual_end_date`, `daily_rate`, `total_amount`, `status`, `notes`, `created_at`, `district_id`, `delivery_address`, `delivery_fee`) VALUES
(1, 2, 17, 1, '2026-12-24', '2027-01-01', '2026-12-24', 95.00, 794.00, 'Returned', NULL, '2026-12-24 04:42:35', 17, 'Near Kahda market, blue gate', 34.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Admin','Staff','Customer') NOT NULL DEFAULT 'Customer',
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `failed_tries` int(11) NOT NULL DEFAULT 0,
  `locked_until` int(11) NOT NULL DEFAULT 0,
  `session_id` varchar(128) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password`, `role`, `status`, `created_at`, `failed_tries`, `locked_until`, `session_id`) VALUES
(1, 'Aziiz', 'admin@example.com', '$2y$10$N6za66tg7.IlGchpVubUdufVdU5iZ/xxAQgnE6lAa4I9xz26zeXuW', 'Admin', 'Active', '2026-12-23 10:32:31', 0, 0, 'jf65bf314r0o88nncl4kslnpkf'),
(2, 'caska', 'caska@gmail.com', '$2y$10$h45mya.d9HOETORX5B98i.VKMgD4OiwZHKbQUVNKjB0TTB9GkXui.', 'Staff', 'Active', '2026-12-23 10:44:29', 0, 0, NULL),
(3, 'daadir', 'daada@gmail.com', '$2y$10$m1T03vvTLWY9khcKr0kda.93.6zRZ4lc0409Kw.gs/seXyH5sbJIG', 'Customer', 'Active', '2026-12-24 04:05:21', 0, 0, NULL),
(8, 'azad', 'azad@gmail.com', '$2y$10$0qXw3LKWaXLrtZzgfv.Q3ec8lhv1nH2ftbTCJcAa3Vz2CiaTPjVLi', 'Customer', 'Active', '2026-12-31 10:41:06', 0, 0, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `vehicles`
--

CREATE TABLE `vehicles` (
  `vehicle_id` int(11) NOT NULL,
  `make` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `year` smallint(6) NOT NULL,
  `license_plate` varchar(30) NOT NULL,
  `category` enum('Economy','Standard','SUV','Luxury','Van') NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `status` enum('Available','Rented','Maintenance') NOT NULL DEFAULT 'Available',
  `mileage` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image` varchar(255) DEFAULT NULL,
  `description` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vehicles`
--

INSERT INTO `vehicles` (`vehicle_id`, `make`, `model`, `year`, `license_plate`, `category`, `daily_rate`, `status`, `mileage`, `created_at`, `image`, `description`) VALUES
(2, 'porche', 'porche911', 2026, 'd1123455', 'Luxury', 90.00, 'Available', 145, '2026-12-23 11:05:59', 'uploads/car_6b2ca0529814c.webp', ''),
(3, 'Toyota', 'Corolla', 2023, 'CR-101', 'Economy', 35.00, 'Available', 18000, '2026-12-24 04:02:11', 'uploads/toyota-corolla.jpg', 'Fuel-saving sedan, 5 seats, automatic, air conditioning.'),
(4, 'Toyota', 'Yaris', 2022, 'CR-102', 'Economy', 30.00, 'Available', 24000, '2026-12-24 04:02:11', 'uploads/toyota-yaris.jpg', 'Small city car, easy to park, 5 seats, automatic.'),
(5, 'Hyundai', 'Accent', 2022, 'CR-103', 'Economy', 32.00, 'Available', 27000, '2026-12-24 04:02:11', 'uploads/hyundai-accent.jpg', 'Comfortable budget sedan, 5 seats, large boot.'),
(6, 'Kia', 'Picanto', 2023, 'CR-104', 'Economy', 28.00, 'Available', 12000, '2026-12-24 04:02:11', 'uploads/kia-picanto.jpg', 'Compact hatchback for city trips, 4 seats, manual.'),
(7, 'Honda', 'Civic', 2023, 'CR-105', 'Standard', 45.00, 'Available', 15000, '2026-12-24 04:02:11', 'uploads/honda-civic.jpg', 'Smooth and roomy sedan, 5 seats, automatic, rear camera.'),
(8, 'Toyota', 'Camry', 2024, 'CR-106', 'Standard', 55.00, 'Available', 9000, '2026-12-24 04:02:11', 'uploads/toyota-camry.jpg', 'Spacious sedan for long trips, 5 seats, cruise control.'),
(9, 'Nissan', 'Altima', 2022, 'CR-107', 'Standard', 48.00, 'Available', 31000, '2026-12-24 04:02:11', 'uploads/nissan-altima.jpg', 'Comfortable highway car, 5 seats, automatic.'),
(10, 'Toyota', 'RAV4', 2023, 'CR-108', 'SUV', 65.00, 'Available', 20000, '2026-12-24 04:02:11', 'uploads/toyota-rav4.jpg', 'Family SUV, 5 seats, all-wheel drive, large boot.'),
(11, 'Hyundai', 'Tucson', 2023, 'CR-109', 'SUV', 60.00, 'Available', 17000, '2026-12-24 04:02:11', 'uploads/hyundai-tucson.jpg', 'Modern SUV, 5 seats, automatic, parking sensors.'),
(12, 'Toyota', 'Land Cruiser', 2022, 'CR-110', 'SUV', 120.00, 'Available', 36000, '2026-12-24 04:02:11', 'uploads/toyota-land-cruiser.jpg', 'Strong off-road SUV, 7 seats, four-wheel drive.'),
(13, 'Mercedes', 'E Class', 2024, 'CR-111', 'Luxury', 140.00, 'Available', 8000, '2026-12-24 04:02:11', 'uploads/mercedes-e-class.jpg', 'Business sedan with leather seats and premium sound.'),
(14, 'BMW', 'X5', 2023, 'CR-112', 'Luxury', 150.00, 'Available', 14000, '2026-12-24 04:02:11', 'uploads/bmw-x5.jpg', 'Luxury SUV, 5 seats, leather interior, panoramic roof.'),
(15, 'Lexus', 'ES', 2023, 'CR-113', 'Luxury', 125.00, 'Available', 11000, '2026-12-24 04:02:11', 'uploads/lexus-es.jpg', 'Quiet and comfortable sedan, 5 seats, leather seats.'),
(16, 'Toyota', 'HiAce', 2022, 'CR-114', 'Van', 90.00, 'Available', 42000, '2026-12-24 04:02:11', 'uploads/toyota-hiace.jpg', 'Van for groups, 12 seats, air conditioning.'),
(17, 'Kia', 'Carnival', 2023, 'CR-115', 'Van', 95.00, 'Available', 16000, '2026-12-24 04:02:11', 'uploads/kia-carnival.jpg', 'Family van, 8 seats, sliding doors.');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `license_number` (`license_number`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `districts`
--
ALTER TABLE `districts`
  ADD PRIMARY KEY (`district_id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `rental_id` (`rental_id`);

--
-- Indexes for table `rentals`
--
ALTER TABLE `rentals`
  ADD PRIMARY KEY (`rental_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `vehicle_id` (`vehicle_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `district_id` (`district_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vehicles`
--
ALTER TABLE `vehicles`
  ADD PRIMARY KEY (`vehicle_id`),
  ADD UNIQUE KEY `license_plate` (`license_plate`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `districts`
--
ALTER TABLE `districts`
  MODIFY `district_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `rentals`
--
ALTER TABLE `rentals`
  MODIFY `rental_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `vehicles`
--
ALTER TABLE `vehicles`
  MODIFY `vehicle_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `customers`
--
ALTER TABLE `customers`
  ADD CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`rental_id`) REFERENCES `rentals` (`rental_id`) ON DELETE CASCADE;

--
-- Constraints for table `rentals`
--
ALTER TABLE `rentals`
  ADD CONSTRAINT `rentals_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`),
  ADD CONSTRAINT `rentals_ibfk_2` FOREIGN KEY (`vehicle_id`) REFERENCES `vehicles` (`vehicle_id`),
  ADD CONSTRAINT `rentals_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `rentals_ibfk_4` FOREIGN KEY (`district_id`) REFERENCES `districts` (`district_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
