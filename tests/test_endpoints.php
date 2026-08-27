<?php
/**
 * Automated HTTP & Full-Stack System Verification Suite
 * Student Placement Portal
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

$baseUrl = 'http://127.0.0.1:8000';

echo "========================================================\n";
echo "🎓 NEXTGEN STUDENT PLACEMENT PORTAL - SYSTEM VERIFICATION\n";
echo "========================================================\n\n";

$testsPassed = 0;
$totalTests = 0;

function runTest($title, $callback) {
    global $testsPassed, $totalTests;
    $totalTests++;
    echo "[TEST " . str_pad($totalTests, 2, '0', STR_PAD_LEFT) . "] {$title}... ";
    try {
        $result = $callback();
        if ($result === true) {
            echo "✅ PASSED\n";
            $testsPassed++;
        } else {
            echo "❌ FAILED: {$result}\n";
        }
    } catch (Exception $e) {
        echo "❌ EXCEPTION: " . $e->getMessage() . "\n";
    }
}

class TestClient {
    private $ch;
    private string $cookieFile;

    public function __construct() {
        $this->cookieFile = sys_get_temp_dir() . '/cookie_' . uniqid() . '.txt';
        $this->ch = curl_init();
        curl_setopt($this->ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($this->ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($this->ch, CURLOPT_COOKIEJAR, $this->cookieFile);
        curl_setopt($this->ch, CURLOPT_COOKIEFILE, $this->cookieFile);
    }

    public function get(string $url): array {
        curl_setopt($this->ch, CURLOPT_URL, $url);
        curl_setopt($this->ch, CURLOPT_POST, false);
        $body = curl_exec($this->ch);
        $status = curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
        $effUrl = curl_getinfo($this->ch, CURLINFO_EFFECTIVE_URL);
        return ['status' => $status, 'body' => $body, 'effective_url' => $effUrl];
    }

    public function post(string $url, array $data): array {
        curl_setopt($this->ch, CURLOPT_URL, $url);
        curl_setopt($this->ch, CURLOPT_POST, true);
        curl_setopt($this->ch, CURLOPT_POSTFIELDS, http_build_query($data));
        $body = curl_exec($this->ch);
        $status = curl_getinfo($this->ch, CURLINFO_HTTP_CODE);
        $effUrl = curl_getinfo($this->ch, CURLINFO_EFFECTIVE_URL);
        return ['status' => $status, 'body' => $body, 'effective_url' => $effUrl];
    }

    public function login(string $baseUrl, string $email, string $password): array {
        $res = $this->get("{$baseUrl}/auth/login.php");
        preg_match('/name="csrf_token" value="([^"]+)"/', $res['body'], $matches);
        $token = $matches[1] ?? '';
        return $this->post("{$baseUrl}/auth/login.php", [
            'csrf_token' => $token,
            'email' => $email,
            'password' => $password
        ]);
    }

    public function __destruct() {
        if ($this->ch) curl_close($this->ch);
        if (file_exists($this->cookieFile)) @unlink($this->cookieFile);
    }
}

// 1. Test Database
runTest("Database Connection & Record Inventory", function() {
    $db = Database::getConnection();
    $u = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $s = (int)$db->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $c = (int)$db->query("SELECT COUNT(*) FROM companies")->fetchColumn();
    $j = (int)$db->query("SELECT COUNT(*) FROM jobs")->fetchColumn();
    $a = (int)$db->query("SELECT COUNT(*) FROM applications")->fetchColumn();
    $p = (int)$db->query("SELECT COUNT(*) FROM placements")->fetchColumn();
    if ($u < 10 || $s < 5 || $c < 4 || $j < 5 || $a < 5 || $p < 3) {
        return "Seeded record counts incomplete";
    }
    return true;
});

// 2. Test Public Landing Page
runTest("Public Landing Page (index.php)", function() use ($baseUrl) {
    $client = new TestClient();
    $res = $client->get("{$baseUrl}/index.php");
    if ($res['status'] !== 200) return "HTTP {$res['status']}";
    if (strpos($res['body'], 'Campus Placement Portal') === false) return "Missing title";
    if (strpos($res['body'], 'Our Leading Recruitment Partners') === false) return "Missing partners";
    return true;
});

// 3. Test Public Job Board
runTest("Public Job Board (jobs.php)", function() use ($baseUrl) {
    $client = new TestClient();
    $res = $client->get("{$baseUrl}/jobs.php");
    if ($res['status'] !== 200) return "HTTP {$res['status']}";
    if (strpos($res['body'], 'Explore Campus Job Openings') === false) return "Missing heading";
    if (strpos($res['body'], 'Associate Software Development Engineer') === false) return "Missing job";
    return true;
});

// 4. Test Job Details Page
runTest("Job Details View (job-details.php?id=1)", function() use ($baseUrl) {
    $client = new TestClient();
    $res = $client->get("{$baseUrl}/job-details.php?id=1");
    if ($res['status'] !== 200) return "HTTP {$res['status']}";
    if (strpos($res['body'], 'Associate Software Development Engineer') === false) return "Missing title";
    return true;
});

// 5. Test Companies Showcase
runTest("Companies Showcase (companies.php)", function() use ($baseUrl) {
    $client = new TestClient();
    $res = $client->get("{$baseUrl}/companies.php");
    if ($res['status'] !== 200) return "HTTP {$res['status']}";
    if (strpos($res['body'], 'Hiring Partners') === false) return "Missing header";
    return true;
});

// 6. Test About & Contact Pages
runTest("About & Contact Pages", function() use ($baseUrl) {
    $client = new TestClient();
    $resA = $client->get("{$baseUrl}/about.php");
    $resC = $client->get("{$baseUrl}/contact.php");
    if ($resA['status'] !== 200 || $resC['status'] !== 200) return "Failed HTTP status";
    return true;
});

// 7. Test Student Login & Workspace
runTest("Student Login & Workspace (student/dashboard.php)", function() use ($baseUrl) {
    $client = new TestClient();
    $login = $client->login($baseUrl, 'student@example.com', 'Password@123');
    if (strpos($login['effective_url'], 'student/dashboard.php') === false && strpos($login['body'], 'Student Workspace') === false) {
        return "Student login did not reach dashboard";
    }

    $apps = $client->get("{$baseUrl}/student/applications.php");
    if ($apps['status'] !== 200 || strpos($apps['body'], 'Application Tracker') === false) {
        return "Student applications page failed";
    }

    $offer = $client->get("{$baseUrl}/student/placement-status.php");
    if ($offer['status'] !== 200 || strpos($offer['body'], 'Placement Status') === false) {
        return "Student placement status page failed";
    }

    return true;
});

// 8. Test Recruiter Login & ATS Pipeline
runTest("Recruiter Login & ATS Pipeline (recruiter/dashboard.php)", function() use ($baseUrl) {
    $client = new TestClient();
    $login = $client->login($baseUrl, 'recruiter@example.com', 'Password@123');
    if (strpos($login['effective_url'], 'recruiter/dashboard.php') === false && strpos($login['body'], 'Employer Recruitment Hub') === false) {
        return "Recruiter login did not reach dashboard";
    }

    $ats = $client->get("{$baseUrl}/recruiter/applications.php");
    if ($ats['status'] !== 200 || strpos($ats['body'], 'Candidate ATS') === false) {
        return "Recruiter ATS page failed";
    }

    $jobs = $client->get("{$baseUrl}/recruiter/jobs.php");
    if ($jobs['status'] !== 200 || strpos($jobs['body'], 'Manage Job Postings') === false) {
        return "Recruiter jobs page failed";
    }

    return true;
});

// 9. Test Admin Login & Management
runTest("Admin Login & Executive Control Center (admin/dashboard.php)", function() use ($baseUrl) {
    $client = new TestClient();
    $login = $client->login($baseUrl, 'admin@example.com', 'Password@123');
    if (strpos($login['effective_url'], 'admin/dashboard.php') === false && strpos($login['body'], 'Placement Officer Control Center') === false) {
        return "Admin login did not reach dashboard";
    }

    $students = $client->get("{$baseUrl}/admin/students.php");
    $companies = $client->get("{$baseUrl}/admin/companies.php");
    $jobs = $client->get("{$baseUrl}/admin/jobs.php");
    $placements = $client->get("{$baseUrl}/admin/placements.php");
    $reports = $client->get("{$baseUrl}/admin/reports.php");

    if ($students['status'] !== 200 || $companies['status'] !== 200 || $jobs['status'] !== 200 || $placements['status'] !== 200 || $reports['status'] !== 200) {
        return "Admin views returned non-200 status code";
    }

    return true;
});

// 10. Test CSV Export Endpoints
runTest("Admin CSV Export Functionality", function() use ($baseUrl) {
    $client = new TestClient();
    $client->login($baseUrl, 'admin@example.com', 'Password@123');

    $csvS = $client->get("{$baseUrl}/admin/students.php?export=csv");
    if (strpos($csvS['body'], 'Roll Number') === false || strpos($csvS['body'], 'Aarav Patel') === false) {
        return "Failed student CSV export";
    }

    $csvP = $client->get("{$baseUrl}/admin/placements.php?export=csv");
    if (strpos($csvP['body'], 'Offered Package (CTC)') === false || strpos($csvP['body'], 'InnovateTech') === false) {
        return "Failed placements CSV export";
    }

    return true;
});

// 11. Test Web Installer & Diagnostics
runTest("Web Installer & Diagnostics (install.php)", function() use ($baseUrl) {
    $client = new TestClient();
    $res = $client->get("{$baseUrl}/install.php");
    if ($res['status'] !== 200 || strpos($res['body'], 'Database Setup & Diagnostics') === false) {
        return "Install page failed";
    }
    return true;
});

// 12. Test Role Security Enforcement (403/Redirect Guards)
runTest("RBAC Role Security & Guard Enforcement", function() use ($baseUrl) {
    $unauthClient = new TestClient();
    // Unauthenticated access to admin should redirect to login
    $adminRes = $unauthClient->get("{$baseUrl}/admin/dashboard.php");
    if (strpos($adminRes['effective_url'], 'auth/login.php') === false) {
        return "Unauthenticated access was not redirected to login";
    }

    // Student trying to access admin dashboard should be blocked (403 or redirect)
    $studentClient = new TestClient();
    $studentClient->login($baseUrl, 'student@example.com', 'Password@123');
    $blockedRes = $studentClient->get("{$baseUrl}/admin/dashboard.php");
    if (strpos($blockedRes['body'], 'Access Denied') === false && strpos($blockedRes['body'], '403') === false && strpos($blockedRes['effective_url'], 'dashboard') !== false && strpos($blockedRes['effective_url'], 'admin') !== false) {
        return "Student was not blocked from admin dashboard";
    }

    return true;
});

echo "\n========================================================\n";
echo "📊 RESULTS: {$testsPassed} / {$totalTests} Tests Passed successfully!\n";
echo "========================================================\n";
