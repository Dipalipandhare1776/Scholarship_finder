-- ScholarMatch database schema
-- Select the scholar_match database in phpMyAdmin before running this file.
-- Existing tables with the same names will cause a "table already exists" error.
-- Do not run DROP TABLE commands on a database containing data.

CREATE TABLE IF NOT EXISTS students (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS student_profiles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL UNIQUE,
    date_of_birth DATE NULL,
    gender VARCHAR(20) NULL,
    category VARCHAR(30) NULL,
    state VARCHAR(100) NULL,
    district VARCHAR(100) NULL,
    annual_income DECIMAL(12,2) NULL,
    course VARCHAR(100) NULL,
    education_level VARCHAR(50) NULL,
    year_of_study VARCHAR(30) NULL,
    percentage DECIMAL(5,2) NULL,
    CONSTRAINT fk_profile_student
        FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS scholarships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    scholarship_name VARCHAR(255) NOT NULL,
    provider VARCHAR(255) NULL,
    description TEXT NULL,
    category VARCHAR(100) NULL,
    state VARCHAR(100) NULL,
    max_income DECIMAL(12,2) NULL,
    min_percentage DECIMAL(5,2) NULL,
    education_level VARCHAR(100) NULL,
    eligible_courses TEXT NULL,
    application_link TEXT NULL,
    deadline DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS saved_scholarships (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    scholarship_id INT NOT NULL,
    saved_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_saved_scholarship (student_id, scholarship_id),
    CONSTRAINT fk_saved_student
        FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_saved_scholarship
        FOREIGN KEY (scholarship_id) REFERENCES scholarships(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    scholarship_id INT NOT NULL,
    status VARCHAR(30) DEFAULT 'Interested',
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_application_student
        FOREIGN KEY (student_id) REFERENCES students(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_application_scholarship
        FOREIGN KEY (scholarship_id) REFERENCES scholarships(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
