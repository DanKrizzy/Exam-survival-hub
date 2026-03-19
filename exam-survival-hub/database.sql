-- Exam Survival Hub - Database Schema
-- Run this SQL file to set up the database

CREATE DATABASE IF NOT EXISTS exam_survival_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE exam_survival_hub;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') DEFAULT 'student',
    avatar_color VARCHAR(7) DEFAULT '#FF6B35',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active TINYINT(1) DEFAULT 1
);

-- Courses table
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    code VARCHAR(20) NOT NULL,
    description TEXT,
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Topics table
CREATE TABLE IF NOT EXISTS topics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);

-- Resources table
CREATE TABLE IF NOT EXISTS resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    file_path VARCHAR(500),
    file_type ENUM('pdf', 'summary', 'notes', 'other') DEFAULT 'other',
    file_size INT DEFAULT 0,
    course_id INT,
    topic_id INT,
    uploaded_by INT,
    is_last_minute TINYINT(1) DEFAULT 0,
    is_pass_in_1hr TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    downloads INT DEFAULT 0,
    is_approved TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE SET NULL,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Resource ratings
CREATE TABLE IF NOT EXISTS resource_ratings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resource_id INT NOT NULL,
    user_id INT NOT NULL,
    helped_pass TINYINT(1) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_rating (resource_id, user_id),
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Predicted questions
CREATE TABLE IF NOT EXISTS predicted_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question TEXT NOT NULL,
    course_id INT,
    topic_id INT,
    posted_by INT,
    upvotes INT DEFAULT 0,
    is_approved TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE SET NULL,
    FOREIGN KEY (posted_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Question votes
CREATE TABLE IF NOT EXISTS question_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (question_id, user_id),
    FOREIGN KEY (question_id) REFERENCES predicted_questions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Last minute notes (short summaries)
CREATE TABLE IF NOT EXISTS last_minute_notes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    course_id INT,
    topic_id INT,
    created_by INT,
    is_pass_in_1hr TINYINT(1) DEFAULT 0,
    views INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
    FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default admin user (password: admin123)
INSERT INTO users (username, email, password_hash, role) VALUES
('admin', 'admin@examhub.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert sample courses
INSERT INTO courses (name, code, description, created_by) VALUES
('Mathematics', 'MATH101', 'Calculus, Algebra, Statistics', 1),
('Physics', 'PHYS101', 'Mechanics, Thermodynamics, Electromagnetism', 1),
('Chemistry', 'CHEM101', 'Organic, Inorganic, Physical Chemistry', 1),
('Computer Science', 'CS101', 'Programming, Data Structures, Algorithms', 1),
('Biology', 'BIO101', 'Cell Biology, Genetics, Ecology', 1),
('History', 'HIST101', 'World History, Political History', 1),
('Economics', 'ECON101', 'Microeconomics, Macroeconomics', 1),
('Literature', 'LIT101', 'English Literature, Analysis', 1);

-- Insert sample topics
INSERT INTO topics (course_id, name) VALUES
(1, 'Calculus'), (1, 'Linear Algebra'), (1, 'Statistics'), (1, 'Trigonometry'),
(2, 'Mechanics'), (2, 'Thermodynamics'), (2, 'Electromagnetism'), (2, 'Optics'),
(3, 'Organic Chemistry'), (3, 'Inorganic Chemistry'), (3, 'Stoichiometry'),
(4, 'Data Structures'), (4, 'Algorithms'), (4, 'OOP'), (4, 'Databases'),
(5, 'Cell Biology'), (5, 'Genetics'), (5, 'Ecology');
