<?php

namespace App\Livewire\Pages;

use App\Exports\BusinessReportExport;
use App\Models\Account;
use App\Models\FinancialTransactionItem;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Stock;
use App\Services\SubscriptionGuardService;
use App\Services\TenantContextService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;

#[Layout('layouts::app')]
#[Title('Laporan Bisnis & Keuangan — Raya POS')]
class ReportsCenter extends Component
{
    #[Url]
    public string $tab = 'pnl';

    public string $selectedMonth = '';

    public function mount(): void
    {
        $this->selectedMonth = now()->format('Y-m');
    }

    public function exportExcel(TenantContextService $ctx)
    {
        $tenantId = $ctx->tenantId();
        $branchId = $ctx->branchId();
        $accounts = Account::query()->where('tenant_id', $tenantId)->orderBy('code')->get();

        $monthStart = ($this->selectedMonth && $this->selectedMonth !== 'all')
            ? \Carbon\Carbon::createFromFormat('Y-m', $this->selectedMonth)->startOfMonth()
            : null;
        $monthEnd = $monthStart?->copy()->endOfMonth();

        $sumsByAccount = FinancialTransactionItem::query()
            ->select('account_id', DB::raw('COALESCE(SUM(debit),0) as d'), DB::raw('COALESCE(SUM(credit),0) as c'))
            ->whereIn('account_id', $accounts->pluck('id'))
            ->whereHas('financialTransaction', function ($q) use ($branchId, $monthStart, $monthEnd): void {
                $q->where('status', 'posted');
                if ($branchId) {
                    $q->where(function ($b) use ($branchId): void {
                        $b->where('branch_id', $branchId)->orWhereNull('branch_id');
                    });
                }
                if ($monthStart && $monthEnd) {
                    $q->whereBetween('transaction_date', [$monthStart, $monthEnd]);
                }
            })
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $rows = [];
        $totalRev = 0;
        $totalExp = 0;

        foreach ($accounts as $acc) {
            $d = (float) ($sumsByAccount->get($acc->id)?->d ?? 0);
            $c = (float) ($sumsByAccount->get($acc->id)?->c ?? 0);
            $bal = in_array($acc->account_type, ['asset', 'expense'], true) ? ($d - $c) : ($c - $d);

            if ($acc->account_type === 'revenue') {
                $totalRev += $bal;
                $rows[] = ['Pendapatan', $acc->code, $acc->name, $bal];
            } elseif ($acc->account_type === 'expense') {
                $totalExp += $bal;
                $rows[] = ['HPP & Beban', $acc->code, $acc->name, $bal];
            } elseif ($acc->account_type === 'asset' && in_array($acc->code, ['1001', '1002'], true)) {
                $rows[] = ['Kas & Bank', $acc->code, $acc->name, $bal];
            }
        }

        $rows[] = ['Ringkasan', '-', 'Laba / (Rugi) Bersih', $totalRev - $totalExp];

        $period = $this->selectedMonth ?: 'semua';

        return Excel::download(
            new BusinessReportExport($rows, "Laporan {$period}"),
            "Laporan-Bisnis-{$period}.xlsx"
        );
    }

