<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EoqRopData extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'monthly_demand', 'ordering_cost', 'holding_cost', 'lead_time_days', 'safety_stock', 'eoq_result', 'rop_result'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
