<?php

/**
 * Session Management with Cookie Jar
 * 
 * Demonstrates how to maintain sessions across requests using Guzzle's CookieJar.
 * Logs into a protected dashboard and extracts data.
 */

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Cookie\CookieJar;

// Initialize cookie jar and client
$jar = new CookieJar();
$client = new Client(['cookies' => $jar]);

// Step 1: Login and capture session cookie
echo "Logging in...\n";
$client->request('POST', 'https://www.scrapingcourse.com/login', [
    'form_params' => [
        'email' => 'admin@example.com',
        'password' => 'password'
    ]
]);

// Step 2: Session cookie sent automatically
echo "Accessing dashboard...\n";
$response = $client->request('GET', 'https://www.scrapingcourse.com/dashboard');
$html = $response->getBody()->getContents();

// Step 3: Extract data from protected page
if (strpos($html, 'Dashboard') !== false) {
    echo "✓ Successfully accessed protected dashboard\n";
    echo "Page length: " . strlen($html) . " bytes\n";
} else {
    echo "✗ Login failed - redirected to login page\n";
}

?>
