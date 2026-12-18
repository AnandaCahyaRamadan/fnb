<div class="space-y-5">
    @include('components.bluetooth-printer-script')
    @if($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $errorMessage }}</div>
    @endif

    @if($pendingCount > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold text-amber-900">
            <div class="flex items-center gap-2">
                <span class="flex h-6 w-6 items-center justify-center rounded-full bg-amber-600 text-[11px] font-extrabold text-white">{{ $pendingCount }}</span>
                <span>Ada <strong>{{ $pendingCount }}</strong> pesanan storefront menunggu validasi pembayaran di kasir.</span>
            </div>
            <button type="button" wire:click="$set('statusFilter', 'pending_payment')" class="rounded-xl bg-amber-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-amber-700">
                Tampilkan Antrean Validasi
            </button>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base font-bold text-slate-900">Riwayat &amp; Validasi Order</h3>
            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="statusFilter" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                    <option value="">Semua Status</option>
                    <option value="pending_payment">Pending Payment (Validasi Kasir)</option>
                    <option value="paid">Paid (Diproses)</option>
                    <option value="completed">Completed (Selesai)</option>
                    <option value="cancelled">Cancelled</option>
                </select>
                @if($canManagePos)
                    <a href="{{ route('pos') }}" wire:navigate class="rounded-xl bg-blue-700 px-4 py-1.5 text-xs font-bold text-white hover:bg-blue-800">+ Order Baru</a>
                @endif
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 font-semibold">No. Order</th>
                        <th class="px-4 py-3 font-semibold">Waktu</th>
                        <th class="px-4 py-3 font-semibold">Pelanggan</th>
                        <th class="px-4 py-3 font-semibold">Kasir</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 font-semibold text-right">Total</th>
                        <th class="px-4 py-3 font-semibold text-right">Aksi Validasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($orders as $order)
                        @php
                            $statusBadge = match($order->status) {
                                'pending_payment' => 'bg-amber-100 text-amber-800',
                                'paid' => 'bg-sky-100 text-sky-800',
                                'completed' => 'bg-emerald-100 text-emerald-700',
                                default => 'bg-rose-100 text-rose-700',
                            };
                        @endphp
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-bold text-slate-900">
                                <div>{{ $order->order_number }}</div>
                                <span class="inline-block mt-0.5 rounded px-1.5 py-0.5 text-[10px] font-bold uppercase {{ $order->source === 'storefront' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $order->source }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $order->ordered_at?->translatedFormat('d F Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                <div>{{ $order->customer?->name ?? $order->guest_name ?? 'Walk-in Guest' }}</div>
                                <div class="text-[11px] uppercase text-slate-400">{{ $order->payments->pluck('payment_method')->implode(' + ') ?: '-' }}@if($order->diningTable) • {{ $order->diningTable->name }}@endif</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $order->cashier?->name ?? 'Menunggu Kasir' }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold uppercase {{ $statusBadge }}">
                                    {{ str_replace('_', ' ', $order->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-bold text-slate-900">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-right space-x-1 whitespace-nowrap">
                                @if($canManagePos && $order->status === 'pending_payment')
                                    <button type="button" wire:click="validatePayment({{ $order->id }}, false)" class="rounded-lg bg-sky-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-sky-700">Validasi Bayar</button>
                                    <button type="button" wire:click="validatePayment({{ $order->id }}, true)" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700">Selesai</button>
                                @elseif($canManagePos && $order->status === 'paid')
                                    <button type="button" wire:click="markCompleted({{ $order->id }})" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700">Tandai Selesai</button>
                                @endif
                                <button type="button" wire:click="viewOrder({{ $order->id }})" class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-blue-50 hover:text-blue-700">Detail</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada riwayat order.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if($selectedOrder)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div id="order-history-receipt">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900">{{ $selectedOrder->order_number }}</h3>
                        <p class="text-xs text-slate-500">{{ $selectedOrder->branch->name }} • {{ $selectedOrder->ordered_at?->translatedFormat('d F Y H:i') }}@if($selectedOrder->diningTable) • Meja: <strong class="text-slate-700">{{ $selectedOrder->diningTable->name }}</strong>@endif • Status: <strong class="uppercase">{{ str_replace('_', ' ', $selectedOrder->status) }}</strong></p>
                    </div>
                    <button type="button" wire:click="$set('selectedOrderId', null)" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                <div class="mt-4 space-y-2 text-xs">
                    @foreach($selectedOrder->items as $item)
                        <div class="flex justify-between rounded-xl bg-slate-50 p-3">
                            <div>
                                <div class="font-bold text-slate-900">{{ $item->product_name }} × {{ $item->quantity }}</div>
                                @if($item->addons->isNotEmpty())
                                    <div class="text-slate-500">+ {{ $item->addons->pluck('addon_name')->implode(', ') }}</div>
                                @endif
                                <div class="text-[11px] text-slate-400">Unit Price: Rp {{ number_format($item->unit_price, 0, ',', '.') }} • HPP: Rp {{ number_format($item->total_cost, 0, ',', '.') }}</div>
                            </div>
                            <div class="font-bold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 border-t border-slate-200 pt-3 text-xs space-y-1">
                    <div class="flex justify-between"><span>Subtotal</span><span>Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span>Diskon</span><span>Rp {{ number_format($selectedOrder->discount, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span>Pajak</span><span>Rp {{ number_format($selectedOrder->tax, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-1"><span>Total</span><span>Rp {{ number_format($selectedOrder->total, 0, ',', '.') }}</span></div>
                </div>
                </div>

                <div class="mt-4 flex flex-wrap gap-2">
                    <button type="button"
                            onclick="window.btPrinter.printReceipt({
                                logoUrl: @js(($selectedOrder->branch?->setting('receipt_logo_path')) ? asset('storage/' . $selectedOrder->branch->setting('receipt_logo_path')) : asset('images/landing/logo.png')),
                                printerWidth: @js($selectedOrder->branch?->setting('receipt_printer_width', '58mm') ?? '58mm'),
                                title: @js(($selectedOrder->tenant?->name ?? '') . ' - ' . ($selectedOrder->branch?->name ?? '')),
                                address: @js($selectedOrder->branch?->address ?? ''),
                                meta: @js($selectedOrder->order_number . ' • ' . ($selectedOrder->ordered_at?->translatedFormat('d F Y H:i') ?? '')),
                                cashierLine: @js('Kasir: ' . ($selectedOrder->cashier?->name ?? 'System') . ' • Pelanggan: ' . ($selectedOrder->customer?->name ?? $selectedOrder->guest_name ?? 'Walk-in Guest')),
                                tableName: @js($selectedOrder->diningTable?->name ?? ''),
                                items: @js($selectedOrder->items->map(fn($i) => ['name' => $i->product_name, 'qty' => $i->quantity, 'total' => $i->subtotal])->values()),
                                subtotal: {{ (float) $selectedOrder->subtotal }},
                                discount: {{ (float) $selectedOrder->discount }},
                                tax: {{ (float) $selectedOrder->tax }},
                                total: {{ (float) $selectedOrder->total }},
                                payments: @js($selectedOrder->payments->map(fn($p) => ['method' => $p->payment_method, 'amount' => $p->amount])->values()),
                                wifiPassword: @js($selectedOrder->branch?->setting('wifi_password', '') ?? ''),
                                footer: @js($selectedOrder->branch?->setting('receipt_footer', '') ?? '')
                            })"
                            class="flex-1 rounded-xl border border-slate-200 bg-white py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        Cetak Bluetooth
                    </button>
                    <button type="button" wire:click="$set('selectedOrderId', null)" class="w-full sm:w-auto sm:flex-1 rounded-xl bg-blue-700 py-2.5 px-4 text-xs font-bold text-white hover:bg-blue-800">
                        Tutup
                    </button>
                </div>

                {{-- Hidden Full Thermal Receipt for Printing --}}
                <div id="order-history-print-receipt" class="hidden">
                    <div class="text-center">
                        @php $receiptLogo = $selectedOrder->branch?->setting('receipt_logo_path'); @endphp
                        <img src="{{ $receiptLogo ? asset('storage/' . $receiptLogo) : asset('images/landing/logo.png') }}" alt="Logo" />
                        <div class="font-extrabold" style="font-size:15px;margin-bottom:2px;">Pembayaran Berhasil</div>
                        <div class="font-extrabold" style="font-size:14px;">{{ $selectedOrder->tenant?->name }} — {{ $selectedOrder->branch?->name }}</div>
                        @if($selectedOrder->branch?->address)
                            <div class="text-xs">{{ $selectedOrder->branch->address }}</div>
                        @endif
                        <div class="text-xs" style="margin-top:4px;">{{ $selectedOrder->order_number }} • {{ $selectedOrder->ordered_at?->translatedFormat('d F Y H:i') }}</div>
                        <div class="text-xs">Kasir: {{ $selectedOrder->cashier?->name ?? 'System' }} • Pelanggan: {{ $selectedOrder->customer?->name ?? $selectedOrder->guest_name ?? 'Walk-in Guest' }}</div>
                        @if($selectedOrder->diningTable)
                            <div class="text-xs">Meja: {{ $selectedOrder->diningTable->name }}</div>
                        @endif
                    </div>
                    <div class="border-t">
                        @foreach($selectedOrder->items as $item)
                            <div class="flex" style="margin-bottom:4px;">
                                <span class="font-bold">{{ $item->product_name }} × {{ $item->quantity }}</span>
                                <span class="font-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="border-t">
                        <div class="flex"><span>Subtotal</span><span>Rp {{ number_format($selectedOrder->subtotal, 0, ',', '.') }}</span></div>
                        @if($selectedOrder->discount > 0)
                            <div class="flex"><span>Diskon</span><span>-Rp {{ number_format($selectedOrder->discount, 0, ',', '.') }}</span></div>
                        @endif
                        <div class="flex"><span>Pajak</span><span>Rp {{ number_format($selectedOrder->tax, 0, ',', '.') }}</span></div>
                        <div class="flex font-extrabold" style="margin-top:4px;font-size:13px;"><span>Total Dibayar</span><span>Rp {{ number_format($selectedOrder->total, 0, ',', '.') }}</span></div>
                    </div>
                    @if($selectedOrder->payments->isNotEmpty())
                        <div class="border-t">
                            @foreach($selectedOrder->payments as $p)
                                <div class="flex"><span style="text-transform:uppercase;">{{ $p->payment_method }}</span><span class="font-bold">Rp {{ number_format($p->amount, 0, ',', '.') }}</span></div>
                            @endforeach
                        </div>
                    @endif
                    @php
                        $wifiPass = $selectedOrder->branch?->setting('wifi_password');
                        $receiptFooter = $selectedOrder->branch?->setting('receipt_footer');
                    @endphp
                    @if($wifiPass)
                        <div class="text-center text-xs" style="margin-top:8px;">WiFi Password: {{ $wifiPass }}</div>
                    @endif
                    @if($receiptFooter)
                        <div class="border-t text-center text-xs">{{ $receiptFooter }}</div>
                    @endif
                </div>

                @if($canManagePos && $selectedOrder->status === 'pending_payment')
                    <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50/60 p-4 space-y-3">
                        <div class="text-xs font-bold text-amber-900">Validasi Pembayaran di Kasir</div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Metode Pembayaran</label>
                                <select wire:model="validateMethod" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold">
                                    <option value="cash">Tunai (Cash)</option>
                                    <option value="qris">QRIS</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-600">No. Referensi</label>
                                <input type="text" wire:model="validateReference" placeholder="Approval / Catatan" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click="validatePayment({{ $selectedOrder->id }}, false)" class="flex-1 rounded-xl bg-sky-600 py-2 text-xs font-bold text-white hover:bg-sky-700">Validasi Bayar (Diproses)</button>
                            <button type="button" wire:click="validatePayment({{ $selectedOrder->id }}, true)" class="flex-1 rounded-xl bg-emerald-600 py-2 text-xs font-bold text-white hover:bg-emerald-700">Validasi &amp; Selesai</button>
                            <button type="button" wire:click="cancelPendingOrder({{ $selectedOrder->id }})" data-swal-confirm="Batalkan pesanan {{ $selectedOrder->order_number }}?" class="rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-bold text-rose-600 hover:bg-rose-50">Batalkan</button>
                        </div>
                    </div>
                @elseif($canManagePos && $selectedOrder->status === 'paid')
                    <div class="mt-4 flex justify-end">
                        <button type="button" wire:click="markCompleted({{ $selectedOrder->id }})" class="w-full rounded-xl bg-emerald-600 py-2.5 text-xs font-bold text-white hover:bg-emerald-700">Tandai Pesanan Selesai Diserahkan</button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>
