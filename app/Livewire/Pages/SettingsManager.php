<?php

namespace App\Livewire\Pages;

use App\Models\Branch;
use App\Models\BranchSetting;
use App\Models\DiningTable;
use App\Models\Domain;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Shift;
use App\Models\ShiftSchedule;
use App\Models\TenantSetting;
use App\Models\TenantUser;
use App\Models\User;
use App\Models\UserRole;
use App\Services\QrisService;
use App\Services\TenantContextService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::app')]
#[Title('Cabang, Staf & Pengaturan — Raya POS')]
class SettingsManager extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;
    use WithFileUploads;
    #[Url]
    public string $tab = 'branches';

    // Branch form
    public string $branchName = '';

    public string $branchCode = '';

    public string $settingBranchAddress = '';

    public string $branchDomain = '';

    public ?int $newDomainBranchId = null;

    public string $newDomainName = '';

    // Staff form
    public string $staffName = '';

    public string $staffEmail = '';

    public string $staffPhone = '';

    public string $staffPassword = 'password';

    public ?int $staffRoleId = null;

    public ?int $staffBranchId = null;

    // Edit staff modal
    public ?int $editingUserRoleId = null;

    public string $editStaffName = '';

    public string $editStaffEmail = '';

    public string $editStaffPhone = '';

    public string $editStaffPassword = '';

    public ?int $editStaffRoleId = null;

    public ?int $editStaffBranchId = null;

    public bool $showCreateRoleModal = false;

    public string $newRoleName = '';

    /** @var array<int, int> */
    public array $newRolePermissionIds = [];

    // Tenant settings
    public string $taxRate = '11';

    public bool $allowNegativeStock = false;

    public string $receiptFooter = '';

    public string $wifiPassword = '';

    public string $printerWidth = '80mm';

    public string $tenantQrisMerchantName = '';

    public string $tenantQrisNmid = '';

    public $tenantQrisFile = null;

    public string $branchQrisMerchantName = '';

    public string $branchQrisNmid = '';

    public $branchQrisFile = null;

    public $tenantLogoFile = null;

    // Shift Management
    public string $shiftName = '';

    public string $shiftStart = '08:00';

    public string $shiftEnd = '17:00';

    // Weekly Shift Schedule
    public string $scheduleShiftId = 'off';

    public ?int $scheduleUserId = null;

    public int $scheduleDay = 1;

    public string $scheduleNote = '';

    // Master Meja
    public string $tableName = '';

    // Attendance GPS Radius
    public string $attendanceLat = '';

    public string $attendanceLng = '';

    public string $attendanceRadius = '100';

    public ?string $errorMessage = null;

    public function mount(TenantContextService $ctx): void
    {
        $tenant = $ctx->tenant();
        $branch = $ctx->branch();
        if ($tenant) {
            $this->taxRate = $tenant->setting('tax_rate', '11') ?? '11';
            $this->allowNegativeStock = $tenant->setting('allow_negative_stock', '0') === '1';
            $this->receiptFooter = $tenant->setting('receipt_footer', '') ?? '';
            $this->settingBranchAddress = $ctx->branch()?->address ?? '';
            $this->wifiPassword = $ctx->branch()?->setting('wifi_password', '') ?? '';
            $this->tenantQrisMerchantName = $tenant->setting('qris_merchant_name', $tenant->name) ?? $tenant->name;
            $this->tenantQrisNmid = $tenant->setting('qris_nmid', '') ?? '';
        }
        if ($branch) {
            $this->printerWidth = $branch->setting('receipt_printer_width', '80mm') ?? '80mm';
            $this->attendanceLat = $branch->setting('attendance_latitude', '') ?? '';
            $this->attendanceLng = $branch->setting('attendance_longitude', '') ?? '';
            $this->attendanceRadius = $branch->setting('attendance_radius_meters', '100') ?? '100';
            $this->branchQrisMerchantName = $branch->setting('qris_merchant_name', '') ?? '';
            $this->branchQrisNmid = $branch->setting('qris_nmid', '') ?? '';
        }
    }

    public function createBranch(TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenant = $ctx->tenant();
        if (! $tenant) {
            return;
        }

        $sub = $tenant->activeSubscription()->with('plan.features')->first();
        $maxBranches = (int) ($sub?->plan?->featureValue('max_branches', '99') ?? 99);
        $currentCount = Branch::query()->where('tenant_id', $tenant->id)->count();

        if ($currentCount >= $maxBranches) {
            $this->errorMessage = "Paket {$sub->plan->name} hanya mendukung maksimal {$maxBranches} cabang. Upgrade paket di menu Langganan SaaS.";

            return;
        }

        $this->validate([
            'branchName' => ['required', 'string', 'max:140'],
            'branchCode' => ['required', 'string', 'max:20'],
            'branchAddress' => ['nullable', 'string', 'max:255'],
        ]);

        Branch::query()->create([
            'tenant_id' => $tenant->id,
            'name' => $this->branchName,
            'code' => strtoupper($this->branchCode),
            'address' => $this->branchAddress ?: null,
            'is_default' => false,
            'is_active' => true,
        ]);

        $this->branchName = '';
        $this->branchCode = '';
        $this->branchAddress = '';
        session()->flash('status', 'Cabang baru berhasil ditambahkan. Hubungi Admin SaaS untuk mendaftarkan dan mengaktifkan domain cabang.');
    }

    public function deleteBranch(int $branchId, TenantContextService $ctx): void
    {
        $branch = Branch::query()->where('tenant_id', $ctx->tenantId())->findOrFail($branchId);
        if ($branch->is_default) {
            $this->dispatch('toast', icon: 'error', message: 'Cabang utama tidak dapat dihapus.');

            return;
        }

        try {
            $branch->delete();
            $msg = "Cabang {$branch->name} berhasil dihapus.";
            session()->flash('status', $msg);
            $this->dispatch('toast', icon: 'success', message: $msg);
        } catch (\Throwable $e) {
            $this->dispatch('toast', icon: 'error', message: 'Cabang tidak dapat dihapus karena sudah memiliki data transaksi/stok.');
        }
    }

    public function editStaff(int $userRoleId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }

        $userRole = UserRole::query()
            ->with('user')
            ->where('tenant_id', $tenantId)
            ->findOrFail($userRoleId);

        $this->editingUserRoleId = $userRole->id;
        $this->editStaffName = $userRole->user->name;
        $this->editStaffEmail = $userRole->user->email;
        $this->editStaffPhone = $userRole->user->phone ?? '';
        $this->editStaffPassword = '';
        $this->editStaffRoleId = $userRole->role_id;
        $this->editStaffBranchId = $userRole->branch_id;
    }

    public function cancelEditStaff(): void
    {
        $this->errorMessage = null;
        $this->editingUserRoleId = null;
        $this->editStaffName = '';
        $this->editStaffEmail = '';
        $this->editStaffPhone = '';
        $this->editStaffPassword = '';
        $this->editStaffRoleId = null;
        $this->editStaffBranchId = null;
    }

    public function updateStaff(TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenant = $ctx->tenant();
        if (! $tenant || ! $this->editingUserRoleId) {
            return;
        }

        $userRole = UserRole::query()
            ->with(['user', 'role'])
            ->where('tenant_id', $tenant->id)
            ->findOrFail($this->editingUserRoleId);

        $this->validate([
            'editStaffName' => ['required', 'string', 'max:140'],
            'editStaffEmail' => ['required', 'email', 'max:140', 'unique:users,email,' . $userRole->user_id],
            'editStaffPhone' => ['nullable', 'string', 'max:30'],
            'editStaffRoleId' => ['required', 'exists:roles,id'],
            'editStaffPassword' => ['nullable', 'string', 'min:6'],
        ]);

        $role = Role::query()->where('tenant_id', $tenant->id)->findOrFail($this->editStaffRoleId);
        if ($userRole->user_id === $ctx->user()?->id && $userRole->role?->name === 'Owner' && $role->name !== 'Owner') {
            $this->errorMessage = 'Anda tidak dapat mengubah role Owner dari akun sendiri.';

            return;
        }

        if ($this->editStaffBranchId) {
            Branch::query()->where('tenant_id', $tenant->id)->findOrFail($this->editStaffBranchId);
        }

        DB::transaction(function () use ($userRole, $role): void {
            $userData = [
                'name' => $this->editStaffName,
                'email' => $this->editStaffEmail,
                'phone' => $this->editStaffPhone ?: null,
            ];
            if (filled($this->editStaffPassword)) {
                $userData['password'] = $this->editStaffPassword;
            }
            $userRole->user->update($userData);

            $userRole->update([
                'role_id' => $role->id,
                'branch_id' => $this->editStaffBranchId ?: null,
            ]);
        });

        $ctx->clearPermissionCache();
        $this->cancelEditStaff();
        session()->flash('status', 'Data staf berhasil diperbarui.');
        $this->dispatch('toast', type: 'success', message: 'Data staf berhasil diperbarui.');
    }

    public function addStaff(TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenant = $ctx->tenant();
        if (! $tenant) {
            return;
        }

        $sub = $tenant->activeSubscription()->with('plan.features')->first();
        $maxUsers = (int) ($sub?->plan?->featureValue('max_users', '100') ?? 100);
        $currentUsers = TenantUser::query()->where('tenant_id', $tenant->id)->where('status', 'active')->count();
        if ($currentUsers >= $maxUsers) {
            $this->errorMessage = "Paket {$sub->plan->name} hanya mendukung maksimal {$maxUsers} pengguna. Upgrade paket di menu Langganan SaaS.";

            return;
        }

        $this->validate([
            'staffName' => ['required', 'string', 'max:140'],
            'staffEmail' => ['required', 'email', 'max:140'],
            'staffRoleId' => ['required', 'exists:roles,id'],
            'staffPassword' => ['required', 'string', 'min:6'],
        ]);

        $role = Role::query()->where('tenant_id', $tenant->id)->findOrFail($this->staffRoleId);
        if ($this->staffBranchId) {
            Branch::query()->where('tenant_id', $tenant->id)->findOrFail($this->staffBranchId);
        }

        DB::transaction(function () use ($tenant, $role): void {
            $user = User::query()->firstOrCreate(
                ['email' => $this->staffEmail],
                [
                    'name' => $this->staffName,
                    'password' => $this->staffPassword,
                    'phone' => $this->staffPhone ?: null,
                    'is_active' => true,
                ]
            );

            TenantUser::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'user_id' => $user->id],
                ['status' => 'active', 'joined_at' => now()]
            );

            UserRole::query()->create([
                'user_id' => $user->id,
                'role_id' => $role->id,
                'tenant_id' => $tenant->id,
                'branch_id' => $this->staffBranchId ?: null,
            ]);
        });

        $this->staffName = '';
        $this->staffEmail = '';
        $this->staffPhone = '';
        session()->flash('status', 'Staf berhasil ditambahkan ke tenant.');
    }

    public function openCreateRoleModal(): void
    {
        $this->errorMessage = null;
        $this->newRoleName = '';
        $this->newRolePermissionIds = [];
        $this->showCreateRoleModal = true;
    }

    public function discardCreateRole(): void
    {
        $this->newRoleName = '';
        $this->newRolePermissionIds = [];
        $this->showCreateRoleModal = false;
        $this->resetValidation(['newRoleName']);
    }

    public function createRole(TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }

        $this->validate([
            'newRoleName' => ['required', 'string', 'max:80'],
        ]);

        $role = Role::query()->firstOrCreate([
            'tenant_id' => $tenantId,
            'name' => trim($this->newRoleName),
        ]);

        if (! empty($this->newRolePermissionIds)) {
            $validIds = Permission::query()->whereIn('id', $this->newRolePermissionIds)->pluck('id')->all();
            $role->permissions()->syncWithoutDetaching($validIds);
        }

        $this->newRoleName = '';
        $this->newRolePermissionIds = [];
        $this->showCreateRoleModal = false;
        session()->flash('status', "Role {$role->name} berhasil dibuat.");
    }

    public function deleteRole(int $roleId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }

        $role = Role::query()->where('tenant_id', $tenantId)->findOrFail($roleId);
        if ($role->name === 'Owner') {
            $this->errorMessage = 'Role Owner tidak dapat dihapus.';

            return;
        }

        if ($role->userRoles()->exists()) {
            $this->errorMessage = "Role {$role->name} masih dipakai oleh staf. Hapus/pindahkan penugasan staf tersebut terlebih dahulu.";

            return;
        }

        $roleName = $role->name;
        $role->delete();
        $ctx->clearPermissionCache();
        session()->flash('status', "Role {$roleName} berhasil dihapus.");
    }

    public function removeStaffRole(int $userRoleId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }

        $userRole = UserRole::query()->with('role')->where('tenant_id', $tenantId)->findOrFail($userRoleId);
        if ($userRole->user_id === $ctx->user()?->id && $userRole->role?->name === 'Owner') {
            $this->errorMessage = 'Anda tidak dapat menghapus role Owner dari akun sendiri.';

            return;
        }

        $userId = $userRole->user_id;
        DB::transaction(function () use ($userRole, $tenantId, $userId): void {
            $userRole->delete();

            $hasOtherRole = UserRole::query()
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->exists();

            if (! $hasOtherRole) {
                TenantUser::query()
                    ->where('tenant_id', $tenantId)
                    ->where('user_id', $userId)
                    ->delete();
            }
        });

        if ($this->editingUserRoleId === $userRoleId) {
            $this->cancelEditStaff();
        }

        $ctx->clearPermissionCache();
        session()->flash('status', 'Staf berhasil dihapus dari tenant.');
        $this->dispatch('toast', type: 'success', message: 'Staf berhasil dihapus dari tenant.');
    }

    public function toggleRolePermission(int $roleId, int $permissionId, TenantContextService $ctx): void
    {
        $this->errorMessage = null;
        $tenantId = $ctx->tenantId();
        if (! $tenantId) {
            return;
        }

        $role = Role::query()->where('tenant_id', $tenantId)->findOrFail($roleId);
        if ($role->name === 'Owner') {
            $this->errorMessage = 'Role Owner selalu memiliki akses penuh untuk tenant.';

            return;
        }

        Permission::query()->findOrFail($permissionId);
        $role->permissions()->toggle($permissionId);
        $ctx->clearPermissionCache();
        session()->flash('status', "Hak akses role {$role->name} berhasil diperbarui.");
    }

    public function saveSettings(TenantContextService $ctx): void
    {
        $tenant = $ctx->tenant();
        $branch = $ctx->branch();
        if (! $tenant) {
            return;
        }

        $this->validate([
            'tenantLogoFile' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'tenantQrisFile' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'branchQrisFile' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
        ]);

        if ($branch) {
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'tax_rate'], ['value' => $this->taxRate]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'allow_negative_stock'], ['value' => $this->allowNegativeStock ? '1' : '0']);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'receipt_footer'], ['value' => $this->receiptFooter]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'wifi_password'], ['value' => $this->wifiPassword]);
            $branch->update(['address' => $this->settingBranchAddress]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'receipt_printer_width'], ['value' => $this->printerWidth]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'qris_merchant_name'], ['value' => $this->branchQrisMerchantName]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'qris_nmid'], ['value' => $this->branchQrisNmid]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'attendance_latitude'], ['value' => trim($this->attendanceLat)]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'attendance_longitude'], ['value' => trim($this->attendanceLng)]);
            BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'attendance_radius_meters'], ['value' => (string) max(0, (int) $this->attendanceRadius)]);

            if ($this->tenantLogoFile) {
                $oldLogoPath = $branch->setting('receipt_logo_path');
                if ($oldLogoPath && Storage::disk('public')->exists($oldLogoPath)) {
                    Storage::disk('public')->delete($oldLogoPath);
                }
                $storedLogoPath = $this->tenantLogoFile->store('logos', 'public');
                BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'receipt_logo_path'], ['value' => $storedLogoPath]);
                $this->tenantLogoFile = null;
            }

            if ($this->branchQrisFile) {
                $oldBranchPath = $branch->setting('qris_image_path');
                if ($oldBranchPath && Storage::disk('public')->exists($oldBranchPath)) {
                    Storage::disk('public')->delete($oldBranchPath);
                }
                $storedBranchPath = $this->branchQrisFile->store('qris', 'public');
                BranchSetting::query()->updateOrCreate(['branch_id' => $branch->id, 'key' => 'qris_image_path'], ['value' => $storedBranchPath]);
                $this->branchQrisFile = null;
            }
        }

        $msg = 'Pengaturan cabang, pajak, stok, dan QRIS berhasil disimpan.';
        session()->flash('status', $msg);
        $this->dispatch('toast', icon: 'success', message: $msg);
    }

    public function removeTenantLogo(TenantContextService $ctx): void
    {
        $branch = $ctx->branch();
        if (! $branch) {
            return;
        }
        $oldLogoPath = $branch->setting('receipt_logo_path');
        if ($oldLogoPath && Storage::disk('public')->exists($oldLogoPath)) {
            Storage::disk('public')->delete($oldLogoPath);
        }
        BranchSetting::query()->where('branch_id', $branch->id)->where('key', 'receipt_logo_path')->delete();
        $this->dispatch('toast', icon: 'success', message: 'Logo struk berhasil dihapus.');
    }

    public function removeTenantQris(TenantContextService $ctx): void
    {
        $tenant = $ctx->tenant();
        if (! $tenant) {
            return;
        }
        $oldPath = $tenant->setting('qris_image_path');
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }
        TenantSetting::query()->where('tenant_id', $tenant->id)->where('key', 'qris_image_path')->delete();
        session()->flash('status', 'QRIS default tenant berhasil dihapus.');
    }

    public function removeBranchQris(TenantContextService $ctx): void
    {
        $branch = $ctx->branch();
        if (! $branch) {
            return;
        }
        $oldPath = $branch->setting('qris_image_path');
        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }
        BranchSetting::query()->where('branch_id', $branch->id)->where('key', 'qris_image_path')->delete();
        session()->flash('status', 'QRIS khusus cabang berhasil dihapus (kembali ke default tenant).');
    }

    public function createShift(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        if (! $tenantId) {
            return;
        }

        $this->validate([
            'shiftName' => ['required', 'string', 'max:100'],
            'shiftStart' => ['required', 'date_format:H:i'],
            'shiftEnd' => ['required', 'date_format:H:i'],
        ]);

        Shift::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'name' => trim($this->shiftName),
            'start_time' => $this->shiftStart.':00',
            'end_time' => $this->shiftEnd.':00',
            'is_active' => true,
        ]);

        $this->shiftName = '';
        $this->dispatch('toast', icon: 'success', message: 'Shift pegawai berhasil ditambahkan.');
    }

    public function toggleShift(int $shiftId, TenantContextService $ctx): void
    {
        $shift = Shift::query()->where('tenant_id', $ctx->tenantId())->findOrFail($shiftId);
        $shift->update(['is_active' => ! $shift->is_active]);
    }

    public function deleteShift(int $shiftId, TenantContextService $ctx): void
    {
        Shift::query()->where('tenant_id', $ctx->tenantId())->where('id', $shiftId)->delete();
        $this->dispatch('toast', icon: 'success', message: 'Shift berhasil dihapus.');
    }

    public function assignSchedule(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        if (! $tenantId) {
            return;
        }

        $this->validate([
            'scheduleUserId' => ['required', 'integer', 'exists:users,id'],
            'scheduleDay' => ['required', 'integer', 'min:1', 'max:7'],
            'scheduleNote' => ['nullable', 'string', 'max:100'],
        ]);

        $shiftId = ($this->scheduleShiftId === 'off' || $this->scheduleShiftId === '') ? null : (int) $this->scheduleShiftId;

        ShiftSchedule::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'shift_id' => $shiftId,
            'user_id' => $this->scheduleUserId,
            'day_of_week' => $this->scheduleDay,
            'note' => trim($this->scheduleNote) ?: null,
        ]);

        $this->scheduleNote = '';
        $this->dispatch('toast', icon: 'success', message: 'Jadwal shift pegawai berhasil ditambahkan.');
    }

    public function removeSchedule(int $scheduleId, TenantContextService $ctx): void
    {
        ShiftSchedule::query()->where('tenant_id', $ctx->tenantId())->where('id', $scheduleId)->delete();
        $this->dispatch('toast', icon: 'success', message: 'Jadwal dihapus.');
    }

    public function createTable(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        if (! $tenantId || ! $branchId) {
            return;
        }

        $this->validate([
            'tableName' => ['required', 'string', 'max:80'],
        ]);

        DiningTable::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'name' => trim($this->tableName),
            'is_active' => true,
        ]);

        $this->tableName = '';
        $this->dispatch('toast', icon: 'success', message: 'Meja berhasil ditambahkan.');
    }

    public function toggleTable(int $tableId, TenantContextService $ctx): void
    {
        $table = DiningTable::query()->where('tenant_id', $ctx->tenantId())->findOrFail($tableId);
        $table->update(['is_active' => ! $table->is_active]);
    }

    public function deleteTable(int $tableId, TenantContextService $ctx): void
    {
        DiningTable::query()->where('tenant_id', $ctx->tenantId())->where('id', $tableId)->delete();
        $this->dispatch('toast', icon: 'success', message: 'Meja berhasil dihapus.');
    }

    public function render(TenantContextService $ctx, QrisService $qrisService)
    {
        $tenant = $ctx->tenant();
        $branch = $ctx->branch();
        $tenantId = $tenant?->id;

        $tenantQrisPath = $tenant?->setting('qris_image_path');
        $branchQrisPath = $branch?->setting('qris_image_path');

        return view('livewire.pages.settings-manager', [
            'tenant' => $tenant,
            'branch' => $branch,
            'tenantQrisUrl' => ($tenantQrisPath && Storage::disk('public')->exists($tenantQrisPath)) ? route('qris.media', ['filename' => basename($tenantQrisPath)]) : null,
            'branchQrisUrl' => ($branchQrisPath && Storage::disk('public')->exists($branchQrisPath)) ? route('qris.media', ['filename' => basename($branchQrisPath)]) : null,
            'effectiveQris' => $qrisService->resolveForBranch($tenant, $branch),
            'branches' => Branch::query()->with('domains')->where('tenant_id', $tenantId)->orderByDesc('is_default')->get(),
            'roles' => Role::query()->with('permissions')->where('tenant_id', $tenantId)->orderBy('id')->get(),
            'allPermissions' => Permission::query()->orderBy('id')->get(),
            'staffRoles' => UserRole::query()->with(['user', 'role', 'branch'])->where('tenant_id', $tenantId)->get(),
            'shifts' => Shift::query()->where('tenant_id', $tenantId)->when($branch?->id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branch->id)->orWhereNull('branch_id')))->orderBy('start_time')->get(),
            'employees' => User::query()->whereHas('userRoles', fn ($q) => $q->where('tenant_id', $tenantId))->orderBy('name')->get(),
            'shiftSchedules' => ShiftSchedule::query()->with('user')->where('tenant_id', $tenantId)->when($branch?->id, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branch->id)->orWhereNull('branch_id')))->get(),
            'diningTables' => DiningTable::query()->where('tenant_id', $tenantId)->when($branch?->id, fn ($q) => $q->where('branch_id', $branch->id))->orderBy('name')->get(),
        ]);
    }
}
