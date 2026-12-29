-- ScholarMatch Full Database Dump (Schema + 26 Genuine Scholarships)
-- For InfinityFree / cPanel / phpMyAdmin:
-- Select your assigned database first, open the SQL or Import tab, and run this file.
-- Do NOT run CREATE DATABASE or USE statements on shared hosting.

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

-- Seed verified scholarships (idempotent: skips duplicates by scholarship_name)
INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Government of India Post-Matric Scholarship for Scheduled Caste Students', 'Government of India / Maharashtra (MahaDBT)', 'Genuine post-matric scholarship scheme for eligible SC students. Exact course coverage, income ceiling, benefits and current application window must be checked on MahaDBT for the applicable academic year.', 'SC', 'Maharashtra', 250000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Government of India Post-Matric Scholarship for Scheduled Caste Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Post-Matric Scholarship to OBC Students', 'Government of Maharashtra (MahaDBT)', 'Genuine Maharashtra post-matric scheme for eligible OBC students. Verify the current income limit, course conditions, required documents and application dates on MahaDBT.', 'OBC', 'Maharashtra', 150000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Post-Matric Scholarship to OBC Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Post-Matric Scholarship to VJNT Students', 'Government of Maharashtra (MahaDBT)', 'Genuine Maharashtra post-matric scheme for eligible VJNT students. Verify current income and course conditions, benefits and application dates on MahaDBT.', 'VJNT', 'Maharashtra', 150000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Post-Matric Scholarship to VJNT Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Post-Matric Scholarship to SBC Students', 'Government of Maharashtra (MahaDBT)', 'Genuine Maharashtra post-matric scheme for eligible SBC students. Verify current income and course conditions, benefits and application dates on MahaDBT.', 'SBC', 'Maharashtra', 150000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Post-Matric Scholarship to SBC Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Post-Matric Scholarship to ST Students', 'Government of India / Maharashtra (MahaDBT)', 'Genuine post-matric scholarship scheme for eligible ST students. Verify current income ceiling, course coverage, benefits and application dates on MahaDBT.', 'ST', 'Maharashtra', 250000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Post-Matric Scholarship to ST Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Rajarshi Chhatrapati Shahu Maharaj Shikshan Shulkh Shishyavrutti Scheme', 'Government of Maharashtra (MahaDBT)', 'Genuine Maharashtra fee-reimbursement scholarship scheme for eligible students in covered courses/institutions. Check the current year\'s income, admission, course and other conditions on MahaDBT.', 'Open/EBC', 'Maharashtra', 800000.00, NULL, 'Higher Education', 'Covered courses and institutions as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Rajarshi Chhatrapati Shahu Maharaj Shikshan Shulkh Shishyavrutti Scheme');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Dr. Panjabrao Deshmukh Vasatigruh Nirvah Bhatta Yojna', 'Government of Maharashtra (MahaDBT)', 'Genuine Maharashtra hostel maintenance allowance scheme for eligible students meeting the scheme\'s specified course, admission, family and other conditions. Verify details on MahaDBT.', 'As per scheme rules', 'Maharashtra', 800000.00, NULL, 'Higher Education', 'Covered courses and institutions as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Dr. Panjabrao Deshmukh Vasatigruh Nirvah Bhatta Yojna');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Tuition Fees and Examination Fees to SC Students (Freeship)', 'Government of Maharashtra (MahaDBT)', 'Tuition and examination fee freeship scheme for Maharashtra SC students whose family income exceeds the Post-Matric Scholarship cap. Verify current rules on MahaDBT.', 'SC', 'Maharashtra', NULL, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Tuition Fees and Examination Fees to SC Students (Freeship)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Tuition Fees and Examination Fees to OBC Students (Freeship)', 'Government of Maharashtra (MahaDBT)', 'Tuition and examination fee freeship scheme for eligible Maharashtra OBC students pursuing approved post-matric courses. Verify current income limit and conditions on MahaDBT.', 'OBC', 'Maharashtra', 800000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Tuition Fees and Examination Fees to OBC Students (Freeship)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Tuition Fees and Examination Fees to VJNT Students (Freeship)', 'Government of Maharashtra (MahaDBT)', 'Tuition and examination fee freeship scheme for eligible Maharashtra VJNT students in recognized institutions. Verify current income limit and conditions on MahaDBT.', 'VJNT', 'Maharashtra', 800000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Tuition Fees and Examination Fees to VJNT Students (Freeship)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Tuition Fees and Examination Fees to SBC Students (Freeship)', 'Government of Maharashtra (MahaDBT)', 'Tuition and examination fee freeship scheme for eligible Maharashtra SBC students in recognized institutions. Verify current income limit and conditions on MahaDBT.', 'SBC', 'Maharashtra', 800000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Tuition Fees and Examination Fees to SBC Students (Freeship)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'State Minority Scholarship Part II (DHE)', 'Government of Maharashtra (MahaDBT)', 'State scholarship for eligible minority community students pursuing higher education (Arts, Commerce, Science, Law, etc.) in Maharashtra. Verify current income ceiling and merit criteria on MahaDBT.', 'Minority', 'Maharashtra', 800000.00, NULL, 'Higher Education', 'Arts, Commerce, Science, Law and covered DHE courses', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'State Minority Scholarship Part II (DHE)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Scholarship for Students of Minority Communities Pursuing Higher and Professional Courses (DTE)', 'Government of Maharashtra (MahaDBT)', 'State technical education scholarship for minority community students enrolled in diploma, degree or postgraduate technical/professional courses in Maharashtra.', 'Minority', 'Maharashtra', 800000.00, NULL, 'Technical', 'Diploma, Engineering, Pharmacy, Architecture, MBA, MCA', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Scholarship for Students of Minority Communities Pursuing Higher and Professional Courses (DTE)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Vocational Education Fee Reimbursement (EBC/SEBC/OBC/VJNT/SBC)', 'Government of Maharashtra (MahaDBT)', 'Tuition fee reimbursement for eligible Maharashtra students pursuing approved vocational and technical courses through CAP rounds. Confirm exact category rules on MahaDBT.', 'Open/EBC/SEBC', 'Maharashtra', 800000.00, NULL, 'Higher Education', 'Engineering, Pharmacy, Agriculture, Nursing and technical courses', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Vocational Education Fee Reimbursement (EBC/SEBC/OBC/VJNT/SBC)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Rajarshi Chhatrapati Shahu Maharaj Shikshan Shulkh Shishyavrutti Yojna (SEBC)', 'Government of Maharashtra (MahaDBT)', 'Genuine Maharashtra fee-reimbursement scholarship scheme for eligible SEBC category students in approved higher/professional education courses. Verify current year income cap, Non-Creamy Layer, and admission quota rules on MahaDBT.', 'SEBC', 'Maharashtra', 800000.00, NULL, 'Higher Education', 'Covered higher and professional courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Rajarshi Chhatrapati Shahu Maharaj Shikshan Shulkh Shishyavrutti Yojna (SEBC)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Tuition Fees and Examination Fees to SEBC Students (Freeship)', 'Government of Maharashtra (MahaDBT)', 'Tuition and examination fee reimbursement / freeship for eligible Maharashtra SEBC students enrolled in recognized post-matric and professional courses. Verify current eligibility and required documents on MahaDBT.', 'SEBC', 'Maharashtra', 800000.00, NULL, 'Post-Matric', 'Eligible post-matric and professional courses as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Tuition Fees and Examination Fees to SEBC Students (Freeship)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Savitribai Phule Scholarship for Girls (SC/VJNT/SBC)', 'Government of Maharashtra (MahaDBT)', 'State scholarship exclusively for girl students from eligible communities studying in school grades to encourage retention and higher education. Verify current grade coverage on MahaDBT.', 'SC/VJNT/SBC', 'Maharashtra', NULL, NULL, 'School', 'Eligible school standards as listed on MahaDBT', 'https://mahadbt.maharashtra.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Savitribai Phule Scholarship for Girls (SC/VJNT/SBC)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Central Sector Scheme of Scholarship for College and University Students', 'Department of Higher Education, Ministry of Education, Government of India', 'Genuine central scholarship for eligible college/university students. Selection uses Class XII board-examination merit/percentile and other conditions; verify the current notification and window on NSP.', 'All categories (subject to scheme rules)', 'All India', 450000.00, 80.00, 'Undergraduate/Postgraduate', 'Eligible regular college/university courses as per current guidelines', 'https://scholarships.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Central Sector Scheme of Scholarship for College and University Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'AICTE Pragati Scholarship for Girl Students', 'All India Council for Technical Education (AICTE / NSP)', 'Financial assistance exclusively for girl students admitted to first year (or lateral entry second year) of AICTE-approved degree or diploma technical courses.', 'All categories', 'All India', 800000.00, NULL, 'Technical', 'AICTE-approved Diploma and Degree Engineering/Technical courses', 'https://scholarships.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'AICTE Pragati Scholarship for Girl Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'AICTE Saksham Scholarship for Specially Abled Students', 'All India Council for Technical Education (AICTE / NSP)', 'Financial support for differently-abled students (minimum 40% disability) admitted to AICTE-approved diploma or degree technical programs.', 'PwD (Disability)', 'All India', 800000.00, NULL, 'Technical', 'AICTE-approved Diploma and Degree Engineering/Technical courses', 'https://scholarships.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'AICTE Saksham Scholarship for Specially Abled Students');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'AICTE Swanath Scholarship Scheme', 'All India Council for Technical Education (AICTE / NSP)', 'Support for orphan students, children whose parents died due to COVID-19, or wards of Armed Forces/Central Paramilitary personnel martyred in action pursuing AICTE-approved courses.', 'All categories', 'All India', 800000.00, NULL, 'Technical', 'AICTE-approved Diploma and Degree Engineering/Technical courses', 'https://scholarships.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'AICTE Swanath Scholarship Scheme');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Post-Matric Scholarship for Students with Disabilities', 'Department of Empowerment of Persons with Disabilities (NSP)', 'Central scholarship for students with benchmark disability (40% or more) pursuing post-matriculation studies in India. Verify annual allowances and deadlines on NSP.', 'PwD (Disability)', 'All India', 250000.00, NULL, 'Post-Matric', 'Eligible post-matric courses as per official guidelines', 'https://scholarships.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Post-Matric Scholarship for Students with Disabilities');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'National Means-cum-Merit Scholarship Scheme (NMMS)', 'Ministry of Education, Government of India (NSP)', 'Central scholarship awarded to meritorious students from economically weaker sections at the secondary school stage (selected via state NMMS examination).', 'All categories', 'All India', 350000.00, 55.00, 'School', 'Class 9 to Class 12 regular school students', 'https://scholarships.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'National Means-cum-Merit Scholarship Scheme (NMMS)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'INSPIRE Scholarship for Higher Education (SHE)', 'Department of Science and Technology, Government of India', 'Merit scholarship for top-performing science students pursuing B.Sc., B.S., or Integrated M.Sc./M.S. in Natural and Basic Sciences.', 'All categories', 'All India', NULL, NULL, 'Undergraduate/Postgraduate', 'Natural and Basic Sciences (B.Sc., B.S., Integrated M.Sc.)', 'https://online-inspire.gov.in/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'INSPIRE Scholarship for Higher Education (SHE)');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'Reliance Foundation Undergraduate Scholarship', 'Reliance Foundation', 'Merit-cum-means scholarship for first-year undergraduate students across India pursuing regular degree programs in any stream. Selection includes an aptitude test and income evaluation.', 'All categories', 'All India', 1500000.00, 60.00, 'Undergraduate', 'All regular undergraduate degree programs in India', 'https://scholarships.reliancefoundation.org/', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'Reliance Foundation Undergraduate Scholarship');

INSERT INTO scholarships (scholarship_name, provider, description, category, state, max_income, min_percentage, education_level, eligible_courses, application_link, deadline)
SELECT 'HDFC Bank Parivartan ECSS Programme', 'HDFC Bank (Parivartan)', 'Need-based scholarship supporting school, undergraduate and postgraduate students facing financial hardship or personal crisis. Verify current academic year cohort dates on the official site.', 'All categories', 'All India', 250000.00, 55.00, 'All Levels', 'School (Class 1-12), Diploma, Undergraduate, Postgraduate', 'https://www.hdfcbank.com/personal/about-us/corporate-social-responsibility/parivartan', NULL
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM scholarships WHERE scholarship_name = 'HDFC Bank Parivartan ECSS Programme');

