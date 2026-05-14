-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 12, 2026 at 08:40 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `eduflow_db`
--

-- --------------------------------------------------------
CREATE DATABASE IF NOT EXISTS `eduflow_db` ;
USE `eduflow_db`;

--
-- Table structure for table `classrooms`
--

CREATE TABLE `classrooms` (
  `id` int(11) NOT NULL,
  `room_number` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classrooms`
--

INSERT INTO `classrooms` (`id`, `room_number`) VALUES
(1, 'CL-01'),
(2, 'CL-02'),
(3, 'CL-03'),
(4, 'CL-04'),
(5, 'LA-01'),
(6, 'LA-02'),
(7, 'LA-03'),
(8, 'LA-04'),
(9, 'LA-05'),
(10, 'LA-07'),
(11, 'LA-08'),
(12, 'LA-09'),
(13, 'LA-10'),
(14, 'LH-01'),
(15, 'LH-02'),
(16, 'LH-03'),
(17, 'LH-04'),
(18, 'LH-05'),
(19, 'LH-06'),
(20, 'LH-07'),
(21, 'SE-01'),
(22, 'SE-02'),
(23, 'SE-03'),
(24, 'SE-04'),
(25, 'SE-05'),
(26, 'SE-06'),
(27, 'SE-07'),
(28, 'SE-08'),
(29, 'SE-09'),
(30, 'SE-10'),
(31, 'SE-11'),
(32, 'SE-12'),
(33, 'SE-13');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `course_title` varchar(255) NOT NULL,
  `course_code` varchar(50) NOT NULL,
  `credit_hour` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `lec_hours` int(11) DEFAULT 2,
  `lab_hours` int(11) DEFAULT 0,
  `tut_hours` int(11) NOT NULL,
  `is_lab_required` tinyint(1) DEFAULT 0,
  `instructor_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `dept_id`, `course_title`, `course_code`, `credit_hour`, `year`, `semester`, `lec_hours`, `lab_hours`, `tut_hours`, `is_lab_required`, `instructor_id`) VALUES
