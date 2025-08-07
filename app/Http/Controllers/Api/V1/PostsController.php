<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PostsController extends Controller
{
    /**
     * Store a new order
     */
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();

            // Create the order with embedded items
            $order = Order::create([
                'customer_name' => $request->customer_name,
                'customer_nif' => $request->customer_nif,
                'currency' => $request->currency,
                'status' => 'created',
                'items' => $request->items ?? [],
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

            // Return the response with actual data from database
            $response = [
                'data' => [
                    'uuid' => $savedOrder->uuid,
                    'number' => $savedOrder->number,
                    'status' => $savedOrder->status,
                    'total' => $savedOrder->total,
                    'currency' => $savedOrder->currency,
                    'created_at' => $savedOrder->created_at->toISOString(),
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
