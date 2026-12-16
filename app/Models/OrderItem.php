<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = ['order_id', 'product_id', 'drink_product_id', 'name', 'drink_name', 'quantity', 'unit_price_cents'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_cents' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function drink(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'drink_product_id');
    }

    public function describe(): string
    {
        $text = $this->name.($this->drink_name ? " ({$this->drink_name})" : '');

        return $this->quantity > 1 ? "{$this->quantity} × {$text}" : $text;
    }

    public function subtotal(): string
    {
        return Money::format($this->unit_price_cents * $this->quantity);
    }
}
