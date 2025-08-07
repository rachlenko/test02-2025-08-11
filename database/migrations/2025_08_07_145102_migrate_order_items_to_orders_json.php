<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Migrate existing order items to JSON format in orders table
        $orders = DB::table('orders')->get();

        foreach ($orders as $order) {
            $items = DB::table('order_items')
                ->where('order_id', $order->id)
                ->select('sku', 'qty', 'unit_price')
                ->get()
                ->toArray();

            // Convert items to array format
            $itemsArray = array_map(function ($item) {
                return [
                    'sku' => $item->sku,
                    'qty' => (int) $item->qty,
                    'unit_price' => (float) $item->unit_price,
                ];
            }, $items);

            // Update order with items JSON
            DB::table('orders')
                ->where('id', $order->id)
                ->update(['items' => json_encode($itemsArray)]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Restore order_items from JSON data
        $orders = DB::table('orders')->whereNotNull('items')->get();

        foreach ($orders as $order) {
            $items = json_decode($order->items, true);

            if (is_array($items)) {
                foreach ($items as $item) {
                    DB::table('order_items')->insert([
                        'order_id' => $order->id,
                        'sku' => $item['sku'],
                        'qty' => $item['qty'],
                        'unit_price' => $item['unit_price'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        // Clear items column
        DB::table('orders')->update(['items' => null]);
    }
};
