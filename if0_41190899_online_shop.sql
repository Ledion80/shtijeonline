-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql304.infinityfree.com
-- Generation Time: May 01, 2026 at 12:51 PM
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
-- Database: `if0_41190899_online_shop`
--

-- --------------------------------------------------------

--
-- Table structure for table `card_payments`
--

CREATE TABLE `card_payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `card_holder_name` varchar(100) NOT NULL,
  `card_number` varchar(16) NOT NULL,
  `card_expiry` varchar(7) NOT NULL,
  `card_cvv` varchar(4) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` datetime DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'completed'
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `card_payments`
--

INSERT INTO `card_payments` (`id`, `order_id`, `user_id`, `card_holder_name`, `card_number`, `card_expiry`, `card_cvv`, `amount`, `payment_date`, `status`) VALUES
(1, 10, 3, 'LEdion', '1234534213133213', '01/28', '875', '16.99', '2026-03-26 11:46:16', 'completed'),
(2, 11, 3, 'LEdionn', '5487854744847474', '09/26', '855', '141.99', '2026-03-26 11:48:03', 'completed'),
(3, 12, 13, 'Blon', '1234554548547845', '04/27', '153', '16.99', '2026-03-27 03:10:42', 'completed'),
(4, 13, 14, 'Afrim', '1234567899512547', '09/27', '123', '16.99', '2026-03-27 03:59:24', 'completed'),
(5, 14, 3, 'Blon', '1234567892447774', '09/27', '123', '16.99', '2026-03-27 04:04:53', 'completed'),
(6, 15, 14, 'Afrim', '7895878275742747', '09/27', '456', '314.93', '2026-04-02 10:38:59', 'completed');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `quantity`, `created_at`) VALUES
(2, 9, 14, 1, '2026-03-23 03:27:51'),
(5, 10, 19, 2, '2026-03-23 09:17:00'),
(12, 14, 31, 1, '2026-04-02 11:30:59'),
(13, 3, 32, 1, '2026-04-17 02:57:31');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `icon`, `created_at`) VALUES
(1, 'Maica', 'fas fa-tshirt', '2026-03-23 08:44:03'),
(2, 'Pantolla', 'fas fa-shoe-prints', '2026-03-23 08:44:03'),
(3, 'Patika', 'fas fa-running', '2026-03-23 08:44:03'),
(4, 'Hoodie', 'fas fa-tshirt', '2026-03-23 08:44:03'),
(5, 'Firma', 'fas fa-tag', '2026-03-23 08:44:03'),
(7, 'Kapela', 'ðŸ§¢', '2026-03-23 11:16:57'),
(8, 'Sport', 'fas fa-baseball-ball', '2026-04-17 02:54:49');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'info',
  `is_read` tinyint(4) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT 'unread'
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`, `status`) VALUES
(1, 3, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 1, '2026-03-23 08:45:00', 'read'),
(2, 3, 'Porosia u krye', 'Porosia juaj u pranua me sukses! Do tÃ« njoftoheni pÃ«r statusin.', 'success', 1, '2026-03-23 08:48:42', 'read'),
(3, 10, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-03-23 09:10:25', 'read'),
(4, 10, 'Porosia u krye', 'Porosia juaj u pranua me sukses! Do tÃ« njoftoheni pÃ«r statusin.', 'success', 0, '2026-03-23 09:11:07', 'read'),
(5, 10, '', 'Porosia juaj #8 Ã«shtÃ« pranuar! Do tÃ« njoftoheni pÃ«r dÃ«rgesÃ«n.', 'order', 0, '2026-03-23 09:14:16', 'read'),
(6, 10, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-03-23 09:17:00', 'read'),
(7, 10, '', 'Porosia juaj #8 Ã«shtÃ« dÃ«rguar! Priteni brenda 2-3 ditÃ«ve.', 'order', 0, '2026-03-23 09:17:41', 'read'),
(8, 9, '', 'Produkt i ri: Nike Air Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:01:13', 'read'),
(9, 3, '', 'Produkt i ri: Nike Air Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:01:13', 'read'),
(80, 13, '', 'Produkt i ri: Baseball Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:53:41', 'unread'),
(72, 3, 'Pagesa u krye', 'Pagesa pÃ«r porosinÃ« #14 u krye me sukses!', 'success', 0, '2026-03-27 04:04:53', 'read'),
(12, 10, '', 'Produkt i ri: Nike Air Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:01:13', 'read'),
(13, 9, '', 'Produkt i ri: Balenciaga Logo Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:02:48', 'read'),
(14, 3, '', 'Produkt i ri: Balenciaga Logo Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:02:48', 'read'),
(71, 14, 'Pagesa u krye', 'Pagesa pÃ«r porosinÃ« #13 u krye me sukses!', 'success', 0, '2026-03-27 03:59:24', 'read'),
(17, 10, '', 'Produkt i ri: Balenciaga Logo Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:02:48', 'read'),
(18, 3, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-03-23 11:03:36', 'read'),
(19, 3, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-03-23 11:03:54', 'read'),
(20, 9, '', 'Produkt i ri: Gucci GG Print Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:05:56', 'read'),
(21, 3, '', 'Produkt i ri: Gucci GG Print Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:05:56', 'read'),
(79, 14, '', 'Produkt i ri: Baseball Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:53:41', 'unread'),
(70, 13, '', 'Porosia juaj #12 Ã«shtÃ« dÃ«rguar! Priteni brenda 2-3 ditÃ«ve.', 'order', 0, '2026-03-27 03:10:58', 'read'),
(24, 10, '', 'Produkt i ri: Gucci GG Print Tee Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:05:56', 'read'),
(25, 9, '', 'Produkt i ri: Balenciaga Cargo Pants Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:08:53', 'read'),
(26, 3, '', 'Produkt i ri: Balenciaga Cargo Pants Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:08:53', 'read'),
(78, 3, '', 'Produkt i ri: Baseball Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:53:41', 'unread'),
(69, 13, 'Pagesa u krye', 'Pagesa pÃ«r porosinÃ« #12 u krye me sukses!', 'success', 0, '2026-03-27 03:10:42', 'read'),
(29, 10, '', 'Produkt i ri: Balenciaga Cargo Pants Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:08:53', 'read'),
(30, 9, '', 'Produkt i ri: Off-White Slim Cargo Trousers Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:09:48', 'read'),
(31, 3, '', 'Produkt i ri: Off-White Slim Cargo Trousers Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:09:48', 'read'),
(77, 9, '', 'Produkt i ri: Baseball Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:53:41', 'unread'),
(68, 3, '', 'Porosia juaj #11 Ã«shtÃ« dÃ«rguar! Priteni brenda 2-3 ditÃ«ve.', 'order', 0, '2026-03-26 11:48:31', 'read'),
(34, 10, '', 'Produkt i ri: Off-White Slim Cargo Trousers Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:09:48', 'read'),
(35, 9, '', 'Produkt i ri: Off-White Slim Cargo Trousers Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:10:52', 'read'),
(36, 3, '', 'Produkt i ri: Off-White Slim Cargo Trousers Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:10:52', 'read'),
(76, 14, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-04-02 11:30:59', 'read'),
(67, 3, 'Pagesa u krye', 'Pagesa pÃ«r porosinÃ« #11 u krye me sukses!', 'success', 0, '2026-03-26 11:48:03', 'read'),
(39, 10, '', 'Produkt i ri: Off-White Slim Cargo Trousers Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:10:52', 'read'),
(40, 9, '', 'Produkt i ri: Nike Air Force 1 Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:12:02', 'read'),
(41, 3, '', 'Produkt i ri: Nike Air Force 1 Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:12:02', 'read'),
(75, 14, '', 'Porosia juaj #15 Ã«shtÃ« dÃ«rguar! Priteni brenda 2-3 ditÃ«ve.', 'order', 0, '2026-04-02 10:39:26', 'read'),
(66, 3, '', 'Porosia juaj #10 u anulua sipas kÃ«rkesÃ«s suaj.', 'order', 0, '2026-03-26 11:46:57', 'read'),
(44, 10, '', 'Produkt i ri: Nike Air Force 1 Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:12:02', 'read'),
(45, 9, '', 'Produkt i ri: Adidas Samba OG Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:13:14', 'read'),
(46, 3, '', 'Produkt i ri: Adidas Samba OG Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:13:14', 'read'),
(65, 3, 'Porosia u anulua', 'Porosia juaj u anulua me sukses!', 'warning', 0, '2026-03-26 11:46:21', 'read'),
(49, 10, '', 'Produkt i ri: Adidas Samba OG Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:13:14', 'read'),
(50, 9, '', 'Produkt i ri: New Era 9FIFTY Snapback Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:17:32', 'read'),
(51, 3, '', 'Produkt i ri: New Era 9FIFTY Snapback Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:17:32', 'read'),
(74, 14, 'Pagesa u krye', 'Pagesa pÃ«r porosinÃ« #15 u krye me sukses!', 'success', 0, '2026-04-02 10:38:59', 'read'),
(64, 3, 'Pagesa u krye', 'Pagesa pÃ«r porosinÃ« #10 u krye me sukses!', 'success', 0, '2026-03-26 11:46:16', 'read'),
(54, 10, '', 'Produkt i ri: New Era 9FIFTY Snapback Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:17:32', 'read'),
(55, 9, '', 'Produkt i ri: Nike Heritage86 Cap Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:18:13', 'read'),
(56, 3, '', 'Produkt i ri: Nike Heritage86 Cap Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:18:13', 'read'),
(73, 14, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-04-02 10:37:35', 'read'),
(63, 3, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-03-26 11:34:53', 'read'),
(59, 10, '', 'Produkt i ri: Nike Heritage86 Cap Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-03-23 11:18:13', 'read'),
(60, 10, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-03-23 11:19:17', 'read'),
(61, 3, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-03-24 12:19:17', 'read'),
(81, 10, '', 'Produkt i ri: Baseball Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:53:41', 'unread'),
(82, 12, '', 'Produkt i ri: Baseball Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:53:41', 'unread'),
(83, 9, '', 'Produkt i ri: MaicÃ« sportive Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:57:06', 'unread'),
(84, 3, '', 'Produkt i ri: MaicÃ« sportive Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:57:06', 'unread'),
(85, 14, '', 'Produkt i ri: MaicÃ« sportive Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:57:06', 'unread'),
(86, 13, '', 'Produkt i ri: MaicÃ« sportive Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:57:06', 'unread'),
(87, 10, '', 'Produkt i ri: MaicÃ« sportive Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:57:06', 'unread'),
(88, 12, '', 'Produkt i ri: MaicÃ« sportive Ã«shtÃ« shtuar nÃ« dyqan!', 'product', 0, '2026-04-17 02:57:06', 'unread'),
(89, 3, 'Produkti u shtua', 'Produkti u shtua nÃ« shportÃ« me sukses!', 'success', 0, '2026-04-17 02:57:31', 'unread');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `surname` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL,
  `payment_method` enum('card','cash') NOT NULL,
  `notes` text DEFAULT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `order_date` timestamp NULL DEFAULT current_timestamp(),
  `shipping_cost` decimal(10,2) DEFAULT 2.00
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `product_id`, `fullname`, `surname`, `address`, `city`, `postal_code`, `phone`, `email`, `payment_method`, `notes`, `total_price`, `quantity`, `status`, `order_date`, `shipping_cost`) VALUES
(1, 3, 7, 'Ledion', 'Selimi', 'RrUkshin Hoti', 'Gjilan', '227', '+38345688633', 'ledionselimi06@gmail.com', 'cash', '', '25.00', 1, 'Approved', '2026-02-19 18:46:43', '2.00'),
(2, 4, 11, ' 9u', ' 9u ', '      9u', 'u9', 'u9', 'u9', 'u9@gmail.com', 'card', 'u9n9u9u9u', '110.00', 1, 'Approved', '2026-02-20 12:50:06', '2.00'),
(4, 6, 10, 'Blon', 'Kallaba', 'Rr.17Shkurti Rogan', 'Kamenic', '60000', '+383 45 642 432', 'BloniSHMT@gmail.com', 'cash', 'aasasa', '150.00', 1, 'Approved', '2026-02-27 10:21:55', '2.00'),
(5, 3, 13, 'Ledion LedionSelimi', 'Selimi', 'Linz', 'Linz', '1000', '045688633', 'ledionselimi06@gmail.com', 'cash', '', '55.00', 1, '', '2026-03-22 12:29:52', '2.00'),
(6, 9, 19, 'BLon', 'Kallaba', 'Rr.Rogan', 'Kamenic', '6000', '045-632-131', 'Blon@gmail.com', 'cash', '', '64.00', 2, '', '2026-03-23 10:29:24', '2.00'),
(7, 3, 15, 'Ledion Selimi', 'Selimi', 'RrUkshin Hoti', 'Gjilan', '227', '045688633', 'ledionselimi06@gmail.com', 'cash', '', '35.00', 1, 'Rejected', '2026-03-23 15:48:42', '2.00'),
(8, 10, 21, 'Luljeta', 'Selimi', 'RrUkshin Hoti', 'Gjilan', '227', '045688633', 'Luljeta@gmail.com', 'cash', 'shum produkt i mire', '300.00', 1, '', '2026-03-23 16:11:07', '2.00'),
(9, 3, 31, 'Ledion Selimi', 'se;ooi', 'RrUkshin Hoti', 'Gjilan', '227', '045688633', 'ledionselimi06@gmail.com', 'card', '', '14.99', 1, '', '2026-03-26 18:35:10', '2.00'),
(10, 3, 31, 'Ledion Selimi', '5854754', 'RrUkshin Hoti', 'Gjilan', '227', '045688633', 'ledionselimi06@gmail.com', 'card', '', '14.99', 1, '', '2026-03-26 18:43:43', '2.00'),
(11, 3, 29, 'Ledion LedionSelimi', 'Selimi', 'Linz', 'Linz', '1000', '045688633', 'ledionselimi06@gmail.com', 'card', '', '139.99', 1, '', '2026-03-26 18:47:24', '2.00'),
(12, 13, 31, 'bLOND', 'Maliqi', 'Rr.Adem jashari', 'GJilan', '32313', '045-334-532', 'blond@gmail.com', 'card', '', '14.99', 1, '', '2026-03-27 10:09:38', '2.00'),
(13, 14, 23, 'Afrim', 'rexhepi', 'Rr.adem jashari', 'Gjilan', '60000', '045-433-434', 'afrim@gmail.com', 'card', '', '14.99', 1, 'Approved', '2026-03-27 10:58:03', '2.00'),
(14, 3, 31, 'Blon', 'saasas', 'asasas', 'asasas', 'as84545', '03404344', 'ledionselimi06@gmail.com', 'card', '', '14.99', 1, 'Approved', '2026-03-27 11:04:40', '2.00'),
(15, 14, 26, 'Afrim', 'Rexhepi', 'Dheu i bardhe', 'Gjilan', '60000', '045-321-123', 'afrim@gmail.com', 'card', '', '314.93', 7, '', '2026-04-02 17:38:23', '2.00');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `status` varchar(50) DEFAULT 'pending',
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_date` datetime DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT 'default-product.jpg',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `category` varchar(50) DEFAULT 'other',
  `category_id` int(11) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `title`, `description`, `price`, `image`, `created_at`, `category`, `category_id`) VALUES
