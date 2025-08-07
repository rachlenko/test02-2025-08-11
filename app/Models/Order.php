<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Order extends Model
{
    protected $fillable = [
        'uuid',
        'number',
        'customer_name',
        'customer_nif',
        'total',
        'currency',
        'status',
        'items',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'items' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($order) {
            if (empty($order->uuid)) {
                $order->uuid = Str::uuid();
            }
            if (empty($order->number)) {
                $order->number = 'ORD-'.date('Y').'-'.str_pad(static::count() + 1, 5, '0', STR_PAD_LEFT);
            }
        });
    }

    /**
     * Add an item to the order
     */
    public function addItem(array $item): void
    {
        $items = $this->items ?? [];
        $items[] = [
            'sku' => $item['sku'],
            'qty' => (int) $item['qty'],
            'unit_price' => (float) $item['unit_price'],
        ];
        $this->items = $items;
    }

    /**
     * Calculate total from items
     */
    public function calculateTotal(): float
    {
        $total = 0;
        foreach ($this->items ?? [] as $item) {
            $total += $item['qty'] * $item['unit_price'];
        }

        return round($total, 2);
    }

    /**
     * Get items count
     */
    public function getItemsCountAttribute(): int
    {
        return count($this->items ?? []);
    }

    /**
     * Set items and auto-calculate total
     */
    public function setItemsAttribute($value): void
    {
        $this->attributes['items'] = json_encode($value);
        $this->attributes['total'] = $this->calculateTotalFromItems($value);
    }

    /**
     * Helper method to calculate total from items array
     */
    private function calculateTotalFromItems(array $items): float
    {
        $total = 0;
        foreach ($items as $item) {
            $total += $item['qty'] * $item['unit_price'];
        }

        return round($total, 2);
    }
}
