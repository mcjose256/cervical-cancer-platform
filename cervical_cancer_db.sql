-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 08, 2025 at 10:48 PM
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
-- Database: `cervical_cancer_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `ai_analyses`
--

CREATE TABLE `ai_analyses` (
  `analysis_id` int(11) NOT NULL,
  `image_id` int(11) NOT NULL,
  `specimen_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `model_name` varchar(100) NOT NULL,
  `model_version` varchar(50) NOT NULL,
  `classification` enum('normal','benign','LSIL','HSIL','invasive_carcinoma','other_malignancy','uncertain') NOT NULL,
  `confidence_score` decimal(5,4) NOT NULL,
  `class_probabilities` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`class_probabilities`)),
  `detected_features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`detected_features`)),
  `raw_output` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`raw_output`)),
  `processing_time` decimal(10,2) DEFAULT NULL,
  `processed_at` datetime NOT NULL,
  `review_status` enum('pending','in_review','approved','rejected','needs_revision') DEFAULT 'pending',
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `pathologist_diagnosis` enum('normal','benign','LSIL','HSIL','invasive_carcinoma','other_malignancy') DEFAULT NULL,
  `pathologist_confidence` decimal(5,4) DEFAULT NULL,
  `review_notes` text DEFAULT NULL,
  `agreement_with_ai` tinyint(1) DEFAULT NULL,
  `is_flagged` tinyint(1) DEFAULT 0,
  `flag_reason` text DEFAULT NULL,
  `requires_second_opinion` tinyint(1) DEFAULT 0,
  `status` enum('pending','completed','reviewed','archived') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(50) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `old_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_value`)),
  `new_value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_value`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `action`, `entity_type`, `entity_id`, `old_value`, `new_value`, `ip_address`, `user_agent`, `timestamp`) VALUES
(1, 1, 'create_patient', 'patient', 1, NULL, '{\"first_name\": \"Jane\", \"surname\": \"Namukasa\", \"age\": 39, \"district\": \"Mbarara\"}', '192.168.1.100', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36', '2025-10-02 06:14:44'),
(2, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-02 16:48:02'),
(3, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-02 17:20:04'),
(4, 1, 'create_patient', 'patient', 2, NULL, '{\"first_name\":\"Akandwanaho\",\"surname\":\"JOSEPH\",\"hospital\":\"mayanja\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-02 17:23:45'),
(5, 1, 'create_patient', 'patient', 3, NULL, '{\"first_name\":\"Akandwanaho\",\"surname\":\"JOSEPH\",\"hospital\":\"mayanja\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-02 17:24:32'),
(6, 1, 'create_specimen', 'specimen', 2, NULL, '{\"specimen_number\":\"SPEC-2025-0000\",\"patient_id\":2,\"specimen_type\":\"cervical_biopsy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-02 17:46:52'),
(7, 1, 'update_specimen', 'specimen', 1, '{\"specimen_id\":1,\"patient_id\":1,\"specimen_number\":\"SPEC-2025-001\",\"specimen_type\":\"cervical_biopsy\",\"collection_date\":\"2025-01-15 10:30:00\",\"collection_site\":\"cervix\",\"collected_by\":\"Dr. Sarah Namuli\",\"referring_physician\":\"Dr. John Mugisha\",\"clinical_history\":\"Patient presented with abnormal Pap smear results. Post-coital bleeding for 3 months. No prior cervical procedures.\",\"macroscopic_description\":null,\"processing_notes\":null,\"priority\":\"routine\",\"status\":\"received\",\"processed_at\":null,\"processed_by\":null,\"created_at\":\"2025-10-01 19:55:26\",\"updated_at\":\"2025-10-01 19:55:26\",\"created_by\":1}', '{\"specimen_number\":\"SPEC-2025-001\",\"status\":\"received\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-02 18:25:11'),
(8, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-03 08:17:14'),
(9, 1, 'upload_image', 'image', 2, NULL, '{\"specimen_id\":2,\"file_name\":\"img_1759481183_68df8d5f32002.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-03 08:46:23'),
(10, 1, 'upload_image', 'image', 3, NULL, '{\"specimen_id\":2,\"file_name\":\"img_1759484570_68df9a9ae8c4c.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-03 09:42:52'),
(11, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-03 14:33:51'),
(12, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-03 15:42:52'),
(13, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-03 18:30:32'),
(14, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 09:57:05'),
(15, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 10:04:52'),
(16, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 10:05:07'),
(17, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 10:27:45'),
(18, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 10:28:03'),
(19, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 11:04:03'),
(20, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 11:20:49'),
(21, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 11:20:57'),
(22, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:40:32'),
(23, 1, 'update_user', 'users', 2, '\"Updated user: dr.namuli - Role changed to: pathologist\"', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:42:11'),
(24, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:42:35'),
(25, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:42:45'),
(26, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:43:19'),
(27, 2, 'login', 'user', 2, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:43:31'),
(28, 2, 'logout', 'user', 2, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:49:40'),
(29, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:49:48'),
(30, 1, 'create_user', 'users', 3, '\"Created user: Abagye (researcher)\"', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:51:35'),
(31, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:53:21'),
(32, 3, 'login', 'user', 3, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 12:53:41'),
(33, 3, 'logout', 'user', 3, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 13:13:57'),
(34, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 13:14:02'),
(35, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 13:40:09'),
(36, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 14:10:11'),
(37, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 14:42:37'),
(38, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-04 17:00:41'),
(39, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 05:42:44'),
(40, 1, 'update_user', 'users', 2, '\"Updated user: dr.namuli - Role changed to: pathologist\"', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 05:49:21'),
(41, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 05:49:27'),
(42, 3, 'login', 'user', 3, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 05:50:13'),
(43, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 08:54:19'),
(44, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:18:33'),
(45, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:20:06'),
(46, 1, 'create_patient', 'patient', 4, NULL, '{\"patient_number\":\"PAT-000004\",\"first_name\":\"natukunda\",\"surname\":\"joy\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:24:37'),
(47, 1, 'create_specimen', 'specimen', 3, NULL, '{\"specimen_number\":\"SPEC-2025-0001\",\"patient_id\":4,\"specimen_type\":\"cervical_biopsy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:32:00'),
(48, 1, 'upload_image', 'image', 4, NULL, '{\"specimen_id\":3,\"file_name\":\"img_1759657019_68e23c3b06d0f.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:36:59'),
(49, 1, 'upload_image', 'image', 5, NULL, '{\"specimen_id\":3,\"file_name\":\"img_1759657124_68e23ca480906.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:38:44'),
(50, 1, 'upload_image', 'image', 6, NULL, '{\"specimen_id\":3,\"file_name\":\"img_1759657184_68e23ce059d18.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:39:44'),
(51, 1, 'upload_image', 'image', 7, NULL, '{\"specimen_id\":3,\"file_name\":\"img_1759657202_68e23cf2eeeab.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:40:03'),
(52, 1, 'upload_image', 'image', 8, NULL, '{\"specimen_id\":3,\"file_name\":\"img_1759657215_68e23cff351a6.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:40:15'),
(53, 1, 'upload_image', 'image', 9, NULL, '{\"specimen_id\":3,\"file_name\":\"img_1759657229_68e23d0dc0b6f.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:40:29'),
(54, 1, 'create_user', 'users', 4, '\"Created user: harbet (pathologist)\"', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:51:37'),
(55, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:51:45'),
(56, 4, 'login', 'user', 4, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 09:52:06'),
(57, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 12:22:30'),
(58, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 13:51:25'),
(59, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 14:57:31'),
(60, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 18:17:06'),
(61, 1, 'upload_image', 'image', 10, NULL, '{\"specimen_id\":2,\"file_name\":\"img_1759691052_68e2c12c74bc8.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 19:04:12'),
(62, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 19:43:55'),
(63, 1, 'delete_image', 'image', 3, NULL, '{\"specimen_number\":\"SPEC-2025-0000\",\"file_name\":\"img_1759484570_68df9a9ae8c4c.jpg\",\"files_deleted\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 19:44:23'),
(64, 1, 'delete_image', 'image', 2, NULL, '{\"specimen_number\":\"SPEC-2025-0000\",\"file_name\":\"img_1759481183_68df8d5f32002.jpg\",\"files_deleted\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 19:44:38'),
(65, 1, 'delete_image', 'image', 1, NULL, '{\"specimen_number\":\"SPEC-2025-001\",\"file_name\":\"cervical_1737026400000.jpg\",\"files_deleted\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 19:44:56'),
(66, 1, 'delete_image', 'image', 7, NULL, '{\"specimen_number\":\"SPEC-2025-0001\",\"file_name\":\"img_1759657202_68e23cf2eeeab.jpg\",\"files_deleted\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 19:46:12'),
(67, 1, 'delete_image', 'image', 8, NULL, '{\"specimen_number\":\"SPEC-2025-0001\",\"file_name\":\"img_1759657215_68e23cff351a6.jpg\",\"files_deleted\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-05 19:46:37'),
(68, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 06:10:46'),
(69, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 06:38:13'),
(70, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 06:47:18'),
(71, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:31:12'),
(72, 1, 'create_patient', 'patient', 5, NULL, '{\"patient_number\":\"PAT-000005\",\"first_name\":\"Martha\",\"surname\":\"Arinda\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:35:09'),
(73, 1, 'create_patient', 'patient', 6, NULL, '{\"patient_number\":\"PAT-000006\",\"first_name\":\"Patience\",\"surname\":\"atukunda\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:36:31'),
(74, 1, 'create_specimen', 'specimen', 4, NULL, '{\"specimen_number\":\"SPEC-2025-0002\",\"patient_id\":6,\"specimen_type\":\"cervical_biopsy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:39:08'),
(75, 1, 'upload_image', 'image', 11, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759851599_68e5344f360c1.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:40:04'),
(76, 1, 'create_user', 'users', 5, '\"Created user: joan (lab_technician)\"', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:45:06'),
(77, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:45:19'),
(78, 5, 'login', 'user', 5, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:45:28'),
(79, 5, 'logout', 'user', 5, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:49:14'),
(80, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:49:19'),
(81, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:50:07'),
(82, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:51:22'),
(83, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:52:59'),
(84, 4, 'login', 'user', 4, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:53:08'),
(85, 4, 'upload_image', 'image', 12, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852688_68e53890f0742.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 15:58:09'),
(86, 4, 'upload_image', 'image', 13, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852810_68e5390ab4b91.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:00:11'),
(87, 4, 'upload_image', 'image', 14, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852841_68e53929c5390.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:00:41'),
(88, 4, 'upload_image', 'image', 15, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852864_68e53940d1686.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:01:05'),
(89, 4, 'upload_image', 'image', 16, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852896_68e539607f305.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:01:36'),
(90, 4, 'upload_image', 'image', 17, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852920_68e539784fc7b.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:02:00'),
(91, 4, 'upload_image', 'image', 18, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852957_68e5399d3277d.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:02:37'),
(92, 4, 'upload_image', 'image', 19, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759852994_68e539c22a2b4.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:03:14'),
(93, 4, 'logout', 'user', 4, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:03:37'),
(94, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:03:47'),
(95, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:04:05'),
(96, 4, 'login', 'user', 4, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:04:16'),
(97, 4, 'logout', 'user', 4, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:05:17'),
(98, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:05:22'),
(99, 1, 'upload_image', 'image', 20, NULL, '{\"specimen_id\":4,\"file_name\":\"img_1759853412_68e53b6403500.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:10:12'),
(100, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:11:41'),
(101, 4, 'login', 'user', 4, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:12:17'),
(102, 4, 'logout', 'user', 4, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:13:02'),
(103, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-07 16:13:07'),
(104, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 10:06:25'),
(105, 1, 'create_patient', 'patient', 7, NULL, '{\"patient_number\":\"PAT-000007\",\"first_name\":\"prossy\",\"surname\":\"Abagye\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 10:17:58'),
(106, 1, 'create_patient', 'patient', 8, NULL, '{\"patient_number\":\"PAT-000008\",\"first_name\":\"Prossy\",\"surname\":\"Kamatenesi\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 10:25:45'),
(107, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 10:50:36'),
(108, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 10:50:39'),
(109, 1, 'create_patient', 'patient', 9, NULL, '{\"patient_number\":\"PAT-000009\",\"first_name\":\"prossy\",\"surname\":\"Abagye\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 11:09:06'),
(110, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 12:52:14'),
(111, 1, 'create_patient', 'patient', 10, NULL, '{\"patient_number\":\"PAT-000010\",\"first_name\":\"prossy\",\"surname\":\"Kamatenesi\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 13:09:28'),
(112, 1, 'create_patient', 'patient', 11, NULL, '{\"patient_number\":\"PAT-000011\",\"first_name\":\"joan\",\"surname\":\"akunda\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 13:16:35'),
(113, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 14:01:33'),
(114, 1, 'label_image', 'image', 14, NULL, '{\"ground_truth_label\":\"LSIL\",\"subtype\":\"\",\"confidence\":\"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 14:12:58'),
(115, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 14:46:39'),
(116, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 15:27:59'),
(117, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 15:28:39'),
(118, 1, 'update_user', 'users', 1, '\"Updated user: admin - Role changed to: admin\"', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 15:30:01'),
(119, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 15:30:05'),
(120, 1, 'login', 'user', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', '2025-10-09 15:30:21'),
(121, 1, 'login', 'user', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', '2025-10-09 15:30:47'),
(122, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-09 15:33:14'),
(123, 1, 'login', 'user', 1, NULL, NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36 Edg/141.0.0.0', '2025-10-09 15:33:46'),
(124, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:55:46'),
(125, 1, 'delete_patient', 'patient', 11, '{\"first_name\":\"joan\",\"surname\":\"akunda\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:10'),
(126, 1, 'delete_patient', 'patient', 10, '{\"first_name\":\"prossy\",\"surname\":\"Kamatenesi\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:13'),
(127, 1, 'delete_patient', 'patient', 9, '{\"first_name\":\"prossy\",\"surname\":\"Abagye\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:16'),
(128, 1, 'delete_patient', 'patient', 8, '{\"first_name\":\"Prossy\",\"surname\":\"0\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:18'),
(129, 1, 'delete_patient', 'patient', 7, '{\"first_name\":\"prossy\",\"surname\":\"0\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:20'),
(130, 1, 'delete_patient', 'patient', 6, '{\"first_name\":\"Patience\",\"surname\":\"0\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:29'),
(131, 1, 'delete_patient', 'patient', 5, '{\"first_name\":\"Martha\",\"surname\":\"0\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:32'),
(132, 1, 'delete_patient', 'patient', 4, '{\"first_name\":\"natukunda\",\"surname\":\"0\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:34'),
(133, 1, 'delete_patient', 'patient', 3, '{\"first_name\":\"Akandwanaho\",\"surname\":\"JOSEPH\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:36'),
(134, 1, 'delete_patient', 'patient', 2, '{\"first_name\":\"Akandwanaho\",\"surname\":\"JOSEPH\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:38'),
(135, 1, 'delete_patient', 'patient', 1, '{\"first_name\":\"Jane\",\"surname\":\"Namukasa\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:56:40'),
(136, 1, 'delete_specimen', 'specimen', 4, '{\"specimen_number\":\"SPEC-2025-0002\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:57:04'),
(137, 1, 'delete_specimen', 'specimen', 3, '{\"specimen_number\":\"SPEC-2025-0001\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:57:07'),
(138, 1, 'delete_specimen', 'specimen', 2, '{\"specimen_number\":\"SPEC-2025-0000\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:57:09'),
(139, 1, 'delete_specimen', 'specimen', 1, '{\"specimen_number\":\"SPEC-2025-001\"}', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:57:11'),
(140, 1, 'create_patient', 'patient', 12, NULL, '{\"patient_number\":\"PAT-000012\",\"first_name\":\"Abagye\",\"surname\":\"Prossy\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 15:58:35'),
(141, 1, 'create_specimen', 'specimen', 5, NULL, '{\"specimen_number\":\"SPEC-2025-0001\",\"patient_id\":12,\"specimen_type\":\"cervical_biopsy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:00:11'),
(142, 1, 'create_patient', 'patient', 13, NULL, '{\"patient_number\":\"PAT-000013\",\"first_name\":\"Akunda\",\"surname\":\"Joan\",\"hospital\":\"mayanja\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:13:45'),
(143, 1, 'create_specimen', 'specimen', 6, NULL, '{\"specimen_number\":\"SPEC-2025-0002\",\"patient_id\":13,\"specimen_type\":\"pap_smear\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:15:43'),
(144, 1, 'upload_image', 'image', 21, NULL, '{\"specimen_id\":6,\"file_name\":\"img_1760112995_68e931633e776.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:16:40'),
(145, 1, 'upload_image', 'image', 22, NULL, '{\"specimen_id\":6,\"file_name\":\"img_1760113023_68e9317fd2e86.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:17:04'),
(146, 1, 'upload_image', 'image', 23, NULL, '{\"specimen_id\":6,\"file_name\":\"img_1760113047_68e931974f9cc.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:17:27'),
(147, 1, 'label_image', 'image', 23, NULL, '{\"ground_truth_label\":\"benign\",\"subtype\":\"\",\"confidence\":\"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:18:08'),
(148, 1, 'label_image', 'image', 22, NULL, '{\"ground_truth_label\":\"HSIL\",\"subtype\":\"\",\"confidence\":\"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:18:32'),
(149, 1, 'label_image', 'image', 21, NULL, '{\"ground_truth_label\":\"LSIL\",\"subtype\":\"\",\"confidence\":\"low\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-10 16:19:01'),
(150, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 06:54:01'),
(151, 1, 'create_specimen', 'specimen', 7, NULL, '{\"specimen_number\":\"SPEC-2025-0003\",\"patient_id\":12,\"specimen_type\":\"leep_specimen\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 06:55:08'),
(152, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 07:26:41'),
(153, 1, 'create_specimen', 'specimen', 8, NULL, '{\"specimen_number\":\"SPEC-2025-0004\",\"patient_id\":12,\"specimen_type\":\"cervical_biopsy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 07:48:34'),
(154, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 08:33:56'),
(155, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 11:35:18'),
(156, 1, 'create_patient', 'patient', 14, NULL, '{\"patient_number\":\"PAT-000014\",\"first_name\":\"bridget\",\"surname\":\"natukunda\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 11:51:21'),
(157, 1, 'create_specimen', 'specimen', 9, NULL, '{\"specimen_number\":\"SPEC-2025-0005\",\"patient_id\":14,\"specimen_type\":\"cervical_biopsy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 11:52:31'),
(158, 1, 'create_patient', 'patient', 15, NULL, '{\"patient_number\":\"PAT-000015\",\"first_name\":\"akankwasa\",\"surname\":\"joy\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 12:07:49'),
(159, 1, 'create_specimen', 'specimen', 10, NULL, '{\"specimen_number\":\"SPEC-2025-0006\",\"patient_id\":15,\"specimen_type\":\"cervical_biopsy\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 12:12:53'),
(160, 1, 'upload_image', 'image', 24, NULL, '{\"specimen_id\":10,\"file_name\":\"img_1760184907_68ea4a4b74181.jpg\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 12:15:07'),
(161, 1, 'label_image', 'image', 24, NULL, '{\"ground_truth_label\":\"HSIL\",\"subtype\":\"\",\"confidence\":\"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 12:16:46'),
(162, 1, 'label_image', 'image', 24, NULL, '{\"ground_truth_label\":\"HSIL\",\"subtype\":\"\",\"confidence\":\"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-11 12:16:46'),
(163, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 13:38:23'),
(164, 1, 'upload_image', 'image', 25, NULL, '{\"specimen_id\":10,\"file_name\":\"img_1760450563_68ee5803cf12f_0.jpg\",\"batch_upload\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 14:02:44'),
(165, 1, 'upload_image', 'image', 26, NULL, '{\"specimen_id\":10,\"file_name\":\"img_1760450564_68ee58043c3be_1.jpg\",\"batch_upload\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 14:02:44'),
(166, 1, 'upload_image', 'image', 27, NULL, '{\"specimen_id\":10,\"file_name\":\"img_1760450564_68ee58045d618_2.jpg\",\"batch_upload\":true}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 14:02:44'),
(167, 1, 'create_patient', 'patient', 16, NULL, '{\"patient_number\":\"PAT-000016\",\"first_name\":\"Bamukama\",\"surname\":\"Goret\",\"hospital\":\"Mbarara Regional Referral Hospital\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 14:30:21'),
(168, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 16:23:54'),
(169, 1, 'label_image', 'image', 25, NULL, '{\"ground_truth_label\":\"benign\",\"subtype\":\"\",\"confidence\":\"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 16:28:06'),
(170, 1, 'label_image', 'image', 25, NULL, '{\"ground_truth_label\":\"benign\",\"subtype\":\"\",\"confidence\":\"high\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 16:28:06'),
(171, 1, 'label_image', 'image', 27, NULL, '{\"ground_truth_label\":\"other_malignancy\",\"subtype\":\"carcinosarcoma\",\"confidence\":\"medium\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 16:28:34'),
(172, 1, 'label_image', 'image', 27, NULL, '{\"ground_truth_label\":\"other_malignancy\",\"subtype\":\"carcinosarcoma\",\"confidence\":\"medium\"}', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 16:28:34'),
(173, 1, 'logout', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-14 16:45:53'),
(174, 1, 'login', 'user', 1, NULL, NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:143.0) Gecko/20100101 Firefox/143.0', '2025-10-16 17:29:06');

-- --------------------------------------------------------

--
-- Table structure for table `collection_sites`
--

CREATE TABLE `collection_sites` (
  `collection_site_id` int(11) NOT NULL,
  `site_code` varchar(50) NOT NULL COMMENT 'Must match ENUM value in specimens table',
  `site_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Collection site lookup table';

