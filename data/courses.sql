-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 09, 2026 at 05:09 AM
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
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) UNSIGNED NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'MYR',
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `prerequisite_course_id` bigint(20) UNSIGNED DEFAULT NULL,
  `legacy_catalog_id` int(10) UNSIGNED DEFAULT NULL,
  `position` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `cover` varchar(255) DEFAULT NULL,
  `style` varchar(50) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `overview` text DEFAULT NULL,
  `objectives` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`objectives`)),
  `audience` text DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `certificate_description` text DEFAULT NULL,
  `pass_rate` tinyint(3) UNSIGNED NOT NULL DEFAULT 80,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `code`, `title`, `description`, `price`, `currency`, `status`, `prerequisite_course_id`, `legacy_catalog_id`, `position`, `cover`, `style`, `region`, `category`, `overview`, `objectives`, `audience`, `duration`, `certificate_description`, `pass_rate`, `created_at`) VALUES
(1, 'CSPM', 'CSPM — Malaysia', 'Business Opportunity: Certified SmartPlanner Program in Wills & Estate Administration\r\n\r\n', 1800.00, 'MYR', 'published', NULL, 1, 1, 'assets/image/cspm-image.png', 'brand', 'Malaysia', 'Certification', 'New Business Opportunity: Certified SmartPlanner Program in Wills & Estate Administration.\n\nExpand your expertise and create new revenue streams and transform your career in Wills & Estate Administration.\n\nWhat’s in it for you?\n\n✅ Global Business Potential\n✅ Simple, Scalable Business Model\n✅ Continuous Support to Grow Your Business\n✅ Additional Revenue Streams\n\nCertified SmartPlanner course to earn a professional certification with classes available in English.\n\nEnroll this course to enhance your skills and build your business.\n\n新的商业机会：遗嘱与遗产管理认证SmartPlanner课程。\n\n扩展您的专业知识并创造新的收入和源取关于遗嘱与遗产管理的宝贵信息，助力您事业的转型。\n\n您将获得什么？\n\n✅ 全球商业潜力\n✅ 简单且可扩展的商业模式\n✅ 持续的业务支持，帮助您拓展事业\n✅ 额外的收入来源\n\n为期1天的课程获得专业认证，提供英语授课的课程。。\n\n报名参加此课程以提升您的技能并发展您的事业。', '[\"Apply SmartPlanner knowledge within the Malaysia context.\",\"Recognise the local legal and practice considerations relevant to clients.\",\"Demonstrate readiness for Certified SmartPlanner certification.\"]', 'Certified SmartPlanner course to earn a professional certification with classes available in English.', '5 hours', 'Pass this course to complete the Malaysia stage of your Certified SmartPlanner journey.', 80, '2026-09-29 18:58:35'),
(2, 'CSPM-I', 'CSPM-I — WASIATKU MALAYSIA', 'Sample Malaysia certification course for exploring the country filter.', 888.00, 'MYR', 'published', NULL, 2, 2, 'assets/image/cspmi-wasiatku-poster.png', 'brand', 'Malaysia', 'Certification', 'This course gives SmartPlanner learners a structured foundation in CSPM-I — WASIATKU MALAYSIA. Work through short, practical modules at your own pace before completing the assessment.', '[\"Understand the essential concepts covered by this course.\",\"Apply the knowledge in a SmartPlanner client conversation.\",\"Complete the course assessment with confidence.\"]', 'SmartPlanner learners who want to strengthen their professional knowledge.', '2 hours', 'A course completion record is issued after all learning activities are completed.', 80, '2026-09-29 18:58:35'),
(3, 'CSPS', 'CSPS — Singapore', 'Business Opportunity: Certified SmartPlanner Program in Wills & Estate Administration\r\n\r\n', 588.00, 'SGD', 'published', NULL, 3, 3, 'assets/image/csps-image.png', 'brand', 'Singapore', 'Certification', 'Join the Certified SmartPlanner Singapore (CSPS) program and take your financial and estate planning knowledge to the next level!\r\n\r\nBy the end of this course, participants will:\r\n✅ Gain Practical, Hands-on Experience\r\n– Apply estate and trust planning strategies through case studies and real-world scenarios.\r\n✅ Enhance Wealth Protection & Succession Planning\r\n– Master advanced techniques to secure and distribute wealth efficiently.\r\n✅ Leverage FinTech Innovations in Estate Planning\r\n– Learn how technology enhances estate management, from digital Wills to Will execution, and explore\r\nstrategies for expanding your estate planning business globally.\r\n', '[\"Apply SmartPlanner knowledge within the Singapore context.\",\"Recognise the local legal and practice considerations relevant to clients.\",\"Demonstrate readiness for Certified SmartPlanner certification.\"]', 'Learners pursuing Certified SmartPlanner Singapore (CSPS).', '5 hours', 'Pass this course to complete the Singapore stage of your Certified SmartPlanner journey.', 80, '2026-09-29 18:58:35'),
(5, 'CSPS-I', 'CSPS-I WASIATKU SINGAPORE', 'Sample Singapore certification course for exploring the country filter.', 388.00, 'SGD', 'published', NULL, 5, 5, 'assets/image/cspsi-wasiatku-poster.png', 'brand', 'Singapore', 'Certification', 'This course gives SmartPlanner learners a structured foundation in AITI Course 1. Work through short, practical modules at your own pace before completing the assessment.', '[\"Understand the essential concepts covered by this course.\",\"Apply the knowledge in a SmartPlanner client conversation.\",\"Complete the course assessment with confidence.\"]', 'SmartPlanner learners who want to strengthen their professional knowledge.', '2 hours', 'A course completion record is issued after all learning activities are completed.', 80, '2026-09-29 18:58:35'),
(6, 'CLPA', 'CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)', 'The Certified Legacy Planning Associate (CLPA) program introduces the foundations of legacy planning, helping you understand how individuals and families can plan for the preservation and transfer of their wealth.', 1200.00, 'SGD', 'published', NULL, 6, 6, 'assets/image/clpa-poster.png', 'brand', 'Singapore', 'Certification', 'Build your knowledge, strengthen your client communication skills, and develop a thoughtful approach to conversations about family needs and legacy goals.\r\n\r\nWhat will you learn?\r\n\r\n✅ FAMILY SITUATIONS\r\n- MEP1: Wills for Locals & Foreigners, LPA Form 1/2, Professional Doneeship\r\n- MEP3: Divorce, Special Needs, Muslims\r\n✅ INSURANCE APPLICATIONS\r\n- PIP1: Distribution Options, Planning Situations,(blended family, divorce, singles & others), VUL, PPLI\r\n✅ BUSINESS SITUATIONS\r\n- BIZ1: Business Structures, Keyperson Protection, Buy-Sell Agreements, Family Constitution & Office\r\n✅ TRUST APPLICATIONS\r\n- PTP1: Most commonly used trust structures - Testamentary, Standby, Insurance and Active Trusts, Private Trust Companies, Family Office\r\n✅ ELECTIVES\r\n- ELE1: Residential Property Ownership, Inheritance Rules, Divorce, Property Trusts, Stamp Duties\r\n- ELE2: Estate Admin for Singaporeans & Foreigners\r\n', '[\"Understand the essential concepts covered by this course.\",\"Apply the knowledge in a SmartPlanner client conversation.\",\"Complete the course assessment with confidence.\"]', '- Financial Planners\r\n- Bankers\r\n- Wealth Managers\r\n- Accountants\r\n- Lawyers\r\n- Trust Officers\r\n- Investment Advisors\r\n- Families & SMES\r\n', '2 hours', 'A course completion record is issued after all learning activities are completed.', 80, '2026-09-29 18:58:35'),
(7, 'FOC eng', 'SmartWriter Monthly Training (FOC)', '【 Monthly Training Class (English)】\r\nJust joined SmartWills or SmartRecruiter Club\r\nThis is a session you definitely cannot miss!\r\n', 0.00, 'MYR', 'published', NULL, 7, 7, 'assets/image/FOC (eng).png', 'brand', 'Malaysia', 'General', 'From 0 to 1, our systematic training covers:\r\n✅ Basic Will-Writing Knowledge\r\n✅ SmartWills Platform Operations\r\n✅ How to Start Referring Clients\r\n✅ Practical Processes + Clear Direction\r\n✅ Perfect for those with zero experience\r\n\r\nFormat: Physical + Online (Zoom) Hybrid\r\nVenue: SmartWills Group Training Centre\r\n\r\nGive yourself the opportunity for a professional start.\r\nBegin with professionalism, begin right here! ✨\r\n\r\n========\r\n\r\n### *Online Class Registration*\r\n\r\n✅ Register on the platform now — don’t miss out!\r\nhttps://us02web.zoom.us/meeting/register/_wEvjJgFT5mhX5tdLWWJGw\r\nAfter registration, the *Zoom link will be sent to your email*.\r\n\r\n========\r\n\r\n### *Physical Class Registration*\r\nClick Enroll to register\r\n\r\n? *Venue:*\r\nSmartWills Group (Training Centre),\r\nB-2-19, Block Bougainvilla, 10 Boulevard, PJ.\r\n\r\n*Navigation Links*\r\nWaze:\r\nhttps://waze.com/ul/hw283b628d\r\n\r\nGoogle Maps:\r\nhttps://maps.app.goo.gl/UsmuWMufy3vzUNi56\r\n\r\n*Parking guide video:*\r\nhttps://www.youtube.com/watch?v=GUh1JfiXdfA&list=PLIRZKDrQPwWSAtNZBUbyywxH1REpLl0Xi', '[\"Understand the essential concepts covered by this course.\",\"Apply the knowledge in a SmartPlanner client conversation.\",\"Complete the course assessment with confidence.\"]', 'SmartPlanner learners who want to strengthen their professional knowledge.', '2 hours', 'A course completion record is issued after all learning activities are completed.', 80, '2026-09-29 18:58:35'),
(8, 'FOC', '新人培训班（中文教学）', '【新人培训班（中文)】\r\n刚加入 SmartWills / SmartRecruiter Club\r\n这一场，你一定不能错过！', 0.00, 'MYR', 'published', NULL, 8, 8, 'assets/image/FOC (eng).png', 'brand', 'Malaysia', 'General', '从 0 到 1，系统教你\r\n✔️ 遗嘱基本知识\r\n✔️ SmartWills 平台运作\r\n✔️ 如何开始介绍客户\r\n✔️ 实战流程 + 清楚方向\r\n✔️ 适合完全没有经验的你\r\n\r\n线上 + 线下同步\r\n地点：SmartWills Group Training Centre\r\n\r\n给自己一个正式起步的机会，\r\n2026，从专业开始，从这里开始 ✨\r\n这堂课真的不能错过。\r\n\r\n========\r\n线上课报名\r\n✅ 赶快上Zoom平台报名，不要错过！\r\nhttps://us02web.zoom.us/meeting/register/KId9FIxASxaHF-EhONdfaw\r\n报名后你的Email将收到Zoom 链接\r\n\r\n========\r\n实体课报名\r\n? 地点：SmartWills Group (Training Centre), B-2-19, Block Bougainvilla, 10 Boulevard, PJ.\r\n\r\n导航链接\r\nWaze:\r\nhttps://waze.com/ul/hw283b628d\r\n\r\nGoogle Map:\r\nhttps://maps.app.goo.gl/UsmuWMufy3vzUNi56\r\n\r\n以下是parking的视频：\r\nhttps://www.youtube.com/watch?v=GUh1JfiXdfA&list=PLIRZKDrQPwWSAtNZBUbyywxH1REpLl0Xi', '[\"Understand the essential concepts covered by this course.\",\"Apply the knowledge in a SmartPlanner client conversation.\",\"Complete the course assessment with confidence.\"]', 'SmartPlanner learners who want to strengthen their professional knowledge.', '2 hours', 'A course completion record is issued after all learning activities are completed.', 80, '2026-09-29 18:58:35'),
(9, 'FOC sg', 'SmartWriter Monthly Training (FOC)', '【 Monthly Training Class (English)】 Just joined SmartWills or SmartRecruiter Club This is a session you definitely cannot miss!', 0.00, 'SGD', 'published', NULL, NULL, 9, 'assets/image/FOC (eng).png', 'brand', 'Singapore', 'General', 'From 0 to 1, our systematic training covers:\r\n✔️ Basic Will-Writing Knowledge\r\n✔️ SmartWills Platform Operations\r\n✔️ How to Start Referring Clients\r\n✔️ Practical Processes + Clear Direction\r\n✔️ Perfect for those with zero experience\r\n\r\nFormat: Physical + Online (Zoom) Hybrid\r\nVenue: SmartWills Group Training Centre\r\n\r\nGive yourself the opportunity for a professional start.\r\nBegin with professionalism, begin right here! ✨\r\n\r\n========\r\n\r\n### *Online Class Registration*\r\n\r\n✅ Register on the platform now — don’t miss out!\r\nhttps://us02web.zoom.us/meeting/register/_wEvjJgFT5mhX5tdLWWJGw\r\nAfter registration, the *Zoom link will be sent to your email*.\r\n\r\n========\r\n\r\n### *Physical Class Registration*\r\nClick Enroll to register\r\n\r\n? *Venue:*\r\nSmartWills Group (Training Centre),\r\nB-2-19, Block Bougainvilla, 10 Boulevard, PJ.\r\n\r\n*Navigation Links*\r\nWaze:\r\nhttps://waze.com/ul/hw283b628d\r\n\r\nGoogle Maps:\r\nhttps://maps.app.goo.gl/UsmuWMufy3vzUNi56\r\n\r\n*Parking guide video:*\r\nhttps://www.youtube.com/watch?v=GUh1JfiXdfA&list=PLIRZKDrQPwWSAtNZBUbyywxH1REpLl0Xi', NULL, 'SmartPlanner learners who want to strengthen their professional knowledge.', '2 hours', 'A course completion record is issued after all learning activities are completed.', 80, '2026-10-05 19:28:44'),
(10, 'FOC th', 'SmartWriter Monthly Training (FOC)', '【 Monthly Training Class (English)】 Just joined SmartWills or SmartRecruiter Club This is a session you definitely cannot miss!', 0.00, 'THB', 'published', NULL, NULL, 10, 'assets/image/FOC (eng).png', 'brand', 'Thailand', 'General', 'From 0 to 1, our systematic training covers:\r\n✔️ Basic Will-Writing Knowledge\r\n✔️ SmartWills Platform Operations\r\n✔️ How to Start Referring Clients\r\n✔️ Practical Processes + Clear Direction\r\n✔️ Perfect for those with zero experience\r\n\r\nFormat: Physical + Online (Zoom) Hybrid\r\nVenue: SmartWills Group Training Centre\r\n\r\nGive yourself the opportunity for a professional start.\r\nBegin with professionalism, begin right here! ✨\r\n\r\n========\r\n\r\n### *Online Class Registration*\r\n\r\n✅ Register on the platform now — don’t miss out!\r\nhttps://us02web.zoom.us/meeting/register/_wEvjJgFT5mhX5tdLWWJGw\r\nAfter registration, the *Zoom link will be sent to your email*.\r\n\r\n========\r\n\r\n### *Physical Class Registration*\r\nClick Enroll to register\r\n\r\n? *Venue:*\r\nSmartWills Group (Training Centre),\r\nB-2-19, Block Bougainvilla, 10 Boulevard, PJ.\r\n\r\n*Navigation Links*\r\nWaze:\r\nhttps://waze.com/ul/hw283b628d\r\n\r\nGoogle Maps:\r\nhttps://maps.app.goo.gl/UsmuWMufy3vzUNi56\r\n\r\n*Parking guide video:*\r\nhttps://www.youtube.com/watch?v=GUh1JfiXdfA&list=PLIRZKDrQPwWSAtNZBUbyywxH1REpLl0Xi', NULL, 'SmartPlanner learners who want to strengthen their professional knowledge.', '2 hours', 'A course completion record is issued after all learning activities are completed.', 80, '2026-10-05 19:28:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD UNIQUE KEY `legacy_catalog_id` (`legacy_catalog_id`),
  ADD KEY `prerequisite_course_id` (`prerequisite_course_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`prerequisite_course_id`) REFERENCES `courses` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
