<?php

namespace App\Livewire\Components;

use App\Services\DomainContextService;
use App\Services\TenantContextService;
use Livewire\Component;

class TenantBranchSwitcher extends Component
{
    public int|string $selectedTenantId = '';

    public int|string $selectedBranchId = '';

    public function mount(TenantContextService $ctx): void
    {
        $this->selectedTenantId = $ctx->tenantId() ?? '';
        $this->selectedBranchId = $ctx->branchId() ?? '';
    }

    public function updatedSelectedTenantId(TenantContextService $ctx): void
    {
        if ($this->selectedTenantId && $ctx->switchTenant((int) $this->selectedTenantId)) {
            $this->selectedBranchId = $ctx->branchId() ?? '';
            $this->redirect(request()->header('Referer', route('dashboard')), navigate: true);
        }
    }

    public function updatedSelectedBranchId(TenantContextService $ctx): void
    {
        if ($this->selectedBranchId && $ctx->switchBranch((int) $this->selectedBranchId)) {
            $this->redirect(request()->header('Referer', route('dashboard')), navigate: true);
        }
    }

    public function render(TenantContextService $ctx, DomainContextService $domainContext)
    {
        $user = $ctx->user();
        $tenants = $user ? $user->tenants()->wherePivot('status', 'active')->orderBy('tenants.name')->get() : collect();
        $branches = $ctx->accessibleBranches();

        return view('livewire.components.tenant-branch-switcher', [
            'tenants' => $tenants,
            'branches' => $branches,
            'isDomainLocked' => $domainContext->isDomainLocked(),
            'lockedDomain' => $domainContext->domain(),
            'activeTenant' => $ctx->tenant(),
            'activeBranch' => $ctx->branch(),
        ]);
    }
}