--
-- Dumping data for table `collection_sites`
--

INSERT INTO `collection_sites` (`collection_site_id`, `site_code`, `site_name`, `description`, `is_active`, `display_order`, `created_at`, `updated_at`, `created_by`) VALUES
(1, 'cervix', 'Cervix', 'General cervical area', 1, 1, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(2, 'endocervix', 'Endocervix', 'Inner cervical canal', 1, 2, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(3, 'transformation_zone', 'Transformation Zone', 'Area where cervical cells change type', 1, 3, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(4, 'ectocervix', 'Ectocervix', 'Outer part of cervix', 1, 4, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(5, 'cervical_canal', 'Cervical Canal', 'Canal connecting uterus to vagina', 1, 5, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(6, 'posterior_fornix', 'Posterior Fornix', 'Back recess of vaginal vault', 1, 6, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(7, 'anterior_fornix', 'Anterior Fornix', 'Front recess of vaginal vault', 1, 7, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(8, 'lateral_fornix', 'Lateral Fornix', 'Side recess of vaginal vault', 1, 8, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(9, 'other', 'Other', 'Other collection site not listed', 1, 99, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `images`
--

CREATE TABLE `images` (
  `image_id` int(11) NOT NULL,
  `specimen_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `original_file_name` varchar(255) NOT NULL,
  `file_size` bigint(20) NOT NULL,
  `file_type` varchar(50) NOT NULL,
  `width` int(11) NOT NULL,
  `height` int(11) NOT NULL,
  `magnification` varchar(20) DEFAULT NULL,
  `staining` varchar(50) DEFAULT 'H&E',
  `storage_url` varchar(500) NOT NULL,
  `thumbnail_url` varchar(500) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `capture_device` enum('mobile_camera','digital_microscope','whole_slide_scanner','dslr_camera','other') NOT NULL,
  `capture_date` datetime NOT NULL,
  `quality_score` int(11) NOT NULL,
  `is_processed` tinyint(1) DEFAULT 0,
  `is_analyzed` tinyint(1) DEFAULT 0,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_labeled` tinyint(1) DEFAULT 0,
  `ground_truth_label` enum('normal','benign','LSIL','HSIL','invasive_carcinoma','other_malignancy') DEFAULT NULL,
  `subtype` varchar(50) DEFAULT NULL,
  `labeled_by` int(11) DEFAULT NULL,
  `labeled_at` datetime DEFAULT NULL,
  `label_approved` tinyint(1) DEFAULT 0,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `labeling_confidence` enum('low','medium','high') DEFAULT 'medium',
  `labeling_notes` text DEFAULT NULL
) ;

--
-- Dumping data for table `images`
--

INSERT INTO `images` (`image_id`, `specimen_id`, `patient_id`, `file_name`, `original_file_name`, `file_size`, `file_type`, `width`, `height`, `magnification`, `staining`, `storage_url`, `thumbnail_url`, `uploaded_by`, `capture_device`, `capture_date`, `quality_score`, `is_processed`, `is_analyzed`, `metadata`, `created_at`, `updated_at`, `is_labeled`, `ground_truth_label`, `subtype`, `labeled_by`, `labeled_at`, `label_approved`, `approved_by`, `approved_at`, `labeling_confidence`, `labeling_notes`) VALUES
(21, 6, 13, 'img_1760112995_68e931633e776.jpg', 'Cervix.jpg', 12427803, '0', 9640, 11320, '20x', 'H&amp;E', '/cervical_cancer_platform/uploads/images/img_1760112995_68e931633e776.jpg', '/cervical_cancer_platform/uploads/thumbnails/thumb_img_1760112995_68e931633e776.jpg', 1, 'mobile_camera', '2025-10-10 19:16:40', 8, 0, 0, NULL, '2025-10-10 16:16:40', '2025-10-10 16:19:09', 1, 'LSIL', '', 1, '2025-10-10 18:19:01', 1, 1, '2025-10-10 18:19:09', 'low', ''),
(22, 6, 13, 'img_1760113023_68e9317fd2e86.jpg', 'Cervix_001.jpg', 2191077, '0', 3725, 3040, '', 'H&amp;E', '/cervical_cancer_platform/uploads/images/img_1760113023_68e9317fd2e86.jpg', '/cervical_cancer_platform/uploads/thumbnails/thumb_img_1760113023_68e9317fd2e86.jpg', 1, 'digital_microscope', '2025-10-10 19:17:04', 7, 0, 0, NULL, '2025-10-10 16:17:04', '2025-10-11 12:03:17', 1, 'HSIL', '', 1, '2025-10-10 18:18:32', 1, 1, '2025-10-11 14:03:17', 'high', ''),
(23, 6, 13, 'img_1760113047_68e931974f9cc.jpg', 'Cervix_002.jpg', 1480919, '0', 3600, 1788, '', 'H&amp;E', '/cervical_cancer_platform/uploads/images/img_1760113047_68e931974f9cc.jpg', '/cervical_cancer_platform/uploads/thumbnails/thumb_img_1760113047_68e931974f9cc.jpg', 1, 'digital_microscope', '2025-10-10 19:17:27', 7, 0, 0, NULL, '2025-10-10 16:17:27', '2025-10-10 16:19:13', 1, 'benign', '', 1, '2025-10-10 18:18:08', 1, 1, '2025-10-10 18:19:13', 'high', ''),
(24, 10, 15, 'img_1760184907_68ea4a4b74181.jpg', 'Cervix_004.jpg', 554179, '0', 1604, 1018, '20x', 'H&amp;E', '/cervical_cancer_platform/uploads/images/img_1760184907_68ea4a4b74181.jpg', '/cervical_cancer_platform/uploads/thumbnails/thumb_img_1760184907_68ea4a4b74181.jpg', 1, 'digital_microscope', '2025-10-11 15:15:07', 8, 0, 0, NULL, '2025-10-11 12:15:07', '2025-10-11 12:17:14', 1, 'HSIL', '', 1, '2025-10-11 14:16:46', 1, 1, '2025-10-11 14:17:14', 'high', ''),
(25, 10, 15, 'img_1760450563_68ee5803cf12f_0.jpg', 'Cervix_002.jpg', 1480919, '0', 3600, 1788, '20x', 'H&amp;E', '/cervical_cancer_platform/uploads/images/img_1760450563_68ee5803cf12f_0.jpg', '/cervical_cancer_platform/uploads/thumbnails/thumb_img_1760450563_68ee5803cf12f_0.jpg', 1, 'digital_microscope', '2025-10-14 17:02:44', 7, 0, 0, NULL, '2025-10-14 14:02:44', '2025-10-14 16:28:06', 1, 'benign', '', 1, '2025-10-14 18:28:06', 0, NULL, NULL, 'high', ''),
(26, 10, 15, 'img_1760450564_68ee58043c3be_1.jpg', 'Cervix_003.jpg', 585388, '0', 1580, 1110, '20x', 'H&amp;E', '/cervical_cancer_platform/uploads/images/img_1760450564_68ee58043c3be_1.jpg', '/cervical_cancer_platform/uploads/thumbnails/thumb_img_1760450564_68ee58043c3be_1.jpg', 1, 'digital_microscope', '2025-10-14 17:02:44', 5, 0, 0, NULL, '2025-10-14 14:02:44', '2025-10-14 14:02:44', 0, NULL, NULL, NULL, NULL, 0, NULL, NULL, 'medium', NULL),
(27, 10, 15, 'img_1760450564_68ee58045d618_2.jpg', 'Cervix_004.jpg', 554179, '0', 1604, 1018, '20x', 'H&amp;E', '/cervical_cancer_platform/uploads/images/img_1760450564_68ee58045d618_2.jpg', '/cervical_cancer_platform/uploads/thumbnails/thumb_img_1760450564_68ee58045d618_2.jpg', 1, 'digital_microscope', '2025-10-14 17:02:44', 5, 0, 0, NULL, '2025-10-14 14:02:44', '2025-10-14 16:28:34', 1, 'other_malignancy', 'carcinosarcoma', 1, '2025-10-14 18:28:34', 0, NULL, NULL, 'medium', '');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` enum('analysis_complete','review_required','specimen_received','urgent_case','system_alert') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `related_entity_type` enum('patient','specimen','image','analysis') DEFAULT NULL,
  `related_entity_id` int(11) DEFAULT NULL,
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `is_read` tinyint(1) DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `notification_type`, `title`, `message`, `related_entity_type`, `related_entity_id`, `priority`, `is_read`, `read_at`, `created_at`) VALUES
(2, 2, 'review_required', 'AI Analysis Requires Review', 'Case for Jane Namukasa (SPEC-2025-001) has been flagged by AI for expert review. Confidence: 78.5%', 'analysis', 1, 'high', 0, NULL, '2025-10-02 06:12:55');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `patient_id` int(11) NOT NULL,
  `patient_number` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `surname` varchar(100) NOT NULL,
  `age` int(11) NOT NULL,
  `date_of_birth` date NOT NULL,
  `sex` enum('male','female','other') NOT NULL,
  `hiv_status` enum('positive','negative','unknown') DEFAULT 'unknown',
  `village` varchar(100) NOT NULL,
  `contact_number` varchar(20) NOT NULL,
  `next_of_kin_name` varchar(100) NOT NULL,
  `next_of_kin_relationship` varchar(50) NOT NULL,
  `next_of_kin_contact_number` varchar(20) NOT NULL,
  `tribe` varchar(100) NOT NULL,
  `race` varchar(100) NOT NULL,
  `hospital` varchar(200) NOT NULL,
  `unit` varchar(100) NOT NULL,
  `ward` varchar(100) NOT NULL,
  `ip_number` varchar(50) DEFAULT NULL,
  `op_number` varchar(50) DEFAULT NULL,
  `sub_county` varchar(100) NOT NULL,
  `county` varchar(100) NOT NULL,
  `district` varchar(100) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`patient_id`, `patient_number`, `first_name`, `surname`, `age`, `date_of_birth`, `sex`, `hiv_status`, `village`, `contact_number`, `next_of_kin_name`, `next_of_kin_relationship`, `next_of_kin_contact_number`, `tribe`, `race`, `hospital`, `unit`, `ward`, `ip_number`, `op_number`, `sub_county`, `county`, `district`, `is_active`, `created_at`, `updated_at`, `created_by`) VALUES
(1, 'PAT-000001', 'Jane', 'Namukasa', 39, '1985-03-15', 'female', 'unknown', 'Kakoba Village', '+256772123456', 'John Namukasa', 'spouse', '+256772123457', 'Banyankole', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', 'Ward 3A', 'IP123456', NULL, 'Kakoba', 'Kashari', 'Mbarara', 0, '2025-10-01 16:46:25', '2025-10-10 15:56:40', 1),
(2, 'PAT-000002', 'Akandwanaho', 'JOSEPH', 30, '1994-08-01', 'male', 'unknown', 'iii', '0756884382', 'goret', 'Sister', '0756884382', 'Banyankole', 'African', 'mayanja', 'Gynecology', 'opp', '0000', '', 'nnn', 'nnn', 'Mbarara', 0, '2025-10-02 17:23:45', '2025-10-10 15:56:38', 1),
(3, 'PAT-000003', 'Akandwanaho', 'JOSEPH', 30, '1994-08-01', 'male', 'unknown', 'iii', '0756884382', 'goret', 'Sister', '0756884382', 'Banyankole', 'African', 'mayanja', 'Gynecology', 'opp', '0000', '', 'nnn', 'nnn', 'Mbarara', 0, '2025-10-02 17:24:32', '2025-10-10 15:56:36', 1),
(4, 'PAT-000004', 'natukunda', '0', 25, '2000-01-01', 'female', 'unknown', 'Boma', '0756884382', '', '', '', 'Banyankole', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', 'ward2', '001', '', 'Kamukuzi', 'mbarara city north', 'Mbarara', 0, '2025-10-05 09:24:37', '2025-10-10 15:56:34', 1),
(5, 'PAT-000005', 'Martha', '0', 30, '1999-06-08', 'female', 'unknown', 'Rwabaranga', '0756884382', '', '', '', 'Banyankole', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '', '002', '', '', '', 'Mbarara', 0, '2025-10-07 15:35:09', '2025-10-10 15:56:32', 1),
(6, 'PAT-000006', 'Patience', '0', 30, '1993-09-08', 'female', 'unknown', 'Rwabaranga', '0756884382', '', '', '', 'Banyankole', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '', '002', '', '', '', 'Mbarara', 0, '2025-10-07 15:36:31', '2025-10-10 15:56:29', 1),
(7, 'PAT-000007', 'prossy', '0', 20, '1999-08-08', 'female', 'unknown', '', '', '', '', '', '', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '', '', '', '', '', 'Mbarara', 0, '2025-10-09 10:17:58', '2025-10-10 15:56:20', 1),
(8, 'PAT-000008', 'Prossy', '0', 20, '2008-09-09', 'female', 'unknown', '', '', '', '', '', '', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '', '', '', '', '', 'Mbarara', 0, '2025-10-09 10:25:45', '2025-10-10 15:56:18', 1),
(9, 'PAT-000009', 'prossy', 'Abagye', 40, '0000-00-00', 'female', 'unknown', '', '', '', '', '', '', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '', '', '', '', '', 'Mbarara', 0, '2025-10-09 11:09:06', '2025-10-10 15:56:16', 1),
(10, 'PAT-000010', 'prossy', 'Kamatenesi', 26, '1999-09-08', 'female', 'unknown', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', 'N/A', '', '', 'N/A', 'N/A', 'Mbarara', 0, '2025-10-09 13:09:28', '2025-10-10 15:56:13', 1),
(11, 'PAT-000011', 'joan', 'akunda', 20, '2005-07-09', 'female', 'unknown', '-', '-', '-', '-', '-', '-', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '-', '', '', '-', '-', 'Mbarara', 0, '2025-10-09 13:16:35', '2025-10-10 15:56:10', 1),
(12, 'PAT-000012', 'Abagye', 'Prossy', 21, '2004-09-09', 'female', 'unknown', '-', '-', '-', '-', '-', '-', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '-', '', '', '-', '-', 'Mbarara', 1, '2025-10-10 15:58:35', '2025-10-10 15:58:35', 1),
(13, 'PAT-000013', 'Akunda', 'Joan', 26, '1999-08-17', 'female', 'unknown', 'Rwabaranga', '-', '-', '-', '-', 'Banyankole', 'African', 'mayanja', 'Gynecology', '-', '', '', '-', '-', 'Mbarara', 1, '2025-10-10 16:13:45', '2025-10-10 16:13:45', 1),
(14, 'PAT-000014', 'bridget', 'natukunda', 18, '2007-10-09', 'female', 'unknown', '-', '0756884382', 'Asimire Dorcus', '-', '-', 'Banyankole', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '-', '', '', '-', '-', 'Mbarara', 1, '2025-10-11 11:51:21', '2025-10-11 11:51:21', 1),
(15, 'PAT-000015', 'akankwasa', 'joy', 25, '2000-09-09', 'female', 'unknown', '-', '-', '-', '-', '-', 'Banyankole', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '-', '', '', '-', '-', 'Mbarara', 1, '2025-10-11 12:07:49', '2025-10-11 12:07:49', 1),
(16, 'PAT-000016', 'Bamukama', 'Goret', 26, '0000-00-00', 'female', 'negative', '-', '-', '-', '-', '-', '-', 'African', 'Mbarara Regional Referral Hospital', 'Gynecology', '-', '', '', '-', '-', 'Mbarara', 1, '2025-10-14 14:30:21', '2025-10-14 14:30:21', 1);

-- --------------------------------------------------------

--
-- Table structure for table `priority_levels`
--

CREATE TABLE `priority_levels` (
  `priority_level_id` int(11) NOT NULL,
  `priority_code` varchar(50) NOT NULL COMMENT 'Must match ENUM value in specimens table',
  `priority_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `color_code` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Priority level lookup table';

--
-- Dumping data for table `priority_levels`
--

INSERT INTO `priority_levels` (`priority_level_id`, `priority_code`, `priority_name`, `description`, `color_code`, `is_active`, `display_order`, `created_at`, `updated_at`, `created_by`) VALUES
(1, 'routine', 'Routine', 'Standard processing time', '#6c757d', 1, 1, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(2, 'urgent', 'Urgent', 'Expedited processing required', '#ffc107', 1, 2, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(3, 'stat', 'STAT (Immediate)', 'Immediate processing required', '#dc3545', 1, 3, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(4, 'research', 'Research', 'Research/study specimen', '#17a2b8', 1, 4, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(5, 'quality_control', 'Quality Control', 'QC/validation specimen', '#6f42c1', 1, 5, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `specimens`
--

CREATE TABLE `specimens` (
  `specimen_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `specimen_number` varchar(50) NOT NULL,
  `specimen_type` enum('cervical_biopsy','pap_smear','endocervical_curettage','cone_biopsy','leep_specimen','hysterectomy_specimen','liquid_based_cytology','cervical_scraping','other') NOT NULL,
  `collection_date` datetime NOT NULL,
  `collection_site` enum('cervix','endocervix','transformation_zone','ectocervix','cervical_canal','posterior_fornix','anterior_fornix','lateral_fornix','other') NOT NULL DEFAULT 'cervix',
  `collected_by` varchar(100) NOT NULL,
  `referring_physician` varchar(255) DEFAULT NULL,
  `clinical_history` text NOT NULL,
  `macroscopic_description` text DEFAULT NULL,
  `processing_notes` text DEFAULT NULL,
  `priority` enum('routine','urgent','stat','research','quality_control') NOT NULL DEFAULT 'routine',
  `status` enum('received','processing','staining','ready_for_analysis','analyzed','reviewed','reported','completed','rejected') NOT NULL DEFAULT 'received',
  `processed_at` datetime DEFAULT NULL,
  `processed_by` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `specimens`
--

INSERT INTO `specimens` (`specimen_id`, `patient_id`, `specimen_number`, `specimen_type`, `collection_date`, `collection_site`, `collected_by`, `referring_physician`, `clinical_history`, `macroscopic_description`, `processing_notes`, `priority`, `status`, `processed_at`, `processed_by`, `created_at`, `updated_at`, `created_by`) VALUES
(5, 12, 'SPEC-2025-0001', 'cervical_biopsy', '2025-10-10 17:58:00', 'cervix', 'System Administrator', 'herbert', 'moderate Temperatures', '', '', 'stat', 'received', NULL, NULL, '2025-10-10 16:00:11', '2025-10-10 16:00:11', 1),
(6, 13, 'SPEC-2025-0002', 'pap_smear', '2025-10-10 18:14:00', 'cervix', 'System Administrator', 'herbert', 'Severe Bleeding', '', '', 'routine', 'received', NULL, NULL, '2025-10-10 16:15:43', '2025-10-10 16:15:43', 1),
(7, 12, 'SPEC-2025-0003', 'leep_specimen', '2025-10-11 08:54:00', 'transformation_zone', 'System Administrator', 'herbert', 'signs of severe bleeding', '', '', 'urgent', 'received', NULL, NULL, '2025-10-11 06:55:08', '2025-10-11 06:55:08', 1),
(8, 12, 'SPEC-2025-0004', 'cervical_biopsy', '2025-10-11 10:33:00', 'cervix', 'System Administrator', NULL, 'servere symptoms noticed', '', '', 'research', 'received', NULL, NULL, '2025-10-11 07:48:34', '2025-10-11 07:48:34', 1),
(9, 14, 'SPEC-2025-0005', 'cervical_biopsy', '2025-10-11 14:52:00', 'cervix', 'System Administrator', NULL, 'parient has severe breeding', '', '', 'urgent', 'received', NULL, NULL, '2025-10-11 11:52:31', '2025-10-11 11:52:31', 1),
(10, 15, 'SPEC-2025-0006', 'cervical_biopsy', '2025-10-11 15:12:00', 'cervix', 'System Administrator', NULL, 'patient has severe bleeding', '', '', 'research', 'received', NULL, NULL, '2025-10-11 12:12:53', '2025-10-11 12:12:53', 1);

-- --------------------------------------------------------

--
-- Table structure for table `specimen_types`
--

CREATE TABLE `specimen_types` (
  `specimen_type_id` int(11) NOT NULL,
  `type_code` varchar(50) NOT NULL COMMENT 'Must match ENUM value in specimens table',
  `type_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `display_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Specimen type lookup table';

--
-- Dumping data for table `specimen_types`
--

INSERT INTO `specimen_types` (`specimen_type_id`, `type_code`, `type_name`, `description`, `is_active`, `display_order`, `created_at`, `updated_at`, `created_by`) VALUES
(1, 'cervical_biopsy', 'Cervical Biopsy (unspecified)', 'General cervical biopsy specimen', 1, 1, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(2, 'pap_smear', 'Pap Smear', 'Papanicolaou smear test specimen', 1, 2, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(3, 'endocervical_curettage', 'Endocervical Curettage', 'Specimen from endocervical canal curettage', 1, 3, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(4, 'cone_biopsy', 'Cone Biopsy', 'Cone-shaped tissue removed from cervix', 1, 4, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(5, 'leep_specimen', 'LEEP Specimen', 'Loop electrosurgical excision procedure specimen', 1, 5, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(6, 'hysterectomy_specimen', 'Hysterectomy Specimen', 'Specimen from hysterectomy surgery', 1, 6, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(7, 'liquid_based_cytology', 'Liquid Based Cytology', 'LBC specimen for cytological analysis', 1, 7, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(8, 'cervical_scraping', 'Cervical Scraping', 'Scraped cervical tissue specimen', 1, 8, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL),
(9, 'other', 'Other', 'Other specimen type not listed', 1, 99, '2025-10-11 06:52:32', '2025-10-11 06:52:32', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `system_config`
--

CREATE TABLE `system_config` (
  `config_id` int(11) NOT NULL,
  `config_key` varchar(100) NOT NULL,
  `config_value` text DEFAULT NULL,
  `config_type` enum('string','number','boolean','json') DEFAULT 'string',
  `description` text DEFAULT NULL,
  `is_editable` tinyint(1) DEFAULT 1,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_config`
--

INSERT INTO `system_config` (`config_id`, `config_key`, `config_value`, `config_type`, `description`, `is_editable`, `updated_by`, `updated_at`) VALUES
(1, 'ml_model_name', 'ResNet50', 'string', 'Current ML model in use', 1, NULL, '2025-10-02 06:17:28'),
(2, 'ml_model_version', '1.0.0', 'string', 'Current ML model version', 1, NULL, '2025-10-02 06:17:28'),
(3, 'confidence_threshold', '0.80', 'number', 'Minimum confidence for auto-approval', 1, NULL, '2025-10-02 06:17:28'),
(4, 'review_required_threshold', '0.80', 'number', 'Confidence below this requires review', 1, NULL, '2025-10-02 06:17:28'),
(5, 'max_upload_size_mb', '50', 'number', 'Maximum file upload size in MB', 1, NULL, '2025-10-02 06:17:28'),
(6, 'allowed_file_types', '[\"jpeg\", \"png\", \"tiff\", \"jpg\"]', 'json', 'Allowed image file types', 1, NULL, '2025-10-02 06:17:28'),
(7, 'enable_notifications', 'true', 'boolean', 'Enable system notifications', 1, NULL, '2025-10-02 06:17:28'),
(8, 'session_timeout_minutes', '30', 'number', 'User session timeout in minutes', 1, NULL, '2025-10-02 06:17:28'),
(14, 'label_stats', '{\"benign\":\"1\",\"LSIL\":\"1\",\"HSIL\":\"2\"}', 'json', 'Label stats cache', 0, 1, '2025-10-11 12:17:21'),
(17, 'labeling_stats', '{\"total_images\":\"7\",\"labeled_count\":\"6\",\"unlabeled_count\":\"1\"}', 'json', 'Labeling statistics cache', 0, NULL, '2025-10-14 16:28:34');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','pathologist','lab_technician','clinician','researcher') NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `license_number` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `password_hash`, `full_name`, `role`, `phone_number`, `department`, `license_number`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@must.ac.ug', '123456', 'System Administrator', 'admin', '', 'IT Department', '', 'active', '2025-10-16 20:29:06', '2025-10-01 16:30:10', '2025-10-16 17:29:06'),
(2, 'dr.namuli', 'namuli@must.ac.ug', '123456', 'Dr. Sarah Namuli', 'pathologist', '', 'Pathology', '', 'active', '2025-10-04 15:43:31', '2025-10-02 06:12:09', '2025-10-04 12:43:31'),
(3, 'Abagye', 'prossy@gmail.com', '123456', 'Abagye Prossy', 'researcher', '0756884382', 'lab', '', 'active', '2025-10-05 08:50:13', '2025-10-04 12:51:35', '2025-10-05 05:50:13'),
(4, 'harbet', 'haebert@must.ac.ug', '123456', 'tumwesigye', 'pathologist', '0756884382', '', '', 'active', '2025-10-07 19:12:17', '2025-10-05 09:51:37', '2025-10-07 16:12:17'),
(5, 'joan', 'joan@must.ac.ug', '123456', 'Joan Akunda', 'lab_technician', '0756884382', '', '', 'active', '2025-10-07 18:45:28', '2025-10-07 15:45:06', '2025-10-07 15:45:28');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  ADD PRIMARY KEY (`analysis_id`),
  ADD KEY `idx_image_id` (`image_id`),
  ADD KEY `idx_specimen_id` (`specimen_id`),
  ADD KEY `idx_patient_id` (`patient_id`),
  ADD KEY `idx_classification` (`classification`),
  ADD KEY `idx_review_status` (`review_status`),
  ADD KEY `idx_confidence_score` (`confidence_score`),
  ADD KEY `idx_is_flagged` (`is_flagged`),
  ADD KEY `idx_reviewed_by` (`reviewed_by`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_timestamp` (`timestamp`),
  ADD KEY `idx_entity_type` (`entity_type`);

--
-- Indexes for table `collection_sites`
--
ALTER TABLE `collection_sites`
  ADD PRIMARY KEY (`collection_site_id`),
  ADD UNIQUE KEY `site_code` (`site_code`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_display_order` (`display_order`),
  ADD KEY `idx_site_code` (`site_code`);

--
-- Indexes for table `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `idx_specimen_id` (`specimen_id`),
  ADD KEY `idx_patient_id` (`patient_id`),
  ADD KEY `idx_uploaded_by` (`uploaded_by`),
  ADD KEY `idx_is_processed` (`is_processed`),
  ADD KEY `idx_is_analyzed` (`is_analyzed`),
  ADD KEY `idx_quality_score` (`quality_score`),
  ADD KEY `idx_capture_date` (`capture_date`),
  ADD KEY `idx_is_labeled` (`is_labeled`),
  ADD KEY `idx_ground_truth` (`ground_truth_label`),
  ADD KEY `fk_labeled_by` (`labeled_by`),
  ADD KEY `idx_label_approved` (`label_approved`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_priority` (`priority`),
  ADD KEY `idx_notification_type` (`notification_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`patient_id`),
  ADD UNIQUE KEY `patient_number` (`patient_number`),
  ADD UNIQUE KEY `patient_number_2` (`patient_number`),
  ADD KEY `idx_names` (`first_name`,`surname`),
  ADD KEY `idx_district` (`district`),
  ADD KEY `idx_hospital` (`hospital`),
  ADD KEY `idx_ip_number` (`ip_number`),
  ADD KEY `idx_op_number` (`op_number`),
  ADD KEY `idx_contact_number` (`contact_number`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `priority_levels`
--
ALTER TABLE `priority_levels`
  ADD PRIMARY KEY (`priority_level_id`),
  ADD UNIQUE KEY `priority_code` (`priority_code`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_display_order` (`display_order`),
  ADD KEY `idx_priority_code` (`priority_code`);

--
-- Indexes for table `specimens`
--
ALTER TABLE `specimens`
  ADD PRIMARY KEY (`specimen_id`),
  ADD UNIQUE KEY `specimen_number` (`specimen_number`),
  ADD KEY `idx_patient_id` (`patient_id`),
  ADD KEY `idx_specimen_number` (`specimen_number`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_priority` (`priority`),
  ADD KEY `idx_collection_date` (`collection_date`),
  ADD KEY `idx_specimen_type` (`specimen_type`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `specimen_types`
--
ALTER TABLE `specimen_types`
  ADD PRIMARY KEY (`specimen_type_id`),
  ADD UNIQUE KEY `type_code` (`type_code`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_display_order` (`display_order`),
  ADD KEY `idx_type_code` (`type_code`);

--
-- Indexes for table `system_config`
--
ALTER TABLE `system_config`
  ADD PRIMARY KEY (`config_id`),
  ADD UNIQUE KEY `config_key` (`config_key`),
  ADD KEY `idx_config_key` (`config_key`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_role` (`role`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  MODIFY `analysis_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=175;

--
-- AUTO_INCREMENT for table `collection_sites`
--
ALTER TABLE `collection_sites`
  MODIFY `collection_site_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `images`
--
ALTER TABLE `images`
  MODIFY `image_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `patient_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `priority_levels`
--
ALTER TABLE `priority_levels`
  MODIFY `priority_level_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `specimens`
--
ALTER TABLE `specimens`
  MODIFY `specimen_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `specimen_types`
--
ALTER TABLE `specimen_types`
  MODIFY `specimen_type_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `system_config`
--
ALTER TABLE `system_config`
  MODIFY `config_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `ai_analyses`
--
ALTER TABLE `ai_analyses`
  ADD CONSTRAINT `ai_analyses_ibfk_1` FOREIGN KEY (`image_id`) REFERENCES `images` (`image_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_analyses_ibfk_2` FOREIGN KEY (`specimen_id`) REFERENCES `specimens` (`specimen_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_analyses_ibfk_3` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ai_analyses_ibfk_4` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `images`
--
ALTER TABLE `images`
  ADD CONSTRAINT `fk_labeled_by` FOREIGN KEY (`labeled_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `images_ibfk_1` FOREIGN KEY (`specimen_id`) REFERENCES `specimens` (`specimen_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `images_ibfk_2` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `images_ibfk_3` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `patients_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `specimens`
--
ALTER TABLE `specimens`
  ADD CONSTRAINT `specimens_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `specimens_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `system_config`
--
ALTER TABLE `system_config`
  ADD CONSTRAINT `system_config_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
