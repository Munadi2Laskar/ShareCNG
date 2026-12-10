CREATE DATABASE IF NOT EXISTS sharecng_db;
USE sharecng_db;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    google_id VARCHAR(255) NULL UNIQUE,
    student_id VARCHAR(30) NULL UNIQUE,
    phone VARCHAR(20) NULL,
    password_hash VARCHAR(255) NULL,
    dark_mode TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE routes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    pickup_point VARCHAR(100) NOT NULL,
    dropoff_point VARCHAR(100) NOT NULL,
    estimated_fare INT NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS drivers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    vehicle_number VARCHAR(50) NOT NULL UNIQUE,
    license_number VARCHAR(50) NOT NULL,
    stand_area VARCHAR(100) NOT NULL DEFAULT 'Ambarkhana Stand',
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE rides (
    id INT AUTO_INCREMENT PRIMARY KEY,
    route_id INT NOT NULL,
    creator_id INT NOT NULL,
    
    -- 👇 ADDED HERE 👇
    driver_id INT NULL DEFAULT NULL,
    CONSTRAINT fk_rides_driver FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL,
    -- 👆 ADDED HERE 👆
    
    departure_time DATETIME NOT NULL,
    status ENUM('Open', 'Full', 'Canceled') DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (route_id) REFERENCES routes(id) ON DELETE CASCADE,
    FOREIGN KEY (creator_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE passengers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ride_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_ride_passenger (ride_id, user_id),
    FOREIGN KEY (ride_id) REFERENCES rides(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO routes (pickup_point, dropoff_point, estimated_fare) VALUES
('Metropolitan University Campus', 'Zindabazar', 120),
('Metropolitan University Campus', 'Amberkhana', 150),
('Metropolitan University Campus', 'Subhanighat', 100),
('Zindabazar', 'Metropolitan University Campus', 120);