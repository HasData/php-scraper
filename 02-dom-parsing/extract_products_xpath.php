<?php

/**
 * DOM Parsing with XPath
 * 
 * Extracts product data from electronics catalog using XPath.
 * XPath is 585% faster than CSS selectors in Symfony DomCrawler.
 */

require __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\DomCrawler\Crawler;

echo "Fetching product catalog...\n";
$html = file_get_contents('https://electronics.nop-templates.com/laptops');
$crawler = new Crawler($html);

echo "Extracting products...\n";
$products = $crawler->filterXPath('//div[@class="product-item"]')->each(function (Crawler $node) {
    // Title (with safety check)
    $titleNode = $node->filterXPath('.//h2[@class="product-title"]/a');
    $title = $titleNode->count() ? $titleNode->text() : 'N/A';
    
    // Description (optional field)
    $description = $node->filterXPath('.//div[@class="description"]');
    $descText = $description->count() ? trim($description->text()) : 'N/A';
    
    // Current price
    $priceNode = $node->filterXPath('.//span[@class="price actual-price"]');
    $actualPrice = $priceNode->count() ? $priceNode->text() : '0';
    
    // Old price (only on sale items)
    $oldPrice = $node->filterXPath('.//span[@class="price old-price"]');
    $oldPriceText = $oldPrice->count() ? $oldPrice->text() : null;
    
    // Product URL
    $url = $titleNode->count() ? $titleNode->attr('href') : null;
    
    // Image
    $imageNode = $node->filterXPath('.//div[@class="picture"]//img');
    $image = $imageNode->count() ? $imageNode->attr('src') : null;
    
    return [
        'title' => $title,
        'description' => $descText,
        'price' => $actualPrice,
        'old_price' => $oldPriceText,
        'url' => $url ? 'https://electronics.nop-templates.com' . $url : null,
        'image' => $image,
    ];
});

// Display results
echo "\n" . count($products) . " products found:\n\n";
foreach ($products as $i => $product) {
    echo ($i + 1) . ". {$product['title']}\n";
    echo "   Price: {$product['price']}";
    if ($product['old_price']) {
        echo " (was {$product['old_price']})";
    }
    echo "\n";
    echo "   Description: {$product['description']}\n";
    echo "   URL: {$product['url']}\n";
    echo str_repeat('-', 80) . "\n";
}

// Save to JSON
file_put_contents('products.json', json_encode($products, JSON_PRETTY_PRINT));
echo "\n✓ Products saved to products.json\n";

?>
