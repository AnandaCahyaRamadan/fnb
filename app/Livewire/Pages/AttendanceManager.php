<?php

namespace App\Livewire\Pages;

use App\Exports\AttendanceMonthlyExport;
use App\Models\Attendance;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\User;
use App\Models\UserRole;
use App\Services\TenantContextService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts::app')]
#[Title('Absensi Pegawai — Raya POS')]
class AttendanceManager extends Component
{
    public ?int $selectedShiftId = null;

    public string $notes = '';

    public string $leaveType = 'sick';

    public string $leaveDate = '';

    public string $leaveEndDate = '';

    public string $leaveNotes = '';

    public string $filterDate = '';

    #[Url]
    public string $recapTab = 'daily';

    public int $recapMonthNum = 1;

    public int $recapYear = 2026;

    public ?float $userLat = null;

    public ?float $userLng = null;

    public function mount(TenantContextService $ctx): void
    {
        $this->filterDate = now()->toDateString();
        $this->recapMonthNum = (int) now()->month;
        $this->recapYear = (int) now()->year;
        $this->leaveDate = now()->toDateString();
        $this->leaveEndDate = now()->toDateString();

        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $userId = $ctx->user()?->id;

        if ($tenantId && $userId) {
            $todaySchedule = ShiftSchedule::query()
                ->where('tenant_id', $tenantId)
                ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
                ->where('user_id', $userId)
                ->where('day_of_week', now()->dayOfWeekIso)
                ->first();

            if ($todaySchedule && $todaySchedule->shift_id) {
                $this->selectedShiftId = $todaySchedule->shift_id;
            }
        }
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
            'status' => $status,
            'notes' => trim($this->notes) ?: null,
        ]);

        $this->notes = '';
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

        $attendance->update([
            'clock_out' => now(),
        ]);
        $this->dispatch('toast', icon: 'success', message: 'Absen pulang berhasil dicatat.');
    }

    public function submitLeave(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $user = $ctx->user();
        if (! $tenantId || ! $user) {
            return;
        }

        $this->validate([
            'leaveType' => ['required', 'in:sick,leave,permit'],
            'leaveDate' => ['required', 'date'],
            'leaveEndDate' => ['required', 'date', 'after_or_equal:leaveDate'],
            'leaveNotes' => ['required', 'string', 'max:255'],
        ]);

        $start = Carbon::parse($this->leaveDate)->startOfDay();
        $end = Carbon::parse($this->leaveEndDate)->startOfDay();

        if ($start->diffInDays($end) > 30) {
            $this->dispatch('toast', icon: 'error', message: 'Maksimal pengajuan rentang tanggal adalah 31 hari.');

            return;
        }

        $createdCount = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $dateStr = $d->toDateString();
            $exists = Attendance::query()
                ->where('tenant_id', $tenantId)
                ->where('user_id', $user->id)
                ->whereDate('attendance_date', $dateStr)
                ->exists();

            if (! $exists) {
                Attendance::query()->create([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'user_id' => $user->id,
                    'shift_id' => null,
                    'attendance_date' => $dateStr,
                    'clock_in' => null,
                    'clock_out' => null,
                    'status' => $this->leaveType,
                    'approval_status' => 'pending',
                    'notes' => trim($this->leaveNotes),
                ]);
                $createdCount++;
            }
        }

        if ($createdCount === 0) {
            $this->dispatch('toast', icon: 'error', message: 'Semua tanggal yang dipilih sudah memiliki catatan absensi/izin.');

            return;
        }

        $this->leaveNotes = '';
        $this->dispatch('toast', icon: 'success', message: "Pengajuan {$createdCount} hari berhasil dikirim, menunggu persetujuan.");
    }

    public function approveLeave(int $attendanceId, TenantContextService $ctx): void
    {
        if (! $ctx->hasPermission('settings.manage') && ! $ctx->hasPermission('users.manage')) {
            return;
        }
        Attendance::query()->where('tenant_id', $ctx->tenantId())->where('id', $attendanceId)->update(['approval_status' => 'approved']);
        $this->dispatch('toast', icon: 'success', message: 'Pengajuan disetujui.');
    }

    public function rejectLeave(int $attendanceId, TenantContextService $ctx): void
    {
        if (! $ctx->hasPermission('settings.manage') && ! $ctx->hasPermission('users.manage')) {
            return;
        }
        Attendance::query()->where('tenant_id', $ctx->tenantId())->where('id', $attendanceId)->update(['approval_status' => 'rejected']);
        $this->dispatch('toast', icon: 'success', message: 'Pengajuan ditolak.');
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

    public function exportMonthlyExcel(TenantContextService $ctx)
    {
        if ($ctx->activeRoleName() !== 'Owner') {
            abort(403);
        }

        $data = $this->buildMonthlyRecapData($ctx);

        $rows = $data['rows']->map(fn (array $row): array => [
            $row['name'],
            $row['present'],
            $row['late'],
            $row['hadir_total'],
            $row['permit'],
            $row['sick'],
            $row['leave'],
            $row['total_hari'],
        ])->all();

        $period = sprintf('%04d-%02d', $this->recapYear, $this->recapMonthNum);

        return Excel::download(
            new AttendanceMonthlyExport($rows, "Rekap {$data['label']}"),
            "Rekap-Absensi-Bulanan-{$period}.xlsx"
        );
    }

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, label: string}
     */
    private function buildMonthlyRecapData(TenantContextService $ctx): array
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $user = $ctx->user();
        $isOwner = $ctx->activeRoleName() === 'Owner';

        $year = $this->recapYear ?: (int) now()->year;
        $month = max(1, min(12, $this->recapMonthNum ?: (int) now()->month));
        $monthStart = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $monthlyAttendances = Attendance::query()
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when(! $isOwner, fn ($q) => $q->where('user_id', $user?->id))
            ->whereBetween('attendance_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->get()
            ->groupBy('user_id');

        $recapUsers = $isOwner
            ? ($tenantId
                ? User::query()
                    ->whereHas('userRoles', fn ($q) => $q->where('tenant_id', $tenantId)
                        ->whereHas('role', fn ($r) => $r->where('name', '!=', 'Owner'))
                        ->when($branchId, fn ($sub) => $sub->where(fn ($b) => $b->where('branch_id', $branchId)->orWhereNull('branch_id'))))
                    ->orderBy('name')
                    ->get()
                : collect())
            : ($user ? collect([$user]) : collect());

        $rows = $recapUsers->map(function ($u) use ($monthlyAttendances) {
            $items = $monthlyAttendances->get($u->id, collect());
            $present = $items->where('status', 'present')->count();
            $late = $items->where('status', 'late')->count();
            $permit = $items->where('status', 'permit')->count();
            $sick = $items->where('status', 'sick')->count();
            $leave = $items->where('status', 'leave')->count();

            return [
                'name' => $u->name,
                'present' => $present,
                'late' => $late,
                'hadir_total' => $present + $late,
                'permit' => $permit,
                'sick' => $sick,
                'leave' => $leave,
                'total_hari' => $present + $late + $permit + $sick + $leave,
            ];
        })->values();

        return [
            'rows' => $rows,
            'label' => $monthStart->translatedFormat('F Y'),
        ];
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

        $isOwner = $ctx->activeRoleName() === 'Owner';

        $baseAttendanceQuery = Attendance::query()
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($this->filterDate !== '', fn ($q) => $q->whereDate('attendance_date', $this->filterDate));

        $attendances = (clone $baseAttendanceQuery)
            ->when(! $isOwner, fn ($q) => $q->where('user_id', $user?->id))
            ->with(['user', 'shift', 'branch'])
            ->latest('clock_in')
            ->limit(100)
            ->get();

        $nonOwnerUserIds = ($isOwner && $tenantId)
            ? UserRole::query()
                ->where('tenant_id', $tenantId)
                ->whereHas('role', fn ($r) => $r->where('name', '!=', 'Owner'))
                ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
                ->distinct('user_id')
                ->pluck('user_id')
            : collect();

        $summaryQuery = (clone $baseAttendanceQuery)
            ->when($isOwner, fn ($q) => $q->whereIn('user_id', $nonOwnerUserIds))
            ->when(! $isOwner, fn ($q) => $q->where('user_id', $user?->id));

        $statusCounts = (clone $summaryQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $onTimeCount = (int) ($statusCounts['present'] ?? 0);
        $lateCount = (int) ($statusCounts['late'] ?? 0);
        $permitCount = (int) ($statusCounts['permit'] ?? 0);
        $sickCount = (int) ($statusCounts['sick'] ?? 0);
        $cutiCount = (int) ($statusCounts['leave'] ?? 0);

        $totalStaff = $isOwner
            ? $nonOwnerUserIds->count()
            : 1;

        $recordedUserCount = $this->filterDate !== ''
            ? (clone $summaryQuery)->distinct('user_id')->count('user_id')
            : 0;

        $recapSummary = [
            'is_owner' => $isOwner,
            'hadir' => $onTimeCount + $lateCount,
            'tepat_waktu' => $onTimeCount,
            'terlambat' => $lateCount,
            'izin_sakit_cuti' => $permitCount + $sickCount + $cutiCount,
            'izin' => $permitCount,
            'sakit' => $sickCount,
            'cuti' => $cutiCount,
            'belum_absen' => $this->filterDate !== '' ? max(0, $totalStaff - $recordedUserCount) : null,
            'total_staff' => $totalStaff,
            'total_catatan' => (int) $statusCounts->sum(),
        ];

        $todaySchedule = ($tenantId && $user)
            ? ShiftSchedule::query()
                ->with('shift')
                ->where('tenant_id', $tenantId)
                ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
                ->where('user_id', $user->id)
                ->where('day_of_week', now()->dayOfWeekIso)
                ->first()
            : null;

        $monthlyData = $this->buildMonthlyRecapData($ctx);

        return view('livewire.pages.attendance-manager', [
            'shifts' => $shifts,
            'todayAttendance' => $todayAttendance,
            'todaySchedule' => $todaySchedule,
            'attendances' => $attendances,
            'recapSummary' => $recapSummary,
            'monthlyRecap' => $monthlyData['rows'],
            'recapMonthLabel' => $monthlyData['label'],
            'isOwner' => $isOwner,
            'branch' => $ctx->branch(),
            'canApprove' => $ctx->hasPermission('settings.manage') || $ctx->hasPermission('users.manage'),
        ]);
    }
}
