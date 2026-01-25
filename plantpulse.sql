-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Dec 09, 2025 at 11:04 AM
-- Server version: 9.4.0
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `plantpulse`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `GetAdminDashboardStats` ()   BEGIN
    SELECT 
        (SELECT COUNT(*) FROM users WHERE role = 'user') as total_users,
        (SELECT COUNT(*) FROM plants) as total_plants,
        (SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()) as today_orders,
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled') as total_revenue,
        (SELECT COUNT(*) FROM orders WHERE status = 'pending') as pending_orders,
        (SELECT COUNT(*) FROM plants WHERE quantity <= 10) as low_stock_plants;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetLowStockPlants` (IN `threshold` INT)   BEGIN
    SELECT 
        plant_id,
        plant_name,
        quantity,
        price
    FROM plants
    WHERE quantity <= threshold
    ORDER BY quantity ASC;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `GetUserDashboardStats` (IN `p_user_id` INT)   BEGIN
    SELECT 
        (SELECT COUNT(*) FROM orders WHERE user_id = p_user_id) as total_orders,
        (SELECT COUNT(*) FROM cart WHERE user_id = p_user_id) as cart_items,
        (SELECT COUNT(*) FROM wishlist WHERE user_id = p_user_id) as wishlist_items,
        (SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE user_id = p_user_id AND status != 'cancelled') as total_spent;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `UpdateOrderStatus` (IN `p_order_id` INT, IN `p_status` VARCHAR(20), IN `p_payment_status` VARCHAR(20))   BEGIN
    UPDATE orders
    SET 
        status = p_status,
        payment_status = p_payment_status,
        updated_at = CURRENT_TIMESTAMP
    WHERE order_id = p_order_id;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int NOT NULL,
  `user_id` int NOT NULL,
  `plant_id` int NOT NULL,
  `quantity` int DEFAULT '1',
  `size` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `added_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `user_id`, `plant_id`, `quantity`, `size`, `added_at`) VALUES
(3, 1, 10, 5, NULL, '2025-11-22 04:17:31'),
(4, 1, 15, 1, NULL, '2025-11-22 05:44:34'),
(5, 1, 17, 1, NULL, '2025-11-22 16:10:09'),
(6, 1, 29, 2, NULL, '2025-11-22 16:10:22');

-- --------------------------------------------------------

