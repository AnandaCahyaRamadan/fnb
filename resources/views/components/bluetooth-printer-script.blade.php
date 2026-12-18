@once
    <script>
        window.btPrinter = window.btPrinter || {
            device: null,
            characteristic: null,
            services: [
                '000018f0-0000-1000-8000-00805f9b34fb',
                '0000ff00-0000-1000-8000-00805f9b34fb',
                'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
                '49535343-fe7d-4ae5-8fa9-9fafd205e455',
                '0000ffe0-0000-1000-8000-00805f9b34fb',
                '0000ae30-0000-1000-8000-00805f9b34fb',
                '0000fee7-0000-1000-8000-00805f9b34fb',
                '00001101-0000-1000-8000-00805f9b34fb'
            ],
            notify(icon, msg) {
                if (window.Toast) {
                    window.Toast.fire({
                        icon,
                        title: msg
                    });
                } else {
                    alert(msg);
                }
            },
            ascii(str) {
                return String(str || '')
                    .replace(/[•·]/g, '|')
                    .replace(/[—–]/g, '-')
                    .replace(/×/g, 'x')
                    .replace(/[^\x20-\x7E\n]/g, '');
            },
            padLine(left, right, width = 32) {
                const l = this.ascii(left);
                const r = this.ascii(right);
                if (l.length + r.length + 1 > width) {
                    return l + '\n' + ' '.repeat(Math.max(0, width - r.length)) + r;
                }
                return l + ' '.repeat(width - l.length - r.length) + r;
            },
            fmtRp(num) {
                return 'Rp ' + Math.round(Number(num || 0)).toLocaleString('id-ID');
            },
            buildEscPos(data) {
                const width = data.printerWidth === '80mm' ? 48 : 32;
                const sep = '-'.repeat(width);
                const ESC = '\x1B';
                const GS = '\x1D';

                let out = ESC + '@';
                out += ESC + 'a\x01';
                out += ESC + 'E\x01' + 'Pembayaran Berhasil\n' + ESC + 'E\x00';
                out += ESC + 'E\x01' + this.ascii(data.title || 'Raya POS') + '\n' + ESC + 'E\x00';
                if (data.address) out += this.ascii(data.address) + '\n';
                if (data.meta) {
                    this.ascii(data.meta).split('|').forEach(part => {
                        if (part.trim()) out += part.trim() + '\n';
                    });
                }
                if (data.cashierLine) {
                    this.ascii(data.cashierLine).split('|').forEach(part => {
                        if (part.trim()) out += part.trim() + '\n';
                    });
                }
                if (data.tableName) out += 'Meja: ' + this.ascii(data.tableName) + '\n';
                out += sep + '\n';

                out += ESC + 'a\x00';
                (data.items || [])
                .forEach(it => {
                    const leftShort = this.ascii(`${it.name} x${it.qty}`);
                    const rightTotal = this.fmtRp(it.total);
                    if (leftShort.length + rightTotal.length + 1 <= width) {
                        out += this.padLine(leftShort, rightTotal, width) + '\n';
                    } else {
                        const qty = Math.max(1, Number(it.qty || 1));
                        out += this.ascii(it.name) + '\n';
                        out += this.padLine(`x${qty}`, rightTotal, width) + '\n';
                    }
                });
                out += sep + '\n';
                out += this.padLine('Subtotal', this.fmtRp(data.subtotal), width) + '\n';
                if (Number(data.discount || 0) > 0) {
                    out += this.padLine('Diskon', '-' + this.fmtRp(data.discount), width) + '\n';
                }
                out += this.padLine('Pajak', this.fmtRp(data.tax), width) + '\n';
                out += ESC + 'E\x01' + this.padLine('Total Dibayar', this.fmtRp(data.total), width) + '\n' + ESC +
                    'E\x00';

                if (data.payments && data.payments.length) {
                    out += sep + '\n';
                    data.payments.forEach(p => {
                        out += this.padLine(String(p.method || '').toUpperCase(), this.fmtRp(p.amount), width) +
                            '\n';
                    });
                }
                if (data.wifiPassword) {
                    out += sep + '\n' + ESC + 'a\x01' + 'WiFi Password: ' + this.ascii(data.wifiPassword) + '\n';
                }
                if (data.footer) {
                    out += sep + '\n' + ESC + 'a\x01' + this.ascii(data.footer) + '\n';
                }
                out += '\n\n\n' + GS + 'V\x42\x00';
                return out;
            },
            async connect() {
                if (!window.isSecureContext) {
                    this.notify('error',
                        'Bluetooth diblokir karena akses masih HTTP. Gunakan HTTPS atau APK WebView Raya POS.');
                    return false;
                }
                if (!navigator.bluetooth) {
                    this.notify('error',
                        'Browser ini tidak mendukung Web Bluetooth. Gunakan Google Chrome / Edge atau APK WebView Raya POS.'
                        );
                    return false;
                }
                try {
                    if (!this.device && typeof navigator.bluetooth.getDevices === 'function') {
                        const savedId = localStorage.getItem('bt_printer_id');
                        const permitted = await navigator.bluetooth.getDevices();
                        if (permitted && permitted.length) {
                            this.device = (savedId && permitted.find(d => d.id === savedId)) || permitted[0];
                            this.device.addEventListener('gattserverdisconnected', () => {
                                this.characteristic = null;
                            });
                        }
                    }
                    if (!this.device) {
                        this.device = await navigator.bluetooth.requestDevice({
                            acceptAllDevices: true,
                            optionalServices: this.services
                        });
                        localStorage.setItem('bt_printer_id', this.device.id);
                        this.device.addEventListener('gattserverdisconnected', () => {
                            this.characteristic = null;
                        });
                    }
                    const server = this.device.gatt.connected ? this.device.gatt : await this.device.gatt.connect();
                    const gattServices = await server.getPrimaryServices();
                    for (const svc of gattServices) {
                        const chars = await svc.getCharacteristics();
                        for (const c of chars) {
                            if (c.properties.write || c.properties.writeWithoutResponse) {
                                this.characteristic = c;
                                this.notify('success', 'Terhubung ke printer: ' + (this.device.name ||
                                    'Bluetooth Printer'));
                                return true;
                            }
                        }
                    }
                    this.notify('error', 'Printer Bluetooth tidak memiliki channel tulis BLE yang kompatibel.');
                    return false;
                } catch (err) {
                    if (err && err.name !== 'NotFoundError') {
                        this.notify('error', 'Gagal menghubungkan Bluetooth: ' + err.message);
                    }
                    return false;
                }
            },
            async writeBytes(bytes) {
                const chunkSize = 20;
                for (let i = 0; i < bytes.length; i += chunkSize) {
                    const chunk = bytes.slice(i, i + chunkSize);
                    if (this.characteristic.properties.writeWithoutResponse) {
                        await this.characteristic.writeValueWithoutResponse(chunk);
                    } else {
                        await this.characteristic.writeValue(chunk);
                    }
                    await new Promise(r => setTimeout(r, 15));
                }
            },
            async printReceipt(data) {
                const escPosText = this.buildEscPos(data);

                // 1. Android WebView Native Bridge (Bluetooth Classic SPP / Semua Printer Thermal)
                if (window.AndroidPrinter && typeof window.AndroidPrinter.printEscPos === 'function') {
                    try {
                        window.AndroidPrinter.printEscPos(escPosText);
                        this.notify('success', 'Struk dikirim ke printer Bluetooth.');
                    } catch (err) {
                        this.notify('error', 'Gagal mencetak lewat Android Printer: ' + err.message);
                    }
                    return;
                }

                // 2. Fallback: Web Bluetooth API (Google Chrome)
                if (!this.characteristic || !this.device || !this.device.gatt.connected) {
                    const ok = await this.connect();
                    if (!ok) return;
                }

                try {
                    const encoder = new TextEncoder();
                    await this.writeBytes(encoder.encode(escPosText));
                    this.notify('success', 'Struk berhasil dikirim ke printer Bluetooth.');
                } catch (err) {
                    this.characteristic = null;
                    this.notify('error', 'Gagal mencetak ke Bluetooth: ' + err.message);
                }
            }
        };
    </script>
@endonce
