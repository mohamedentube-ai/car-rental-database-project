CREATE DATABASE IF NOT EXISTS car_rental_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE car_rental_db;

CREATE TABLE office (
    office_id INT AUTO_INCREMENT PRIMARY KEY,
    office_name VARCHAR(100) NOT NULL,
    country VARCHAR(60) NOT NULL,
    city VARCHAR(60) NOT NULL,
    phone VARCHAR(30) NOT NULL
);

CREATE TABLE car (
    plate_id VARCHAR(20) PRIMARY KEY,
    office_id INT NOT NULL,
    brand VARCHAR(50) NOT NULL,
    model VARCHAR(50) NOT NULL,
    year YEAR NOT NULL,
    color VARCHAR(30) NOT NULL,
    transmission ENUM('Automatic', 'Manual') NOT NULL,
    daily_rate DECIMAL(10,2) NOT NULL,
    status ENUM('Active', 'Out of Service', 'Rented') NOT NULL DEFAULT 'Active',
    FOREIGN KEY (office_id) REFERENCES office(office_id) ON UPDATE CASCADE ON DELETE RESTRICT
);

CREATE TABLE customer (
    customer_id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    license_no VARCHAR(50) NOT NULL UNIQUE,
    country VARCHAR(60) NOT NULL
);

CREATE TABLE admin (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL
);

CREATE TABLE reservation (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    plate_id VARCHAR(20) NOT NULL,
    pickup_office_id INT NOT NULL,
    return_office_id INT NOT NULL,
    reservation_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    pickup_date DATE NOT NULL,
    return_date DATE NOT NULL,
    total_cost DECIMAL(10,2) NOT NULL,
    status ENUM('Confirmed', 'Picked Up', 'Returned', 'Cancelled') NOT NULL DEFAULT 'Confirmed',
    FOREIGN KEY (customer_id) REFERENCES customer(customer_id) ON DELETE RESTRICT,
    FOREIGN KEY (plate_id) REFERENCES car(plate_id) ON UPDATE CASCADE ON DELETE RESTRICT,
    FOREIGN KEY (pickup_office_id) REFERENCES office(office_id) ON DELETE RESTRICT,
    FOREIGN KEY (return_office_id) REFERENCES office(office_id) ON DELETE RESTRICT,
    CHECK (return_date >= pickup_date)
);

CREATE TABLE payment (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    payment_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    amount DECIMAL(10,2) NOT NULL,
    payment_method ENUM('Cash', 'Card', 'Online') NOT NULL,
    FOREIGN KEY (reservation_id) REFERENCES reservation(reservation_id) ON DELETE RESTRICT
);

-- ==================================================
-- بيانات تجريبية جاهزة للـ Demo (كلمة السر للكل: password)
-- ==================================================

INSERT INTO office (office_name, country, city, phone) VALUES
('Alexandria Branch', 'Egypt', 'Alexandria', '+20-3-5441122'),
('Cairo Airport Branch', 'Egypt', 'Cairo', '+20-2-2265500'),
('Dubai Marina Branch', 'UAE', 'Dubai', '+971-4-3321100'),
('London Heathrow Branch', 'UK', 'London', '+44-20-8759111');

INSERT INTO admin (username, password_hash, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Admin');

INSERT INTO customer (full_name, email, password_hash, phone, license_no, country) VALUES
('Omar Khaled', 'omar@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01011223344', 'EG-1001', 'Egypt'),
('Sara Mahmoud', 'sara@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01122334455', 'EG-1002', 'Egypt'),
('Youssef Tarek', 'youssef@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01233445566', 'UAE-2001', 'UAE'),
('Nour Hossam', 'nour@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01544556677', 'UK-3001', 'UK');

INSERT INTO car (plate_id, office_id, brand, model, year, color, transmission, daily_rate, status) VALUES
('EG-101', 1, 'Toyota', 'Corolla', 2024, 'White', 'Automatic', 45.00, 'Active'),
('EG-102', 1, 'Hyundai', 'Tucson', 2025, 'Black', 'Automatic', 75.00, 'Rented'),
('EG-103', 1, 'Nissan', 'Sunny', 2023, 'Silver', 'Manual', 30.00, 'Out of Service'),
('EG-201', 2, 'Kia', 'Sportage', 2024, 'Red', 'Automatic', 80.00, 'Active'),
('EG-202', 2, 'Mercedes', 'C200', 2025, 'Black', 'Automatic', 160.00, 'Active'),
('UAE-301', 3, 'BMW', 'X5', 2025, 'Blue', 'Automatic', 210.00, 'Rented'),
('UAE-302', 3, 'Tesla', 'Model 3', 2024, 'White', 'Automatic', 130.00, 'Active'),
('UK-401', 4, 'Volkswagen', 'Golf', 2024, 'Grey', 'Manual', 55.00, 'Active');

INSERT INTO reservation (customer_id, plate_id, pickup_office_id, return_office_id, reservation_date, pickup_date, return_date, total_cost, status) VALUES
(1, 'EG-101', 1, 1, '2026-12-09 10:00:00', '2026-12-10', '2026-12-13', 180.00, 'Returned'),
(2, 'EG-102', 1, 2, '2026-12-13 14:00:00', '2026-12-14', '2026-12-18', 375.00, 'Picked Up'),
(3, 'UAE-301', 3, 3, '2026-12-14 16:00:00', '2026-12-15', '2026-12-20', 1260.00, 'Picked Up'),
(1, 'EG-201', 2, 2, '2026-12-15 11:00:00', '2026-12-21', '2026-12-24', 320.00, 'Confirmed'),
(4, 'UK-401', 4, 4, '2026-12-16 09:00:00', '2026-12-22', '2026-12-25', 220.00, 'Confirmed');

INSERT INTO payment (reservation_id, payment_date, amount, payment_method) VALUES
(1, '2026-12-10 10:15:00', 180.00, 'Card'),
(2, '2026-12-14 09:00:00', 375.00, 'Online'),
(3, '2026-12-15 12:00:00', 1260.00, 'Card'),
(4, '2026-12-15 11:10:00', 320.00, 'Online');