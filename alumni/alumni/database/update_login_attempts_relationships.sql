-- Update login_attempts table to add user_id and establish relationship with users table

-- Add user_id column (nullable for backward compatibility)
ALTER TABLE `login_attempts` 
ADD COLUMN `user_id` INT NULL AFTER `id`,
ADD INDEX `idx_user_id` (`user_id`);

-- Add foreign key constraint
ALTER TABLE `login_attempts`
ADD CONSTRAINT `fk_login_attempts_user`
FOREIGN KEY (`user_id`) 
REFERENCES `users` (`users_id`)
ON DELETE SET NULL
ON UPDATE CASCADE;

-- Update existing login attempts to link to users
UPDATE login_attempts la
JOIN users u ON la.email = u.email
SET la.user_id = u.users_id
WHERE la.user_id IS NULL;

-- Update the create_login_attempts_table.sql file for future installations
-- This is just for reference, you'll need to manually update the file
/*
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempt_time` datetime NOT NULL,
  `method` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ip_address` (`ip_address`),
  KEY `email` (`email`),
  KEY `attempt_time` (`attempt_time`),
  KEY `idx_user_id` (`user_id`),
  CONSTRAINT `fk_login_attempts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`users_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
*/
