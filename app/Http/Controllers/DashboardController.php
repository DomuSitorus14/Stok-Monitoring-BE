<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use App\Models\Product;
use App\Models\Notification;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $latestSensor = SensorLog::latest()->first();
        $totalWeight = $latestSensor ? $latestSensor->weight : 0;
        $totalWeight2 = $latestSensor ? $latestSensor->weight2 : 0;
        $temp = $latestSensor ? $latestSensor->temperature : 0;
        $hum = $latestSensor ? $latestSensor->humidity : 0;
        $dehumidifier = $latestSensor ? $latestSensor->dehumidifier_status : false;

        return response()->json([
            'status' => 'success',
            'summary' => [
                'weight' => $totalWeight,
                'weight2' => $totalWeight2,
                'temperature' => $temp,
                'humidity' => $hum,
                'dehumidifier' => $dehumidifier ? 'AKTIF' : 'MATI',
                'total_readings' => SensorLog::count(),
                'total_notifications' => Notification::where('is_read', false)->count(),
                'total_products' => Product::count(),
            ]
        ]);
    }

    public function chartData()
    {
        // Ambil 20 data terakhir untuk grafik
        $logs = SensorLog::latest()->take(20)->get()->reverse()->values();

        return response()->json([
            'status' => 'success',
            'data' => $logs
        ]);
    }
}
