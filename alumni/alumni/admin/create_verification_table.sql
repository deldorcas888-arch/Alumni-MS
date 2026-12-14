-- Create email verification table for alumni accounts
CREATE TABLE IF NOT EXISTS `email_verifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `users_id` int(11) NOT NULL,
  `email` varchar(250) NOT NULL,
  `verification_token` varchar(255) NOT NULL,
  `is_verified` tinyint(1) DEFAULT 0,
  `expires_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `verified_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_id` (`users_id`),
  UNIQUE KEY `verification_token` (`verification_token`),
  KEY `email` (`email`),
  FOREIGN KEY (`users_id`) REFERENCES `users`(`users_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add verification_status column to users table if it doesn't exist
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `verification_status` ENUM('Pending', 'Verified', 'Expired') DEFAULT 'Pending' AFTER `account_status`;

-- Add email_verified column to users table if it doesn't exist
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `email_verified` tinyint(1) DEFAULT 0 AFTER `verification_status`;
