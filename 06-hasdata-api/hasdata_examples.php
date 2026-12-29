<?php

/**
 * HasData API Integration Examples
 * 
 * Demonstrates:
 * 1. Basic JS rendering
 * 2. AI-powered extraction (no CSS selectors needed)
 * 3. Different output formats (HTML, Markdown, JSON)
 */

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;

// IMPORTANT: Replace with your actual HasData API key
$apiKey = 'YOUR-HASDATA-API-KEY';

if ($apiKey === 'YOUR-HASDATA-API-KEY') {
    echo "⚠ Please set your HasData API key in the script\n";
    echo "Get your key at: https://hasdata.com/\n";
    exit(1);
}

$client = new Client([
    'verify' => false,
    'timeout' => 80,
    'connect_timeout' => 15,
]);

echo "HasData API Integration Examples\n";
echo str_repeat('=', 80) . "\n\n";

// ============================================================================
// Example 1: Basic JS Rendering
// ============================================================================

echo "1. Basic JavaScript Rendering\n";
echo str_repeat('-', 80) . "\n";

try {
    $response = $client->request('POST', 'https://api.hasdata.com/scrape/web', [
        'headers' => [
            'Content-Type' => 'application/json',
            'x-api-key' => $apiKey
        ],
        'json' => [
            'url' => 'https://dev.to/',
            'jsRendering' => true,
            'proxyType' => 'datacenter',
            'proxyCountry' => 'US'
        ]
    ]);
    
    $result = json_decode($response->getBody(), true);
    $html = $result['content'] ?? '';
    
    echo "✓ Page rendered successfully\n";
    echo "  HTML size: " . strlen($html) . " bytes\n";
    echo "  First 200 chars: " . substr(strip_tags($html), 0, 200) . "...\n\n";
    
} catch (\Exception $e) {
    echo "✗ Error: {$e->getMessage()}\n\n";
}

// ============================================================================
// Example 2: AI-Powered Extraction
// ============================================================================

echo "2. AI-Powered Data Extraction\n";
echo str_repeat('-', 80) . "\n";
echo "Extracting articles from dev.to using AI rules...\n\n";

try {
    $response = $client->request('POST', 'https://api.hasdata.com/scrape/web', [
        'headers' => [
            'Content-Type' => 'application/json',
            'x-api-key' => $apiKey
        ],
        'json' => [
            'url' => 'https://dev.to/',
            'aiExtractRules' => [
                'articles' => [
                    'type' => 'list',
                    'output' => [
                        'title' => [
                            'description' => 'article title',
                            'type' => 'string'
                        ],
                        'author' => [
                            'type' => 'string'
                        ],
                        'publishDate' => [
                            'type' => 'string'
                        ],
                        'reactions' => [
                            'description' => 'number of reactions or likes',
                            'type' => 'number'
                        ]
                    ]
                ]
            ]
        ]
    ]);
    
    $result = json_decode($response->getBody(), true);
    $articles = $result['aiResponse']['articles'] ?? [];
    
    echo "✓ Extracted " . count($articles) . " articles\n\n";
    
    // Display first 3 articles
    foreach (array_slice($articles, 0, 3) as $i => $article) {
        echo ($i + 1) . ". {$article['title']}\n";
        echo "   Author: {$article['author']}\n";
        echo "   Published: {$article['publishDate']}\n";
        echo "   Reactions: " . ($article['reactions'] ?? 'N/A') . "\n\n";
    }
    
} catch (\Exception $e) {
    echo "✗ Error: {$e->getMessage()}\n\n";
}

// ============================================================================
// Example 3: Different Output Formats
// ============================================================================

echo "3. Output Format Options\n";
echo str_repeat('-', 80) . "\n";

$formats = ['html', 'markdown', 'json', 'text'];

foreach ($formats as $format) {
    try {
        $response = $client->request('POST', 'https://api.hasdata.com/scrape/web', [
            'headers' => [
                'Content-Type' => 'application/json',
                'x-api-key' => $apiKey
            ],
            'json' => [
                'url' => 'https://dev.to/',
                'jsRendering' => true,
                'outputFormat' => [$format]
            ]
        ]);
        
        // html, markdown, and text return the raw document; json returns metadata without a content field
        $content = (string) $response->getBody();
        
        echo "✓ {$format}: " . strlen($content) . " bytes\n";
        
    } catch (\Exception $e) {
        echo "✗ {$format}: {$e->getMessage()}\n";
    }
}

echo "\n" . str_repeat('=', 80) . "\n";
echo "HasData API Features:\n";
echo "  ✓ JavaScript rendering\n";
echo "  ✓ Proxy rotation (datacenter/residential)\n";
echo "  ✓ AI-powered extraction (no CSS selectors)\n";
echo "  ✓ Multiple output formats\n";
echo "  ✓ Anti-bot bypass\n";
echo "  ✓ CAPTCHA solving\n\n";

echo "Learn more: https://hasdata.com/docs\n";

?>
