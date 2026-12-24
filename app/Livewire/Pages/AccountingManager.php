<?php

namespace App\Livewire\Pages;

use App\Models\Account;
use App\Models\FinancialTransaction;
use App\Services\AccountingService;
use App\Services\SubscriptionGuardService;
use App\Services\TenantContextService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts::app')]
#[Title('Akuntansi & Jurnal — Raya POS')]
class AccountingManager extends Component
{
    use \App\Livewire\Concerns\FlashesErrorToast;

    #[Url]
    public string $tab = 'journals';

    // Quick Expense / Balanced Journal
    public string $journalType = 'expense';

    public string $journalDate = '';

    public string $journalDescription = '';

    public ?int $debitAccountId = null;

    public ?int $creditAccountId = null;

    public float|string|null $journalAmount = 0;

    // New Account
    public string $accCode = '';

    public string $accName = '';

    public string $accType = 'expense';

    public ?int $editAccId = null;

    public string $editAccCode = '';

    public string $editAccName = '';

    public string $editAccType = 'expense';

    public ?string $errorMessage = null;

    public function mount(): void
    {
        $this->journalDate = now()->toDateString();
    }

    public function postQuickJournal(TenantContextService $ctx, AccountingService $accounting, SubscriptionGuardService $subscriptionGuard): void
    {
        $this->errorMessage = null;
        $tenant = $ctx->tenant();
        $tenantId = $tenant?->id;
        if (! $tenantId) {
            return;
        }

        if (! $subscriptionGuard->hasFullAccounting($tenant)) {
            $this->errorMessage = 'Modul Akuntansi & Jurnal Penuh hanya tersedia pada paket Growth atau Enterprise.';

            return;
        }

        $this->validate([
            'journalDate' => ['required', 'date'],
            'journalDescription' => ['required', 'string', 'max:255'],
            'debitAccountId' => ['required', 'exists:accounts,id'],
            'creditAccountId' => ['required', 'exists:accounts,id', 'different:debitAccountId'],
            'journalAmount' => ['required', 'numeric', 'gt:0'],
        ], [
            'creditAccountId.different' => 'Akun Kredit tidak boleh sama dengan Akun Debit.',
            'journalDate.required' => 'Tanggal wajib diisi.',
            'journalAmount.gt' => 'Nominal harus lebih dari 0.',
        ]);

        try {
            $accounting->postJournal(
                tenantId: $tenantId,
                branchId: $ctx->branchId(),
                createdBy: $ctx->user()?->id,
                transactionType: $this->journalType,
                transactionDate: $this->journalDate,
                description: $this->journalDescription,
                lines: [
                    ['account_id' => (int) $this->debitAccountId, 'debit' => $this->journalAmount, 'credit' => 0],
                    ['account_id' => (int) $this->creditAccountId, 'debit' => 0, 'credit' => $this->journalAmount],
                ],
            );

            $this->journalDescription = '';
            $this->journalAmount = 0;
            session()->flash('status', 'Jurnal seimbang berhasil diposting (immutable).');
            $this->dispatch('toast', icon: 'success', message: 'Jurnal seimbang berhasil diposting.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function reverse(int $transactionId, TenantContextService $ctx, AccountingService $accounting, SubscriptionGuardService $subscriptionGuard): void
    {
        $this->errorMessage = null;
        if (! $subscriptionGuard->hasFullAccounting($ctx->tenant())) {
            $this->errorMessage = 'Fitur jurnal pembalik memerlukan paket Growth atau Enterprise.';

            return;
        }
        try {
            $tx = FinancialTransaction::query()->where('tenant_id', $ctx->tenantId())->findOrFail($transactionId);
            $accounting->reverseJournal($tx, $ctx->user()?->id);
            session()->flash('status', 'Jurnal pembalik untuk '.$tx->transaction_number.' berhasil dibuat.');
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function createAccount(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard): void
    {
        $tenant = $ctx->tenant();
        $tenantId = $tenant?->id;
        if (! $tenantId) {
            return;
        }
        if (! $subscriptionGuard->hasFullAccounting($tenant)) {
            $this->errorMessage = 'Pengelolaan Bagan Akun (COA) memerlukan paket Growth atau Enterprise.';

            return;
        }
        $this->validate([
            'accCode' => ['required', 'string', 'max:30'],
            'accName' => ['required', 'string', 'max:140'],
            'accType' => ['required', 'in:asset,liability,equity,revenue,expense'],
        ]);

        Account::query()->create([
            'tenant_id' => $tenantId,
            'code' => $this->accCode,
            'name' => $this->accName,
            'account_type' => $this->accType,
            'is_active' => true,
        ]);

        $this->accCode = '';
        $this->accName = '';
        session()->flash('status', 'Akun baru berhasil ditambahkan ke Bagan Akun.');
    }

    public function startEditAccount(int $accountId, TenantContextService $ctx): void
    {
        $account = Account::query()->where('tenant_id', $ctx->tenantId())->findOrFail($accountId);
        $this->editAccId = $account->id;
        $this->editAccCode = $account->code;
        $this->editAccName = $account->name;
        $this->editAccType = $account->account_type;
    }

    public function updateAccount(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard): void
    {
        if (! $subscriptionGuard->hasFullAccounting($ctx->tenant()) || ! $this->editAccId) {
            return;
        }

        $this->validate([
            'editAccCode' => ['required', 'string', 'max:30'],
            'editAccName' => ['required', 'string', 'max:140'],
            'editAccType' => ['required', 'in:asset,liability,equity,revenue,expense'],
        ]);

        $account = Account::query()->where('tenant_id', $ctx->tenantId())->findOrFail($this->editAccId);
        $account->update([
            'code' => $this->editAccCode,
            'name' => $this->editAccName,
            'account_type' => $this->editAccType,
        ]);

        $this->editAccId = null;
        $this->dispatch('toast', icon: 'success', message: 'Akun berhasil diperbarui.');
    }

    public function cancelEditAccount(): void
    {
        $this->editAccId = null;
    }

    public function deleteAccount(int $accountId, TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard): void
    {
        if (! $subscriptionGuard->hasFullAccounting($ctx->tenant())) {
            return;
        }

        $account = Account::query()->where('tenant_id', $ctx->tenantId())->findOrFail($accountId);

        $systemCodes = ['1001', '1002', '1101', '2001', '3001', '4001', '5001', '5101', '5102', '5103', '5104'];
        if (in_array($account->code, $systemCodes, true)) {
            $this->dispatch('toast', icon: 'error', message: 'Akun bawaan sistem tidak boleh dihapus.');

            return;
        }

        if ($account->items()->exists()) {
            $this->dispatch('toast', icon: 'error', message: 'Akun tidak bisa dihapus karena sudah memiliki transaksi jurnal.');

            return;
        }

        $account->delete();
        $this->dispatch('toast', icon: 'success', message: 'Akun berhasil dihapus.');
    }

    public function render(TenantContextService $ctx, AccountingService $accounting, SubscriptionGuardService $subscriptionGuard)
    {
        $tenant = $ctx->tenant();
        $tenantId = $tenant?->id;
        $hasFullAccounting = $subscriptionGuard->hasFullAccounting($tenant);
        if ($tenantId) {
            $accounting->ensureDefaultAccounts($tenantId);
        }

        $accounts = Account::query()
            ->withSum('items as total_debit', 'debit')
            ->withSum('items as total_credit', 'credit')
            ->where('tenant_id', $tenantId)
            ->orderBy('code')
            ->get();

        $transactions = FinancialTransaction::query()
            ->with(['items.account', 'branch', 'creator'])
            ->where('tenant_id', $tenantId)
            ->latest('id')
            ->limit(35)
            ->get();

        return view('livewire.pages.accounting-manager', [
            'accounts' => $accounts,
            'transactions' => $transactions,
            'hasFullAccounting' => $hasFullAccounting,
        ]);
    }
}
