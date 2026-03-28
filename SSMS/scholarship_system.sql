-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 25, 2026 at 05:14 PM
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
-- Database: `scholarship_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_info`
--

CREATE TABLE `academic_info` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `school_name` varchar(200) DEFAULT NULL,
  `school_address` text DEFAULT NULL,
  `year_level` enum('1st Year','2nd Year','3rd Year','4th Year','5th Year') DEFAULT NULL,
  `course` varchar(100) DEFAULT NULL,
  `section` varchar(20) DEFAULT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `honors` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_info`
--

INSERT INTO `academic_info` (`id`, `user_id`, `school_name`, `school_address`, `year_level`, `course`, `section`, `gpa`, `honors`) VALUES
(1, 2, 'St.Cecilias College Inc', 'Ward 2 Minglanilla, Cebu', '2nd Year', 'BS Information Technology', 'B', 1.50, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `scholarship_id` int(11) NOT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','reviewing','approved','rejected') DEFAULT 'pending',
  `academic_transcript` varchar(255) DEFAULT NULL,
  `recommendation_letter` varchar(255) DEFAULT NULL,
  `personal_statement` text DEFAULT NULL,
  `gpa` decimal(3,2) DEFAULT NULL,
  `financial_need` text DEFAULT NULL,
  `extracurricular` text DEFAULT NULL,
  `reviewer_notes` text DEFAULT NULL,
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applications`
--

