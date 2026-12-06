<?php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Models\UserRole;
use App\Services\DomainContextService;
use App\Services\TenantContextService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Masuk — SajiPOS')]
class Login extends Component
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    public function login(DomainContextService $domainContext): void
    {
        $credentials = $this->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password'], 'is_active' => true], $this->remember)) {
            $this->addError('email', 'Email atau kata sandi salah, atau akun tidak aktif.');

            return;
        }

        /** @var User $user */
        $user = Auth::user();
        $accessCheck = $domainContext->userCanAccessCurrentDomain($user);

        if (! $accessCheck['allowed']) {
            Auth::logout();
            session()->invalidate();
            session()->regenerateToken();
            $this->addError('email', $accessCheck['reason'] ?? 'Akun tidak diizinkan login di domain ini.');

            return;
        }

        session()->regenerate();
        session()->forget([TenantContextService::SESSION_TENANT_ID, TenantContextService::SESSION_BRANCH_ID]);
        $ctx = app(TenantContextService::class);
        $ctx->branch();

        if (! $domainContext->isDomainLocked() && $user->is_platform_admin && ! $ctx->tenant()) {
            $this->redirectIntended(route('saas.admin'), navigate: true);

            return;
        }

        $this->redirectIntended(route('dashboard'), navigate: true);
    }

    public function loginDemo(string $email, DomainContextService $domainContext): void
    {
        $this->email = $email;
        $this->password = 'password';
        $this->login($domainContext);
    }

    public function render(DomainContextService $domainContext)
    {
        $domainTenant = $domainContext->tenant();
        $domainBranch = $domainContext->branch();

        $domainUsers = collect();
        if ($domainTenant) {
            $domainUsers = User::query()
                ->whereHas('tenants', fn ($q) => $q->where('tenants.id', $domainTenant->id)->where('tenant_users.status', 'active'))
                ->where('is_active', true)
                ->get()
                ->filter(fn (User $u): bool => $domainContext->userCanAccessCurrentDomain($u)['allowed'])
                ->map(function (User $u) use ($domainTenant): array {
                    $role = UserRole::query()->with('role')->where('user_id', $u->id)->where('tenant_id', $domainTenant->id)->first();

                    return [
                        'name' => $u->name,
                        'email' => $u->email,
                        'role' => $role?->role?->name ?? 'Staf',
                    ];
                })
                ->values();
        }

        return view('livewire.auth.login', [
            'isDomainLocked' => $domainContext->isDomainLocked(),
            'domainHost' => $domainContext->host(),
            'domainTenant' => $domainTenant,
            'domainBranch' => $domainBranch,
            'domainUsers' => $domainUsers,
        ]);
    }
}
