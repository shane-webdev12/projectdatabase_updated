-- Room Scheduling System (ITE 16) — MySQL setup for XAMPP
-- Optional: the app auto-creates this database and tables on first load (see config/db.php + includes/db_schema.php).
-- Run manually in phpMyAdmin or: mysql -u root < install.sql

CREATE DATABASE IF NOT EXISTS scheduling CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE scheduling;

-- Users table (login / register)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','staff') DEFAULT 'staff',
    reset_token VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Schedules: each row belongs to one user; room double-booking is blocked in PHP
CREATE TABLE IF NOT EXISTS `schedule` (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    instructor VARCHAR(100) NOT NULL DEFAULT '',
    room VARCHAR(50) NOT NULL,
    subject_name VARCHAR(200) NOT NULL,
    subject_code VARCHAR(50) NOT NULL DEFAULT '',
    day VARCHAR(20) NOT NULL,
    date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_schedule_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_schedule_room_date (room, date),
    INDEX idx_schedule_user_date (user_id, date)
);

-- If you already had an old `schedule` table without user_id, run:
-- ALTER TABLE schedule ADD COLUMN user_id INT NULL AFTER id;
-- UPDATE schedule SET user_id = 1 WHERE user_id IS NULL;
-- ALTER TABLE schedule MODIFY user_id INT NOT NULL;
-- ALTER TABLE schedule ADD CONSTRAINT fk_schedule_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;
