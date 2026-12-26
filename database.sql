-- Import this file in phpMyAdmin (XAMPP). It creates the database result_portal.
CREATE DATABASE IF NOT EXISTS result_portal;
USE result_portal;

CREATE TABLE users (
    username VARCHAR(20) PRIMARY KEY,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','student') NOT NULL
);

CREATE TABLE students (
    roll VARCHAR(20) PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    department VARCHAR(40) NOT NULL,
    batch VARCHAR(20) NOT NULL,
    email VARCHAR(80) NOT NULL DEFAULT '',
    phone VARCHAR(20) NOT NULL DEFAULT ''
);

CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    roll VARCHAR(20) NOT NULL,
    semester TINYINT NOT NULL,
    course_code VARCHAR(20) NOT NULL,
    course_title VARCHAR(60) NOT NULL,
    credit DECIMAL(2,1) NOT NULL DEFAULT 3.0,
    marks TINYINT UNSIGNED NOT NULL,
    UNIQUE KEY one_course (roll, semester, course_code),
    FOREIGN KEY (roll) REFERENCES students(roll) ON DELETE CASCADE
);

-- demo accounts. CHANGE THESE PASSWORDS after the first login.
-- admin / admin123 , teacher / teacher123 , student ID / student123
INSERT INTO users VALUES
('admin', '$2y$10$ZSzDJMgB/0TnbQSK6ioIMeIcEVJEcS/XUhaQTncxWn.7atQaxdA12', 'admin'),
('teacher', '$2y$10$XMJZlf3.G4SrT7gCdVnxfOqgFrnM5E6AQcdafxmObymciZJsxFqPW', 'teacher'),
('241-15-001', '$2y$10$V3BBnR1WfBYCUIEEdPZ.M.rQdbd8rUJe1PJr4J7D2dyVOVYq/grzi', 'student'),
('241-15-002', '$2y$10$V3BBnR1WfBYCUIEEdPZ.M.rQdbd8rUJe1PJr4J7D2dyVOVYq/grzi', 'student'),
('241-15-003', '$2y$10$V3BBnR1WfBYCUIEEdPZ.M.rQdbd8rUJe1PJr4J7D2dyVOVYq/grzi', 'student');

INSERT INTO students VALUES
('241-15-001', 'Rahim Uddin', 'CSE', 'Fall 2024', 'rahim@example.com', '01700000001'),
('241-15-002', 'Karima Akter', 'CSE', 'Fall 2024', 'karima@example.com', '01700000002'),
('241-15-003', 'Sabbir Hasan', 'CSE', 'Fall 2024', 'sabbir@example.com', '01700000003');

INSERT INTO results (roll, semester, course_code, course_title, credit, marks) VALUES
('241-15-001', 1, 'CSE111', 'Programming Fundamentals', 3.0, 85),
('241-15-001', 1, 'MAT111', 'Calculus', 3.0, 78),
('241-15-001', 1, 'ENG111', 'English', 3.0, 90),
('241-15-001', 2, 'CSE121', 'Data Structures', 3.0, 82),
('241-15-001', 2, 'CSE122', 'Discrete Mathematics', 3.0, 74),
('241-15-001', 2, 'PHY121', 'Physics', 3.0, 69),
('241-15-002', 1, 'CSE111', 'Programming Fundamentals', 3.0, 72),
('241-15-002', 1, 'MAT111', 'Calculus', 3.0, 66),
('241-15-002', 1, 'ENG111', 'English', 3.0, 70),
('241-15-002', 2, 'CSE121', 'Data Structures', 3.0, 64),
('241-15-002', 2, 'CSE122', 'Discrete Mathematics', 3.0, 58),
('241-15-002', 2, 'PHY121', 'Physics', 3.0, 61),
('241-15-003', 1, 'CSE111', 'Programming Fundamentals', 3.0, 35),
('241-15-003', 1, 'MAT111', 'Calculus', 3.0, 60),
('241-15-003', 1, 'ENG111', 'English', 3.0, 55);
