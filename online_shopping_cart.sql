-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 06, 2026 at 12:12 PM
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
-- Database: `online_shopping_cart`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `category_slug` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `category_name`, `category_slug`, `created_at`) VALUES
(1, 'Pens', 'pens', '2026-05-05 06:31:45'),
(2, 'Canvas', 'canvas', '2026-05-05 06:31:45'),
(3, 'Brushes', 'brushes', '2026-05-05 06:31:45'),
(4, 'Jewelry', 'jewelry', '2026-05-05 06:31:45'),
(5, 'Bags', 'bags', '2026-05-05 06:31:45'),
(6, 'Colors', 'colors', '2026-05-05 06:31:45'),
(7, 'gift cards', 'gift-cards', '2026-05-05 06:44:57');

-- --------------------------------------------------------

--
-- Table structure for table `customer_orders`
--

CREATE TABLE `customer_orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(100) NOT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `customer_address` text DEFAULT NULL,
  `items_json` text NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `delivery_type` varchar(50) NOT NULL,
  `order_status` varchar(50) DEFAULT 'Order Placed',
  `order_date` date NOT NULL,
  `order_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_orders`
--

INSERT INTO `customer_orders` (`id`, `order_number`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `customer_address`, `items_json`, `total_amount`, `payment_method`, `delivery_type`, `order_status`, `order_date`, `order_time`) VALUES
(1, 'MAO-20260421-4547', 5, 'alex doe', 'alex@gmail.com', '313123', 'N-1170 7c surjani, karachi', '[{\"id\":10,\"name\":\"wqerw\",\"category\":\"234\",\"price\":3222342,\"desc\":\"cwercrre\",\"image\":\"uploads/1775983070_3614.png\",\"badge\":\"\",\"fullDescription\":\"cwercrre\",\"quantity\":1},{\"id\":12,\"name\":\"glass\",\"category\":\"fashion\",\"price\":100,\"desc\":\"sadadaa ascsascsadxsd gffrdrsdddd\",\"image\":\"uploads/1776001525_8421.png\",\"badge\":\"\",\"fullDescription\":\"sadadaa ascsascsadxsd gffrdrsdddd\",\"quantity\":3}]', 3222642.00, 'cod', 'standard', 'Order Placed', '2026-04-21', '07:58:15'),
(2, 'MAO-20260421-5272', 6, 'dani khan', 'dani@gmail.com', '123456', 'N1153, karachi', '[{\"id\":10,\"name\":\"wqerw\",\"category\":\"234\",\"price\":3222342,\"desc\":\"cwercrre\",\"image\":\"uploads/1775983070_3614.png\",\"badge\":\"\",\"fullDescription\":\"cwercrre\",\"quantity\":1},{\"id\":12,\"name\":\"glass\",\"category\":\"fashion\",\"price\":100,\"desc\":\"sadadaa ascsascsadxsd gffrdrsdddd\",\"image\":\"uploads/1776001525_8421.png\",\"badge\":\"\",\"fullDescription\":\"sadadaa ascsascsadxsd gffrdrsdddd\",\"quantity\":3}]', 3222642.00, 'cod', 'standard', 'Order Placed', '2026-04-21', '07:59:57'),
(3, 'MAO-20260422-4473', 5, 'alex doe', 'alex@gmail.com', '313123', 'N-1170 7c surjani, karachi', '[{\"id\":6,\"name\":\"fast-car\",\"category\":\"vihacil\",\"price\":3600001,\"desc\":\"this car is very daxtsfd\",\"image\":\"uploads/1775891386_1043.png\",\"badge\":\"\",\"fullDescription\":\"this car is very daxtsfd\",\"quantity\":1}]', 3600001.00, 'cod', 'standard', 'Order Placed', '2026-04-22', '09:11:37'),
(4, 'MAO-20260423-3818', 1, 'john doe', 'hello@gmail.com', '313123', '123 street, karachi', '[{\"name\":\"fast-car\",\"quantity\":2},{\"name\":\"glass\",\"quantity\":2},{\"name\":\"wqerw\",\"quantity\":1}]', 10422544.00, 'cod', 'standard', 'delivered', '2026-04-23', '07:31:32'),
(5, 'MAO-20260423-6864', 1, 'john doe', 'hello@gmail.com', '11111', '123 street karachi, Test City', '[{\"name\":\"glass\",\"quantity\":1}]', 100.00, 'cod', 'express', 'delivered', '2026-04-23', '07:49:24'),
(6, 'MAO-20260501-3551', 1, 'john doe', 'hello@gmail.com', '2846', '123 street  karachi pakistan, karachi', '[{\"name\":\"amazone gift card\",\"quantity\":2},{\"name\":\"glasses\",\"quantity\":1}]', 1720.00, 'cod', 'standard', 'cancelled', '2026-05-01', '08:49:15'),
(7, 'MAO-20260501-6193', 1, 'john doe', 'hello@gmail.com', '2846', '123 street  karachi pakistan, karachi', '[{\"name\":\"ink pen\",\"quantity\":4},{\"name\":\"pen case\",\"quantity\":1}]', 800.00, 'cod', 'standard', 'delivered', '2026-05-01', '09:09:03'),
(8, 'MAO-20260501-2824', 1, 'john doe', 'hello@gmail.com', '2846', '123 street  karachi pakistan, karachi', '[{\"name\":\"pen case\",\"quantity\":2},{\"name\":\"netflix gift card\",\"quantity\":1}]', 450.00, 'cod', 'standard', 'processing', '2026-05-01', '14:34:25'),
(9, 'MAO-20260503-8254', 28, 'wamiq developer', 'wamiqdev@gmail.com', '809834', '123 street washington DC, washington', '[{\"name\":\"poster colour\",\"quantity\":2},{\"name\":\"glasses\",\"quantity\":1}]', 2600.00, 'cod', 'standard', 'delivered', '2026-05-03', '08:03:03'),
(10, 'MAO-20260503-8867', 28, 'wamiq developer', 'wamiqdev@gmail.com', '809834', '123 street washington DC, washington', '[{\"name\":\"Bag\",\"quantity\":1}]', 5000.00, 'cod', 'standard', 'shipped', '2026-05-03', '08:30:35'),
(11, 'MAO-20260503-4506', 28, 'wamiq developer', 'wamiqdev@gmail.com', '809834', '123 street washington DC, washington', '[{\"name\":\"amazone gift card\",\"quantity\":1}]', 60.00, 'cod', 'standard', 'Order Placed', '2026-05-03', '08:55:43');

-- --------------------------------------------------------

--
-- Table structure for table `manage_product`
--

CREATE TABLE `manage_product` (
  `id` int(11) NOT NULL,
  `product_image` varchar(225) DEFAULT NULL,
  `product_name` varchar(100) NOT NULL,
  `product_category` varchar(100) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `product_price` int(11) DEFAULT NULL,
  `product_description` varchar(225) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `manage_product`
--

INSERT INTO `manage_product` (`id`, `product_image`, `product_name`, `product_category`, `category_id`, `product_price`, `product_description`) VALUES
(12, '1777612969_2611.png', 'Bag', 'Bags', 5, 5000, 'sadadaa ascsascsadxsd gffrdrsdddd'),
(14, '1777613019_5033.png', 'bol pen', 'Pens', 1, 200, 'high quality bol pen'),
(15, '1778060991_8749.png', 'school bag', 'Bags', 5, 7000, 'high quality school bag for girls'),
(16, '1778060576_5060.png', 'pen', 'Pens', 1, 600, 'high quality ink pen'),
(17, '1777613444_2706.png', 'ink pen', 'Pens', 1, 150, 'high qualioty ink pen'),
(18, '1777614086_6162.png', 'netflix gift card', 'Gift cards', NULL, 50, 'gift card'),
(19, '1777614156_7926.png', 'amazone gift card', 'Gift cards', NULL, 60, 'high quality amazone gift card '),
(24, '1778060152_6016.png', 'bangles', 'Jewelry', 4, 200, 'high quality bangles for female'),
(25, '1778060217_8333.png', 'ring', 'Jewelry', 4, 200, 'high quality ring for females'),
(26, '1778060372_3729.png', 'Earrings', 'Jewelry', 4, 500, 'high quality Earrings for females'),
(27, '1778060762_9851.png', 'school bag', 'Bags', 5, 4000, 'high quality school bag'),
(28, '1778061063_8030.png', 'Card', 'gift cards', 7, 400, 'high quality gift card'),
(29, '1778061839_3989.png', 'Pencil Colours set', 'Colors', 6, 2500, 'high quality pencil colours set '),
(30, '1778061888_9664.png', 'Crayons', 'Colors', 6, 500, 'high quality crayons for kids'),
(31, '1778061989_2942.png', 'canvas', 'Canvas', 2, 5000, 'high quality canvas ');

-- --------------------------------------------------------

--
-- Table structure for table `register`
--

CREATE TABLE `register` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `address` varchar(100) DEFAULT NULL,
  `Phone_no` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `role` enum('customer','admin','employee','manager') DEFAULT 'customer'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `register`
--

INSERT INTO `register` (`id`, `first_name`, `last_name`, `email`, `password`, `address`, `Phone_no`, `created_at`, `role`) VALUES
(1, 'john', 'doe', 'hello@gmail.com', '123123', '123 street  karachi pakistan, karachi, L-1039 sindh, pakistan', 2846, '2026-04-10 03:56:10', 'customer'),
(5, 'alex', 'doe', 'alex@gmail.com', 'alex123', 'N-1170 7c surjani, karachi, N1170 sindh, pakistan', NULL, '2026-04-10 04:26:10', 'customer'),
(6, 'dani', 'khan', 'dani@gmail.com', 'dani1', 'N1153, karachi, N1153 sindh, pakistan', 123456, '2026-04-10 17:48:56', 'customer'),
(8, 'wamiq', 'sikandar', 'wamiq@gmail.com', 'wamiq321', NULL, NULL, '2026-04-11 05:05:53', 'admin'),
(15, 'tommy', 'ahelby', 'tommy@gmail.com', 'tommy123', 'bermingum,england', 203039, '2026-04-12 05:27:48', 'employee'),
(21, 'Wamiq', 'sikandar', 'wamiq355@gmail.com', '', 'karachi,pakistan', 11223344, '2026-04-12 08:20:56', 'employee'),
(24, 'hi', 'by', 'hi@gmail.com', 'hi123', 'hello world', 35354334, '2026-04-12 08:23:04', 'admin'),
(28, 'wamiq', 'developer', 'wamiqdev@gmail.com', 'dev123', '123 street washington DC, washington , L-1039 sindh, pakistan', 809834, '2026-05-03 05:59:51', 'customer');

-- --------------------------------------------------------

--
-- Table structure for table `website_content`
--

CREATE TABLE `website_content` (
  `id` int(10) UNSIGNED NOT NULL,
  `section` varchar(100) NOT NULL,
  `content_key` varchar(100) NOT NULL,
  `content_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `website_content`
