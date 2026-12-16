<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrepStatus extends Model
{
    protected $fillable = ['service_date', 'slot', 'product_id', 'ready_at'];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'ready_at' => 'datetime',
        ];
    }
}
