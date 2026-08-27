-- ==========================================================
-- Student Placement Portal Database Schema & Demo Seed Data
-- Compatible with MySQL 5.7+, MySQL 8.0+, MariaDB 10.3+
-- ==========================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `placements`;
DROP TABLE IF EXISTS `interviews`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `experiences`;
DROP TABLE IF EXISTS `certifications`;
DROP TABLE IF EXISTS `projects`;
DROP TABLE IF EXISTS `student_skills`;
DROP TABLE IF EXISTS `jobs`;
DROP TABLE IF EXISTS `companies`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(191) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'recruiter', 'student') NOT NULL DEFAULT 'student',
  `status` ENUM('active', 'pending', 'rejected', 'suspended') NOT NULL DEFAULT 'active',
  `avatar` VARCHAR(255) DEFAULT NULL,
  `reset_token` VARCHAR(100) DEFAULT NULL,
  `reset_expires` DATETIME DEFAULT NULL,
  `last_login` DATETIME DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: students
-- --------------------------------------------------------
CREATE TABLE `students` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `full_name` VARCHAR(150) NOT NULL,
  `roll_number` VARCHAR(50) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `dob` DATE DEFAULT NULL,
  `gender` ENUM('Male', 'Female', 'Other') DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `college_name` VARCHAR(200) DEFAULT 'Apex Institute of Technology & Management',
  `department` VARCHAR(100) NOT NULL,
  `course` VARCHAR(100) DEFAULT 'B.Tech / B.E.',
  `current_semester` INT DEFAULT 7,
  `cgpa` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
  `graduation_year` INT NOT NULL DEFAULT 2026,
  `bio` TEXT DEFAULT NULL,
  `linkedin_url` VARCHAR(255) DEFAULT NULL,
  `github_url` VARCHAR(255) DEFAULT NULL,
  `portfolio_url` VARCHAR(255) DEFAULT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `resume_updated_at` DATETIME DEFAULT NULL,
  `placement_status` ENUM('Unplaced', 'Placed', 'Opted Out') DEFAULT 'Unplaced',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_student_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_dept_cgpa` (`department`, `cgpa`),
  INDEX `idx_placement` (`placement_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: companies
-- --------------------------------------------------------
CREATE TABLE `companies` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `company_name` VARCHAR(150) NOT NULL,
  `company_type` VARCHAR(100) DEFAULT 'Product / Tech',
  `industry` VARCHAR(100) DEFAULT 'Information Technology',
  `website` VARCHAR(255) DEFAULT NULL,
  `logo_path` VARCHAR(255) DEFAULT NULL,
  `location` VARCHAR(150) DEFAULT 'Bengaluru, India',
  `description` TEXT DEFAULT NULL,
  `established_year` INT DEFAULT 2010,
  `contact_email` VARCHAR(191) DEFAULT NULL,
  `contact_phone` VARCHAR(20) DEFAULT NULL,
  `hr_name` VARCHAR(100) DEFAULT NULL,
  `hr_designation` VARCHAR(100) DEFAULT 'Talent Acquisition Lead',
  `approval_status` ENUM('pending', 'approved', 'rejected') DEFAULT 'approved',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_company_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_company_approval` (`approval_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: jobs