--

INSERT INTO `website_content` (`id`, `section`, `content_key`, `content_value`) VALUES
(1, 'featured', 'title', 'Featured Product'),
(2, 'featured', 'subtitle', 'Discover high quality Product from our website '),
(3, 'featured', 'title1', 'Colours set '),
(4, 'featured', 'desc1', 'high quality colour set for kids'),
(5, 'featured', 'title2', 'bangles'),
(6, 'featured', 'desc2', 'high quality bangles'),
(7, 'featured', 'title3', 'Pens'),
(8, 'featured', 'desc3', 'High Quality ink Pens '),
(9, 'featured', 'title4', 'Gift Cards'),
(10, 'featured', 'desc4', 'High Quality Gift Cards '),
(11, 'featured', 'title5', 'ring'),
(12, 'featured', 'desc5', 'High quality ring for females '),
(13, 'featured', 'title6', 'Pencil Colours'),
(14, 'featured', 'desc6', 'High quality Pencil Colours'),
(15, 'featured', 'title7', 'Cryons'),
(16, 'featured', 'desc7', 'High quality crayons '),
(17, 'featured', 'title8', 'pen'),
(18, 'featured', 'desc8', 'high quality pens'),
(19, 'categories', 'name1', 'Pens'),
(20, 'categories', 'image1', '1777613573_category_1.png'),
(21, 'featured', 'image1', '1778062178_featured_1.png'),
(22, 'cta', 'location', 'Main Shahrah-e-Faisal, Karachi'),
(23, 'cta', 'phone', '+92 300 100000'),
(24, 'cta', 'email', 'art-bazzar123@gmail.com'),
(25, 'about', 'title', 'About us'),
(26, 'about', 'description', 'meet our soul'),
(27, 'about', 'feature1_title', 'Quality'),
(28, 'about', 'feature1_desc', 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Quasi voluptatum aut ex voluptates quo, rem sapiente perferendis labore reiciendis officia iure blanditiis natus earum magnam impedit fugiat? Eos, harum reprehenderit!'),
(29, 'about', 'feature2_title', 'Product'),
(30, 'about', 'feature2_desc', 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Quasi voluptatum aut ex voluptates quo, rem sapiente perferendis labore reiciendis officia iure blanditiis natus earum magnam impedit fugiat? Eos, harum reprehenderit!'),
(31, 'about', 'feature3_title', 'cutoumer'),
(32, 'about', 'feature3_desc', 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Quasi voluptatum aut ex voluptates quo, rem sapiente perferendis labore reiciendis officia iure blanditiis natus earum magnam impedit fugiat? Eos, harum reprehenderit!'),
(33, 'about', 'feature4_title', 'Best Website'),
(34, 'about', 'feature4_desc', 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Quasi voluptatum aut ex voluptates quo, rem sapiente perferendis labore reiciendis officia iure blanditiis natus earum magnam impedit fugiat? Eos, harum reprehenderit!'),
(35, 'featured', 'image8', '1777612802_featured_8.png'),
(36, 'categories', 'name2', 'GIFT CARDS'),
(37, 'categories', 'image2', '1777614183_category_2.png'),
(38, 'categories', 'name3', 'Jewelry'),
(39, 'categories', 'image3', '1778060470_category_3.png'),
(40, 'categories', 'name4', 'Bags'),
(41, 'categories', 'image4', '1778060849_category_4.png'),
(42, 'featured', 'image2', '1778061758_featured_2.png'),
(43, 'featured', 'image3', '1778061758_featured_3.png'),
(44, 'featured', 'image4', '1778061758_featured_4.png'),
(45, 'featured', 'image5', '1778061758_featured_5.png'),
(46, 'featured', 'image6', '1778061758_featured_6.png'),
(47, 'featured', 'image7', '1778061758_featured_7.png'),
(48, 'categories', 'name5', 'Canvas'),
(49, 'categories', 'image5', '1778062025_category_5.png'),
(50, 'categories', 'name6', 'Colors'),
(51, 'categories', 'image6', '1778062072_category_6.png');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `customer_orders`
--
ALTER TABLE `customer_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`);

--
-- Indexes for table `manage_product`
--
ALTER TABLE `manage_product`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category_id` (`category_id`);

--
-- Indexes for table `register`
--
ALTER TABLE `register`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `website_content`
--
ALTER TABLE `website_content`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `section_key` (`section`,`content_key`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `customer_orders`
--
ALTER TABLE `customer_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `manage_product`
--
ALTER TABLE `manage_product`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `register`
--
ALTER TABLE `register`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `website_content`
--
ALTER TABLE `website_content`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `manage_product`
--
ALTER TABLE `manage_product`
  ADD CONSTRAINT `fk_manage_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
