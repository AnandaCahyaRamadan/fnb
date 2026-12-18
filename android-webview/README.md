# Raya POS — Android WebView + Bluetooth Thermal Printer (Tanpa RawBT)

Folder ini berisi template kode Android (Kotlin) untuk membungkus aplikasi web Raya POS menjadi APK Android dengan dukungan cetak struk langsung ke **semua printer thermal Bluetooth (Classic SPP / BLE)** tanpa RawBT.

## Cara Membuat APK di Android Studio
1. Buka **Android Studio** → **New Project** → pilih **Empty Views Activity** (Kotlin).
2. Isi:
   - **Name**: `Raya POS`
   - **Package name**: `com.rayapos.webview`
   - **Minimum SDK**: `API 24 (Android 7.0)`
3. Ganti file `app/src/main/AndroidManifest.xml` dengan `AndroidManifest.xml` dari folder ini.
4. Ganti file `app/src/main/java/com/rayapos/webview/MainActivity.kt` dengan `MainActivity.kt` dari folder ini.
   - Pastikan `appUrl` di `MainActivity.kt` sudah sesuai dengan URL/domain server Anda (default: `http://139.190.108.10:8000`).
5. Klik **Build → Build Bundle(s) / APK(s) → Build APK(s)** untuk menghasilkan file `.apk`.

## Cara Pakai di HP Kasir
1. Pair printer thermal Bluetooth sekali saja di **Pengaturan Bluetooth HP**.
2. Buka aplikasi **Raya POS** APK.
3. Saat selesai order atau di Riwayat Order, klik tombol **Cetak Bluetooth**.
4. Pada cetakan pertama, pilih nama printer Bluetooth Anda (otomatis tersimpan untuk cetakan berikutnya).
