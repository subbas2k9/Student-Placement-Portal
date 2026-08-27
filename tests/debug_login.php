<?php
$baseUrl = 'http://127.0.0.1:8000';
$cookieFile = __DIR__ . '/test_sess.txt';
if (file_exists($cookieFile)) unlink($cookieFile);

// Persistent cURL
$ch = curl_init();
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);

// 1. GET login page
curl_setopt($ch, CURLOPT_URL, "{$baseUrl}/auth/login.php");
curl_setopt($ch, CURLOPT_POST, false);
$html = curl_exec($ch);

preg_match('/name="csrf_token" value="([^"]+)"/', $html, $matches);
$token = $matches[1] ?? '';
echo "CSRF Token: " . $token . "\n";

// 2. POST login credentials
curl_setopt($ch, CURLOPT_URL, "{$baseUrl}/auth/login.php");
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'csrf_token' => $token,
    'email' => 'student@example.com',
    'password' => 'Password@123'
]));
$postHtml = curl_exec($ch);

echo "Effective URL after POST: " . curl_getinfo($ch, CURLINFO_EFFECTIVE_URL) . "\n";

if (preg_match('/alert alert-danger[^>]*>(.*?)<\/div>/s', $postHtml, $m)) {
    echo "Alert: " . trim(strip_tags($m[1])) . "\n";
} else {
    echo "Success! Reached Dashboard.\n";
    if (preg_match('/<h[1-5][^>]*>(.*?)<\/h[1-5]>/', $postHtml, $h)) {
        echo "Heading on Page: " . strip_tags($h[1]) . "\n";
    }
}
curl_close($ch);
@unlink($cookieFile);
