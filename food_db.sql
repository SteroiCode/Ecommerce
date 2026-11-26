-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 03, 2025 at 11:47 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `food_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `email`, `password`, `created_at`) VALUES
(1, 'admin', 'admin@foodie.com', '123', '2025-11-18 22:09:30');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `cat_id` int NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`cat_id`, `name`) VALUES
(1, 'food'),
(2, 'drink'),
(3, 'vegetable'),
(4, 'Fish');

-- --------------------------------------------------------

--
-- Table structure for table `food`
--

CREATE TABLE `food` (
  `id` int NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `image` varchar(200) DEFAULT NULL,
  `cat_id` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `food`
--

INSERT INTO `food` (`id`, `name`, `price`, `image`, `cat_id`) VALUES
(1, 'Cheese Pizza', 5.99, 'pizza.jpg', 1),
(2, 'Beef Burger', 3.50, 'burger.jpg', 1),
(3, 'Coca Cola', 1.00, 'coca.jpg', 2),
(4, 'Chicken', 6.00, 'chicken.jpg', 1),
(5, 'Strawberry Shake', 4.50, 'BerryShake.jpg', 2),
(6, 'Fresh Salad', 4.50, 'salad.jpg', 3),
(7, 'Dr_paper', 2.50, 'Dr_paper.jpg', 2),
(8, 'Chicken Wing', 5.50, 'chickenwing.jpg', 1),
(9, 'Pepci Cool', 2.50, 'Pepci.jpg', 2),
(12, 'Salmon', 100.00, '1763554609_salmon.jpg', 4);

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id` int NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id`, `name`, `image`) VALUES
(1, 'Pizza', 'pizza.jpg'),
(2, 'Burger', '1763982215_Burger.jpg'),
(3, 'coca', '1763982200_coca.jpg'),
(4, 'chickenwing', '1763982182_chickenwing.jpg'),
(5, 'Pepci', '1763982174_Pepci.jpg'),
(6, 'chicken', '1763982163_chicken.jpg'),
(7, 'Dr_paper', '1763982142_Dr_paper.jpg'),
(8, 'BerryShake', '1763982113_BerryShake.jpg'),
(20, 'Salmon', '1764069510_salmon.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `food_id` int DEFAULT NULL,
  `quantity` int DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `customer_address` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `food_id`, `quantity`, `total_price`, `customer_name`, `customer_phone`, `customer_address`) VALUES
(3, 3, 1, 1.00, 'Jonh', '0123854', 'PP'),
(4, 2, 1, 3.50, 'Jonh', '0123854', 'PP'),
(5, 2, 2, 7.00, 'Jonh', '0123854', 'PP'),
(6, 3, 2, 2.00, 'Roth', '07845125', 'TK'),
(7, 2, 1, 3.50, 'Rothana', '07845125', 'National Road'),
(8, 2, 1, 3.50, 'Rothana ', '07845125', 'National Road '),
(9, 1, 2, 11.98, 'Rothana', '07845125', 'National Road '),
(10, 6, 1, 4.50, 'Jonh', '0123854', 'PP'),
(11, 2, 1, 3.50, 'Jonh', '0123854', 'PP'),
(12, 5, 3, 13.50, 'Jonh', '0123854', 'PP'),
(13, 5, 1, 4.50, 'Jonh', '0123854', 'PP'),
(14, 2, 1, 3.50, 'Jonh', '0123854', 'PP'),
(15, 2, 1, 3.50, 'Rothana N.', '07845125', 'National Road 3\r\nDhdb'),
(16, 2, 2, 7.00, 'Jonh', '0123854', 'National Road 3\r\nDhdb'),
(17, 8, 4, 22.00, 'Jonh', '0123854', 'PP'),
(18, 1, 1, 5.99, 'Jonh', '0123854', 'National Road 3\r\nDhdb'),
(19, 2, 1, 3.50, 'Jonh', '0123854', 'National Road 3\r\nDhdb'),
(20, 12, 5, 500.00, 'Rothana', '012355555445', 'PP'),
(21, 9, 4, 10.00, 'Rothana', '012355555445', 'PP'),
(22, 8, 1, 5.50, 'Rothana N.', '0123854', 'National Road 3\r\nDhdb'),
(23, 7, 1, 2.50, 'Roth', '0123854451', 'National Road 3\r\nDhdb'),
(24, 8, 1, 5.50, 'Jonh', '0123854', 'PP'),
(25, 4, 1, 6.00, 'Jonh', '0123854', 'PP'),
(26, 2, 9, 31.50, 'Jonh', '0123854', 'PP');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', '123', 'admin'),
(2, 'rothana', '$2y$10$3Q7U8tFoGxFf5I7z0s/WEu2T1ydv3j0Ka2y7rO4RPLrE/NLOVQCOC\r\n', 'user');

-- --------------------------------------------------------

--
-- Table structure for table `user_register`
--

CREATE TABLE `user_register` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_register`
--

INSERT INTO `user_register` (`id`, `username`, `email`, `password`, `created_at`) VALUES
(1, 'roth', 'roth@gmail.com', '$2y$10$w8T7Zg8OeD1pPNTDAe4QOeE7/p7dgu7zqT0a8fZrW8Yv6bcT9pS5W', '2025-10-31 20:49:46'),
(4, 'rothana', 'rothna@gmail.com', '$2y$10$YjKGDVfpI3Uyn4PaviI1z.6cr1vqUIkNITT6Qthbcz9qlbeWZawam', '2025-11-18 21:06:31'),
(5, 'NANA', 'nana@gmail.com', '$2y$10$/qkuU7ZowW.PtBfAvgvHWewoV/8DRF4AUM6DEayd8tZIBgymYKZU.', '2025-11-18 21:08:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`cat_id`);

--
-- Indexes for table `food`
--
ALTER TABLE `food`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_food_categories` (`cat_id`);

--
-- Indexes for table `menu`
--
ALTER TABLE `menu`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `food_id` (`food_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_register`
--
ALTER TABLE `user_register`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `cat_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `food`
--
ALTER TABLE `food`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `menu`
--
ALTER TABLE `menu`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `user_register`
--
ALTER TABLE `user_register`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `food`
--
ALTER TABLE `food`
  ADD CONSTRAINT `fk_food_categories` FOREIGN KEY (`cat_id`) REFERENCES `categories` (`cat_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`food_id`) REFERENCES `food` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
