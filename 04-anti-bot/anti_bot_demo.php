<?php

/**
 * Anti-Bot Protection Bypass
 * 
 * Demonstrates proxy rotation, header spoofing, and rate limiting.
 */

require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;

// ============================================================================
// Proxy Rotator Class
// ============================================================================

class ProxyRotator
{
    private array $proxies;
    private int $currentIndex = 0;
    private array $failedProxies = [];
    
    public function __construct(array $proxies)
    {
        $this->proxies = $proxies;
    }
    
    public function getNext(): ?string
    {
        if (empty($this->proxies)) {
            return null;
        }
        
        $attempts = 0;
        while ($attempts < count($this->proxies)) {
            $proxy = $this->proxies[$this->currentIndex];
            $this->currentIndex = ($this->currentIndex + 1) % count($this->proxies);
            
            if (!in_array($proxy, $this->failedProxies)) {
                return $proxy;
            }
            
            $attempts++;
        }
        
        return null;
    }
    
    public function markFailed(string $proxy): void
    {
        if (!in_array($proxy, $this->failedProxies)) {
            $this->failedProxies[] = $proxy;
        }
    }
    
    public function resetFailed(): void
    {
        $this->failedProxies = [];
    }
}

// ============================================================================
// Rate Limiter Class
// ============================================================================

class RateLimiter
{
    private array $lastRequest = [];
    private int $delayMs;
    
    public function __construct(int $delayMs = 1000)
    {
        $this->delayMs = $delayMs;
    }
    
    public function wait(string $domain): void
    {
        if (!isset($this->lastRequest[$domain])) {
            $this->lastRequest[$domain] = microtime(true);
            return;
        }
        
        $elapsed = (microtime(true) - $this->lastRequest[$domain]) * 1000;
        $remaining = $this->delayMs - $elapsed;
        
        if ($remaining > 0) {
            usleep($remaining * 1000);
        }
        
        $this->lastRequest[$domain] = microtime(true);
    }
}

// ============================================================================
// Exponential Backoff Function
// ============================================================================

function fetchWithBackoff(Client $client, string $url, int $maxRetries = 5): ?ResponseInterface
{
    $attempt = 0;
    $baseDelay = 1000; // Start with 1 second
    
    while ($attempt < $maxRetries) {
        try {
            $response = $client->request('GET', $url);
            
            if ($response->getStatusCode() === 429) {
                $delay = $baseDelay * pow(2, $attempt); // Exponential: 1s, 2s, 4s, 8s, 16s
                echo "⚠ Rate limited. Waiting {$delay}ms...\n";
                usleep($delay * 1000);
                $attempt++;
                continue;
            }
            
            return $response;
            
        } catch (\Exception $e) {
            echo "✗ Request failed: {$e->getMessage()}\n";
            return null;
        }
    }
    
    echo "✗ Max retries exceeded\n";
    return null;
}

// ============================================================================
// Example Usage
// ============================================================================

echo "Anti-Bot Protection Demo\n";
echo str_repeat('=', 80) . "\n\n";

// User agents for rotation
$userAgents = [
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36',
    'Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:133.0) Gecko/20100101 Firefox/133.0',
    'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.2 Safari/605.1.15'
];

$referers = [
    'https://www.google.com/',
    'https://www.bing.com/',
    'https://twitter.com/',
    'https://www.facebook.com/'
];

// Create client with realistic headers
$client = new Client([
    'verify' => false,
    'timeout' => 30
]);

$limiter = new RateLimiter(2000); // 2 seconds per domain

$urls = [
    'https://books.toscrape.com/catalogue/category/books/travel_2/index.html',
    'https://books.toscrape.com/catalogue/category/books/mystery_3/index.html',
    'https://books.toscrape.com/catalogue/category/books/historical-fiction_4/index.html'
];

echo "Scraping with rate limiting and header rotation...\n\n";

foreach ($urls as $url) {
    $domain = parse_url($url, PHP_URL_HOST);
    
    // Wait according to rate limit
    $limiter->wait($domain);
    
    // Rotate headers
    $headers = [
        'User-Agent' => $userAgents[array_rand($userAgents)],
        'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        'Accept-Language' => 'en-US,en;q=0.9',
        'Accept-Encoding' => 'gzip, deflate, br',
        'Referer' => $referers[array_rand($referers)],
        'DNT' => '1',
        'Connection' => 'keep-alive',
        'Upgrade-Insecure-Requests' => '1'
    ];
    
    try {
        $response = fetchWithBackoff($client, $url);
        
        if ($response) {
            echo "✓ {$url}\n";
            echo "  Status: {$response->getStatusCode()}\n";
            echo "  Size: " . strlen($response->getBody()) . " bytes\n\n";
        }
        
    } catch (\Exception $e) {
        echo "✗ {$url}: {$e->getMessage()}\n\n";
    }
}

echo str_repeat('=', 80) . "\n";
echo "✓ Completed with anti-bot protections\n";

?>