(25, 1, 'Digital Logic Design', 'EENG2041', 5, 2, 1, 2, 3, 1, 1, 20),
(27, 1, 'Fundamentals of Database Systems', 'CoSc2041', 5, 2, 1, 2, 3, 1, 1, NULL),
(28, 1, 'Data communication and Computer Networks', 'CoSc2031', 5, 2, 1, 2, 3, 1, 1, 23),
(29, 1, 'Linear Algebra', 'MATH2011', 5, 2, 1, 3, 0, 2, 0, NULL),
(30, 1, 'Economics', 'ECON2103', 5, 2, 1, 3, 0, 2, 0, NULL),
(31, 1, 'probability and Statistics', 'STAT2015', 5, 2, 1, 3, 0, 2, 0, NULL),
(32, 1, 'Advanced Database System', 'CoSc2042', 5, 2, 2, 2, 3, 1, 1, 27),
(33, 1, 'Datastructure and Algorithms', 'CoSc2092', 5, 2, 2, 2, 3, 1, 1, 28),
(34, 1, 'Computer organization and assymbly Language Programming', 'CoSc2022', 5, 2, 2, 2, 3, 1, 1, 29),
(35, 1, 'Object Oriented Programming', 'CoSc2052', 5, 2, 2, 2, 3, 1, 1, 30),
(36, 1, 'Numerical Analysis', 'MATH2082', 5, 2, 2, 2, 3, 1, 1, 31),
(37, 1, 'Descrete Mathematics and Combinatorics', 'MATH2052', 5, 2, 2, 3, 0, 2, 0, 32),
(38, 1, 'Inclusiveness', 'SINE2012', 3, 2, 2, 2, 0, 0, 0, 33),
(39, 1, 'Operating System', 'CoSc3023', 5, 3, 1, 2, 3, 1, 1, 34),
(40, 1, 'Web Progremming I', 'CoSc3081', 5, 3, 1, 2, 3, 1, 1, 35),
(41, 1, 'Advanced Proggramming', 'CoSc3053', 5, 3, 1, 2, 3, 1, 1, 21),
(42, 1, 'Software Engineering', 'CoSc3061', 5, 3, 1, 3, 0, 2, 0, 37),
(43, 1, 'Design and Analysis of Algorithm', 'CoSc3093', 5, 3, 1, 3, 0, 2, 0, 38),
(44, 1, 'Artificial Intelligence', 'CoSc3113', 5, 3, 1, 2, 3, 1, 1, 39),
(45, 1, 'Global Trend', 'GLTr1012', 3, 3, 1, 3, 0, 0, 0, 40),
(46, 1, 'Web Progremming II', 'CoSc3082', 5, 3, 2, 2, 3, 1, 1, 41),
(47, 1, 'Network and System Administration', 'CoSc3034', 5, 3, 2, 2, 3, 1, 1, 20),
(48, 1, 'Machin Learning', 'CoSc3114', 5, 3, 2, 2, 3, 1, 1, 43),
(49, 1, 'Automata and Complexity Theory', 'CoSc3102', 5, 3, 2, 3, 0, 2, 0, 44),
(50, 1, 'computer Graphics', 'CoSc3072', 5, 3, 2, 2, 3, 1, 1, 45),
(51, 1, 'Project Managments', 'CoSc3062', 3, 3, 2, 2, 0, 0, 0, 46),
(52, 1, 'Life Science Foundation', 'Bio1012', 3, 3, 2, 2, 3, 0, 1, 47),
(53, 4, 'Database Management Systems', 'CoSc2102', 3, 2, 2, 2, 3, 0, 1, 48),
(54, 4, 'Data Structure and Algorithms', 'CoSc2112', 3, 2, 2, 2, 3, 0, 1, 62),
(55, 4, 'Artificial Intelligence', 'CoSc2122', 3, 2, 2, 2, 3, 0, 1, 50),
(56, 4, 'Statistical methods', 'Stat2042', 3, 2, 2, 2, 3, 0, 1, 51),
(57, 4, 'Linear Algebra II', 'Math2032', 3, 2, 2, 2, 0, 0, 0, 52),
(58, 4, 'Regression for Data Science', 'Stat2052', 3, 2, 2, 2, 3, 0, 1, 74),
(59, 4, 'Inclusiveness', 'SINE2011', 2, 2, 2, 2, 0, 0, 0, NULL),
(60, 4, 'Machine Learning', 'DaSc3031', 3, 3, 1, 2, 3, 0, 1, 49),
(61, 4, 'Advanced programming', 'CoSc3011', 3, 3, 1, 2, 3, 0, 1, 63),
(62, 4, 'Data Visualization', 'DaSc3031', 2, 3, 1, 2, 3, 0, 1, 64),
(63, 4, 'Statistical Theory and Inference', 'Stat3071', 3, 3, 1, 2, 0, 0, 0, 65),
(64, 4, 'Numerical Analysis', 'Math3051', 3, 3, 1, 2, 3, 0, 1, 66),
(66, 4, 'Economics', 'ECON2103', 3, 3, 1, 2, 0, 0, 0, NULL),
(67, 4, 'Deep Learning', 'DaSc3034', 3, 3, 2, 2, 3, 0, 1, 69),
(68, 4, 'Big Data Analytics', 'DaSc3032', 3, 3, 2, 2, 3, 0, 1, 70),
(69, 4, 'Data Science Project Management', 'DaSc3152', 2, 3, 2, 2, 3, 0, 1, 71),
(70, 4, 'Cloud Computing and IoT', 'CoSc3132', 3, 3, 2, 2, 3, 0, 1, 72),
(71, 4, 'Time Series Data Analysis and Forecasting', 'Stat3052', 3, 3, 2, 2, 3, 0, 1, 73),
(72, 4, 'Introduction to Spatial Data Analysis', 'Stat3082', 3, 3, 2, 2, 3, 0, 1, 74),
(73, 4, 'Global Trends', 'GLTr1012', 2, 3, 2, 2, 0, 0, 0, 75),
(74, 3, 'Inclusiveness', 'Incl2011', 3, 2, 1, 2, 0, 0, 0, NULL),
(75, 3, 'Introduction to Information Systems and Society', 'InSy2021', 5, 2, 1, 2, 3, 1, 1, 76),
(76, 3, 'Introduction to Management', 'Mgmt2071', 3, 2, 1, 2, 0, 0, 0, NULL),
(78, 3, 'Discrete Mathematics and Combinatory', 'Math2071', 5, 2, 1, 3, 0, 2, 0, NULL),
(79, 3, 'Fundamentals of Software Engineering', 'InSy2023', 5, 2, 1, 2, 3, 1, 1, 78),
(80, 3, 'Fundamentals of Database Systems', 'InSy2051', 5, 2, 1, 2, 3, 1, 1, 79),
(81, 3, 'Data Communication and Computer Networks', 'InSy2042', 5, 2, 2, 2, 3, 1, 1, 92),
(82, 3, 'Data Structure and Algorithms', 'InSy2062', 5, 2, 2, 2, 3, 1, 1, 84),
(83, 3, 'Advanced Database Systems', 'InSy2072', 5, 2, 2, 2, 3, 1, 1, 85),
(84, 3, 'Introduction to Statistics', 'Stat2012', 5, 2, 2, 3, 0, 2, 0, 86),
(85, 3, 'Object Oriented Programming', 'InSy2052', 7, 2, 2, 2, 3, 0, 1, 87),
(86, 3, 'Computer Organization and Architecture', 'InSy2082', 5, 2, 2, 2, 3, 1, 1, NULL),
(87, 3, 'Fundamentals of Accounting', 'Acct2012', 3, 2, 2, 3, 0, 0, 0, NULL),
(88, 3, 'Event-Driven Programming', 'InSy3031', 5, 3, 1, 2, 3, 1, 1, 84),
(89, 3, 'Operating Systems', 'InSy3041', 5, 3, 1, 2, 3, 1, 1, 91),
(90, 3, 'System and Network Administration', 'InSy3043', 5, 3, 1, 2, 3, 1, 1, 92),
(91, 3, 'Internet and Web Programming, I', 'InSy3061', 5, 3, 1, 2, 3, 1, 1, 93),
(92, 3, 'Fundamentals of Artificial Intelligence', 'InSy3053', 5, 3, 1, 2, 3, 1, 1, 94),
(93, 3, 'Introduction to Information Storage and Retrieval', 'InSy3051', 5, 3, 1, 2, 3, 1, 1, 95),
(94, 3, 'Research Methods in Information Systems', 'InSy3082', 3, 3, 2, 2, 3, 0, 1, 96),
(95, 3, 'Information System Security', 'InSy3042', 5, 3, 2, 2, 3, 1, 1, 93),
(96, 3, 'Internet and Web Programming II', 'InSy3062', 5, 3, 2, 2, 3, 1, 1, 98),
(97, 3, 'Knowledge Management', 'InSy3052', 5, 3, 2, 2, 3, 1, 1, 76),
(98, 3, 'Data Science Applications', 'InSy3056', 5, 3, 2, 2, 3, 1, 1, 100),
(99, 3, 'Enterprise Systems', 'InSy3022', 5, 3, 2, 2, 3, 1, 1, 101),
(100, 3, 'Mobile Application Development', 'InSy3064', 5, 3, 2, 2, 3, 1, 1, 102),
(101, 5, 'Software Architecture and Design', 'SEng3052', 5, 3, 2, 3, 0, 2, 0, 103),
(102, 5, 'Software Project Management', 'SEng3112', 5, 3, 2, 2, 3, 1, 1, 104),
(103, 5, 'Web Design and Programming II', 'SEng3062', 5, 3, 2, 2, 3, 1, 1, 105),
(104, 5, 'Principles of Compiler Design', 'SEng3032', 5, 3, 2, 2, 3, 1, 1, 106),
(105, 5, 'Principles of Distributed Systems', 'SEng3074', 5, 3, 2, 2, 3, 1, 1, 107),
(106, 5, 'Fundamentals of Artificial Intelligence', 'SEng3092', 5, 3, 2, 2, 3, 1, 1, 108),
(107, 2, 'Operating Systems', 'ITec2022', 5, 2, 2, 2, 3, 1, 1, 109),
(108, 2, 'Object Oriented Programming', 'ITec2054', 5, 2, 2, 2, 3, 1, 1, 110),
(109, 2, 'Data Communication & Computer Networks', 'ITec2102', 5, 2, 2, 2, 3, 1, 1, 111),
(110, 2, 'Data Structure & Algorithms', 'ITec2052', 5, 2, 2, 2, 3, 1, 1, 112),
(111, 2, 'Inclusiveness', 'Incl2012', 3, 2, 2, 2, 0, 0, 0, NULL),
(112, 2, 'Internet Programming I', 'ITec2092', 5, 2, 2, 2, 3, 1, 1, 113),
(113, 2, 'Advanced Database Systems', 'ITec2072', 5, 2, 2, 2, 3, 1, 1, 114),
(114, 2, 'Computer Maintenance', 'ITec3031', 5, 3, 1, 2, 3, 1, 1, 115),
(115, 2, 'Advanced Programming', 'ITec3057', 5, 3, 1, 2, 3, 1, 1, 116),
(116, 2, 'Software Engineering', 'ITec3061', 5, 3, 1, 3, 0, 2, 0, 158),
(117, 2, 'Internet Programming II', 'ITec3093', 5, 3, 1, 2, 3, 1, 1, 113),
(118, 2, 'Interactive multimedia', 'ITec3121', 5, 3, 1, 2, 3, 1, 1, 115),
(119, 2, 'Global Trends', 'GLTr1012', 3, 3, 1, 2, 0, 0, 0, NULL),
(127, 2, 'Social & professional ethics in IT', 'ITec4134', 3, 4, 2, 2, 0, 0, 0, 121),
(128, 2, 'Fundamentals of cloud computing', 'ITec4147', 5, 4, 2, 3, 0, 2, 0, 122),
(129, 2, 'Basic research methods in IT', 'ITec4155', 3, 4, 2, 2, 0, 0, 0, 123),
(130, 2, 'GIS and Remote Sensing', 'ITec4133', 5, 4, 2, 2, 3, 1, 1, NULL),
(131, 2, 'Seminar on Current Trends in Information Technology', 'Tec413I', 1, 4, 2, 2, 0, 0, 0, 125),
(132, 2, 'Final Year Project II', 'ITec4153', 5, 4, 2, 2, 3, 1, 1, 126),
(133, 2, 'Discrete Mathematics', 'Math2181', 5, 2, 1, 3, 0, 2, 0, NULL),
(134, 2, 'Introduction to Economics', 'Eco1011', 5, 2, 1, 3, 0, 2, 0, NULL),
(135, 2, 'Computer Programming II', 'ITec2041', 5, 2, 1, 2, 3, 1, 1, 139),
(136, 2, 'Fundamentals of Database Systems', 'ITec2071', 5, 2, 1, 2, 3, 1, 1, 140),
(137, 2, 'Introduction to Statistics', 'Stat2171', 5, 2, 1, 3, 0, 2, 0, NULL),
(138, 2, 'Fundamentals of Electricity and Electronics Device', 'Eeng2161', 5, 2, 1, 3, 0, 2, 0, NULL),
(139, 2, 'Computer Organization and Architecture', 'ITec2021', 5, 2, 1, 3, 0, 2, 0, 141),
(140, 2, 'Information Technology Project Management', 'ITec3062', 5, 3, 2, 2, 3, 1, 1, 123),
(141, 2, 'System and Network Administration', 'InTc3107', 5, 3, 2, 2, 3, 1, 1, 154),
(142, 2, 'Network Design', 'ITec3114', 5, 3, 2, 2, 3, 1, 1, 155),
(143, 2, 'Event-Driven Programming', 'ITec3052', 5, 3, 2, 2, 3, 1, 1, 156),
(144, 2, 'Introduction to Artificial Intelligence', 'ITec3122', 5, 3, 2, 2, 3, 1, 1, 157),
(145, 2, 'Integrative Programming and Technologies', 'ITec3058', 5, 3, 2, 2, 3, 1, 1, 158),
(146, 2, 'Industrial Internship', 'ITec3152', 3, 3, 2, 2, 3, 0, 1, NULL),
(148, 1, 'Computer Programming II', 'CoSc2015', 3, 2, 1, 2, 3, 0, 1, NULL),
(149, 3, 'Computer Programming II', 'InSy2031', 5, 2, 1, 2, 3, 0, 1, 77);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `dept_name` varchar(255) NOT NULL,
  `dept_code` varchar(10) NOT NULL,
  `duration_years` int(11) NOT NULL DEFAULT 4,
  `lecture_room_id` int(11) DEFAULT NULL,
  `lab_room_id` int(11) DEFAULT NULL,
  `dept_head` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `dept_name`, `dept_code`, `duration_years`, `lecture_room_id`, `lab_room_id`, `dept_head`) VALUES
