-- Cơ sở dữ liệu Hệ thống Quản lý Nhân sự & Chấm công Thông minh AI
-- Nhóm 14 - Lớp NCKH25PM - Trường Đại học An Giang
-- Bảng mã: utf8mb4_unicode_ci (Hỗ trợ đầy đủ tiếng Việt có dấu)

CREATE DATABASE IF NOT EXISTS `smart_hrm_nhom14`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `smart_hrm_nhom14`;

CREATE TABLE IF NOT EXISTS `employees` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employee_id` VARCHAR(20) NOT NULL UNIQUE,
  `full_name` VARCHAR(120) NOT NULL,
  `department` VARCHAR(80) NOT NULL,
  `branch_id` VARCHAR(20) NOT NULL DEFAULT 'BR-01',
  `role` VARCHAR(30) NOT NULL DEFAULT 'EMPLOYEE',
  `shift_start` VARCHAR(10) NOT NULL DEFAULT '08:00',
  `face_embedding` TEXT NOT NULL,
  `custom_attributes` JSON NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_branch` (`branch_id`),
  INDEX `idx_department` (`department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `event_id` VARCHAR(64) NOT NULL UNIQUE,
  `employee_id` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `branch_id` VARCHAR(20) NOT NULL DEFAULT 'BR-01',
  `device_id` VARCHAR(50) NOT NULL DEFAULT 'EDGE-KIOSK-01',
  `check_type` VARCHAR(20) NOT NULL DEFAULT 'CHECK_IN',
  `similarity` DECIMAL(5,4) NOT NULL,
  `liveness_score` DECIMAL(5,4) NOT NULL DEFAULT 0.9800,
  `latency_ms` DECIMAL(6,2) NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT 'ON_TIME',
  `check_date` DATE NOT NULL,
  `checked_at` DATETIME NOT NULL,
  INDEX `idx_emp_date_type` (`employee_id`, `check_date`, `check_type`),
  INDEX `idx_status_date` (`status`, `check_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exception_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `employee_id` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `device_id` VARCHAR(50) NOT NULL DEFAULT 'EDGE-KIOSK-01',
  `reason` TEXT NOT NULL,
  `approval_stage` VARCHAR(30) NOT NULL DEFAULT 'PENDING_MANAGER',
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
