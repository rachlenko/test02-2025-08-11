<?php

namespace Tests\Unit;

use App\Models\Order;
use PHPUnit\Framework\TestCase;

class OrderTest extends TestCase
{
    /**
     * Test total calculation with single item
     */
    public function test_calculates_total_with_single_item(): void
    {
        $order = new Order;
        $order->items = [
            ['sku' => 'TEST-001', 'qty' => 2, 'unit_price' => 10.50],
        ];

        $this->assertEquals(21.00, $order->total);
    }

    /**
     * Test total calculation with multiple items
     */
    public function test_calculates_total_with_multiple_items(): void
    {
        $order = new Order;
        $order->items = [
            ['sku' => 'TEST-001', 'qty' => 2, 'unit_price' => 10.50],
            ['sku' => 'TEST-002', 'qty' => 1, 'unit_price' => 5.25],
            ['sku' => 'TEST-003', 'qty' => 3, 'unit_price' => 7.00],
        ];

        $this->assertEquals(47.25, $order->total);
    }

    /**
     * Test total calculation with empty items
     */
    public function test_calculates_total_with_empty_items(): void
    {
        $order = new Order;
        $order->items = [];

        $this->assertEquals(0.00, $order->total);
    }

    /**
     * Test total calculation with decimal quantities
     */
    public function test_calculates_total_with_decimal_quantities(): void
    {
        $order = new Order;
        $order->items = [
            ['sku' => 'TEST-001', 'qty' => 1.5, 'unit_price' => 10.00],
            ['sku' => 'TEST-002', 'qty' => 2.5, 'unit_price' => 8.00],
        ];

        $this->assertEquals(35.00, $order->total);
    }

    /**
     * Test total calculation with negative prices
     */
    public function test_calculates_total_with_negative_prices(): void
    {
        $order = new Order;
        $order->items = [
            ['sku' => 'TEST-001', 'qty' => 2, 'unit_price' => -5.00],
            ['sku' => 'TEST-002', 'qty' => 3, 'unit_price' => 10.00],
        ];

        $this->assertEquals(20.00, $order->total);
    }

    /**
     * Test total calculation via addItem method
     */
    public function test_calculates_total_via_add_item_method(): void
    {
        $order = new Order;
        $order->addItem(['sku' => 'TEST-001', 'qty' => 2, 'unit_price' => 10.50]);
        $order->addItem(['sku' => 'TEST-002', 'qty' => 1, 'unit_price' => 5.25]);

        $this->assertEquals(26.25, $order->total);
    }

    /**
     * Test total calculation with large numbers
     */
    public function test_calculates_total_with_large_numbers(): void
    {
        $order = new Order;
        $order->items = [
            ['sku' => 'TEST-001', 'qty' => 1000, 'unit_price' => 999.99],
            ['sku' => 'TEST-002', 'qty' => 500, 'unit_price' => 499.99],
        ];

        $this->assertEquals(1249985.00, $order->total);
    }

    /**
     * Test total calculation with zero quantity
     */
    public function test_calculates_total_with_zero_quantity(): void
    {
        $order = new Order;
        $order->items = [
            ['sku' => 'TEST-001', 'qty' => 0, 'unit_price' => 10.50],
            ['sku' => 'TEST-002', 'qty' => 1, 'unit_price' => 5.25],
        ];

        $this->assertEquals(5.25, $order->total);
    }

    /**
     * Test total calculation with zero price
     */
    public function test_calculates_total_with_zero_price(): void
    {
        $order = new Order;
        $order->items = [
            ['sku' => 'TEST-001', 'qty' => 2, 'unit_price' => 0.00],
            ['sku' => 'TEST-002', 'qty' => 1, 'unit_price' => 5.25],
        ];

        $this->assertEquals(5.25, $order->total);
    }
}
