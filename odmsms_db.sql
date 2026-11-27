-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 27, 2026 at 12:36 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `odmsms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `accesslog`
--

CREATE TABLE `accesslog` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `login_time` timestamp NULL DEFAULT current_timestamp(),
  `logout_time` timestamp NULL DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `accesslog`
--

INSERT INTO `accesslog` (`log_id`, `user_id`, `login_time`, `logout_time`, `ip_address`) VALUES
(1, 3, '2026-11-27 10:47:51', NULL, '::1');

-- --------------------------------------------------------

--
-- Table structure for table `adminprofile`
--

CREATE TABLE `adminprofile` (
  `admin_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `designation` varchar(100) DEFAULT 'Digital Marketing Engineer',
  `specialization` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `adminprofile`
--

INSERT INTO `adminprofile` (`admin_id`, `user_id`, `designation`, `specialization`) VALUES
(1, 1, 'Lead Digital Marketing Engineer', 'Meta Ads, Google Ads, SEO & Web Dev');

-- --------------------------------------------------------

--
-- Table structure for table `auditlog`
--

CREATE TABLE `auditlog` (
  `audit_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action_type` varchar(50) NOT NULL,
  `table_name` varchar(60) NOT NULL,
  `record_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `auditlog`
--

INSERT INTO `auditlog` (`audit_id`, `user_id`, `action_type`, `table_name`, `record_id`, `details`, `created_at`) VALUES
(1, 3, 'REGISTER', 'UserAccount', 3, 'New client registered: tayeefa155@gmail.com (Tayef Shop)', '2026-11-27 10:47:40');

-- --------------------------------------------------------

--
-- Table structure for table `clientprofile`
--

CREATE TABLE `clientprofile` (
  `client_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_name` varchar(120) DEFAULT NULL,
  `business_type` varchar(80) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `website_url` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clientprofile`
--

INSERT INTO `clientprofile` (`client_id`, `user_id`, `company_name`, `business_type`, `address`, `website_url`) VALUES
(1, 2, 'Chattogram Fashion Mart', 'F-Commerce / Online Shop', 'GEC Circle, Chattogram', 'https://ctgfashion.example.com'),
(2, 3, 'Tayef Shop', 'Startup', 'Chawkbazar.chattograme. devpahar.college road.', '');

-- --------------------------------------------------------

--
-- Table structure for table `coupon`
--

CREATE TABLE `coupon` (
  `coupon_id` int(11) NOT NULL,
  `code` varchar(40) NOT NULL,
  `discount_type` enum('Percentage','Fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL CHECK (`discount_value` > 0),
  `expiry_date` date NOT NULL,
  `usage_limit` int(11) NOT NULL CHECK (`usage_limit` > 0),
  `used_count` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `coupon`
--

INSERT INTO `coupon` (`coupon_id`, `code`, `discount_type`, `discount_value`, `expiry_date`, `usage_limit`, `used_count`, `is_active`) VALUES
(1, 'WELCOME10', 'Percentage', 10.00, '2027-12-31', 100, 0, 1),
(2, 'FLAT500', 'Fixed', 500.00, '2027-12-31', 50, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `deliverable`
--

CREATE TABLE `deliverable` (
  `deliverable_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `file_title` varchar(150) NOT NULL,
  `file_url` varchar(255) NOT NULL,
  `uploaded_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deliverable`
--

INSERT INTO `deliverable` (`deliverable_id`, `item_id`, `uploaded_by`, `file_title`, `file_url`, `uploaded_at`) VALUES
(1, 1, 1, 'Winter Campaign ROI & Reach Report (PDF)', 'https://drive.google.com/example-campaign-report', '2026-11-27 10:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `invoice`
--

CREATE TABLE `invoice` (
  `invoice_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `issued_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoice`
--

INSERT INTO `invoice` (`invoice_id`, `order_id`, `invoice_number`, `subtotal`, `tax_amount`, `total_amount`, `issued_at`) VALUES
(1, 1, 'INV-2026-1001', 7000.00, 0.00, 6500.00, '2026-11-27 10:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `notification`
--

CREATE TABLE `notification` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notification`
--

INSERT INTO `notification` (`notification_id`, `user_id`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 'Your Order #1 has been marked Completed. You can now download deliverables and leave a review.', 0, '2026-11-27 10:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `orderitem`
--

CREATE TABLE `orderitem` (
  `item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `package_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1 CHECK (`quantity` > 0),
  `price` decimal(10,2) NOT NULL CHECK (`price` >= 0),
  `requirements` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orderitem`
--

INSERT INTO `orderitem` (`item_id`, `order_id`, `package_id`, `quantity`, `price`, `requirements`) VALUES
(1, 1, 2, 1, 7000.00, 'Boost winter jacket collection targeting Dhaka & Chattogram buyers.');

-- --------------------------------------------------------

--
-- Table structure for table `orderstatushistory`
--

CREATE TABLE `orderstatushistory` (
  `history_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `old_status` varchar(30) DEFAULT NULL,
  `new_status` varchar(30) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `remark` varchar(255) DEFAULT NULL,
  `changed_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orderstatushistory`
--

INSERT INTO `orderstatushistory` (`history_id`, `order_id`, `old_status`, `new_status`, `changed_by`, `remark`, `changed_at`) VALUES
(1, 1, 'Pending', 'Confirmed', 1, 'bKash TrxID verified', '2026-11-27 10:04:59'),
(2, 1, 'Confirmed', 'In Progress', 1, 'Campaign launched on Meta Ads Manager', '2026-11-27 10:04:59'),
(3, 1, 'In Progress', 'Completed', 1, 'Final ROI report uploaded', '2026-11-27 10:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `method_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL CHECK (`amount` > 0),
  `transaction_id` varchar(100) NOT NULL,
  `payment_status` enum('Pending','Verified','Failed') DEFAULT 'Pending',
  `paid_at` timestamp NULL DEFAULT current_timestamp(),
  `verified_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `order_id`, `method_id`, `amount`, `transaction_id`, `payment_status`, `paid_at`, `verified_by`) VALUES
(1, 1, 1, 6500.00, 'BKX99887766', 'Verified', '2026-11-27 10:04:59', 1);

--
-- Triggers `payment`
--
DELIMITER $$
CREATE TRIGGER `trg_payment_verification_audit` AFTER UPDATE ON `payment` FOR EACH ROW BEGIN
    IF OLD.payment_status <> NEW.payment_status THEN
        INSERT INTO AuditLog (user_id, action_type, table_name, record_id, details)
        VALUES (COALESCE(@current_user_id, 1), 'PAYMENT_UPDATE', 'Payment', NEW.payment_id,
                CONCAT('Payment TrxID ', NEW.transaction_id, ' marked as ', NEW.payment_status));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `paymentmethod`
--

CREATE TABLE `paymentmethod` (
  `method_id` int(11) NOT NULL,
  `method_name` varchar(60) NOT NULL,
  `account_details` varchar(150) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `paymentmethod`
--

INSERT INTO `paymentmethod` (`method_id`, `method_name`, `account_details`, `is_active`) VALUES
(1, 'bKash', 'Merchant: 01811-000001 (Payment)', 1),
(2, 'Nagad', 'Personal/Merchant: 01811-000001', 1),
(3, 'Bank Transfer', 'Islami Bank BD - A/C: 2050123456789', 1),
(4, 'Card', 'Visa / Mastercard Gateway', 1);

-- --------------------------------------------------------

--
-- Table structure for table `review`
--

CREATE TABLE `review` (
  `review_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `review`
--

INSERT INTO `review` (`review_id`, `order_id`, `client_id`, `service_id`, `rating`, `comment`, `created_at`) VALUES
(1, 1, 1, 1, 5, 'Excellent ROAS! Got 120+ confirmed orders within 15 days.', '2026-11-27 10:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `service`
--

CREATE TABLE `service` (
  `service_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `base_price` decimal(10,2) NOT NULL CHECK (`base_price` >= 0),
  `status` enum('Active','Inactive') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `service`
--

INSERT INTO `service` (`service_id`, `category_id`, `admin_id`, `title`, `description`, `base_price`, `status`, `created_at`) VALUES
(1, 1, 1, 'Facebook & Instagram Ads Campaign', 'High-converting sales and lead generation campaigns with pixel setup.', 3500.00, 'Active', '2026-11-27 10:04:59'),
(2, 2, 1, 'Complete Website SEO Optimization', 'On-page SEO, keyword research, speed optimization, and monthly audit.', 6000.00, 'Active', '2026-11-27 10:04:59'),
(3, 3, 1, 'E-Commerce Landing Page Development', 'Fast, mobile-friendly product landing page with order form.', 8000.00, 'Active', '2026-11-27 10:04:59'),
(4, 4, 1, 'Social Media Branding & Ad Creatives', 'Eye-catching ad posters, cover design, and brand color kit.', 2500.00, 'Active', '2026-11-27 10:04:59');

-- --------------------------------------------------------

--
-- Table structure for table `servicecategory`
--

CREATE TABLE `servicecategory` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `servicecategory`
--

INSERT INTO `servicecategory` (`category_id`, `category_name`, `description`) VALUES
(1, 'Social Media Ads', 'Facebook, Instagram and TikTok targeted ad campaigns'),
(2, 'SEO & Search Ads', 'Google ranking optimization and PPC search ads'),
(3, 'Web Development', 'Business websites and e-commerce landing pages'),
(4, 'Graphic Design', 'Brand logos, banners, and social media creatives');

-- --------------------------------------------------------

--
-- Table structure for table `serviceorder`
--

CREATE TABLE `serviceorder` (
  `order_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `coupon_id` int(11) DEFAULT NULL,
  `order_date` timestamp NULL DEFAULT current_timestamp(),
  `total_amount` decimal(10,2) NOT NULL CHECK (`total_amount` >= 0),
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('Pending','Confirmed','In Progress','Completed','Cancelled') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `serviceorder`
--

INSERT INTO `serviceorder` (`order_id`, `client_id`, `coupon_id`, `order_date`, `total_amount`, `discount_amount`, `status`) VALUES
(1, 1, 2, '2026-11-27 10:04:59', 6500.00, 500.00, 'Completed');

--
-- Triggers `serviceorder`
--
DELIMITER $$
CREATE TRIGGER `trg_order_status_history` AFTER UPDATE ON `serviceorder` FOR EACH ROW BEGIN
    DECLARE v_client_user_id INT;
    IF OLD.status <> NEW.status THEN
        INSERT INTO OrderStatusHistory (order_id, old_status, new_status, changed_by, remark)
        VALUES (NEW.order_id, OLD.status, NEW.status, COALESCE(@current_user_id, 1),
                CONCAT('Status changed from ', OLD.status, ' to ', NEW.status));

        INSERT INTO AuditLog (user_id, action_type, table_name, record_id, details)
        VALUES (COALESCE(@current_user_id, 1), 'UPDATE_STATUS', 'ServiceOrder', NEW.order_id,
                CONCAT('Order #', NEW.order_id, ' moved to ', NEW.status));

        SELECT user_id INTO v_client_user_id FROM ClientProfile WHERE client_id = NEW.client_id;
        INSERT INTO Notification (user_id, message)
        VALUES (v_client_user_id, CONCAT('Your Order #', NEW.order_id, ' status is now: ', NEW.status));
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `servicepackage`
--

CREATE TABLE `servicepackage` (
  `package_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `package_name` enum('Basic','Standard','Premium') NOT NULL,
  `price` decimal(10,2) NOT NULL CHECK (`price` >= 0),
  `duration_days` int(11) NOT NULL CHECK (`duration_days` > 0),
  `features` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `servicepackage`
--

INSERT INTO `servicepackage` (`package_id`, `service_id`, `package_name`, `price`, `duration_days`, `features`) VALUES
(1, 1, 'Basic', 3500.00, 7, '1 Ad Campaign, Audience Research, 7 Days Monitoring'),
(2, 1, 'Standard', 7000.00, 15, '3 Ad Campaigns, Pixel & Retargeting, Weekly Report'),
(3, 1, 'Premium', 12000.00, 30, 'Full Funnel Ads, A/B Testing, Daily Optimization & Live Dashboard'),
(4, 2, 'Basic', 6000.00, 14, '10 Keywords Research, On-Page SEO for 5 Pages'),
(5, 2, 'Premium', 14000.00, 30, 'Full Technical SEO, Backlinks & Competitor Audit Report'),
(6, 3, 'Standard', 8000.00, 10, 'Responsive Landing Page, Order Form & Speed Optimization'),
(7, 4, 'Basic', 2500.00, 4, '5 Custom Ad Banners + Source Files');

-- --------------------------------------------------------

--
-- Table structure for table `useraccount`
--

CREATE TABLE `useraccount` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(25) DEFAULT NULL,
  `role` enum('Client','Admin') NOT NULL DEFAULT 'Client',
  `status` enum('Active','Suspended') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `useraccount`
--

INSERT INTO `useraccount` (`user_id`, `full_name`, `email`, `password_hash`, `phone`, `role`, `status`, `created_at`) VALUES
(1, 'Omar Marketing Engineer', 'admin@odmsms.com', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', '01811000001', 'Admin', 'Active', '2026-11-27 10:04:59'),
(2, 'Rafiq Online Shop', 'client@odmsms.com', '8d969eef6ecad3c29a3a629280e686cf0c3f5d5a86aff3ca12020c923adc6c92', '01711000002', 'Client', 'Active', '2026-11-27 10:04:59'),
(3, 'Mohammad Tayef', 'tayeefa155@gmail.com', '$2y$10$coneewF553VoQ7W1U7JgXOvH11z5Xo4CGQKUhonHB5iBU8gV3ov.2', '01601741696', 'Client', 'Active', '2026-11-27 10:47:40');

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_sales_analytics`
-- (See below for the actual view)
--
CREATE TABLE `vw_sales_analytics` (
`order_month` varchar(7)
,`total_orders` bigint(21)
,`total_revenue` decimal(32,2)
,`total_discounts` decimal(32,2)
);

-- --------------------------------------------------------

--
-- Stand-in structure for view `vw_top_services`
-- (See below for the actual view)
--
CREATE TABLE `vw_top_services` (
`service_id` int(11)
,`service_title` varchar(150)
,`category_name` varchar(100)
,`total_ordered` bigint(21)
,`gross_sales` decimal(42,2)
,`avg_rating` decimal(12,1)
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `accesslog`
--
ALTER TABLE `accesslog`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `adminprofile`
--
ALTER TABLE `adminprofile`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `auditlog`
--
ALTER TABLE `auditlog`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `clientprofile`
--
ALTER TABLE `clientprofile`
  ADD PRIMARY KEY (`client_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `coupon`
--
ALTER TABLE `coupon`
  ADD PRIMARY KEY (`coupon_id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `deliverable`
--
ALTER TABLE `deliverable`
  ADD PRIMARY KEY (`deliverable_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `invoice`
--
ALTER TABLE `invoice`
  ADD PRIMARY KEY (`invoice_id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`);

--
-- Indexes for table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `orderitem`
--
ALTER TABLE `orderitem`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `package_id` (`package_id`);

--
-- Indexes for table `orderstatushistory`
--
ALTER TABLE `orderstatushistory`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `method_id` (`method_id`),
  ADD KEY `verified_by` (`verified_by`);

--
-- Indexes for table `paymentmethod`
--
ALTER TABLE `paymentmethod`
  ADD PRIMARY KEY (`method_id`),
  ADD UNIQUE KEY `method_name` (`method_name`);

--
-- Indexes for table `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `service`
--
ALTER TABLE `service`
  ADD PRIMARY KEY (`service_id`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `idx_service_cat` (`category_id`);

--
-- Indexes for table `servicecategory`
--
ALTER TABLE `servicecategory`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `serviceorder`
--
ALTER TABLE `serviceorder`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `coupon_id` (`coupon_id`),
  ADD KEY `idx_order_client` (`client_id`),
  ADD KEY `idx_order_status` (`status`);

--
-- Indexes for table `servicepackage`
--
ALTER TABLE `servicepackage`
  ADD PRIMARY KEY (`package_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `useraccount`
--
ALTER TABLE `useraccount`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `accesslog`
--
ALTER TABLE `accesslog`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `adminprofile`
--
ALTER TABLE `adminprofile`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `auditlog`
--
ALTER TABLE `auditlog`
  MODIFY `audit_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `clientprofile`
--
ALTER TABLE `clientprofile`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `coupon`
--
ALTER TABLE `coupon`
  MODIFY `coupon_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `deliverable`
--
ALTER TABLE `deliverable`
  MODIFY `deliverable_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `invoice`
--
ALTER TABLE `invoice`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orderitem`
--
ALTER TABLE `orderitem`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orderstatushistory`
--
ALTER TABLE `orderstatushistory`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `paymentmethod`
--
ALTER TABLE `paymentmethod`
  MODIFY `method_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `review`
--
ALTER TABLE `review`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `service`
--
ALTER TABLE `service`
  MODIFY `service_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `servicecategory`
--
ALTER TABLE `servicecategory`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `serviceorder`
--
ALTER TABLE `serviceorder`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `servicepackage`
--
ALTER TABLE `servicepackage`
  MODIFY `package_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `useraccount`
--
ALTER TABLE `useraccount`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

-- --------------------------------------------------------

--
-- Structure for view `vw_sales_analytics`
--
DROP TABLE IF EXISTS `vw_sales_analytics`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_sales_analytics`  AS SELECT date_format(`serviceorder`.`order_date`,'%Y-%m') AS `order_month`, count(`serviceorder`.`order_id`) AS `total_orders`, sum(case when `serviceorder`.`status` in ('Confirmed','In Progress','Completed') then `serviceorder`.`total_amount` else 0 end) AS `total_revenue`, sum(`serviceorder`.`discount_amount`) AS `total_discounts` FROM `serviceorder` GROUP BY date_format(`serviceorder`.`order_date`,'%Y-%m') ;

-- --------------------------------------------------------

--
-- Structure for view `vw_top_services`
--
DROP TABLE IF EXISTS `vw_top_services`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `vw_top_services`  AS SELECT `s`.`service_id` AS `service_id`, `s`.`title` AS `service_title`, `sc`.`category_name` AS `category_name`, count(`oi`.`item_id`) AS `total_ordered`, coalesce(sum(`oi`.`price` * `oi`.`quantity`),0) AS `gross_sales`, coalesce(round(avg(`r`.`rating`),1),0) AS `avg_rating` FROM ((((`service` `s` join `servicecategory` `sc` on(`s`.`category_id` = `sc`.`category_id`)) left join `servicepackage` `sp` on(`s`.`service_id` = `sp`.`service_id`)) left join `orderitem` `oi` on(`sp`.`package_id` = `oi`.`package_id`)) left join `review` `r` on(`s`.`service_id` = `r`.`service_id`)) GROUP BY `s`.`service_id`, `s`.`title`, `sc`.`category_name` ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `accesslog`
--
ALTER TABLE `accesslog`
  ADD CONSTRAINT `accesslog_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `useraccount` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `adminprofile`
--
ALTER TABLE `adminprofile`
  ADD CONSTRAINT `adminprofile_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `useraccount` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `auditlog`
--
ALTER TABLE `auditlog`
  ADD CONSTRAINT `auditlog_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `useraccount` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `clientprofile`
--
ALTER TABLE `clientprofile`
  ADD CONSTRAINT `clientprofile_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `useraccount` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `deliverable`
--
ALTER TABLE `deliverable`
  ADD CONSTRAINT `deliverable_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `orderitem` (`item_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `deliverable_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `adminprofile` (`admin_id`);

--
-- Constraints for table `invoice`
--
ALTER TABLE `invoice`
  ADD CONSTRAINT `invoice_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `serviceorder` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `notification`
--
ALTER TABLE `notification`
  ADD CONSTRAINT `notification_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `useraccount` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `orderitem`
--
ALTER TABLE `orderitem`
  ADD CONSTRAINT `orderitem_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `serviceorder` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orderitem_ibfk_2` FOREIGN KEY (`package_id`) REFERENCES `servicepackage` (`package_id`);

--
-- Constraints for table `orderstatushistory`
--
ALTER TABLE `orderstatushistory`
  ADD CONSTRAINT `orderstatushistory_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `serviceorder` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orderstatushistory_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `useraccount` (`user_id`);

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `serviceorder` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`method_id`) REFERENCES `paymentmethod` (`method_id`),
  ADD CONSTRAINT `payment_ibfk_3` FOREIGN KEY (`verified_by`) REFERENCES `adminprofile` (`admin_id`) ON DELETE SET NULL;

--
-- Constraints for table `review`
--
ALTER TABLE `review`
  ADD CONSTRAINT `review_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `serviceorder` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `review_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clientprofile` (`client_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `review_ibfk_3` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE;

--
-- Constraints for table `service`
--
ALTER TABLE `service`
  ADD CONSTRAINT `service_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `servicecategory` (`category_id`),
  ADD CONSTRAINT `service_ibfk_2` FOREIGN KEY (`admin_id`) REFERENCES `adminprofile` (`admin_id`);

--
-- Constraints for table `serviceorder`
--
ALTER TABLE `serviceorder`
  ADD CONSTRAINT `serviceorder_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clientprofile` (`client_id`),
  ADD CONSTRAINT `serviceorder_ibfk_2` FOREIGN KEY (`coupon_id`) REFERENCES `coupon` (`coupon_id`) ON DELETE SET NULL;

--
-- Constraints for table `servicepackage`
--
ALTER TABLE `servicepackage`
  ADD CONSTRAINT `servicepackage_ibfk_1` FOREIGN KEY (`service_id`) REFERENCES `service` (`service_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