(23, 'Nike Air Tee', 'Nike\r\nMaicÃ« sportive, me logon e njohur Nike nÃ« pjesÃ«n e pÃ«rparme. Material i butÃ« dhe i qÃ«ndrueshÃ«m.', '14.99', '1774288873_download.jfif', '2026-03-23 18:01:13', 'other', 1),
(24, 'Balenciaga Logo Tee', ' Balenciaga\r\nMaicÃ« luksoze me printin e logove tÃ« famshme, e rehatshme dhe shumÃ« stylish.', '24.99', '1774288967_download (1).jfif', '2026-03-23 18:02:48', 'other', 1),
(25, 'Gucci GG Print Tee', 'Gucci\r\n MaicÃ« premium me printin ikonÃ« â€œGGâ€. Kombinohet lehtÃ« me xhinse ose pantallona tÃ« stilit streetwear.', '99.99', '1774289156_images.jfif', '2026-03-23 18:05:56', 'other', 1),
(26, 'Balenciaga Cargo Pants', 'Stil urban me siluetÃ« tÃ« pÃ«rmirÃ«suar\r\nKombinohet super me oversized maicÃ« dhe sneakers', '44.99', '1774289332_download (2).jfif', '2026-03-23 18:08:53', 'other', 2),
(28, 'Off-White Slim Cargo Trousers', 'Xhepa tÃ« dukshÃ«m + detaje ikonike\r\nStreetwear me vibe luksoz', '39.99', '1774289452_download (4).jfif', '2026-03-23 18:10:52', 'other', 2),
(29, 'Nike Air Force 1', 'Klasik i modÃ«s ðŸŽ¯\r\nI bardhÃ« ose me ngjyra tÃ« lehta, i pÃ«rshtatshÃ«m me Ã§do stil', '139.99', '1774289521_download (5).jfif', '2026-03-23 18:12:02', 'other', 3),
(30, 'Adidas Samba OG', 'Retro dhe elegant\r\nKombinohet me pantallona casual ose xhinse', '89.99', '1774289593_images (1).jfif', '2026-03-23 18:13:14', 'other', 0),
(20, 'Nike x Off-White Joggers Nike x Off-White', 'Pantolla sportive me bashkÃ«punim ekskluziv, me stil streetwear.', '180.00', '1774183830_download (5).jfif', '2026-03-22 12:50:30', 'other', 5),
(21, 'Balenciaga Track Pants', 'Pantolla premium me siluetÃ« moderne dhe komoditet tÃ« lartÃ«.', '300.00', '1774183890_download (6).jfif', '2026-03-22 12:51:30', 'other', 5),
(31, 'New Era 9FIFTY Snapback', 'Stil klasik streetwear me logo tÃ« dukshme\r\nMund tÃ« kombinohet me sneakers dhe outfit casual', '14.99', '1774289851_download (6).jfif', '2026-03-23 18:17:32', 'other', 7),
(32, 'Nike Heritage86 Cap', 'Minimal dhe sporty, perfekt me outfit sportiv ose urbanasa', '12.99', '1774289892_download (7).jfif', '2026-03-23 18:18:13', 'other', 7),
(33, 'Baseball', 'Top bejsbolli cilÃ«sor, i dizajnuar pÃ«r performancÃ« dhe qÃ«ndrueshmÃ«ri maksimale. I pÃ«rbÃ«rÃ« nga njÃ« bÃ«rthamÃ« e fortÃ« dhe i mbuluar me lÃ«kurÃ« tÃ« qÃ«ndrueshme, ky top ofron kontroll tÃ« shkÃ«lqyer dhe rezistencÃ« ndaj goditjeve tÃ« forta.', '24.99', '1776419621_images.jpg', '2026-04-17 09:53:41', 'other', 8),
(34, 'MaicÃ« sportive', 'MaicÃ« sportive e lehtÃ« dhe e ajrosshme, qÃ« largon djersÃ«n dhe mban trupin tÃ« freskÃ«t gjatÃ« aktivitetit fizik. Ideale pÃ«r palestÃ«r dhe sport.', '13.99', '1776419826_download.jpg', '2026-04-17 09:57:06', 'other', 8);

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL
) ;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `product_id`, `rating`, `comment`, `created_at`) VALUES
(1, 14, 31, 5, 'sadsadsadasdsada', '2026-04-02 11:30:22'),
(2, 14, 26, 5, 'Shum pantallona te rehatshme\r\n', '2026-04-02 11:31:28');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `profile_image` varchar(255) DEFAULT NULL,
  `theme_preference` varchar(10) DEFAULT 'light',
  `surname` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `name`, `password`, `email`, `role`, `created_at`, `profile_image`, `theme_preference`, `surname`, `address`, `city`, `postal_code`, `phone`) VALUES
