<div class="space-y-6">
    <!-- Ringkasan Absensi -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Hadir</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-emerald-700">{{ $recapSummary['hadir'] }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ $recapSummary['tepat_waktu'] }} tepat waktu</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terlambat</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-amber-700">{{ $recapSummary['terlambat'] }}</div>
            <div class="mt-1 text-xs text-slate-500">Melewati jam mulai shift</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Izin / Sakit / Cuti</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-slate-900">{{ $recapSummary['izin_sakit_cuti'] }}</div>
            <div class="mt-1 text-xs text-slate-500">Izin {{ $recapSummary['izin'] }} · Sakit {{ $recapSummary['sakit'] }} · Cuti {{ $recapSummary['cuti'] }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            @if(!is_null($recapSummary['belum_absen']))
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Belum Absen</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg {{ $recapSummary['belum_absen'] > 0 ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-600' }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </span>
                </div>
                <div class="mt-3 text-2xl font-extrabold {{ $recapSummary['belum_absen'] > 0 ? 'text-rose-600' : 'text-slate-900' }}">{{ $recapSummary['belum_absen'] }}</div>
                <div class="mt-1 text-xs text-slate-500">
                    {{ $recapSummary['is_owner'] ? 'Dari ' . $recapSummary['total_staff'] . ' pegawai cabang' : ($recapSummary['belum_absen'] === 0 ? 'Anda sudah tercatat hari ini' : 'Anda belum absen tanggal ini') }}
                </div>
            @else
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Catatan</span>
                    <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                    </span>
                </div>
                <div class="mt-3 text-2xl font-extrabold text-slate-900">{{ $recapSummary['total_catatan'] }}</div>
                <div class="mt-1 text-xs text-slate-500">
                    {{ $recapSummary['is_owner'] ? 'Semua tanggal (' . $recapSummary['total_staff'] . ' pegawai)' : 'Riwayat absensi Anda' }}
                </div>
            @endif
        </div>
    </div>

    @if(!$isOwner)
    <!-- Absensi Hari Ini -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Absensi Hari Ini —
                    {{ now()->translatedFormat('l, d F Y') }}</h3>
                <p class="text-xs text-slate-500">Cabang: {{ $branch?->name ?? 'Semua Cabang' }}</p>
            </div>
            @if ($todayAttendance)
                @if (in_array($todayAttendance->status, ['sick', 'permit', 'leave'], true))
                    @php $tLabel = ['sick' => 'Sakit', 'permit' => 'Izin', 'leave' => 'Cuti'][$todayAttendance->status] ?? $todayAttendance->status; @endphp
                    <span class="rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800">
                        {{ $tLabel }} ({{ $todayAttendance->approval_status === 'approved' ? 'Disetujui' : ($todayAttendance->approval_status === 'rejected' ? 'Ditolak' : 'Menunggu Persetujuan') }})
                    </span>
                @else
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
            @endif
        </div>

        @if (!$todayAttendance && isset($todaySchedule) && $todaySchedule)
            <div class="mt-3 rounded-xl px-4 py-2 text-xs font-semibold {{ $todaySchedule->shift_id ? 'bg-blue-50 text-blue-800' : 'bg-amber-50 text-amber-800' }}">
                @if($todaySchedule->shift_id)
                    Jadwal Anda hari ini: <span class="font-bold">{{ $todaySchedule->shift?->name }}</span>
                    @if($todaySchedule->note) ({{ $todaySchedule->note }}) @endif
                @else
                    Jadwal Anda hari ini: <span class="font-bold">Off (Libur)</span>
                @endif
            </div>
        @endif

        @if (!$todayAttendance)
            @php
                $bLat = $branch?->setting('attendance_latitude');
                $bLng = $branch?->setting('attendance_longitude');
                $bRad = (int) ($branch?->setting('attendance_radius_meters', '0') ?? 0);
            @endphp
            @if ($bLat && $bLng && $bRad > 0)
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
                            }, { enableHighAccuracy: true, timeout: 10000 }
                        );
                    }
                }" x-init="fetchGps()"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5">
                    <div class="text-xs font-semibold text-slate-700">
                        <span x-text="gpsStatus"></span>
                        <span class="text-slate-400 ml-1">(Maks. {{ $bRad }}m dari cabang)</span>
                    </div>
                    <button type="button" @click="fetchGps()"
                        class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] font-bold text-slate-700 hover:bg-slate-100">
                        Refresh GPS
                    </button>
                </div>
            @endif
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
        @elseif(in_array($todayAttendance->status, ['sick', 'permit', 'leave'], true))
            <div class="mt-4 rounded-xl bg-blue-50 p-3 text-xs font-semibold text-blue-800">
                Pengajuan {{ ['sick' => 'Sakit', 'permit' => 'Izin', 'leave' => 'Cuti'][$todayAttendance->status] ?? $todayAttendance->status }} hari ini tercatat ({{ $todayAttendance->approval_status === 'approved' ? 'Disetujui' : ($todayAttendance->approval_status === 'rejected' ? 'Ditolak' : 'Menunggu Persetujuan') }}).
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

    <!-- Pengajuan Cuti / Sakit / Izin -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <h3 class="text-base font-extrabold text-slate-900">Ajukan Cuti / Sakit / Izin</h3>
        <form wire:submit="submitLeave" class="mt-4 flex flex-col gap-3">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Jenis Pengajuan</label>
                <select wire:model="leaveType"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm">
                    <option value="sick">Sakit</option>
                    <option value="permit">Izin</option>
                    <option value="leave">Cuti</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Dari Tanggal</label>
                <input type="date" wire:model="leaveDate" required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Sampai Tanggal</label>
                <input type="date" wire:model="leaveEndDate" required
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Alasan / Keterangan</label>
                <input type="text" wire:model="leaveNotes" required placeholder="Contoh: Demam / Urusan keluarga"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm">
            </div>
            <div class="flex justify-end pt-1">
                <button type="submit" style="background-color:#d97706; color:#ffffff;"
                    class="w-full sm:w-auto rounded-xl px-6 py-2.5 text-xs font-bold hover:opacity-90 transition">
                    Kirim Pengajuan
                </button>
            </div>
        </form>
    </div>
    @endif

    <!-- Rekap Absensi (2 Tab: Log Harian & Rekap Bulanan) -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div class="flex flex-wrap gap-2">
                <button type="button" wire:click="$set('recapTab', 'daily')"
                    class="h-[38px] rounded-xl px-4 text-xs font-bold transition {{ $recapTab === 'daily' ? 'bg-blue-700 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Log Harian &amp; Approval
                </button>
                <button type="button" wire:click="$set('recapTab', 'monthly')"
                    class="h-[38px] rounded-xl px-4 text-xs font-bold transition {{ $recapTab === 'monthly' ? 'bg-blue-700 text-white' : 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Rekap Bulanan ({{ $recapMonthLabel }})
                </button>
            </div>

            @if($recapTab === 'daily')
                <div class="flex items-center gap-2">
                    <input type="date" wire:model.live="filterDate"
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs font-semibold text-slate-700">
                    <button type="button" wire:click="$set('filterDate', '')"
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50">Semua
                        Tanggal</button>
                </div>
            @else
                <div class="flex flex-wrap items-center gap-2">
                    <select wire:model.live="recapMonthNum" data-no-select2
                        class="h-[38px] rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        @foreach([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                            <option value="{{ $mNum }}">{{ $mName }}</option>
                        @endforeach
                    </select>
                    <select wire:model.live="recapYear" data-no-select2
                        class="h-[38px] rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700">
                        @for($y = now()->year - 2; $y <= now()->year + 1; $y++)
                            <option value="{{ $y }}">{{ $y }}</option>
                        @endfor
                    </select>
                    @if($isOwner)
                        <button type="button" wire:click="exportMonthlyExcel"
                            class="h-[38px] inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 text-xs font-bold text-white hover:bg-emerald-700 transition">
                            Download Excel
                        </button>
                    @endif
                </div>
            @endif
        </div>

        @if($recapTab === 'daily')
            <div wire:key="attendance-daily-table" class="overflow-x-auto">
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
                                    {{ $att->attendance_date?->translatedFormat('d F Y') }}</td>
                                <td class="py-3 font-bold text-slate-900">{{ $att->user?->name ?? '-' }}</td>
                                <td class="py-3 text-xs text-slate-600">{{ $att->shift?->name ?? 'Fleksibel' }}</td>
                                <td class="py-3 font-mono text-xs text-slate-800">
                                    {{ $att->clock_in?->format('H:i') ?? '-' }}</td>
                                <td class="py-3 font-mono text-xs text-slate-800">
                                    {{ $att->clock_out?->format('H:i') ?? '-' }}</td>
                                <td class="py-3">
                                    @php
                                        $statusLabels = [
                                            'present' => 'Hadir',
                                            'late' => 'Terlambat',
                                            'sick' => 'Sakit',
                                            'permit' => 'Izin',
                                            'leave' => 'Cuti',
                                        ];
                                        $statusLabel = $statusLabels[$att->status] ?? $att->status;
                                        $badgeClass = match ($att->status) {
                                            'present' => 'bg-emerald-100 text-emerald-800',
                                            'late' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-blue-100 text-blue-800',
                                        };
                                    @endphp
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                    @if (in_array($att->status, ['sick', 'permit', 'leave'], true))
                                        <span
                                            class="ml-1 rounded-full px-2 py-0.5 text-[10px] font-bold {{ $att->approval_status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($att->approval_status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600') }}">
                                            {{ $att->approval_status === 'approved' ? 'Disetujui' : ($att->approval_status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                                        </span>
                                        @if ($canApprove && $att->approval_status === 'pending')
                                            <div class="mt-1 inline-flex gap-1">
                                                <button type="button" wire:click="approveLeave({{ $att->id }})"
                                                    class="rounded bg-emerald-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-emerald-700">Setujui</button>
                                                <button type="button" wire:click="rejectLeave({{ $att->id }})"
                                                    class="rounded bg-rose-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-rose-700">Tolak</button>
                                            </div>
                                        @endif
                                    @endif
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
        @else
            <div wire:key="attendance-monthly-table" class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs uppercase text-slate-400">
                            <th class="pb-3">Pegawai</th>
                            <th class="pb-3 text-center">Tepat Waktu</th>
                            <th class="pb-3 text-center">Terlambat</th>
                            <th class="pb-3 text-center">Total Hadir</th>
                            <th class="pb-3 text-center">Izin</th>
                            <th class="pb-3 text-center">Sakit</th>
                            <th class="pb-3 text-center">Cuti</th>
                            <th class="pb-3 text-center">Total Hari</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($monthlyRecap as $row)
                            <tr>
                                <td class="py-3 font-bold text-slate-900">{{ $row['name'] }}</td>
                                <td class="py-3 text-center font-semibold text-emerald-700">{{ $row['present'] }}</td>
                                <td class="py-3 text-center font-semibold text-amber-700">{{ $row['late'] }}</td>
                                <td class="py-3 text-center font-extrabold text-slate-900">{{ $row['hadir_total'] }}</td>
                                <td class="py-3 text-center font-semibold text-sky-700">{{ $row['permit'] }}</td>
                                <td class="py-3 text-center font-semibold text-sky-700">{{ $row['sick'] }}</td>
                                <td class="py-3 text-center font-semibold text-sky-700">{{ $row['leave'] }}</td>
                                <td class="py-3 text-center font-bold text-slate-700">{{ $row['total_hari'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-8 text-center text-xs text-slate-400">Belum ada data pegawai pada bulan ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
