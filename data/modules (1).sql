-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 06, 2026 at 06:57 AM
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
-- Table structure for table `modules`
--

CREATE TABLE `modules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `course_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `position` int(10) UNSIGNED NOT NULL,
  `player_title` varchar(255) DEFAULT NULL,
  `duration` varchar(100) DEFAULT NULL,
  `is_preview` tinyint(1) NOT NULL DEFAULT 0,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `modules`
--

INSERT INTO `modules` (`id`, `course_id`, `title`, `position`, `player_title`, `duration`, `is_preview`, `description`) VALUES
(1, 1, 'Malaysia market context', 1, 'Malaysia market context', '1 hr', 1, NULL),
(2, 1, 'Local legal and practice knowledge', 2, 'Local legal and practice knowledge', '2 hrs', 0, NULL),
(3, 1, 'Client scenarios', 3, 'Client scenarios', '1 hr 15 min', 0, NULL),
(4, 1, 'Certification assessment preparation', 4, 'Certification assessment preparation', '45 min', 0, NULL),
(5, 2, 'Introduction and foundations', 1, 'Introduction and foundations', '25 min', 1, NULL),
(6, 2, 'Applying the knowledge', 2, 'Applying the knowledge', '55 min', 0, NULL),
(7, 2, 'Knowledge check and next steps', 3, 'Knowledge check and next steps', '40 min', 0, NULL),
(8, 3, 'Practical Will Planning', 1, 'Practical Will Planning', '1 hr', 1, 'This course covers:\n\n1. WILLS – Singapore Wills for locals and foreigners.\n\n2. LPA FORM 1 & 2 – Use Form 1 for basic situations. Use Form 2 to customise your wishes, such as for business owners or those with special needs.\n\n3. Professional Doneeship – Appoint independent parties to act as your donee if you lose mental capacity.\n\n4. Professional Deputyship – Appoint independent parties to act as your deputy if you have lost mental capacity.'),
(9, 3, 'Practical Trust Planning', 2, 'Practical Trust Planning', '2 hrs', 0, 'This course covers:\n\n1. COMMONLY USED BY SINGAPORE FAMILIES\nTestamentary Trusts, Standby Trusts and Insurance Trusts.\n\n2. COMMONLY USED BY HNW & FOREIGNERS\nActive Trusts, Private Trust Companies.\n\n3. COMMONLY USED BY UHNW & FAMILY BUSINESSES\nFamily Offices.'),
(10, 3, 'Leveraging FinTech Innovations in Estate Planning', 3, 'Leveraging FinTech Innovations in Estate Planning', '1 hr 15 min', 0, 'This course covers:\n\n1. Digital Wills and Trust Solutions\nA streamlined process for creating Wills and Trusts, offering quick client responses and efficient management of your estate planning practice.\n\n2. Digital Will Execution\nSimplifying access to legal advice and essential documentation, facilitating the application for Grants of Probate, Letters of Administration, Lasting Power of Attorney (LPA), and other necessary legal processes—all within a single platform.\n\n3. Leveraging Time in Your Business\nStreamline your estate planning workflow so you can focus on your core business activities and maximise business growth and potential.\n\n4. Building a Career in Cross-Border Estate Planning\nGuiding you in tapping into cross-border opportunities while effectively managing client expectations across different jurisdictions.'),
(11, 3, 'Certification assessment preparation', 4, 'Certification assessment preparation', '45 min', 0, NULL),
(16, 5, 'Introduction and foundations', 1, 'Introduction and foundations', '25 min', 1, NULL),
(17, 5, 'Applying the knowledge', 2, 'Applying the knowledge', '55 min', 0, NULL),
(18, 5, 'Knowledge check and next steps', 3, 'Knowledge check and next steps', '40 min', 0, NULL),
(19, 6, 'MODERN ESTATE PLANNING — MEP1', 1, 'MODERN ESTATE PLANNING — MEP1', '1 day', 1, 'MEP1 (1 DAY)\nMEP1 counts towards CLPA Certification.\n\nThis course covers:\n\n1. WILLS\nSingapore Wills for locals and foreigners.\n\n2. LPA FORM 1 & 2\nUse Form 1 for basic situations. Use Form 2 to customise your wishes such as for business owners or you have special needs.\n\n3. Professional Doneeship\nAppoint independent parties to act as your donee if you lose mental capacity.\n\n4. Professional Deputyship\nAppoint independent parties to act as your deputy if you lose mental capacity.'),
(20, 6, 'PRACTICAL TRUST PLANNING — PTP1', 2, 'PRACTICAL TRUST PLANNING — PTP1', '1 day', 0, 'PTP1 (1 DAY)\nPTP1 counts towards CLPA Certification.\n\nThis course covers:\n\n1. COMMONLY USED BY SINGAPORE FAMILIES\nTestamentary Trust, Standby Trusts and Insurance Trusts.\n\n2. COMMONLY USED BY HNW & FOREIGNERS\nActive Trusts, Private Trust Companies.\n\n3. COMMONLY USED BY UHNW & FAMILY BUSINESSES\nFamily Offices.'),
(21, 6, 'PRACTICAL INSURANCE PLANNING — PIP1', 3, 'PRACTICAL INSURANCE PLANNING — PIP1', '1 day', 0, 'PIP1 (1 DAY)\nPIP1 counts towards CLPA Certification.\n\nThis course covers:\n\n1. KEY CONCEPTS\nInsurable interest and ownership. Regenerate funds for future generations.\n\n2. DISTRIBUTION OPTIONS\nComparing estate, nomination and assignment versus staggering proceeds.\n\n3. PLANNING SITUATIONS\nBlended families, special needs, divorce, forever singles and many case studies.\n\n4. HNW INSURANCE\nVariable Universal Life (VUL), Private Placement Life Insurance (PPLI).'),
(22, 7, 'Introduction and foundations', 1, 'Introduction and foundations', '25 min', 1, NULL),
(23, 7, 'Applying the knowledge', 2, 'Applying the knowledge', '55 min', 0, NULL),
(24, 7, 'Knowledge check and next steps', 3, 'Knowledge check and next steps', '40 min', 0, NULL),
(25, 8, 'Introduction and foundations', 1, 'Introduction and foundations', '25 min', 1, NULL),
(26, 8, 'Applying the knowledge', 2, 'Applying the knowledge', '55 min', 0, NULL),
(27, 8, 'Knowledge check and next steps', 3, 'Knowledge check and next steps', '40 min', 0, NULL),
(43, 6, 'RUNNING & PROTECTING A BUSINESS — BIZ1', 4, 'RUNNING & PROTECTING A BUSINESS — BIZ1', '1 day', 0, 'BIZ1 (1 DAY) (with Keyman Insurance)\nBIZ1 counts towards CLPA Certification.\n\nThis course covers:\n\n1. STARTING & RUNNING A COMPANY\nConstitution, Shareholder and Director rights, powers and duties.\n\n2. PROTECTING THE COMPANY\nWith business and keyperson insurance.\n\n3. PROTECTING THE SHAREHOLDERS\nWith Buy-Sell Agreements.\n\n4. PROTECTING THE FAMILY BUSINESS\nFamily constitution and family offices.'),
(44, 6, 'MODERN ESTATE PLANNING — MEP3', 5, 'MODERN ESTATE PLANNING — MEP3', '1 day', 0, 'MEP3 (1 DAY)\nMEP3 is an Elective.\n\nThis course covers:\n\n1. DIVORCE\nHow assets are protected for spouse and children.\n\n2. SPECIAL NEEDS\nPlan a financial future that gives caregivers a peace of mind.\n\n3. ISLAMIC INHERITANCE\nMethods for Muslims to plan their estates for the family.'),
(45, 6, 'LEGACY PLANNING & REAL ESTATE — ELE1', 6, 'LEGACY PLANNING & REAL ESTATE — ELE1', '1 day', 0, 'ELE1 (1 DAY)\nELE1 is an Elective.\n\nThis course covers:\n\n1. OWNERSHIP & STAMP DUTIES\nEffects of death on property. Mitigating stamp duties.\n\n2. DIVORCE & PROPERTY\nHow divorce affects property ownership.\n\n3. LPA\nHow Form 1 v Form 2 affects property ownership.'),
(46, 6, 'PROBATE & ESTATE ADMINISTRATION — ELE2', 7, 'PROBATE & ESTATE ADMINISTRATION — ELE2', '1 day', 0, 'ELE2 (1 DAY)\nELE2 is an Elective.\n\nThis course covers:\n\n1. PROBATE\nThe court processes for non-Muslims, Muslims and foreigners.\n\n2. ESTATE ADMINISTRATION\nCalling in assets and settling liabilities.\n\n3. ESTATE LIQUIDITY\nHelp families prepare for sufficient estate liquidity.');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_position` (`course_id`,`position`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `modules`
--
ALTER TABLE `modules`
  ADD CONSTRAINT `modules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
