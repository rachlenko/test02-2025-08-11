<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostsController extends Controller
{
    /**
     * Store a new order in JSON:API format
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            $attributes = $request->input('data.attributes');

            // Convert JSON:API format lines to items format
            $items = [];
            foreach ($attributes['lines'] as $line) {
                $items[] = [
                    'sku' => $line['sku'],
                    'qty' => $line['qty'],
                    'unit_price' => $line['price'],
                ];
            }

            // Create the order with embedded items
            $order = Order::create([
                'customer_name' => $attributes['customer']['name'],
                'customer_nif' => $attributes['customer']['nif'],
                'currency' => $attributes['summary']['currency'],
                'status' => 'created',
                'items' => $items,
            ]);

            // Commit the transaction
            DB::commit();

            // Verify the record was actually saved by retrieving it from database
            $savedOrder = Order::find($order->id);

            if (! $savedOrder) {
                return response()->json([
                    'error' => 'This database currently unavailable',
                ], 503);
            }

            // Return the response in JSON:API format with actual data from database
            $response = [
                'links' => [
                    'self' => url("/api/v2/order/{$savedOrder->number}"),
                ],
                'data' => [
                    'type' => 'orders',
                    'id' => $savedOrder->number,
                    'attributes' => [
                        'uuid' => $savedOrder->uuid,
                        'status' => $savedOrder->status,
                        'currency' => $savedOrder->currency,
                        'total' => $savedOrder->total,
                        'created_at' => $savedOrder->created_at->toISOString(),
                    ],
                ],
            ];

            return response()->json($response, 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'error' => 'This database currently unavailable',
            ], 503);
        }
    }
}
