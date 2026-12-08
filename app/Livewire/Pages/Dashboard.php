<?php

namespace App\Livewire\Pages;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Services\TenantContextService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Dashboard — Raya POS')]
class Dashboard extends Component
{
    public ?string $dateFrom = null;

    public ?string $dateTo = null;

    public function mount(): void
    {
        $this->dateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function resetDates(): void
    {
        $this->dateFrom = null;
        $this->dateTo = null;
    }

    public function render(TenantContextService $ctx)
    {
        $tenant = $ctx->tenant();
        $branch = $ctx->branch();

        $todayOrdersQuery = Order::query()
            ->where('tenant_id', $tenant?->id)
            ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('ordered_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('ordered_at', '<=', $this->dateTo))
            ->where('status', 'completed');

        $totalRevenue = (float) (clone $todayOrdersQuery)->sum('total');
        $orderCount = (clone $todayOrdersQuery)->count();

        $totalCogs = (float) OrderItem::query()
            ->whereHas('order', function ($q) use ($tenant, $branch): void {
                $q->where('tenant_id', $tenant?->id)
                    ->when($branch, fn ($b) => $b->where('branch_id', $branch->id))
                    ->when($this->dateFrom, fn ($b) => $b->whereDate('ordered_at', '>=', $this->dateFrom))
                    ->when($this->dateTo, fn ($b) => $b->whereDate('ordered_at', '<=', $this->dateTo))
                    ->where('status', 'completed');
            })
            ->sum('total_cost');

        $grossProfit = $totalRevenue - $totalCogs;

        $stocks = Stock::query()
            ->with('ingredient')
            ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->get();

        $inventoryValue = (float) $stocks->sum(fn (Stock $s): float => (float) $s->quantity * (float) $s->average_cost);
        $lowStocks = $stocks->filter(fn (Stock $s): bool => $s->isLow())->values();

        $recentOrders = Order::query()
            ->with(['customer', 'payments'])
            ->where('tenant_id', $tenant?->id)
            ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->latest('ordered_at')
            ->limit(6)
            ->get();

        $topProducts = OrderItem::query()
            ->select('product_name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(subtotal) as total_sales'))
            ->whereHas('order', function ($q) use ($tenant, $branch): void {
                $q->where('tenant_id', $tenant?->id)
                    ->when($branch, fn ($b) => $b->where('branch_id', $branch->id))
                    ->where('status', 'completed');
            })
            ->groupBy('product_name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $recentMovements = StockMovement::query()
            ->with('ingredient')
            ->when($branch, fn ($q) => $q->where('branch_id', $branch->id))
            ->latest('id')
            ->limit(6)
            ->get();

        return view('livewire.pages.dashboard', [
            'tenant' => $tenant,
            'branch' => $branch,
            'totalRevenue' => $totalRevenue,
            'orderCount' => $orderCount,
            'totalCogs' => $totalCogs,
            'grossProfit' => $grossProfit,
            'inventoryValue' => $inventoryValue,
            'lowStocks' => $lowStocks,
            'recentOrders' => $recentOrders,
            'topProducts' => $topProducts,
            'recentMovements' => $recentMovements,
        ]);
    }
}
