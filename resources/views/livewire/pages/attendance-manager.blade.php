<div class="space-y-6">
    <!-- Absensi Hari Ini -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Absensi Hari Ini —
                    {{ now()->translatedFormat('l, d F Y') }}</h3>
                <p class="text-xs text-slate-500">Cabang: {{ $branch?->name ?? 'Semua Cabang' }}</p>
            </div>
            @if ($todayAttendance)
                <div class="flex items-center gap-2">
                    <span
                        class="rounded-full px-3 py-1 text-xs font-bold {{ $todayAttendance->status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                        Masuk: {{ $todayAttendance->clock_in?->format('H:i') }}
                        ({{ $todayAttendance->status === 'late' ? 'Terlambat' : 'Hadir' }})
                    </span>
                    @if ($todayAttendance->clock_out)
                        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">
                            Pulang: {{ $todayAttendance->clock_out->format('H:i') }}
                        </span>
                    @endif
                </div>
            @endif
        </div>

        @if (!$todayAttendance)
            @php
                $bLat = $branch?->setting('attendance_latitude');
                $bLng = $branch?->setting('attendance_longitude');
                $bRad = (int) ($branch?->setting('attendance_radius_meters', '0') ?? 0);
            @endphp
            @if($bLat && $bLng && $bRad > 0)
                <div x-data="{
                        lat: @entangle('userLat'),
                        lng: @entangle('userLng'),
                        gpsStatus: 'Mengambil lokasi GPS...',
                        fetchGps() {
                            if (!navigator.geolocation) {
                                this.gpsStatus = 'Browser tidak mendukung GPS.';
                                return;
                            }
                            this.gpsStatus = 'Mengambil lokasi GPS...';
                            navigator.geolocation.getCurrentPosition(
                                (pos) => {
                                    this.lat = pos.coords.latitude;
                                    this.lng = pos.coords.longitude;
                                    this.gpsStatus = 'Lokasi GPS aktif (' + pos.coords.latitude.toFixed(5) + ', ' + pos.coords.longitude.toFixed(5) + ')';
                                },
                                () => {
                                    this.gpsStatus = 'Gagal mengambil lokasi. Pastikan izin lokasi diaktifkan.';
                                },
                                { enableHighAccuracy: true, timeout: 10000 }
                            );
                        }
                    }"
                    x-init="fetchGps()"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5">
                    <div class="text-xs font-semibold text-slate-700">
                        <span x-text="gpsStatus"></span>
                        <span class="text-slate-400 ml-1">(Maks. {{ $bRad }}m dari cabang)</span>
                    </div>
                    <button type="button" @click="fetchGps()" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100">
                        Refresh GPS
                    </button>
                </div>
            @endif
        @endif

        @if (!$todayAttendance || !$todayAttendance->clock_out)
            <div x-data="{
                    stream: null,
                    cameraOpen: false,
                    photoData: @entangle('capturedPhoto'),
                    errorMsg: '',
                    async openCamera() {
                        this.errorMsg = '';
                        try {
                            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
                            this.cameraOpen = true;
                            this.$nextTick(() => {
                                if (this.$refs.video) {
                                    this.$refs.video.srcObject = this.stream;
                                }
                            });
                        } catch (e) {
                            this.errorMsg = 'Tidak dapat mengakses kamera. Pastikan izin kamera diizinkan di browser.';
                        }
                    },
                    takePhoto() {
                        const video = this.$refs.video;
                        const canvas = this.$refs.canvas;
                        if (!video || !canvas) return;
                        canvas.width = video.videoWidth || 480;
                        canvas.height = video.videoHeight || 360;
                        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                        this.photoData = canvas.toDataURL('image/jpeg', 0.8);
                        this.stopCamera();
                    },
                    retakePhoto() {
                        this.photoData = null;
                        this.openCamera();
                    },
                    stopCamera() {
                        if (this.stream) {
                            this.stream.getTracks().forEach(t => t.stop());
                            this.stream = null;
                        }
                        this.cameraOpen = false;
                    }
                }"
                class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-700">Foto Selfie Absensi <span class="text-rose-600">*Wajib</span></span>
                    <div class="flex items-center gap-2">
                        <button type="button" x-show="!cameraOpen && !photoData" @click="openCamera()" class="rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-bold text-white hover:bg-slate-800">
                            Buka Kamera
                        </button>
                        <button type="button" x-show="cameraOpen" @click="takePhoto()" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                            Ambil Foto
                        </button>
                        <button type="button" x-show="cameraOpen" @click="stopCamera()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                            Tutup
                        </button>
                        <button type="button" x-show="photoData" @click="retakePhoto()" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                            Ulangi Foto
                        </button>
                    </div>
                </div>
                <p x-show="errorMsg" x-text="errorMsg" class="text-xs font-semibold text-rose-600"></p>
                <div x-show="cameraOpen" class="overflow-hidden rounded-xl border border-slate-200 bg-black max-w-xs">
                    <video x-ref="video" autoplay playsinline muted class="w-full h-auto"></video>
                </div>
                <div x-show="photoData" class="max-w-xs">
                    <img :src="photoData" alt="Preview Selfie" class="rounded-xl border border-slate-200 w-full h-auto">
                </div>
                <canvas x-ref="canvas" class="hidden"></canvas>
            </div>
        @endif

        @if (!$todayAttendance)
            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">
                        Pilih Shift
                    </label>
                    <select wire:model="selectedShiftId"
                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm">
                        <option value="">-- Tanpa Shift / Fleksibel --</option>
                        @foreach ($shifts as $s)
                            <option value="{{ $s->id }}">
                                {{ $s->name }} ({{ substr($s->start_time, 0, 5) }} -
                                {{ substr($s->end_time, 0, 5) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">
                        Catatan (opsional)
                    </label>
                    <input type="text" wire:model="notes" placeholder="Contoh: Shift pagi kasir"
                        class="h-11 w-full rounded-xl border border-slate-200 px-3 text-sm">
                </div>
                <div>
                    <button type="button" wire:click="clockIn"
                        class="mt-5 h-11 w-full rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800 transition">
                        Absen Masuk (Clock In)
                    </button>
                </div>
            </div>
        @elseif(!$todayAttendance->clock_out)
            <div class="mt-4 flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 p-4">
                <div class="text-xs text-slate-600">
                    Shift: <span
                        class="font-bold text-slate-900">{{ $todayAttendance->shift?->name ?? 'Fleksibel' }}</span>
                </div>
                <button type="button" wire:click="clockOut"
                    class="rounded-xl bg-rose-600 px-5 py-2 text-xs font-bold text-white hover:bg-rose-700 transition">
                    Absen Pulang (Clock Out)
                </button>
            </div>
        @else
            <div class="mt-4 rounded-xl bg-emerald-50 p-3 text-xs font-semibold text-emerald-800">
                Absensi hari ini sudah lengkap (Masuk {{ $todayAttendance->clock_in?->format('H:i') }} — Pulang
                {{ $todayAttendance->clock_out?->format('H:i') }}).
            </div>
        @endif
    </div>

    <!-- Rekap Absensi Pegawai -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-base font-extrabold text-slate-900">Rekap Absensi Pegawai</h3>
            <div class="flex items-center gap-2">
                <input type="date" wire:model.live="filterDate"
                    class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">
                <button type="button" wire:click="$set('filterDate', '')"
                    class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Semua
                    Tanggal</button>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-400">
                        <th class="pb-3">Tanggal</th>
                        <th class="pb-3">Pegawai</th>
                        <th class="pb-3">Shift</th>
                        <th class="pb-3">Masuk</th>
                        <th class="pb-3">Pulang</th>
                        <th class="pb-3">Status</th>
                        <th class="pb-3">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attendances as $att)
                        <tr>
                            <td class="py-3 text-xs font-semibold text-slate-600">
                                {{ $att->attendance_date?->format('d M Y') }}</td>
                            <td class="py-3 font-bold text-slate-900">{{ $att->user?->name ?? '-' }}</td>
                            <td class="py-3 text-xs text-slate-600">{{ $att->shift?->name ?? 'Fleksibel' }}</td>
                            <td class="py-3 font-mono text-xs text-slate-800">
                                <div class="flex items-center gap-2">
                                    <span>{{ $att->clock_in?->format('H:i') ?? '-' }}</span>
                                    @if($att->photo_in)
                                        <a href="{{ asset('storage/' . $att->photo_in) }}" target="_blank" title="Lihat Foto Masuk">
                                            <img src="{{ asset('storage/' . $att->photo_in) }}" alt="In" class="h-7 w-7 rounded-md object-cover border border-slate-200">
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3 font-mono text-xs text-slate-800">
                                <div class="flex items-center gap-2">
                                    <span>{{ $att->clock_out?->format('H:i') ?? '-' }}</span>
                                    @if($att->photo_out)
                                        <a href="{{ asset('storage/' . $att->photo_out) }}" target="_blank" title="Lihat Foto Pulang">
                                            <img src="{{ asset('storage/' . $att->photo_out) }}" alt="Out" class="h-7 w-7 rounded-md object-cover border border-slate-200">
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $att->status === 'late' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                    {{ $att->status === 'late' ? 'Terlambat' : 'Hadir' }}
                                </span>
                            </td>
                            <td class="py-3 text-xs text-slate-500">{{ $att->notes ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-xs text-slate-400">Belum ada data absensi
                                pada tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
