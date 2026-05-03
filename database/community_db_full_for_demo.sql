-- Dulag Community Complaint System (CCS)
-- Full demo database for phpMyAdmin import
-- This script is safe to run multiple times for classroom testing.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `community_complaint_system`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;
USE `community_complaint_system`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `complaint_messages`;
DROP TABLE IF EXISTS `proof_attachments`;
DROP TABLE IF EXISTS `complaint_status_history`;
DROP TABLE IF EXISTS `announcement_reactions`;
DROP TABLE IF EXISTS `announcement_comments`;
DROP TABLE IF EXISTS `announcement_images`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `complaint_attachments`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `complaints`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- Users table
CREATE TABLE `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `role` ENUM('admin','officer') NOT NULL DEFAULT 'officer',
  `department` VARCHAR(100) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_username` (`username`),
  UNIQUE KEY `uniq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Complaints table
CREATE TABLE `complaints` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `complaint_number` VARCHAR(20) NOT NULL,
  `complainant_name` VARCHAR(100) NOT NULL,
  `complainant_email` VARCHAR(100) DEFAULT NULL,
  `complainant_phone` VARCHAR(20) DEFAULT NULL,
  `complainant_address` TEXT,
  `subject` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `category` ENUM(
    'waste_management',
    'road_infrastructure',
    'water_supply',
    'electricity',
    'safety_concerns',
    'noise_pollution',
    'public_services',
    'environment',
    'health',
    'other'
  ) NOT NULL,
  `priority` ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
  `status` ENUM('pending','in_progress','under_review','resolved','closed') NOT NULL DEFAULT 'pending',
  `location` VARCHAR(200) DEFAULT NULL,
  `assigned_officer_id` INT DEFAULT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  `resolution_notes` TEXT,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_complaints_number` (`complaint_number`),
  KEY `idx_complaints_status` (`status`),
  KEY `idx_complaints_category` (`category`),
  KEY `idx_complaints_submitted_at` (`submitted_at`),
  KEY `idx_complaints_assigned_officer` (`assigned_officer_id`),
  CONSTRAINT `fk_complaints_assigned_officer`
    FOREIGN KEY (`assigned_officer_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Complaint attachments table
CREATE TABLE `complaint_attachments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `complaint_id` INT NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_type` VARCHAR(50) DEFAULT NULL,
  `file_size` INT DEFAULT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_complaint_attachments_complaint` (`complaint_id`),
  CONSTRAINT `fk_complaint_attachments_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Reviews table
CREATE TABLE `reviews` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `complaint_id` INT NOT NULL,
  `rating` INT DEFAULT NULL,
  `feedback` TEXT,
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_complaint` (`complaint_id`),
  CONSTRAINT `fk_reviews_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chk_reviews_rating` CHECK (`rating` >= 1 AND `rating` <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Announcements table
CREATE TABLE `announcements` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `author_id` INT NOT NULL,
  `is_published` TINYINT(1) NOT NULL DEFAULT 1,
  `priority` ENUM('normal','high') NOT NULL DEFAULT 'normal',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcements_published` (`is_published`),
  KEY `idx_announcements_priority` (`priority`),
  CONSTRAINT `fk_announcements_author`
    FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Announcement images table
CREATE TABLE `announcement_images` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `announcement_id` INT NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcement_images_announcement` (`announcement_id`),
  CONSTRAINT `fk_announcement_images_announcement`
    FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Announcement comments table
CREATE TABLE `announcement_comments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `announcement_id` INT NOT NULL,
  `commenter_name` VARCHAR(100) DEFAULT NULL,
  `commenter_email` VARCHAR(100) DEFAULT NULL,
  `comment_text` TEXT NOT NULL,
  `is_anonymous` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcement_comments_announcement` (`announcement_id`),
  CONSTRAINT `fk_announcement_comments_announcement`
    FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Announcement reactions table
CREATE TABLE `announcement_reactions` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `announcement_id` INT NOT NULL,
  `reaction_type` ENUM('like','heart','wow') NOT NULL,
  `user_ip` VARCHAR(45) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_reaction` (`announcement_id`,`reaction_type`,`user_ip`),
  KEY `idx_announcement_reactions_announcement` (`announcement_id`),
  CONSTRAINT `fk_announcement_reactions_announcement`
    FOREIGN KEY (`announcement_id`) REFERENCES `announcements` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Complaint status history table
CREATE TABLE `complaint_status_history` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `complaint_id` INT NOT NULL,
  `old_status` VARCHAR(50) DEFAULT NULL,
  `new_status` VARCHAR(50) NOT NULL,
  `changed_by` INT NOT NULL,
  `notes` TEXT,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_status_history_complaint` (`complaint_id`),
  KEY `idx_status_history_changed_by` (`changed_by`),
  CONSTRAINT `fk_status_history_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_status_history_changed_by`
    FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Proof attachments table
CREATE TABLE `proof_attachments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `complaint_id` INT NOT NULL,
  `status_history_id` INT NOT NULL,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_type` VARCHAR(50) DEFAULT NULL,
  `file_size` INT DEFAULT NULL,
  `description` TEXT,
  `uploaded_by` INT NOT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_proof_attachments_complaint` (`complaint_id`),
  KEY `idx_proof_attachments_status_history` (`status_history_id`),
  KEY `idx_proof_attachments_uploaded_by` (`uploaded_by`),
  CONSTRAINT `fk_proof_attachments_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_proof_attachments_status_history`
    FOREIGN KEY (`status_history_id`) REFERENCES `complaint_status_history` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_proof_attachments_uploaded_by`
    FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Chat/messages table (used by review/admin chat pages)
CREATE TABLE `complaint_messages` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `complaint_id` INT NOT NULL,
  `sender_type` ENUM('user','admin') NOT NULL,
  `sender_id` INT DEFAULT NULL,
  `message` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_complaint_created` (`complaint_id`,`created_at`),
  CONSTRAINT `fk_cm_complaint`
    FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed users
-- Passwords for demo:
-- admin   / OneDulag
-- officer1 / officer123
INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `department`, `phone`, `is_active`) VALUES
(1, 'admin', 'admin@dulag.gov.ph', '$2y$10$3ys/ZudYMftcFTkUubbo.OMMZdT2o7QLYi0lkVJyZTUOtt8Nc97iG', 'System Administrator', 'admin', 'IT Department', '09170000001', 1),
(2, 'officer1', 'officer1@dulag.gov.ph', '$2y$10$LE4CWdoaQKSieqYw.7VcU.fAbu3F4oyhUUz8tE6V56UmkoWl3.9G2', 'Juan Dela Cruz', 'officer', 'Public Services', '09170000002', 1);

-- Seed complaints
INSERT INTO `complaints`
(`id`, `complaint_number`, `complainant_name`, `complainant_email`, `complainant_phone`, `complainant_address`, `subject`, `description`, `category`, `priority`, `status`, `location`, `assigned_officer_id`, `submitted_at`, `updated_at`, `resolved_at`, `resolution_notes`)
VALUES
(1, 'CCS-2026-0001', 'Maria Santos', 'maria@example.com', '09171234567', 'Brgy. Rawis, Dulag', 'Missed garbage collection', 'Garbage truck did not pass in our area for 2 weeks.', 'waste_management', 'high', 'in_progress', 'Brgy. Rawis, Dulag', 2, NOW() - INTERVAL 3 DAY, NOW() - INTERVAL 1 DAY, NULL, NULL),
(2, 'CCS-2026-0002', 'Pedro Reyes', 'pedro@example.com', '09179876543', 'Brgy. Poblacion, Dulag', 'Broken street light', 'Street light near the waiting shed is not working at night.', 'public_services', 'medium', 'pending', 'Poblacion, Dulag', NULL, NOW() - INTERVAL 2 DAY, NOW() - INTERVAL 2 DAY, NULL, NULL),
(3, 'CCS-2026-0003', 'Ana Villanueva', 'ana@example.com', '09174561234', 'Brgy. Salvacion, Dulag', 'Water interruption', 'No water supply in our zone since yesterday morning.', 'water_supply', 'urgent', 'resolved', 'Brgy. Salvacion, Dulag', 2, NOW() - INTERVAL 7 DAY, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 1 DAY, 'Issue coordinated with local water district and pressure restored.');

-- Seed announcements
INSERT INTO `announcements` (`id`, `title`, `content`, `author_id`, `is_published`, `priority`, `created_at`, `updated_at`) VALUES
(1, 'Welcome to the Community Complaint System', 'We are pleased to launch our online CCS platform for residents of Dulag. You may now submit concerns directly and track updates.', 1, 1, 'high', NOW() - INTERVAL 10 DAY, NOW() - INTERVAL 10 DAY),
(2, 'Waste Collection Reminder', 'Regular collection schedule: Tuesday and Friday, 6:00 AM to 12:00 PM. Please segregate biodegradable and non-biodegradable waste.', 1, 1, 'normal', NOW() - INTERVAL 4 DAY, NOW() - INTERVAL 4 DAY);

-- Seed one status history + proof
INSERT INTO `complaint_status_history` (`id`, `complaint_id`, `old_status`, `new_status`, `changed_by`, `notes`, `changed_at`) VALUES
(1, 1, 'pending', 'in_progress', 1, 'Assigned to officer for site validation.', NOW() - INTERVAL 1 DAY),
(2, 3, 'in_progress', 'resolved', 2, 'Resolved after coordination with water district.', NOW() - INTERVAL 1 DAY);

INSERT INTO `proof_attachments` (`complaint_id`, `status_history_id`, `file_name`, `file_path`, `file_type`, `file_size`, `description`, `uploaded_by`) VALUES
(3, 2, 'restoration_report.jpg', 'assets/uploads/proofs/restoration_report.jpg', 'image/jpeg', 245000, 'Photo evidence after water service restoration.', 2);

-- Seed one review
INSERT INTO `reviews` (`complaint_id`, `rating`, `feedback`, `is_anonymous`, `submitted_at`) VALUES
(3, 5, 'Thank you for the quick action. Water supply is back.', 0, NOW() - INTERVAL 12 HOUR);

-- Seed one chat thread
INSERT INTO `complaint_messages` (`complaint_id`, `sender_type`, `sender_id`, `message`, `created_at`) VALUES
(1, 'user', NULL, 'Good day, any update on our garbage collection complaint?', NOW() - INTERVAL 20 HOUR),
(1, 'admin', 1, 'We have assigned an officer and are checking the route logs.', NOW() - INTERVAL 18 HOUR),
(1, 'admin', 2, 'Inspection scheduled tomorrow morning. We will update this thread.', NOW() - INTERVAL 6 HOUR);
