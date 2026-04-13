<?php

/**
 * Persistent Session with FileCookieJar
 * 
 * Saves cookies to disk for reuse between script runs.
 * Useful for cron jobs and scheduled tasks.
 */

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\FileCookieJar;

$sessionFile = '/tmp/scraper_session.json';

// Create cookie jar that persists to file
$jar = new FileCookieJar($sessionFile, true);
$client = new Client(['cookies' => $jar]);

// Check if session exists
if (!file_exists($sessionFile) || filesize($sessionFile) === 0) {
    echo "No existing session - logging in...\n";
    
    // First run - login and save cookies
    $client->request('POST', 'https://www.scrapingcourse.com/login', [
        'form_params' => [
            'email' => 'admin@example.com',
            'password' => 'password'
        ]
    ]);
    
    echo "✓ Session saved to {$sessionFile}\n";
} else {
    echo "Using existing session from {$sessionFile}\n";
}

// Access protected page (session loaded automatically)
$response = $client->request('GET', 'https://www.scrapingcourse.com/dashboard');
$html = $response->getBody()->getContents();

// Check for session expiration
if (strpos($html, 'login') !== false) {
    echo "⚠ Session expired - re-authenticating...\n";
    
    // Delete old session and re-login
    unlink($sessionFile);
    $client->request('POST', 'https://www.scrapingcourse.com/login', [
        'form_params' => [
            'email' => 'admin@example.com',
            'password' => 'password'
        ]
    ]);
    
    $response = $client->request('GET', 'https://www.scrapingcourse.com/dashboard');
    $html = $response->getBody()->getContents();
}

echo "✓ Dashboard accessed successfully\n";
echo "Page length: " . strlen($html) . " bytes\n";

?>
