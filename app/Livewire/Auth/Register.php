<?php

namespace App\Livewire\Auth;

use App\Models\Plan;
use App\Services\DomainContextService;
use App\Services\TenantContextService;
use App\Services\TenantOnboardingService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Daftar Tenant Baru — SajiPOS')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $business_name = '';

    public string $branch_name = 'Cabang Utama';

    public string $branch_code = 'CAB01';

    public ?int $plan_id = null;

    public function mount(DomainContextService $domainContext): void
    {
        if ($domainContext->isDomainLocked()) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        $requestedPlan = request()->integer('plan');
        if ($requestedPlan && Plan::query()->where('id', $requestedPlan)->where('is_active', true)->exists()) {
            $this->plan_id = $requestedPlan;
        } else {
            $this->plan_id = Plan::query()->where('is_active', true)->orderBy('price')->value('id');
        }
    }

    public function register(TenantOnboardingService $onboarding): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'business_name' => ['required', 'string', 'max:255'],
            'branch_name' => ['required', 'string', 'max:255'],
            'branch_code' => ['required', 'string', 'max:20'],
            'plan_id' => ['nullable', 'exists:plans,id'],
        ]);

        $result = $onboarding->registerTenantOwner(
            ownerName: $validated['name'],
            email: $validated['email'],
            password: $validated['password'],
            phone: $validated['phone'] ?: null,
            businessName: $validated['business_name'],
            branchName: $validated['branch_name'],
            branchCode: $validated['branch_code'],
            planId: $validated['plan_id'],
        );

        Auth::login($result['user']);
        session()->regenerate();
        session([
            TenantContextService::SESSION_TENANT_ID => $result['tenant']->id,
            TenantContextService::SESSION_BRANCH_ID => $result['branch']->id,
        ]);

        session()->flash('status', 'Selamat datang! Bisnis '.$result['tenant']->name.' berhasil dibuat dengan masa trial 14 hari.');
        $this->redirect(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.register', [
            'plans' => Plan::query()->where('is_active', true)->orderBy('price')->get(),
        ]);
    }
}
