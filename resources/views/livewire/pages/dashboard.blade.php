@php $ctx = app(\App\Services\TenantContextService::class); @endphp
<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900">
                {{ $tenant?->name ?? 'Bisnis' }} — {{ $branch?->name ?? 'Semua Cabang' }}
            </h2>
            <p class="mt-0.5 text-sm text-slate-500">Ringkasan penjualan kasir, laba kotor HPP, dan stok bahan baku.</p>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:flex-wrap lg:flex-nowrap shrink-0 gap-2">
            @if ($ctx->hasPermission('pos.access'))
                <a href="{{ route('pos') }}" wire:navigate
                    class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl bg-blue-700 px-3.5 py-2 text-xs sm:text-sm font-bold text-white shadow-sm hover:bg-blue-800 transition">
                    <span>Buka Kasir POS</span>
                </a>
            @endif
            @if ($tenant && $branch)
                <a href="{{ route('storefront.branch', ['tenantSlug' => $tenant->slug, 'branchCode' => $branch->code]) }}"
                    target="_blank"
                    class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-blue-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-blue-700 hover:bg-blue-50 transition">
                    <span>Storefront Cabang</span>
                </a>
            @endif
            @if ($ctx->hasPermission('purchase.manage'))
                <a href="{{ route('purchases') }}" wire:navigate
                    class="inline-flex items-center justify-center gap-2 whitespace-nowrap rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 transition">
                    <span>Buat Purchase Order</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Date Filter Bar -->
    <div
        class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3">
        <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Filter Tanggal</span>
        <div class="flex flex-wrap items-center gap-2">
            <input type="date" wire:model.live="dateFrom"
                class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
            <span class="text-xs text-slate-400">s/d</span>
            <input type="date" wire:model.live="dateTo"
                class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
            @if ($dateFrom || $dateTo)
                <button type="button" wire:click="resetDates"
                    class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Semua</button>
            @endif
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Penjualan</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-slate-900">Rp {{ number_format($totalRevenue, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs font-medium text-emerald-600">{{ $orderCount }} transaksi selesai</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Laba Kotor</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-50 text-emerald-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-emerald-700">Rp {{ number_format($grossProfit, 0, ',', '.') }}
            </div>
            <div class="mt-1 text-xs text-slate-500">HPP terpakai: Rp {{ number_format($totalCogs, 0, ',', '.') }}</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nilai Persediaan</span>
                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </span>
            </div>
            <div class="mt-3 text-2xl font-extrabold text-slate-900">Rp
                {{ number_format($inventoryValue, 0, ',', '.') }}</div>
            <div class="mt-1 text-xs text-slate-500">Moving Average cabang</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Stok Minimum</span>
                <span
                    class="flex h-8 w-8 items-center justify-center rounded-lg {{ $lowStocks->isNotEmpty() ? 'bg-rose-50 text-rose-600' : 'bg-slate-100 text-slate-600' }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </span>
            </div>
            <div
                class="mt-3 text-2xl font-extrabold {{ $lowStocks->isNotEmpty() ? 'text-rose-600' : 'text-slate-900' }}">
                {{ $lowStocks->count() }} Bahan</div>
            <div class="mt-1 text-xs text-slate-500">
                {{ $lowStocks->isNotEmpty() ? 'Perlu restock atau transfer' : 'Semua bahan baku aman' }}</div>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Recent Orders -->
        <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900">Transaksi Penjualan Terbaru</h3>
                @if ($ctx->hasAnyPermission(['pos.access', 'reports.view']))
                    <a href="{{ route('orders') }}" wire:navigate
                        class="text-xs font-semibold text-blue-700 hover:underline">Lihat Semua</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-100 text-xs uppercase text-slate-400">
                            <th class="pb-2.5 font-semibold">No. Order</th>
                            <th class="pb-2.5 font-semibold">Pelanggan</th>
                            <th class="pb-2.5 font-semibold">Tipe</th>
                            <th class="pb-2.5 font-semibold text-right">Total</th>
                            <th class="pb-2.5 font-semibold text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentOrders as $order)
                            <tr class="hover:bg-slate-50/80">
                                <td class="py-3 font-semibold text-slate-900">{{ $order->order_number }}</td>
                                <td class="py-3 text-slate-600">{{ $order->customer?->name ?? 'Walk-in Guest' }}</td>
                                <td class="py-3"><span
                                        class="rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ str_replace('_', ' ', ucfirst($order->order_type)) }}</span>
                                </td>
                                <td class="py-3 text-right font-bold text-slate-900">Rp
                                    {{ number_format($order->total, 0, ',', '.') }}</td>
                                <td class="py-3 text-right">
                                    <span
                                        class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700">{{ ucfirst($order->status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-sm text-slate-400">Belum ada transaksi
                                    di cabang ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Top Menu & Low Stock -->
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Menu Terlaris</h3>
                <div class="space-y-2.5">
                    @forelse($topProducts as $item)
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                            <div class="min-w-0">
                                <div class="truncate text-sm font-semibold text-slate-800">{{ $item->product_name }}
                                </div>
                                <div class="text-xs text-slate-500">{{ $item->total_qty }} porsi terjual</div>
                            </div>
                            <div class="text-sm font-bold text-blue-700">Rp
                                {{ number_format($item->total_sales, 0, ',', '.') }}</div>
                        </div>
                    @empty
                        <div class="text-sm text-slate-400">Belum ada data penjualan.</div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="mb-3 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Stok Minimum Cabang</h3>
                    @if ($ctx->hasPermission('inventory.manage'))
                        <a href="{{ route('inventory') }}" wire:navigate
                            class="text-xs font-semibold text-blue-700 hover:underline">Kelola</a>
                    @endif
                </div>
                <div class="space-y-2">
                    @forelse($lowStocks as $stock)
                        <div
                            class="flex items-center justify-between rounded-xl border border-rose-200 bg-rose-50/70 px-3 py-2 text-xs">
                            <div>
                                <div class="font-bold text-rose-900">{{ $stock->ingredient->name }}</div>
                                <div class="text-rose-700">Min: {{ number_format($stock->minimum_stock, 0) }}
                                    {{ $stock->ingredient->unit }}</div>
                            </div>
                            <div class="font-extrabold text-rose-700">{{ number_format($stock->quantity, 1) }}
                                {{ $stock->ingredient->unit }}</div>
                        </div>
                    @empty
                        <div class="rounded-xl bg-emerald-50 px-3 py-3 text-xs font-medium text-emerald-700">
                            Seluruh bahan baku berada di atas batas minimum stok.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
