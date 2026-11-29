-- phpMyAdmin SQL Dump
-- version 5.0.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 16, 2025 at 04:32 PM
-- Server version: 10.4.11-MariaDB
-- PHP Version: 7.4.6

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sis_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_history`
--

CREATE TABLE `academic_history` (
  `id` int(30) NOT NULL,
  `student_id` int(30) NOT NULL,
  `dor` date NOT NULL DEFAULT current_timestamp(),
  `course` varchar(100) NOT NULL,
  `semester` varchar(200) NOT NULL,
  `year` varchar(200) NOT NULL,
  `school_year` text NOT NULL,
  `status` int(10) NOT NULL DEFAULT 1 COMMENT '1= New,\r\n2= Regular,\r\n3= Returnee,\r\n4= Transferee',
  `end_status` tinyint(3) NOT NULL DEFAULT 0 COMMENT '0=pending,\r\n1=Completed,\r\n2=Dropout,\r\n3=failed,\r\n4=Transferred-out,\r\n5=Graduated',
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `academic_history`
--

INSERT INTO `academic_history` (`id`, `student_id`, `dor`, `course`, `semester`, `year`, `school_year`, `status`, `end_status`, `date_created`, `date_updated`) VALUES
(15, 63, '2026-03-10', 'Bachelor of Science in Computer Science', 'First Semester', '3rd Year', '2025 - 2026', 1, 0, '2025-03-10 14:39:43', '2025-03-14 14:05:13'),
(17, 65, '2025-03-11', 'Bachelor of Science in Computer Science', 'First Semester', '2nd Year', '2025 - 2026', 0, 0, '2025-03-11 13:04:33', NULL),
(18, 66, '2025-03-11', 'Bachelor of Science in Computer Science', 'Second Semester', '1st Year', '2024-2025', 1, 0, '2025-03-11 13:05:47', '2025-03-16 21:46:04'),
(19, 67, '2025-03-11', 'Bachelor of Science in Computer Science', 'First Semester', '4th Year', '2025 - 2026', 0, 0, '2025-03-11 13:07:15', NULL),
(20, 68, '2025-03-11', 'Bachelor of Science in Criminology', 'First Semester', '1st Year', '2025 - 2026', 0, 0, '2025-03-11 13:10:46', NULL),
(21, 69, '2025-03-11', 'Bachelor of Science in Criminology', 'First Semester', '2nd Year', '2025 - 2026', 0, 0, '2025-03-11 13:14:45', NULL),
(22, 70, '2025-03-11', 'Bachelor of Science in Criminology', 'First Semester', '3rd Year', '2025 - 2026', 0, 0, '2025-03-11 13:18:45', NULL),
(23, 71, '2025-03-11', 'Bachelor of Science in Criminology', 'First Semester', '4th Year', '2025 - 2026', 0, 0, '2025-03-11 13:20:49', NULL),
(27, 75, '2025-03-11', 'Bachelor of Science in Hospitality Management', 'First Semester', '1st Year', '2025 - 2026', 0, 0, '2025-03-11 14:30:28', NULL),
(28, 76, '2025-03-11', 'Bachelor of Science in Hospitality Management', 'First Semester', '4th Year', '2025 - 2026', 0, 0, '2025-03-11 14:32:20', NULL),
(29, 77, '2025-03-11', 'Bachelor of Science in Hospitality Management', 'First Semester', '2nd Year', '2025 - 2026', 0, 0, '2025-03-11 14:36:08', NULL),
(30, 78, '2025-03-11', 'Bachelor of Science in Hospitality Management', 'First Semester', '3rd Year', '2025 - 2026', 0, 0, '2025-03-11 14:38:08', NULL),
(32, 79, '2025-03-12', 'Bachelor of Science in Hospitality Management', 'First Semester', '1st Year', '2025 - 2026', 0, 0, '2025-03-12 15:14:33', NULL),
(33, 80, '2025-03-12', 'Bachelor of Science in Criminology', 'First Semester', '1st Year', '2025 - 2026', 0, 0, '2025-03-12 15:15:56', NULL),
(34, 81, '2025-03-12', 'Bachelor of Science in Criminology', 'First Semester', '2nd Year', '2025 - 2026', 0, 0, '2025-03-12 15:17:32', NULL),
(35, 82, '2025-03-12', 'Bachelor of Science in Criminology', 'First Semester', '3rd Year', '2025 - 2026', 0, 0, '2025-03-12 15:18:59', NULL),
(36, 66, '2025-02-16', 'Bachelor of Science in Computer Science', 'First Semester', '1st Year', '2024-2025', 0, 0, '2025-03-16 21:29:43', '2025-03-16 21:46:30');

-- --------------------------------------------------------

--
-- Table structure for table `acad_info`
--

CREATE TABLE `acad_info` (
  `id` int(255) NOT NULL,
  `school_year` varchar(256) NOT NULL,
  `semester` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `acad_info`
--

INSERT INTO `acad_info` (`id`, `school_year`, `semester`) VALUES
(1, '2024-2025', 'First Semester');

-- --------------------------------------------------------

--
-- Table structure for table `course_list`
--

CREATE TABLE `course_list` (
  `id` int(30) NOT NULL,
  `name` text NOT NULL,
  `description` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `delete_flag` tinyint(1) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `course_list`
--

INSERT INTO `course_list` (`id`, `name`, `description`, `status`, `delete_flag`, `date_created`, `date_updated`) VALUES
(11, 'Bachelor of Science in Computer Science', 'BSCS', 1, 0, '2022-01-27 10:12:23', '2024-10-30 13:44:00'),
(13, 'Bachelor of Science in Criminology', 'BSCrim', 1, 0, '2024-09-09 13:55:35', '2024-10-30 13:44:05'),
(14, 'Bachelor of Science in Hospitality Management', 'BSHM', 1, 0, '2024-09-09 13:56:58', '2024-10-04 20:20:35'),
(19, 'Basic Education', '', 1, 1, '2024-09-28 14:25:45', '2025-02-12 23:09:31'),
(20, 'Hospitality Management Technology', 'HMT', 1, 0, '2024-09-30 10:33:22', '2024-10-04 20:21:02');

-- --------------------------------------------------------

--
-- Table structure for table `credited_units`
--

CREATE TABLE `credited_units` (
  `id` int(255) NOT NULL,
  `student_id` int(255) NOT NULL,
  `subject_id` int(255) NOT NULL,
  `final_grade` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `credited_units`
--

INSERT INTO `credited_units` (`id`, `student_id`, `subject_id`, `final_grade`) VALUES
(1, 63, 1, ''),
(5, 66, 1, '86');

-- --------------------------------------------------------

--
-- Table structure for table `department_list`
--

CREATE TABLE `department_list` (
  `id` int(30) NOT NULL,
  `name` text NOT NULL,
  `description` text NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `delete_flag` tinyint(1) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `department_list`
--

INSERT INTO `department_list` (`id`, `name`, `description`, `status`, `delete_flag`, `date_created`, `date_updated`) VALUES
(8, 'College Department', '', 1, 0, '2024-09-09 13:41:17', '2024-09-27 10:16:04'),
(9, 'Basic Education Department', '', 1, 0, '2024-09-09 13:41:46', '2024-09-27 10:15:58'),
(10, 'Technical and Vocational Education and Training', '', 1, 0, '2024-09-09 13:42:33', '2024-09-27 10:16:12');

-- --------------------------------------------------------

--
-- Table structure for table `faculty_subject`
--

CREATE TABLE `faculty_subject` (
  `id` int(32) NOT NULL,
  `faculty_id` int(32) NOT NULL,
  `subject_id` int(32) NOT NULL,
  `section_id` int(32) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `faculty_subject`
--

INSERT INTO `faculty_subject` (`id`, `faculty_id`, `subject_id`, `section_id`) VALUES
(28, 15, 172, 31),
(32, 14, 156, 30),
(37, 14, 1, 20),
(39, 17, 2, 20);

-- --------------------------------------------------------

--
-- Table structure for table `grade_level`
--

CREATE TABLE `grade_level` (
  `id` int(255) NOT NULL,
  `grade` text NOT NULL,
  `alt` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `grade_level`
--

INSERT INTO `grade_level` (`id`, `grade`, `alt`) VALUES
(1, 'Grade 7', ''),
(2, 'Grade 8', ''),
(3, 'Grade 9', ''),
(4, 'Grade 10', ''),
(5, 'Grade 11', ''),
(6, 'Grade 12', '');

-- --------------------------------------------------------

--
-- Table structure for table `school_info`
--

CREATE TABLE `school_info` (
  `id` int(255) NOT NULL,
  `school_name` text NOT NULL,
  `address` text NOT NULL,
  `telephone_number` text NOT NULL,
  `cp_number` text NOT NULL,
  `email_ad` text NOT NULL,
  `institution_code` int(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `school_info`
--

INSERT INTO `school_info` (`id`, `school_name`, `address`, `telephone_number`, `cp_number`, `email_ad`, `institution_code`) VALUES
(1, 'SAINT JOHN BOSCO COLLEGE of NORTHERN LUZON, INC.', 'National Highway, Lingsat, City of San Fernando, La Union 2500', '(072) 700 0046', '+639096636071', 'saintjohnbosco_registrar@yahoo.com', 1135);

-- --------------------------------------------------------

--
-- Table structure for table `section_list`
--

CREATE TABLE `section_list` (
  `id` int(32) NOT NULL,
  `course_id` int(32) DEFAULT NULL,
  `year_id` int(32) NOT NULL,
  `section_name` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `section_list`
--

INSERT INTO `section_list` (`id`, `course_id`, `year_id`, `section_name`) VALUES
(20, 11, 1, ''),
(21, 11, 2, ' '),
(22, 11, 3, ' '),
(23, 11, 4, ''),
(24, 13, 1, ''),
(25, 13, 2, ''),
(26, 13, 3, ''),
(27, 13, 4, ''),
(30, 14, 4, ''),
(31, 14, 1, ''),
(32, 14, 2, ''),
(33, 14, 3, '');

-- --------------------------------------------------------

--
-- Table structure for table `semester`
--

CREATE TABLE `semester` (
  `id` int(255) NOT NULL,
  `semester` text NOT NULL,
  `alt` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `semester`
--

INSERT INTO `semester` (`id`, `semester`, `alt`) VALUES
(1, 'First Semester', '1st Semester'),
(2, 'Second Semester', '2nd Semester'),
(3, 'Third Semester', '3rd Semester'),
(4, 'Summer', '');

-- --------------------------------------------------------

--
-- Table structure for table `student_list`
--

CREATE TABLE `student_list` (
  `id` int(30) NOT NULL,
  `student_id` varchar(100) DEFAULT NULL,
  `firstname` text NOT NULL,
  `middlename` text DEFAULT NULL,
  `lastname` text NOT NULL,
  `course` varchar(255) DEFAULT NULL,
  `year` varchar(255) NOT NULL,
  `student_type` enum('regular','transferee') NOT NULL DEFAULT 'regular',
  `section_id` int(32) DEFAULT NULL,
  `gender` varchar(100) NOT NULL,
  `civil_status` varchar(100) NOT NULL,
  `nationality` varchar(100) NOT NULL,
  `religion` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `fb_name` varchar(100) DEFAULT NULL,
  `contact` text DEFAULT NULL,
  `birthplace` text NOT NULL,
  `present_address` text NOT NULL,
  `permanent_address` text NOT NULL,
  `dob` date NOT NULL,
  `admission_cred` text NOT NULL,
  `nstp_number` text DEFAULT NULL,
  `elem_name` text NOT NULL,
  `elem_address` text NOT NULL,
  `elem_year` text NOT NULL,
  `strand_name` text NOT NULL,
  `hs_name` text NOT NULL,
  `hs_address` text NOT NULL,
  `hs_year` text NOT NULL,
  `shs_name` text NOT NULL,
  `shs_address` text NOT NULL,
  `shs_year` text NOT NULL,
  `vocational_name` text DEFAULT NULL,
  `vocational_address` text DEFAULT NULL,
  `vocational_year` text DEFAULT NULL,
  `college_name` text DEFAULT NULL,
  `college_address` text DEFAULT NULL,
  `college_year` text DEFAULT NULL,
  `course_name` text DEFAULT NULL,
  `father_name` text NOT NULL,
  `father_address` text DEFAULT NULL,
  `father_occupation` text NOT NULL,
  `father_number` text DEFAULT NULL,
  `mother_name` text NOT NULL,
  `mother_address` text DEFAULT NULL,
  `mother_occupation` text NOT NULL,
  `mother_number` text DEFAULT NULL,
  `guardian_name` text DEFAULT NULL,
  `guardian_address` text DEFAULT NULL,
  `guardian_relationship` varchar(100) DEFAULT NULL,
  `guardian_occupation` text DEFAULT NULL,
  `guardian_number` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `remarks` varchar(255) NOT NULL DEFAULT 'Enrolled',
  `delete_flag` tinyint(1) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `student_list`
--

INSERT INTO `student_list` (`id`, `student_id`, `firstname`, `middlename`, `lastname`, `course`, `year`, `section_id`, `gender`, `civil_status`, `nationality`, `religion`, `email`, `fb_name`, `contact`, `birthplace`, `present_address`, `permanent_address`, `dob`, `admission_cred`, `nstp_number`, `elem_name`, `elem_address`, `elem_year`, `strand_name`, `hs_name`, `hs_address`, `hs_year`, `shs_name`, `shs_address`, `shs_year`, `vocational_name`, `vocational_address`, `vocational_year`, `college_name`, `college_address`, `college_year`, `course_name`, `father_name`, `father_occupation`, `father_number`, `mother_name`, `mother_occupation`, `mother_number`, `guardian_name`, `guardian_occupation`, `guardian_number`, `status`, `remarks`, `delete_flag`, `date_created`, `date_updated`) VALUES
(63, '2021-2-01465', 'charles', 'a', 'cariaga', 'Bachelor of Science in Computer Science', '3rd Year', 20, 'Male', 's', 'f', 'j', 'charles@gmail.com', 'charles', '000000000009', 'bdh', 'sj', 'sj', '2003-05-23', '', '', 'sg', 'ssg', 'sg', '', 'sgs', 'sgs', 'sgs', '', '', '', '', '', '', '', '', '', '', 'q', 'q', 'q', 'q', 'q', 'q', '', '', '', 1, 'INC', 0, '2025-03-10 14:39:43', '2025-03-12 13:10:10'),
(65, '1', 'marcelo', 'z', 'tigade', 'Bachelor of Science in Computer Science', '2nd Year', 21, 'Male', 'qW', 'q', 'q', 'qq', 'qq', 'q', 'q', 'q', 'q', '2001-01-21', '', NULL, 'q', 'qqqq', 'qqq', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'q', 'q', 'q', 'q', 'q', 'q', '', '', '', 0, 'Enrolled', 0, '2025-03-11 13:04:33', '2025-03-11 15:14:22'),
(66, '2', 'drex', 'z', 'gaerlan', 'Bachelor of Science in Computer Science', '1st Year', 22, 'Male', 'q', 'q', 'q', 'q', 'q', 'q', 'q', 'q', 'q', '2002-03-23', '', '', 'q', 'q', 'q', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'q', 'q', 'q', 'q', 'q', 'q', '', '', '', 1, 'Enrolled', 0, '2025-03-11 13:05:47', '2025-03-16 21:46:04'),
(67, '3', 'jay', 'q', 'rich', 'Bachelor of Science in Computer Science', '4th Year', 23, 'Male', 'a', 'a', 'a', 'a', 'aa', 'a', 'a', 'a', 'a', '2004-03-02', '', NULL, 'aa', 'a', 'a', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'a', 'a', 'a', 'a', 'a', 'a', '', '', '', 0, 'Enrolled', 0, '2025-03-11 13:07:15', '2025-03-11 15:14:43'),
(68, '2025-001', 'James', 'Rolet', 'Raguro', 'Bachelor of Science in Criminology', '1st Year', 24, 'Male', 'SINGLE', 'FILIPINO', 'ROMAN C', 'Jamesraguro@gmail.com', 'RAGURO JAMES', '098765433212', '--', '--', '--', '2003-09-09', '', NULL, '--', '--', '--', '--', '--', '--', '--', '--', '--', '--', '--', '--', '--', 'Saint John Bosco College of Northern Luzon,inc', '--', '--', 'CRIM 1', '--', '--', '--', '--', '--', '---', '--', '--', '--', 0, 'Enrolled', 0, '2025-03-11 13:10:46', '2025-03-11 13:12:07'),
(69, '2025-002', 'Maya', 'Huges', 'Sumapit', 'Bachelor of Science in Criminology', '2nd Year', 25, 'Female', 'SINGLE', 'FILIPINO', 'ROMAN C', 'mayasumapit@gmail.com', 'MAYA SUMAPIT', '098765433212', '---', '---', '---', '2002-08-08', '', NULL, '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', '---', 'Saint John Bosco College of Northern Luzon,inc', '---', '---', 'CRIM 2', '---', '---', '---', '---', '---', '---', '---', '---', '---', 0, 'Enrolled', 0, '2025-03-11 13:14:45', '2025-03-11 15:13:37'),
(70, '2025-003', 'Cardo', 'Magno', 'Montenegro', 'Bachelor of Science in Criminology', '3rd Year', 26, 'Male', 'SINGLE', 'FILIPINO', 'ROMAN C', 'montenegromar', 'MONTENEGRO MAR', '098765433212', '----', '----', '----', '2001-07-07', '', NULL, '----', '----', '----', '----', '----', '----', '----', '----', '----', '----', '----', '----', '----', 'Saint john bosco college of northern luzon,inc', '----', '----', 'CRIM 3', '----', '----', '----', '----', '----', '----', '----', '----', '----', 0, 'Enrolled', 0, '2025-03-11 13:18:45', '2025-03-12 14:37:51'),
(71, '2025-004', 'Christian', 'Olep', 'Vanez', 'Bachelor of Science in Criminology', '4th Year', 27, 'Male', 'SINGLE', 'FILIPINO', 'ROMAN C', 'Christianvanez', 'Christian Vanez', '098765433212', '=', '=', '=', '2002-01-03', '', NULL, '=', '=', '=', '=', '=', '=', '=', '=', '=', '=', '=', '=', '=', 'SJBCNL', '=', '=', 'CRIM 4', '=', '=', '=', '=', '=', '=', '=', '=', '=', 0, 'Enrolled', 0, '2025-03-11 13:20:49', '2025-03-11 15:14:08'),
(75, '5', 'alysa', 'v', 'v', 'Bachelor of Science in Hospitality Management', '1st Year', 31, 'Female', 'w', 'wq', 'w', 'w', 'w', 'w', 'w', 'w', 'w', '2003-02-21', '', NULL, 'w', 'w', 'w', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'w', 'w', 'w', 'w', 'w', 'w', '', '', '', 0, 'Enrolled', 0, '2025-03-11 14:30:28', '2025-03-11 15:15:01'),
(76, '2025-007', 'Ruiz', 'Cruz', 'Navalta', 'Bachelor of Science in Hospitality Management', '4th Year', 30, 'Male', 'SINGLE', 'FILIPINO', 'ROMAN C', '', '', '', 'Ruiz@gmail.com', 'xxx', 'xxx', '3333-04-23', '', NULL, 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'Saint John Bosco College of Northern Luzon,inc', 'xxx', 'xxx', 'BSHM 4', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 'xxx', 0, 'Enrolled', 0, '2025-03-11 14:32:20', '2025-03-11 14:52:01'),
(77, '6', 'jona', 'n', 'na', 'Bachelor of Science in Hospitality Management', '2nd Year', 32, 'Female', 'w', 'w', 'w', 'w', 'w', 'w', 'w', 'w', 'w', '2001-12-21', '', NULL, 'w', 'w', 'w', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'w', 'w', 'w', 'w', 'w', 'w', '', '', '', 0, 'Enrolled', 0, '2025-03-11 14:36:08', '2025-03-11 15:15:08'),
(78, '7', 'belll', 'q', 'q', 'Bachelor of Science in Hospitality Management', '3rd Year', 33, 'Female', 'q', 'q', 'q', 'q', 'q', 'q', 'q', 'q', 'q', '2001-02-01', '', NULL, 'q', 'q', 'q', '', '', '', '', '', '', '', '', '', '', '', '', '', '', 'q', 'q', 'q', 'q', 'q', 'q', '', '', '', 0, 'Enrolled', 0, '2025-03-11 14:38:08', '2025-03-11 15:15:18'),
(79, '8', 'abra', 'wof', 'duterte', 'Bachelor of Science in Hospitality Management', '1st Year', NULL, 'Male', 's', 'f', 'rc', 'janitojasmin@gmail.com', 'wof', '09987', '1', '12', '12', '2003-02-12', '', NULL, '12', '12121', '2q', '', 'q', 'q', 'q', '', '', '', '', '', '', '', '', '', '', 'q', 'q', 'q', 'q', 'q', 'q', '', '', '', 0, 'Enrolled', 0, '2025-03-12 15:14:33', '2025-03-14 16:51:49'),
(80, '11', 'bruno', 'm', 'marz', 'Bachelor of Science in Criminology', '1st Year', NULL, 'Male', 's', 'f', 'i', 'w', 'ww', '000000000009', 'sdgdg', 'dsgs', 'dsfs', '2004-11-11', '', NULL, 'dsg', 'dsg', 'dgsg', '', 'sdg', 'sdg', 'sdg', 'sdg', 'sdgg', 'sdfg', '', '', '', '', '', '', '', 'q', 'sdg', 'w', 'w', 'sdgg', 'sdg', 'sdg', 'sdg', 'sg', 0, 'Enrolled', 0, '2025-03-12 15:15:56', NULL),
(81, '12', 'drex', 'g', 'g', 'Bachelor of Science in Criminology', '2nd Year', NULL, 'Male', 's', 'f', 'r', 'drr', 'dr', 'dr', 'dr', 'dr', 'dr', '2003-11-11', '', '', 'dr', 'drr', 'dr', '', 'dr', 'dr', 'dr', 'dr', 'dr', 'dr', '', '', '', '', '', '', '', 'dr', 'dr', 'dr', 'dr', 'dr', 'dr', 'dr', 'dr', 'drr', 0, 'Enrolled', 0, '2025-03-12 15:17:32', '2025-03-16 20:57:41'),
(82, '13', 'aj', 'a', 'jayyy', 'Bachelor of Science in Criminology', '3rd Year', NULL, 'Male', 's', 'f', 'j', 'sd', 'ww', 'd', 'd', 'd', 'd', '0002-02-22', '', NULL, 'd', 'd', 'd', '', 'd', 'd', 'd', 'd', 'd', 'dd', '', '', '', '', '', '', '', 'd', 'd', 'd', 'd', 'd', 'd', 'd', 'd', 'd', 0, 'Enrolled', 0, '2025-03-12 15:18:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_subject_history`
--

