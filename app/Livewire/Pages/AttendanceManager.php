<?php

namespace App\Livewire\Pages;

use App\Models\Attendance;
use App\Models\Shift;
use App\Services\TenantContextService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Absensi Pegawai — Raya POS')]
class AttendanceManager extends Component
{
    public ?int $selectedShiftId = null;

    public string $notes = '';

    public string $filterDate = '';

    public ?string $capturedPhoto = null;

    public ?float $userLat = null;

    public ?float $userLng = null;

    public function mount(): void
    {
        $this->filterDate = now()->toDateString();
    }

    public function clockIn(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $user = $ctx->user();
        if (! $tenantId || ! $user) {
            return;
        }

        $today = now()->toDateString();
        $existing = Attendance::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if ($existing) {
            $this->dispatch('toast', icon: 'error', message: 'Anda sudah melakukan absen masuk hari ini.');

            return;
        }

        if (! $this->capturedPhoto || ! str_starts_with($this->capturedPhoto, 'data:image/')) {
            $this->dispatch('toast', icon: 'error', message: 'Wajib ambil foto selfie terlebih dahulu sebelum absen masuk.');

            return;
        }

        $branch = $ctx->branch();
        $branchLat = $branch?->setting('attendance_latitude');
        $branchLng = $branch?->setting('attendance_longitude');
        $maxRadius = (int) ($branch?->setting('attendance_radius_meters', '0') ?? 0);

        if ($branchLat !== null && $branchLat !== '' && $branchLng !== null && $branchLng !== '' && $maxRadius > 0) {
            if ($this->userLat === null || $this->userLng === null) {
                $this->dispatch('toast', icon: 'error', message: 'Lokasi GPS wajib diaktifkan untuk absen masuk.');

                return;
            }

            $distance = $this->haversineMeters((float) $branchLat, (float) $branchLng, $this->userLat, $this->userLng);
            if ($distance > $maxRadius) {
                $distRounded = (int) round($distance);
                $this->dispatch('toast', icon: 'error', message: "Anda berada di luar radius absensi ({$distRounded}m dari cabang, maks {$maxRadius}m).");

                return;
            }
        }

        $shift = $this->selectedShiftId
            ? Shift::query()->where('tenant_id', $tenantId)->find($this->selectedShiftId)
            : null;

        $now = now();
        $status = 'present';
        if ($shift) {
            $shiftStart = Carbon::parse($today.' '.$shift->start_time);
            if ($now->greaterThan($shiftStart)) {
                $status = 'late';
            }
        }

        Attendance::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user->id,
            'shift_id' => $shift?->id,
            'attendance_date' => $today,
            'clock_in' => $now,
            'photo_in' => $this->storeCapturedPhoto($tenantId, $user->id, 'in'),
            'status' => $status,
            'notes' => trim($this->notes) ?: null,
        ]);

        $this->notes = '';
        $this->capturedPhoto = null;
        $label = $status === 'late' ? 'Absen masuk berhasil dicatat (Terlambat).' : 'Absen masuk berhasil dicatat.';
        $this->dispatch('toast', icon: 'success', message: $label);
    }

    public function clockOut(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $user = $ctx->user();
        if (! $tenantId || ! $user) {
            return;
        }

        $today = now()->toDateString();
        $attendance = Attendance::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->whereDate('attendance_date', $today)
            ->first();

        if (! $attendance) {
            $this->dispatch('toast', icon: 'error', message: 'Anda belum melakukan absen masuk hari ini.');

            return;
        }

        if ($attendance->clock_out) {
            $this->dispatch('toast', icon: 'error', message: 'Anda sudah absen pulang hari ini.');

            return;
        }

        if (! $this->capturedPhoto || ! str_starts_with($this->capturedPhoto, 'data:image/')) {
            $this->dispatch('toast', icon: 'error', message: 'Wajib ambil foto selfie terlebih dahulu sebelum absen pulang.');

            return;
        }

        $attendance->update([
            'clock_out' => now(),
            'photo_out' => $this->storeCapturedPhoto($tenantId, $user->id, 'out'),
        ]);
        $this->capturedPhoto = null;
        $this->dispatch('toast', icon: 'success', message: 'Absen pulang berhasil dicatat.');
    }

    private function haversineMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
            * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }

    private function storeCapturedPhoto(int $tenantId, int $userId, string $type): ?string
    {
        if (! $this->capturedPhoto || ! str_starts_with($this->capturedPhoto, 'data:image/')) {
            return null;
        }

        $parts = explode(',', $this->capturedPhoto, 2);
        if (count($parts) !== 2) {
            return null;
        }

        $binary = base64_decode($parts[1], true);
        if ($binary === false) {
            return null;
        }

        $path = "attendances/{$tenantId}/{$userId}-".now()->format('Ymd-His')."-{$type}-".Str::random(4).'.jpg';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    public function render(TenantContextService $ctx)
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $user = $ctx->user();

        $shifts = Shift::query()
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->orderBy('start_time')
            ->get();

        $todayAttendance = Attendance::query()
            ->with('shift')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user?->id)
            ->whereDate('attendance_date', now()->toDateString())
            ->first();

        $attendances = Attendance::query()
            ->with(['user', 'shift', 'branch'])
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($this->filterDate !== '', fn ($q) => $q->whereDate('attendance_date', $this->filterDate))
            ->latest('clock_in')
            ->limit(100)
            ->get();

        return view('livewire.pages.attendance-manager', [
            'shifts' => $shifts,
            'todayAttendance' => $todayAttendance,
            'attendances' => $attendances,
            'branch' => $ctx->branch(),
        ]);
    }
}
