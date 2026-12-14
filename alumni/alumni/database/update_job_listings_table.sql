-- Add new columns to job_listings table if they don't exist
ALTER TABLE `job_listings`
ADD COLUMN IF NOT EXISTS `company_website` VARCHAR(255) DEFAULT NULL AFTER `company`,
ADD COLUMN IF NOT EXISTS `company_description` TEXT DEFAULT NULL AFTER `company_website`,
ADD COLUMN IF NOT EXISTS `job_type` ENUM('Full-time', 'Part-time', 'Contract', 'Internship', 'Temporary') DEFAULT NULL AFTER `job_title`,
ADD COLUMN IF NOT EXISTS `salary_range` VARCHAR(100) DEFAULT NULL AFTER `location`,
ADD COLUMN IF NOT EXISTS `requirements` TEXT DEFAULT NULL AFTER `description`,
ADD COLUMN IF NOT EXISTS `benefits` TEXT DEFAULT NULL AFTER `requirements`,
ADD COLUMN IF NOT EXISTS `application_deadline` DATE DEFAULT NULL AFTER `benefits`,
ADD COLUMN IF NOT EXISTS `contact_email` VARCHAR(255) DEFAULT NULL AFTER `application_deadline`,
ADD COLUMN IF NOT EXISTS `application_instructions` TEXT DEFAULT NULL AFTER `contact_email`,
ADD COLUMN IF NOT EXISTS `status` ENUM('Draft', 'Published', 'Closed') DEFAULT 'Draft' AFTER `application_instructions`;
