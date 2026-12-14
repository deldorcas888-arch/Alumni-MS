-- First, check if the table exists
CREATE TABLE IF NOT EXISTS `job_listings` (
  `job_listings_id` INT NOT NULL AUTO_INCREMENT,
  `company` VARCHAR(250) NOT NULL,
  `company_website` VARCHAR(255) DEFAULT NULL,
  `company_description` TEXT DEFAULT NULL,
  `job_title` VARCHAR(255) NOT NULL,
  `job_type` ENUM('Full-time', 'Part-time', 'Contract', 'Internship', 'Temporary') DEFAULT 'Full-time',
  `location` VARCHAR(255) NOT NULL,
  `salary_range` VARCHAR(100) DEFAULT NULL,
  `description` TEXT NOT NULL,
  `requirements` TEXT DEFAULT NULL,
  `benefits` TEXT DEFAULT NULL,
  `application_deadline` DATE DEFAULT NULL,
  `contact_email` VARCHAR(255) DEFAULT NULL,
  `application_instructions` TEXT DEFAULT NULL,
  `status` ENUM('Draft', 'Published', 'Closed') DEFAULT 'Draft',
  `users_id` INT NOT NULL,
  `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `delete` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`job_listings_id`),
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add any missing columns if the table already exists
ALTER TABLE `job_listings`
ADD COLUMN IF NOT EXISTS `company_website` VARCHAR(255) DEFAULT NULL AFTER `company`,
ADD COLUMN IF NOT EXISTS `company_description` TEXT DEFAULT NULL AFTER `company_website`,
ADD COLUMN IF NOT EXISTS `job_type` ENUM('Full-time', 'Part-time', 'Contract', 'Internship', 'Temporary') DEFAULT 'Full-time' AFTER `job_title`,
ADD COLUMN IF NOT EXISTS `salary_range` VARCHAR(100) DEFAULT NULL AFTER `location`,
ADD COLUMN IF NOT EXISTS `requirements` TEXT DEFAULT NULL AFTER `description`,
ADD COLUMN IF NOT EXISTS `benefits` TEXT DEFAULT NULL AFTER `requirements`,
ADD COLUMN IF NOT EXISTS `application_deadline` DATE DEFAULT NULL AFTER `benefits`,
ADD COLUMN IF NOT EXISTS `contact_email` VARCHAR(255) DEFAULT NULL AFTER `application_deadline`,
ADD COLUMN IF NOT EXISTS `application_instructions` TEXT DEFAULT NULL AFTER `contact_email`,
ADD COLUMN IF NOT EXISTS `status` ENUM('Draft', 'Published', 'Closed') DEFAULT 'Draft' AFTER `application_instructions`;
