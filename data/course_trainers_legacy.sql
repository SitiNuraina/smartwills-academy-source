-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 06, 2026 at 06:38 AM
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
-- Table structure for table `course_trainers_legacy`
--

CREATE TABLE `course_trainers_legacy` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `course_id` bigint(20) UNSIGNED NOT NULL,
  `position` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `role` varchar(255) NOT NULL,
  `label` varchar(150) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `biography` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course_trainers_legacy`
--

INSERT INTO `course_trainers_legacy` (`id`, `course_id`, `position`, `name`, `role`, `label`, `photo`, `biography`) VALUES
(1, 3, 1, 'MR KEON CHEE', 'Founder & Executive Director of Riverside Trustees', NULL, 'assets/image/trainers/keon-chee.png', 'Keon’s career spans 30 years, the past 20 of which have been in finance, estate planning and trust services. He is the author of Planning Your Will, Trust, LPA and More in which he collaborated with over 30 practitioners from over 12 countries. He is often sought by the local media for his views on estate planning.'),
(2, 3, 2, 'MS OOI LI SUN', 'Director, Wills & Estates, Riverside Planning Services', NULL, 'assets/image/trainers/ooi-li-sun.png', 'Li Sun has vast experience in estate planning. She has handled or overseen over 400 estate and trust cases. She chambered under Messrs Adnan, Sundra and Low and was admitted as an Advocate and Solicitor in the High Court of Malaya then joined Rockwills Singapore (now known as PreceptsGroup) and led their Will, Custody and Estate Administration team in 2014 until mid-2024 when she joined Riverside. She’s written over 3,000 wills and testamentary trusts for Malaysians, Singaporeans and foreigners.'),
(3, 3, 3, 'MS LOW SEOW LING', 'Founder & MD of Emre Legal LLC', 'Lawyer · Guest Speaker', 'assets/image/trainers/low-seow-ling.png', 'Seow Ling specialises in sustainable estate planning for singles, families with special needs, and the elderly. Appointed in the first batch of professionals under the Professional Deputy and Donee scheme in 2018, she is dedicated to supporting individuals without family to act as their proxy decision-maker. With experience in contested estates, mental capacity, divorce, and child custody matters, she brings a deep understanding of sensitive family issues. As an accredited mediator, she advocates for amicable, sustainable resolutions through communication and interest-based negotiation. Fluent in Mandarin, Seow Ling regularly shares her expertise with organisations such as SPEED schools, MOM, CPF Board, and SNTC.'),
(4, 3, 4, 'MS JENNY TAN', 'Client Services Director, Riverside Trustees Limited', NULL, 'assets/image/trainers/jenny-tan.png', 'Jenny holds a Bachelor of Law Degree (LLB) from the University of Birmingham and a Bachelor of Business in Banking and Finance (BBA) from Monash University. She is a member of STEP and has attained the Advance Certificate in Trust Services with the Wealth Management Institute. She has accumulated vast experiences in structuring different types of trusts for banking clients since her banking days as a Private Banker.\n\nWith more than 10 years of experience as a trust manager, and 16 years as a wealth manager, she excels in delivering superior results by providing expert guidance on trust administration, estate planning, compliance and investment management.'),
(5, 3, 5, 'MS MINDY LIM', 'SmartWills Singapore Certified Trainer', NULL, 'assets/image/trainers/mindy-lim.png', 'Mindy Lim brings 11 years of experience in the financial industry and is an Associate Specialist in Estate Planning (ASEP). She specializes in family financial planning, offering comprehensive solutions that span from protection to wealth distribution, ensuring her clients are well-prepared for every stage of life.');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `course_trainers_legacy`
--
ALTER TABLE `course_trainers_legacy`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_trainer_position` (`course_id`,`position`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `course_trainers_legacy`
--
ALTER TABLE `course_trainers_legacy`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `course_trainers_legacy`
--
ALTER TABLE `course_trainers_legacy`
  ADD CONSTRAINT `course_trainers_legacy_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
