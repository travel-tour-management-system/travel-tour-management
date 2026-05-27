-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 14, 2025 at 07:55 PM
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
-- Database: `travel_tour_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendance_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `month` varchar(20) NOT NULL,
  `year` int(11) NOT NULL,
  `days_present` int(11) NOT NULL CHECK (`days_present` <= 22),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attendance_id`, `user_id`, `month`, `year`, `days_present`, `created_at`) VALUES
(1, 1, 'November', 2025, 19, '2025-12-10 17:59:41'),
(2, 2, 'November', 2025, 14, '2025-12-10 17:59:41'),
(3, 3, 'November', 2025, 22, '2025-12-10 17:59:41'),
(4, 4, 'November', 2025, 17, '2025-12-10 17:59:41'),
(5, 5, 'November', 2025, 10, '2025-12-10 17:59:41'),
(6, 6, 'November', 2025, 21, '2025-12-10 17:59:41'),
(7, 7, 'November', 2025, 13, '2025-12-10 17:59:41'),
(8, 8, 'November', 2025, 18, '2025-12-10 17:59:41'),
(9, 9, 'November', 2025, 7, '2025-12-10 17:59:41'),
(10, 10, 'November', 2025, 20, '2025-12-10 17:59:41'),
(11, 11, 'November', 2025, 12, '2025-12-10 17:59:41'),
(12, 12, 'November', 2025, 16, '2025-12-10 17:59:41'),
(13, 13, 'November', 2025, 9, '2025-12-10 17:59:41'),
(14, 14, 'November', 2025, 22, '2025-12-10 17:59:41'),
(15, 15, 'November', 2025, 15, '2025-12-10 17:59:41'),
(16, 16, 'November', 2025, 8, '2025-12-10 17:59:41'),
(17, 17, 'November', 2025, 11, '2025-12-10 17:59:41'),
(18, 18, 'November', 2025, 6, '2025-12-10 17:59:41'),
(19, 19, 'November', 2025, 22, '2025-12-10 17:59:41'),
(20, 20, 'November', 2025, 5, '2025-12-10 17:59:41'),
(21, 21, 'November', 2025, 18, '2025-12-10 17:59:41'),
(22, 22, 'November', 2025, 4, '2025-12-10 17:59:41'),
(23, 23, 'November', 2025, 20, '2025-12-10 17:59:41'),
(24, 1, 'December', 2025, 16, '2025-12-11 17:41:23');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `tour_id` int(11) NOT NULL,
  `participants` int(11) NOT NULL DEFAULT 1,
  `total_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('confirmed','cancelled') DEFAULT 'confirmed',
  `created_at` datetime DEFAULT current_timestamp(),
  `driver_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `client_id`, `tour_id`, `participants`, `total_price`, `status`, `created_at`, `driver_id`) VALUES