(1, 'admin', 'admin', 'admin123', 'admin@store.com', 'admin', '2026-02-18 19:28:50', NULL, 'light', NULL, NULL, NULL, NULL, NULL),
(9, 'Blon ', 'Blon ', '123456', 'Blon@gmail.com', 'user', '2026-03-23 10:23:21', NULL, 'light', NULL, NULL, NULL, NULL, NULL),
(3, 'Ledion', 'Ledion', '1234', 'ledionselimi06@gmail.com', 'user', '2026-02-19 18:03:41', 'user_3_1774280693.jpg', 'light', NULL, NULL, NULL, NULL, NULL),
(14, 'Afrim', 'Ledion Selimi', '123456', 'ledionselimi06@gmail.com', 'user', '2026-03-27 10:56:31', 'user_14_1775208027.png', 'light', '', 'RrUkshi414n Hoti', 'Gjilan', '227', '045688633'),
(13, 'blond', 'blond', '123456', 'blond@gmail.com', 'user', '2026-03-27 10:08:31', NULL, 'light', NULL, NULL, NULL, NULL, NULL),
(10, 'Test', 'Test', 'Lule12', 'Test@gmail.com', 'user', '2026-03-23 16:10:05', NULL, 'light', NULL, NULL, NULL, NULL, NULL),
(12, 'Filani', 'Filani', '123456', 'Fila24@gmail.com', 'user', '2026-03-26 18:27:26', NULL, 'light', NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `wishlist`
--

INSERT INTO `wishlist` (`id`, `user_id`, `product_id`, `created_at`) VALUES
(1, 3, 15, '2026-03-23 08:44:35'),
(2, 10, 21, '2026-03-23 09:11:46'),
(3, 10, 32, '2026-03-23 11:18:33'),
(5, 14, 26, '2026-04-02 11:31:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `card_payments`
--
ALTER TABLE `card_payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `card_payments`
--
ALTER TABLE `card_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=90;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
