-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 17, 2026 at 11:41 AM
-- Server version: 10.4.25-MariaDB
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `restaurant_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `blocked_dates`
--

CREATE TABLE `blocked_dates` (
  `id` int(11) NOT NULL,
  `blocked_date` date NOT NULL,
  `reason` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `blocked_dates`
--

INSERT INTO `blocked_dates` (`id`, `blocked_date`, `reason`) VALUES
(1, '2026-03-18', 'Booking section');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `item_name`, `description`, `price`, `image_url`, `is_available`, `created_at`) VALUES
(1, 'Rice', 'it is a rice', '12.00', 'https://www.gimmesomeoven.com/wp-content/uploads/2017/07/How-To-Make-Fried-Rice-Recipe-2-1.jpg', 1, '2026-03-17 10:23:30'),
(2, 'noodle', 'noodle', '12.00', 'https://cravinghomecooked.com/wp-content/uploads/2022/12/asian-ground-beef-noodles-1-11.jpg', 1, '2026-03-17 10:25:54'),
(3, 'spaghetti', 'it is a spaghetti', '15.00', 'https://barefeetinthekitchen.com/wp-content/uploads/2023/04/Spaghetti-Sauce-with-Ground-Beef-BFK-7-1-of-1.jpg', 1, '2026-03-17 10:36:15');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `res_date` date NOT NULL,
  `res_time` time NOT NULL,
  `guests` int(11) NOT NULL,
  `request` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'Pending',
  `table_id` int(11) DEFAULT NULL,
  `reject_reason` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `name`, `phone`, `email`, `res_date`, `res_time`, `guests`, `request`, `created_at`, `status`, `table_id`, `reject_reason`, `updated_at`) VALUES
(1, 'test', '01157768722', 'wingtom2001@gmail.com', '2026-03-18', '18:32:00', 6, '', '2026-03-17 02:33:11', 'Pending', NULL, NULL, '2026-03-17 10:08:18'),
(2, 'test', '01157768722', 'wingtom2001@gmail.com', '2026-03-19', '17:10:00', 14, 'birthday', '2026-03-17 03:11:01', 'Rejected', NULL, NULL, '2026-03-17 10:08:18'),
(3, 'testt111', '01157768722', '81529@siswa.unimas.my', '2026-03-19', '13:36:00', 6, '', '2026-03-17 03:36:10', 'Confirmed', NULL, NULL, '2026-03-17 10:08:18'),
(4, 'testt1111111232', '01157768722', '81529@siswa.unimas.my', '2026-03-19', '15:09:00', 9, '', '2026-03-17 07:09:50', 'Confirmed', NULL, NULL, '2026-03-17 10:08:18'),
(5, 'testt11123213de', '01157768722', '81529@siswa.unimas.my', '2026-03-24', '18:10:00', 9, 'surprise', '2026-03-17 07:10:51', 'Rejected', NULL, NULL, '2026-03-17 10:08:18'),
(6, 'yasdqwe', '01157768722', '81529@siswa.unimas.my', '2026-03-17', '19:43:00', 9, '', '2026-03-17 09:43:59', 'Confirmed', NULL, NULL, '2026-03-17 10:08:18');

-- --------------------------------------------------------

--
-- Table structure for table `restaurant_tables`
--

CREATE TABLE `restaurant_tables` (
  `id` int(11) NOT NULL,
  `table_name` varchar(50) NOT NULL,
  `capacity` int(11) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `restaurant_tables`
--

INSERT INTO `restaurant_tables` (`id`, `table_name`, `capacity`, `is_active`, `created_at`) VALUES
(1, 'T1', 2, 1, '2026-03-17 10:08:18'),
(2, 'T2', 2, 1, '2026-03-17 10:08:18'),
(3, 'T3', 4, 1, '2026-03-17 10:08:18'),
(4, 'T4', 4, 1, '2026-03-17 10:08:18'),
(5, 'T5', 6, 1, '2026-03-17 10:08:18'),
(6, 'T6', 8, 1, '2026-03-17 10:08:18'),
(7, 'T7', 10, 1, '2026-03-17 10:17:18');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(100) NOT NULL,
  `setting_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('closing_time', '22:00:00'),
('opening_time', '00:00:00'),
('slot_interval_minutes', '80');

-- --------------------------------------------------------

--
-- Table structure for table `time_slots`
--

CREATE TABLE `time_slots` (
  `id` int(11) NOT NULL,
  `slot_time` time NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `time_slots`
--

INSERT INTO `time_slots` (`id`, `slot_time`, `is_active`) VALUES
(31, '00:00:00', 1),
(32, '01:20:00', 1),
(33, '02:40:00', 1),
(34, '04:00:00', 1),
(35, '05:20:00', 1),
(36, '06:40:00', 1),
(37, '08:00:00', 1),
(38, '09:20:00', 1),
(39, '10:40:00', 1),
(40, '12:00:00', 1),
(41, '13:20:00', 1),
(42, '14:40:00', 1),
(43, '16:00:00', 1),
(44, '17:20:00', 1),
(45, '18:40:00', 1),
(46, '20:00:00', 1),
(47, '21:20:00', 1);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'Admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`) VALUES
(1, 'admin', 'test@123', 'Admin'),
(2, 'joonhang', '12345678', 'Staff'),
(3, 'seihung', '12345678', 'Manager');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blocked_dates`
--
ALTER TABLE `blocked_dates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `blocked_date` (`blocked_date`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `time_slots`
--
ALTER TABLE `time_slots`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blocked_dates`
--
ALTER TABLE `blocked_dates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `restaurant_tables`
--
ALTER TABLE `restaurant_tables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `time_slots`
--
ALTER TABLE `time_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
