<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class MakeApiRequest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'api:request {url} {--api-version=1 : API version (1 or 2)} {--data= : JSON data to send}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Make a POST request to specified URL with version-specific data format';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $url = $this->argument('url');
        $version = $this->option('api-version');
        $dataOption = $this->option('data');

        if (!in_array($version, ['1', '2'])) {
            $this->error('Version must be either 1 or 2');
            return 1;
        }

        $this->info("Making POST request to: {$url}");
        $this->info("Using API version: {$version}");

        try {
            $startTime = microtime(true);

            // Parse the data option if provided
            $requestData = [];
            if ($dataOption) {
                $requestData = json_decode($dataOption, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    $this->error('Invalid JSON data provided');
                    return 1;
                }
            }

            $this->line('Request data:');
            $this->line(json_encode($requestData, JSON_PRETTY_PRINT));

            // Make the POST request
            $response = Http::post($url, $requestData);
            
            $endTime = microtime(true);
            $executionTime = round(($endTime - $startTime) * 1000, 2); // Convert to milliseconds

            $responseData = $response->json();
            $statusCode = $response->status();
            $success = $response->successful();

            $this->line("\nResponse status: {$statusCode}");
            $this->line("Execution time: {$executionTime}ms");
            $this->line('Response data:');
            $this->line(json_encode($responseData, JSON_PRETTY_PRINT));

            // Record the request in database using Order model
            if ($success && $responseData) {
                try {
                    $order = $this->createOrderFromResponse($requestData, $responseData, $version);
                    $this->info("\n✅ Request completed successfully and order created (ID: {$order->id}, Number: {$order->number})");
                } catch (\Exception $orderException) {
                    $this->error("\n✅ Request completed successfully but failed to create order: " . $orderException->getMessage());
                }
            } else {
                $this->error("\n❌ Request failed with status: {$statusCode}");
            }

            return $success ? 0 : 1;

        } catch (\Exception $e) {
            $this->error("Request failed with exception: " . $e->getMessage());
            return 1;
        }
    }

    /**
     * Create an order from the request and response data
     */
    private function createOrderFromResponse($requestData, $responseData, $version)
    {
        if ($version == '1') {
            return $this->createOrderFromV1Data($requestData);
        } else {
            return $this->createOrderFromV2Data($requestData);
        }
    }

    /**
     * Create order from V1 API format
     */
    private function createOrderFromV1Data($requestData)
    {
        return Order::create([
            'customer_name' => $requestData['customer_name'] ?? 'API Request User',
            'customer_nif' => $requestData['customer_nif'] ?? '000000000',
            'currency' => $requestData['currency'] ?? 'EUR',
            'status' => 'created',
            'items' => $requestData['items'] ?? [],
        ]);
    }

    /**
     * Create order from V2 API (JSON:API) format
     */
    private function createOrderFromV2Data($requestData)
    {
        $attributes = $requestData['data']['attributes'] ?? [];
        
        // Convert JSON:API format lines to items format
        $items = [];
        if (isset($attributes['lines'])) {
            foreach ($attributes['lines'] as $line) {
                $items[] = [
                    'sku' => $line['sku'],
                    'qty' => $line['qty'],
                    'unit_price' => $line['price'],
                ];
            }
        }

        return Order::create([
            'customer_name' => $attributes['customer']['name'] ?? 'API Request User',
            'customer_nif' => $attributes['customer']['nif'] ?? '000000000',
            'currency' => $attributes['summary']['currency'] ?? 'EUR',
            'status' => 'created',
            'items' => $items,
        ]);
    }
}