(1, 1, 1, 2, 378.00, 'confirmed', '2025-11-01 10:00:00', NULL),
(2, 2, 5, 1, 100.00, 'confirmed', '2025-11-02 09:30:00', NULL),
(3, 3, 3, 3, 372.00, 'confirmed', '2025-11-02 11:15:00', NULL),
(5, 1, 6, 2, 688.00, 'confirmed', '2025-11-03 13:20:00', NULL),
(6, 2, 10, 1, 993.00, 'confirmed', '2025-11-03 14:00:00', NULL),
(7, 3, 8, 2, 3088.00, 'cancelled', '2025-11-03 15:30:00', NULL),
(8, 4, 7, 5, 3165.00, 'confirmed', '2025-11-03 16:45:00', NULL),
(9, 1, 9, 2, 2310.00, 'confirmed', '2025-11-03 17:00:00', NULL),
(10, 2, 4, 3, 600.00, 'confirmed', '2025-11-03 17:15:00', 2),
(11, 6, 5, 1, 100.00, 'confirmed', '2025-11-18 20:31:37', 3),
(12, 2, 11, 1, 30.00, 'confirmed', '2025-11-21 21:36:24', NULL),
(13, 6, 1, 1, 189.00, 'confirmed', '2025-11-21 21:37:38', NULL),
(14, 2, 1, 1, 189.00, 'confirmed', '2025-11-24 09:05:31', NULL),
(15, 3, 11, 1, 30.00, 'confirmed', '2025-11-25 16:39:32', NULL),
(16, 7, 9, 1, 1155.00, 'confirmed', '2025-11-25 16:40:15', NULL),
(17, 7, 10, 1, 993.00, 'confirmed', '2025-11-25 16:54:35', NULL),
(18, 2, 3, 1, 124.00, 'confirmed', '2025-11-26 16:46:28', NULL),
(19, 2, 9, 1, 1155.00, 'confirmed', '2025-12-11 22:10:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `clients`
--

CREATE TABLE `clients` (
  `client_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clients`
--

INSERT INTO `clients` (`client_id`, `name`, `email`, `phone`, `address`, `created_at`) VALUES
(1, 'Abhay Hurkhoo', 'abhayhurkhoo@gmail.com', '58332418', NULL, '2025-10-30 08:35:35'),
(2, 'lovesh', 'lovesh@gmail.com', '5678768', 'camp thorel', '2025-11-03 12:05:56'),
(3, 'paul', 'paul@gmail.com', '567876543', 'port louis', '2025-11-03 12:07:29'),
(4, 'sara', 'sara@gmail.com', '51234567', 'flacq', '2025-11-03 12:07:29'),
(6, 'lionel messi', 'lionel@gmail.com', '567898746', 'argentina', '2025-11-15 19:08:35'),
(7, 'ritesh', 'rlmungul@gmail.com', '576767689', 'st julien', '2025-11-24 12:42:41');

-- --------------------------------------------------------

--
-- Table structure for table `drivers`
--

CREATE TABLE `drivers` (
  `driver_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `driver_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `vehicle` varchar(100) DEFAULT NULL,
  `status` enum('available','on tour','inactive') DEFAULT 'available'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `drivers`
--

INSERT INTO `drivers` (`driver_id`, `user_id`, `driver_name`, `phone`, `vehicle`, `status`) VALUES
(2, 5, 'James David', '57893456', 'Nissan Caravan', 'on tour'),
(3, 6, 'John Matthews', '59451230', 'Hyundai Starex', 'on tour'),
(4, 7, 'Ricky Lambert', '54673987', 'Toyota', 'available'),
(5, 8, 'Michael Chen', '5 712 3456', 'Toyota Hiace', 'available'),
(6, 9, 'Sarah Johnson', '5 723 4567', 'Hyundai Grand Starex', 'available'),
(7, 10, 'Robert Wilson', '5 734 5678', 'Nissan Urvan', 'available'),
(8, 11, 'Maria Garcia', '5 745 6789', 'Toyota Alphard', 'inactive'),
(9, 12, 'David Brown', '5 756 7890', 'Mercedes-Benz Sprinter', 'available'),
(10, 13, 'Lisa Anderson', '5 767 8901', 'Ford Transit', 'available'),
(11, 14, 'Thomas Miller', '5 778 9012', 'Toyota Coaster', 'available'),
(12, 15, 'Jennifer Lee', '5 789 0123', 'Hyundai Starex', 'available'),
(13, 16, 'Christopher Davis', '5 790 1234', 'Nissan Caravan', 'inactive'),
(14, 17, 'Amanda White', '5 701 2345', 'Toyota Hiace', 'available'),
(15, 18, 'Kevin Martin', '5 712 3456', 'Mercedes Vito', 'on tour'),
(16, 19, 'Nancy Clark', '5 723 4567', 'Toyota Alphard', 'available'),
(17, 20, 'Paul Rodriguez', '5 734 5678', 'Hyundai Grand Starex', 'available'),
(18, 21, 'Michelle Taylor', '5 745 6789', 'Nissan Urvan', 'inactive'),
(19, 22, 'Steven Harris', '5 756 7890', 'Toyota Hiace', 'available'),
(20, 23, 'Jessica Martinez', '5 767 8901', 'Ford Transit', 'on tour');

-- --------------------------------------------------------

--
-- Table structure for table `employee_feedback_reports`
--

CREATE TABLE `employee_feedback_reports` (
  `report_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `reviewer_id` int(11) DEFAULT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `feedback` text NOT NULL,
  `category` enum('performance','behavior','attendance','customer_service','general') DEFAULT 'general',
  `report_date` date NOT NULL DEFAULT curdate(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_feedback_reports`
--

INSERT INTO `employee_feedback_reports` (`report_id`, `employee_id`, `reviewer_id`, `rating`, `feedback`, `category`, `report_date`, `created_at`) VALUES
(1, 5, 4, 4, 'Consistent attendance and good teamwork.', 'attendance', '2025-11-05', '2025-12-14 18:53:37'),
(2, 6, 4, 5, 'Excellent customer handling and driving discipline.', 'customer_service', '2025-11-06', '2025-12-14 18:53:37'),
(3, 7, 1, 3, 'Needs improvement in punctuality during peak hours.', 'behavior', '2025-11-07', '2025-12-14 18:53:37'),
(4, 8, 4, 4, 'Shows strong commitment and professionalism.', 'performance', '2025-11-08', '2025-12-14 18:53:37'),
(5, 9, 1, 2, 'Multiple late arrivals reported this month.', 'attendance', '2025-11-09', '2025-12-14 18:53:37'),
(6, 10, 4, 5, 'Outstanding performance and positive client feedback.', 'performance', '2025-11-10', '2025-12-14 18:53:37'),
(7, 11, 1, 4, 'Reliable and cooperative with tour managers.', 'general', '2025-11-11', '2025-12-14 18:53:37'),
(8, 12, 4, 3, 'Average performance, room for growth.', 'performance', '2025-11-12', '2025-12-14 18:53:37'),
(9, 13, 1, 5, 'Very professional and well-organized.', 'behavior', '2025-11-13', '2025-12-14 18:53:37'),
(10, 14, 4, 4, 'Good attendance record and positive attitude.', 'attendance', '2025-11-14', '2025-12-14 18:53:37');

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `expense_id` int(11) NOT NULL,
  `category` enum('fuel','maintenance','salary','office supplies','tours','miscellaneous') NOT NULL DEFAULT 'miscellaneous',
  `description` text NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `expense_date` date NOT NULL,
  `recorded_by` int(11) DEFAULT NULL,
  `receipt_file` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `payment_method` varchar(50) DEFAULT 'N/A'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `expenses`
--

INSERT INTO `expenses` (`expense_id`, `category`, `description`, `amount`, `expense_date`, `recorded_by`, `receipt_file`, `created_at`, `payment_method`) VALUES
(1, 'fuel', 'Fuel refill for driver James David (Tour to Flic-en-Flac)', 2500.00, '2025-11-02', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(2, 'fuel', 'Fuel for North Island Adventure tour vehicle', 1800.00, '2025-11-05', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(3, 'maintenance', 'Vehicle maintenance – Toyota Hiace (oil change + servicing)', 4500.00, '2025-11-06', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(4, 'maintenance', 'Brake pad replacement – Nissan Urvan', 3200.00, '2025-11-12', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(5, 'salary', 'Salary payment for driver Michael Chen', 40000.00, '2025-11-07', 1, NULL, '2025-12-02 09:21:41', 'N/A'),
(6, 'salary', 'Salary payment for driver Sarah Johnson', 40000.00, '2025-11-07', 1, NULL, '2025-12-02 09:21:41', 'N/A'),
(7, 'office supplies', 'Purchase of A4 papers, printer ink, pens', 950.00, '2025-11-03', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(8, 'office supplies', 'New office chairs for staff room (2 units)', 7800.00, '2025-11-10', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(9, 'tours', 'Lunch and drinks included for Ile aux Cerfs family tour', 6500.00, '2025-11-15', 3, NULL, '2025-12-02 09:21:41', 'N/A'),
(10, 'tours', 'Entry fees for Mauritius North Island Adventure tour', 4200.00, '2025-11-18', 3, NULL, '2025-12-02 09:21:41', 'N/A'),
(11, 'miscellaneous', 'Client refreshments and water bottles', 600.00, '2025-11-01', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(12, 'miscellaneous', 'Internet and phone bill for office', 2300.00, '2025-11-08', 2, NULL, '2025-12-02 09:21:41', 'N/A'),
(13, 'miscellaneous', 'Cleaning service for tour buses', 1500.00, '2025-11-14', 2, NULL, '2025-12-02 09:21:41', 'N/A');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `invoice_id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `amount_due` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `payment_status` enum('unpaid','partially paid','paid') DEFAULT 'unpaid',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`invoice_id`, `booking_id`, `invoice_number`, `amount_due`, `amount_paid`, `payment_status`, `created_at`) VALUES
(1, 1, 'INV-2025-001', 378.00, 378.00, 'paid', '2025-11-01 12:00:00'),
(2, 2, 'INV-2025-002', 100.00, 100.00, 'paid', '2025-11-02 10:00:00'),
(3, 3, 'INV-2025-003', 372.00, 150.00, 'partially paid', '2025-11-02 12:00:00'),
(4, 5, 'INV-2025-004', 688.00, 688.00, 'paid', '2025-11-03 14:00:00'),
(5, 6, 'INV-2025-005', 993.00, 0.00, 'unpaid', '2025-11-03 15:00:00'),
(6, 9, 'INV-2025-006', 2310.00, 2310.00, 'paid', '2025-11-03 18:00:00'),
(7, 10, 'INV-2025-007', 600.00, 600.00, 'paid', '2025-11-03 19:00:00'),
(8, 11, 'INV-2025-008', 100.00, 100.00, 'paid', '2025-11-18 21:00:00'),
(9, 12, 'INV-2025-009', 30.00, 0.00, 'unpaid', '2025-11-21 21:40:00'),
(10, 13, 'INV-2025-010', 189.00, 189.00, 'paid', '2025-11-21 21:45:00'),
(11, 14, 'INV-2025-58366', 189.00, 189.00, 'paid', '2025-11-25 09:12:46'),
(12, 8, 'INV-2025-31018', 3165.00, 3165.00, 'paid', '2025-11-25 16:44:46'),
(13, 17, 'INV-2025-70558', 993.00, 993.00, 'paid', '2025-11-25 16:54:35'),
(14, 18, 'INV-2025-83665', 124.00, 124.00, 'paid', '2025-11-26 16:46:28'),
(15, 19, 'INV-2025-24002', 1155.00, 0.00, 'unpaid', '2025-12-11 22:10:18');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `invoice_id` int(11) NOT NULL,
  `amount_paid` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','bank transfer','mobile payment') NOT NULL DEFAULT 'cash',
  `payment_reference` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `paid_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `invoice_id`, `amount_paid`, `payment_method`, `payment_reference`, `notes`, `paid_at`) VALUES
(1, 1, 378.00, 'cash', 'PAY-001', 'Full payment received', '2025-11-01 13:00:00'),
(2, 2, 100.00, 'cash', 'PAY-002', 'Full payment received', '2025-11-02 11:00:00'),
(3, 3, 150.00, 'cash', 'PAY-003', 'Deposit received', '2025-11-02 13:00:00'),
(4, 4, 688.00, 'cash', 'PAY-004', 'Full payment received', '2025-11-03 15:00:00'),
(5, 6, 2100.00, 'cash', 'PAY-006', 'Partial payment received', '2025-11-03 19:00:00'),
(6, 7, 600.00, 'cash', 'PAY-007', 'Full payment received', '2025-11-03 20:00:00'),
(7, 8, 100.00, 'cash', 'PAY-008', 'Full payment received', '2025-11-18 22:00:00'),
(8, 10, 189.00, 'cash', 'PAY-010', 'Full payment received', '2025-11-21 22:45:00'),
(9, 14, 124.00, 'cash', 'PAY-014', 'Full payment received', '2025-11-26 17:46:00'),
(10, 6, 210.00, 'cash', 'PAY-20251208150829', '', '2025-12-08 00:00:00'),
(11, 13, 993.00, 'cash', 'PAY-20251210062723', '', '2025-12-10 00:00:00'),
(12, 12, 3165.00, 'card', 'PAY-20251211102303', '', '2025-12-11 00:00:00'),
(13, 11, 189.00, 'card', 'PAY-20251211103224', '', '2025-12-11 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `payroll_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `salary` decimal(10,2) NOT NULL,
  `month` varchar(20) NOT NULL,
  `year` year(4) NOT NULL,
  `date_processed` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payroll`
--

INSERT INTO `payroll` (`payroll_id`, `user_id`, `salary`, `month`, `year`, `date_processed`) VALUES
(1, 1, 60000.00, 'october', '2025', '2025-11-06'),
(2, 2, 50000.00, 'october', '2025', '2025-11-06'),
(3, 4, 40000.00, 'october', '2025', '2025-11-06'),
(4, 3, 45000.00, 'october', '2025', '2025-11-06'),
(5, 5, 40000.00, 'october', '2025', '2025-11-06'),
(6, 6, 40000.00, 'october', '2025', '2025-11-06'),
(9, 7, 40000.00, 'october', '2025', '2025-11-06'),
(10, 8, 40000.00, 'november', '2025', '2025-12-02'),
(11, 9, 40000.00, 'november', '2025', '2025-12-02'),
(12, 10, 40000.00, 'november', '2025', '2025-12-02'),
(13, 11, 40000.00, 'november', '2025', '2025-12-02'),
(14, 12, 40000.00, 'november', '2025', '2025-12-02'),
(15, 13, 40000.00, 'november', '2025', '2025-12-02'),
(16, 14, 40000.00, 'november', '2025', '2025-12-02'),
(17, 15, 40000.00, 'november', '2025', '2025-12-02'),
(18, 16, 40000.00, 'november', '2025', '2025-12-02'),
(19, 17, 40000.00, 'november', '2025', '2025-12-02'),
(20, 18, 40000.00, 'november', '2025', '2025-12-02'),
(21, 19, 40000.00, 'november', '2025', '2025-12-02'),
(22, 20, 40000.00, 'november', '2025', '2025-12-02'),
(23, 21, 40000.00, 'november', '2025', '2025-12-02'),
(24, 22, 40000.00, 'november', '2025', '2025-12-02'),
(25, 23, 40000.00, 'november', '2025', '2025-12-02');

-- --------------------------------------------------------

--
-- Table structure for table `payrollfinal`
--

CREATE TABLE `payrollfinal` (
  `final_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `employee_name` varchar(255) NOT NULL,
  `position` varchar(150) NOT NULL,
  `basic_salary` decimal(10,2) NOT NULL,
  `days_present` int(11) NOT NULL,
  `daily_rate` decimal(10,2) NOT NULL,
  `total_salary` decimal(10,2) NOT NULL,
  `nsf_deduction` decimal(10,2) NOT NULL,
  `csg_deduction` decimal(10,2) NOT NULL,
  `net_pay` decimal(10,2) NOT NULL,
  `pgrf_employee` decimal(10,2) NOT NULL,
  `nsf_employee` decimal(10,2) NOT NULL,
  `csg_employee` decimal(10,2) NOT NULL,
  `month` varchar(20) NOT NULL,
  `year` int(11) NOT NULL,
  `date_generated` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payrollfinal`
--

INSERT INTO `payrollfinal` (`final_id`, `user_id`, `employee_name`, `position`, `basic_salary`, `days_present`, `daily_rate`, `total_salary`, `nsf_deduction`, `csg_deduction`, `net_pay`, `pgrf_employee`, `nsf_employee`, `csg_employee`, `month`, `year`, `date_generated`) VALUES
(1, 17, 'Amanda White', 'staff', 40000.00, 11, 1818.00, 20000.00, 200.00, 300.00, 19500.00, 740.00, 600.00, 500.00, 'november', 2025, '2025-12-11 08:51:10'),
(2, 16, 'Christopher Davis', 'staff', 40000.00, 8, 1818.00, 14545.45, 145.45, 218.18, 14181.82, 538.18, 436.36, 363.64, 'november', 2025, '2025-12-11 09:15:51'),
(3, 1, 'David Smith', 'admin', 60000.00, 16, 2727.00, 43636.36, 436.36, 654.55, 42545.45, 1614.55, 1309.09, 1090.91, 'december', 2025, '2025-12-11 22:03:12'),
(4, 6, 'john matthews(driver)', 'staff', 40000.00, 21, 1818.00, 38181.82, 381.82, 572.73, 37227.27, 1412.73, 1145.45, 954.55, 'november', 2025, '2025-12-11 22:29:11');

-- --------------------------------------------------------

--
-- Table structure for table `quotations`
--

CREATE TABLE `quotations` (
  `quotation_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `tour_id` int(11) NOT NULL,
  `participants` int(11) NOT NULL DEFAULT 1,
  `price_per_person` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quotations`
--

INSERT INTO `quotations` (`quotation_id`, `client_id`, `tour_id`, `participants`, `price_per_person`, `total_amount`, `status`, `notes`, `created_at`) VALUES
(1, 1, 1, 2, 189.00, 378.00, 'approved', 'Client requested weekend dates.', '2025-11-01 09:00:00'),
(2, 2, 5, 1, 100.00, 100.00, 'pending', 'Client wants transport included.', '2025-11-02 14:30:00'),
(3, 3, 3, 3, 124.00, 372.00, 'approved', NULL, '2025-11-03 11:20:00'),
(4, 4, 7, 5, 633.00, 3165.00, 'rejected', 'Too expensive for group.', '2025-11-04 10:10:00'),
(5, 1, 9, 2, 1155.00, 2310.00, 'approved', 'Confirmed verbally.', '2025-11-05 08:45:00'),
(6, 6, 11, 6, 30.00, 180.00, 'pending', 'Waiting for family confirmation.', '2025-11-06 15:00:00'),
(7, 6, 1, 1, 189.00, 189.00, 'approved', 'Generated from reservation #12', '2025-11-24 11:58:54'),
(8, 7, 9, 1, 1155.00, 1155.00, 'pending', '', '2025-11-24 13:43:34');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `reservation_id` int(11) NOT NULL,
  `client_id` int(11) NOT NULL,
  `tour_id` int(11) NOT NULL,
  `reserved_seats` int(11) NOT NULL DEFAULT 1,
  `price_per_seat` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `amount_paid` decimal(10,2) DEFAULT 0.00,
  `payment_status` enum('unpaid','deposit paid','paid','refunded') DEFAULT 'unpaid',
  `reservation_status` enum('pending','confirmed','cancelled') DEFAULT 'pending',
  `remark` text DEFAULT NULL,
  `reserved_at` datetime DEFAULT current_timestamp(),
  `confirmed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`reservation_id`, `client_id`, `tour_id`, `reserved_seats`, `price_per_seat`, `total_amount`, `amount_paid`, `payment_status`, `reservation_status`, `remark`, `reserved_at`, `confirmed_at`) VALUES
(1, 1, 1, 2, 189.00, 378.00, 0.00, 'unpaid', 'pending', NULL, '2025-11-05 10:00:00', NULL),
(2, 2, 5, 1, 100.00, 100.00, 30.00, 'deposit paid', 'pending', NULL, '2025-11-06 11:30:00', NULL),
(3, 3, 3, 3, 124.00, 372.00, 0.00, 'unpaid', 'pending', NULL, '2025-11-06 14:20:00', NULL),
(4, 1, 6, 2, 344.00, 688.00, 688.00, 'paid', 'confirmed', NULL, '2025-11-07 09:20:00', '2025-11-07 10:00:00'),
(5, 2, 10, 1, 993.00, 993.00, 993.00, 'paid', 'confirmed', NULL, '2025-11-08 13:00:00', '2025-11-08 13:20:00'),
(6, 3, 8, 2, 1544.00, 3088.00, 0.00, 'unpaid', 'pending', NULL, '2025-11-08 16:45:00', NULL),
(7, 4, 7, 5, 633.00, 3165.00, 0.00, 'refunded', 'cancelled', NULL, '2025-11-09 09:15:00', NULL),
(8, 1, 9, 2, 1155.00, 2310.00, 2310.00, 'paid', 'confirmed', NULL, '2025-11-10 08:30:00', '2025-11-10 09:00:00'),
(9, 2, 4, 3, 200.00, 600.00, 600.00, 'paid', 'confirmed', NULL, '2025-11-10 12:00:00', '2025-11-10 12:15:00'),
(10, 6, 11, 6, 30.00, 180.00, 100.00, 'deposit paid', 'pending', NULL, '2025-11-15 20:00:00', NULL),
(11, 2, 11, 1, 30.00, 30.00, 30.00, 'paid', 'confirmed', NULL, '2025-11-21 21:36:24', '2025-11-21 18:36:24'),
(12, 6, 1, 1, 189.00, 189.00, 189.00, 'paid', 'confirmed', NULL, '2025-11-21 21:37:12', '2025-11-21 18:37:38'),
(13, 2, 1, 1, 189.00, 189.00, 189.00, 'paid', 'confirmed', NULL, '2025-11-24 09:04:56', '2025-11-24 06:05:31'),
(14, 3, 11, 1, 30.00, 30.00, 30.00, 'paid', 'confirmed', NULL, '2025-11-25 16:39:07', '2025-11-25 13:39:32'),
(15, 7, 9, 1, 1155.00, 1155.00, 1155.00, 'paid', 'confirmed', NULL, '2025-11-25 16:40:15', '2025-11-25 13:40:15'),
(16, 7, 10, 1, 993.00, 993.00, 993.00, 'paid', 'confirmed', NULL, '2025-11-25 16:53:48', '2025-11-25 13:54:35'),
(17, 2, 3, 1, 124.00, 124.00, 0.00, 'paid', 'confirmed', NULL, '2025-11-26 16:46:28', '2025-11-26 13:46:28'),
(18, 2, 9, 1, 1155.00, 1155.00, 0.00, 'unpaid', 'confirmed', NULL, '2025-12-11 22:09:39', '2025-12-11 19:10:18');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'company_name', 'Travel & Tour Co.', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(2, 'company_email', 'info@traveltour.com', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(3, 'company_phone', '+1234567890', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(4, 'company_address', '123 Main Street, City, Country', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(5, 'tax_rate', '15', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(6, 'tax_enabled', '1', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(7, 'currency', 'Rs', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(8, 'payment_terms', 'Due upon receipt', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(9, 'smtp_host', 'smtp.mailtrap.io', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(10, 'smtp_port', '587', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(11, 'smtp_username', '', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(12, 'smtp_password', '', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(13, 'email_enabled', '1', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(14, 'min_participants', '1', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(15, 'max_participants', '50', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(16, 'advance_booking_days', '7', '2025-12-11 08:39:21', '2025-12-11 08:39:21'),
(17, 'cancellation_hours', '24', '2025-12-11 08:39:21', '2025-12-11 08:39:21');

-- --------------------------------------------------------

--
-- Table structure for table `tours`
--

CREATE TABLE `tours` (
  `tour_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `destination` varchar(150) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `duration` int(11) NOT NULL DEFAULT 1,
  `description` text DEFAULT NULL,
  `category` enum('adventure','nature','cultural','beach','luxury','family','hiking','city tour','international','other') NOT NULL,
  `place` enum('north','south','east','west','abroad') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tours`
--

INSERT INTO `tours` (`tour_id`, `name`, `destination`, `price`, `duration`, `description`, `category`, `place`, `created_at`) VALUES
(1, 'Mauritius North Island Adventure', 'Grand Baie, Cap Malheureux, Pamplemousses', 189.00, 3, 'A 3-day guided tour exploring Mauritius’s stunning northern beaches and historic gardens.', 'adventure', 'north', '2025-11-03 12:10:06'),
(3, 'Nature & Adventure – Black River Gorges', 'Black River, Chamarel, Seven Colored Earths', 124.00, 2, 'Hiking and nature photography tour in the lush western region of Mauritius.', 'nature', 'west', '2025-11-03 12:10:06'),
(4, 'Tropical Paradise Package', 'Flic-en-Flac, Le Morne', 200.00, 5, 'A 5-day luxury beach holiday including water sports and sunset cruises.', 'beach', 'west', '2025-11-03 12:10:06'),
(5, 'Cultural Discovery – Port Louis', 'Aapravasi Ghat, Central Market, Caudan Waterfront', 100.00, 2, 'A guided cultural experience around the capital city’s landmarks and local life.', 'cultural', 'north', '2025-11-03 12:10:06'),
(6, 'Rodrigues Island Escape', 'Rodrigues Island', 344.00, 6, 'Fly to Rodrigues for an authentic island getaway with lagoon activities and Creole cuisine.', 'other', 'abroad', '2025-11-03 12:10:06'),
(7, 'Safari Adventure – South Africa', 'Kruger National Park', 633.00, 7, 'A 7-day African safari package including guided game drives and luxury lodges.', 'adventure', 'abroad', '2025-11-03 12:10:06'),
(8, 'European Capitals Tour', 'Paris, Rome, Berlin', 1544.00, 11, 'A 10-day trip through Europe’s most iconic capitals with guided city tours.', 'international', 'abroad', '2025-11-03 12:10:06'),
(9, 'Asian Wonders Journey', 'Bangkok, Singapore, Kuala Lumpur', 1155.00, 11, 'Explore Southeast Asia’s vibrant culture, temples, and modern skylines.', 'international', 'abroad', '2025-11-03 12:10:06'),
(10, 'Dubai Desert Luxury Experience', 'Dubai, United Arab Emirates', 993.00, 6, '5-day desert safari, dune bashing, and luxury shopping experience in Dubai.', 'luxury', 'abroad', '2025-11-03 12:10:06'),
(11, 'family weekend lunch at ile aux cerfs', 'trou d\'eau douce', 30.00, 2, 'lunch buffet , drink, relax on island , free boat transfer', 'family', 'east', '2025-11-03 12:15:24');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','accountant','research','staff','hr','tour manager') NOT NULL DEFAULT 'staff',
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `phone` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `full_name`, `role`, `status`, `created_at`, `phone`) VALUES
(1, 'David', 'admin', 'David Smith', 'admin', 1, '2025-10-30 06:29:17', '52500001'),
(2, 'Sara', 'accountant1234', 'sarah Brown', 'accountant', 1, '2025-11-06 04:45:17', '52500002'),
(3, 'Jean ', 'tour1234', 'Jean Paul', 'tour manager', 1, '2025-11-06 04:45:17', '52500003'),
(4, 'Paul', 'Paul1234', 'Paul turner', 'hr', 1, '2025-11-06 04:46:07', '52500004'),
(5, 'James', 'James1234', 'James David(driver)', 'staff', 1, '2025-11-06 10:27:50', '57893456'),
(6, 'john', 'john1234', 'john matthews(driver)', 'staff', 1, '2025-11-06 10:28:47', '59451230'),
(7, 'Ricky', 'Ricky1234', 'Ricky lambert(driver)', 'staff', 1, '2025-11-06 10:34:52', '54673987'),
(8, 'michaelchen', 'Michael1234', 'Michael Chen', 'staff', 1, '2025-11-19 06:21:15', '5 712 3456'),
(9, 'sarahjohnson', 'Sarah1234', 'Sarah Johnson', 'staff', 1, '2025-11-19 06:21:15', '5 723 4567'),
(10, 'robertwilson', 'Robert1234', 'Robert Wilson', 'staff', 1, '2025-11-19 06:21:15', '5 734 5678'),
(11, 'mariagarcia', 'Maria1234', 'Maria Garcia', 'staff', 1, '2025-11-19 06:21:15', '5 745 6789'),
(12, 'davidbrown', 'David1234', 'David Brown', 'staff', 1, '2025-11-19 06:21:15', '5 756 7890'),
(13, 'lisaanderson', 'Lisa1234', 'Lisa Anderson', 'staff', 1, '2025-11-19 06:21:15', '5 767 8901'),
(14, 'thomasmiller', 'Thomas1234', 'Thomas Miller', 'staff', 1, '2025-11-19 06:21:15', '5 778 9012'),
(15, 'jenniferlee', 'Jennifer1234', 'Jennifer Lee', 'staff', 1, '2025-11-19 06:21:15', '5 789 0123'),
(16, 'christopherdavis', 'Christopher1234', 'Christopher Davis', 'staff', 1, '2025-11-19 06:21:15', '5 790 1234'),
(17, 'amandawhite', 'Amanda1234', 'Amanda White', 'staff', 1, '2025-11-19 06:21:15', '5 701 2345'),
(18, 'kevinmartin', 'Kevin1234', 'Kevin Martin', 'staff', 1, '2025-11-19 06:21:15', '5 712 3456'),
(19, 'nancyclark', 'Nancy1234', 'Nancy Clark', 'staff', 1, '2025-11-19 06:21:15', '5 723 4567'),
(20, 'paulrodriguez', 'Paul1234', 'Paul Rodriguez', 'staff', 1, '2025-11-19 06:21:15', '5 734 5678'),
(21, 'michelletaylor', 'Michelle1234', 'Michelle Taylor', 'staff', 1, '2025-11-19 06:21:15', '5 745 6789'),
(22, 'stevenharris', 'Steven1234', 'Steven Harris', 'staff', 1, '2025-11-19 06:21:15', '5 756 7890'),
(23, 'jessicamartinez', 'Jessica1234', 'Jessica Martinez', 'staff', 1, '2025-11-19 06:21:15', '5 767 8901');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `tour_id` (`tour_id`);

--
-- Indexes for table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`client_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`driver_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `employee_feedback_reports`
--
ALTER TABLE `employee_feedback_reports`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `fk_feedback_employee` (`employee_id`),
  ADD KEY `fk_feedback_reviewer` (`reviewer_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`expense_id`),
  ADD KEY `recorded_by` (`recorded_by`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`invoice_id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `invoice_id` (`invoice_id`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`payroll_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `payrollfinal`
--
ALTER TABLE `payrollfinal`
  ADD PRIMARY KEY (`final_id`);

--
-- Indexes for table `quotations`
--
ALTER TABLE `quotations`
  ADD PRIMARY KEY (`quotation_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `tour_id` (`tour_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`reservation_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `tour_id` (`tour_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `tours`
--
ALTER TABLE `tours`
  ADD PRIMARY KEY (`tour_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendance_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `clients`
--
ALTER TABLE `clients`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `drivers`
--
ALTER TABLE `drivers`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `employee_feedback_reports`
--
ALTER TABLE `employee_feedback_reports`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `expense_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `payroll_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `payrollfinal`
--
ALTER TABLE `payrollfinal`
  MODIFY `final_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `quotations`
--
ALTER TABLE `quotations`
  MODIFY `quotation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `reservation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `tours`
--
ALTER TABLE `tours`
  MODIFY `tour_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`tour_id`) REFERENCES `tours` (`tour_id`) ON DELETE CASCADE;

--
-- Constraints for table `drivers`
--
ALTER TABLE `drivers`
  ADD CONSTRAINT `drivers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `employee_feedback_reports`
--
ALTER TABLE `employee_feedback_reports`
  ADD CONSTRAINT `fk_feedback_employee` FOREIGN KEY (`employee_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_feedback_reviewer` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_user_fk` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_invoice_fk` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`invoice_id`) ON DELETE CASCADE;

--
-- Constraints for table `payroll`
--
ALTER TABLE `payroll`
  ADD CONSTRAINT `payroll_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `quotations`
--
ALTER TABLE `quotations`
  ADD CONSTRAINT `quotations_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quotations_ibfk_2` FOREIGN KEY (`tour_id`) REFERENCES `tours` (`tour_id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_client_fk` FOREIGN KEY (`client_id`) REFERENCES `clients` (`client_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservations_tour_fk` FOREIGN KEY (`tour_id`) REFERENCES `tours` (`tour_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
