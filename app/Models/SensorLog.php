<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SensorLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'weight',
        'weight2',
        'temperature',
        'humidity',
        'dehumidifier_status'
    ];
}
