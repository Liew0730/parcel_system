-- ============================================================
-- Parcel Delivery Management System - Database Schema
-- Engine: MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

CREATE DATABASE IF NOT EXISTS parcel_delivery_system
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE parcel_delivery_system;

-- ------------------------------------------------------------
-- users : login credentials shared by admins and riders
-- ------------------------------------------------------------
CREATE TABLE users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100)        NOT NULL,
    email           VARCHAR(150)        NOT NULL UNIQUE,
    phone           VARCHAR(20)         DEFAULT NULL,
    password_hash   VARCHAR(255)        NOT NULL,
    role            ENUM('admin','rider') NOT NULL DEFAULT 'rider',
    status          ENUM('active','disabled') NOT NULL DEFAULT 'active',
    created_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- riders : extra profile/tracking data for users with role=rider
-- ------------------------------------------------------------
CREATE TABLE riders (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED NOT NULL UNIQUE,
    vehicle_type        VARCHAR(50)  DEFAULT NULL,
    vehicle_plate_no    VARCHAR(30)  DEFAULT NULL,
    profile_photo       VARCHAR(255) DEFAULT NULL,
    availability_status ENUM('online','offline') NOT NULL DEFAULT 'offline',
    last_seen_at        DATETIME     DEFAULT NULL,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_riders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- parcels : delivery job records
-- ------------------------------------------------------------
CREATE TABLE parcels (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tracking_number     VARCHAR(30)  NOT NULL UNIQUE,
    sender_name         VARCHAR(100) NOT NULL,
    sender_phone        VARCHAR(20)  DEFAULT NULL,
    pickup_address       VARCHAR(255) NOT NULL,
    receiver_name       VARCHAR(100) NOT NULL,
    receiver_phone      VARCHAR(20)  NOT NULL,
    delivery_address    VARCHAR(255) NOT NULL,
    parcel_weight_kg     DECIMAL(6,2) DEFAULT NULL,
    parcel_description   VARCHAR(255) DEFAULT NULL,
    rider_id            INT UNSIGNED DEFAULT NULL,
    status              ENUM('pending','out_for_delivery','delivered','failed') NOT NULL DEFAULT 'pending',
    remarks             VARCHAR(500) DEFAULT NULL,
    created_by          INT UNSIGNED NOT NULL,
    created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_parcels_rider   FOREIGN KEY (rider_id)   REFERENCES riders(id) ON DELETE SET NULL,
    CONSTRAINT fk_parcels_creator FOREIGN KEY (created_by) REFERENCES users(id)  ON DELETE RESTRICT,
    INDEX idx_parcels_status (status),
    INDEX idx_parcels_rider (rider_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- parcel_status_history : audit trail of every status change
-- ------------------------------------------------------------
CREATE TABLE parcel_status_history (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parcel_id   INT UNSIGNED NOT NULL,
    old_status  VARCHAR(30)  DEFAULT NULL,
    new_status  VARCHAR(30)  NOT NULL,
    changed_by  INT UNSIGNED NOT NULL,
    remarks     VARCHAR(500) DEFAULT NULL,
    changed_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_history_parcel FOREIGN KEY (parcel_id)  REFERENCES parcels(id) ON DELETE CASCADE,
    CONSTRAINT fk_history_user   FOREIGN KEY (changed_by) REFERENCES users(id)   ON DELETE RESTRICT,
    INDEX idx_history_parcel (parcel_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- rider_locations : GPS ping history (used for live map + route replay)
-- ------------------------------------------------------------
CREATE TABLE rider_locations (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rider_id    INT UNSIGNED NOT NULL,
    latitude    DECIMAL(10,7) NOT NULL,
    longitude   DECIMAL(10,7) NOT NULL,
    accuracy    DECIMAL(8,2)  DEFAULT NULL,
    recorded_at DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_location_rider FOREIGN KEY (rider_id) REFERENCES riders(id) ON DELETE CASCADE,
    INDEX idx_location_rider_time (rider_id, recorded_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- delivery_photos : proof-of-delivery images
-- ------------------------------------------------------------
CREATE TABLE delivery_photos (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    parcel_id   INT UNSIGNED NOT NULL,
    rider_id    INT UNSIGNED NOT NULL,
    photo_path  VARCHAR(255) NOT NULL,
    uploaded_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_photo_parcel FOREIGN KEY (parcel_id) REFERENCES parcels(id) ON DELETE CASCADE,
    CONSTRAINT fk_photo_rider  FOREIGN KEY (rider_id)  REFERENCES riders(id)  ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- activity_logs : generic audit log for login, status changes, etc.
-- ------------------------------------------------------------
CREATE TABLE activity_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    action      VARCHAR(100) NOT NULL,
    description VARCHAR(500) DEFAULT NULL,
    ip_address  VARCHAR(45)  DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_log_user (user_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Seed data: one admin + two sample riders
-- Password for all seed accounts is:  password123
-- Hash generated with PHP password_hash() / bcrypt
-- ------------------------------------------------------------
INSERT INTO users (full_name, email, phone, password_hash, role) VALUES
('System Admin',  'admin@parcelms.com',  '0111111111', '$2b$10$m0hjMiIrTYAz7S4Zz7b2SuCydidYAnqlsZJbg/Az2jOd7un1xcDt6', 'admin'),
('Ahmad Rizal',   'ahmad@parcelms.com',  '0122222222', '$2b$10$m0hjMiIrTYAz7S4Zz7b2SuCydidYAnqlsZJbg/Az2jOd7un1xcDt6', 'rider'),
('Siti Nurhaliza','siti@parcelms.com',   '0133333333', '$2b$10$m0hjMiIrTYAz7S4Zz7b2SuCydidYAnqlsZJbg/Az2jOd7un1xcDt6', 'rider');

INSERT INTO riders (user_id, vehicle_type, vehicle_plate_no, availability_status) VALUES
(2, 'Motorcycle', 'WPU 1234', 'offline'),
(3, 'Van',        'VBA 5678', 'offline');
