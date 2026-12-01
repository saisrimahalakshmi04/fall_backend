-- Phase 3 CCTV Camera Enhancements Migration
USE `fall`;

-- 1. description column
SET @dbname = DATABASE();
SET @tablename = 'cctv_cameras';

SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'description') > 0,
  'SELECT 1',
  'ALTER TABLE cctv_cameras ADD COLUMN description TEXT NULL AFTER room_name'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 2. hls_stream_url column
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'hls_stream_url') > 0,
  'SELECT 1',
  'ALTER TABLE cctv_cameras ADD COLUMN hls_stream_url TEXT NULL AFTER stream_type'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 3. last_error column
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'last_error') > 0,
  'SELECT 1',
  'ALTER TABLE cctv_cameras ADD COLUMN last_error TEXT NULL AFTER connection_status'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 4. fps column
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'fps') > 0,
  'SELECT 1',
  'ALTER TABLE cctv_cameras ADD COLUMN fps INT DEFAULT 15 AFTER last_error'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 5. resolution column
SET @preparedStatement = (SELECT IF(
  (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'resolution') > 0,
  'SELECT 1',
  'ALTER TABLE cctv_cameras ADD COLUMN resolution VARCHAR(50) DEFAULT "1280x720" AFTER fps'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;