--
-- Stand-in structure for view `category_performance`
-- (See below for the actual view)
--
CREATE TABLE `category_performance` (
`category_id` int
,`category_name` varchar(100)
,`total_plants` bigint
,`total_orders` bigint
,`total_revenue` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Table structure for table `consultations`
--

CREATE TABLE `consultations` (
  `consultation_id` int NOT NULL,
  `user_id` int NOT NULL,
  `consultation_type` enum('landscaping','plant-care','garden-design','pest-control') COLLATE utf8mb4_unicode_ci NOT NULL,
  `preferred_date` date NOT NULL,
  `preferred_time` time NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `daily_sales_report`
-- (See below for the actual view)
--
CREATE TABLE `daily_sales_report` (
`sale_date` date
,`total_orders` bigint
,`total_revenue` decimal(32,2)
,`avg_order_value` decimal(14,6)
);

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `membership_id` int NOT NULL,
  `user_id` int NOT NULL,
  `plan_type` enum('basic','premium','gold') COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','expired','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `memberships`
--
DELIMITER $$
CREATE TRIGGER `check_membership_expiry` BEFORE UPDATE ON `memberships` FOR EACH ROW BEGIN
    IF NEW.end_date < CURDATE() AND NEW.status = 'active' THEN
        SET NEW.status = 'expired';
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int NOT NULL,
  `user_id` int NOT NULL,
  `order_number` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `shipping_address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_status` enum('pending','paid','failed','refunded') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `payment_approval_status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci DEFAULT 'pending',
  `payment_rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `payment_approved_at` datetime DEFAULT NULL,
  `payment_approved_by` int DEFAULT NULL,
  `payment_id` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `upi_transaction_id` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `upi_app` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `merchant_upi_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_completed_at` timestamp NULL DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `order_number`, `total_amount`, `status`, `shipping_address`, `payment_method`, `payment_status`, `payment_approval_status`, `payment_rejection_reason`, `payment_approved_at`, `payment_approved_by`, `payment_id`, `upi_transaction_id`, `upi_app`, `merchant_upi_id`, `payment_completed_at`, `delivery_date`, `notes`, `created_at`, `updated_at`) VALUES
(3, 9, 'ORD202511210001', 129.00, 'shipped', 'Koregaon, Satara District, Koregaon, Maharashtra - 415501, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:26:58', 1, 'GPAY202511218990628', '416872899351', 'UPI - GooglePay', 'rutikmahamulkar74@okicici', '2025-11-20 22:21:15', NULL, NULL, '2025-11-20 22:20:39', '2025-11-23 05:56:58'),
(4, 9, 'ORD202511190002', 1094.00, 'shipped', 'Koregaon, Satara District, Koregaon, Maharashtra - 415501, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511191037', NULL, NULL, NULL, '2025-11-24 03:36:43', NULL, NULL, '2025-11-19 03:36:43', '2025-11-23 05:32:56'),
(5, 3, 'ORD202511220003', 2245.00, 'pending', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511226938', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-22 07:29:08', '2025-11-23 05:32:56'),
(6, 11, 'ORD202511210004', 1845.00, 'delivered', 'Saidapur, Satara District, Saidapur, Maharashtra - 415004, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:26:49', 1, 'PAYTM20251121487106', '702424940000', 'UPI - Paytm', 'rutikmahamulkar74@okicici', '2025-11-21 09:52:12', NULL, NULL, '2025-11-21 09:50:06', '2025-11-23 05:56:49'),
(7, 4, 'ORD202511220005', 499.00, 'shipped', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:26:39', 1, 'PHONEPE20251122923218', '447314207602', 'UPI - PhonePe', 'rutikmahamulkar74@okicici', '2025-11-22 10:12:21', NULL, NULL, '2025-11-22 10:10:17', '2025-11-23 05:56:39'),
(8, 3, 'ORD202511230006', 3310.00, 'cancelled', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'online', 'failed', 'rejected', 'Invalid transaction ID / Payment not received', '2025-11-23 11:06:39', 1, 'GPAY202511239803926', '870958049395', 'UPI - GooglePay', 'rutikmahamulkar74@okicici', '2025-11-23 13:07:44', NULL, NULL, '2025-11-23 13:05:26', '2025-11-23 05:36:39'),
(9, 8, 'ORD202511190007', 496.00, 'shipped', 'Medha, Satara District, Medha, Maharashtra - 415003, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:27:01', 1, 'PHONEPE20251119677234', '299542511855', 'UPI - PhonePe', 'rutikmahamulkar74@okicici', '2025-11-19 12:03:47', NULL, NULL, '2025-11-19 12:01:53', '2025-11-23 05:57:01'),
(10, 8, 'ORD202511230008', 698.00, 'processing', 'Medha, Satara District, Medha, Maharashtra - 415003, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:26:36', 1, 'AMZN20251123562975', '900121494160', 'UPI - AmazonPay', 'rutikmahamulkar74@okicici', '2025-11-22 19:29:04', NULL, NULL, '2025-11-22 19:28:26', '2025-11-23 05:56:36'),
(11, 10, 'ORD202511200009', 1475.00, 'processing', 'Karad, Satara District, Karad, Maharashtra - 415110, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511202932', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-19 21:01:06', '2025-11-23 05:32:56'),
(12, 4, 'ORD202511220010', 898.00, 'delivered', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511224909', NULL, NULL, NULL, '2025-11-26 09:25:31', NULL, NULL, '2025-11-22 09:25:31', '2025-11-23 05:32:56'),
(13, 4, 'ORD202511190011', 897.00, 'processing', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511193976', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-19 13:25:07', '2025-11-23 05:32:56'),
(14, 8, 'ORD202511230012', 1801.00, 'processing', 'Medha, Satara District, Medha, Maharashtra - 415003, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511239644', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-23 03:43:44', '2025-11-23 05:32:56'),
(15, 6, 'ORD202511210013', 977.00, 'pending', 'Satara City, Satara, Maharashtra - 415002, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:26:50', 1, 'PHONEPE20251121109306', '633043682151', 'UPI - PhonePe', 'rutikmahamulkar74@okicici', NULL, NULL, NULL, '2025-11-21 03:09:23', '2025-11-23 05:56:50'),
(16, 7, 'ORD202511210014', 2134.00, 'shipped', 'Medha, Satara District, Medha, Maharashtra - 415003, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:26:46', 1, 'PHONEPE20251121504097', '780576802649', 'UPI - PhonePe', 'rutikmahamulkar74@okicici', '2025-11-21 10:46:50', NULL, NULL, '2025-11-21 10:46:01', '2025-11-23 05:56:46'),
(17, 6, 'ORD202511190015', 827.00, 'processing', 'Satara City, Satara, Maharashtra - 415002, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511192225', NULL, NULL, NULL, NULL, NULL, NULL, '2025-11-19 01:52:57', '2025-11-23 05:32:56'),
(18, 7, 'ORD202511190016', 4340.00, 'delivered', 'Medha, Satara District, Medha, Maharashtra - 415003, India', 'online', 'paid', 'approved', NULL, '2025-11-23 11:27:05', 1, 'GPAY202511195848627', '902920441382', 'UPI - GooglePay', 'rutikmahamulkar74@okicici', '2025-11-19 04:54:12', NULL, NULL, '2025-11-19 04:52:53', '2025-11-23 05:57:05'),
(19, 7, 'ORD202511190017', 1265.00, 'shipped', 'Medha, Satara District, Medha, Maharashtra - 415003, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511197398', NULL, NULL, NULL, '2025-11-23 09:30:12', NULL, NULL, '2025-11-19 09:30:12', '2025-11-23 05:32:56'),
(20, 4, 'ORD202511230018', 699.00, 'delivered', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511233967', NULL, NULL, NULL, '2025-11-25 01:58:21', NULL, NULL, '2025-11-23 01:58:21', '2025-11-23 05:32:56'),
(21, 4, 'ORD202511230019', 297.00, 'delivered', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511237880', NULL, NULL, NULL, '2025-11-28 07:18:54', NULL, NULL, '2025-11-23 07:18:54', '2025-11-23 05:32:56'),
(22, 4, 'ORD202511190020', 1797.00, 'delivered', 'Koparde, Satara District, Koparde, Maharashtra - 415001, India', 'cod', 'pending', 'approved', NULL, NULL, NULL, 'COD202511194979', NULL, NULL, NULL, '2025-11-22 15:58:03', NULL, NULL, '2025-11-19 15:58:03', '2025-11-23 05:32:56');

--
-- Triggers `orders`
--
DELIMITER $$
CREATE TRIGGER `after_order_cancel` AFTER UPDATE ON `orders` FOR EACH ROW BEGIN
    IF NEW.status = 'cancelled' AND OLD.status != 'cancelled' THEN
        UPDATE plants p
        INNER JOIN order_items oi ON p.plant_id = oi.plant_id
        SET p.quantity = p.quantity + oi.quantity
        WHERE oi.order_id = NEW.order_id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int NOT NULL,
  `order_id` int NOT NULL,
  `plant_id` int NOT NULL,
  `quantity` int NOT NULL,
  `size` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `total` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `order_items`
--
DELIMITER $$
CREATE TRIGGER `after_order_item_insert` AFTER INSERT ON `order_items` FOR EACH ROW BEGIN
    UPDATE plants
    SET quantity = quantity - NEW.quantity
    WHERE plant_id = NEW.plant_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `otp_verifications`
--

CREATE TABLE `otp_verifications` (
  `id` int NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `otp` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `verified` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `otp_verifications`
--

INSERT INTO `otp_verifications` (`id`, `email`, `otp`, `expires_at`, `verified`, `created_at`) VALUES
(4, 'rutikmahamulkar74@gmail.com', '409097', '2025-11-20 12:05:51', 0, '2025-11-20 11:55:51'),
(12, 'satyammore06@gmail.com', '843185', '2025-11-23 05:21:36', 0, '2025-11-23 05:11:36');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `plants`
--

CREATE TABLE `plants` (
  `plant_id` int NOT NULL,
  `plant_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scientific_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_id` int DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int DEFAULT '0',
  `discount` decimal(5,2) DEFAULT '0.00',
  `image_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plants`
--

INSERT INTO `plants` (`plant_id`, `plant_name`, `scientific_name`, `category_id`, `price`, `quantity`, `discount`, `image_url`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Money Plant', 'Epipremnum aureum', 1, 199.00, 50, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d147131b2_1763823943.jpg', 'Popular indoor plant known for bringing prosperity and good luck. Easy to care for and grows well in water or soil.', '2025-11-20 10:58:34', '2025-11-22 15:33:06'),
(2, 'Snake Plant', 'Sansevieria trifasciata', 1, 299.00, 40, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d1e649434_1763824102.jpg', 'Extremely hardy indoor plant that purifies air. Perfect for beginners and low-light conditions.', '2025-11-20 10:58:34', '2025-11-22 15:33:06'),
(3, 'Rose Plant', 'Rosa', 3, 349.00, 30, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d22753523_1763824167.jpg', 'Classic flowering plant with beautiful blooms. Available in various colors.', '2025-11-20 10:58:34', '2025-11-22 15:33:06'),
(4, 'Mango Tree', 'Mangifera indica', 9, 599.00, 20, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d28766ace_1763824263.webp', 'Tropical fruit tree producing delicious mangoes. Requires space and warm climate.', '2025-11-20 10:58:34', '2025-11-22 15:33:06'),
(5, 'Tulsi (Holy Basil)', 'Ocimum sanctum', 7, 99.00, 80, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d2c8365c7_1763824328.jpg', 'Sacred herb with medicinal properties. Used in teas and traditional medicine.', '2025-11-20 10:58:34', '2025-11-22 15:33:06'),
(6, 'Jade Plant', 'Crassula ovata', 4, 249.00, 45, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d2eae38f7_1763824362.jpg', 'Lucky succulent plant symbolizing prosperity. Thick, glossy leaves store water.', '2025-11-20 10:58:34', '2025-11-22 15:33:06'),
(7, 'Peace Lily', 'Spathiphyllum', 1, 399.00, 40, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d86941f29_1763825769.jpg', 'Beautiful white flowers with air purifying qualities.', '2025-11-22 15:01:12', '2025-11-22 15:36:09'),
(8, 'Spider Plant', 'Chlorophytum comosum', 1, 249.00, 60, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d89cf05d4_1763825820.jpeg', 'Easy to grow hanging plant with striped leaves.', '2025-11-22 15:01:12', '2025-11-22 15:37:01'),
(9, 'Rubber Plant', 'Ficus elastica', 1, 499.00, 30, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d8c268c04_1763825858.jpg', 'Large glossy leaves make a bold statement indoors.', '2025-11-22 15:01:12', '2025-11-22 15:37:38'),
(10, 'Aloe Vera', 'Aloe barbadensis', 1, 179.00, 78, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d8e852fac_1763825896.jpg', 'Medicinal succulent plant with healing properties.', '2025-11-22 15:01:12', '2025-11-23 05:16:32'),
(11, 'ZZ Plant', 'Zamioculcas zamiifolia', 1, 449.00, 35, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d9501a6fc_1763826000.jpg', 'Extremely low maintenance with glossy dark green leaves.', '2025-11-22 15:01:12', '2025-11-22 15:40:00'),
(12, 'Pothos', 'Epipremnum aureum', 1, 229.00, 65, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d97a730be_1763826042.jpg', 'Trailing vine perfect for hanging baskets.', '2025-11-22 15:01:12', '2025-11-22 15:40:42'),
(13, 'Monstera', 'Monstera deliciosa', 1, 699.00, 25, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d9abf014a_1763826091.jpg', 'Trendy plant with unique split leaves.', '2025-11-22 15:01:12', '2025-11-22 15:41:32'),
(14, 'Hibiscus', 'Hibiscus rosa-sinensis', 2, 299.00, 70, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d09305db3_1763823763.jpeg', 'Tropical flowering shrub with large colorful flowers.', '2025-11-22 15:01:12', '2025-11-22 15:33:06'),
(15, 'Bougainvillea', 'Bougainvillea', 2, 449.00, 40, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921d9e2a685a_1763826146.jpg', 'Vibrant flowering vine perfect for gardens.', '2025-11-22 15:01:12', '2025-11-22 15:42:26'),
(16, 'Marigold', 'Tagetes', 2, 99.00, 100, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921da13ade1f_1763826195.jpeg', 'Bright orange and yellow flowers for borders.', '2025-11-22 15:01:12', '2025-11-22 15:43:15'),
(17, 'Jasmine', 'Jasminum', 2, 349.00, 50, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921da59e9e94_1763826265.jpg', 'Fragrant white flowers perfect for gardens.', '2025-11-22 15:01:12', '2025-11-22 15:44:25'),
(18, 'Echeveria', 'Echeveria elegans', 3, 199.00, 60, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921da9ce2737_1763826332.jpg', 'Rosette-shaped succulent with blue-green leaves.', '2025-11-22 15:01:12', '2025-11-22 15:45:32'),
(19, 'Haworthia', 'Haworthia fasciata', 3, 249.00, 55, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dad05d965_1763826384.jpg', 'Small striped succulent perfect for desks.', '2025-11-22 15:01:12', '2025-11-22 15:46:24'),
(20, 'Sedum', 'Sedum morganianum', 3, 279.00, 45, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921daf97d7ed_1763826425.jpg', 'Trailing succulent with plump leaves.', '2025-11-22 15:01:12', '2025-11-22 15:47:05'),
(21, 'Crassula', 'Crassula perforata', 3, 229.00, 50, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921db2a74bfa_1763826474.jpeg', 'Stacked succulent with geometric appearance.', '2025-11-22 15:01:12', '2025-11-22 15:47:54'),
(22, 'Kalanchoe', 'Kalanchoe blossfeldiana', 3, 299.00, 40, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921db6d509a0_1763826541.jpg', 'Flowering succulent with colorful blooms.', '2025-11-22 15:01:12', '2025-11-22 15:49:01'),
(23, 'Basil', 'Ocimum basilicum', 4, 149.00, 89, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921db9f02682_1763826591.jpg', 'Aromatic herb perfect for cooking.', '2025-11-22 15:01:12', '2025-11-23 05:15:31'),
(24, 'Mint', 'Mentha', 4, 129.00, 85, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dbd1b3468_1763826641.jpg', 'Refreshing herb for teas and cooking.', '2025-11-22 15:01:12', '2025-11-22 15:50:41'),
(25, 'Coriander', 'Coriandrum sativum', 4, 99.00, 95, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dbf2e2db7_1763826674.jpg', 'Essential herb for Indian cooking.', '2025-11-22 15:01:12', '2025-11-22 15:51:14'),
(26, 'Rosemary', 'Rosmarinus officinalis', 4, 199.00, 70, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dc126035b_1763826706.jpg', 'Fragrant herb with needle-like leaves.', '2025-11-22 15:01:12', '2025-11-22 15:51:46'),
(27, 'Thyme', 'Thymus vulgaris', 4, 179.00, 65, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dc411ed02_1763826753.jpg', 'Small-leaved herb with strong flavor.', '2025-11-22 15:01:12', '2025-11-22 15:52:33'),
(28, 'Orchid', 'Orchidaceae', 5, 799.00, 20, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dc85a4c0e_1763826821.jpg', 'Elegant exotic flowers in various colors.', '2025-11-22 15:01:12', '2025-11-22 15:53:41'),
(29, 'Anthurium', 'Anthurium andraeanum', 5, 599.00, 29, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dcafc931e_1763826863.jpg', 'Heart-shaped flowers in red, pink, or white.', '2025-11-22 15:01:12', '2025-11-23 10:10:18'),
(30, 'Gerbera', 'Gerbera jamesonii', 5, 249.00, 55, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dcd97ea6b_1763826905.jpg', 'Colorful daisy-like flowers.', '2025-11-22 15:01:12', '2025-11-22 15:55:05'),
(31, 'Petunia', 'Petunia', 5, 149.00, 75, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dcfd39c38_1763826941.jpg', 'Trumpet-shaped flowers in vibrant colors.', '2025-11-22 15:01:12', '2025-11-22 15:55:41'),
(32, 'Sunflower', 'Helianthus annuus', 5, 199.00, 60, 0.00, '/PlantPulse/backend/uploads/plants/plant_6921dd2d09a29_1763826989.jpg', 'Bright yellow flowers that follow the sun.', '2025-11-22 15:01:12', '2025-11-22 15:56:29');

-- --------------------------------------------------------

--
-- Table structure for table `plant_categories`
--

CREATE TABLE `plant_categories` (
  `category_id` int NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `plant_categories`
--

INSERT INTO `plant_categories` (`category_id`, `name`, `description`, `image`, `created_at`) VALUES
(1, 'Indoor Plants', 'Plants suitable for indoor environments with low to moderate light', NULL, '2025-11-20 10:58:34'),
(2, 'Outdoor Plants', 'Plants that thrive in outdoor gardens and landscapes', NULL, '2025-11-20 10:58:34'),
(3, 'Flowering Plants', 'Beautiful flowering plants for gardens and decoration', NULL, '2025-11-20 10:58:34'),
(4, 'Succulents & Cacti', 'Low-maintenance drought-resistant plants', NULL, '2025-11-20 10:58:34'),
(5, 'Trees', 'Large woody plants for landscaping and shade', NULL, '2025-11-20 10:58:34'),
(6, 'Shrubs', 'Medium-sized woody plants for hedges and borders', NULL, '2025-11-20 10:58:34'),
(7, 'Herbs', 'Culinary and medicinal herbs', NULL, '2025-11-20 10:58:34'),
(8, 'Vegetables', 'Edible plants for kitchen gardens', NULL, '2025-11-20 10:58:34'),
(9, 'Fruit Plants', 'Fruit-bearing plants and trees', NULL, '2025-11-20 10:58:34'),
(10, 'Climbers & Creepers', 'Vining plants for vertical gardens', NULL, '2025-11-20 10:58:34');

-- --------------------------------------------------------

--
-- Table structure for table `plant_reviews`
--

CREATE TABLE `plant_reviews` (
  `review_id` int NOT NULL,
  `plant_id` int NOT NULL,
  `user_id` int NOT NULL,
  `rating` int NOT NULL,
  `review_text` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ;

--
-- Dumping data for table `plant_reviews`
--

INSERT INTO `plant_reviews` (`review_id`, `plant_id`, `user_id`, `rating`, `review_text`, `created_at`, `updated_at`) VALUES
(5, 1, 12, 3, 'It\'s okay. The Money Plant had some issues but is recovering.', '2025-11-18 14:05:33', '2025-11-22 18:35:33'),
(6, 1, 9, 3, 'Fair quality. The Money Plant needs extra care to grow properly.', '2025-11-17 14:05:33', '2025-11-22 18:35:33'),
(7, 1, 11, 5, 'Love it! This Money Plant adds so much life to my room.', '2025-10-02 14:05:33', '2025-11-22 18:35:33'),
(8, 2, 2, 1, 'Very poor quality. The Snake Plant arrived in bad condition.', '2025-10-12 14:05:33', '2025-11-22 18:35:33'),
(9, 2, 3, 2, 'The Snake Plant arrived with yellowing leaves. Not happy.', '2025-10-13 14:05:33', '2025-11-22 18:35:33'),
(10, 2, 11, 5, 'Best purchase ever! This Snake Plant exceeded all my expectations.', '2025-11-07 14:05:33', '2025-11-22 18:35:33'),
(11, 3, 9, 3, 'Average Rose Plant. Nothing special but does the job.', '2025-09-25 14:05:33', '2025-11-22 18:35:33'),
(12, 4, 10, 1, 'Very poor quality. The Mango Tree arrived in bad condition.', '2025-10-20 14:05:33', '2025-11-22 18:35:33'),
(13, 5, 3, 5, 'Outstanding! The Tulsi (Holy Basil) is healthy and beautiful.', '2025-09-30 14:05:33', '2025-11-22 18:35:33'),
(14, 6, 4, 5, 'Excellent Jade Plant! Easy to care for and looks stunning.', '2025-09-30 14:05:33', '2025-11-22 18:35:33'),
(15, 6, 7, 1, 'Very poor quality. The Jade Plant arrived in bad condition.', '2025-11-03 14:05:33', '2025-11-22 18:35:33'),
(16, 7, 4, 5, 'Amazing quality! This Peace Lily has transformed my space.', '2025-09-24 14:05:33', '2025-11-22 18:35:33'),
(17, 8, 4, 3, 'It\'s okay. The Spider Plant had some issues but is recovering.', '2025-10-07 14:05:33', '2025-11-22 18:35:33'),
(18, 8, 8, 2, 'The Spider Plant arrived with yellowing leaves. Not happy.', '2025-10-11 14:05:33', '2025-11-22 18:35:33'),
(19, 9, 12, 2, 'Below expectations. The Rubber Plant had some issues upon arrival.', '2025-11-05 14:05:33', '2025-11-22 18:35:33'),
(20, 9, 3, 5, 'Perfect Rubber Plant! Healthy, well-packaged, and growing wonderfully.', '2025-10-24 14:05:33', '2025-11-22 18:35:33'),
(21, 10, 10, 4, 'Great Aloe Vera! Minor packaging issues but overall very satisfied.', '2025-10-31 14:05:33', '2025-11-22 18:35:33'),
(22, 11, 2, 5, 'Best purchase ever! This ZZ Plant exceeded all my expectations.', '2025-11-04 14:05:33', '2025-11-22 18:35:33'),
(23, 11, 3, 4, 'Pretty good! The ZZ Plant is healthy but smaller than expected.', '2025-10-29 14:05:33', '2025-11-22 18:35:33'),
(24, 12, 6, 5, 'Perfect addition to my garden! This Pothos is thriving.', '2025-10-17 14:05:33', '2025-11-22 18:35:33'),
(25, 12, 12, 4, 'Pretty good! The Pothos is healthy but smaller than expected.', '2025-10-11 14:05:33', '2025-11-22 18:35:33'),
(26, 13, 3, 5, 'Outstanding! The Monstera is healthy and beautiful.', '2025-09-23 14:05:33', '2025-11-22 18:35:33'),
(27, 14, 4, 5, 'Perfect addition to my garden! This Hibiscus is thriving.', '2025-11-18 14:05:33', '2025-11-22 18:35:33'),
(28, 15, 5, 5, 'Perfect addition to my garden! This Bougainvillea is thriving.', '2025-10-30 14:05:33', '2025-11-22 18:35:33'),
(29, 15, 6, 5, 'Perfect Bougainvillea! Healthy, well-packaged, and growing wonderfully.', '2025-11-08 14:05:33', '2025-11-22 18:35:33'),
(30, 15, 10, 3, 'Fair quality. The Bougainvillea needs extra care to grow properly.', '2025-10-03 14:05:33', '2025-11-22 18:35:33'),
(31, 16, 7, 5, 'Excellent Marigold! Easy to care for and looks stunning.', '2025-10-21 14:05:33', '2025-11-22 18:35:33'),
(32, 16, 10, 4, 'Good purchase. The Marigold is growing well in my garden.', '2025-10-04 14:05:33', '2025-11-22 18:35:33'),
(33, 17, 7, 2, 'Disappointing quality. Expected better for the price.', '2025-11-19 14:05:33', '2025-11-22 18:35:33'),
(34, 17, 6, 5, 'Outstanding! The Jasmine is healthy and beautiful.', '2025-10-21 14:05:33', '2025-11-22 18:35:33'),
(35, 18, 2, 2, 'The Echeveria arrived with yellowing leaves. Not happy.', '2025-10-10 14:05:33', '2025-11-22 18:35:33'),
(36, 18, 7, 2, 'Disappointing quality. Expected better for the price.', '2025-10-20 14:05:33', '2025-11-22 18:35:33'),
(37, 19, 12, 1, 'Very poor quality. The Haworthia arrived in bad condition.', '2025-09-30 14:05:33', '2025-11-22 18:35:33'),
(38, 19, 6, 5, 'Best purchase ever! This Haworthia exceeded all my expectations.', '2025-11-03 14:05:33', '2025-11-22 18:35:33'),
(39, 19, 8, 2, 'Not very satisfied. The Haworthia seems weak and struggling.', '2025-09-28 14:05:33', '2025-11-22 18:35:33'),
(40, 20, 8, 5, 'Five stars! This Sedum is exactly what I was looking for.', '2025-10-17 14:05:33', '2025-11-22 18:35:33'),
(41, 21, 9, 1, 'Very poor quality. The Crassula arrived in bad condition.', '2025-10-02 14:05:33', '2025-11-22 18:35:33'),
(42, 21, 5, 2, 'Disappointing quality. Expected better for the price.', '2025-10-07 14:05:33', '2025-11-22 18:35:33'),
(43, 22, 12, 5, 'Love it! This Kalanchoe adds so much life to my room.', '2025-10-11 14:05:33', '2025-11-22 18:35:33'),
(44, 22, 8, 4, 'Pretty good! The Kalanchoe is healthy but smaller than expected.', '2025-11-21 14:05:33', '2025-11-22 18:35:33'),
(45, 22, 11, 5, 'Perfect addition to my garden! This Kalanchoe is thriving.', '2025-10-04 14:05:33', '2025-11-22 18:35:33'),
(46, 23, 2, 4, 'Nice Basil. Would recommend with minor reservations.', '2025-10-03 14:05:33', '2025-11-22 18:35:33'),
(47, 23, 6, 5, 'Five stars! This Basil is exactly what I was looking for.', '2025-10-27 14:05:33', '2025-11-22 18:35:33'),
(48, 24, 7, 1, 'Worst purchase. The Mint died within a week.', '2025-11-12 14:05:33', '2025-11-22 18:35:33'),
(49, 24, 9, 5, 'Perfect addition to my garden! This Mint is thriving.', '2025-10-09 14:05:33', '2025-11-22 18:35:33'),
(50, 24, 5, 2, 'Poor packaging led to damage. The Mint is recovering slowly.', '2025-10-10 14:05:33', '2025-11-22 18:35:33'),
(51, 25, 12, 5, 'Excellent Coriander! Easy to care for and looks stunning.', '2025-11-08 14:05:33', '2025-11-22 18:35:33'),
(52, 25, 11, 2, 'Poor packaging led to damage. The Coriander is recovering slowly.', '2025-11-03 14:05:33', '2025-11-22 18:35:33'),
(53, 26, 12, 5, 'Highly recommend! The Rosemary arrived in perfect condition.', '2025-11-06 14:05:33', '2025-11-22 18:35:33'),
(54, 27, 11, 5, 'Highly recommend! The Thyme arrived in perfect condition.', '2025-10-20 14:05:33', '2025-11-22 18:35:33'),
(55, 27, 3, 5, 'Perfect addition to my garden! This Thyme is thriving.', '2025-10-13 14:05:33', '2025-11-22 18:35:33'),
(56, 28, 8, 5, 'Perfect Orchid! Healthy, well-packaged, and growing wonderfully.', '2025-10-20 14:05:33', '2025-11-22 18:35:33'),
(57, 29, 7, 3, 'Okay quality. The Anthurium is surviving but not thriving.', '2025-11-12 14:05:33', '2025-11-22 18:35:33'),
(58, 29, 11, 5, 'Love it! This Anthurium adds so much life to my room.', '2025-09-26 14:05:33', '2025-11-22 18:35:33'),
(59, 29, 2, 4, 'Great Anthurium! Minor packaging issues but overall very satisfied.', '2025-10-23 14:05:33', '2025-11-22 18:35:33'),
(60, 30, 11, 4, 'Good quality Gerbera. Took a few days to adjust but doing well now.', '2025-10-16 14:05:33', '2025-11-22 18:35:33'),
(61, 31, 6, 4, 'Satisfied with this Petunia. Good value for money.', '2025-10-02 14:05:33', '2025-11-22 18:35:33'),
(62, 32, 6, 5, 'Highly recommend! The Sunflower arrived in perfect condition.', '2025-10-13 14:05:33', '2025-11-22 18:35:33');

-- --------------------------------------------------------

--
-- Stand-in structure for view `plant_statistics`
-- (See below for the actual view)
--
CREATE TABLE `plant_statistics` (
`plant_id` int
,`plant_name` varchar(255)
,`price` decimal(10,2)
,`quantity` int
,`review_count` bigint
,`avg_rating` decimal(14,4)
,`times_ordered` bigint
,`total_sold` decimal(32,0)
);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','admin') COLLATE utf8mb4_unicode_ci DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `created_at`, `updated_at`) VALUES
(1, 'rutikmahamulkar', 'rutikmahamulkar74@gmail.com', '$2y$10$LNlqXtJHY28FJlLdH7R06O7lSLE4pG9e.1vWWo709FW.Jh7bIL766', 'admin', '2025-11-20 10:58:34', '2025-12-09 09:31:46'),
(2, 'Satyam More', 'satyammore06@gmail.com', '$2y$12$3VY6EzNAqCp8avozWhGB6e1UKFYJf3fNdB6KAi8SqEdJNQSRCsJ22', 'user', '2025-11-20 11:57:56', '2025-11-23 05:58:09'),
(3, 'Subodh Nikam', 'subodh.nikam@gmail.com', '$2y$10$yt06FILPDISS4mf25C/cQ.KEyvzgRkD88i2CVhaUruLiTPElJO4Ai', 'user', '2025-11-22 18:02:08', '2025-11-22 18:02:08'),
(4, 'Omkar Nikam', 'omkar.nikam@gmail.com', '$2y$10$MS/KooYi2GhabEUavfLvyuE9EYji4wP9VVATyp2UbFe9Y.vit/bkK', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(5, 'Siddhrath Mane', 'siddhrath.mane@gmail.com', '$2y$10$FjLoKU2LHTPmKHZfRWIEzuNIXmXJvASB38I.YLVfJ1HGFKsKccYSK', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(6, 'Shravan Mane', 'shravan.mane@gmail.com', '$2y$10$e3t4Lnv8rN/yKc5LPqi4Ue1yVP97kFRDFVOGKIwFDnhSgXywTpBw6', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(7, 'Anish Dhanawade', 'anish.dhanawade@gmail.com', '$2y$10$FRA2gR2HYkmldfiKH0xYPeiFx7FAVqN0sHWCQWoGUfz38fD6yZJJO', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(8, 'Aditya Dhanawade', 'aditya.dhanawade@gmail.com', '$2y$10$eLSJ73CIWYs6RbLLiUck5Ova5QRduhi4Yk3Lj/uIBTfE0mLBIhVt6', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(9, 'Tukaram Jagadale', 'tukaram.jagadale@gmail.com', '$2y$10$AIqQx5A3bVU6FqZj8vIRx.6jk.M7RFOwu2nq3tx8295IRpSl3DYRC', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(10, 'Vijay Jagtap', 'vijay.jagtap@gmail.com', '$2y$10$bMyLb6eFXI/xU8jqimxUKeJ6a/gxPMqE.niqlWW/VottiNtUuKaCW', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(11, 'Prathamesh Bansode', 'prathamesh.bansode@gmail.com', '$2y$10$K9WGwZGufJxdKI6JbwOJneevD8tf6xMjtTg4N43p8NSKnpDhSYmXe', 'user', '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(12, 'Vaibhav Patil', 'vaibhav.patil@gmail.com', '$2y$10$4EV3KNGfq6f1tfVtHwsUAuohEMmG4F92Ysdn1DtBl7jN5ysAfpLY2', 'user', '2025-11-22 18:02:10', '2025-11-22 18:02:10');

-- --------------------------------------------------------

--
-- Stand-in structure for view `user_order_summary`
-- (See below for the actual view)
--
CREATE TABLE `user_order_summary` (
`id` int
,`username` varchar(50)
,`email` varchar(100)
,`total_orders` bigint
,`total_spent` decimal(32,2)
,`last_order_date` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `user_profiles`
--

CREATE TABLE `user_profiles` (
  `profile_id` int NOT NULL,
  `user_id` int NOT NULL,
  `first_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `city` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `postal_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT 'India',
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_profiles`
--

INSERT INTO `user_profiles` (`profile_id`, `user_id`, `first_name`, `last_name`, `phone`, `address`, `city`, `state`, `postal_code`, `country`, `date_of_birth`, `gender`, `avatar`, `created_at`, `updated_at`) VALUES
(1, 1, 'Rutik', 'Mahamulkar', '84596 27009', 'Karanje, Satrara', 'Satara', 'Maharashtra', '', 'India', NULL, NULL, NULL, '2025-11-20 10:58:34', '2025-11-22 18:45:09'),
(2, 2, 'Satyam', 'More', '09021679551', 'near chaundeshwari temple ,At post goware\nTal Karad Dist Satara', 'Karad', 'Maharashtra', '415105', 'India', NULL, NULL, NULL, '2025-11-20 11:57:56', '2025-11-22 18:42:52'),
(3, 3, 'Subodh', 'Nikam', '9876543210', 'Koparde, Satara District', 'Koparde', 'Maharashtra', '415001', 'India', NULL, NULL, NULL, '2025-11-22 18:02:08', '2025-11-23 05:00:59'),
(4, 4, 'Omkar', 'Nikam', '9876543211', 'Koparde, Satara District', 'Koparde', 'Maharashtra', '415001', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(5, 5, 'Siddhrath', 'Mane', '9876543212', 'Satara City', 'Satara', 'Maharashtra', '415002', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(6, 6, 'Shravan', 'Mane', '9876543213', 'Satara City', 'Satara', 'Maharashtra', '415002', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(7, 7, 'Anish', 'Dhanawade', '9876543214', 'Medha, Satara District', 'Medha', 'Maharashtra', '415003', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(8, 8, 'Aditya', 'Dhanawade', '9876543215', 'Medha, Satara District', 'Medha', 'Maharashtra', '415003', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(9, 9, 'Tukaram', 'Jagadale', '9876543216', 'Koregaon, Satara District', 'Koregaon', 'Maharashtra', '415501', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(10, 10, 'Vijay', 'Jagtap', '9876543217', 'Karad, Satara District', 'Karad', 'Maharashtra', '415110', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(11, 11, 'Prathamesh', 'Bansode', '9876543218', 'Saidapur, Satara District', 'Saidapur', 'Maharashtra', '415004', 'India', NULL, NULL, NULL, '2025-11-22 18:02:09', '2025-11-22 18:02:09'),
(12, 12, 'Vaibhav', 'Patil', '9876543219', 'Patan, Satara District', 'Patan', 'Maharashtra', '415206', 'India', NULL, NULL, NULL, '2025-11-22 18:02:10', '2025-11-22 18:02:10');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `wishlist_id` int NOT NULL,
  `user_id` int NOT NULL,
  `plant_id` int NOT NULL,
  `added_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure for view `category_performance`
--
DROP TABLE IF EXISTS `category_performance`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `category_performance`  AS SELECT `pc`.`category_id` AS `category_id`, `pc`.`name` AS `category_name`, count(distinct `p`.`plant_id`) AS `total_plants`, count(distinct `oi`.`order_item_id`) AS `total_orders`, coalesce(sum(`oi`.`total`),0) AS `total_revenue` FROM ((`plant_categories` `pc` left join `plants` `p` on((`pc`.`category_id` = `p`.`category_id`))) left join `order_items` `oi` on((`p`.`plant_id` = `oi`.`plant_id`))) GROUP BY `pc`.`category_id` ;

-- --------------------------------------------------------

--
-- Structure for view `daily_sales_report`
--
DROP TABLE IF EXISTS `daily_sales_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `daily_sales_report`  AS SELECT cast(`orders`.`created_at` as date) AS `sale_date`, count(`orders`.`order_id`) AS `total_orders`, sum(`orders`.`total_amount`) AS `total_revenue`, avg(`orders`.`total_amount`) AS `avg_order_value` FROM `orders` WHERE (`orders`.`status` <> 'cancelled') GROUP BY cast(`orders`.`created_at` as date) ORDER BY `sale_date` DESC ;

-- --------------------------------------------------------

--
-- Structure for view `plant_statistics`
--
DROP TABLE IF EXISTS `plant_statistics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `plant_statistics`  AS SELECT `p`.`plant_id` AS `plant_id`, `p`.`plant_name` AS `plant_name`, `p`.`price` AS `price`, `p`.`quantity` AS `quantity`, count(distinct `pr`.`review_id`) AS `review_count`, coalesce(avg(`pr`.`rating`),0) AS `avg_rating`, count(distinct `oi`.`order_item_id`) AS `times_ordered`, coalesce(sum(`oi`.`quantity`),0) AS `total_sold` FROM ((`plants` `p` left join `plant_reviews` `pr` on((`p`.`plant_id` = `pr`.`plant_id`))) left join `order_items` `oi` on((`p`.`plant_id` = `oi`.`plant_id`))) GROUP BY `p`.`plant_id` ;

-- --------------------------------------------------------

--
-- Structure for view `user_order_summary`
--
DROP TABLE IF EXISTS `user_order_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `user_order_summary`  AS SELECT `u`.`id` AS `id`, `u`.`username` AS `username`, `u`.`email` AS `email`, count(distinct `o`.`order_id`) AS `total_orders`, coalesce(sum(`o`.`total_amount`),0) AS `total_spent`, max(`o`.`created_at`) AS `last_order_date` FROM (`users` `u` left join `orders` `o` on((`u`.`id` = `o`.`user_id`))) GROUP BY `u`.`id` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_plant` (`plant_id`);

--
-- Indexes for table `consultations`
--
ALTER TABLE `consultations`
  ADD PRIMARY KEY (`consultation_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_date` (`preferred_date`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`membership_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_order_number` (`order_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_plant` (`plant_id`);

--
-- Indexes for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_otp` (`otp`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_token` (`token`);

--
-- Indexes for table `plants`
--
ALTER TABLE `plants`
  ADD PRIMARY KEY (`plant_id`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_price` (`price`),
  ADD KEY `idx_name` (`plant_name`),
  ADD KEY `idx_image_url` (`image_url`);
ALTER TABLE `plants` ADD FULLTEXT KEY `idx_search` (`plant_name`,`scientific_name`,`description`);

--
-- Indexes for table `plant_categories`
--
ALTER TABLE `plant_categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_name` (`name`);

--
-- Indexes for table `plant_reviews`
--
ALTER TABLE `plant_reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `idx_plant` (`plant_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_rating` (`rating`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`);

--
-- Indexes for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD PRIMARY KEY (`profile_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`plant_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_plant` (`plant_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `consultations`
--
ALTER TABLE `consultations`
  MODIFY `consultation_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `membership_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `otp_verifications`
--
ALTER TABLE `otp_verifications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `plants`
--
ALTER TABLE `plants`
  MODIFY `plant_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `plant_categories`
--
ALTER TABLE `plant_categories`
  MODIFY `category_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `plant_reviews`
--
ALTER TABLE `plant_reviews`
  MODIFY `review_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `user_profiles`
--
ALTER TABLE `user_profiles`
  MODIFY `profile_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `wishlist_id` int NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`plant_id`) ON DELETE CASCADE;

--
-- Constraints for table `consultations`
--
ALTER TABLE `consultations`
  ADD CONSTRAINT `consultations_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `memberships_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`plant_id`);

--
-- Constraints for table `plant_reviews`
--
ALTER TABLE `plant_reviews`
  ADD CONSTRAINT `plant_reviews_ibfk_1` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`plant_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `plant_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_profiles`
--
ALTER TABLE `user_profiles`
  ADD CONSTRAINT `user_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`plant_id`) REFERENCES `plants` (`plant_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