    public function render(TenantContextService $ctx, SubscriptionGuardService $subscriptionGuard)
    {
        $tenant = $ctx->tenant();
        $tenantId = $tenant?->id;
        $branchId = $ctx->branchId();
        $hasFullAccounting = $subscriptionGuard->hasFullAccounting($tenant);

        // 1. Account balances for P&L, Balance Sheet, Cash Flow (single grouped query)
        $accounts = Account::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('code')
            ->get();

        $monthStart = ($this->selectedMonth && $this->selectedMonth !== 'all')
            ? \Carbon\Carbon::createFromFormat('Y-m', $this->selectedMonth)->startOfMonth()
            : null;
        $monthEnd = $monthStart?->copy()->endOfMonth();

        $sumsByAccount = FinancialTransactionItem::query()
            ->select('account_id', DB::raw('COALESCE(SUM(debit),0) as d'), DB::raw('COALESCE(SUM(credit),0) as c'))
            ->whereIn('account_id', $accounts->pluck('id'))
            ->whereHas('financialTransaction', function ($q) use ($branchId, $monthStart, $monthEnd): void {
                $q->where('status', 'posted');
                if ($branchId) {
                    $q->where(function ($b) use ($branchId): void {
                        $b->where('branch_id', $branchId)->orWhereNull('branch_id');
                    });
                }
                if ($monthStart && $monthEnd) {
                    $q->whereBetween('transaction_date', [$monthStart->toDateString(), $monthEnd->toDateString()]);
                }
            })
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $accountBalances = $accounts->map(function (Account $acc) use ($sumsByAccount): array {
            $sums = $sumsByAccount->get($acc->id);
            $debit = (float) ($sums->d ?? 0);
            $credit = (float) ($sums->c ?? 0);
            $normalBalance = in_array($acc->account_type, ['asset', 'expense'], true)
                ? ($debit - $credit)
                : ($credit - $debit);

            return [
                'code' => $acc->code,
                'name' => $acc->name,
                'type' => $acc->account_type,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $normalBalance,
            ];
        });

        $revenues = $accountBalances->where('type', 'revenue')->values();
        $expenses = $accountBalances->where('type', 'expense')->values();
        $assets = $accountBalances->where('type', 'asset')->values();
        $liabilities = $accountBalances->where('type', 'liability')->values();
        $equities = $accountBalances->where('type', 'equity')->values();

        $totalRevenue = (float) $revenues->sum('balance');
        $totalExpense = (float) $expenses->sum('balance');
        $netProfit = $totalRevenue - $totalExpense;

        // 2. Sales & Payment Method Breakdown
        $paymentsByMethod = Payment::query()
            ->select('payment_method', DB::raw('COUNT(*) as tx_count'), DB::raw('SUM(amount) as total_amount'))
            ->where('status', 'paid')
            ->whereHas('order', fn ($q) => $q->where('tenant_id', $tenantId)->when($branchId, fn ($b) => $b->where('branch_id', $branchId))->where('status', 'completed'))
            ->groupBy('payment_method')
            ->get();

        // 3. HPP & Margin per Product
        $productMargins = OrderItem::query()
            ->select(
                'product_name',
                DB::raw('SUM(quantity) as qty'),
                DB::raw('SUM(subtotal) as sales'),
                DB::raw('SUM(total_cost) as cogs')
            )
            ->whereHas('order', fn ($q) => $q->where('tenant_id', $tenantId)->when($branchId, fn ($b) => $b->where('branch_id', $branchId))->where('status', 'completed'))
            ->groupBy('product_name')
            ->orderByDesc('sales')
            ->get();

        // 4. Purchases & Stocks
        $purchases = PurchaseOrder::query()
            ->with(['supplier', 'items'])
            ->where('tenant_id', $tenantId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->latest('id')
            ->get();

        $stocks = Stock::query()->with('ingredient')->where('branch_id', $branchId)->get();

        return view('livewire.pages.reports-center', [
            'branch' => $ctx->branch(),
            'revenues' => $revenues,
            'expenses' => $expenses,
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equities' => $equities,
            'totalRevenue' => $totalRevenue,
            'totalExpense' => $totalExpense,
            'netProfit' => $netProfit,
            'cashAccounts' => $accountBalances->whereIn('code', ['1001', '1002'])->values(),
            'paymentsByMethod' => $paymentsByMethod,
            'productMargins' => $productMargins,
            'purchases' => $purchases,
            'stocks' => $stocks,
            'hasFullAccounting' => $hasFullAccounting,
            'orderCount' => Order::query()->where('tenant_id', $tenantId)->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->where('status', 'completed')->count(),
        ]);
    }
}
