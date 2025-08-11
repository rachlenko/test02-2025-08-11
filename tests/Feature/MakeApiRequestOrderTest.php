<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MakeApiRequestOrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test command with version 1 API format
     */
    public function test_api_request_command_creates_order_from_v1(): void
    {
        // Mock HTTP response for V1 API
        Http::fake([
            'https://example.com/api/v1/posts' => Http::response([
                'data' => [
                    'uuid' => 'test-uuid',
                    'number' => 'ORD-2025-00001',
                    'status' => 'created',
                    'total' => 150.00,
                    'currency' => 'EUR',
                    'created_at' => '2025-08-11T07:35:26.000000Z',
                ]
            ], 201),
        ]);

        $testData = [
            'customer_name' => 'John Doe',
            'customer_nif' => '123456789',
            'currency' => 'EUR',
            'items' => [
                [
                    'sku' => 'ABC-123',
                    'qty' => 2,
                    'unit_price' => 75.00
                ]
            ]
        ];

        $this->artisan('api:request', [
            'url' => 'https://example.com/api/v1/posts',
            '--api-version' => '1',
            '--data' => json_encode($testData)
        ])
        ->expectsOutput('Making POST request to: https://example.com/api/v1/posts')
        ->expectsOutput('Using API version: 1')
        ->assertExitCode(0);

        // Verify an order was created
        $this->assertDatabaseCount('orders', 1);
        
        $order = Order::first();
        $this->assertEquals('John Doe', $order->customer_name);
        $this->assertEquals('123456789', $order->customer_nif);
        $this->assertEquals('EUR', $order->currency);
        $this->assertEquals('created', $order->status);
        $this->assertEquals($testData['items'], $order->items);
        $this->assertEquals(150.00, $order->total);
    }

    /**
     * Test command with version 2 API format (JSON:API)
     */
    public function test_api_request_command_creates_order_from_v2(): void
    {
        // Mock HTTP response for V2 API
        Http::fake([
            'https://example.com/api/v2/posts' => Http::response([
                'links' => [
                    'self' => 'https://example.com/api/v2/order/ORD-2025-00001'
                ],
                'data' => [
                    'type' => 'orders',
                    'id' => 'ORD-2025-00001',
                    'attributes' => [
                        'uuid' => 'test-uuid',
                        'status' => 'created',
                        'currency' => 'USD',
                        'total' => 150.00,
                        'created_at' => '2025-08-11T07:35:26.000000Z',
                    ]
                ]
            ], 201),
        ]);

        $testData = [
            'data' => [
                'type' => 'orders',
                'attributes' => [
                    'customer' => [
                        'name' => 'Jane Doe',
                        'nif' => '987654321'
                    ],
                    'summary' => [
                        'currency' => 'USD'
                    ],
                    'lines' => [
                        [
                            'sku' => 'DEF-456',
                            'qty' => 1,
                            'price' => 150.00
                        ]
                    ]
                ]
            ]
        ];

        $this->artisan('api:request', [
            'url' => 'https://example.com/api/v2/posts',
            '--api-version' => '2',
            '--data' => json_encode($testData)
        ])
        ->expectsOutput('Making POST request to: https://example.com/api/v2/posts')
        ->expectsOutput('Using API version: 2')
        ->assertExitCode(0);

        // Verify an order was created with converted data
        $this->assertDatabaseCount('orders', 1);
        
        $order = Order::first();
        $this->assertEquals('Jane Doe', $order->customer_name);
        $this->assertEquals('987654321', $order->customer_nif);
        $this->assertEquals('USD', $order->currency);
        $this->assertEquals('created', $order->status);
        
        // Check that lines were converted to items format
        $expectedItems = [
            [
                'sku' => 'DEF-456',
                'qty' => 1,
                'unit_price' => 150.00
            ]
        ];
        $this->assertEquals($expectedItems, $order->items);
        $this->assertEquals(150.00, $order->total);
    }

    /**
     * Test command with invalid version
     */
    public function test_api_request_command_with_invalid_version(): void
    {
        $this->artisan('api:request', [
            'url' => 'https://example.com/api/posts',
            '--api-version' => '3',
        ])
        ->expectsOutput('Version must be either 1 or 2')
        ->assertExitCode(1);

        // Verify no order was created
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Test command with invalid JSON data
     */
    public function test_api_request_command_with_invalid_json(): void
    {
        $this->artisan('api:request', [
            'url' => 'https://example.com/api/posts',
            '--api-version' => '1',
            '--data' => 'invalid-json'
        ])
        ->expectsOutput('Invalid JSON data provided')
        ->assertExitCode(1);

        // Verify no order was created
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Test command handles HTTP errors gracefully
     */
    public function test_api_request_command_handles_http_errors(): void
    {
        // Mock HTTP error response
        Http::fake([
            'https://example.com/api/posts' => Http::response([
                'error' => 'This database currently unavailable'
            ], 503),
        ]);

        $testData = [
            'customer_name' => 'Test User',
            'currency' => 'EUR',
            'items' => []
        ];

        $this->artisan('api:request', [
            'url' => 'https://example.com/api/posts',
            '--api-version' => '1',
            '--data' => json_encode($testData)
        ])
        ->assertExitCode(1);

        // Verify no order was created due to failed request
        $this->assertDatabaseCount('orders', 0);
    }

    /**
     * Test command without data option creates order with defaults
     */
    public function test_api_request_command_without_data(): void
    {
        // Mock HTTP response
        Http::fake([
            'https://example.com/api/posts' => Http::response(['status' => 'ok'], 200),
        ]);

        $this->artisan('api:request', [
            'url' => 'https://example.com/api/posts',
            '--api-version' => '1',
        ])
        ->assertExitCode(0);

        // Verify an order was created with default values
        $this->assertDatabaseCount('orders', 1);
        
        $order = Order::first();
        $this->assertEquals('API Request User', $order->customer_name);
        $this->assertEquals('000000000', $order->customer_nif);
        $this->assertEquals('EUR', $order->currency);
        $this->assertEquals([], $order->items);
    }

    /**
     * Test command with local API endpoints
     */
    public function test_api_request_with_local_endpoints(): void
    {
        // Mock successful response
        Http::fake([
            'http://localhost:8000/api/v1/posts' => Http::response([
                'data' => [
                    'uuid' => 'local-uuid',
                    'number' => 'ORD-2025-00002',
                    'status' => 'created',
                    'total' => 100.00,
                    'currency' => 'EUR',
                ]
            ], 201),
        ]);

        $testData = [
            'customer_name' => 'Local Test',
            'customer_nif' => '111111111',
            'currency' => 'EUR',
            'items' => [
                [
                    'sku' => 'LOCAL-001',
                    'qty' => 1,
                    'unit_price' => 100.00
                ]
            ]
        ];

        $this->artisan('api:request', [
            'url' => 'http://localhost:8000/api/v1/posts',
            '--api-version' => '1',
            '--data' => json_encode($testData)
        ])
        ->assertExitCode(0);

        // Verify order was created
        $this->assertDatabaseCount('orders', 1);
        $order = Order::first();
        $this->assertEquals('Local Test', $order->customer_name);
        $this->assertEquals(100.00, $order->total);
    }
}