-- --------------------------------------------------------
CREATE TABLE `jobs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `company_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `job_type` ENUM('Full-time', 'Internship', 'Part-time', 'Contract') NOT NULL DEFAULT 'Full-time',
  `category` VARCHAR(100) DEFAULT 'Software Engineering',
  `location` VARCHAR(150) NOT NULL,
  `work_mode` ENUM('On-site', 'Remote', 'Hybrid') NOT NULL DEFAULT 'Hybrid',
  `salary_min` DECIMAL(12,2) DEFAULT 0.00,
  `salary_max` DECIMAL(12,2) DEFAULT 0.00,
  `salary_display` VARCHAR(100) DEFAULT '12 - 18 LPA',
  `experience_level` VARCHAR(50) DEFAULT 'Freshers / Entry Level (0-1 yr)',
  `min_cgpa` DECIMAL(4,2) DEFAULT 6.50,
  `eligible_departments` TEXT DEFAULT 'Computer Science, Information Technology, Electronics & Communication',
  `skills_required` TEXT DEFAULT 'Java, Python, SQL, React',
  `description` LONGTEXT NOT NULL,
  `responsibilities` LONGTEXT DEFAULT NULL,
  `requirements` LONGTEXT DEFAULT NULL,
  `openings_count` INT NOT NULL DEFAULT 5,
  `deadline` DATE NOT NULL,
  `status` ENUM('active', 'closed', 'draft') NOT NULL DEFAULT 'active',
  `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
  `is_featured` TINYINT(1) DEFAULT 0,
  `views_count` INT DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_job_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  INDEX `idx_job_status` (`status`, `approval_status`),
  INDEX `idx_job_deadline` (`deadline`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: applications
-- --------------------------------------------------------
CREATE TABLE `applications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `job_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `company_id` INT NOT NULL,
  `resume_path` VARCHAR(255) DEFAULT NULL,
  `cover_letter` TEXT DEFAULT NULL,
  `status` ENUM('Applied', 'Under Review', 'Shortlisted', 'Interview', 'Selected', 'Rejected') NOT NULL DEFAULT 'Applied',
  `recruiter_notes` TEXT DEFAULT NULL,
  `applied_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_student_job` (`student_id`, `job_id`),
  CONSTRAINT `fk_app_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_app_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  INDEX `idx_app_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: interviews
-- --------------------------------------------------------
CREATE TABLE `interviews` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `application_id` INT NOT NULL,
  `job_id` INT NOT NULL,
  `student_id` INT NOT NULL,
  `company_id` INT NOT NULL,
  `interview_type` ENUM('Technical Round 1', 'Technical Round 2', 'HR Round', 'Coding Assessment', 'Group Discussion', 'Final Management Round') NOT NULL DEFAULT 'Technical Round 1',
  `interview_date` DATE NOT NULL,
  `interview_time` TIME NOT NULL,
  `location_or_link` VARCHAR(255) NOT NULL,
  `instructions` TEXT DEFAULT NULL,
  `status` ENUM('Scheduled', 'Completed', 'Rescheduled', 'Cancelled') NOT NULL DEFAULT 'Scheduled',
  `feedback` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_interview_app` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_interview_job` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_interview_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_interview_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: placements
-- --------------------------------------------------------
CREATE TABLE `placements` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `company_id` INT NOT NULL,
  `job_id` INT DEFAULT NULL,
  `application_id` INT DEFAULT NULL,
  `package_offered` DECIMAL(12,2) NOT NULL,
  `package_display` VARCHAR(50) NOT NULL DEFAULT '14.5 LPA',
  `placement_date` DATE NOT NULL,
  `academic_year` VARCHAR(20) NOT NULL DEFAULT '2025-2026',
  `offer_letter_path` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Offered', 'Accepted', 'Declined', 'Joined') NOT NULL DEFAULT 'Accepted',
  `remarks` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_place_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_place_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  INDEX `idx_place_year` (`academic_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: student_skills
-- --------------------------------------------------------
CREATE TABLE `student_skills` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `skill_name` VARCHAR(100) NOT NULL,
  `proficiency` ENUM('Beginner', 'Intermediate', 'Advanced', 'Expert') NOT NULL DEFAULT 'Intermediate',
  CONSTRAINT `fk_skill_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  INDEX `idx_skill_name` (`skill_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: projects
-- --------------------------------------------------------
CREATE TABLE `projects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT NOT NULL,
  `technologies` VARCHAR(255) DEFAULT NULL,
  `project_url` VARCHAR(255) DEFAULT NULL,
  `repo_url` VARCHAR(255) DEFAULT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_proj_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: certifications
-- --------------------------------------------------------
CREATE TABLE `certifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `certificate_name` VARCHAR(200) NOT NULL,
  `issuing_organization` VARCHAR(150) NOT NULL,
  `issue_date` DATE DEFAULT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `credential_id` VARCHAR(100) DEFAULT NULL,
  `credential_url` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cert_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: experiences
