# 🚀 Deployment Guide - Student Placement Portal

This guide provides step-by-step instructions for deploying the **NextGen Student Placement Portal** to **Vercel**, **Render**, **Railway**, or any standard cloud/shared hosting server.

---

## 📂 Separated Architecture Overview

The repository has been decoupled into dedicated **backend** and **frontend** structures:

```
🎓 Student Placement Portal/
│
├── 📁 backend/                 # Core Business Logic & Data Layer
│   ├── api/                    # JSON REST endpoints (auth, jobs, applications, students)
│   ├── config/                 # Dynamic config & environment variable loaders
│   ├── database/               # MySQL schema (database.sql) & SQLite database
│   ├── includes/               # RBAC guards, session auth, utility functions
│   └── uploads/                # Local uploads (resumes, logos, offers, avatars)
│
├── 📁 frontend/                # Presentation & UI Layer
│   ├── assets/
│   │   ├── css/style.css       # Complete design system & custom CSS
│   │   ├── js/main.js          # Interactive UX, modal triggers, toast notifications
│   │   ├── js/charts.js        # Dynamic analytics charts (Chart.js)
│   │   └── images/             # Logos and avatars
│   ├── student/                # Student portal (dashboard, resume, jobs, applications)
│   ├── recruiter/              # Recruiter portal (ATS pipeline, job posts, candidates)
│   ├── admin/                  # Placement officer portal (analytics, ledger, CSV export)
│   ├── auth/                   # Authentication (login, register, forgot-password)
│   ├── index.php               # Modern landing page
│   ├── jobs.php                # Job board & filter engine
│   └── job-details.php         # Job application details
│
├── 📄 vercel.json              # Vercel Serverless runtime & route configuration
├── 📄 .env.example             # Environment variables template
└── 📄 start.bat                # Local 1-click startup script
```

---

## ⚡ Option 1: Deploying to Vercel (Recommended)

Vercel is a global serverless edge platform. With the included `vercel.json`, your PHP application is deployed as serverless functions with zero manual server configuration.

### Step 1: Push Code to GitHub
Ensure all files are committed and pushed to your GitHub repository:
```bash
git add .
git commit -m "Organized backend and frontend with Vercel deployment support"
git push origin main
```

### Step 2: Import Project on Vercel
1. Go to [vercel.com](https://vercel.com) and log in.
2. Click **"Add New..."** ➔ **"Project"**.
3. Select your **`Student-Placement-Portal`** GitHub repository and click **Import**.

### Step 3: Configure Environment Variables (Optional)
In the Vercel project configuration screen:
- **Framework Preset**: Other (automatically detected from `vercel.json`).
- **Root Directory**: `./` (leave default).
- Under **Environment Variables**, add the following (optional if you want remote MySQL; if omitted, SQLite auto-runs):
  - `APP_ENV` = `production`
  - `DB_DRIVER` = `sqlite` *(or `mysql` if using a cloud database)*
  - *(Optional Cloud MySQL)*:
    - `DB_HOST` = `your-cloud-mysql-host.com`
    - `DB_PORT` = `3306`
    - `DB_NAME` = `placement_portal`
    - `DB_USER` = `your_username`
    - `DB_PASS` = `your_password`
    - `DB_SSL` = `true`

### Step 4: Click Deploy
Click **"Deploy"**. Vercel will build the serverless functions and provision a live URL (e.g., `https://student-placement-portal.vercel.app`).

---

## 🗄 Free Cloud MySQL Database Providers (If using MySQL on Vercel)

If you want a persistent MySQL database with your Vercel deployment, you can provision a free cloud database in 2 minutes:

| Provider | Free Tier | Setup |
| :--- | :--- | :--- |
| **TiDB Serverless** | 5 GB Free Forever | Sign up at [pingcap.com](https://pingcap.com), create a free cluster, copy host/user/password to Vercel env vars. |
| **Aiven MySQL** | Free Trial / Credits | Create a managed MySQL service at [aiven.io](https://aiven.io). |
| **Railway MySQL** | $5 monthly free credit | One-click MySQL plugin at [railway.app](https://railway.app). |

Import the initial tables using `backend/database/database.sql`.

---

## 💻 Option 2: Running Locally (XAMPP / PHP Built-in Server)

### Using 1-Click Startup:
Double-click `start.bat` or run:
```bash
php -S localhost:8000
```
Open [http://localhost:8000](http://localhost:8000) in your browser.

### Demo Accounts:
- **Student**: `aarav.patel@apextech.edu` / `Student@123`
- **Recruiter**: `hr@innovatetech.com` / `Recruiter@123`
- **Placement Officer (Admin)**: `admin@apextech.edu` / `Admin@123`
