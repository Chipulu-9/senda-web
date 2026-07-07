CREATE DATABASE IF NOT EXISTS senda_inventory CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE senda_inventory;

DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS management_records;
DROP TABLE IF EXISTS deliveries;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS lecturers;
DROP TABLE IF EXISTS stores_staff;
DROP TABLE IF EXISTS deliverers;
DROP TABLE IF EXISTS receivers;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'manager', 'stores_staff') NOT NULL DEFAULT 'stores_staff',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value VARCHAR(255) NOT NULL
);

CREATE TABLE deliverers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE receivers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE stores_staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE lecturers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE deliveries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    laptop_no INT NOT NULL UNIQUE,
    brand VARCHAR(50) NOT NULL,
    serial_no CHAR(10) NOT NULL UNIQUE,
    model VARCHAR(100) NOT NULL,
    deliverer VARCHAR(100) NOT NULL,
    receiver VARCHAR(100) NOT NULL,
    delivery_date DATE NOT NULL,
    delivery_time TIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE management_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    delivery_id INT NOT NULL,
    stores_personnel VARCHAR(100) NOT NULL,
    member_of_staff VARCHAR(100) NOT NULL,
    date_issued_out DATE NOT NULL,
    time_issued_out TIME NOT NULL,
    date_issued_in DATE NULL,
    time_issued_in TIME NULL,
    status ENUM('ISSUED', 'RETURNED') NOT NULL DEFAULT 'ISSUED',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_management_delivery
        FOREIGN KEY (delivery_id) REFERENCES deliveries(id)
        ON DELETE CASCADE
);

CREATE TABLE audit_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    username VARCHAR(50) NOT NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NOT NULL,
    entity_id INT NULL,
    details TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE INDEX idx_deliveries_brand ON deliveries(brand);
CREATE INDEX idx_management_status ON management_records(status);
CREATE INDEX idx_management_staff ON management_records(member_of_staff);
CREATE INDEX idx_management_stores ON management_records(stores_personnel);
CREATE INDEX idx_audit_created ON audit_log(created_at);

INSERT INTO settings (setting_key, setting_value) VALUES
('penalty_hours', '8'),
('penalty_fee', '100'),
('apple_penalty_fee', '200'),
('lecture_alert_threshold', '2'),
('stores_alert_threshold', '4'),
('manager_alert_threshold', '6');
