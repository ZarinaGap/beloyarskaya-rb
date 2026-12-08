CREATE DATABASE IF NOT EXISTS beloyarskaya_rb 
    DEFAULT CHARACTER SET utf8mb4 
    COLLATE utf8mb4_unicode_ci;

USE beloyarskaya_rb;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    birth_date DATE NOT NULL,
    oms_number CHAR(16) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name_short VARCHAR(60) NOT NULL,
    full_name_long VARCHAR(100) NOT NULL,
    department VARCHAR(80) NOT NULL,
    specialty VARCHAR(80) NOT NULL,
    category VARCHAR(40) DEFAULT 'без категории',
    office VARCHAR(60) DEFAULT NULL,
    registry_phone VARCHAR(40) DEFAULT NULL,
    rating TINYINT DEFAULT 3
) ENGINE=InnoDB;

CREATE TABLE schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    slot_date DATE NOT NULL,
    time_start TIME NOT NULL,
    time_end TIME NOT NULL,
    total_places TINYINT NOT NULL DEFAULT 10,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    status ENUM('записан','отменён','принят') DEFAULT 'записан',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (schedule_id) REFERENCES schedule(id) ON DELETE CASCADE
) ENGINE=InnoDB;