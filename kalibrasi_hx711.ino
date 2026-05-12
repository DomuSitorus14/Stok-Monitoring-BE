#include <HX711.h>

// ===================== PIN HX711 =====================
const int LOADCELL_DOUT_PIN = 19; // DT
const int LOADCELL_SCK_PIN  = 18; // SCK
HX711 scale;

// Mulai dengan kalibrasi standar
float calibration_factor = -10000; 

void setup() {
  Serial.begin(115200);
  delay(1000);
  Serial.println("=== KALIBRASI LOAD CELL HX711 ===");
  Serial.println("KOSONGKAN timbangan, lalu ketik 't' atau 'T' di serial monitor lalu Enter");

  scale.begin(LOADCELL_DOUT_PIN, LOADCELL_SCK_PIN);
  scale.set_scale();
  scale.tare(); // Reset timbangan ke 0
  
  long zero_factor = scale.read_average(); // Dapatkan angka raw nol
  Serial.print("Angka nol didapatkan: ");
  Serial.println(zero_factor);
}

void loop() {

  scale.set_scale(calibration_factor);

  Serial.print("Membaca: ");
  Serial.print(scale.get_units(), 2);
  Serial.print(" Kg");
  Serial.print(" | Kalibrasi saat ini: ");
  Serial.println(calibration_factor);
  Serial.println("----------------------------------------------");
  Serial.println("Instruksi: Taruh benda yang sudah diketahui BERAT ASLINYA.");
  Serial.println("Jika angka terlalu kecil: Ketik '+' atau 'A' untuk menaikkan kalibrasi.");
  Serial.println("Jika angka terlalu besar: Ketik '-' atau 'Z' untuk menurunkan kalibrasi.");
  Serial.println("----------------------------------------------");

  if (Serial.available()) {
    char temp = Serial.read();
    if (temp == '+' || temp == 'A') {
      calibration_factor += 10;
    } 
    else if (temp == '-' || temp == 'Z') {
      calibration_factor -= 10;
    }
    else if (temp == 't' || temp == 'T') {
      scale.tare();  // Reset ke 0
    }
  }

  // Coba menaikkan / menurunkan factor lebih cepat
  if (Serial.available()) {
    char temp = Serial.read();
    if (temp == 'u') calibration_factor += 100;
    if (temp == 'd') calibration_factor -= 100;
    if (temp == 'U') calibration_factor += 1000;
    if (temp == 'D') calibration_factor -= 1000;
  }

  delay(500); // delay setengah detik
}
