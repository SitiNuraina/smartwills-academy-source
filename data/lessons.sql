-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 22, 2026 at 03:31 AM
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
-- Database: `smartwills_academy`
--

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `module_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `video_url` varchar(512) NOT NULL DEFAULT 'assets/video/testvideo.mp4',
  `position` int(10) UNSIGNED NOT NULL,
  `estimated_minutes` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lessons`
--

INSERT INTO `lessons` (`id`, `module_id`, `title`, `content`, `video_url`, `position`, `estimated_minutes`) VALUES
(1, 1, 'Malaysia market context · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Malaysia market context\nLesson: Malaysia market context · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 20),
(2, 1, 'Malaysia market context · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Malaysia market context\nLesson: Malaysia market context · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 20),
(3, 1, 'Malaysia market context · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Malaysia market context\nLesson: Malaysia market context · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 20),
(4, 2, 'Local legal and practice knowledge · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Local legal and practice knowledge\nLesson: Local legal and practice knowledge · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 30),
(5, 2, 'Local legal and practice knowledge · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Local legal and practice knowledge\nLesson: Local legal and practice knowledge · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 30),
(6, 2, 'Local legal and practice knowledge · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Local legal and practice knowledge\nLesson: Local legal and practice knowledge · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 30),
(7, 2, 'Local legal and practice knowledge · Lesson 4', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Local legal and practice knowledge\nLesson: Local legal and practice knowledge · Lesson 4\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 4, 30),
(8, 3, 'Client scenarios · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Client scenarios\nLesson: Client scenarios · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 25),
(9, 3, 'Client scenarios · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Client scenarios\nLesson: Client scenarios · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 25),
(10, 3, 'Client scenarios · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Client scenarios\nLesson: Client scenarios · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 25),
(11, 4, 'Certification assessment preparation · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Certification assessment preparation\nLesson: Certification assessment preparation · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 23),
(12, 4, 'Certification assessment preparation · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPM — Malaysia\nModule: Certification assessment preparation\nLesson: Certification assessment preparation · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 23),
(13, 5, 'Introduction and foundations · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPM-I — WASIATKU MALAYSIA\nModule: Introduction and foundations\nLesson: Introduction and foundations · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 13),
(14, 5, 'Introduction and foundations · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPM-I — WASIATKU MALAYSIA\nModule: Introduction and foundations\nLesson: Introduction and foundations · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 13),
(15, 6, 'Applying the knowledge · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPM-I — WASIATKU MALAYSIA\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 19),
(16, 6, 'Applying the knowledge · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPM-I — WASIATKU MALAYSIA\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 19),
(17, 6, 'Applying the knowledge · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPM-I — WASIATKU MALAYSIA\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 19),
(18, 7, 'Knowledge check and next steps · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPM-I — WASIATKU MALAYSIA\nModule: Knowledge check and next steps\nLesson: Knowledge check and next steps · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 20),
(19, 7, 'Knowledge check and next steps · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPM-I — WASIATKU MALAYSIA\nModule: Knowledge check and next steps\nLesson: Knowledge check and next steps · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 20),
(20, 8, 'Singapore market context · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Practical Will Planning\nLesson: Singapore market context · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 20),
(21, 8, 'Singapore market context · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Practical Will Planning\nLesson: Singapore market context · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 20),
(22, 8, 'Singapore market context · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Practical Will Planning\nLesson: Singapore market context · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 20),
(23, 9, 'Local legal and practice knowledge · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Practical Trust Planning\nLesson: Local legal and practice knowledge · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 30),
(24, 9, 'Local legal and practice knowledge · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Practical Trust Planning\nLesson: Local legal and practice knowledge · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 30),
(25, 9, 'Local legal and practice knowledge · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Practical Trust Planning\nLesson: Local legal and practice knowledge · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 30),
(26, 9, 'Local legal and practice knowledge · Lesson 4', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Practical Trust Planning\nLesson: Local legal and practice knowledge · Lesson 4\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 4, 30),
(27, 10, 'Client scenarios · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Leveraging FinTech Innovations in Estate Planning\nLesson: Client scenarios · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 25),
(28, 10, 'Client scenarios · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Leveraging FinTech Innovations in Estate Planning\nLesson: Client scenarios · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 25),
(29, 10, 'Client scenarios · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Leveraging FinTech Innovations in Estate Planning\nLesson: Client scenarios · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 25),
(30, 11, 'Certification assessment preparation · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Certification assessment preparation\nLesson: Certification assessment preparation · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 23),
(31, 11, 'Certification assessment preparation · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPS — Singapore\nModule: Certification assessment preparation\nLesson: Certification assessment preparation · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 23),
(42, 16, 'Introduction and foundations · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPS-I WASIATKU SINGAPORE\nModule: Introduction and foundations\nLesson: Introduction and foundations · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 13),
(43, 16, 'Introduction and foundations · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPS-I WASIATKU SINGAPORE\nModule: Introduction and foundations\nLesson: Introduction and foundations · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 13),
(44, 17, 'Applying the knowledge · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPS-I WASIATKU SINGAPORE\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 19),
(45, 17, 'Applying the knowledge · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPS-I WASIATKU SINGAPORE\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 19),
(46, 17, 'Applying the knowledge · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CSPS-I WASIATKU SINGAPORE\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 19),
(47, 18, 'Knowledge check and next steps · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CSPS-I WASIATKU SINGAPORE\nModule: Knowledge check and next steps\nLesson: Knowledge check and next steps · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 20),
(48, 18, 'Knowledge check and next steps · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CSPS-I WASIATKU SINGAPORE\nModule: Knowledge check and next steps\nLesson: Knowledge check and next steps · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 20),
(49, 19, 'Introduction and foundations · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)\nModule: MODERN ESTATE PLANNING — MEP1\nLesson: Introduction and foundations · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 13),
(50, 19, 'Introduction and foundations · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)\nModule: MODERN ESTATE PLANNING — MEP1\nLesson: Introduction and foundations · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 13),
(51, 20, 'Applying the knowledge · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)\nModule: PRACTICAL TRUST PLANNING — PTP1\nLesson: Applying the knowledge · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 19),
(52, 20, 'Applying the knowledge · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)\nModule: PRACTICAL TRUST PLANNING — PTP1\nLesson: Applying the knowledge · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 19),
(53, 20, 'Applying the knowledge · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)\nModule: PRACTICAL TRUST PLANNING — PTP1\nLesson: Applying the knowledge · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 19),
(54, 21, 'Knowledge check and next steps · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)\nModule: PRACTICAL INSURANCE PLANNING — PIP1\nLesson: Knowledge check and next steps · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 20),
(55, 21, 'Knowledge check and next steps · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)\nModule: PRACTICAL INSURANCE PLANNING — PIP1\nLesson: Knowledge check and next steps · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 20),
(56, 22, 'Introduction and foundations · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: SmartWriter Monthly Training (FOC)\nModule: Introduction and foundations\nLesson: Introduction and foundations · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 13),
(57, 22, 'Introduction and foundations · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: SmartWriter Monthly Training (FOC)\nModule: Introduction and foundations\nLesson: Introduction and foundations · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 13),
(58, 23, 'Applying the knowledge · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: SmartWriter Monthly Training (FOC)\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 19),
(59, 23, 'Applying the knowledge · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: SmartWriter Monthly Training (FOC)\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 19),
(60, 23, 'Applying the knowledge · Lesson 3', 'Demo lesson content for testing only.\n\nCourse: SmartWriter Monthly Training (FOC)\nModule: Applying the knowledge\nLesson: Applying the knowledge · Lesson 3\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 3, 19),
(61, 24, 'Knowledge check and next steps · Lesson 1', 'Demo lesson content for testing only.\n\nCourse: SmartWriter Monthly Training (FOC)\nModule: Knowledge check and next steps\nLesson: Knowledge check and next steps · Lesson 1\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 1, 20),
(62, 24, 'Knowledge check and next steps · Lesson 2', 'Demo lesson content for testing only.\n\nCourse: SmartWriter Monthly Training (FOC)\nModule: Knowledge check and next steps\nLesson: Knowledge check and next steps · Lesson 2\n\nThis placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.', 'assets/video/testvideo.mp4', 2, 20);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `lessons`
--
ALTER TABLE `lessons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `module_position` (`module_id`,`position`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `lessons`
--
ALTER TABLE `lessons`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=164;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `lessons`
--
ALTER TABLE `lessons`
  ADD CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
