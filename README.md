# 🎓 NextGen Student Placement Portal

> A modern, full-stack campus placement management system built with **PHP 8+**, **MySQL / PDO**, **Bootstrap 5.3**, and **Chart.js**. Designed for college placement cells, graduating students, and corporate recruiters.

[![PHP Version](https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://php.net)
[![Database](https://img.shields.io/badge/Database-MySQL%20%7C%20SQLite-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://mysql.com)
[![Frontend](https://img.shields.io/badge/UI-Bootstrap%205.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)](https://getbootstrap.com)
[![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)](LICENSE)

---

## 📌 Table of Contents

- [Overview](#-overview)
- [Key Features by Role](#-key-features-by-role)
  - [1. Student Portal](#1-student-portal)
  - [2. Recruiter / Company Portal](#2-recruiter--company-portal)
  - [3. Admin / Placement Officer Portal](#3-admin--placement-officer-portal)
- [System Architecture](#-system-architecture)
- [Technology Stack](#-technology-stack)
- [Database Schema](#-database-schema)
- [Demo Credentials](#-demo-credentials)
- [Quick Start & Installation](#-quick-start--installation)
  - [Option A: XAMPP / WAMP / LAMP](#option-a-xampp--wamp--lamp)
  - [Option B: PHP Built-in Server](#option-b-php-built-in-server)
- [Folder Structure](#-folder-structure)
- [Security Features](#-security-features)
- [Contributing & License](#-contributing--license)

---

## 🌟 Overview

The **NextGen Student Placement Portal** is an end-to-end recruitment management platform engineered for universities and engineering colleges. It eliminates manual placement spreadsheets by providing automated applicant tracking (ATS), real-time eligibility verification, instant PDF resume inspection, structured interview scheduling, and institutional placement reporting.

```
Students (Profiles, Resumes, 1-Click Applications, Live ATS Tracker)
                               ↕
Placement Portal (Eligibility Engine, Notifications, Role-Based Access)
                               ↕
Recruiters (Job Postings, Candidate ATS Pipeline, Interview Scheduling)
                               ↕
Placement Officers (Analytics, Company Verifications, Placement Ledgers, CSV Export)
```

---

## 🚀 Key Features by Role

### 1. Student Portal
- **Smart Dashboard**: Profile completion meter with dynamic percentage and action checklist.
- **Academic & Skills Portfolio**: Manage CGPA, branch, semester, technical skills with proficiency ratings, and project showcase with GitHub links.
- **PDF Resume Manager**: Drag-and-drop PDF resume upload with in-browser preview, size validation (max 5MB), and replacement.
- **Real-Time Eligibility Engine**: Automatically cross-references student CGPA and department against recruiter cutoffs with visual badges.
- **1-Click Apply**: Fast application modal with cover note pitch and duplicate submission prevention.
- **Visual ATS Stepper**: 5-step progress timeline (`Applied` ➔ `Under Review` ➔ `Shortlisted` ➔ `Interview` ➔ `Selected` / `Rejected`).
- **Interview Hub**: View scheduled interviews, meeting links (Google Meet/Zoom), dates, and recruiter instructions.
- **Official Placement Status**: Celebration offer card with CTC package details, placement date, and printable slip.

### 2. Recruiter / Company Portal
- **Employer Control Center**: Key KPIs (Active Openings, Total Applicants, Shortlisted, Hired).
- **Company Branding**: Profile management with logo, website, description, and HR contact coordinates.
- **Job Lifecycle Management**: Post, edit, close, or pause openings with criteria (CGPA cutoff, eligible branches, vacancies, CTC package).
- **Full-Featured ATS Pipeline**: Filter candidates by opening, status, CGPA, branch, or keywords.
- **Candidate Dossier Inspection**: View student projects, GitHub repositories, verified certifications, and attached PDF resumes.
- **1-Click Status Transitions**: Instantly update applicant stages with automated student notification triggers.
- **Interview Scheduler**: Set interview rounds (Technical, Coding, HR), dates, times, video meeting links, and feedback logs.

### 3. Admin / Placement Officer Portal
- **Executive Analytics Dashboard**: KPI metrics, Chart.js visualisations for monthly placement trends and department distributions.
- **Student Directory & CSV Export**: Search students by branch/CGPA and export comprehensive data to `.csv`.
- **Company Verification & Moderation**: 1-click Approve, Reject, or Suspend employer registrations.
- **Job Opening Moderation**: Review and approve newly posted jobs before publishing to students; feature top drives.
- **Master Placement Ledger**: Record verified placement offers with CTC, academic year, and CSV reporting.
- **Institutional Placement Reports**: Printable annual placement performance summary with university branding.
- **Contact Inquiries Inbox**: Read, filter, and reply to inquiries submitted via the public portal.
- **User & Role Administration**: Manage system accounts, switch roles, and reset credentials.

---

## 🏗 System Architecture

```mermaid
graph TD
    A[Public Visitors] -->|Browse Jobs / Register| B[Authentication & Role Guard]
    B -->|Role: Student| C[Student Portal]
    B -->|Role: Recruiter| D[Recruiter / Employer Portal]
    B -->|Role: Admin| E[Placement Officer Admin]

    subgraph "Core Data Services"
        F[(MySQL / SQLite Database)]
        G[PDF Storage & Uploads]
        H[Notification Service]
    end

    C --> F
    C --> G
    C --> H

    D --> F
    D --> G
    D --> H

    E --> F
    E --> G
    E --> H
```

---

## 💻 Technology Stack

| Layer | Technologies Used |
|---|---|
| **Backend** | PHP 8.0+ (MVC-lite architecture, Session Authentication, CSRF Protection, Prepared Statements) |
| **Database** | MySQL 5.7+ / MySQL 8.0+ (InnoDB, Foreign Keys, Indexes) with SQLite dual-driver fallback |
| **Frontend UI** | HTML5, Vanilla CSS3 (Custom Design System & Tokens), Bootstrap 5.3.3, FontAwesome 6 |
| **Charts & Visuals** | Chart.js 4.4+ (Trend lines, Donut distribution, Bar pipeline) |
| **Scripting** | Modern Vanilla JavaScript (Fetch API, DOM Modals, Live Search, Password Toggle) |

---

## 🔑 Demo Credentials

For instant demonstration and evaluation, quick 1-click login buttons are provided on the login page:

| Role | Email Address | Password | Portal URL |
|---|---|---|---|
| **Admin** | `admin@example.com` | `Password@123` | `/admin/dashboard.php` |
| **Recruiter** | `recruiter@example.com` | `Password@123` | `/recruiter/dashboard.php` |
| **Student** | `student@example.com` | `Password@123` | `/student/dashboard.php` |

*(All pre-seeded demo accounts also accept `Admin@123`, `Recruiter@123`, `Student@123` respectively).*

---

## ⚙️ Quick Start & Installation

### Option A: XAMPP / WAMP / LAMP

1. **Clone or Copy Repository**:
   Place the project folder into your web root (e.g. `C:/xampp/htdocs/placement-portal` or `d:/🎓 Student Placement Portal`).

2. **Start Web Server & Database**:
   Open XAMPP / WAMP Control Panel and start **Apache** and **MySQL**.

3. **Import Database Schema**:
   - Open [http://localhost/phpmyadmin](http://localhost/phpmyadmin).
   - Create a database named `placement_portal`.
   - Import the `database/database.sql` file.

4. **Verify Database Configuration**:
   Check `config/database.php`:
   ```php
   private const DB_HOST = '127.0.0.1';
   private const DB_PORT = '3306';
   private const DB_NAME = 'placement_portal';
   private const DB_USER = 'root';
   private const DB_PASS = '';
   ```

5. **Launch Application**:
   Open `http://localhost/placement-portal/` in your browser.

---

### Option B: PHP Built-in Server (Zero-Configuration)

The application includes an intelligent zero-dependency PDO database layer that automatically initializes and seeds a local SQLite database if MySQL is not currently running.

Run the following command from the project root:
```bash
php -S localhost:8000
```
Open **[http://localhost:8000](http://localhost:8000)** in your browser.

---

## 📁 Folder Structure

```
student-placement-portal/
├── assets/
│   ├── css/
│   │   └── style.css            # Modern CSS design system & tokens
│   ├── js/
│   │   ├── main.js              # UI handlers, modals, quick login
│   │   └── charts.js            # Chart.js analytics visualizer
│   └── images/                  # Graphical assets & placeholders
├── config/
│   ├── config.php               # Global constants & upload rules
│   └── database.php             # Resilient PDO connection & auto-seeder
├── database/
│   ├── database.sql             # Complete MySQL schema & demo seed dataset
│   └── placement_portal.sqlite  # Zero-config SQLite fallback storage
├── includes/
│   ├── auth.php                 # Authentication & role middleware
│   ├── functions.php            # Helper utilities & XSS escaping
│   ├── header.php               # HTML5 header & CDN scripts
│   ├── footer.php               # Public & dashboard footer
│   ├── navbar.php               # Public sticky navigation bar
│   └── sidebar.php              # Role-specific dashboard sidebar
├── auth/
│   ├── login.php                # Sign in with 1-click demo switcher
│   ├── register.php             # Dual-tab registration (Student/Recruiter)
│   ├── logout.php               # Safe session cleanup
│   └── forgot-password.php      # Password recovery simulation
├── student/
│   ├── dashboard.php            # Student KPI workspace & checklist
│   ├── profile.php              # Multi-tab portfolio editor
│   ├── resume.php               # PDF resume manager & previewer
│   ├── jobs.php                 # Job catalog with eligibility checks
│   ├── apply.php                # Application submission processor
│   ├── applications.php         # 5-step visual timeline ATS tracker
│   ├── placement-status.php     # Official placement offer slip
│   ├── notifications.php        # Notification center
│   └── settings.php             # Account & password settings
├── recruiter/
│   ├── dashboard.php            # Recruiter workspace & candidate funnel
│   ├── profile.php              # Company profile & HR contact
│   ├── create-job.php           # Post campus opening
│   ├── edit-job.php             # Edit existing opening
│   ├── jobs.php                 # Manage posted jobs
│   ├── applications.php         # Recruiter ATS candidate pipeline
│   ├── candidates.php           # Talent search directory
│   ├── candidate-detail.php     # Detailed candidate dossier & resume
│   ├── interviews.php           # Interview schedule & outcome feedback
│   ├── notifications.php        # Recruiter notifications
│   └── settings.php             # Recruiter security settings
├── admin/
│   ├── dashboard.php            # Executive KPIs & interactive charts
│   ├── students.php             # Student management & CSV export
│   ├── student-detail.php       # Student dossier review
│   ├── companies.php            # Employer approvals & moderation
│   ├── jobs.php                 # Master job opening moderation
│   ├── applications.php         # Global application oversight
│   ├── placements.php           # Placement ledger & CSV export
│   ├── reports.php              # Printable institutional summary
│   ├── contact-messages.php     # Inquiries inbox
│   ├── users.php                # User credentials administration
│   └── settings.php             # Portal configuration
├── uploads/
│   ├── resumes/                 # PDF resumes storage
│   ├── logos/                   # Company branding
│   └── offers/                  # Official offer letters
├── api/
│   └── notifications.php        # AJAX notification endpoints
├── index.php                    # Public landing page & stats
├── jobs.php                     # Public job board with filters
├── job-details.php              # Job view with eligibility check
├── companies.php                # Hiring partners showcase
├── about.php                    # About placement cell
├── contact.php                  # Public inquiry form
├── install.php                  # Web database setup & diagnostics
├── 404.php                      # Not found page
├── 403.php                      # Forbidden access page
├── .gitignore                   # Git ignore rules
└── README.md                    # Project documentation
```

---

## 🔒 Security & Best Practices

- **Zero SQL Injection**: 100% of database interactions execute through PDO prepared statements with bound parameters.
- **Bcrypt Password Hashing**: Passwords stored via `password_hash($pass, PASSWORD_BCRYPT)`.
- **Cross-Site Request Forgery (CSRF)**: Dynamic cryptographic tokens on all state-altering POST submissions.
- **Strict Role-Based Access Control (RBAC)**: Protected route middleware prevents URL manipulation across student, recruiter, and admin views.
- **Secure File Uploads**: PDF uploads validated by MIME type via PHP `fileinfo`, file size constraints (max 5MB), and randomized storage naming.
- **Output Sanitization**: `e()` wrapper sanitizes all rendered variables with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

---

## 📄 License

This project is licensed under the **MIT License** - feel free to use and customize for university projects and portfolios!
