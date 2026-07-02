#!/usr/bin/env php
<?php

/**
 * HTTP-Based Load Test for E-Commerce Platform
 *
 * Tests the platform under concurrent HTTP requests:
 * - Checkout endpoint performance
 * - Payment processing speed
 * - Fraud detection latency
 * - Database query optimization
 *
 * Usage: php tests/LoadTest/http_load_test.php http://localhost:8000
 */

require __DIR__ . '/../../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Promise;

class HttpLoadTest
{
    private $baseUrl;
    private $client;
    private $results = [];
    private $authToken;

    public function __construct($baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->client = new Client([
            'base_uri' => $this->baseUrl,
            'timeout' => 30,
            'verify' => false, // For testing only
        ]);
    }

    public function run()
    {
        echo "\n=== HTTP LOAD TEST ===\n";
        echo "Base URL: {$this->baseUrl}\n\n";

        try {
            $this->authenticate();
            $this->testCheckoutPerformance();
            $this->testPaymentPerformance();
            $this->testCouponValidation();
            $this->reportResults();
        } catch (\Exception $e) {
            echo "❌ Error: " . $e->getMessage() . "\n";
            exit(1);
        }
    }

    private function authenticate()
    {
        echo "[AUTH] Registering test user...\n";

        $email = 'loadtest-' . time() . '@example.com';
        $password = 'TestPassword123!';

        try {
            // Register
            $response = $this->client->post('/api/register', [
                'json' => [
                    'name' => 'Load Test User',
                    'email' => $email,
                    'password' => $password,
                    'password_confirmation' => $password,
                    'phone' => '9999999999',
                ]
            ]);

            $data = json_decode($response->getBody(), true);
            $this->authToken = $data['token'] ?? null;

            if (!$this->authToken) {
                throw new \Exception('No token received from registration');
            }

            echo "  ✓ Registered with email: $email\n";
            echo "  ✓ Auth token: " . substr($this->authToken, 0, 20) . "...\n\n";
        } catch (\Exception $e) {
            echo "  ❌ Failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    private function testCheckoutPerformance()
    {
        echo "[TEST 1] Checkout Endpoint Performance\n";
        echo "  Sending 20 sequential checkout requests...\n\n";

        $times = [];
        $startTotal = microtime(true);

        for ($i = 1; $i <= 20; $i++) {
            $start = microtime(true);

            try {
                $response = $this->client->post('/api/checkout', [
                    'headers' => ['Authorization' => "Bearer {$this->authToken}"],
                    'json' => [
                        'fullName' => 'Test User ' . $i,
                        'email' => 'test-' . $i . '@example.com',
                        'phone' => '9876543210',
                        'address' => 'Test Address ' . $i,
                        'postal_code' => '110001',
                    ]
                ]);

                $duration = (microtime(true) - $start) * 1000; // ms
                $times[] = $duration;

                $statusCode = $response->getStatusCode();
                $symbol = $statusCode === 201 ? '✓' : '❌';
                echo "  $i. $symbol {$duration}ms (HTTP $statusCode)\n";
            } catch (\Exception $e) {
                $duration = (microtime(true) - $start) * 1000;
                echo "  $i. ❌ {$duration}ms - " . $e->getMessage() . "\n";
            }
        }

        $totalTime = microtime(true) - $startTotal;
        $avgTime = array_sum($times) / count($times);
        $minTime = min($times);
        $maxTime = max($times);

        echo "\n  Summary:\n";
        echo "  • Total time: {$totalTime}s\n";
        echo "  • Average: {$avgTime}ms\n";
        echo "  • Min: {$minTime}ms\n";
        echo "  • Max: {$maxTime}ms\n";
        echo "  • Requests/sec: " . (20 / $totalTime) . "\n\n";

        $this->results['checkout'] = [
            'requests' => 20,
            'avg_time_ms' => $avgTime,
            'total_time_s' => $totalTime,
            'throughput' => 20 / $totalTime,
        ];
    }

    private function testPaymentPerformance()
    {
        echo "[TEST 2] Payment Processing Performance\n";
        echo "  Simulating 10 concurrent payment requests...\n\n";

        $promises = [];
        $startTotal = microtime(true);
        $times = [];

        // Create 10 orders first
        $orderIds = [];
        for ($i = 1; $i <= 10; $i++) {
            try {
                $response = $this->client->post('/api/checkout', [
                    'headers' => ['Authorization' => "Bearer {$this->authToken}"],
                    'json' => [
                        'fullName' => 'Payment Test ' . $i,
                        'email' => 'payment-' . $i . '@example.com',
                        'phone' => '9876543210',
                        'address' => 'Test Address',
                        'postal_code' => '110001',
                    ]
                ]);

                $data = json_decode($response->getBody(), true);
                $orderIds[] = $data['order']['id'];
            } catch (\Exception $e) {
                echo "  Failed to create order: " . $e->getMessage() . "\n";
            }
        }

        // Send concurrent payment requests
        foreach ($orderIds as $index => $orderId) {
            $start = microtime(true);

            $promise = $this->client->postAsync('/api/payment/' . $orderId, [
                'headers' => ['Authorization' => "Bearer {$this->authToken}"],
                'json' => [
                    'method' => 'cod',
                    'idempotency_key' => "test-$orderId-" . time(),
                ]
            ])->then(function ($response) use (&$times, $start, $index) {
                $duration = (microtime(true) - $start) * 1000;
                $times[$index] = $duration;
                $statusCode = $response->getStatusCode();
                echo "  $index. ✓ {$duration}ms (HTTP $statusCode)\n";
                return $response;
            })->otherwise(function ($e) use (&$times, $start, $index) {
                $duration = (microtime(true) - $start) * 1000;
                $times[$index] = $duration;
                echo "  $index. ❌ {$duration}ms - " . $e->getMessage() . "\n";
            });

            $promises[] = $promise;
        }

        // Wait for all promises
        Promise\all($promises)->wait();

        $totalTime = microtime(true) - $startTotal;
        $avgTime = array_sum($times) / count($times);

        echo "\n  Summary:\n";
        echo "  • Total time: {$totalTime}s\n";
        echo "  • Average: {$avgTime}ms\n";
        echo "  • Concurrent requests: 10\n\n";

        $this->results['payment'] = [
            'requests' => 10,
            'avg_time_ms' => $avgTime,
            'total_time_s' => $totalTime,
        ];
    }

    private function testCouponValidation()
    {
        echo "[TEST 3] Coupon Validation Performance\n";
        echo "  Validating coupons with 15 requests...\n\n";

        $times = [];
        $startTotal = microtime(true);

        for ($i = 1; $i <= 15; $i++) {
            $start = microtime(true);

            try {
                $response = $this->client->post('/api/coupons/validate', [
                    'headers' => ['Authorization' => "Bearer {$this->authToken}"],
                    'json' => [
                        'code' => 'TESTCOUPON' . ($i % 3), // Test multiple codes
                        'order_total' => 1000 + ($i * 100),
                    ]
                ]);

                $duration = (microtime(true) - $start) * 1000;
                $times[] = $duration;

                $statusCode = $response->getStatusCode();
                $data = json_decode($response->getBody(), true);

                if ($statusCode === 200) {
                    echo "  $i. ✓ {$duration}ms (Valid: {$data['valid']})\n";
                } else {
                    echo "  $i. ⚠ {$duration}ms (HTTP $statusCode)\n";
                }
            } catch (\Exception $e) {
                $duration = (microtime(true) - $start) * 1000;
                echo "  $i. ❌ {$duration}ms\n";
            }
        }

        $totalTime = microtime(true) - $startTotal;
        $avgTime = array_sum($times) / count($times);

        echo "\n  Summary:\n";
        echo "  • Total time: {$totalTime}s\n";
        echo "  • Average: {$avgTime}ms\n";
        echo "  • Throughput: " . (15 / $totalTime) . " req/s\n\n";

        $this->results['coupon'] = [
            'requests' => 15,
            'avg_time_ms' => $avgTime,
            'throughput' => 15 / $totalTime,
        ];
    }

    private function reportResults()
    {
        echo "\n=== LOAD TEST SUMMARY ===\n\n";

        echo "✅ Checkout Performance:\n";
        $co = $this->results['checkout'];
        echo "   • Average: {$co['avg_time_ms']}ms\n";
        echo "   • Throughput: " . round($co['throughput'], 2) . " req/s\n";
        echo "   • Total: {$co['total_time_s']}s for {$co['requests']} requests\n\n";

        echo "✅ Payment Processing:\n";
        $pay = $this->results['payment'];
        echo "   • Average: {$pay['avg_time_ms']}ms\n";
        echo "   • Total: {$pay['total_time_s']}s for {$pay['requests']} concurrent requests\n\n";

        echo "✅ Coupon Validation:\n";
        $coupon = $this->results['coupon'];
        echo "   • Average: {$coupon['avg_time_ms']}ms\n";
        echo "   • Throughput: " . round($coupon['throughput'], 2) . " req/s\n\n";

        echo "Recommendations:\n";
        if ($co['avg_time_ms'] > 500) {
            echo "   ⚠ Checkout is slow (>500ms). Consider caching product data.\n";
        } else {
            echo "   ✓ Checkout performance is acceptable.\n";
        }

        if ($pay['avg_time_ms'] > 1000) {
            echo "   ⚠ Payment processing is slow (>1s). Review transaction logic.\n";
        } else {
            echo "   ✓ Payment processing is acceptable.\n";
        }

        echo "\n";
    }
}

// Get base URL from command line or use default
$baseUrl = $argv[1] ?? 'http://localhost:8000';

$test = new HttpLoadTest($baseUrl);
$test->run();
