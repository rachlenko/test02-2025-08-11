<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Faker\Factory as Faker;

class OrderApiTest extends TestCase
{
    use RefreshDatabase;

    private \Faker\Generator $faker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->faker = Faker::create();
    }

    /**
     * Test V1 API request construction and response parsing
     */
    public function test_v1_api_request_response_flow(): void
    {
        $items = [
            ['sku' => 'TEST-001', 'qty' => 2, 'unit_price' => 10.50],
            ['sku' => 'TEST-002', 'qty' => 1, 'unit_price' => 5.25],
        ];

        $response = $this->postJson('/api/v1/order', [
            'customer_name' => 'Test Customer',
            'customer_nif' => '123456789',
            'currency' => 'EUR',
            'items' => $items,
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'data' => [
                    'uuid',
                    'number',
                    'status',
                    'total',
                    'currency',
                    'created_at',
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Test Customer',
            'total' => 26.25,
        ]);
    }

    /**
     * Test V2 API request construction and response parsing
     */
    public function test_v2_api_request_response_flow(): void
    {
        $response = $this->postJson('/api/v2/order', [
            'data' => [
                'type' => 'orders',
                'attributes' => [
                    'customer' => [
                        'name' => 'Test Customer',
                        'nif' => '123456789',
                    ],
                    'summary' => [
                        'currency' => 'EUR',
                    ],
                    'lines' => [
                        ['sku' => 'TEST-001', 'qty' => 2, 'price' => 10.50],
                        ['sku' => 'TEST-002', 'qty' => 1, 'price' => 5.25],
                    ],
                ],
            ],
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'links' => ['self'],
                'data' => [
                    'type',
                    'id',
                    'attributes' => [
                        'uuid',
                        'status',
                        'currency',
                        'total',
                        'created_at',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('orders', [
            'customer_name' => 'Test Customer',
            'total' => 26.25,
        ]);
    }

    /**
     * Test V1 API with Faker data
     */
    public function test_v1_api_with_faker_data(): void
    {
        $itemCount = $this->faker->numberBetween(1, 5);
        $items = [];
        $expectedTotal = 0;

        for ($i = 0; $i < $itemCount; $i++) {
            $qty = $this->faker->numberBetween(1, 10);
            $price = $this->faker->randomFloat(2, 5, 50);
            $items[] = [
                'sku' => $this->faker->lexify('???-??').$this->faker->numerify('##'),
                'qty' => $qty,
                'unit_price' => $price,
            ];
            $expectedTotal += $qty * $price;
        }

        $response = $this->postJson('/api/v1/order', [
            'customer_name' => $this->faker->name,
            'customer_nif' => $this->faker->numerify('#########'),
            'currency' => $this->faker->randomElement(['EUR', 'USD', 'GBP']),
            'items' => $items,
        ]);

        $response->assertStatus(201);
        $this->assertEquals(
            round($expectedTotal, 2),
            round($response->json('data.total'), 2)
        );
    }

    /**
     * Test V2 API with Faker data
     */
    public function test_v2_api_with_faker_data(): void
    {
        $itemCount = $this->faker->numberBetween(1, 5);
        $lines = [];
        $expectedTotal = 0;

        for ($i = 0; $i < $itemCount; $i++) {
            $qty = $this->faker->numberBetween(1, 10);
            $price = $this->faker->randomFloat(2, 5, 50);
            $lines[] = [
                'sku' => $this->faker->lexify('???-??').$this->faker->numerify('##'),
                'qty' => $qty,
                'price' => $price,
            ];
            $expectedTotal += $qty * $price;
        }

        $response = $this->postJson('/api/v2/order', [
            'data' => [
                'type' => 'orders',
                'attributes' => [
                    'customer' => [
                        'name' => $this->faker->name,
                        'nif' => $this->faker->numerify('#########'),
                    ],
                    'summary' => [
                        'currency' => $this->faker->randomElement(['EUR', 'USD', 'GBP']),
                    ],
                    'lines' => $lines,
                ],
            ],
        ]);

        $response->assertStatus(201);
        $this->assertEquals(
            round($expectedTotal, 2),
            round($response->json('data.attributes.total'), 2)
        );
    }

    /**
     * Test database unavailable response
     */
    public function test_database_unavailable_response(): void
    {
        Http::fake([
            '*' => Http::response(['error' => 'This database currently unavailable'], 503),
        ]);

        $response = $this->postJson('/api/v1/order', [
            'customer_name' => 'Test Customer',
            'customer_nif' => '123456789',
            'currency' => 'EUR',
            'items' => [['sku' => 'TEST', 'qty' => 1, 'unit_price' => 10]],
        ]);

        $response->assertStatus(503)
            ->assertJson(['error' => 'This database currently unavailable']);
    }

    /**
     * Test invalid V1 request format
     */
    public function test_invalid_v1_request_format(): void
    {
        $response = $this->postJson('/api/v1/order', [
            'customer_name' => 'Test Customer',
            // Missing required fields
        ]);

        $response->assertStatus(400);
    }

    /**
     * Test invalid V2 request format
     */
    public function test_invalid_v2_request_format(): void
    {
        $response = $this->postJson('/api/v2/order', [
            'data' => [
                'type' => 'orders',
                // Missing required attributes
            ],
        ]);

        $response->assertStatus(400);
    }
}
