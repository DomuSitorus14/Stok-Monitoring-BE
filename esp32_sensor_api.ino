#include <DHT.h>
#include <HX711.h>
#include <math.h>

// ========== TAMBAHAN WIFI & API ==========
#include <WiFi.h>
#include <HTTPClient.h>

const char* ssid       = "midasnet";     
const char* password   = "12345678"; 
const char* SERVER_URL = "http://192.168.0.109:8000/api/sensor/data"; 
// =========================================

// ===================== DHT22 =====================
#define DHTPIN 15
#define DHTTYPE DHT22
DHT dht(DHTPIN, DHTTYPE);

// kirim suhu+RH tiap 1 menit
const unsigned long DHT_INTERVAL_MS = 60000;
unsigned long lastDhtMs = 0;

// Variabel untuk menyimpan suhu & RH terakhir
float currentHum = 0.0;
float currentTemp = 0.0;

// ===================== HX711 =====================
const int LOADCELL_DOUT_PIN = 19; // DT
const int LOADCELL_SCK_PIN  = 18; // SCK
HX711 scale;

const float CAPACITY_KG = 40.0;
float CALIBRATION_FACTOR = 108178.0;

const float ZERO_THRESHOLD_KG = 0.02; // 20 gram - di bawah ini dianggap 0 (noise)
const int HX_SAMPLES = 10;
const float PRINT_DELTA_KG = 0.05; // 50 gram
const unsigned long PRINT_MIN_GAP_MS = 250;

float lastPrintedKg = -9999.0;
unsigned long lastPrintMs = 0;

// ========== TIMER PENGIRIMAN API ==========
const unsigned long SEND_INTERVAL_MS = 5000; // API Laravel per 5 detik
unsigned long lastSendMs = 0;

// Variabel global untuk menyimpan berat yang siap dikirim
float currentKg = 0.0;
float lastRawKg = 0.0;  // nilai mentah dari HX711 (sebelum threshold) untuk debug

// =================================================

void printWeightLine(float kg) {
  // format: 2.0/40.0 kg
  Serial.print(kg, 1);
  Serial.print("/");
  Serial.print(CAPACITY_KG, 1);
  Serial.println(" kg");
}

void printDhtLine(float t, float h) {
  Serial.print("Suhu: ");
  Serial.print(t, 1);
  Serial.print(" °C | Kelembaban: ");
  Serial.print(h, 1);
  Serial.println(" %");
}

void setup() {
  Serial.begin(115200);
  delay(300);

  Serial.println("=== ESP32 DHT22 + HX711 + LAN ===");
  Serial.print("Menghubungkan WiFi");
  WiFi.begin(ssid, password);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println("\nWiFi Terhubung.");

  dht.begin();
  scale.begin(LOADCELL_DOUT_PIN, LOADCELL_SCK_PIN);

  if (!scale.is_ready()) {
    Serial.println("HX711 tidak siap. Cek wiring/power.");
  } else {
    Serial.println("HX711 siap.");
  }

  scale.set_scale(CALIBRATION_FACTOR);
  
  // Ambil bacaan awal suhu & kelembapan agar tidak 0 saat pertama kali boting
  delay(2000); 
  currentHum = dht.readHumidity();
  currentTemp = dht.readTemperature();
  if (isnan(currentHum)) currentHum = 0.0;
  if (isnan(currentTemp)) currentTemp = 0.0;

  Serial.println("Tare... kosongkan timbangan.");
  delay(1500);
  scale.tare();
  Serial.println("Tare selesai.");

  printWeightLine(0.0);
  lastPrintedKg = 0.0;
  lastPrintMs = millis();
}

void loop() {
  unsigned long now = millis();

  // ===================== DHT tiap 1 menit =====================
  if (now - lastDhtMs >= DHT_INTERVAL_MS) {
    lastDhtMs = now;

    float humidity = dht.readHumidity();
    float temperature = dht.readTemperature(); 

    if (isnan(humidity) || isnan(temperature)) {
      Serial.println("Gagal membaca DHT22!");
    } else {
      printDhtLine(temperature, humidity);
      currentHum = humidity;
      currentTemp = temperature;
    }
  }

  // ===================== HX711 realtime =====================
  if (scale.is_ready()) {
    
    float kg = scale.get_units(HX_SAMPLES);
    lastRawKg = kg;  // simpan untuk debug (sebelum di-clamp)

    if (kg < 0) kg = -kg;
    if (kg < ZERO_THRESHOLD_KG) kg = 0.0;
    if (kg > CAPACITY_KG) kg = CAPACITY_KG;
    
    // UPDATE VARIABEL BERAT GLOBAL DISINI 
    currentKg = kg;

    if ((now - lastPrintMs) >= PRINT_MIN_GAP_MS &&
        fabs(kg - lastPrintedKg) >= PRINT_DELTA_KG) {

      printWeightLine(kg);
      lastPrintedKg = kg;
      lastPrintMs = now;
    }
  }

  // ===================== KIRIM API KE LARAVEL =====================
  if (now - lastSendMs >= SEND_INTERVAL_MS) {
    lastSendMs = now;
    
    if (WiFi.status() == WL_CONNECTED) {
      HTTPClient http;
      http.begin(SERVER_URL);
      http.addHeader("Content-Type", "application/json");
      http.setTimeout(5000);  // timeout 5 detik

      // Mengirim variabel yang SUDAH diupdate di bagian atas
      String jsonPayload = "{";
      jsonPayload += "\"weight\":" + String(currentKg, 2) + ",";
      jsonPayload += "\"temperature\":" + String(currentTemp, 1) + ",";
      jsonPayload += "\"humidity\":" + String(currentHum, 1);
      jsonPayload += "}";

      int httpResponseCode = http.POST(jsonPayload);
      
      Serial.print("[API] Mengirim Data... Berat: ");
      Serial.print(currentKg, 2);
      Serial.print(" Kg (raw: ");
      Serial.print(lastRawKg, 3);
      Serial.print(") | Suhu: ");
      Serial.print(currentTemp, 1);
      Serial.print("C, RH: ");
      Serial.println(currentHum, 1);

      if (httpResponseCode > 0) {
         Serial.print("[API] Status OK. Respon: ");
         String response = http.getString();
         Serial.println(response);
      } else {
         Serial.print("[API] Error saat kirim. Error code: ");
         Serial.println(httpResponseCode);
         // -1 = connection failed (server unreachable, wrong IP, firewall, backend mati)
         if (httpResponseCode == -1) {
            Serial.println("[API] Cek: 1) Backend jalan (php artisan serve --host=0.0.0.0)");
            Serial.println("        2) IP 192.168.0.109 benar di PC ini? 3) Firewall port 8000");
         }
      }
      
      http.end();
    }
  }

  delay(20);
}
