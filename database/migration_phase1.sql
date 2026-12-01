-- ========================================================
-- Phase 1 Safe Database Migration for Fall Detection System
-- Database: fall
-- Preserves all existing tables, rows, constraints and columns.
-- ========================================================

USE `fall`;

-- 1. Extend `users` table with FCM token, device registration support, and updated_at
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `role` ENUM('PATIENT', 'CAREGIVER') NOT NULL DEFAULT 'PATIENT',
  ADD COLUMN IF NOT EXISTS `fcm_token` VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

-- 2. Extend `fall_records` table with incident lifecycle, CCTV source, and resolution tracking
ALTER TABLE `fall_records`
  ADD COLUMN IF NOT EXISTS `source_type` VARCHAR(50) NOT NULL DEFAULT 'PHONE_CAMERA',
  ADD COLUMN IF NOT EXISTS `camera_id` INT NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `acknowledged_by` VARCHAR(120) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `acknowledged_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `resolved_by` VARCHAR(120) NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `resolved_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS `resolution_notes` TEXT NULL DEFAULT NULL;

-- 3. Add index on `incident_id` in `fall_records` for fast lookup and duplicate prevention
SET @index_exists = (
    SELECT COUNT(1)
    FROM INFORMATION_SCHEMA.STATISTICS
    WHERE TABLE_SCHEMA = 'fall'
      AND TABLE_NAME = 'fall_records'
      AND INDEX_NAME = 'idx_incident_id'
);
SET @sql = IF(@index_exists = 0, 'ALTER TABLE `fall_records` ADD INDEX `idx_incident_id` (`incident_id`)', 'SELECT "idx_incident_id already exists"');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4. Create `cctv_cameras` table for camera registration, locations, connection status & RTSP streams
CREATE TABLE IF NOT EXISTS `cctv_cameras` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_email` VARCHAR(100) NOT NULL,
  `camera_name` VARCHAR(100) NOT NULL,
  `room_name` VARCHAR(100) NOT NULL,
  `rtsp_url` TEXT NOT NULL,
  `stream_type` VARCHAR(50) NOT NULL DEFAULT 'RTSP',
  `connection_status` ENUM('CONNECTED', 'DISCONNECTED', 'ERROR', 'CONNECTING') NOT NULL DEFAULT 'DISCONNECTED',
  `ip_address` VARCHAR(50) DEFAULT NULL,
  `port` INT DEFAULT 554,
  `username` VARCHAR(100) DEFAULT NULL,
  `password` VARCHAR(255) DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_heartbeat` TIMESTAMP NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_cctv_user` (`user_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Create `user_devices` table for device registration & FCM token management
CREATE TABLE IF NOT EXISTS `user_devices` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_email` VARCHAR(100) NOT NULL,
  `device_id` VARCHAR(100) NOT NULL,
  `device_name` VARCHAR(100) DEFAULT NULL,
  `device_type` VARCHAR(50) DEFAULT 'Android',
  `fcm_token` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) DEFAULT 1,
  `last_active` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_user_device` (`user_email`, `device_id`),
  KEY `idx_ud_user` (`user_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
