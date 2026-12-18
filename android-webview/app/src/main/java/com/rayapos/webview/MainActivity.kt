package com.rayapos.webview

import android.Manifest
import android.annotation.SuppressLint
import android.app.AlertDialog
import android.bluetooth.BluetoothAdapter
import android.bluetooth.BluetoothDevice
import android.bluetooth.BluetoothManager
import android.content.Context
import android.content.pm.PackageManager
import android.os.Build
import android.os.Bundle
import android.util.Base64
import android.webkit.GeolocationPermissions
import android.webkit.JavascriptInterface
import android.webkit.WebChromeClient
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Toast
import androidx.activity.OnBackPressedCallback
import androidx.appcompat.app.AppCompatActivity
import androidx.core.app.ActivityCompat
import androidx.core.content.ContextCompat
import java.util.UUID

class MainActivity : AppCompatActivity() {

    private lateinit var webView: WebView
    private val sppUuid: UUID = UUID.fromString("00001101-0000-1000-8000-00805F9B34FB")
    private val prefsName = "rayapos_printer"
    private val prefMacKey = "printer_mac"

    // Emulator Android: gunakan http://10.0.2.2:8000 (mengarah ke localhost PC)
    // HP Android fisik (1 WiFi): ganti ke IP lokal PC Anda (misal http://192.168.1.10:8000)
    private val appUrl = "http://139.190.108.10:8000"

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        requestAppPermissions()

        webView = WebView(this)
        setContentView(webView)

        webView.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            databaseEnabled = true
            setGeolocationEnabled(true)
            mixedContentMode = WebSettings.MIXED_CONTENT_ALWAYS_ALLOW
            useWideViewPort = true
            loadWithOverviewMode = true
        }

        webView.webViewClient = WebViewClient()
        webView.webChromeClient = object : WebChromeClient() {
            override fun onGeolocationPermissionsShowPrompt(
                origin: String?,
                callback: GeolocationPermissions.Callback?
            ) {
                callback?.invoke(origin, true, false)
            }
        }

        webView.addJavascriptInterface(AndroidPrinterBridge(), "AndroidPrinter")
        webView.loadUrl(appUrl)

        onBackPressedDispatcher.addCallback(this, object : OnBackPressedCallback(true) {
            override fun handleOnBackPressed() {
                if (webView.canGoBack()) webView.goBack() else finish()
            }
        })
    }

    private fun requestAppPermissions() {
        val perms = mutableListOf(
            Manifest.permission.ACCESS_FINE_LOCATION,
            Manifest.permission.ACCESS_COARSE_LOCATION
        )
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S) {
            perms.add(Manifest.permission.BLUETOOTH_CONNECT)
            perms.add(Manifest.permission.BLUETOOTH_SCAN)
        }
        val missing = perms.filter {
            ContextCompat.checkSelfPermission(this, it) != PackageManager.PERMISSION_GRANTED
        }
        if (missing.isNotEmpty()) {
            ActivityCompat.requestPermissions(this, missing.toTypedArray(), 1001)
        }
    }

    inner class AndroidPrinterBridge {
        @JavascriptInterface
        fun printEscPosBase64(base64Bytes: String) {
            val bytes = Base64.decode(base64Bytes, Base64.DEFAULT)
            dispatchBytes(bytes)
        }

        @JavascriptInterface
        fun printEscPos(escPosText: String) {
            dispatchBytes(escPosText.toByteArray(Charsets.UTF_8))
        }

        private fun dispatchBytes(bytes: ByteArray) {
            val btManager = getSystemService(Context.BLUETOOTH_SERVICE) as BluetoothManager
            val adapter: BluetoothAdapter? = btManager.adapter
            if (adapter == null || !adapter.isEnabled) {
                runOnUiThread {
                    Toast.makeText(this@MainActivity, "Aktifkan Bluetooth di HP terlebih dahulu.", Toast.LENGTH_LONG).show()
                }
                return
            }

            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S &&
                ContextCompat.checkSelfPermission(this@MainActivity, Manifest.permission.BLUETOOTH_CONNECT) != PackageManager.PERMISSION_GRANTED
            ) {
                runOnUiThread { requestAppPermissions() }
                return
            }

            val prefs = getSharedPreferences(prefsName, Context.MODE_PRIVATE)
            val savedMac = prefs.getString(prefMacKey, null)
            val bonded = adapter.bondedDevices?.toList().orEmpty()

            if (bonded.isEmpty()) {
                runOnUiThread {
                    Toast.makeText(this@MainActivity, "Belum ada printer Bluetooth yang di-pair di Pengaturan HP.", Toast.LENGTH_LONG).show()
                }
                return
            }

            val targetDevice = bonded.firstOrNull { it.address == savedMac }
            if (targetDevice != null) {
                sendToPrinter(targetDevice, bytes)
            } else {
                runOnUiThread { showPrinterPicker(bonded, bytes) }
            }
        }
    }

    @SuppressLint("MissingPermission")
    private fun showPrinterPicker(devices: List<BluetoothDevice>, bytes: ByteArray) {
        val names = devices.map { "${it.name ?: "Printer"} (${it.address})" }.toTypedArray()
        AlertDialog.Builder(this)
            .setTitle("Pilih Printer Bluetooth")
            .setItems(names) { _, idx ->
                val chosen = devices[idx]
                getSharedPreferences(prefsName, Context.MODE_PRIVATE)
                    .edit()
                    .putString(prefMacKey, chosen.address)
                    .apply()
                sendToPrinter(chosen, bytes)
            }
            .setNegativeButton("Batal", null)
            .show()
    }

    @SuppressLint("MissingPermission")
    private fun sendToPrinter(device: BluetoothDevice, bytes: ByteArray) {
        Thread {
            try {
                val socket = device.createRfcommSocketToServiceRecord(sppUuid)
                socket.connect()
                socket.outputStream.use { out ->
                    out.write(bytes)
                    out.flush()
                }
                socket.close()
            } catch (e: Exception) {
                // Reset saved printer if connection fails so user can pick again next time
                getSharedPreferences(prefsName, Context.MODE_PRIVATE).edit().remove(prefMacKey).apply()
                runOnUiThread {
                    Toast.makeText(this, "Gagal cetak ke ${device.name}: ${e.message}", Toast.LENGTH_LONG).show()
                }
            }
        }.start()
    }
}
