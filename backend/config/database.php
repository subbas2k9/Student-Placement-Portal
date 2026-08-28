<?php
/**
 * Database Connection & Migration Layer
 * Student Placement Portal
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;
    private static string $driver = 'mysql'; // 'mysql' or 'sqlite'
    
    // MySQL Config
    private const DB_HOST = '127.0.0.1';
    private const DB_PORT = '3306';
    private const DB_NAME = 'placement_portal';
    private const DB_USER = 'root';
    private const DB_PASS = '';

    /**
     * Get singleton PDO connection
     */
    public static function getConnection(): PDO {
        if (self::$instance !== null) {
            return self::$instance;
        }

        // 1. Read environment variables / connection string
        $dbUrl = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');
        $dbDriver = getenv('DB_DRIVER') ?: ($_ENV['DB_DRIVER'] ?? '');

        if (!empty($dbUrl)) {
            $parsed = parse_url($dbUrl);
            $dbHost = $parsed['host'] ?? '127.0.0.1';
            $dbPort = (string)($parsed['port'] ?? '3306');
            $dbUser = $parsed['user'] ?? 'root';
            $dbPass = $parsed['pass'] ?? '';
            $dbName = ltrim($parsed['path'] ?? 'placement_portal', '/');
        } else {
            $dbHost = getenv('DB_HOST') ?: ($_ENV['DB_HOST'] ?? '127.0.0.1');
            $dbPort = (string)(getenv('DB_PORT') ?: ($_ENV['DB_PORT'] ?? '3306'));
            $dbName = getenv('DB_NAME') ?: ($_ENV['DB_NAME'] ?? 'placement_portal');
            $dbUser = getenv('DB_USER') ?: ($_ENV['DB_USER'] ?? 'root');
            $dbPass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($_ENV['DB_PASS'] ?? '');
        }

        $useSsl = (getenv('DB_SSL') === 'true' || isset($_ENV['DB_SSL']) && $_ENV['DB_SSL'] === 'true');

        // Try MySQL first if driver is not explicitly sqlite
        if ($dbDriver !== 'sqlite') {
            try {
                $dsnWithoutDb = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $dbHost, $dbPort);
                $options = [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_TIMEOUT            => 2, // Quick timeout to fallback if MySQL server is down
                ];
                if ($useSsl) {
                    $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
                }

                $pdoServer = new PDO($dsnWithoutDb, $dbUser, $dbPass, $options);
                $pdoServer->exec("CREATE DATABASE IF NOT EXISTS `" . $dbName . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                unset($pdoServer);

                // Now connect to the database
                $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
                self::$instance = new PDO($dsn, $dbUser, $dbPass, $options);
                self::$driver = 'mysql';

                // Ensure tables exist
                self::ensureTablesExistMySQL(self::$instance);

                return self::$instance;
            } catch (Throwable $e) {
                // If MySQL connection fails, log error and fall back to SQLite
                error_log("MySQL connection failed: " . $e->getMessage() . " - falling back to SQLite.");
            }
        }

        // SQLite Fallback (Runs locally or inside Vercel serverless /tmp)
        try {
            $isVercel = (getenv('VERCEL') !== false || isset($_ENV['VERCEL']));
            $primarySqliteDir = defined('BACKEND_PATH') ? (BACKEND_PATH . '/database') : (__DIR__ . '/../database');
            
            if ($isVercel || (!is_dir($primarySqliteDir) && !@mkdir($primarySqliteDir, 0777, true)) || !is_writable($primarySqliteDir)) {
                $sqliteDir = sys_get_temp_dir() . '/placement_portal_db';
            } else {
                $sqliteDir = $primarySqliteDir;
            }

            if (!is_dir($sqliteDir)) {
                @mkdir($sqliteDir, 0777, true);
            }

            $sqliteFile = $sqliteDir . '/placement_portal.sqlite';

            // If we are in temp directory and primary sqlite file exists, copy it over for demo data
            $sourceSqlite = $primarySqliteDir . '/placement_portal.sqlite';
            if ($sqliteFile !== $sourceSqlite && file_exists($sourceSqlite) && !file_exists($sqliteFile)) {
                @copy($sourceSqlite, $sqliteFile);
            }

            $sqliteDsn = 'sqlite:' . $sqliteFile;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            self::$instance = new PDO($sqliteDsn, null, null, $options);
            self::$instance->exec('PRAGMA foreign_keys = ON;');
            self::$driver = 'sqlite';

            // Ensure tables exist in SQLite
            self::ensureTablesExistSQLite(self::$instance);

            return self::$instance;
        } catch (Throwable $sqliteEx) {
            die('<div style="font-family:sans-serif;padding:30px;max-width:600px;margin:50px auto;border:1px solid #f87171;background:#fef2f2;border-radius:12px;">'
                . '<h2 style="color:#b91c1c;margin-top:0;">Database Connection Error</h2>'
                . '<p style="color:#7f1d1d;">Could not connect to MySQL server and fallback SQLite initialization failed.</p>'
                . '<p><strong>SQLite Error:</strong> ' . htmlspecialchars($sqliteEx->getMessage()) . '</p>'
                . '<p style="font-size:0.9em;color:#6b7280;">Please verify your database credentials or environment variables.</p>'
                . '</div>');
        }
    }

    public static function getDriver(): string {
        return self::$driver;
    }

    /**
     * Ensure tables are initialized on MySQL
     */
    private static function ensureTablesExistMySQL(PDO $pdo): void {
        $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($stmt && $stmt->rowCount() === 0) {
            $sqlFile = defined('BACKEND_PATH') ? (BACKEND_PATH . '/database/database.sql') : (BASE_PATH . '/database/database.sql');
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                // Execute schema statements
                $pdo->exec($sql);
            }
        }
    }

    /**
     * Ensure tables are initialized on SQLite
     */
    private static function ensureTablesExistSQLite(PDO $pdo): void {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
        if (!$stmt->fetch()) {
            // Build SQLite compatible schema
            $schema = "
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL DEFAULT 'student',
                status TEXT NOT NULL DEFAULT 'active',
                avatar TEXT DEFAULT NULL,
                reset_token TEXT DEFAULT NULL,
                reset_expires TEXT DEFAULT NULL,
                last_login TEXT DEFAULT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS students (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL UNIQUE,
                full_name TEXT NOT NULL,
                roll_number TEXT NOT NULL UNIQUE,
                phone TEXT DEFAULT NULL,
                dob TEXT DEFAULT NULL,
                gender TEXT DEFAULT NULL,
                address TEXT DEFAULT NULL,
                college_name TEXT DEFAULT 'Apex Institute of Technology & Management',
                department TEXT NOT NULL,
                course TEXT DEFAULT 'B.Tech / B.E.',
                current_semester INTEGER DEFAULT 7,
                cgpa REAL NOT NULL DEFAULT 0.00,
                graduation_year INTEGER NOT NULL DEFAULT 2026,
                bio TEXT DEFAULT NULL,
                linkedin_url TEXT DEFAULT NULL,
                github_url TEXT DEFAULT NULL,
                portfolio_url TEXT DEFAULT NULL,
                resume_path TEXT DEFAULT NULL,
                resume_updated_at TEXT DEFAULT NULL,
                placement_status TEXT DEFAULT 'Unplaced',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS companies (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL UNIQUE,
                company_name TEXT NOT NULL,
                company_type TEXT DEFAULT 'Product / Tech',
                industry TEXT DEFAULT 'Information Technology',
                website TEXT DEFAULT NULL,
                logo_path TEXT DEFAULT NULL,
                location TEXT DEFAULT 'Bengaluru, India',
                description TEXT DEFAULT NULL,
                established_year INTEGER DEFAULT 2010,
                contact_email TEXT DEFAULT NULL,
                contact_phone TEXT DEFAULT NULL,
                hr_name TEXT DEFAULT NULL,
                hr_designation TEXT DEFAULT 'Talent Acquisition Lead',
                approval_status TEXT DEFAULT 'approved',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS jobs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                company_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                job_type TEXT NOT NULL DEFAULT 'Full-time',
                category TEXT DEFAULT 'Software Engineering',
                location TEXT NOT NULL,
                work_mode TEXT NOT NULL DEFAULT 'Hybrid',
                salary_min REAL DEFAULT 0.00,
                salary_max REAL DEFAULT 0.00,
                salary_display TEXT DEFAULT '12 - 18 LPA',
                experience_level TEXT DEFAULT 'Freshers / Entry Level (0-1 yr)',
                min_cgpa REAL DEFAULT 6.50,
                eligible_departments TEXT DEFAULT 'Computer Science, Information Technology, Electronics & Communication',
                skills_required TEXT DEFAULT 'Java, Python, SQL, React',
                description TEXT NOT NULL,
                responsibilities TEXT DEFAULT NULL,
                requirements TEXT DEFAULT NULL,
                openings_count INTEGER NOT NULL DEFAULT 5,
                deadline TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT 'active',
                approval_status TEXT NOT NULL DEFAULT 'approved',
                is_featured INTEGER DEFAULT 0,
                views_count INTEGER DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS applications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                job_id INTEGER NOT NULL,
                student_id INTEGER NOT NULL,
                company_id INTEGER NOT NULL,
                resume_path TEXT DEFAULT NULL,
                cover_letter TEXT DEFAULT NULL,
                status TEXT NOT NULL DEFAULT 'Applied',
                recruiter_notes TEXT DEFAULT NULL,
                applied_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                UNIQUE(student_id, job_id),
                FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS interviews (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                application_id INTEGER NOT NULL,
                job_id INTEGER NOT NULL,
                student_id INTEGER NOT NULL,
                company_id INTEGER NOT NULL,
                interview_type TEXT NOT NULL DEFAULT 'Technical Round 1',
                interview_date TEXT NOT NULL,
                interview_time TEXT NOT NULL,
                location_or_link TEXT NOT NULL,
                instructions TEXT DEFAULT NULL,
                status TEXT NOT NULL DEFAULT 'Scheduled',
                feedback TEXT DEFAULT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE,
                FOREIGN KEY (job_id) REFERENCES jobs(id) ON DELETE CASCADE,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS placements (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                company_id INTEGER NOT NULL,
                job_id INTEGER DEFAULT NULL,
                application_id INTEGER DEFAULT NULL,
                package_offered REAL NOT NULL,
                package_display TEXT NOT NULL DEFAULT '14.5 LPA',
                placement_date TEXT NOT NULL,
                academic_year TEXT NOT NULL DEFAULT '2025-2026',
                offer_letter_path TEXT DEFAULT NULL,
                status TEXT NOT NULL DEFAULT 'Accepted',
                remarks TEXT DEFAULT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
                FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS student_skills (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                skill_name TEXT NOT NULL,
                proficiency TEXT NOT NULL DEFAULT 'Intermediate',
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS projects (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                description TEXT NOT NULL,
                technologies TEXT DEFAULT NULL,
                project_url TEXT DEFAULT NULL,
                repo_url TEXT DEFAULT NULL,
                start_date TEXT DEFAULT NULL,
                end_date TEXT DEFAULT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS certifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                certificate_name TEXT NOT NULL,
                issuing_organization TEXT NOT NULL,
                issue_date TEXT DEFAULT NULL,
                expiry_date TEXT DEFAULT NULL,
                credential_id TEXT DEFAULT NULL,
                credential_url TEXT DEFAULT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS experiences (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                student_id INTEGER NOT NULL,
                company_name TEXT NOT NULL,
                role TEXT NOT NULL,
                start_date TEXT DEFAULT NULL,
                end_date TEXT DEFAULT NULL,
                is_current INTEGER DEFAULT 0,
                description TEXT DEFAULT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS notifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                title TEXT NOT NULL,
                message TEXT NOT NULL,
                type TEXT NOT NULL DEFAULT 'info',
                link TEXT DEFAULT NULL,
                is_read INTEGER DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
            );

            CREATE TABLE IF NOT EXISTS contact_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                subject TEXT NOT NULL,
                message TEXT NOT NULL,
                is_read INTEGER DEFAULT 0,
                reply_notes TEXT DEFAULT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );

            CREATE TABLE IF NOT EXISTS settings (
                key_name TEXT PRIMARY KEY,
                key_value TEXT NOT NULL,
                updated_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
            ";

            $pdo->exec($schema);

            // Populate Seed Data
            self::seedSQLiteData($pdo);
        }
    }

    private static function seedSQLiteData(PDO $pdo): void {
        // Shared Bcrypt password hash for: Password@123 / Admin@123 / Recruiter@123 / Student@123
        $passHash = password_hash('Password@123', PASSWORD_BCRYPT);

        $pdo->beginTransaction();

        // Users
        $users = [
            [1, 'admin@example.com', $passHash, 'admin', 'active'],
            [2, 'recruiter@example.com', $passHash, 'recruiter', 'active'],
            [3, 'student@example.com', $passHash, 'student', 'active'],
            [4, 'hr@microsoft.com', $passHash, 'recruiter', 'active'],
            [5, 'careers@amazon.com', $passHash, 'recruiter', 'active'],
            [6, 'talent@google.com', $passHash, 'recruiter', 'active'],
            [7, 'priya.sharma@example.com', $passHash, 'student', 'active'],
            [8, 'rohit.verma@example.com', $passHash, 'student', 'active'],
            [9, 'ananya.iyer@example.com', $passHash, 'student', 'active'],
            [10, 'rahul.nair@example.com', $passHash, 'student', 'active']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO users (id, email, password, role, status, created_at) VALUES (?, ?, ?, ?, ?, datetime('now'))");
        foreach ($users as $u) {
            $stmt->execute($u);
        }

        // Students
        $students = [
            [1, 3, 'Aarav Patel', '2022CSE042', '+91 9876543210', '2003-05-14', 'Male', '42 Tech Residency, HSR Layout, Bengaluru', 'Apex Institute of Technology & Management', 'Computer Science & Engineering', 'B.Tech', 7, 8.85, 2026, 'Aspiring Full Stack Engineer passionate about distributed systems, microservices, and modern web architectures.', 'https://linkedin.com/in/aarav-patel', 'https://github.com/aaravpatel', 'https://aaravpatel.dev', 'Placed'],
            [2, 7, 'Priya Sharma', '2022IT018', '+91 9811223344', '2003-08-22', 'Female', '12 Lakeview Enclave, Whitefield, Bengaluru', 'Apex Institute of Technology & Management', 'Information Technology', 'B.Tech', 7, 9.20, 2026, 'AI/ML Enthusiast and competitive programmer with strong background in Python, Deep Learning, and Cloud Computing.', 'https://linkedin.com/in/priya-sharma', 'https://github.com/priyasharma', 'https://priyasharma.ai', 'Placed'],
            [3, 8, 'Rohit Verma', '2022ECE055', '+91 9988776655', '2002-11-10', 'Male', '88 Green Meadows, Pune', 'Apex Institute of Technology & Management', 'Electronics & Communication', 'B.Tech', 7, 8.10, 2026, 'Embedded systems developer & IoT architect with hands-on experience in C++, ARM Cortex, and RTOS.', 'https://linkedin.com/in/rohit-verma', 'https://github.com/rohitverma', '', 'Unplaced'],
            [4, 9, 'Ananya Iyer', '2022CSE089', '+91 9765432109', '2003-02-19', 'Female', '15 Temple Road, Chennai', 'Apex Institute of Technology & Management', 'Computer Science & Engineering', 'B.Tech', 7, 9.45, 2026, 'Cloud DevOps engineer, Kubernetes certified, AWS Solutions Architect Associate.', 'https://linkedin.com/in/ananya-iyer', 'https://github.com/ananyaiyer', 'https://ananyaiyer.com', 'Placed'],
            [5, 10, 'Rahul Nair', '2022MECH014', '+91 9654321098', '2002-09-30', 'Male', '77 Palm Street, Kochi', 'Apex Institute of Technology & Management', 'Mechanical Engineering', 'B.Tech', 7, 7.80, 2026, 'Robotics & Automation specialist with expertise in CAD modeling, ROS, and industrial automation.', 'https://linkedin.com/in/rahul-nair', 'https://github.com/rahulnair', '', 'Unplaced']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO students (id, user_id, full_name, roll_number, phone, dob, gender, address, college_name, department, course, current_semester, cgpa, graduation_year, bio, linkedin_url, github_url, portfolio_url, placement_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($students as $s) {
            $stmt->execute($s);
        }

        // Companies
        $companies = [
            [1, 2, 'InnovateTech Solutions', 'Product MNC', 'Information Technology & Cloud', 'https://innovatetech.example.com', 'Bengaluru, Karnataka', 'InnovateTech is a leading provider of next-generation enterprise AI and cloud-native solutions serving Fortune 500 companies worldwide.', 2012, 'recruiter@example.com', '+91 80 41234567', 'Vikramaditya Sen', 'Head of Campus Recruitment', 'approved'],
            [2, 4, 'Microsoft Corporation', 'Product Global Giant', 'Software, Hardware & Cloud Services', 'https://careers.microsoft.com', 'Hyderabad & Bengaluru', 'Microsoft empowers every person and every organization on the planet to achieve more through technology and innovation.', 1975, 'hr@microsoft.com', '+91 40 66998877', 'Sneha Kulkarni', 'University Recruiting Lead - APAC', 'approved'],
            [3, 5, 'Amazon Web Services', 'Cloud & E-Commerce Leader', 'Cloud Infrastructure & Distributed Systems', 'https://amazon.jobs', 'Bengaluru & Hyderabad', 'AWS is the world’s most comprehensive and broadly adopted cloud platform, offering over 200 fully featured services from data centers globally.', 1994, 'careers@amazon.com', '+91 80 67890123', 'Arun Chandran', 'Senior Talent Partner', 'approved'],
            [4, 6, 'Google India', 'Global Technology Giant', 'Search, Cloud, AI & Mobile Systems', 'https://careers.google.com', 'Bengaluru & Gurugram', 'Google’s mission is to organize the world’s information and make it universally accessible and useful.', 1998, 'talent@google.com', '+91 80 67218000', 'Divya Mehra', 'Lead Technical Recruiter', 'approved']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO companies (id, user_id, company_name, company_type, industry, website, location, description, established_year, contact_email, contact_phone, hr_name, hr_designation, approval_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($companies as $c) {
            $stmt->execute($c);
        }

        // Jobs
        $deadline1 = date('Y-m-d', strtotime('+30 days'));
        $deadline2 = date('Y-m-d', strtotime('+20 days'));
        $deadline3 = date('Y-m-d', strtotime('+15 days'));
        $deadline4 = date('Y-m-d', strtotime('+25 days'));
        $deadline5 = date('Y-m-d', strtotime('+18 days'));

        $jobs = [
            [1, 1, 'Associate Software Development Engineer', 'Full-time', 'Software Development', 'Bengaluru, India', 'Hybrid', 1200000.00, 1600000.00, '12 - 16 LPA', 'Freshers (0-1 yr)', 7.50, 'Computer Science & Engineering, Information Technology, Electronics & Communication', 'Java, Spring Boot, MySQL, REST APIs, Docker, Git', 'We are looking for passionate, high-energy graduate engineers to join our core backend engineering team building distributed microservices and scalable SaaS platforms.', '• Design and develop high-volume, low-latency microservices.\n• Write clean, testable, and efficient code with comprehensive unit tests.\n• Collaborate with cross-functional product and DevOps teams.', '• B.Tech/B.E. in CSE/IT/ECE with minimum 7.5 CGPA.\n• Strong grasp of Object Oriented Programming, Data Structures, and Algorithms.\n• Proficiency in Java or Python and relational databases.', 8, $deadline1, 'active', 'approved', 1, 142],
            [2, 2, 'Software Engineer - Cloud & AI', 'Full-time', 'Cloud Computing', 'Hyderabad / Bengaluru', 'Hybrid', 2400000.00, 3200000.00, '24 - 32 LPA', 'Entry Level (Freshers)', 8.50, 'Computer Science & Engineering, Information Technology', 'C#, C++, Python, Azure, Distributed Systems, Algorithms', 'Join the Azure Core Engineering team to architect, scale, and build the world’s most mission-critical hyperscale cloud platforms powering millions of enterprises.', '• Build high-availability cloud infrastructure components on Microsoft Azure.\n• Troubleshoot complex production incidents and optimize kernel-level networking performance.\n• Contribute to open-source systems.', '• Minimum CGPA of 8.5 with zero active backlogs.\n• Exceptional problem-solving skills in DSA and OS fundamentals.\n• Prior hackathon achievements or open source contributions preferred.', 5, $deadline2, 'active', 'approved', 1, 280],
            [3, 3, 'Graduate Software Development Engineer (SDE-1)', 'Full-time', 'E-Commerce & Cloud', 'Bengaluru, India', 'On-site', 2800000.00, 3600000.00, '28 - 36 LPA', 'Freshers', 8.00, 'Computer Science & Engineering, Information Technology', 'Java, C++, AWS, Distributed Systems, System Design', 'Amazon is hiring SDE-1s to solve ultra-high throughput retail and cloud engineering challenges affecting billions of transactions globally.', '• Deliver end-to-end features for Amazon Prime, Logistics, and AWS services.\n• Participate in code reviews, architectural discussions, and automated deployment pipelines.\n• Ensure 99.999% system availability.', '• Bachelor’s degree in Computer Science or related STEM field.\n• Deep knowledge of Data Structures, Algorithms, OOP, and Database Design.\n• Strong verbal and written communication.', 12, $deadline3, 'active', 'approved', 1, 310],
            [4, 4, 'Associate Technical Solutions Engineer', 'Full-time', 'Solutions Engineering', 'Bengaluru, India', 'Hybrid', 1800000.00, 2200000.00, '18 - 22 LPA', 'Freshers', 8.00, 'Computer Science & Engineering, Information Technology, Electronics & Communication', 'Python, Linux, Networking (TCP/IP, DNS), Cloud Platform, Troubleshooting', 'Google Cloud Technical Solutions Engineers work directly with enterprise developers to diagnose complex architectures, debug code, and optimize cloud systems.', '• Debug large-scale cloud applications running on Google Kubernetes Engine and BigQuery.\n• Build developer tools, automation scripts, and root-cause analysis reports.\n• Serve as the technical expert for Google Cloud products.', '• B.Tech in CSE/IT/ECE.\n• Strong troubleshooting abilities in Linux/Unix environments.\n• Solid understanding of networking protocols, HTTP, and cloud computing.', 4, $deadline4, 'active', 'approved', 1, 215],
            [5, 1, 'Data Science & Machine Learning Intern', 'Internship', 'Data Science & AI', 'Bengaluru, India', 'Remote', 50000.00, 75000.00, '₹50,000 - ₹75,000 / month', 'College Interns (Final Year)', 7.00, 'Computer Science & Engineering, Information Technology', 'Python, PyTorch, Scikit-Learn, Pandas, NLP, LLMs', 'Exciting 6-month pre-placement internship opportunity working with state-of-the-art Large Language Models, generative AI pipelines, and predictive analytics models.', '• Train and fine-tune machine learning models on structured and unstructured datasets.\n• Build vector search embeddings and retrieval augmented generation (RAG) pipelines.\n• Present analytical findings to product leadership.', '• Strong proficiency in Python, NumPy, Pandas, and PyTorch/TensorFlow.\n• Good understanding of statistical modeling and linear algebra.\n• Hands-on portfolio project or Kaggle experience.', 6, $deadline5, 'active', 'approved', 0, 195]
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO jobs (id, company_id, title, job_type, category, location, work_mode, salary_min, salary_max, salary_display, experience_level, min_cgpa, eligible_departments, skills_required, description, responsibilities, requirements, openings_count, deadline, status, approval_status, is_featured, views_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($jobs as $j) {
            $stmt->execute($j);
        }

        // Skills
        $skills = [
            [1, 'Java', 'Expert'], [1, 'Spring Boot', 'Advanced'], [1, 'MySQL', 'Advanced'], [1, 'Docker', 'Intermediate'], [1, 'React', 'Intermediate'],
            [2, 'Python', 'Expert'], [2, 'PyTorch', 'Advanced'], [2, 'Data Science', 'Advanced'], [2, 'SQL', 'Intermediate'], [2, 'AWS', 'Intermediate'],
            [3, 'C++', 'Expert'], [3, 'Embedded C', 'Advanced'], [3, 'ARM Cortex', 'Advanced'], [3, 'IoT Protocols', 'Intermediate'],
            [4, 'DevOps & CI/CD', 'Expert'], [4, 'Kubernetes', 'Advanced'], [4, 'Docker', 'Expert'], [4, 'Terraform', 'Advanced'], [4, 'Go', 'Intermediate']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO student_skills (student_id, skill_name, proficiency) VALUES (?, ?, ?)");
        foreach ($skills as $sk) {
            $stmt->execute($sk);
        }

        // Projects
        $projects = [
            [1, 'Distributed Task Scheduler', 'High-throughput fault-tolerant task queue with distributed worker nodes, raft consensus protocol, and Redis caching.', 'Java, Spring Boot, Redis, Docker', 'https://taskscheduler.demo.app', 'https://github.com/aaravpatel/distributed-task-scheduler', '2024-01-10', '2024-05-15'],
            [1, 'Real-time Collaborative Code Editor', 'Web-based multi-user code editor with operational transformation (OT), WebSockets, and syntax highlighting in 20+ languages.', 'React, Node.js, WebSockets, MongoDB', 'https://codecollab.aarav.dev', 'https://github.com/aaravpatel/code-collab', '2023-08-01', '2023-11-20'],
            [2, 'Medical Image Diagnostic AI', 'Deep learning CNN model for early pneumonia detection from chest X-Rays achieving 96.4% validation accuracy.', 'Python, PyTorch, OpenCV, Flask', 'https://med-ai.demo.org', 'https://github.com/priyasharma/medical-xray-ai', '2023-12-01', '2024-04-10'],
            [4, 'Zero-Downtime Multi-Cloud Kubernetes Orchestrator', 'Automated failover and traffic switching controller across AWS EKS and GCP GKE clusters using custom CRDs.', 'Go, Kubernetes, Terraform, AWS', 'https://k8s-multi.dev', 'https://github.com/ananyaiyer/k8s-multicloud', '2024-02-01', '2024-06-30']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO projects (student_id, title, description, technologies, project_url, repo_url, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($projects as $p) {
            $stmt->execute($p);
        }

        // Certifications
        $certs = [
            [1, 'Oracle Certified Professional: Java SE 17 Developer', 'Oracle', '2023-09-15', '2026-09-15', 'OCP-8839201', 'https://oracle.com/verify/OCP-8839201'],
            [2, 'TensorFlow Developer Certificate', 'Google', '2024-01-20', '2027-01-20', 'TF-4491028', 'https://google.com/verify/TF-4491028'],
            [4, 'AWS Certified Solutions Architect - Associate', 'Amazon Web Services', '2023-11-10', '2026-11-10', 'AWS-SAA-99201', 'https://aws.amazon.com/verify/AWS-SAA-99201'],
            [4, 'Certified Kubernetes Administrator (CKA)', 'Linux Foundation', '2024-03-05', '2027-03-05', 'CKA-773019', 'https://cncf.io/verify/CKA-773019']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO certifications (student_id, certificate_name, issuing_organization, issue_date, expiry_date, credential_id, credential_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($certs as $ct) {
            $stmt->execute($ct);
        }

        // Applications
        $apps = [
            [1, 1, 1, 1, 'resumes/demo_aarav_patel_resume.pdf', 'I am enthusiastic about building scalable backend microservices and would love to contribute to InnovateTech’s high-performance engineering team.', 'Selected', 'Exceptional technical round performance; strong problem solving in Java.'],
            [2, 2, 2, 2, 'resumes/demo_priya_sharma_resume.pdf', 'Passionate about distributed AI and cloud systems. Experienced in deep learning and Python system programming.', 'Selected', 'Outstanding in DSA and system architecture interviews.'],
            [3, 3, 4, 3, 'resumes/demo_ananya_iyer_resume.pdf', 'AWS certified solutions architect excited to leverage cloud computing and scalable infrastructure for Amazon retail systems.', 'Selected', 'Top candidate in systems engineering round.'],
            [4, 4, 1, 4, 'resumes/demo_aarav_patel_resume.pdf', 'Excited about cloud solutions and developer tooling at Google Cloud.', 'Interview', 'Technical round 1 cleared. Scheduled for Round 2 with Tech Lead.'],
            [5, 5, 3, 1, 'resumes/demo_rohit_verma_resume.pdf', 'Looking forward to applying machine learning techniques to hardware and embedded IoT pipelines.', 'Under Review', 'Reviewing candidate hardware vs data science alignment.'],
            [6, 1, 5, 1, 'resumes/demo_rahul_nair_resume.pdf', 'Interested in software development role with focus on automation and systems engineering.', 'Shortlisted', 'Candidate shortlisted for preliminary coding round.']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO applications (id, job_id, student_id, company_id, resume_path, cover_letter, status, recruiter_notes, applied_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, datetime('now', '-5 days'))");
        foreach ($apps as $a) {
            $stmt->execute($a);
        }

        // Interviews
        $intDate1 = date('Y-m-d', strtotime('+2 days'));
        $intDate2 = date('Y-m-d', strtotime('+3 days'));
        $intDate3 = date('Y-m-d', strtotime('-5 days'));

        $interviews = [
            [1, 4, 4, 1, 4, 'Technical Round 2', $intDate1, '14:30:00', 'https://meet.google.com/abc-defg-hij', 'Please be ready with your IDE (VS Code/IntelliJ) and a working webcam. Topics include System Design, Concurrency, and Live Coding.', 'Scheduled', null],
            [2, 6, 1, 5, 1, 'Coding Assessment', $intDate2, '10:00:00', 'https://innovatetech.coderpad.io/room/campus-2026', '60-minute live algorithmic coding challenge. Ensure stable internet connection.', 'Scheduled', null],
            [3, 1, 1, 1, 1, 'Final Management Round', $intDate3, '16:00:00', 'InnovateTech Tower 4, Tech Park, Bengaluru', 'Final discussion with Engineering VP regarding role alignment and CTC offer.', 'Completed', 'Selected with highest rating. Offer letter issued.']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO interviews (id, application_id, job_id, student_id, company_id, interview_type, interview_date, interview_time, location_or_link, instructions, status, feedback) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($interviews as $iv) {
            $stmt->execute($iv);
        }

        // Placements
        $placements = [
            [1, 1, 1, 1, 1, 1500000.00, '15.0 LPA', date('Y-m-d', strtotime('-4 days')), '2025-2026', 'Accepted', 'Placed at InnovateTech Solutions as Associate SDE. Offer accepted by student.'],
            [2, 2, 2, 2, 2, 3000000.00, '30.0 LPA', date('Y-m-d', strtotime('-10 days')), '2025-2026', 'Accepted', 'Placed at Microsoft Corporation as Software Engineer - Cloud & AI.'],
            [3, 4, 3, 3, 3, 3400000.00, '34.0 LPA', date('Y-m-d', strtotime('-14 days')), '2025-2026', 'Accepted', 'Placed at Amazon Web Services (AWS) as Graduate SDE-1.']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO placements (id, student_id, company_id, job_id, application_id, package_offered, package_display, placement_date, academic_year, status, remarks) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($placements as $pl) {
            $stmt->execute($pl);
        }

        // Notifications
        $notifications = [
            [3, '🎉 Congratulations! Placement Offer Received', 'You have been officially selected for the Associate Software Development Engineer position at InnovateTech Solutions with a package of 15.0 LPA!', 'success', 'student/placement-status.php', 0],
            [3, '📅 Interview Scheduled: Google Cloud Round 2', 'Google India has scheduled your Technical Round 2 interview for Associate Technical Solutions Engineer on ' . $intDate1 . ' at 02:30 PM.', 'info', 'student/applications.php', 0],
            [2, '📥 New Application Received', 'Student Rahul Nair (Mechanical Engineering) has submitted an application for Associate Software Development Engineer.', 'info', 'recruiter/applications.php', 0],
            [1, '🏢 New Company Registration', 'Google India registered on the placement portal and is waiting for job listing approvals.', 'info', 'admin/companies.php', 0]
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO notifications (user_id, title, message, type, link, is_read) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($notifications as $n) {
            $stmt->execute($n);
        }

        // Contact Messages
        $contacts = [
            ['Prof. Rajesh Sharma', 'rajesh.sharma@apextech.edu', 'Campus Placement Drive 2026 Collaboration', 'Greetings, our college training & placement cell would like to coordinate the upcoming slot-1 recruiting schedule with premier tech companies.', 0],
            ['Anita Deshmukh', 'anita.d@hiringagency.com', 'Recruiter Partnership Inquiry', 'We would like to register 5 Tier-1 product startups for the upcoming placement week.', 0]
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO contact_messages (name, email, subject, message, is_read) VALUES (?, ?, ?, ?, ?)");
        foreach ($contacts as $cnt) {
            $stmt->execute($cnt);
        }

        // Settings
        $settings = [
            ['site_title', 'Apex Institute Campus Placement Portal'],
            ['placement_year', '2025-2026'],
            ['min_cgpa_default', '6.0'],
            ['allow_student_registration', '1'],
            ['allow_company_registration', '1'],
            ['contact_email', 'placements@apextech.edu'],
            ['contact_phone', '+91 (080) 2899-7700']
        ];
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO settings (key_name, key_value) VALUES (?, ?)");
        foreach ($settings as $st) {
            $stmt->execute($st);
        }

        $pdo->commit();
    }
}
