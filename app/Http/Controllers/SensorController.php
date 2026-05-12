<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use App\Models\SystemSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\Notification;

class SensorController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => SensorLog::latest()->take(100)->get()
        ]);
    }

    public function latest()
    {
        $log = SensorLog::latest('id')->first();

        if ($log) {
            // Gunakan status asli dari database (yang dikirim oleh ESP32)
            // Hapus override manual agar sinkron dengan perangkat keras
            $log->dehumidifier_status = (bool) $log->dehumidifier_status;

            return response()->json([
                'status' => 'success',
                'data' => $log
            ], 200);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'No sensor data found'
        ], 404);
    }

    public function config()
    {
        $threshold = SystemSetting::where('key', 'humidity_threshold')->first()->value ?? 84;
        return response($threshold)->header('Content-Type', 'text/plain');
    }

    public function store(Request $request)
    {
        try {
            // Validasi data dari ESP32
            $data = $request->validate([
                'weight' => 'required|numeric',
                'weight2' => 'nullable|numeric',
                'temperature' => 'nullable|numeric',
                'humidity' => 'nullable|numeric',
                'dehumidifier_status' => 'nullable|boolean',
            ]);

            // Ambil ambang batas dari pengaturan
            $thresholdSetting = SystemSetting::where('key', 'humidity_threshold')->first();
            $threshold = $thresholdSetting ? (float)$thresholdSetting->value : 84.0;

            // 1. Logika dehumidifier: Utamakan status asli dari ESP32
            $isDehumidifierOn = false;
            if (array_key_exists('dehumidifier_status', $data) && $data['dehumidifier_status'] !== null) {
                $isDehumidifierOn = (bool)$data['dehumidifier_status'];
            } elseif (isset($data['humidity']) && $data['humidity'] >= $threshold) {
                $isDehumidifierOn = true;
            }

            // 2. Simpan ke Database
            $log = SensorLog::create([
                'weight' => $data['weight'],
                'weight2' => $data['weight2'] ?? 0,
                'temperature' => $data['temperature'] ?? null,
                'humidity' => $data['humidity'] ?? null,
                'dehumidifier_status' => $isDehumidifierOn,
            ]);

            // Untuk command response ke ESP32
            $shouldDehumidifierBeOn = (isset($data['humidity']) && $data['humidity'] >= $threshold);

            // 3. Cek Stok Tipis untuk Notifikasi Telegram
            $minStock1 = SystemSetting::where('key', 'default_min_stock_1')->first()->value ?? 1;
            if ($data['weight'] <= (float)$minStock1) {
                // Mencegah spam notifikasi terus-menerus (1 jam timeout)
                if (!Cache::has('telegram_notif_sent_1')) {
                    $this->sendTelegramNotification($data['weight'], 'Stok Tepung Terigu');
                    Cache::put('telegram_notif_sent_1', true, 3600);
                }
            } else {
                // Buka kunci jika berat sudah aman dari batas
                Cache::forget('telegram_notif_sent_1');
            }

            $minStock2 = SystemSetting::where('key', 'default_min_stock_2')->first()->value ?? 1;
            if (isset($data['weight2']) && $data['weight2'] <= (float)$minStock2) {
                if (!Cache::has('telegram_notif_sent_2')) {
                    $this->sendTelegramNotification($data['weight2'], 'Stok Gula');
                    Cache::put('telegram_notif_sent_2', true, 3600);
                }
            } else {
                Cache::forget('telegram_notif_sent_2');
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Data received successfully',
                'data' => $log,
                'command' => [
                    'dehumidifier' => $shouldDehumidifierBeOn ? 1 : 0
                ]
            ], 201);
        } catch (\Exception $e) {
            Log::error("Sensor Store Error: " . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    private function sendTelegramNotification($weight, $loadcellName = 'Timbangan 1')
    {
        $botToken = SystemSetting::where('key', 'telegram_bot_token')->first()->value ?? env('TELEGRAM_BOT_TOKEN');
        $chatId = SystemSetting::where('key', 'telegram_chat_id')->first()->value ?? env('TELEGRAM_CHAT_ID');
        
        if (empty($botToken) || empty($chatId)) {
            return;
        }

        $message = "⚠️ *WARNING STOK* ⚠️\nStok menipis pada {$loadcellName}, lakukan pemesanan ulang!\nBerat Aktual: " . $weight . " kg.";
        $shortMessage = "Stok menipis pada {$loadcellName}! Berat Aktual: " . $weight . " kg";
        
        try {
            // 1. Kirim ke Telegram API
            Http::post("https://api.telegram.org/bot{$botToken}/sendMessage", [
                'chat_id' => $chatId,
                'text' => $message,
                'parse_mode' => 'Markdown'
            ]);
            
            // 2. Simpan ke Database untuk Riwayat Web
            Notification::create([
                'type' => 'telegram_alert',
                'message' => $shortMessage
            ]);
        } catch (\Exception $e) {
            Log::error('Telegram notification failed: ' . $e->getMessage());
        }
    }
}
