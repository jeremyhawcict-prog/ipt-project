-- ============================================================
-- MediQueue — Clinic Appointment & Booking System
-- Complete Database Schema + Seed Data
-- Compatible with ByetHost MySQL / phpMyAdmin Import
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+08:00";
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. USERS
-- ============================================================
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `role` ENUM('patient','doctor','staff','admin') NOT NULL DEFAULT 'patient',
  `profile_photo` VARCHAR(255) DEFAULT 'default.png',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `email_verified_at` DATETIME DEFAULT NULL,
  `email_verification_token` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. DOCTOR PROFILES
-- ============================================================
CREATE TABLE IF NOT EXISTS `doctor_profiles` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `specialization` VARCHAR(100) DEFAULT NULL,
  `bio` TEXT DEFAULT NULL,
  `years_experience` INT NOT NULL DEFAULT 0,
  `clinic_address` VARCHAR(255) DEFAULT NULL,
  `consultation_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `available_days` JSON DEFAULT NULL COMMENT 'e.g. ["Monday","Wednesday","Friday"]',
  `consultation_duration` INT NOT NULL DEFAULT 30 COMMENT 'Duration in minutes',
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_dp_user` (`user_id`),
  CONSTRAINT `fk_dp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. TIME SLOTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `time_slots` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `doctor_id` INT NOT NULL,
  `slot_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `is_available` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_slot` (`doctor_id`, `slot_date`, `start_time`),
  KEY `idx_ts_doctor` (`doctor_id`),
  KEY `idx_ts_date` (`slot_date`),
  CONSTRAINT `fk_ts_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. APPOINTMENTS
-- ============================================================
CREATE TABLE IF NOT EXISTS `appointments` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `slot_id` INT NOT NULL,
  `appointment_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `status` ENUM('pending','confirmed','completed','cancelled','rescheduled','no_show') NOT NULL DEFAULT 'pending',
  `visit_type` VARCHAR(50) DEFAULT NULL,
  `reason_for_visit` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_app_patient` (`patient_id`),
  KEY `idx_app_doctor` (`doctor_id`),
  KEY `idx_app_slot` (`slot_id`),
  KEY `idx_app_date` (`appointment_date`),
  CONSTRAINT `fk_app_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_app_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_app_slot` FOREIGN KEY (`slot_id`) REFERENCES `time_slots` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. PATIENT RECORDS
-- ============================================================
CREATE TABLE IF NOT EXISTS `patient_records` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `appointment_id` INT NOT NULL,
  `diagnosis` TEXT DEFAULT NULL,
  `prescription` TEXT DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `visit_date` DATE NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pr_patient` (`patient_id`),
  KEY `idx_pr_doctor` (`doctor_id`),
  KEY `idx_pr_appointment` (`appointment_id`),
  CONSTRAINT `fk_pr_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_pr_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_pr_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. FEEDBACK
-- ============================================================
CREATE TABLE IF NOT EXISTS `feedback` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `patient_id` INT NOT NULL,
  `doctor_id` INT NOT NULL,
  `appointment_id` INT NOT NULL,
  `rating` TINYINT NOT NULL,
  `comments` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_feedback_appointment` (`appointment_id`),
  KEY `idx_fb_patient` (`patient_id`),
  KEY `idx_fb_doctor` (`doctor_id`),
  CONSTRAINT `fk_fb_patient` FOREIGN KEY (`patient_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_fb_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_fb_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`),
  CONSTRAINT `chk_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. NOTIFICATIONS