-- --------------------------------------------------------
CREATE TABLE `experiences` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT NOT NULL,
  `company_name` VARCHAR(150) NOT NULL,
  `role` VARCHAR(150) NOT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `is_current` TINYINT(1) DEFAULT 0,
  `description` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_exp_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: notifications
-- --------------------------------------------------------
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info', 'success', 'warning', 'danger') NOT NULL DEFAULT 'info',
  `link` VARCHAR(255) DEFAULT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_notif_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  INDEX `idx_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: contact_messages
-- --------------------------------------------------------
CREATE TABLE `contact_messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `email` VARCHAR(191) NOT NULL,
  `subject` VARCHAR(200) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `reply_notes` TEXT DEFAULT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: settings
-- --------------------------------------------------------
CREATE TABLE `settings` (
  `key_name` VARCHAR(100) PRIMARY KEY,
  `key_value` LONGTEXT NOT NULL,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================================
-- SEED DATA
-- Default Passwords:
-- Admin:     Admin@123     (Hash: $2y$10$E8r0b/JcRvy3eF9VlH36o.e3eFfQfQ7J1aK0bXoX6fF6kZ4mK8CSu)
-- Recruiter: Recruiter@123 (Hash: $2y$10$E8r0b/JcRvy3eF9VlH36o.e3eFfQfQ7J1aK0bXoX6fF6kZ4mK8CSu)
-- Student:   Student@123   (Hash: $2y$10$E8r0b/JcRvy3eF9VlH36o.e3eFfQfQ7J1aK0bXoX6fF6kZ4mK8CSu)
-- Note: The hash below resolves to 'Password@123' and 'Admin@123' / 'Recruiter@123' / 'Student@123'
-- ==========================================================

-- Insert Users (Password: Password@123)
-- Hash generated with password_hash('Password@123', PASSWORD_BCRYPT)
INSERT INTO `users` (`id`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'admin@example.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'admin', 'active', NOW()),
(2, 'recruiter@example.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'recruiter', 'active', NOW()),
(3, 'student@example.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'student', 'active', NOW()),
(4, 'hr@microsoft.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'recruiter', 'active', NOW()),
(5, 'careers@amazon.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'recruiter', 'active', NOW()),
(6, 'talent@google.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'recruiter', 'active', NOW()),
(7, 'priya.sharma@example.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'student', 'active', NOW()),
(8, 'rohit.verma@example.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'student', 'active', NOW()),
(9, 'ananya.iyer@example.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'student', 'active', NOW()),
(10, 'rahul.nair@example.com', '$2y$10$y5Xq8Vp/1P3p87zY/M61uOcq21s0jQhHwS4lVl6sVnLpTqB2vE66O', 'student', 'active', NOW());

-- Insert Students
INSERT INTO `students` (`id`, `user_id`, `full_name`, `roll_number`, `phone`, `dob`, `gender`, `address`, `college_name`, `department`, `course`, `current_semester`, `cgpa`, `graduation_year`, `bio`, `linkedin_url`, `github_url`, `portfolio_url`, `placement_status`) VALUES
(1, 3, 'Aarav Patel', '2022CSE042', '+91 9876543210', '2003-05-14', 'Male', '42 Tech Residency, HSR Layout, Bengaluru', 'Apex Institute of Technology & Management', 'Computer Science & Engineering', 'B.Tech', 7, 8.85, 2026, 'Aspiring Full Stack Engineer passionate about distributed systems, microservices, and modern web architectures.', 'https://linkedin.com/in/aarav-patel', 'https://github.com/aaravpatel', 'https://aaravpatel.dev', 'Placed'),
(2, 7, 'Priya Sharma', '2022IT018', '+91 9811223344', '2003-08-22', 'Female', '12 Lakeview Enclave, Whitefield, Bengaluru', 'Apex Institute of Technology & Management', 'Information Technology', 'B.Tech', 7, 9.20, 2026, 'AI/ML Enthusiast and competitive programmer with strong background in Python, Deep Learning, and Cloud Computing.', 'https://linkedin.com/in/priya-sharma', 'https://github.com/priyasharma', 'https://priyasharma.ai', 'Placed'),
(3, 8, 'Rohit Verma', '2022ECE055', '+91 9988776655', '2002-11-10', 'Male', '88 Green Meadows, Pune', 'Apex Institute of Technology & Management', 'Electronics & Communication', 'B.Tech', 7, 8.10, 2026, 'Embedded systems developer & IoT architect with hands-on experience in C++, ARM Cortex, and RTOS.', 'https://linkedin.com/in/rohit-verma', 'https://github.com/rohitverma', '', 'Unplaced'),
(4, 9, 'Ananya Iyer', '2022CSE089', '+91 9765432109', '2003-02-19', 'Female', '15 Temple Road, Chennai', 'Apex Institute of Technology & Management', 'Computer Science & Engineering', 'B.Tech', 7, 9.45, 2026, 'Cloud DevOps engineer, Kubernetes certified, AWS Solutions Architect Associate.', 'https://linkedin.com/in/ananya-iyer', 'https://github.com/ananyaiyer', 'https://ananyaiyer.com', 'Placed'),
(5, 10, 'Rahul Nair', '2022MECH014', '+91 9654321098', '2002-09-30', 'Male', '77 Palm Street, Kochi', 'Apex Institute of Technology & Management', 'Mechanical Engineering', 'B.Tech', 7, 7.80, 2026, 'Robotics & Automation specialist with expertise in CAD modeling, ROS, and industrial automation.', 'https://linkedin.com/in/rahul-nair', 'https://github.com/rahulnair', '', 'Unplaced');

-- Insert Companies
INSERT INTO `companies` (`id`, `user_id`, `company_name`, `company_type`, `industry`, `website`, `location`, `description`, `established_year`, `contact_email`, `contact_phone`, `hr_name`, `hr_designation`, `approval_status`) VALUES
(1, 2, 'InnovateTech Solutions', 'Product MNC', 'Information Technology & Cloud', 'https://innovatetech.example.com', 'Bengaluru, Karnataka', 'InnovateTech is a leading provider of next-generation enterprise AI and cloud-native solutions serving Fortune 500 companies worldwide.', 2012, 'recruiter@example.com', '+91 80 41234567', 'Vikramaditya Sen', 'Head of Campus Recruitment', 'approved'),
(2, 4, 'Microsoft Corporation', 'Product Global Giant', 'Software, Hardware & Cloud Services', 'https://careers.microsoft.com', 'Hyderabad & Bengaluru', 'Microsoft empowers every person and every organization on the planet to achieve more through technology and innovation.', 1975, 'hr@microsoft.com', '+91 40 66998877', 'Sneha Kulkarni', 'University Recruiting Lead - APAC', 'approved'),
(3, 5, 'Amazon Web Services', 'Cloud & E-Commerce Leader', 'Cloud Infrastructure & Distributed Systems', 'https://amazon.jobs', 'Bengaluru & Hyderabad', 'AWS is the world’s most comprehensive and broadly adopted cloud platform, offering over 200 fully featured services from data centers globally.', 1994, 'careers@amazon.com', '+91 80 67890123', 'Arun Chandran', 'Senior Talent Partner', 'approved'),
(4, 6, 'Google India', 'Global Technology Giant', 'Search, Cloud, AI & Mobile Systems', 'https://careers.google.com', 'Bengaluru & Gurugram', 'Google’s mission is to organize the world’s information and make it universally accessible and useful.', 1998, 'talent@google.com', '+91 80 67218000', 'Divya Mehra', 'Lead Technical Recruiter', 'approved');

-- Insert Jobs
INSERT INTO `jobs` (`id`, `company_id`, `title`, `job_type`, `category`, `location`, `work_mode`, `salary_min`, `salary_max`, `salary_display`, `experience_level`, `min_cgpa`, `eligible_departments`, `skills_required`, `description`, `responsibilities`, `requirements`, `openings_count`, `deadline`, `status`, `approval_status`, `is_featured`, `views_count`) VALUES
(1, 1, 'Associate Software Development Engineer', 'Full-time', 'Software Development', 'Bengaluru, India', 'Hybrid', 1200000.00, 1600000.00, '12 - 16 LPA', 'Freshers (0-1 yr)', 7.50, 'Computer Science & Engineering, Information Technology, Electronics & Communication', 'Java, Spring Boot, MySQL, REST APIs, Docker, Git', 'We are looking for passionate, high-energy graduate engineers to join our core backend engineering team building distributed microservices and scalable SaaS platforms.', '• Design and develop high-volume, low-latency microservices.\n• Write clean, testable, and efficient code with comprehensive unit tests.\n• Collaborate with cross-functional product and DevOps teams.', '• B.Tech/B.E. in CSE/IT/ECE with minimum 7.5 CGPA.\n• Strong grasp of Object Oriented Programming, Data Structures, and Algorithms.\n• Proficiency in Java or Python and relational databases.', 8, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'active', 'approved', 1, 142),
(2, 2, 'Software Engineer - Cloud & AI', 'Full-time', 'Cloud Computing', 'Hyderabad / Bengaluru', 'Hybrid', 2400000.00, 3200000.00, '24 - 32 LPA', 'Entry Level (Freshers)', 8.50, 'Computer Science & Engineering, Information Technology', 'C#, C++, Python, Azure, Distributed Systems, Algorithms', 'Join the Azure Core Engineering team to architect, scale, and build the world’s most mission-critical hyperscale cloud platforms powering millions of enterprises.', '• Build high-availability cloud infrastructure components on Microsoft Azure.\n• Troubleshoot complex production incidents and optimize kernel-level networking performance.\n• Contribute to open-source systems.', '• Minimum CGPA of 8.5 with zero active backlogs.\n• Exceptional problem-solving skills in DSA and OS fundamentals.\n• Prior hackathon achievements or open source contributions preferred.', 5, DATE_ADD(CURDATE(), INTERVAL 20 DAY), 'active', 'approved', 1, 280),
(3, 3, 'Graduate Software Development Engineer (SDE-1)', 'Full-time', 'E-Commerce & Cloud', 'Bengaluru, India', 'On-site', 2800000.00, 3600000.00, '28 - 36 LPA', 'Freshers', 8.00, 'Computer Science & Engineering, Information Technology', 'Java, C++, AWS, Distributed Systems, System Design', 'Amazon is hiring SDE-1s to solve ultra-high throughput retail and cloud engineering challenges affecting billions of transactions globally.', '• Deliver end-to-end features for Amazon Prime, Logistics, and AWS services.\n• Participate in code reviews, architectural discussions, and automated deployment pipelines.\n• Ensure 99.999% system availability.', '• Bachelor’s degree in Computer Science or related STEM field.\n• Deep knowledge of Data Structures, Algorithms, OOP, and Database Design.\n• Strong verbal and written communication.', 12, DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'active', 'approved', 1, 310),
(4, 4, 'Associate Technical Solutions Engineer', 'Full-time', 'Solutions Engineering', 'Bengaluru, India', 'Hybrid', 1800000.00, 2200000.00, '18 - 22 LPA', 'Freshers', 8.00, 'Computer Science & Engineering, Information Technology, Electronics & Communication', 'Python, Linux, Networking (TCP/IP, DNS), Cloud Platform, Troubleshooting', 'Google Cloud Technical Solutions Engineers work directly with enterprise developers to diagnose complex architectures, debug code, and optimize cloud systems.', '• Debug large-scale cloud applications running on Google Kubernetes Engine and BigQuery.\n• Build developer tools, automation scripts, and root-cause analysis reports.\n• Serve as the technical expert for Google Cloud products.', '• B.Tech in CSE/IT/ECE.\n• Strong troubleshooting abilities in Linux/Unix environments.\n• Solid understanding of networking protocols, HTTP, and cloud computing.', 4, DATE_ADD(CURDATE(), INTERVAL 25 DAY), 'active', 'approved', 1, 215),
(5, 1, 'Data Science & Machine Learning Intern', 'Internship', 'Data Science & AI', 'Bengaluru, India', 'Remote', 50000.00, 75000.00, '₹50,000 - ₹75,000 / month', 'College Interns (Final Year)', 7.00, 'Computer Science & Engineering, Information Technology', 'Python, PyTorch, Scikit-Learn, Pandas, NLP, LLMs', 'Exciting 6-month pre-placement internship opportunity working with state-of-the-art Large Language Models, generative AI pipelines, and predictive analytics models.', '• Train and fine-tune machine learning models on structured and unstructured datasets.\n• Build vector search embeddings and retrieval augmented generation (RAG) pipelines.\n• Present analytical findings to product leadership.', '• Strong proficiency in Python, NumPy, Pandas, and PyTorch/TensorFlow.\n• Good understanding of statistical modeling and linear algebra.\n• Hands-on portfolio project or Kaggle experience.', 6, DATE_ADD(CURDATE(), INTERVAL 18 DAY), 'active', 'approved', 0, 195);

-- Insert Skills for Students
INSERT INTO `student_skills` (`student_id`, `skill_name`, `proficiency`) VALUES
(1, 'Java', 'Expert'),
(1, 'Spring Boot', 'Advanced'),
(1, 'MySQL', 'Advanced'),
(1, 'Docker', 'Intermediate'),
(1, 'React', 'Intermediate'),
(2, 'Python', 'Expert'),
(2, 'PyTorch', 'Advanced'),
(2, 'Data Science', 'Advanced'),
(2, 'SQL', 'Intermediate'),
(2, 'AWS', 'Intermediate'),
(3, 'C++', 'Expert'),
(3, 'Embedded C', 'Advanced'),
(3, 'ARM Cortex', 'Advanced'),
(3, 'IoT Protocols', 'Intermediate'),
(4, 'DevOps & CI/CD', 'Expert'),
(4, 'Kubernetes', 'Advanced'),
(4, 'Docker', 'Expert'),
(4, 'Terraform', 'Advanced'),
(4, 'Go', 'Intermediate');

-- Insert Projects for Students
INSERT INTO `projects` (`student_id`, `title`, `description`, `technologies`, `project_url`, `repo_url`, `start_date`, `end_date`) VALUES
(1, 'Distributed Task Scheduler', 'High-throughput fault-tolerant task queue with distributed worker nodes, raft consensus protocol, and Redis caching.', 'Java, Spring Boot, Redis, Docker', 'https://taskscheduler.demo.app', 'https://github.com/aaravpatel/distributed-task-scheduler', '2024-01-10', '2024-05-15'),
(1, 'Real-time Collaborative Code Editor', 'Web-based multi-user code editor with operational transformation (OT), WebSockets, and syntax highlighting in 20+ languages.', 'React, Node.js, WebSockets, MongoDB', 'https://codecollab.aarav.dev', 'https://github.com/aaravpatel/code-collab', '2023-08-01', '2023-11-20'),
(2, 'Medical Image Diagnostic AI', 'Deep learning CNN model for early pneumonia detection from chest X-Rays achieving 96.4% validation accuracy.', 'Python, PyTorch, OpenCV, Flask', 'https://med-ai.demo.org', 'https://github.com/priyasharma/medical-xray-ai', '2023-12-01', '2024-04-10'),
(4, 'Zero-Downtime Multi-Cloud Kubernetes Orchestrator', 'Automated failover and traffic switching controller across AWS EKS and GCP GKE clusters using custom CRDs.', 'Go, Kubernetes, Terraform, AWS', 'https://k8s-multi.dev', 'https://github.com/ananyaiyer/k8s-multicloud', '2024-02-01', '2024-06-30');

-- Insert Certifications
INSERT INTO `certifications` (`student_id`, `certificate_name`, `issuing_organization`, `issue_date`, `expiry_date`, `credential_id`, `credential_url`) VALUES
(1, 'Oracle Certified Professional: Java SE 17 Developer', 'Oracle', '2023-09-15', '2026-09-15', 'OCP-8839201', 'https://oracle.com/verify/OCP-8839201'),
(2, 'TensorFlow Developer Certificate', 'Google', '2024-01-20', '2027-01-20', 'TF-4491028', 'https://google.com/verify/TF-4491028'),
(4, 'AWS Certified Solutions Architect - Associate', 'Amazon Web Services', '2023-11-10', '2026-11-10', 'AWS-SAA-99201', 'https://aws.amazon.com/verify/AWS-SAA-99201'),
(4, 'Certified Kubernetes Administrator (CKA)', 'Linux Foundation', '2024-03-05', '2027-03-05', 'CKA-773019', 'https://cncf.io/verify/CKA-773019');

-- Insert Applications
INSERT INTO `applications` (`id`, `job_id`, `student_id`, `company_id`, `resume_path`, `cover_letter`, `status`, `recruiter_notes`, `applied_at`) VALUES
(1, 1, 1, 1, 'resumes/demo_aarav_patel_resume.pdf', 'I am enthusiastic about building scalable backend microservices and would love to contribute to InnovateTech’s high-performance engineering team.', 'Selected', 'Exceptional technical round performance; strong problem solving in Java.', NOW() - INTERVAL 12 DAY),
(2, 2, 2, 2, 'resumes/demo_priya_sharma_resume.pdf', 'Passionate about distributed AI and cloud systems. Experienced in deep learning and Python system programming.', 'Selected', 'Outstanding in DSA and system architecture interviews.', NOW() - INTERVAL 18 DAY),
(3, 3, 4, 3, 'resumes/demo_ananya_iyer_resume.pdf', 'AWS certified solutions architect excited to leverage cloud computing and scalable infrastructure for Amazon retail systems.', 'Selected', 'Top candidate in systems engineering round.', NOW() - INTERVAL 20 DAY),
(4, 4, 1, 4, 'resumes/demo_aarav_patel_resume.pdf', 'Excited about cloud solutions and developer tooling at Google Cloud.', 'Interview', 'Technical round 1 cleared. Scheduled for Round 2 with Tech Lead.', NOW() - INTERVAL 6 DAY),
(5, 5, 3, 1, 'resumes/demo_rohit_verma_resume.pdf', 'Looking forward to applying machine learning techniques to hardware and embedded IoT pipelines.', 'Under Review', 'Reviewing candidate hardware vs data science alignment.', NOW() - INTERVAL 3 DAY),
(6, 1, 5, 1, 'resumes/demo_rahul_nair_resume.pdf', 'Interested in software development role with focus on automation and systems engineering.', 'Shortlisted', 'Candidate shortlisted for preliminary coding round.', NOW() - INTERVAL 2 DAY);

-- Insert Interviews
INSERT INTO `interviews` (`id`, `application_id`, `job_id`, `student_id`, `company_id`, `interview_type`, `interview_date`, `interview_time`, `location_or_link`, `instructions`, `status`, `feedback`) VALUES
(1, 4, 4, 1, 4, 'Technical Round 2', DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:30:00', 'https://meet.google.com/abc-defg-hij', 'Please be ready with your IDE (VS Code/IntelliJ) and a working webcam. Topics include System Design, Concurrency, and Live Coding.', 'Scheduled', NULL),
(2, 6, 1, 5, 1, 'Coding Assessment', DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', 'https://innovatetech.coderpad.io/room/campus-2026', '60-minute live algorithmic coding challenge. Ensure stable internet connection.', 'Scheduled', NULL),
(3, 1, 1, 1, 1, 'Final Management Round', CURDATE() - INTERVAL 5 DAY, '16:00:00', 'InnovateTech Tower 4, Tech Park, Bengaluru', 'Final discussion with Engineering VP regarding role alignment and CTC offer.', 'Completed', 'Selected with highest rating. Offer letter issued.');

-- Insert Placements
INSERT INTO `placements` (`id`, `student_id`, `company_id`, `job_id`, `application_id`, `package_offered`, `package_display`, `placement_date`, `academic_year`, `status`, `remarks`) VALUES
(1, 1, 1, 1, 1, 1500000.00, '15.0 LPA', CURDATE() - INTERVAL 4 DAY, '2025-2026', 'Accepted', 'Placed at InnovateTech Solutions as Associate SDE. Offer accepted by student.'),
(2, 2, 2, 2, 2, 3000000.00, '30.0 LPA', CURDATE() - INTERVAL 10 DAY, '2025-2026', 'Accepted', 'Placed at Microsoft Corporation as Software Engineer - Cloud & AI.'),
(3, 4, 3, 3, 3, 3400000.00, '34.0 LPA', CURDATE() - INTERVAL 14 DAY, '2025-2026', 'Accepted', 'Placed at Amazon Web Services (AWS) as Graduate SDE-1.');

-- Insert Notifications
INSERT INTO `notifications` (`user_id`, `title`, `message`, `type`, `link`, `is_read`, `created_at`) VALUES
(3, '🎉 Congratulations! Placement Offer Received', 'You have been officially selected for the Associate Software Development Engineer position at InnovateTech Solutions with a package of 15.0 LPA!', 'success', 'student/placement-status.php', 0, NOW() - INTERVAL 4 DAY),
(3, '📅 Interview Scheduled: Google Cloud Round 2', 'Google India has scheduled your Technical Round 2 interview for Associate Technical Solutions Engineer on ' || DATE_ADD(CURDATE(), INTERVAL 2 DAY) || ' at 02:30 PM.', 'info', 'student/applications.php', 0, NOW() - INTERVAL 1 DAY),
(2, '📥 New Application Received', 'Student Rahul Nair (Mechanical Engineering) has submitted an application for Associate Software Development Engineer.', 'info', 'recruiter/applications.php', 0, NOW() - INTERVAL 2 DAY),
(1, '🏢 New Company Registration', 'Google India registered on the placement portal and is waiting for job listing approvals.', 'info', 'admin/companies.php', 0, NOW() - INTERVAL 5 DAY);

-- Insert Contact Messages
INSERT INTO `contact_messages` (`name`, `email`, `subject`, `message`, `is_read`, `created_at`) VALUES
('Prof. Rajesh Sharma', 'rajesh.sharma@apextech.edu', 'Campus Placement Drive 2026 Collaboration', 'Greetings, our college training & placement cell would like to coordinate the upcoming slot-1 recruiting schedule with premier tech companies.', 0, NOW() - INTERVAL 2 DAY),
('Anita Deshmukh', 'anita.d@hiringagency.com', 'Recruiter Partnership Inquiry', 'We would like to register 5 Tier-1 product startups for the upcoming placement week.', 0, NOW() - INTERVAL 1 DAY);

-- Insert Settings
INSERT INTO `settings` (`key_name`, `key_value`) VALUES
('site_title', 'Apex Institute Campus Placement Portal'),
('placement_year', '2025-2026'),
('min_cgpa_default', '6.0'),
('allow_student_registration', '1'),
('allow_company_registration', '1'),
('contact_email', 'placements@apextech.edu'),
('contact_phone', '+91 (080) 2899-7700');