(1, 'Computer Science', 'CS', 4, 21, 21, 'Woldeiyesus Ayele Agiz '),
(2, 'Information Technology', 'IT', 4, 24, 23, 'Zeynu Mohammed Seid'),
(3, 'Information Systems', 'IS', 4, 2, 28, 'Hirut Shewakena Moges'),
(4, 'Data Science', 'DS', 4, 20, 25, 'Abere Wondimu Kassie'),
(5, 'Software Engineering', 'SE', 5, 22, 16, 'Bekele Mengesha Hailemesikel');

-- --------------------------------------------------------

--
-- Table structure for table `exam_schedules`
--

CREATE TABLE `exam_schedules` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `room_id` int(11) DEFAULT NULL,
  `exam_date` date NOT NULL,
  `exam_time` varchar(10) NOT NULL,
  `status` enum('Draft','Pending','Approved') NOT NULL DEFAULT 'Draft',
  `exam_type` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



--
-- Table structure for table `instructors`
--

CREATE TABLE `instructors` (
  `id` int(11) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `instructor_id` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `edu_level` varchar(50) NOT NULL,
  `year` int(1) DEFAULT 1,
  `semester` int(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `instructors`
--

INSERT INTO `instructors` (`id`, `dept_id`, `instructor_id`, `full_name`, `phone_number`, `edu_level`, `year`, `semester`) VALUES
(20, 1, 'DBU1601300', 'Adisalem H.', '0987654325', 'PhD', 2, 1),
(21, 1, 'DBU1601301', 'Seid A', '0987654321', 'MSc', 3, 1),
(22, 1, 'DBU1601302', 'wondifraw M', '0987654322', 'MSc', 2, 1),
(23, 1, 'DBU1601303', 'Yihune N', '0987654323', 'PhD', 2, 1),
(27, 1, 'DBU1601303', 'Sirage Z.', '0987654330', 'BSc', 2, 2),
(28, 1, 'DBU1601307', 'Petros A', '0987654331', 'MSc', 2, 2),
(29, 1, 'DBU1601328', 'Tigist T', '0987654334', 'BSc', 2, 2),
(30, 1, 'DBU1601308', 'Getachew G.', '0987654392', 'MSc', 2, 2),
(31, 1, 'DBU1601309', 'Hana E.', '0987654329', 'MSc', 2, 2),
(32, 1, 'DBU1601310', 'Tsadkan Ts.', '0987654356', 'PhD', 2, 2),
(33, 1, 'DBU1601311', 'Tsiyon', '0987654525', 'BSc', 2, 2),
(34, 1, 'DBU16013012', 'Yordanos F', '0987674325', 'MSc', 3, 1),
(35, 1, 'DBU1601313', 'Worku M', '0983654322', 'BSc', 3, 1),
(36, 1, 'DBU1601301', 'Seid A', '0987654321', 'MSc', 2, 1),
(37, 1, 'DBU1601315', 'Kiros', '0937654322', 'MSc', 3, 1),
(38, 1, 'DBU1601316', 'Yitayal A', '0936654325', 'BSc', 3, 1),
(39, 1, 'DBU1601317', 'Beyenech A', '0987656789', 'BSc', 3, 1),
(40, 1, 'DBU1601318', 'Belay', '0987254325', 'MSc', 3, 1),
(41, 1, 'DBU1601327', 'Eskedar', '0914654325', 'BSc', 3, 2),
(42, 1, 'DBU1601393', 'Aynadis G', '0914344325', 'BSc', 3, 2),
(43, 1, 'DBU1601321', 'Kinde B', '0987632325', 'PhD', 3, 2),
(44, 1, 'DBU1601322', 'Metadel A', '0982354325', 'MSc', 3, 2),
(45, 1, 'DBU1601323', 'Shambel K.', '0914654378', 'MSc', 3, 2),
(46, 1, 'DBU1601324', 'Tigist A', '0987654365', 'MSc', 3, 2),
(47, 1, 'DBU1601325', 'Bekelu G', '0987652123', 'MSc', 3, 2),
(48, 4, 'DBU1601401', 'Emaway D.', '0987654401', 'MSc', 2, 2),
(49, 4, 'DBU1601408', 'Petros A.', '0924788675', 'PhD', 2, 2),
(50, 4, 'DBU1601403', 'Hiwot K.', '0987654403', 'MSc', 2, 2),
(51, 4, 'DBU1601404', 'Wudsew G.', '0987654404', 'BSc', 2, 2),
(52, 4, 'DBU1601405', 'Zebider A.', '0987654405', 'MSc', 2, 2),
(53, 4, 'DBU1601406', 'Haymanot Z.', '0912153975', 'PhD', 3, 2),
(62, 4, 'DBU1601408', 'Petros A.', '0924788675', 'MSc', 3, 1),
(63, 4, 'DBU1601409', 'Kiros', '0930527039', 'MSc', 3, 1),
(64, 4, 'DBU1601410', 'Biruktawit N.', '0915567895', 'BSc', 3, 1),
(65, 4, 'DBU1601411', 'Zeyid F.', '0993983131', 'MSc', 3, 1),
(66, 4, 'DBU1601412', 'Abushet H.', '0924001308', 'PhD', 3, 1),
(67, 4, 'DBU1601413', 'Tibebu T.', '0911693899', 'PhD', 3, 1),
(69, 4, 'DBU1601415', 'Baye Y.', '0911234567', 'PhD', 3, 2),
(70, 4, 'DBU1601416', 'Derbew F.', '0912678945', 'MSc', 3, 2),
(71, 4, 'DBU1601417', 'Tigist A.', '0911173401', 'MSc', 3, 2),
(72, 4, 'DBU1601418', 'Tadesse', '0913156780', 'BSc', 3, 2),
(73, 4, 'DBU1601419', 'Fekade G.', '0913122843', 'PhD', 3, 2),
(74, 4, 'DBU1601406', 'Haymanot Z.', '0912153975', 'MSc', 2, 2),
(75, 4, 'DBU1601421', 'Ayalew Zeleke', '0911748170', 'BSc', 3, 2),
(76, 3, 'DBU1601320', 'Kalkidan G.', '+251966276905', 'MSc', 2, 1),
(77, 3, 'DBU1601321', 'Hiwot K.', '+251910296283', 'MSc', 2, 1),
(78, 3, 'DBU1601322', 'Amdework A.', '+251933205119', 'MSc', 2, 1),
(79, 3, 'DBU1601323', 'Marta G.', '+251910247629', 'MSc', 2, 1),
(83, 3, 'DBU1601320', 'Sumeya s.', '+251966276915', 'BSc', 2, 2),
(84, 3, 'DBU1601321', 'Worku A.', '+251910296283', 'MSc', 2, 2),
(85, 3, 'DBU1601322', 'Abeynezer', '+251933205119', 'MSc', 2, 2),
(86, 3, 'DBU1601323', 'worku S', '+251910247629', 'MSc', 2, 2),
(87, 3, 'DBU1601324', 'Abiy', '+251956367320', 'MSc', 2, 2),
(90, 3, 'DBU1601321', 'Worku A.', '+251936985170', 'MSc', 3, 1),
(91, 3, 'DBU1601331', 'Yordanos F.', '+251932211094', 'MSc', 3, 1),
(92, 3, 'DBU1601320', 'Sumeya S.', '+251921969840', 'MSc', 3, 1),
(93, 3, 'DBU1601333', 'Hiwot Y.', '+251969873540', 'MSc', 3, 2),
(94, 3, 'DBU1601334', 'Beyenech A.', '+251973870745', 'MSc', 3, 1),
(95, 3, 'DBU1601335', 'Abdurehman A.', '+251912958199', 'MSc', 3, 1),
(96, 3, 'DBU1601336', 'Yimer M.', '+251911734016', 'MSc', 3, 2),
(97, 3, 'DBU1601333', 'Hiwot Y.', '+251969873540', 'MSc', 3, 1),
(98, 3, 'DBU1601338', 'Getachew G.', '+251920406876', 'MSc', 3, 2),
(99, 3, 'DBU1601320', 'Kalkidan G.', '+251966276905', 'MSc', 3, 2),
(100, 3, 'DBU1601340', 'Petros A.', '+251913256851', 'MSc', 3, 2),
(101, 3, 'DBU1601341', 'Berhanu E.', '+251911748170', 'MSc', 3, 2),
(102, 3, 'DBU1601342', 'Temesgen W.', '+251912958199', 'MSc', 3, 2),
(103, 5, 'DBU1601540', 'Abenizer F.', '0911000001', 'MSc', 3, 2),
(104, 5, 'DBU1601541', 'Temesegn T.', '0911000002', 'MSc', 3, 2),
(105, 5, 'DBU1601542', 'Mohammed N.', '0911000003', 'MSc', 3, 2),
(106, 5, 'DBU1601543', 'Yalemwork Y.', '0911000004', 'MSc', 3, 2),
(107, 5, 'DBU1601544', 'Fikir G.', '0911000005', 'MSc', 3, 2),
(108, 5, 'DBU1601545', 'Beyenech A.', '0911000006', 'PhD', 3, 2),
(109, 2, 'DBU2601001', 'Yordanose F.', '0911223344', 'MSc', 2, 2),
(110, 2, 'DBU2601002', 'Yirga G.', '0911556677', 'BSc', 2, 2),
(111, 2, 'DBU2601003', 'Sumya S.', '0911889900', 'MSc', 2, 2),
(112, 2, 'DBU2601004', 'Worku M.', '0922112233', 'PhD', 2, 2),
(113, 2, 'DBU2601005', 'Eskdar Y.', '0922445566', 'BSc', 2, 2),
(114, 2, 'DBU2601006', 'Abenzezer F.', '0922778899', 'MSc', 2, 2),
(115, 2, 'DBU2603001', 'Shambel K.', '0921634233', 'MSc', 3, 1),
(116, 2, 'DBU2603002', 'Seid A.', '0921000001', 'MSc', 3, 1),
(117, 2, 'DBU2603003', 'Temsgen T.', '0921000002', 'PhD', 3, 1),
(118, 2, 'DBU2603004', 'Hiwot Y.', '0921000003', 'BSc', 3, 1),
(119, 2, 'DBU2603005', 'Dawit A.', '0921000004', 'MSc', 3, 1),
(120, 2, 'DBU2603006', 'Mohammed N.', '0921000005', 'MSc', 3, 1),
(121, 2, 'DBU2604001', 'Tigest A.', '0903038297', 'MSc', 4, 2),
(122, 2, 'DBU2604002', 'Ayana F.', '0900000041', 'MSc', 4, 2),
(123, 2, 'DBU2604003', 'Birhanu E.', '0900000042', 'PhD', 4, 2),
(125, 2, 'DBU2604005', 'Seblewengel E.', '0900000043', 'MSc', 4, 2),
(126, 2, 'DBU2604006', 'Advisor (Project)', '0900000011', 'MSc', 4, 2),
(139, 2, 'DBU2802001', 'Abiy B.', '0900000001', 'MSc', 2, 1),
(140, 2, 'DBU2802002', 'Ayelech D.', '0900000002', 'MSc', 2, 1),
(141, 2, 'DBU2802003', 'Rahel A.', '0900000003', 'MSc', 2, 1),
(153, 2, 'DBU2803001', 'Birhanu E.', '+251 92 163 4233', 'MSc', 3, 2),
(154, 2, 'DBU2803002', 'Samuel A.', '0900000031', 'PhD', 3, 2),
(155, 2, 'DBU2803003', 'Yihune N.', '0900000032', 'MSc', 3, 2),
(156, 2, 'DBU2803004', 'Worku M.', '0900000033', 'MSc', 3, 2),
(157, 2, 'DBU2803005', 'Melat N.', '0900000034', 'MSc', 3, 2),
(158, 2, 'DBU2803006', 'Kassaye T.', '0900000035', 'MSc', 3, 2),
(159, 2, 'DBU2803007', 'Seblewongel E.', '0900000036', 'PhD', 3, 2);

-- --------------------------------------------------------

--
-- Table structure for table `room_preferences`
--

CREATE TABLE `room_preferences` (
  `id` int(11) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `lecture_room_id` int(11) DEFAULT NULL,
  `lab_room_id` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `room_preferences`
--

INSERT INTO `room_preferences` (`id`, `dept_id`, `year`, `semester`, `lecture_room_id`, `lab_room_id`, `updated_at`) VALUES
(1, 2, 3, 2, 24, 23, '2026-05-09 11:20:22'),
(2, 4, 2, 1, 20, 25, '2026-05-09 13:27:31'),
(3, 4, 2, 2, 25, 26, '2026-05-09 13:26:00'),
(5, 3, 2, 1, 1, 27, '2026-05-12 13:00:43'),
(6, 3, 2, 2, 2, 28, '2026-05-12 13:01:20');

-- --------------------------------------------------------

--
-- Table structure for table `timetables`
--

CREATE TABLE `timetables` (
  `id` int(11) NOT NULL,
  `dept_id` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `semester` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `day_of_week` varchar(20) NOT NULL,
  `time_slot` varchar(50) NOT NULL,
  `status` enum('Draft','Pending','Approved') NOT NULL DEFAULT 'Draft',
  `session_label` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('dept_head','college_dean') NOT NULL,
  `dept_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `dept_id`) VALUES
(1, 'college_dean', '$2y$10$EsLcsWfjveVtiKY2QGr1yOXjWa5Udu86jKIriZ.PtDerZSbwc3GYC', 'college_dean', NULL),
(2, 'cs_head', '$2y$10$3D.6r5Tued8DahgBWQYcFO1s72zoH7t0eg0x7dGrUFtEU7J3gieOG', 'dept_head', 1),
(3, 'it_head', '$2y$10$3D.6r5Tued8DahgBWQYcFO1s72zoH7t0eg0x7dGrUFtEU7J3gieOG', 'dept_head', 2),
(4, 'is_head', '$2y$10$3D.6r5Tued8DahgBWQYcFO1s72zoH7t0eg0x7dGrUFtEU7J3gieOG', 'dept_head', 3),
(5, 'ds_head', '$2y$10$3D.6r5Tued8DahgBWQYcFO1s72zoH7t0eg0x7dGrUFtEU7J3gieOG', 'dept_head', 4),
(6, 'se_head', '$2y$10$3D.6r5Tued8DahgBWQYcFO1s72zoH7t0eg0x7dGrUFtEU7J3gieOG', 'dept_head', 5);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `classrooms`
--
ALTER TABLE `classrooms`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dept_id` (`dept_id`),
  ADD KEY `fk_instructor` (`instructor_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_lecture_room` (`lecture_room_id`),
  ADD KEY `fk_lab_room` (`lab_room_id`);

--
-- Indexes for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `dept_id` (`dept_id`),
  ADD KEY `instructor_id` (`instructor_id`),
  ADD KEY `fk_exam_room` (`room_id`);

--
-- Indexes for table `instructors`
--
ALTER TABLE `instructors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `instructor_id` (`instructor_id`,`year`,`semester`),
  ADD KEY `dept_id` (`dept_id`);

--
-- Indexes for table `room_preferences`
--
ALTER TABLE `room_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `dept_id` (`dept_id`,`year`,`semester`);

--
-- Indexes for table `timetables`
--
ALTER TABLE `timetables`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dept_id` (`dept_id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `instructor_id` (`instructor_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `dept_id` (`dept_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `classrooms`
--
ALTER TABLE `classrooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=150;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=400;

--
-- AUTO_INCREMENT for table `instructors`
--
ALTER TABLE `instructors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=162;

--
-- AUTO_INCREMENT for table `room_preferences`
--
ALTER TABLE `room_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `timetables`
--
ALTER TABLE `timetables`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1398;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_instructor` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `fk_lab_room` FOREIGN KEY (`lab_room_id`) REFERENCES `classrooms` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_lecture_room` FOREIGN KEY (`lecture_room_id`) REFERENCES `classrooms` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `exam_schedules`
--
ALTER TABLE `exam_schedules`
  ADD CONSTRAINT `exam_schedules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_2` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_schedules_ibfk_3` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_exam_room` FOREIGN KEY (`room_id`) REFERENCES `classrooms` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `instructors`
--
ALTER TABLE `instructors`
  ADD CONSTRAINT `instructors_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `timetables`
--
ALTER TABLE `timetables`
  ADD CONSTRAINT `timetables_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `timetables_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `timetables_ibfk_3` FOREIGN KEY (`instructor_id`) REFERENCES `instructors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `timetables_ibfk_4` FOREIGN KEY (`room_id`) REFERENCES `classrooms` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`dept_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