-- ============================================================
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `appointment_id` INT DEFAULT NULL,
  `type` ENUM('email','sms','system') NOT NULL DEFAULT 'email',
  `subject` VARCHAR(255) DEFAULT NULL,
  `message` TEXT DEFAULT NULL,
  `status` ENUM('sent','failed','pending') NOT NULL DEFAULT 'pending',
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `sent_at` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`),
  KEY `idx_notif_appointment` (`appointment_id`),
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_notif_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. PASSWORD RESETS
-- ============================================================
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pr_email` (`email`),
  KEY `idx_pr_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 9. AUDIT LOGS
-- ============================================================
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(50) DEFAULT NULL COMMENT 'e.g. appointment, user, feedback',
  `entity_id` INT DEFAULT NULL,
  `details` TEXT DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_al_user` (`user_id`),
  KEY `idx_al_action` (`action`),
  KEY `idx_al_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 10. CLINIC SETTINGS (key-value store)
-- ============================================================
CREATE TABLE IF NOT EXISTS `clinic_settings` (
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `clinic_settings` (`setting_key`, `setting_value`) VALUES
('clinic_name', 'MediQueue Clinic'),
('clinic_address', 'Bulacan State University, City of Malolos, Bulacan'),
('clinic_phone', '(044) 919-7800'),
('clinic_email', 'clinic@mediqueue.com'),
('operating_hours_start', '09:00'),
('operating_hours_end', '17:00'),
('lunch_break_start', '12:00'),
('lunch_break_end', '13:00'),
('default_slot_duration', '30'),
('max_advance_booking_days', '30'),
('cancellation_window_hours', '24');

-- ============================================================
-- SEED DATA
-- ============================================================

-- --------------------------------------------------------
-- USERS  (password for ALL seed users is 'Admin@1234')
-- Hash generated via PHP password_hash('Admin@1234', PASSWORD_DEFAULT)
-- --------------------------------------------------------
INSERT IGNORE INTO `users` (`id`, `full_name`, `email`, `password_hash`, `phone`, `role`, `profile_photo`, `is_active`, `created_at`) VALUES
(1,  'System Admin',        'admin@mediqueue.com',        '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000001', 'admin',   'default.png', 1, NOW()),
(2,  'Dr. Ana Reyes',       'ana.reyes@mediqueue.com',    '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000002', 'doctor',  'default.png', 1, NOW()),
(3,  'Dr. Marco Santos',    'marco.santos@mediqueue.com', '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000003', 'doctor',  'default.png', 1, NOW()),
(4,  'Dr. Liza Cruz',       'liza.cruz@mediqueue.com',    '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000004', 'doctor',  'default.png', 1, NOW()),
(5,  'Maria Clara Dela Cruz','maria.clara@gmail.com',     '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000005', 'patient', 'default.png', 1, NOW()),
(6,  'Juan Carlos Reyes',   'juan.carlos@gmail.com',      '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000006', 'patient', 'default.png', 1, NOW()),
(7,  'Angelica Mae Tan',    'angelica.tan@gmail.com',     '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000007', 'patient', 'default.png', 1, NOW()),
(8,  'Jose Rizal Bautista', 'jose.bautista@gmail.com',    '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000008', 'patient', 'default.png', 1, NOW()),
(9,  'Sofia Isabel Garcia', 'sofia.garcia@gmail.com',     '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000009', 'patient', 'default.png', 1, NOW()),
(10, 'Jeremy Admin',        'jeremy.admin@mediqueue.com', '$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000010', 'admin',   'default.png', 1, NOW()),
(11, 'Dr. Jeremy Santos',   'jeremy.doctor@mediqueue.com','$2y$10$8KzVMPHq3xL9Rz1hN6dBaeGY0mJdH0fXJ2v8pIeQWZKzYt4RiFXi6', '09170000011', 'doctor',  'default.png', 1, NOW());

-- --------------------------------------------------------
-- DOCTOR PROFILES
-- --------------------------------------------------------
INSERT IGNORE INTO `doctor_profiles` (`user_id`, `specialization`, `bio`, `years_experience`, `clinic_address`, `consultation_fee`, `available_days`, `consultation_duration`) VALUES
(2, 'General Medicine',  'Dr. Ana Reyes is a board-certified general practitioner with extensive experience in primary care, preventive medicine, and chronic disease management.', 12, 'Room 201, MediQueue Clinic, Quezon City', 500.00, '["Monday","Tuesday","Wednesday","Thursday","Friday"]', 30),
(3, 'Pediatrics',        'Dr. Marco Santos specializes in pediatric care including newborn health, childhood immunizations, and adolescent medicine.', 8,  'Room 305, MediQueue Clinic, Quezon City', 600.00, '["Monday","Wednesday","Friday"]', 30),
(4, 'Dermatology',       'Dr. Liza Cruz is a dermatology specialist focused on skin disorders, cosmetic dermatology, and laser treatments.', 10, 'Room 410, MediQueue Clinic, Quezon City', 750.00, '["Tuesday","Thursday","Saturday"]', 30),
(11, 'Internal Medicine', 'Dr. Jeremy Santos is an internal medicine specialist with expertise in diagnostics, chronic illness management, and preventive healthcare.', 6, 'Room 502, MediQueue Clinic, Quezon City', 550.00, '["Monday","Tuesday","Thursday","Friday"]', 30);

-- --------------------------------------------------------
-- TIME SLOTS
-- Run fix_slots_all.php after importing this schema to generate slots.
-- --------------------------------------------------------

-- --------------------------------------------------------
-- APPOINTMENTS  (8 sample: mixed statuses)
-- We reference specific slot IDs; slots 1-14 are doctor 2 day 0
-- --------------------------------------------------------
INSERT IGNORE INTO `appointments` (`id`, `patient_id`, `doctor_id`, `slot_id`, `appointment_date`, `start_time`, `status`, `reason_for_visit`, `notes`, `created_at`) VALUES
(1, 5, 2,  1, CURDATE(), '09:00:00', 'completed',  'Routine check-up and blood pressure monitoring', 'Patient vitals normal. Advised follow-up in 2 weeks.', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 6, 2,  2, CURDATE(), '09:30:00', 'completed',  'Persistent cough for 5 days',                   'Prescribed antibiotics. Rest advised.',               DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 7, 3, 15, CURDATE(), '09:00:00', 'completed',  'Child vaccination — 6-month schedule',            'Vaccines administered. No adverse reactions observed.', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(4, 8, 4, 29, CURDATE(), '09:00:00', 'confirmed',  'Skin rash on forearms and neck',                  NULL,                                                   DATE_SUB(NOW(), INTERVAL 1 DAY)),
(5, 9, 2,  3, CURDATE(), '10:00:00', 'pending',    'Follow-up for hypertension medication',           NULL,                                                   NOW()),
(6, 5, 3, 16, CURDATE(), '09:30:00', 'pending',    'Pediatric consultation for daughter',              NULL,                                                   NOW()),
(7, 6, 4, 30, CURDATE(), '09:30:00', 'cancelled',  'Acne treatment consultation',                     'Patient requested cancellation — scheduling conflict.', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(8, 7, 2,  4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:30:00', 'rescheduled', 'Headache and dizziness', 'Rescheduled from previous week.',                     DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Mark booked slots as unavailable
UPDATE `time_slots` SET `is_available` = 0 WHERE `id` IN (1, 2, 3, 4, 15, 16, 29, 30);

-- --------------------------------------------------------
-- PATIENT RECORDS  (for the 3 completed appointments)
-- --------------------------------------------------------
INSERT IGNORE INTO `patient_records` (`patient_id`, `doctor_id`, `appointment_id`, `diagnosis`, `prescription`, `notes`, `visit_date`) VALUES
(5, 2, 1, 'Hypertension Stage 1 — well-controlled',       'Amlodipine 5mg once daily, Losartan 50mg once daily',         'Blood pressure 130/85. Continue current medication. Schedule follow-up in 14 days.', CURDATE()),
(6, 2, 2, 'Acute Upper Respiratory Tract Infection',       'Amoxicillin 500mg TID x 7 days, Paracetamol 500mg PRN',      'Chest X-ray clear. Advised adequate fluid intake and rest for 3–5 days.',             CURDATE()),
(7, 3, 3, 'Well-child visit — 6 months, healthy infant',   'Pentavalent vaccine dose 3 administered, Oral Polio Vaccine', 'No adverse reactions. Weight and height within normal range. Next visit at 9 months.', CURDATE());

-- --------------------------------------------------------
-- FEEDBACK  (4 entries for completed/past appointments)
-- --------------------------------------------------------
INSERT IGNORE INTO `feedback` (`patient_id`, `doctor_id`, `appointment_id`, `rating`, `comments`) VALUES
(5, 2, 1, 5, 'Dr. Reyes was very thorough and kind. She explained everything clearly and made me feel at ease. Highly recommended!'),
(6, 2, 2, 4, 'Good consultation overall. The wait time was reasonable and the treatment worked well. Will visit again.'),
(7, 3, 3, 5, 'Dr. Santos is amazing with kids! My baby was calm the entire time. Very professional and patient.'),
(8, 4, 4, 4, 'Dr. Cruz diagnosed my skin condition quickly. The clinic was clean and well-organized.');

SET FOREIGN_KEY_CHECKS = 1;
COMMIT;
