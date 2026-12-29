-- SwasthyaCare database setup script
-- Creates the database, 4 tables (with foreign keys), and sample data.
-- Import this file in phpMyAdmin: http://localhost/phpmyadmin

-- Create the database if it does not exist yet (utf8mb4 supports Nepali text)
CREATE DATABASE IF NOT EXISTS swasthyacare
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

-- Select the database so all tables below are created inside it
USE swasthyacare;

-- Drop old tables in reverse order of foreign keys (safe for re-importing)
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS doctors;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS admins;

-- 1. Departments table (parent of doctors)
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Doctors table (linked to departments by department_id)
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    fee INT NOT NULL,
    available_days VARCHAR(100) NOT NULL,
    FOREIGN KEY (department_id) REFERENCES departments(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Appointments table (main table, linked to doctors by doctor_id)
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_id INT NOT NULL,
    patient_name VARCHAR(60) NOT NULL,
    phone VARCHAR(10) NOT NULL,
    age INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    problem VARCHAR(255) DEFAULT '',
    status ENUM('Pending', 'Confirmed', 'Visited', 'Cancelled') NOT NULL DEFAULT 'Pending',
    token_no INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Admins table (stores login account with hashed password)
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample data: 6 departments
INSERT INTO departments (id, name, description) VALUES
(1, 'General medicine', 'Fever, cough, stomach trouble'),
(2, 'Child health', 'Care for babies and children'),
(3, 'Heart', 'Blood pressure and chest checks'),
(4, 'Skin', 'Rashes, allergy, acne'),
(5, 'Bones and joints', 'Back pain, injuries, fractures'),
(6, 'Women''s health', 'Pregnancy and gynaecology');

-- Sample data: 6 doctors (one per department)
INSERT INTO doctors (id, department_id, name, fee, available_days) VALUES
(1, 1, 'Dr. Nabin Adhikari', 500, 'Sunday to Friday'),
(2, 2, 'Dr. Anisha Sharma', 600, 'Sunday to Friday'),
(3, 3, 'Dr. Bikash Thapa', 900, 'Sunday to Friday'),
(4, 4, 'Dr. Prerana Gurung', 700, 'Sunday to Friday'),
(5, 5, 'Dr. Rajan Chaudhary', 800, 'Sunday to Friday'),
(6, 6, 'Dr. Sunita KC', 750, 'Sunday to Friday');

-- Sample data: 14 appointments (5 Pending, 5 Confirmed, 2 Visited, 2 Cancelled)
-- token_no matches the 30-minute time slot: 10:00 = 1, 10:30 = 2 ... 16:00 = 13
-- CURDATE() keeps most rows on today's date so the live queue works on demo day
INSERT INTO appointments (doctor_id, patient_name, phone, age, appointment_date, appointment_time, problem, status, token_no) VALUES
(2, 'Aarav Poudel', '9847000001', 6, CURDATE(), '10:00:00', 'Mild fever since morning', 'Visited', 1),
(2, 'Bimala Magar', '9847000002', 4, CURDATE(), '10:30:00', 'Cold and runny nose', 'Visited', 2),
(2, 'Kiran Shrestha', '9847000003', 8, CURDATE(), '11:00:00', 'Ear pain', 'Confirmed', 3),
(2, 'Nisha Gurung', '9847000004', 3, CURDATE(), '11:30:00', 'Routine child checkup', 'Confirmed', 4),
(2, 'Pradeep Thapa', '9847000005', 10, CURDATE(), '12:00:00', 'Sore throat', 'Pending', 5),
(2, 'Sunita Rana', '9847000006', 5, CURDATE(), '12:30:00', 'Skin rash on arm', 'Pending', 6),
(2, 'Sita Poudel', '9847123456', 28, CURDATE(), '13:00:00', 'Fever for two days', 'Confirmed', 7),
(1, 'Ram Bahadur KC', '9857000008', 42, CURDATE(), '10:00:00', 'Cough and body ache', 'Confirmed', 1),
(1, 'Gita Bhandari', '9847000009', 35, CURDATE(), '10:30:00', 'Stomach pain', 'Pending', 2),
(3, 'Hari Neupane', '9847000010', 55, CURDATE(), '11:00:00', 'Blood pressure check', 'Confirmed', 3),
(4, 'Kamala Acharya', '9847000011', 24, CURDATE(), '11:30:00', 'Allergy rash', 'Pending', 4),
(5, 'Deepak Bhattarai', '9847000012', 39, CURDATE(), '12:00:00', 'Lower back pain', 'Cancelled', 5),
(6, 'Maya Tharu', '9867000013', 29, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', 'Pregnancy checkup', 'Pending', 9),
(1, 'Ramesh Pandey', '9847000014', 47, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:30:00', 'Headache', 'Cancelled', 10);

-- Admin account: username is 'admin', password is 'Swasthya@123' (stored as bcrypt hash)
INSERT INTO admins (username, password) VALUES
('admin', '$2y$10$rMfF5Om6TUM3ADf8oGQV.Op9ZW2GKDyiCOKJwigBu1Nagk.wF9rBy');
