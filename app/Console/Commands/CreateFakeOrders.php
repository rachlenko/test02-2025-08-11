<?php

namespace App\Console\Commands;

use App\Models\Order;
use Faker\Factory as Faker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CreateFakeOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create:fake-orders {count=10} {--v1} {--v2}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create fake orders using Faker library';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $faker = Faker::create();
        $count = $this->argument('count');
        $useV1 = $this->option('v1');
        $useV2 = $this->option('v2');

        if (! $useV1 && ! $useV2) {
            $useV1 = true; // Default to V1 if no option specified
        }

        $this->info("Creating {$count} fake orders...");

        if ($useV1) {
            $this->info('Creating orders directly via database (V1 style)...');
            $this->createOrdersDirectly($faker, $count);
        }

        if ($useV2) {
            $this->info('Creating orders directly via database (V2 style)...');
            $this->createOrdersDirectly($faker, $count);
        }

        $this->info('✅ Completed creating fake orders!');
    }

    private function createOrdersDirectly($faker, $count)
    {
        for ($i = 1; $i <= $count; $i++) {
            try {
                DB::beginTransaction();

                // Create random items (1-5 per order)
                $itemCount = rand(1, 5);
                $items = [];

                for ($j = 0; $j < $itemCount; $j++) {
                    $unitPrice = $faker->randomFloat(2, 5, 50);
                    $qty = rand(1, 10);

                    $items[] = [
                        'sku' => strtoupper($faker->lexify('???-??').$faker->numerify('##')),
                        'qty' => $qty,
                        'unit_price' => $unitPrice,
                    ];
                }

                // Create order with embedded items
                $order = Order::create([
                    'customer_name' => $faker->name,
                    'customer_nif' => $faker->numerify('#########'),
                    'currency' => $faker->randomElement(['EUR', 'USD', 'GBP']),
                    'status' => 'created',
                    'items' => $items,
                ]);

                DB::commit();

                $this->line("✓ Order #{$i}: {$order->number} - {$order->customer_name} - {$order->total} {$order->currency}");

            } catch (\Exception $e) {
                DB::rollBack();
                $this->error("✗ Failed to create order #{$i}: ".$e->getMessage());
            }
        }
    }
}
