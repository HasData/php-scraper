<?php

/**
 * Data Storage Examples
 * 
 * Demonstrates storing scraped data in:
 * - PostgreSQL with JSONB
 * - CSV files
 * - JSON files
 * - JSON Lines (JSONL)
 */

require __DIR__ . '/../vendor/autoload.php';

// Sample product data
$products = [
    [
        'title' => 'A Light in the Attic',
        'price' => 51.77,
        'old_price' => null,
        'url' => 'https://books.toscrape.com/catalogue/a-light-in-the-attic_1000/index.html',
        'scraped_at' => date('Y-m-d H:i:s')
    ],
    [
        'title' => 'Tipping the Velvet',
        'price' => 53.74,
        'old_price' => null,
        'url' => 'https://books.toscrape.com/catalogue/tipping-the-velvet_999/index.html',
        'scraped_at' => date('Y-m-d H:i:s')
    ],
    [
        'title' => 'Soumission',
        'price' => 50.10,
        'old_price' => null,
        'url' => 'https://books.toscrape.com/catalogue/soumission_998/index.html',
        'scraped_at' => date('Y-m-d H:i:s')
    ]
];

echo "Data Storage Examples\n";
echo str_repeat('=', 80) . "\n\n";

// ============================================================================
// 1. PostgreSQL with JSONB
// ============================================================================

echo "1. PostgreSQL Storage (example - not executed)\n";
echo str_repeat('-', 80) . "\n";

$postgresExample = <<<'SQL'
-- Create table
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    url TEXT UNIQUE NOT NULL,
    data JSONB NOT NULL,
    scraped_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert with conflict handling
INSERT INTO products (url, data) 
VALUES (:url, :data)
ON CONFLICT (url) DO UPDATE SET 
    data = :data,
    scraped_at = CURRENT_TIMESTAMP;

-- Query JSONB fields
SELECT data 
FROM products 
WHERE (data->>'price')::numeric > 1000;
SQL;

echo $postgresExample . "\n\n";

// ============================================================================
// 2. CSV Export
// ============================================================================

echo "2. CSV Export\n";
echo str_repeat('-', 80) . "\n";

$csvFile = 'products.csv';
$file = fopen($csvFile, 'w');

// Write header
fputcsv($file, ['title', 'price', 'old_price', 'url', 'scraped_at']);

// Write data
foreach ($products as $product) {
    fputcsv($file, [
        $product['title'],
        $product['price'],
        $product['old_price'] ?? '',
        $product['url'],
        $product['scraped_at']
    ]);
}

fclose($file);
echo "✓ Saved " . count($products) . " products to {$csvFile}\n\n";

// ============================================================================
// 3. JSON Export
// ============================================================================

echo "3. JSON Export\n";
echo str_repeat('-', 80) . "\n";

$jsonFile = 'products.json';
file_put_contents($jsonFile, json_encode($products, JSON_PRETTY_PRINT));
echo "✓ Saved " . count($products) . " products to {$jsonFile}\n\n";

// ============================================================================
// 4. JSON Lines (JSONL) Export
// ============================================================================

echo "4. JSON Lines Export\n";
echo str_repeat('-', 80) . "\n";

$jsonlFile = 'products.jsonl';
$file = fopen($jsonlFile, 'w');

foreach ($products as $product) {
    fwrite($file, json_encode($product) . "\n");
}

fclose($file);
echo "✓ Saved " . count($products) . " products to {$jsonlFile}\n\n";

// ============================================================================
// 5. Duplicate Detection with Hash
// ============================================================================

echo "5. Duplicate Detection\n";
echo str_repeat('-', 80) . "\n";

$processedFile = 'processed_urls.txt';
$processed = file_exists($processedFile) 
    ? file($processedFile, FILE_IGNORE_NEW_LINES) 
    : [];
$processed = array_flip($processed);

$newProducts = [];
foreach ($products as $product) {
    $url = $product['url'];
    
    if (isset($processed[$url])) {
        echo "⊘ Skipping duplicate: {$url}\n";
        continue;
    }
    
    $newProducts[] = $product;
    $processed[$url] = true;
    
    // Mark as processed
    file_put_contents($processedFile, $url . "\n", FILE_APPEND);
    echo "✓ Processing: {$url}\n";
}

echo "\nProcessed " . count($newProducts) . " new products\n";
echo "Skipped " . (count($products) - count($newProducts)) . " duplicates\n\n";

echo str_repeat('=', 80) . "\n";
echo "✓ Data storage examples completed\n";
echo "\nGenerated files:\n";
echo "  - {$csvFile}\n";
echo "  - {$jsonFile}\n";
echo "  - {$jsonlFile}\n";
echo "  - {$processedFile}\n";

?>
