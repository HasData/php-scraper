<?php

/**
 * DOM Parsing with XPath
 * 
 * Extracts product data from a book catalog using XPath.
 * XPath is 585% faster than CSS selectors in Symfony DomCrawler.
 */

require __DIR__ . '/../vendor/autoload.php';

use Symfony\Component\DomCrawler\Crawler;

echo "Fetching product catalog...\n";
$html = file_get_contents('https://books.toscrape.com/catalogue/page-1.html');
$crawler = new Crawler($html);

echo "Extracting products...\n";
$products = $crawler->filterXPath('//article[@class="product_pod"]')->each(function (Crawler $node) {
    // Title (with safety check). The link text is cut short, the title attribute is complete
    $titleNode = $node->filterXPath('.//h3/a');
    $title = $titleNode->count() ? $titleNode->attr('title') : 'N/A';
    
    // Availability (optional field)
    $availability = $node->filterXPath('.//p[@class="instock availability"]');
    $availabilityText = $availability->count() ? trim($availability->text()) : 'N/A';
    
    // Current price
    $priceNode = $node->filterXPath('.//p[@class="price_color"]');
    $actualPrice = $priceNode->count() ? $priceNode->text() : '0';
    
    // Star rating (the class reads "star-rating Three")
    $ratingNode = $node->filterXPath('.//p[contains(@class, "star-rating")]');
    $rating = $ratingNode->count() ? trim(str_replace('star-rating', '', $ratingNode->attr('class'))) : null;
    
    // Product URL
    $url = $titleNode->count() ? $titleNode->attr('href') : null;
    
    // Image
    $imageNode = $node->filterXPath('.//div[@class="image_container"]//img');
    $image = $imageNode->count() ? $imageNode->attr('src') : null;
    
    return [
        'title' => $title,
        'availability' => $availabilityText,
        'price' => $actualPrice,
        'rating' => $rating,
        'url' => $url ? 'https://books.toscrape.com/catalogue/' . $url : null,
        'image' => $image ? 'https://books.toscrape.com/' . ltrim($image, './') : null,
    ];
});

// Display results
echo "\n" . count($products) . " products found:\n\n";
foreach ($products as $i => $product) {
    echo ($i + 1) . ". {$product['title']}\n";
    echo "   Price: {$product['price']}";
    if ($product['rating']) {
        echo " (rating: {$product['rating']})";
    }
    echo "\n";
    echo "   Availability: {$product['availability']}\n";
    echo "   URL: {$product['url']}\n";
    echo str_repeat('-', 80) . "\n";
}

// Save to JSON
file_put_contents('products.json', json_encode($products, JSON_PRETTY_PRINT));
echo "\n✓ Products saved to products.json\n";

?>
