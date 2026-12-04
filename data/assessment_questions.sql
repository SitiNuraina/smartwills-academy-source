-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 22, 2026 at 03:32 AM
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
-- Table structure for table `assessment_questions`
--

CREATE TABLE `assessment_questions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `course_id` bigint(20) UNSIGNED NOT NULL,
  `question` text NOT NULL,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`options`)),
  `correct_option` int(10) UNSIGNED NOT NULL,
  `explanation` text NOT NULL,
  `position` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessment_questions`
--

INSERT INTO `assessment_questions` (`id`, `course_id`, `question`, `options`, `correct_option`, `explanation`, `position`) VALUES
(22, 1, 'Demo assessment: which option is marked correct for testing?', '[\"Correct demo answer\",\"Incorrect demo answer\"]', 0, 'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.', 1),
(23, 2, 'Demo assessment: which option is marked correct for testing?', '[\"Correct demo answer\",\"Incorrect demo answer\"]', 0, 'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.', 1),
(24, 3, 'Demo assessment: which option is marked correct for testing?', '[\"Correct demo answer\",\"Incorrect demo answer\"]', 0, 'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.', 1),
(25, 5, 'Demo assessment: which option is marked correct for testing?', '[\"Correct demo answer\",\"Incorrect demo answer\"]', 0, 'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.', 1),
(26, 6, 'Demo assessment: which option is marked correct for testing?', '[\"Correct demo answer\",\"Incorrect demo answer\"]', 0, 'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.', 1),
(27, 7, 'Demo assessment: which option is marked correct for testing?', '[\"Correct demo answer\",\"Incorrect demo answer\"]', 0, 'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assessment_questions`
--
ALTER TABLE `assessment_questions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_position` (`course_id`,`position`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assessment_questions`
--
ALTER TABLE `assessment_questions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assessment_questions`
--
ALTER TABLE `assessment_questions`
  ADD CONSTRAINT `assessment_questions_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
