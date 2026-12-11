<?php

namespace App\Livewire\Pages;

use App\Models\Payroll;
use App\Models\User;
use App\Services\TenantContextService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Gaji & Kasbon Pegawai — Raya POS')]
class PayrollManager extends Component
{
    public string $filterMonth = '';

    public string $filterYear = '';

    public ?int $userId = null;

    public float|string $baseSalary = 0;

    public float|string $bonus = 0;

    public float|string $kasbonDeduction = 0;

    public float|string $otherDeduction = 0;

    public string $notes = '';

    public function mount(): void
    {
        $this->filterMonth = now()->format('m');
        $this->filterYear = now()->format('Y');
    }

    public function createPayroll(TenantContextService $ctx): void
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        if (! $tenantId) {
            return;
        }

        $this->validate([
            'userId' => ['required', 'integer', 'exists:users,id'],
            'baseSalary' => ['required', 'numeric', 'min:0'],
            'bonus' => ['nullable', 'numeric', 'min:0'],
            'kasbonDeduction' => ['nullable', 'numeric', 'min:0'],
            'otherDeduction' => ['nullable', 'numeric', 'min:0'],
        ]);

        $periodMonth = ($this->filterYear !== '' ? $this->filterYear : now()->format('Y'))
            .'-'.($this->filterMonth !== '' ? $this->filterMonth : now()->format('m'));

        $base = (float) $this->baseSalary;
        $bonus = (float) ($this->bonus ?: 0);
        $kasbon = (float) ($this->kasbonDeduction ?: 0);
        $other = (float) ($this->otherDeduction ?: 0);
        $net = max(0, $base + $bonus - $kasbon - $other);

        Payroll::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $this->userId,
            'period_month' => $periodMonth,
            'base_salary' => $base,
            'bonus' => $bonus,
            'kasbon_deduction' => $kasbon,
            'other_deduction' => $other,
            'net_salary' => $net,
            'status' => 'draft',
            'notes' => trim($this->notes) ?: null,
        ]);

        $this->reset(['userId', 'baseSalary', 'bonus', 'kasbonDeduction', 'otherDeduction', 'notes']);
        $this->dispatch('toast', icon: 'success', message: 'Slip gaji pegawai berhasil disimpan.');
    }

    public function markPaid(int $payrollId, TenantContextService $ctx): void
    {
        $payroll = Payroll::query()->where('tenant_id', $ctx->tenantId())->findOrFail($payrollId);
        $payroll->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);
        $this->dispatch('toast', icon: 'success', message: 'Gaji berhasil ditandai sudah dibayar.');
    }

    public function deletePayroll(int $payrollId, TenantContextService $ctx): void
    {
        Payroll::query()
            ->where('tenant_id', $ctx->tenantId())
            ->where('id', $payrollId)
            ->where('status', 'draft')
            ->delete();
        $this->dispatch('toast', icon: 'success', message: 'Draft slip gaji dihapus.');
    }

    public function render(TenantContextService $ctx)
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();

        $employees = User::query()
            ->whereHas('userRoles', fn ($q) => $q->where('tenant_id', $tenantId))
            ->orderBy('name')
            ->get();

        $payrolls = Payroll::query()
            ->with(['user', 'branch'])
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where(fn ($sub) => $sub->where('branch_id', $branchId)->orWhereNull('branch_id')))
            ->when($this->filterYear !== '' && $this->filterMonth !== '', fn ($q) => $q->where('period_month', "{$this->filterYear}-{$this->filterMonth}"))
            ->when($this->filterYear !== '' && $this->filterMonth === '', fn ($q) => $q->where('period_month', 'like', "{$this->filterYear}-%"))
            ->when($this->filterYear === '' && $this->filterMonth !== '', fn ($q) => $q->where('period_month', 'like', "%-{$this->filterMonth}"))
            ->latest()
            ->get();

        return view('livewire.pages.payroll-manager', [
            'employees' => $employees,
            'payrolls' => $payrolls,
            'totalNet' => $payrolls->sum('net_salary'),
        ]);
    }
}