CREATE TABLE `student_subject_history` (
  `id` int(255) NOT NULL,
  `student_id` int(255) NOT NULL,
  `subject_code` varchar(255) NOT NULL,
  `descriptive_title` text NOT NULL,
  `final_grades` varchar(255) NOT NULL,
  `units` tinyint(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `student_subject_history`
--

INSERT INTO `student_subject_history` (`id`, `student_id`, `subject_code`, `descriptive_title`, `final_grades`, `units`) VALUES
(5, 63, 'IM', 'Information Management', '75', 3);

-- --------------------------------------------------------

--
-- Table structure for table `subjects_history`
--

CREATE TABLE `subjects_history` (
  `id` int(32) NOT NULL,
  `student_id` int(32) NOT NULL,
  `subject_code` varchar(255) NOT NULL,
  `prelim_grade` varchar(100) DEFAULT NULL,
  `midterm_grade` varchar(100) DEFAULT NULL,
  `initial_grade` varchar(100) DEFAULT NULL,
  `final_grade_1` varchar(100) NOT NULL,
  `final_grade_2` varchar(100) NOT NULL,
  `reenroll_1` text NOT NULL,
  `reenroll_2` text NOT NULL,
  `reenroll_3` text NOT NULL,
  `reenroll_4` text NOT NULL,
  `semester` varchar(200) NOT NULL,
  `year_level` text NOT NULL,
  `academic_year` varchar(255) NOT NULL,
  `input_semester` varchar(255) NOT NULL,
  `input_academic_year` varchar(255) NOT NULL,
  `completion_1` text NOT NULL,
  `completion_2` text NOT NULL,
  `remarks` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `subjects_history`
--

INSERT INTO `subjects_history` (`id`, `student_id`, `subject_code`, `prelim_grade`, `midterm_grade`, `initial_grade`, `final_grade_1`, `final_grade_2`, `reenroll_1`, `reenroll_2`, `reenroll_3`, `reenroll_4`, `semester`, `year_level`, `academic_year`, `input_semester`, `input_academic_year`, `completion_1`, `completion_2`, `remarks`) VALUES
(1741, 63, '1', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1742, 63, '2', '87', '89', '87', '87.60', '', '', '', '', '', '', '', '', '', '', '', '', 'Passed'),
(1743, 63, '6', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1744, 63, '7', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1745, 63, '8', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1746, 63, '9', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1747, 63, '12', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1748, 63, '14', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1749, 63, '15', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1750, 63, '18', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1751, 63, '21', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1752, 63, '23', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1753, 63, '26', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1754, 63, '27', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1755, 63, '29', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1756, 63, '31', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1757, 63, '33', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1758, 63, '35', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1759, 63, '13', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1760, 63, '17', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1761, 63, '19', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1762, 63, '20', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1763, 63, '22', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1764, 63, '24', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1765, 63, '25', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1766, 63, '28', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1767, 63, '30', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1768, 63, '32', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1769, 63, '34', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1770, 63, '36', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1771, 63, '37', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1772, 63, '39', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1773, 63, '38', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1774, 63, '40', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1775, 63, '41', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1776, 63, '42', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1777, 63, '43', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1778, 63, '44', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1779, 63, '45', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1780, 63, '46', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1781, 63, '47', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1782, 63, '49', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1783, 63, '50', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1784, 63, '52', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1785, 63, '53', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1786, 63, '54', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1787, 63, '55', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1788, 63, '56', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1789, 63, '59', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1790, 63, '63', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1791, 63, '69', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1792, 63, '58', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1793, 63, '61', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1794, 63, '64', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1795, 63, '70', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1796, 65, '1', '10', '', '', '12', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1797, 65, '2', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1798, 65, '6', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1799, 65, '7', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1800, 65, '8', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1801, 65, '9', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1802, 65, '12', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1803, 65, '14', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1804, 65, '15', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1805, 65, '18', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1806, 65, '21', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1807, 65, '23', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1808, 65, '26', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1809, 65, '27', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1810, 65, '29', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1811, 65, '31', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1812, 65, '33', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1813, 65, '35', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1814, 65, '13', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1815, 65, '17', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1816, 65, '19', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1817, 65, '20', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1818, 65, '22', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1819, 65, '24', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1820, 65, '25', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1821, 65, '28', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1822, 65, '30', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1823, 65, '32', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1824, 65, '34', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1825, 65, '36', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1826, 65, '37', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1827, 65, '39', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1828, 65, '38', NULL, NULL, NULL, '', '', '', '', '', '', 'Summer', '', '2026-2027', '', '', '', '', ''),
(1829, 65, '40', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1830, 65, '41', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1831, 65, '42', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1832, 65, '43', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1833, 65, '44', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1834, 65, '45', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1835, 65, '46', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1836, 65, '47', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1837, 65, '49', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1838, 65, '50', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1839, 65, '52', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1840, 65, '53', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1841, 65, '54', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1842, 65, '55', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1843, 65, '56', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1844, 65, '59', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1845, 65, '63', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1846, 65, '69', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1847, 65, '58', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1848, 65, '61', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1849, 65, '64', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1850, 65, '70', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1851, 66, '1', NULL, NULL, NULL, '86', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1852, 66, '2', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1853, 66, '6', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1854, 66, '7', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1855, 66, '8', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1856, 66, '9', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1857, 66, '12', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1858, 66, '14', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1859, 66, '15', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1860, 66, '18', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1861, 66, '21', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1862, 66, '23', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1863, 66, '26', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1864, 66, '27', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1865, 66, '29', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1866, 66, '31', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1867, 66, '33', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1868, 66, '35', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1869, 66, '13', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1870, 66, '17', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1871, 66, '19', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1872, 66, '20', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1873, 66, '22', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1874, 66, '24', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1875, 66, '25', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1876, 66, '28', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1877, 66, '30', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1878, 66, '32', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1879, 66, '34', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1880, 66, '36', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1881, 66, '37', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1882, 66, '39', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1883, 66, '38', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1884, 66, '40', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1885, 66, '41', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1886, 66, '42', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1887, 66, '43', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1888, 66, '44', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1889, 66, '45', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1890, 66, '46', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1891, 66, '47', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1892, 66, '49', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1893, 66, '50', '72', '71', '74', '75', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1894, 66, '52', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1895, 66, '53', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1896, 66, '54', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1897, 66, '55', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1898, 66, '56', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1899, 66, '59', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1900, 66, '63', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1901, 66, '69', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1902, 66, '58', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1903, 66, '61', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1904, 66, '64', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1905, 66, '70', NULL, NULL, NULL, '', '', '', '', '', '', '', '', '', '', '', '', '', ''),
(1906, 67, '1', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1907, 67, '2', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1908, 67, '6', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1909, 67, '7', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1910, 67, '8', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1911, 67, '9', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1912, 67, '12', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1913, 67, '14', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1914, 67, '15', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1915, 67, '18', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1916, 67, '21', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1917, 67, '23', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1918, 67, '26', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1919, 67, '27', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1920, 67, '29', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1921, 67, '31', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1922, 67, '33', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1923, 67, '35', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1924, 67, '13', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1925, 67, '17', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1926, 67, '19', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1927, 67, '20', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1928, 67, '22', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1929, 67, '24', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1930, 67, '25', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1931, 67, '28', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1932, 67, '30', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1933, 67, '32', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1934, 67, '34', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1935, 67, '36', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1936, 67, '37', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1937, 67, '39', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1938, 67, '38', NULL, NULL, NULL, '', '', '', '', '', '', 'Summer', '', '2026-2027', '', '', '', '', ''),
(1939, 67, '40', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1940, 67, '41', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1941, 67, '42', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1942, 67, '43', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1943, 67, '44', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1944, 67, '45', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1945, 67, '46', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1946, 67, '47', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1947, 67, '49', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1948, 67, '50', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1949, 67, '52', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1950, 67, '53', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1951, 67, '54', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1952, 67, '55', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(1953, 67, '56', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1954, 67, '59', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1955, 67, '63', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1956, 67, '69', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(1957, 67, '58', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1958, 67, '61', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1959, 67, '64', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1960, 67, '70', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(1961, 68, '48', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1962, 68, '51', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1963, 68, '57', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1964, 68, '62', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1965, 68, '65', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1966, 68, '72', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1967, 68, '74', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1968, 68, '75', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(1969, 68, '66', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1970, 68, '67', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1971, 68, '68', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1972, 68, '71', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1973, 68, '73', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1974, 68, '76', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1975, 68, '79', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1976, 68, '96', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1977, 68, '122', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(1978, 68, '77', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1979, 68, '83', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1980, 68, '88', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1981, 68, '91', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1982, 68, '97', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1983, 68, '99', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1984, 68, '101', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1985, 68, '103', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(1986, 68, '78', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1987, 68, '81', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1988, 68, '85', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1989, 68, '89', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1990, 68, '92', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1991, 68, '95', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(1992, 68, '80', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1993, 68, '82', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1994, 68, '84', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1995, 68, '86', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1996, 68, '87', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1997, 68, '90', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1998, 68, '93', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(1999, 68, '94', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2000, 68, '110', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2001, 68, '123', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2002, 68, '98', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2003, 68, '105', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2004, 68, '108', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2005, 68, '113', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2006, 68, '116', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2007, 68, '118', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2008, 68, '120', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2009, 68, '121', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2010, 68, '100', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2011, 68, '102', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2012, 68, '104', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2013, 68, '109', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2014, 68, '111', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2015, 68, '115', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2016, 68, '117', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2017, 68, '119', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2018, 68, '107', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2019, 68, '112', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2020, 68, '114', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2021, 69, '48', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2022, 69, '51', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2023, 69, '57', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2024, 69, '62', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2025, 69, '65', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2026, 69, '72', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2027, 69, '74', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2028, 69, '75', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2029, 69, '66', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2030, 69, '67', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2031, 69, '68', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2032, 69, '71', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2033, 69, '73', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2034, 69, '76', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2035, 69, '79', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2036, 69, '96', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2037, 69, '122', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2038, 69, '77', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2039, 69, '83', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2040, 69, '88', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2041, 69, '91', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2042, 69, '97', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2043, 69, '99', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2044, 69, '101', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2045, 69, '103', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2046, 69, '78', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2047, 69, '81', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2048, 69, '85', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2049, 69, '89', '', '', '', '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2050, 69, '92', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2051, 69, '95', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2052, 69, '80', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2053, 69, '82', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2054, 69, '84', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2055, 69, '86', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2056, 69, '87', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2057, 69, '90', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2058, 69, '93', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2059, 69, '94', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2060, 69, '110', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2061, 69, '123', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2062, 69, '98', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2063, 69, '105', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2064, 69, '108', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2065, 69, '113', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2066, 69, '116', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2067, 69, '118', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2068, 69, '120', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2069, 69, '121', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2070, 69, '100', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2071, 69, '102', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2072, 69, '104', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2073, 69, '109', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2074, 69, '111', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2075, 69, '115', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2076, 69, '117', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2077, 69, '119', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2078, 69, '107', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2079, 69, '112', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2080, 69, '114', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2081, 70, '48', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2082, 70, '51', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2083, 70, '57', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2084, 70, '62', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2085, 70, '65', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2086, 70, '72', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2087, 70, '74', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2088, 70, '75', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2089, 70, '66', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2090, 70, '67', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2091, 70, '68', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2092, 70, '71', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2093, 70, '73', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2094, 70, '76', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2095, 70, '79', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2096, 70, '96', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2097, 70, '122', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2098, 70, '77', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2099, 70, '83', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2100, 70, '88', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2101, 70, '91', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2102, 70, '97', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2103, 70, '99', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2104, 70, '101', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2105, 70, '103', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2106, 70, '78', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2107, 70, '81', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2108, 70, '85', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2109, 70, '89', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2110, 70, '92', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2111, 70, '95', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2112, 70, '80', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2113, 70, '82', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2114, 70, '84', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2115, 70, '86', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2116, 70, '87', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2117, 70, '90', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2118, 70, '93', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2119, 70, '94', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2120, 70, '110', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2121, 70, '123', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2122, 70, '98', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2123, 70, '105', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2124, 70, '108', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2125, 70, '113', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2126, 70, '116', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2127, 70, '118', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2128, 70, '120', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2129, 70, '121', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2130, 70, '100', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2131, 70, '102', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2132, 70, '104', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2133, 70, '109', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2134, 70, '111', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2135, 70, '115', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2136, 70, '117', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2137, 70, '119', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2138, 70, '107', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2139, 70, '112', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2140, 70, '114', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2141, 71, '48', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2142, 71, '51', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2143, 71, '57', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2144, 71, '62', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2145, 71, '65', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2146, 71, '72', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2147, 71, '74', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2148, 71, '75', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2149, 71, '66', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2150, 71, '67', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2151, 71, '68', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2152, 71, '71', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2153, 71, '73', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2154, 71, '76', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2155, 71, '79', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2156, 71, '96', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2157, 71, '122', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2158, 71, '77', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2159, 71, '83', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2160, 71, '88', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2161, 71, '91', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2162, 71, '97', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2163, 71, '99', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2164, 71, '101', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2165, 71, '103', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2166, 71, '78', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2167, 71, '81', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2168, 71, '85', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2169, 71, '89', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2170, 71, '92', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2171, 71, '95', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2172, 71, '80', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2173, 71, '82', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2174, 71, '84', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2175, 71, '86', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2176, 71, '87', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2177, 71, '90', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2178, 71, '93', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2179, 71, '94', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2180, 71, '110', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2181, 71, '123', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2182, 71, '98', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2183, 71, '105', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2184, 71, '108', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2185, 71, '113', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2186, 71, '116', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2187, 71, '118', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2188, 71, '120', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2189, 71, '121', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2190, 71, '100', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2191, 71, '102', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2192, 71, '104', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2193, 71, '109', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2194, 71, '111', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2195, 71, '115', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2196, 71, '117', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2197, 71, '119', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2198, 71, '107', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2199, 71, '112', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2200, 71, '114', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', '');
INSERT INTO `subjects_history` (`id`, `student_id`, `subject_code`, `prelim_grade`, `midterm_grade`, `initial_grade`, `final_grade_1`, `final_grade_2`, `reenroll_1`, `reenroll_2`, `reenroll_3`, `reenroll_4`, `semester`, `year_level`, `academic_year`, `input_semester`, `input_academic_year`, `completion_1`, `completion_2`, `remarks`) VALUES
(2344, 75, '126', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2345, 75, '127', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2346, 75, '128', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2347, 75, '130', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2348, 75, '131', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2349, 75, '133', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2350, 75, '135', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2351, 75, '137', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2352, 75, '129', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2353, 75, '132', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2354, 75, '134', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2355, 75, '140', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2356, 75, '142', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2357, 75, '143', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2358, 75, '145', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2359, 75, '136', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2360, 75, '139', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2361, 75, '144', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2362, 75, '147', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2363, 75, '149', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2364, 75, '150', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2365, 75, '153', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2366, 75, '138', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2367, 75, '141', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2368, 75, '146', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2369, 75, '148', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2370, 75, '151', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2371, 75, '152', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2372, 75, '174', NULL, NULL, NULL, '', '', '', '', '', '', 'Summer', '', '2026-2027', '', '', '', '', ''),
(2373, 75, '155', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2374, 75, '158', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2375, 75, '161', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2376, 75, '165', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2377, 75, '169', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2378, 75, '172', '', '', '', '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2379, 75, '173', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2380, 75, '157', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2381, 75, '159', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2382, 75, '162', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2383, 75, '166', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2384, 75, '167', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2385, 75, '170', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2386, 75, '171', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2387, 75, '156', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2388, 75, '160', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2389, 75, '163', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2390, 75, '164', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2391, 75, '168', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2392, 75, '175', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2393, 76, '126', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2394, 76, '127', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2395, 76, '128', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2396, 76, '130', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2397, 76, '131', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2398, 76, '133', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2399, 76, '135', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2400, 76, '137', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2401, 76, '129', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2402, 76, '132', '85', '89', '87', '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2403, 76, '134', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2404, 76, '140', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2405, 76, '142', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2406, 76, '143', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2407, 76, '145', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2408, 76, '136', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2409, 76, '139', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2410, 76, '144', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2411, 76, '147', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2412, 76, '149', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2413, 76, '150', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2414, 76, '153', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2415, 76, '138', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2416, 76, '141', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2417, 76, '146', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2418, 76, '148', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2419, 76, '151', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2420, 76, '152', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2421, 76, '174', NULL, NULL, NULL, '', '', '', '', '', '', 'Summer', '', '2026-2027', '', '', '', '', ''),
(2422, 76, '155', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2423, 76, '158', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2424, 76, '161', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2425, 76, '165', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2426, 76, '169', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2427, 76, '172', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2428, 76, '173', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2429, 76, '157', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2430, 76, '159', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2431, 76, '162', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2432, 76, '166', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2433, 76, '167', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2434, 76, '170', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2435, 76, '171', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2436, 76, '156', '', '', '', '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2437, 76, '160', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2438, 76, '163', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2439, 76, '164', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2440, 76, '168', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2441, 76, '175', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2442, 77, '126', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2443, 77, '127', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2444, 77, '128', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2445, 77, '130', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2446, 77, '131', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2447, 77, '133', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2448, 77, '135', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2449, 77, '137', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2450, 77, '129', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2451, 77, '132', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2452, 77, '134', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2453, 77, '140', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2454, 77, '142', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2455, 77, '143', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2456, 77, '145', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2457, 77, '136', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2458, 77, '139', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2459, 77, '144', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2460, 77, '147', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2461, 77, '149', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2462, 77, '150', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2463, 77, '153', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2464, 77, '138', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2465, 77, '141', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2466, 77, '146', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2467, 77, '148', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2468, 77, '151', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2469, 77, '152', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2470, 77, '174', NULL, NULL, NULL, '', '', '', '', '', '', 'Summer', '', '2026-2027', '', '', '', '', ''),
(2471, 77, '155', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2472, 77, '158', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2473, 77, '161', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2474, 77, '165', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2475, 77, '169', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2476, 77, '172', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2477, 77, '173', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2478, 77, '157', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2479, 77, '159', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2480, 77, '162', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2481, 77, '166', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2482, 77, '167', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2483, 77, '170', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2484, 77, '171', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2485, 77, '156', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2486, 77, '160', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2487, 77, '163', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2488, 77, '164', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2489, 77, '168', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2490, 77, '175', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2491, 78, '126', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2492, 78, '127', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2493, 78, '128', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2494, 78, '130', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2495, 78, '131', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2496, 78, '133', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2497, 78, '135', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2498, 78, '137', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2499, 78, '129', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2500, 78, '132', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2501, 78, '134', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2502, 78, '140', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2503, 78, '142', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2504, 78, '143', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2505, 78, '145', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2506, 78, '136', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2507, 78, '139', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2508, 78, '144', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2509, 78, '147', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2510, 78, '149', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2511, 78, '150', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2512, 78, '153', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2513, 78, '138', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2514, 78, '141', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2515, 78, '146', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2516, 78, '148', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2517, 78, '151', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2518, 78, '152', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2519, 78, '174', NULL, NULL, NULL, '', '', '', '', '', '', 'Summer', '', '2026-2027', '', '', '', '', ''),
(2520, 78, '155', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2521, 78, '158', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2522, 78, '161', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2523, 78, '165', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2524, 78, '169', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2525, 78, '172', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2526, 78, '173', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2527, 78, '157', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2528, 78, '159', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2529, 78, '162', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2530, 78, '166', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2531, 78, '167', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2532, 78, '170', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2533, 78, '171', '89', '89', '89', '89', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2534, 78, '156', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2535, 78, '160', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2536, 78, '163', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2537, 78, '164', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2538, 78, '168', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2539, 78, '175', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2540, 79, '126', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2541, 79, '127', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2542, 79, '128', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2543, 79, '130', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2544, 79, '131', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2545, 79, '133', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2546, 79, '135', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2547, 79, '137', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2548, 79, '129', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2549, 79, '132', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2550, 79, '134', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2551, 79, '140', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2552, 79, '142', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2553, 79, '143', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2554, 79, '145', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2555, 79, '136', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2556, 79, '139', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2557, 79, '144', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2558, 79, '147', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2559, 79, '149', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2560, 79, '150', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2561, 79, '153', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2562, 79, '138', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2563, 79, '141', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2564, 79, '146', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2565, 79, '148', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2566, 79, '151', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2567, 79, '152', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2568, 79, '174', NULL, NULL, NULL, '', '', '', '', '', '', 'Summer', '', '2026-2027', '', '', '', '', ''),
(2569, 79, '155', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2570, 79, '158', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2571, 79, '161', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2572, 79, '165', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2573, 79, '169', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2574, 79, '172', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2575, 79, '173', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2576, 79, '157', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2577, 79, '159', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2578, 79, '162', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2579, 79, '166', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2580, 79, '167', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2581, 79, '170', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2582, 79, '171', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2583, 79, '156', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2584, 79, '160', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2585, 79, '163', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2586, 79, '164', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2587, 79, '168', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2588, 79, '175', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2589, 80, '48', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2590, 80, '51', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2591, 80, '57', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2592, 80, '62', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2593, 80, '65', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2594, 80, '72', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2595, 80, '74', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2596, 80, '75', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2597, 80, '66', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2598, 80, '67', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2599, 80, '68', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2600, 80, '71', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2601, 80, '73', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2602, 80, '76', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2603, 80, '79', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2604, 80, '96', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2605, 80, '122', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2606, 80, '77', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2607, 80, '83', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2608, 80, '88', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2609, 80, '91', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2610, 80, '97', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2611, 80, '99', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2612, 80, '101', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2613, 80, '103', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2614, 80, '78', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2615, 80, '81', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2616, 80, '85', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2617, 80, '89', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2618, 80, '92', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2619, 80, '95', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2620, 80, '80', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2621, 80, '82', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2622, 80, '84', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2623, 80, '86', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2624, 80, '87', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2625, 80, '90', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2626, 80, '93', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2627, 80, '94', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2628, 80, '110', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2629, 80, '123', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2630, 80, '98', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2631, 80, '105', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2632, 80, '108', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2633, 80, '113', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2634, 80, '116', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2635, 80, '118', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2636, 80, '120', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2637, 80, '121', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2638, 80, '100', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2639, 80, '102', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2640, 80, '104', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2641, 80, '109', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2642, 80, '111', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2643, 80, '115', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2644, 80, '117', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2645, 80, '119', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2646, 80, '107', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2647, 80, '112', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2648, 80, '114', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2649, 81, '48', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2650, 81, '51', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2651, 81, '57', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2652, 81, '62', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2653, 81, '65', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2654, 81, '72', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2655, 81, '74', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2656, 81, '75', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2657, 81, '66', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2658, 81, '67', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2659, 81, '68', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2660, 81, '71', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2661, 81, '73', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2662, 81, '76', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2663, 81, '79', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2664, 81, '96', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2665, 81, '122', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2666, 81, '77', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2667, 81, '83', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2668, 81, '88', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2669, 81, '91', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2670, 81, '97', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2671, 81, '99', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2672, 81, '101', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2673, 81, '103', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2674, 81, '78', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2675, 81, '81', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2676, 81, '85', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2677, 81, '89', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2678, 81, '92', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2679, 81, '95', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2680, 81, '80', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2681, 81, '82', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2682, 81, '84', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2683, 81, '86', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2684, 81, '87', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2685, 81, '90', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2686, 81, '93', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2687, 81, '94', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2688, 81, '110', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2689, 81, '123', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2690, 81, '98', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2691, 81, '105', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2692, 81, '108', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2693, 81, '113', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2694, 81, '116', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2695, 81, '118', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2696, 81, '120', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2697, 81, '121', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2698, 81, '100', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2699, 81, '102', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2700, 81, '104', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2701, 81, '109', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2702, 81, '111', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2703, 81, '115', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2704, 81, '117', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2705, 81, '119', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2706, 81, '107', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2707, 81, '112', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2708, 81, '114', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2709, 82, '48', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2710, 82, '51', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2711, 82, '57', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2712, 82, '62', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2713, 82, '65', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2714, 82, '72', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2715, 82, '74', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2716, 82, '75', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2025-2026', '', '', '', '', ''),
(2717, 82, '66', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2718, 82, '67', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2719, 82, '68', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2720, 82, '71', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2721, 82, '73', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2722, 82, '76', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2723, 82, '79', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2724, 82, '96', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2725, 82, '122', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2025-2026', '', '', '', '', ''),
(2726, 82, '77', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2727, 82, '83', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2728, 82, '88', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2729, 82, '91', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2730, 82, '97', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2731, 82, '99', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2732, 82, '101', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2733, 82, '103', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2026-2027', '', '', '', '', ''),
(2734, 82, '78', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2735, 82, '81', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2736, 82, '85', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2737, 82, '89', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2738, 82, '92', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2739, 82, '95', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2026-2027', '', '', '', '', ''),
(2740, 82, '80', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2741, 82, '82', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2742, 82, '84', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2743, 82, '86', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2744, 82, '87', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2745, 82, '90', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2746, 82, '93', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2747, 82, '94', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2748, 82, '110', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2749, 82, '123', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2027-2028', '', '', '', '', ''),
(2750, 82, '98', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2751, 82, '105', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2752, 82, '108', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2753, 82, '113', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2754, 82, '116', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2755, 82, '118', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2756, 82, '120', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2757, 82, '121', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2027-2028', '', '', '', '', ''),
(2758, 82, '100', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2759, 82, '102', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2760, 82, '104', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2761, 82, '109', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2762, 82, '111', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2763, 82, '115', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2764, 82, '117', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2765, 82, '119', NULL, NULL, NULL, '', '', '', '', '', '', 'First Semester', '', '2028-2029', '', '', '', '', ''),
(2766, 82, '107', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2767, 82, '112', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', ''),
(2768, 82, '114', NULL, NULL, NULL, '', '', '', '', '', '', 'Second Semester', '', '2028-2029', '', '', '', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `subject_for_report`
--

CREATE TABLE `subject_for_report` (
  `id` int(255) NOT NULL,
  `student_id` int(255) NOT NULL,
  `subject_code` int(255) NOT NULL,
  `semester` text NOT NULL,
  `year_level` text NOT NULL,
  `academic_year` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `subject_for_report`
--

INSERT INTO `subject_for_report` (`id`, `student_id`, `subject_code`, `semester`, `year_level`, `academic_year`) VALUES
(37, 63, 1, 'First Semester', '1st Year', ''),
(38, 67, 1, 'First Semester', '1st Year', ''),
(39, 63, 2, 'First Semester', '4th Year', ''),
(40, 63, 6, 'First Semester', '4th Year', ''),
(41, 63, 7, 'First Semester', '2nd Year', '');

-- --------------------------------------------------------

--
-- Table structure for table `subject_list`
--

CREATE TABLE `subject_list` (
  `id` int(32) NOT NULL,
  `code` text NOT NULL,
  `title` text DEFAULT NULL,
  `unit` int(32) NOT NULL,
  `prerequisite` text DEFAULT NULL,
  `course_id` int(32) NOT NULL,
  `year_level` text NOT NULL,
  `semester` text DEFAULT NULL,
  `status` int(10) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `subject_list`
--

INSERT INTO `subject_list` (`id`, `code`, `title`, `unit`, `prerequisite`, `course_id`, `year_level`, `semester`, `status`) VALUES
(1, 'Comp 1', 'Introduction to Computing', 3, 'None', 11, '1st Year', 'First Semester', 1),
(2, 'CP 1', 'Computer Programming 1 (Fundamentals of Programming)', 3, 'None', 11, '1st Year', 'First Semester', 1),
(6, 'DS 1', 'Discrete Structures 1', 3, 'None', 11, '1st Year', 'First Semester', 1),
(7, 'Comm 1', 'Purposive Communication', 3, 'None', 11, '1st Year', 'First Semester', 1),
(8, 'Math 1', 'Mathematics in the Modern World', 3, 'None', 11, '1st Year', 'First Semester', 1),
(9, 'Filipino 1', 'Kontekswalisadong Komunikasyon sa Filipino', 3, 'None', 11, '1st Year', 'First Semester', 1),
(10, 'PE 1', 'Physical Fitness and Wellness', 2, 'None', 11, '1st Year', 'First Semester', 0),
(11, 'CP 2', 'Computer Programming 2', 3, 'CP 1', 11, '1st Year', 'Second Semester', 0),
(12, 'NSTP 1', 'Civic Welfare Training Service 1', 3, 'None', 11, '1st Year', 'First Semester', 1),
(13, 'OOP', 'Objective Oriented Programming', 3, 'CP 2', 11, '2nd Year', 'First Semester', 1),
(14, 'Gen Elect 1', 'Living in the IT Era', 3, 'None', 11, '1st Year', 'First Semester', 1),
(15, 'PATHFit 1', 'Physical Activities Towards Health and Fitness 1: Movement Competency Training', 2, 'None', 11, '1st Year', 'First Semester', 1),
(17, 'PATHFit 3', 'Physical activities Towards Health and Fitness 3: Martial Arts', 2, 'None', 11, '2nd Year', 'First Semester', 1),
(18, 'CP 2', 'Computer Programming 2 (Intermediate Programming)', 3, 'CP 1', 11, '1st Year', 'Second Semester', 1),
(19, 'Gen Elect 3', 'Gender and Society', 3, 'None', 11, '2nd Year', 'First Semester', 1),
(20, 'DLD', 'Digital Logic Design', 3, 'DS 2', 11, '2nd Year', 'First Semester', 1),
(21, 'AR', 'Architecture and Organization', 3, 'CP 1', 11, '1st Year', 'Second Semester', 1),
(22, 'Hum 1 ', 'Understanding the Self', 3, 'None', 11, '2nd Year', 'First Semester', 1),
(23, 'Web Dev', 'Web Development', 3, 'CP 1', 11, '1st Year', 'Second Semester', 1),
(24, 'DSA', 'Data Structures and Algorithms ', 3, 'CP 2', 11, '2nd Year', 'First Semester', 1),
(25, 'SE 1', 'Software Engineering 1', 3, 'IM', 11, '2nd Year', 'First Semester', 1),
(26, 'IM', 'Information Management', 3, 'CP 1', 11, '1st Year', 'Second Semester', 1),
(27, 'DS 2', 'Discrete Structures 2', 3, 'DS 1', 11, '1st Year', 'Second Semester', 1),
(28, 'OS ', 'Operating Systems', 3, 'None', 11, '2nd Year', 'Second Semester', 1),
(29, 'Soc Sci 1', 'The Contemporary World', 3, 'None', 11, '1st Year', 'Second Semester', 1),
(30, 'NC', 'Network and Communications', 3, 'None', 11, '2nd Year', 'Second Semester', 1),
(31, 'Gen Elect 2', 'Environmental Science', 3, 'None', 11, '1st Year', 'Second Semester', 1),
(32, 'ADET', 'Applications Development and Emerging Technologies', 3, 'None', 11, '2nd Year', 'Second Semester', 1),
(33, 'PATHFit 2', 'Physical Activities Toward Health and Fitness 2: Exercise-based Fitness Activities', 2, 'PATHFit 1', 11, '1st Year', 'Second Semester', 1),
(34, 'SE 2', 'Software Engineering 2', 3, 'None', 11, '2nd Year', 'Second Semester', 1),
(35, 'NSTP 2', 'Civic Welfare Training Service 2', 3, 'NSTP 1', 11, '1st Year', 'Second Semester', 1),
(36, 'CSS', 'Computer Systems Servicing ', 3, 'None', 11, '2nd Year', 'Second Semester', 1),
(37, 'Hum 2', 'Ethics', 3, 'None', 11, '2nd Year', 'Second Semester', 1),
(38, 'Practicum', 'On-The-Job Training (300 Hours)', 3, 'None', 11, '2nd Year', 'Summer', 1),
(39, 'PATHFit 4', 'Physical Activities Towards Health and Fitness 4: Group Exercise', 2, 'PATHFit 2', 11, '2nd Year', 'Second Semester', 1),
(40, 'PL', 'Programming Languages', 3, 'OOP', 11, '3rd Year', 'First Semester', 1),
(41, 'AC', 'Algorithm and Complexity', 3, 'DSA', 11, '3rd Year', 'First Semester', 1),
(42, 'SIPP', 'Social Issues and Professional Practice', 3, 'None', 11, '3rd Year', 'First Semester', 1),
(43, 'CS Elect 1', 'Graphics and Visual Computing', 3, 'ADET', 11, '3rd Year', 'First Semester', 1),
(44, 'Stat', 'Statistic and Probabilities', 3, 'Math 1', 11, '3rd Year', 'First Semester', 1),
(45, 'Hum 3', 'Readings in Philippine History', 3, 'None', 11, '3rd Year', 'First Semester', 1),
(46, 'Soc Sci 2', 'Science Technology and Society', 3, 'None', 11, '3rd Year', 'First Semester', 1),
(47, 'Game Dev', 'Game Development', 3, 'CS Elect 1', 11, '3rd Year', 'Second Semester', 1),
(48, 'Crim 1', 'Introduction to Criminology', 3, 'None', 13, '1st Year', 'First Semester', 1),
(49, 'CS Elect 2', 'System Fundamentals', 3, 'CS Elect 1', 11, '3rd Year', 'Second Semester', 1),
(50, 'MRC', 'Methods of Research in Computing', 3, 'None', 11, '3rd Year', 'Second Semester', 1),
(51, 'Comm 1', 'Purposive Communication', 3, 'None', 13, '1st Year', 'First Semester', 1),
(52, 'Math 2', 'Linear Algebra and Matrix Theory', 3, 'Math 1', 11, '3rd Year', 'Second Semester', 1),
(53, 'Hum 4', 'Art Appreciation', 3, 'None', 11, '3rd Year', 'Second Semester', 1),
(54, 'Gen Elect 4', 'The Entrepreneurial Mind', 3, 'None', 11, '3rd Year', 'Second Semester', 1),
(55, 'Rizal', 'The Life and Works of Rizal', 3, 'None', 11, '3rd Year', 'Second Semester', 1),
(56, 'Automata', 'Automata Theory and Formal Languages', 3, 'AC', 11, '4th Year', 'First Semester', 1),
(57, 'Math 1', 'Mathematics in the Modern World', 3, 'None', 13, '1st Year', 'First Semester', 1),
(58, 'IAS', 'Information Assurance and Security', 3, 'IM', 11, '4th Year', 'Second Semester', 1),
(59, 'CS Elect 3 ', 'Intelligent Systems', 3, 'CS Elect 2', 11, '4th Year', 'First Semester', 1),
(61, 'HCI', 'Human Computer Interaction', 3, 'CS Elect 3 ', 11, '4th Year', 'Second Semester', 1),
(62, 'Hum 1', 'Understanding the Self', 3, 'None', 13, '1st Year', 'First Semester', 1),
(63, 'CS Elect 4 ', 'Computanional Science', 3, 'CS Elect 2', 11, '4th Year', 'First Semester', 1),
(64, 'CS Elect 5', 'Parallel or Distributed Computing', 3, 'CS Elect 2', 11, '4th Year', 'Second Semester', 1),
(65, 'Soc Sci 1', 'The Contemporary World', 3, 'None', 13, '1st Year', 'First Semester', 1),
(66, 'CLJ1', 'Introduction to Phillipine Criminal Justice System', 3, 'None', 13, '1st Year', 'Second Semester', 1),
(67, 'Hum 2', 'Ethics', 3, 'None', 13, '1st Year', 'Second Semester', 1),
(68, 'Gen Elect 2 ', 'Environmental Science', 3, 'None', 13, '1st Year', 'Second Semester', 1),
(69, 'Thesis 1', 'Thesis Writing 1', 3, 'None', 11, '4th Year', 'First Semester', 1),
(70, 'Thesis 2', 'Thesis Writing 2', 3, 'Thesis 1', 11, '4th Year', 'Second Semester', 1),
(71, 'Gen Elect 3', 'Gender and Society', 3, 'None', 13, '1st Year', 'Second Semester', 1),
(72, 'Gen Elect 1', 'Living in the IT Era', 3, 'None', 13, '1st Year', 'First Semester', 1),
(73, 'PATHFit 2', 'Physical Activities Toward Health and Fitness 2 Exercise-based Fitness Activities', 2, 'PATHFit 1', 13, '1st Year', 'Second Semester', 1),
(74, 'PATHFit 1', 'Physical Activities Towards Health and Fitness 1: Movement Competency Training', 2, 'None', 13, '1st Year', 'First Semester', 1),
(75, 'NSTP 1', 'Civic Welfare Training', 3, 'None', 13, '1st Year', 'First Semester', 1),
(76, 'NSTP 2', 'Civic Welfare Training Service 2', 3, 'None', 13, '1st Year', 'Second Semester', 1),
(77, 'CDI 1', 'Fundamentals of Criminal Investigation and Intelligence', 4, 'None', 13, '2nd Year', 'First Semester', 1),
(78, 'CA 1', 'Institutional Corrections', 3, 'None', 13, '2nd Year', 'Second Semester', 1),
(79, 'Forensic 1', 'Forensic Photography ', 3, 'None', 13, '1st Year', 'Second Semester', 1),
(80, 'CLJ 2', 'Human Rights Education', 3, 'None', 13, '3rd Year', 'First Semester', 1),
(81, 'CDI 2 ', 'Specialized Crime Investigation 1 with Legal Medicine', 3, 'None', 13, '2nd Year', 'Second Semester', 1),
(82, 'CFLM 1', 'Character Formation 1 - Nationalism and Patriotism', 3, 'None', 13, '3rd Year', 'First Semester', 1),
(83, 'LEA 1', 'Law Enforcement Organization and Administration (Inter-Agency Approach)', 4, 'None', 13, '2nd Year', 'First Semester', 1),
(84, 'CDI 3', 'Specialized Crime Investigation 2 with Simulation on Interrogation and Interview', 3, 'CDI 1', 13, '3rd Year', 'First Semester', 1),
(85, 'Forensic 2', 'Personal Identification Techniques', 3, 'Forensic 1', 13, '2nd Year', 'Second Semester', 1),
(86, 'Forensic 3', 'Forensic Chemistry and Toxicology', 5, 'None', 13, '3rd Year', 'First Semester', 1),
(87, 'CLJ 3', 'Criminal Law (Book 1)', 3, 'None', 13, '3rd Year', 'First Semester', 1),
(88, 'LEA 2', 'Comparative Models in Policing', 3, 'LEA 1', 13, '2nd Year', 'First Semester', 1),
(89, 'Gen Chem', 'General Chemistry General Chemistry (Organic)', 3, 'None', 13, '2nd Year', 'Second Semester', 1),
(90, 'LEA 4', 'Law Enforcement Operations and Planning with Crime Mapping', 3, 'None', 13, '3rd Year', 'First Semester', 1),
(91, 'Crim 2', 'Theories of Crime Causation', 3, 'Crim 1', 13, '2nd Year', 'First Semester', 1),
(92, 'Crim 3', 'Human Behavior & Victimology', 3, 'Crim 1', 13, '2nd Year', 'Second Semester', 1),
(93, 'CDI 4', 'Traffic Management and Accident Investigation with Driving', 3, 'CDI 1', 13, '3rd Year', 'First Semester', 1),
(94, 'Crim 4', 'Professional Conduct and Ethical Standards', 3, 'None', 13, '3rd Year', 'First Semester', 1),
(95, 'LEA 3', 'Introduction to Industrial Security Concepts', 3, 'Forensic 1', 13, '2nd Year', 'Second Semester', 1),
(96, 'PATHFit 4', 'Physical Activities Towards Health and Fitness 4: Disarming Techniques', 2, 'PATHFit 3', 13, '1st Year', 'Second Semester', 1),
(97, 'Hum 4', 'Art Appreciation', 3, 'None', 13, '2nd Year', 'First Semester', 1),
(98, 'CFLM 2', 'Character formation 2 - Leadership, Decision Making, Management and Administration', 3, 'CFLM 1', 13, '3rd Year', 'Second Semester', 1),
(99, 'Soc Sci 2', 'Science Technology and Society', 3, 'None', 13, '2nd Year', 'First Semester', 1),
(100, 'CLJ 5', 'Evidence', 3, 'None', 13, '4th Year', 'First Semester', 1),
(101, 'Rizal', 'The Life and Works of Rizal', 3, 'None', 13, '2nd Year', 'First Semester', 1),
(102, 'Crim 6', 'Dispute Resolution and Crises/ Incidents Management', 3, 'None', 13, '4th Year', 'First Semester', 1),
(103, 'PATHFit 3', 'Physical Activities Towards Health and Fitness 3: Fundamental of Martial Arts', 2, 'PATHFit 2', 13, '2nd Year', 'First Semester', 1),
(104, 'Crim 7', 'Criminology Research 1 (Research Methods with Applied Statistics)', 3, 'None', 13, '4th Year', 'First Semester', 1),
(105, 'CA 2 ', 'Non-Institutional  Corrections', 3, 'None', 13, '3rd Year', 'Second Semester', 1),
(107, 'Crim 8', 'Criminology Research 2 (Thesis Writing and Presentation)', 3, 'Crim 7', 13, '4th Year', 'Second Semester', 1),
(108, 'CLJ 4', 'Criminal Law (Book 2)', 4, 'CLJ 3', 13, '3rd Year', 'Second Semester', 1),
(109, 'CDI 7', 'Vice and Drug Education and Control', 3, 'None', 13, '4th Year', 'First Semester', 1),
(110, 'Forensic 4', 'Questioned Documents Examination', 3, 'None', 13, '3rd Year', 'First Semester', 1),
(111, 'Forensic 6', 'Forensic Ballistics', 3, 'None', 13, '4th Year', 'First Semester', 1),
(112, 'Crim Review ', 'Criminal Review Program', 3, 'None', 13, '4th Year', 'Second Semester', 1),
(113, 'Crim 5 ', 'Juvenile Delinquency and Juvenile Justice System', 3, 'None', 13, '3rd Year', 'Second Semester', 1),
(114, 'Practicum ', 'Internship (On-the-Job Training)', 6, 'None', 13, '4th Year', 'Second Semester', 1),
(115, 'CLJ 6', 'Criminal Procedure and Court Testimony', 3, 'None', 13, '4th Year', 'First Semester', 1),
(116, 'Forensic 5', 'Lie Detection Techniques', 3, 'None', 13, '3rd Year', 'Second Semester', 1),
(117, 'CDI 9', 'Introduction to Cybercrime and Environmental Laws and Protection', 3, 'None', 13, '4th Year', 'First Semester', 1),
(118, 'CDI 5 ', 'Technical English 1 (Investigative Report Writing and Presentation)', 3, 'None', 13, '3rd Year', 'Second Semester', 1),
(119, 'CDI 8', 'Technical English 2 (Legal Forms)', 3, 'CDI 5 ', 13, '4th Year', 'First Semester', 1),
(120, 'CDI 6', 'Fire Protection and Arson Investigation', 3, 'CDI 1', 13, '3rd Year', 'Second Semester', 1),
(121, 'CA 3', 'Therapeutic Modalities', 2, 'None', 13, '3rd Year', 'Second Semester', 1),
(122, 'PATHFit 6', 'Physical Activities Towards Health and Fitness 6: Marksmanship and Combatshooting', 2, 'PATHFit 5', 13, '1st Year', 'Second Semester', 1),
(123, 'PATHFit 5', 'Physical Activities Towards Health and Fitness 5: First Aid and Water Survival', 2, 'PATHFit 4', 13, '3rd Year', 'First Semester', 1),
(126, 'THC 101', 'Macro Perspective of Tourism and Hospitality', 3, 'None', 14, '1st Year', 'First Semester', 1),
(127, 'HPC 101', 'Fundamentals in Lodging Operations', 3, 'None', 14, '1st Year', 'First Semester', 1),
(128, 'ABM 101', 'Applied Economics**', 3, 'None', 14, '1st Year', 'First Semester', 1),
(129, 'THC 102', 'Risk Management as Applied to Safety Security and Sanitation', 3, 'THC 101', 14, '1st Year', 'Second Semester', 1),
(130, 'Comm 1', 'Purposive Communication', 3, 'None', 14, '1st Year', 'First Semester', 1),
(131, 'Math 1', 'Mathematics in the Modern World', 3, 'None', 14, '1st Year', 'First Semester', 1),
(132, 'THC 103', 'Quality Service Management and Tourism and Hospitality', 3, 'THC 101', 14, '1st Year', 'Second Semester', 1),
(133, 'Gen Elect 1', 'Living in the IT Era', 3, 'None', 14, '1st Year', 'First Semester', 1),
(134, 'THC 104', 'Micro Perspective of Tourism and Hospitality ', 3, 'THC 101', 14, '1st Year', 'Second Semester', 1),
(135, 'PATHFit 1', 'Physical Activities Toward Health and Fitness 1: Movement Competency Training', 2, 'None', 14, '1st Year', 'First Semester', 1),
(136, 'THC 105', 'Philippine Culture and Tourism Geography', 3, 'THC 103', 14, '2nd Year', 'First Semester', 1),
(137, 'NSTP 1', 'Civic Welfare Training Service', 3, 'None', 14, '1st Year', 'First Semester', 1),
(138, 'THC 106', 'Legal Aspects in Tourism and Hospitalty', 3, 'THC 103', 14, '2nd Year', 'Second Semester', 1),
(139, 'HPC 102 ', 'Kitchen Essentials and Basic Food Production', 3, 'THC 102', 14, '2nd Year', 'First Semester', 1),
(140, 'Soc Sci 1', 'The Contemporary World', 3, 'None', 14, '1st Year', 'Second Semester', 1),
(141, 'HPC 104', 'Fundamentals in Food Service Operations', 3, 'HPC 102 ', 14, '2nd Year', 'Second Semester', 1),
(142, 'Gen Elect 2', 'Environmental Science', 3, 'None', 14, '1st Year', 'Second Semester', 1),
(143, 'PATHFit 2', 'Physical Activities Towards Health and Fitness2 Exercise-based Fitness Activities', 2, 'PATHFit 1', 14, '1st Year', 'Second Semester', 1),
(144, 'HPC 103', 'Applied Business Tools and Technologies', 3, 'HPC 101', 14, '2nd Year', 'First Semester', 1),
(145, 'NSTP 2', 'Civic Welfare Traning Service 2', 3, 'NSTP 1', 14, '1st Year', 'Second Semester', 1),
(146, 'Elect 2 ', 'Bread and Pastry', 3, 'HPC 102 ', 14, '2nd Year', 'Second Semester', 1),
(147, 'Elect 1 ', 'Fundamentals of Food Science and Technology', 3, 'THC 102', 14, '2nd Year', 'First Semester', 1),
(148, 'BME 101', 'Operation Managment', 3, 'THC 101', 14, '2nd Year', 'Second Semester', 1),
(149, 'Hum 1 ', 'Understanding Self', 3, 'None', 14, '2nd Year', 'First Semester', 1),
(150, 'Gen Elect 3 ', 'Gender and Society ', 3, 'None', 14, '2nd Year', 'First Semester', 1),
(151, 'Hum 2', 'Ethics', 3, 'None', 14, '2nd Year', 'Second Semester', 1),
(152, 'PATHFit 4', 'Physical Activities Toward Health and Fitness 4: Group Exercise', 2, 'PATHFit 2', 14, '2nd Year', 'Second Semester', 1),
(153, 'PATHFit 3', 'Physical Activities Towards Health and Fitness 3: Martial Arts', 2, 'PATHFit 2', 14, '2nd Year', 'First Semester', 1),
(155, 'HPC 105', 'Supply Chain Management in Hospitality Industry', 3, 'HPC 101', 14, '3rd Year', 'First Semester', 1),
(156, 'THC 110', 'Entrepreneurship in Tourism and Hospitality', 3, 'THC 109', 14, '4th Year', 'First Semester', 1),
(157, 'THC 108', 'Professional Development and Applied Ethics', 3, 'Hum 2', 14, '3rd Year', 'Second Semester', 1),
(158, 'THC 107', 'Multicultural Diversity in Workplace for the Tourism Professionals', 3, 'THC 105', 14, '3rd Year', 'First Semester', 1),
(159, 'THC 109', 'Tourism and Hospitality Marketing', 3, 'BME 102', 14, '3rd Year', 'Second Semester', 1),
(160, 'HPC 106', 'Introduction to Meeting, Incentives, Conferences and Event (MICE) Management', 3, 'Elect 4', 14, '4th Year', 'First Semester', 1),
(161, 'FL 1', 'Foreign Language 1', 3, 'None', 14, '3rd Year', 'First Semester', 1),
(162, 'FL 2', 'Foreign Language 2', 3, 'FL 1', 14, '3rd Year', 'Second Semester', 1),
(163, 'HPC 107', 'Ergonomics and Facilities Planning for the Hospitality Industry', 3, 'THC 106, Elect 4', 14, '4th Year', 'First Semester', 1),
(164, 'HPC 108 ', 'Research in Hospitality', 3, 'All HPC subjects', 14, '4th Year', 'First Semester', 1),
(165, 'BME 102', 'Strategic Management and Total Quality Management in Tourism and Hospitality Industry', 3, 'BME 101', 14, '3rd Year', 'First Semester', 1),
(166, 'Elect 4', 'Food and Beverage Service', 3, 'Elect 3, HPC 104', 14, '3rd Year', 'Second Semester', 1),
(167, 'HUM 4', 'Art Appreciation', 3, 'None', 14, '3rd Year', 'Second Semester', 1),
(168, 'Elect 5', 'Front Office Operation', 3, 'HPC 101', 14, '4th Year', 'First Semester', 1),
(169, 'Elect 3', 'Specify Cuisine', 3, 'Elect 1 ', 14, '3rd Year', 'First Semester', 1),
(170, 'Gen Elect 4', 'The Entrepreneurial Mind', 3, 'None', 14, '3rd Year', 'Second Semester', 1),
(171, 'Rizal ', 'The Life and Works of Rizal', 3, 'None', 14, '3rd Year', 'Second Semester', 1),
(172, 'Hum 3', 'Reading in Philippine History', 3, 'None', 14, '3rd Year', 'First Semester', 1),
(173, 'Soc Sci 2', 'Science, Technology and Scociety', 3, 'None', 14, '3rd Year', 'First Semester', 1),
(174, 'Practicum 1', 'Internship in Food Service Industry (200 Hours)', 2, 'All BME, THC and HPC subjects (2nd Year Standing))', 14, '2nd Year', 'Summer', 1),
(175, 'Practicum 2', 'Internship in Food Service Industry (400 Hours)', 0, 'All Course', 14, '4th Year', 'Second Semester', 1);

-- --------------------------------------------------------

--
-- Table structure for table `sub_course`
--

CREATE TABLE `sub_course` (
  `id` int(255) NOT NULL,
  `course_id` int(255) NOT NULL,
  `name` text NOT NULL,
  `description` text NOT NULL,
  `status` tinyint(10) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `system_info`
--

CREATE TABLE `system_info` (
  `id` int(30) NOT NULL,
  `meta_field` text NOT NULL,
  `meta_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `system_info`
--

INSERT INTO `system_info` (`id`, `meta_field`, `meta_value`) VALUES
(1, 'name', 'Registrar&apos;s Management Information System'),
(6, 'short_name', 'RMIS'),
(11, 'logo', 'uploads/logo-1.png'),
(13, 'user_avatar', 'uploads/user_avatar.jpg'),
(14, 'cover', 'uploads/cover-1730610415.png');

-- --------------------------------------------------------

--
-- Table structure for table `transfer_history`
--

CREATE TABLE `transfer_history` (
  `id` int(255) NOT NULL,
  `student_id` int(255) NOT NULL,
  `previous_school` text NOT NULL,
  `previous_course` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(50) NOT NULL,
  `firstname` varchar(250) NOT NULL,
  `middlename` text DEFAULT NULL,
  `lastname` varchar(250) NOT NULL,
  `username` text NOT NULL,
  `password` text NOT NULL,
  `avatar` text DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `type` tinyint(1) NOT NULL DEFAULT 0,
  `status` int(1) NOT NULL DEFAULT 1 COMMENT '0=not verified, 1 = verified',
  `date_added` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `firstname`, `middlename`, `lastname`, `username`, `password`, `avatar`, `last_login`, `type`, `status`, `date_added`, `date_updated`) VALUES
(1, 'Jezibel', 'Apilado', 'Mendoza', 'registrar', '5a0455c7557558735b1b6e12393d84a0', 'uploads/avatar-8.png?v=1639468007', NULL, 1, 1, '2021-01-20 14:02:37', '2025-02-12 21:24:05'),
(8, 'Alma', 'Andaya', 'Acosta', 'enrollment', '205addc04920242158067ba7a1e322c3', 'uploads/avatar-8.png?v=1643185259', NULL, 2, 1, '2022-01-26 16:20:59', '2025-01-09 11:34:50'),
(9, 'Allyssa', 'Corpuz', 'Tarinay', 'evaluator', '7c9d418c92687438a8e3f7e8fc5eca0d', NULL, NULL, 3, 1, '2024-09-17 19:18:00', '2025-03-10 12:24:25'),
(11, 'Merry Joy', '', 'Tamundong', 'cshead', '45442b6c33147e245d2028511169558d', NULL, NULL, 4, 1, '2024-10-01 21:04:55', '2025-02-19 12:02:11'),
(12, 'Joshua', '', 'Delmendo', 'csadviser', '78dac21b3c9df2f8cb0f6ba9fa940a6e', NULL, NULL, 4, 1, '2024-10-01 21:12:20', '2025-02-19 12:02:05'),
(14, 'faculty', '', 'null', 'facultyhm', '85b954cf9565b9c54add85f09281a50b', NULL, NULL, 4, 1, '2025-01-09 11:34:47', '2025-03-11 15:11:55'),
(15, 'faculty1', '', 'n', 'faculty1', '85b954cf9565b9c54add85f09281a50b', NULL, NULL, 4, 1, '2025-03-11 14:39:17', NULL),
(16, 'Faculty2', 'q', 'q', 'facultycrim', '85b954cf9565b9c54add85f09281a50b', NULL, NULL, 4, 1, '2025-03-11 15:10:54', '2025-03-11 15:12:07'),
(17, 'Facultycs', 'q', 'q', 'facultycs', '85b954cf9565b9c54add85f09281a50b', NULL, NULL, 4, 1, '2025-03-11 15:11:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `year_level`
--

CREATE TABLE `year_level` (
  `id` int(30) NOT NULL,
  `year` text NOT NULL,
  `alt` varchar(100) DEFAULT NULL,
  `delete_flag` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `year_level`
--

INSERT INTO `year_level` (`id`, `year`, `alt`, `delete_flag`) VALUES
(1, '1st Year', '1', 0),
(2, '2nd Year', '2', 0),
(3, '3rd Year', '3', 0),
(4, '4th Year', '4', 0);

-- --------------------------------------------------------

--
-- Table structure for table `student_progression`
--

CREATE TABLE `student_progression` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `student_id` int(32) NOT NULL,
  `academic_year` varchar(255) NOT NULL,
  `semester` varchar(255) NOT NULL DEFAULT 'First Semester',
  `course` varchar(255) DEFAULT NULL,
  `from_year_level` varchar(100) DEFAULT NULL,
  `to_year_level` varchar(100) DEFAULT NULL,
  `eligibility` enum('eligible','not_eligible','already_processed','excluded','final_year') NOT NULL DEFAULT 'not_eligible',
  `reasons` text DEFAULT NULL,
  `failed_subjects` text DEFAULT NULL,
  `prereq_violations` text DEFAULT NULL,
  `processed` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = promotion actually applied',
  `date_processed` datetime DEFAULT NULL,
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_progression` (`student_id`,`academic_year`),
  KEY `idx_prog_acad_year` (`academic_year`,`eligibility`,`processed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_history`
--
ALTER TABLE `academic_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `acad_info`
--
ALTER TABLE `acad_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `course_list`
--
ALTER TABLE `course_list`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `credited_units`
--
ALTER TABLE `credited_units`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `department_list`
--
ALTER TABLE `department_list`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `faculty_subject`
--
ALTER TABLE `faculty_subject`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `grade_level`
--
ALTER TABLE `grade_level`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `school_info`
--
ALTER TABLE `school_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `section_list`
--
ALTER TABLE `section_list`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `semester`
--
ALTER TABLE `semester`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_list`
--
ALTER TABLE `student_list`
  ADD PRIMARY KEY (`id`),
  ADD KEY `section_id` (`section_id`);

--
--
-- Indexes for table `student_subject_history`
--
ALTER TABLE `student_subject_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_subject_history_ibfk_1` (`student_id`);

--
-- Indexes for table `subjects_history`
--
ALTER TABLE `subjects_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subjects_history_ibfk_1` (`student_id`);

--
-- Indexes for table `subject_for_report`
--
ALTER TABLE `subject_for_report`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subject_for_report_ibfk_1` (`student_id`);

--
-- Indexes for table `subject_list`
--
ALTER TABLE `subject_list`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sub_course`
--
ALTER TABLE `sub_course`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `system_info`
--
ALTER TABLE `system_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transfer_history`
--
ALTER TABLE `transfer_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `year_level`
--
ALTER TABLE `year_level`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_history`
--
ALTER TABLE `academic_history`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `acad_info`
--
ALTER TABLE `acad_info`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `course_list`
--
ALTER TABLE `course_list`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `credited_units`
--
ALTER TABLE `credited_units`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `department_list`
--
ALTER TABLE `department_list`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `faculty_subject`
--
ALTER TABLE `faculty_subject`
  MODIFY `id` int(32) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `grade_level`
--
ALTER TABLE `grade_level`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `school_info`
--
ALTER TABLE `school_info`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `section_list`
--
ALTER TABLE `section_list`
  MODIFY `id` int(32) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `semester`
--
ALTER TABLE `semester`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `student_list`
--
ALTER TABLE `student_list`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=83;

--
-- AUTO_INCREMENT for table `student_progression`
--
ALTER TABLE `student_progression`
  MODIFY `id` int(32) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `student_subject_history`
--
ALTER TABLE `student_subject_history`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `subjects_history`
--
ALTER TABLE `subjects_history`
  MODIFY `id` int(32) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2769;

--
-- AUTO_INCREMENT for table `subject_for_report`
--
ALTER TABLE `subject_for_report`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `subject_list`
--
ALTER TABLE `subject_list`
  MODIFY `id` int(32) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=176;

--
-- AUTO_INCREMENT for table `sub_course`
--
ALTER TABLE `sub_course`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `system_info`
--
ALTER TABLE `system_info`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `transfer_history`
--
ALTER TABLE `transfer_history`
  MODIFY `id` int(255) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(50) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `year_level`
--
ALTER TABLE `year_level`
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_history`
--
ALTER TABLE `academic_history`
  ADD CONSTRAINT `academic_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_list`
--
ALTER TABLE `student_list`
  ADD CONSTRAINT `student_list_ibfk_1` FOREIGN KEY (`section_id`) REFERENCES `section_list` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `student_progression`
--
ALTER TABLE `student_progression`
  ADD CONSTRAINT `student_progression_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `student_subject_history`
--
ALTER TABLE `student_subject_history`
  ADD CONSTRAINT `student_subject_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subjects_history`
--
ALTER TABLE `subjects_history`
  ADD CONSTRAINT `subjects_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `subject_for_report`
--
ALTER TABLE `subject_for_report`
  ADD CONSTRAINT `subject_for_report_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE;

-- Enrollment workflow tables (new installations)
CREATE TABLE IF NOT EXISTS `enrollment_requests` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `student_id` int(32) NOT NULL,
  `student_type` enum('regular','transferee') NOT NULL DEFAULT 'regular',
  `academic_year` varchar(255) NOT NULL, `semester` varchar(255) NOT NULL,
  `total_units` decimal(5,2) NOT NULL DEFAULT 0,
  `status` enum('Draft','Submitted','Under Review','Pending Review','Pending Evaluation','Evaluation in Progress','Evaluated','Forwarded to Enrollment Coordinator','Pending Approval','Returned to Evaluator','Approved','Rejected') NOT NULL DEFAULT 'Pending Review',
  `enrollment_source` varchar(255) DEFAULT NULL, `remarks` text DEFAULT NULL,
  `reviewed_by` int(32) DEFAULT NULL, `date_reviewed` datetime DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(), `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`), KEY `idx_student_status` (`student_id`,`status`), KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `enrollment_request_subjects` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `request_id` int(32) NOT NULL, `subject_code` int(32) NOT NULL,
  `selection_stage` enum('evaluation','approval') NOT NULL DEFAULT 'approval',
  `selection_status` enum('eligible','confirmed','removed') NOT NULL DEFAULT 'eligible', `selected_by` int(32) DEFAULT NULL,
  `academic_year` varchar(255) DEFAULT NULL, `semester` varchar(255) DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(), `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`), UNIQUE KEY `uq_request_subject_stage` (`request_id`,`subject_code`,`selection_stage`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `enrollment_evaluation_events` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `request_id` int(32) NOT NULL, `event_type` varchar(80) NOT NULL,
  `from_status` varchar(80) DEFAULT NULL, `to_status` varchar(80) NOT NULL, `remarks` text DEFAULT NULL,
  `actor_id` int(32) NOT NULL, `date_created` datetime NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (`id`), KEY `idx_request_date` (`request_id`,`date_created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `enrollment_evaluation_subjects` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `event_id` int(32) NOT NULL, `subject_id` int(32) NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(), PRIMARY KEY (`id`),
  UNIQUE KEY `uq_evaluation_event_subject` (`event_id`,`subject_id`), KEY `idx_evaluation_snapshot_subject` (`subject_id`),
  CONSTRAINT `enrollment_evaluation_subjects_event_fk` FOREIGN KEY (`event_id`) REFERENCES `enrollment_evaluation_events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollment_evaluation_subjects_subject_fk` FOREIGN KEY (`subject_id`) REFERENCES `subject_list` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Registrar modules (extends existing ERMIS tables; keeps role IDs unchanged)
CREATE TABLE IF NOT EXISTS `user_actions` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `user_id` int(32) NOT NULL, `role` varchar(100) NOT NULL,
  `module` varchar(100) NOT NULL, `action` varchar(100) NOT NULL, `affected_record` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL, `ip_address` varchar(45) DEFAULT NULL, `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`), KEY `user_id` (`user_id`), KEY `module` (`module`), KEY `date_created` (`date_created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `announcements` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `title` varchar(255) NOT NULL, `content` text NOT NULL,
  `posted_by` int(32) NOT NULL, `status` tinyint(1) NOT NULL DEFAULT 1,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(), `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`), KEY `posted_by` (`posted_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE `user_actions`
  ADD COLUMN IF NOT EXISTS `role_label` varchar(100) DEFAULT NULL AFTER `role`,
  ADD COLUMN IF NOT EXISTS `user_category` enum('student','faculty','staff','system') NOT NULL DEFAULT 'staff' AFTER `role_label`,
  ADD COLUMN IF NOT EXISTS `related_record_type` varchar(100) DEFAULT NULL AFTER `affected_record`,
  ADD COLUMN IF NOT EXISTS `related_record_id` varchar(100) DEFAULT NULL AFTER `related_record_type`,
  ADD COLUMN IF NOT EXISTS `status` varchar(50) DEFAULT NULL AFTER `remarks`,
  ADD INDEX IF NOT EXISTS `idx_user_actions_category_date` (`user_category`,`date_created`),
  ADD INDEX IF NOT EXISTS `idx_user_actions_role_label` (`role_label`);
UPDATE `user_actions` SET
  `role_label`=CASE WHEN `role` IN ('1','Admin','Administrator','Registrar') THEN 'Registrar' WHEN `role` IN ('2','Enrollment Coordinator') THEN 'Enrollment Coordinator' WHEN `role` IN ('3','Evaluator','Academic Evaluator') THEN 'Evaluator' WHEN `role` IN ('4','Faculty') THEN 'Faculty' WHEN `role` IN ('5','Student') THEN 'Student' ELSE 'System' END,
  `user_category`=CASE WHEN `role` IN ('5','Student') THEN 'student' WHEN `role` IN ('4','Faculty') THEN 'faculty' WHEN `role` IN ('1','2','3','Admin','Administrator','Registrar','Enrollment Coordinator','Evaluator','Academic Evaluator') THEN 'staff' ELSE 'system' END
WHERE `role_label` IS NULL OR `role_label`='';
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `last_activity` datetime DEFAULT NULL AFTER `last_login`,
  ADD INDEX IF NOT EXISTS `idx_users_last_activity` (`last_activity`);
ALTER TABLE `announcements`
  ADD COLUMN IF NOT EXISTS `category` varchar(50) NOT NULL DEFAULT 'General' AFTER `content`,
  ADD COLUMN IF NOT EXISTS `audience` varchar(50) NOT NULL DEFAULT 'All Users' AFTER `category`,
  ADD COLUMN IF NOT EXISTS `publish_date` date DEFAULT NULL AFTER `audience`,
  ADD COLUMN IF NOT EXISTS `expiration_date` date DEFAULT NULL AFTER `publish_date`,
  ADD COLUMN IF NOT EXISTS `source_type` varchar(50) DEFAULT NULL AFTER `status`,
  ADD COLUMN IF NOT EXISTS `source_id` int(32) DEFAULT NULL AFTER `source_type`,
  ADD COLUMN IF NOT EXISTS `archived` tinyint(1) NOT NULL DEFAULT 0 AFTER `source_id`,
  ADD UNIQUE INDEX IF NOT EXISTS `uq_announcements_source` (`source_type`,`source_id`);
CREATE TABLE IF NOT EXISTS `requirement_types` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `name` varchar(255) NOT NULL, `description` text DEFAULT NULL,
  `applicable_student_type` varchar(50) NOT NULL DEFAULT 'All Students', `is_required` tinyint(1) NOT NULL DEFAULT 1,
  `academic_year_id` varchar(255) DEFAULT NULL, `semester` varchar(100) DEFAULT NULL, `deadline` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1, `delete_flag` tinyint(1) NOT NULL DEFAULT 0, `created_by` int(32) DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(), `date_updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`), KEY `idx_requirement_types_status` (`status`,`delete_flag`), KEY `idx_requirement_types_student_type` (`applicable_student_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS `student_requirements` (
  `id` int(32) NOT NULL AUTO_INCREMENT, `student_id` int(32) NOT NULL, `requirement_type_id` int(32) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL, `original_filename` varchar(255) DEFAULT NULL,
  `status` enum('Not Submitted','Submitted','Under Review','Verified','Rejected','Needs Resubmission','Not Applicable') NOT NULL DEFAULT 'Not Submitted',
  `remarks` text DEFAULT NULL, `submitted_at` datetime DEFAULT NULL, `verified_by` int(32) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL, `uploaded_by` int(32) DEFAULT NULL, `academic_year` varchar(255) DEFAULT NULL,
  `semester` varchar(100) DEFAULT NULL, `archived` tinyint(1) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(), `date_updated` datetime DEFAULT NULL,
  PRIMARY KEY (`id`), UNIQUE KEY `uq_student_requirement` (`student_id`,`requirement_type_id`),
  KEY `idx_student_requirements_status` (`status`), KEY `idx_student_requirements_type` (`requirement_type_id`),
  KEY `idx_student_requirements_archived` (`archived`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
