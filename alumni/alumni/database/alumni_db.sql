-- phpMyAdmin SQL Dump
-- version 5.0.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 16, 2020 at 05:17 AM
-- Server version: 10.4.14-MariaDB
-- PHP Version: 7.2.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `UNREConnect_db`
--
CREATE DATABASE IF NOT EXISTS `UNREConnect_db`;
USE `UNREConnect_db`;
-- --------------------------------------------------------

-- Table structure for table `courses`
CREATE TABLE `courses` (
  `courses_id` INT NOT NULL AUTO_INCREMENT,
  `course` VARCHAR(255) NOT NULL,
  `about` TEXT NOT NULL,
  PRIMARY KEY (`courses_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `courses`
INSERT INTO `courses` (`courses_id`, `course`, `about`) VALUES
(1, 'BS Information Technology', 'Sample');

-- ----------------------------------------------------------

-- Table structure for table `gallery`
CREATE TABLE `gallery` (
  `gallery_id` INT NOT NULL AUTO_INCREMENT,
  `about` TEXT NOT NULL,
  `created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `delete` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`gallery_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `gallery`
INSERT INTO `gallery` (`gallery_id`, `about`, `created`) VALUES
(1, 'Samplee', '2020-10-15 13:08:27'),
(2, 'asdasd', '2020-10-15 13:15:37'),
(3, 'asdasdrtgfdg', '2020-10-15 13:15:45'),
(4, 'dfgdfgdfg', '2020-10-15 13:15:53'),
(5, 'dfgdfgdfg', '2020-10-15 13:16:07');

-- -------------------------------------------------------

-- Table structure for table `system_settings`
CREATE TABLE `system_settings` (
  `system_settings_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(200) NOT NULL,
  `contact` VARCHAR(20) NOT NULL,
  `cover_img` VARCHAR(255) NOT NULL,
  `about_content` TEXT NOT NULL,
  PRIMARY KEY (`system_settings_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `system_settings`
INSERT INTO `system_settings` (`system_settings_id`, `name`, `email`, `contact`, `cover_img`, `about_content`) VALUES
(1, 'Alumni Management System', 'info@sample.com', '+6948 8542 623', '1602738120_pngtree-purple-hd-business-banner-image_5493.jpg', '<p style="text-align: center;">Lorem Ipsum is simply dummy text of the printing and typesetting industry...</p>');

-- -------------------------------------------------------

-- Table structure for table `users`
CREATE TABLE `users` (
  `users_id` INT NOT NULL AUTO_INCREMENT,
  `firstname` VARCHAR(200) NOT NULL,
  `middlename` VARCHAR(200) NULL,
  `lastname` VARCHAR(200) NOT NULL,
  `gender` VARCHAR(10) NOT NULL,
  `dob` DATE NOT NULL,
  `contact` VARCHAR(50) NOT NULL,
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `email` VARCHAR(250) NOT NULL,
  `avatar` VARCHAR(255) NULL,
  `date_created` DATE NOT NULL DEFAULT CURDATE(),
  `role` ENUM('Admin','Alumni officer','alumnus') NOT NULL DEFAULT 'alumnus',
  `username` VARCHAR(200) NOT NULL,
  `password` VARCHAR(255) NOT NULL COMMENT 'Store only strong hashes (bcrypt/argon2). Never use MD5 in production!',
  `account_status` ENUM('Pending','Approved','Deactivated') NOT NULL,
  `update` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `delete` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`users_id`),
  UNIQUE KEY `unique_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `users`
INSERT INTO `users` (`users_id`, `firstname`, `middlename`, `lastname`, `gender`, `dob`, `contact`, `address`, `email`, `avatar`, `date_created`,`role`, `username`,`password`,`account_status`) VALUES
(1, 'Admin','', 'admin', 'male', '1985-01-01', '789786756', '123 Main St', 'admin@example.com', 'default_avatar.jpg', '2025-01-01', 'Admin', 'admin', 'admin123', 'Approved');

-- ------------------------------------------------------

-- Table structure for table `alumnus_bio`
CREATE TABLE `alumnus_bio` (
  `alumnus_bio_id` INT(11) NOT NULL AUTO_INCREMENT,
  `users_id` INT NOT NULL,
  `batch` YEAR(4) NOT NULL,
  `courses_id` INT(11) NOT NULL,
  `status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0= Unverified, 1= Verified',
  PRIMARY KEY (`alumnus_bio_id`),
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE,
  FOREIGN KEY (`courses_id`) REFERENCES `courses`(`courses_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `job_listings`
CREATE TABLE `job_listings` (
  `job_listings_id` INT NOT NULL AUTO_INCREMENT,
  `company` VARCHAR(250) NOT NULL,
  `location` VARCHAR(255) NOT NULL,
  `job_title` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `users_id` INT NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `delete` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`job_listings_id`),
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `news`
CREATE TABLE `news` (
  `news_id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `users_id` INT NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`news_id`),
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `contributions`
CREATE TABLE `contributions` (
  `contributions_id` INT NOT NULL AUTO_INCREMENT,
  `alumnus_bio_id` INT NOT NULL,
  `type` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `date_contributed` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`contributions_id`),
  FOREIGN KEY (`alumnus_bio_id`) REFERENCES `alumnus_bio`(`alumnus_bio_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `job_applications`
CREATE TABLE `job_applications` (
  `job_applications_id` INT NOT NULL AUTO_INCREMENT,
  `users_id` INT NOT NULL,
  `job_listings_id` INT NOT NULL,
  `cover_letter` TEXT NULL,
  `resume_file` TEXT NULL,
  `applied_date` DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`job_applications_id`),
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE,
  FOREIGN KEY (`job_listings_id`) REFERENCES `job_listings`(`job_listings_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

-- Table structure for table `forum_topics`
CREATE TABLE `forum_topics` (
  `forum_topics_id` INT NOT NULL AUTO_INCREMENT,
  `category` VARCHAR(255) NOT NULL,
  `title` VARCHAR(250) NOT NULL,
  `description` TEXT NOT NULL,
  `users_id` INT NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `delete` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`forum_topics_id`),
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `forum_topics`
INSERT INTO `forum_topics` (`forum_topics_id`, `category`, `title`, `description`, `users_id`, `date_created`) VALUES
(2,'Category 2','Sample Topic 2', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit...', 1, '2020-10-15 15:20:51'),
(3, 'Category 3','Sample Topic 3', 'Vivamus gravida nunc orci...', 1, '2020-10-15 15:22:30'),
(4, 'Category 4', 'Sample Topic 4','Lorem Ipsum is simply dummy text of the printing...', 1, '2020-10-16 08:31:45');

-- --------------------------------------------------------

-- Table structure for table `forum_comments`
CREATE TABLE `forum_comments` (
  `forum_comments_id` INT NOT NULL AUTO_INCREMENT,
  `forum_topics_id` INT NOT NULL,
  `comment` TEXT NOT NULL,
  `users_id` INT NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`forum_comments_id`),
  FOREIGN KEY (`forum_topics_id`) REFERENCES `forum_topics`(`forum_topics_id`) ON DELETE CASCADE,
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `forum_comments`
INSERT INTO `forum_comments` (`forum_comments_id`, `forum_topics_id`, `comment`, `users_id`, `date_created`) VALUES
(1, 3, 'Sample updated Comment', 1, '2020-10-15 15:46:03'),
(3, 3, 'Sample', 1, '2020-10-16 08:48:02'),
(5, 2, 'Sample', 1, '2020-10-16 09:49:34');

-- --------------------------------------------------------

-- Table structure for table `events`
CREATE TABLE `events` (
  `events_id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(250) NOT NULL,
  `content` TEXT NOT NULL,
  `schedule` DATETIME NOT NULL,
  `banner` TEXT NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `delete` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`events_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `events`
INSERT INTO `events` (`events_id`, `title`, `content`, `schedule`, `banner`, `date_created`) VALUES
(1, 'Sample Event', '<p style="margin-bottom: 15px; color: rgb(0, 0, 0); font-family: &quot;Open Sans&quot;, Arial, sans-serif; padding: 0px; text-align: justify;">Cras a est hendrerit, egestas urna quis, ullamcorper elit...</p>', '2020-10-16 10:00:00', '1602813060_no-image-available.png', '2020-10-16 09:51:55');

-- --------------------------------------------------------

-- Table structure for table `event_commits`
CREATE TABLE `event_commits` (
  `event_commits_id` INT NOT NULL AUTO_INCREMENT,
  `events_id` INT NOT NULL,
  `users_id` INT NOT NULL,
  `rsvp_status` ENUM('Going','Interested','Declined') NOT NULL,
  PRIMARY KEY (`event_commits_id`),
  FOREIGN KEY (`events_id`) REFERENCES `events`(`events_id`) ON DELETE CASCADE,
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Dumping data for table `event_commits`
INSERT INTO `event_commits` (`event_commits_id`, `events_id`, `users_id`, `rsvp_status`) VALUES
(1, 1, 1, 'Going');

-- --------------------------------------------------------
CREATE INDEX idx_users_id ON users(users_id);
CREATE INDEX idx_event_commits_user ON event_commits(users_id);

-- --------------------------------------------------------
UPDATE user
SET password = '$2y$10$UuzIZrlUj0ury0KCikCjZO5ZiWPH5DAUS1dC8tVKReWQAyzGY9ldi'
WHERE username = 'admin';
-- -------------------------------------------------------------
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