INSERT INTO `applications` (`id`, `student_id`, `scholarship_id`, `application_date`, `status`, `academic_transcript`, `recommendation_letter`, `personal_statement`, `gpa`, `financial_need`, `extracurricular`, `reviewer_notes`, `reviewed_by`, `reviewed_at`) VALUES
(1, 2, 1, '2026-03-25 16:06:45', 'pending', 'transcripts/1774454805_69c40815a7f8a.pdf', 'recommendations/1774454805_69c40815a8390.pdf', 'sdsadsad', 1.50, 'sadsadsada', 'sadsadsadsadadsa', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 'Application Submitted', 'Your application for UNIFAST has been submitted successfully.', 0, '2026-03-25 16:06:45');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scholarships`
--

CREATE TABLE `scholarships` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `deadline` date NOT NULL,
  `requirements` text DEFAULT NULL,
  `eligibility_criteria` text DEFAULT NULL,
  `status` enum('open','closed','pending') DEFAULT 'open',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `scholarships`
--

INSERT INTO `scholarships` (`id`, `title`, `description`, `amount`, `deadline`, `requirements`, `eligibility_criteria`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'UNIFAST', 'UniFAST stands for Unified Student Financial Assistance System for Tertiary Education. It is a government body in the Philippines, created through Republic Act No. 10687 in 2015, to unify and manage all government-funded financial assistance programs for college and technical-vocational students.\r\n\r\nPurpose and Role\r\n\r\nUniFAST was designed to centralize scholarships, grants-in-aid, and student loan programs that were previously handled separately by different government agencies. By consolidating these under one system, UniFAST aims to make financial aid more efficient, equitable, and accessible to all qualified Filipino students in both public and private institutions \r\nPrograms Under UniFAST\r\nUniFAST implements the key components of Republic Act No. 10931, or the Universal Access to Quality Tertiary Education Act, which include:\r\n\r\nFree Higher Education (FHE) – covers tuition and other fees for students in State Universities and Colleges (SUCs) and Local Universities and Colleges (LUCs).\r\nTertiary Education Subsidy (TES) – provides allowances for tuition, books, transportation, and living expenses for students in public and selected private institutions.\r\nStudent Loan Program (SLP) – offers short-term financial loans to help students pay for educational expenses.\r\nFree Technical-Vocational Education and Training (Free Tech-Voc) – for those enrolled in TESDA-accredited Technical-Vocational Institutions \r\n\r\nObjectives\r\nUniFAST’s main goals are to:\r\n\r\nProvide equitable access to higher education for students from all socio-economic backgrounds.\r\nStreamline and monitor the distribution of financial aid programs.\r\nSupport national development by helping Filipinos gain the education and skills needed for employment and innovation.\r\nEnsure transparency and political neutrality in granting financial assistance \r\npolo-owwa.com\r\n.\r\nIn essence, UniFAST simplifies how students receive financial help for education, promoting inclusive, free, and quality tertiary education across the Philippines.', 13500.00, '2026-11-11', '', '', 'open', 9, '2026-03-25 15:57:17', '2026-03-25 15:57:17');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `civil_status` enum('single','married','widowed','separated') DEFAULT NULL,
  `nationality` varchar(50) DEFAULT 'Filipino',
  `religion` varchar(50) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `province` varchar(50) DEFAULT NULL,
  `zip_code` varchar(10) DEFAULT NULL,
  `emergency_contact_name` varchar(100) DEFAULT NULL,
  `emergency_contact_number` varchar(20) DEFAULT NULL,
  `emergency_contact_relation` varchar(50) DEFAULT NULL,
  `role` enum('admin','student','reviewer') DEFAULT 'student',
  `profile_pic` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','pending') DEFAULT 'pending',
  `email_verified` tinyint(1) DEFAULT 0,
  `verification_token` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `student_id`, `username`, `email`, `password`, `full_name`, `first_name`, `last_name`, `middle_name`, `suffix`, `birth_date`, `gender`, `civil_status`, `nationality`, `religion`, `phone`, `mobile`, `address`, `city`, `province`, `zip_code`, `emergency_contact_name`, `emergency_contact_number`, `emergency_contact_relation`, `role`, `profile_pic`, `status`, `email_verified`, `verification_token`, `created_at`, `updated_at`) VALUES
(2, 'SCC-2026-0001', 'Darwin', 'manubag@gmail.com', '$2y$10$xsAsJeDqVmLD0UbmdL2ODeglCY9i5rCbRj0A8CF1EF901tX0bevBO', 'Darwin Jay Mayol Manubag', 'Darwin Jay', 'Manubag', 'Mayol', '', '2004-11-19', 'male', 'single', 'Filipino', 'Roman Catholic', '', '09224480064', 'Lower Calajo-an Minglanilla Cebu', 'Cebu', 'Minglanilla', '6046', '09224480064', '09447412263', 'Parent', 'student', 'profiles/1774453196_69c401cc9b098.jpg', 'active', 0, '550f2beaa88eb58e7ec72606d9788d915bb3741b67c77650994ab8f49a00e0a8', '2026-03-25 15:25:14', '2026-03-25 15:39:56'),
(3, NULL, 'admin2', 'admin2@scc.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Assistant Administrator', 'Assistant', 'Admin', NULL, NULL, NULL, NULL, NULL, 'Filipino', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'admin', NULL, 'active', 1, NULL, '2026-03-25 15:30:02', '2026-03-25 15:30:02'),
(4, NULL, 'registrar', 'registrar@scc.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Registrar', 'Registrar', 'Office', NULL, NULL, NULL, NULL, NULL, 'Filipino', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'admin', NULL, 'active', 1, NULL, '2026-03-25 15:30:02', '2026-03-25 15:30:02'),
(5, NULL, 'finance', 'finance@scc.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Finance Officer', 'Finance', 'Officer', NULL, NULL, NULL, NULL, NULL, 'Filipino', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'admin', NULL, 'active', 1, NULL, '2026-03-25 15:30:02', '2026-03-25 15:30:02'),
(6, NULL, 'scholarship', 'scholarship@scc.edu.ph', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Scholarship Coordinator', 'Scholarship', 'Coordinator', NULL, NULL, NULL, NULL, NULL, 'Filipino', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'admin', NULL, 'active', 1, NULL, '2026-03-25 15:30:02', '2026-03-25 15:30:02'),
(9, NULL, 'admin', 'admin@scc.edu.ph', '$2y$10$xsAsJeDqVmLD0UbmdL2ODeglCY9i5rCbRj0A8CF1EF901tX0bevBO', 'System Administrator', 'Admin', 'User', NULL, NULL, NULL, NULL, NULL, 'Filipino', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'admin', NULL, 'active', 1, NULL, '2026-03-25 15:48:18', '2026-03-25 15:48:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_info`
--
ALTER TABLE `academic_info`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `scholarship_id` (`scholarship_id`),
  ADD KEY `reviewed_by` (`reviewed_by`),
  ADD KEY `idx_applications_status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `scholarships`
--
ALTER TABLE `scholarships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_scholarships_status` (`status`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD KEY `idx_users_email` (`email`),
  ADD KEY `idx_users_student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_info`
--
ALTER TABLE `academic_info`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scholarships`
--
ALTER TABLE `scholarships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_info`
--
ALTER TABLE `academic_info`
  ADD CONSTRAINT `academic_info_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`scholarship_id`) REFERENCES `scholarships` (`id`),
  ADD CONSTRAINT `applications_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `scholarships`
--
ALTER TABLE `scholarships`
  ADD CONSTRAINT `scholarships_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
