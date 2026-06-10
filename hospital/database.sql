-- Hospital Appointment System Database
-- Run this SQL to set up the database

CREATE DATABASE IF NOT EXISTS hospital_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_db;

-- Departments
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'stethoscope',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Doctors
CREATE TABLE doctors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    department_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(20),
    specialization VARCHAR(150),
    qualification VARCHAR(200),
    experience_years INT DEFAULT 0,
    bio TEXT,
    availability_days VARCHAR(100) DEFAULT 'Mon,Tue,Wed,Thu,Fri',
    start_time TIME DEFAULT '09:00:00',
    end_time TIME DEFAULT '17:00:00',
    slot_duration INT DEFAULT 30, -- minutes
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

-- Patients
CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    phone VARCHAR(20) NOT NULL,
    dob DATE,
    gender ENUM('Male','Female','Other'),
    blood_group VARCHAR(5),
    address TEXT,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Admin users
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('superadmin','admin') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Appointments
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    patient_id INT NOT NULL,
    doctor_id INT NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
    reason TEXT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
    FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

-- Seed departments
INSERT INTO departments (name, description, icon) VALUES
('Cardiology', 'Heart and cardiovascular system specialists', 'heart'),
('Neurology', 'Brain and nervous system specialists', 'brain'),
('Orthopedics', 'Bone, joint and muscle specialists', 'bone'),
('Pediatrics', 'Healthcare for infants, children, and adolescents', 'baby'),
('Dermatology', 'Skin, hair and nail specialists', 'shield'),
('General Medicine', 'Primary care and general health consultations', 'stethoscope');

-- Seed doctors
INSERT INTO doctors (department_id, name, email, phone, specialization, qualification, experience_years, bio, availability_days) VALUES
(1, 'Dr. Priya Sharma', 'priya.sharma@hospital.com', '9876543210', 'Interventional Cardiologist', 'MBBS, MD, DM Cardiology', 15, 'Expert in interventional cardiology with 15 years of experience.', 'Mon,Tue,Wed,Thu,Fri'),
(1, 'Dr. Arjun Mehta', 'arjun.mehta@hospital.com', '9876543211', 'Cardiac Surgeon', 'MBBS, MS, MCh Cardiac Surgery', 20, 'Senior cardiac surgeon specializing in bypass surgeries.', 'Mon,Wed,Fri'),
(2, 'Dr. Kavita Patel', 'kavita.patel@hospital.com', '9876543212', 'Neurologist', 'MBBS, MD, DM Neurology', 12, 'Specialist in stroke and epilepsy management.', 'Tue,Thu,Sat'),
(3, 'Dr. Rahul Joshi', 'rahul.joshi@hospital.com', '9876543213', 'Orthopedic Surgeon', 'MBBS, MS Orthopedics', 10, 'Expert in joint replacement and sports injuries.', 'Mon,Tue,Wed,Thu,Fri'),
(4, 'Dr. Sneha Gupta', 'sneha.gupta@hospital.com', '9876543214', 'Pediatrician', 'MBBS, MD Pediatrics', 8, 'Dedicated to child health and development.', 'Mon,Tue,Wed,Thu,Fri,Sat'),
(5, 'Dr. Vikram Nair', 'vikram.nair@hospital.com', '9876543215', 'Dermatologist', 'MBBS, MD Dermatology', 11, 'Specialist in skin disorders and cosmetic dermatology.', 'Mon,Wed,Thu,Fri'),
(6, 'Dr. Anita Reddy', 'anita.reddy@hospital.com', '9876543216', 'General Physician', 'MBBS, MD General Medicine', 18, 'Experienced general physician for all primary care needs.', 'Mon,Tue,Wed,Thu,Fri,Sat');

-- Seed default admin (password: Admin@123)
INSERT INTO admins (name, email, password_hash, role) VALUES
('Hospital Admin', 'admin@hospital.com', '$2y$12$LpHGc1HtSNqWBDXDQYzxGOYhLz5qQJLblgBz3dXBpM6fBIbSNsHLe', 'superadmin');

-- Note: Default admin password is Admin@123
-- Default patient test account - password: Patient@123
INSERT INTO patients (name, email, phone, dob, gender, blood_group, address, password_hash) VALUES
('Raj Kumar', 'raj.kumar@example.com', '9123456789', '1990-05-15', 'Male', 'B+', '123 MG Road, Surat, Gujarat', '$2y$12$8K9mZhPJQiH3NzF5vR7xwOdNkLi2MpAqBsXtYgVeC4WuJ1fElR6Hy');
