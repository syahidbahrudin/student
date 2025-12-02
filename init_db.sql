-- init_db.sql
-- MySQL schema and seed data for the Online Student Portal.

DROP DATABASE IF EXISTS student_portal;
CREATE DATABASE student_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE student_portal;

-- Students table: stores login credentials and basic profile.
CREATE TABLE students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    is_admin TINYINT(1) NOT NULL DEFAULT 0
);

-- Courses table: list of available courses.
CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,
    title VARCHAR(100) NOT NULL,
    credits TINYINT NOT NULL
);

-- Registrations: student-to-course mapping.
CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reg_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    CONSTRAINT uq_reg UNIQUE (student_id, course_id)
);

-- Grades table.
CREATE TABLE grades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    grade VARCHAR(2) NOT NULL,
    semester VARCHAR(20) NOT NULL,
    CONSTRAINT fk_grade_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_grade_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Payments table: fake payment records.
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Notifications table for FR7: simple in-portal notifications.
CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_notification_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
);

-- Seed data.

-- Demo student credentials:
-- username: student1
-- password: password123
INSERT INTO students (username, password_hash, full_name, is_admin) VALUES
('student1', '$2y$10$JrSDzzO4zuk7zfwmjiS/Pu8ktQjxIXZK13u1pWFp6.RyIK3Ygt17a', 'Demo Student', 0),
('admin1', '$2y$10$JrSDzzO4zuk7zfwmjiS/Pu8ktQjxIXZK13u1pWFp6.RyIK3Ygt17a', 'Admin User', 1);

-- Some courses.
INSERT INTO courses (code, title, credits) VALUES
('CS101', 'Introduction to Computer Science', 3),
('MATH201', 'Calculus II', 4),
('HIST110', 'World History', 3),
('ENG150', 'Academic Writing', 2);

-- Example grades for transcript view.
-- These assume the student is registered for the same courses.
INSERT INTO grades (student_id, course_id, grade, semester) VALUES
(1, 1, 'A', 'Fall 2024'),
(1, 2, 'B+', 'Fall 2024'),
(1, 3, 'A-', 'Spring 2025');


