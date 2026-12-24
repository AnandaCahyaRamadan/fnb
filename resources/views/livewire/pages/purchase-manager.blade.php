<div class="space-y-6">
    @if($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $errorMessage }}</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- PO List -->
        <div class="space-y-4 lg:col-span-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-4 text-base font-bold text-slate-900">Daftar Purchase Order — {{ $branch?->name }}</h3>
                <div data-datatable-list="1" class="space-y-3">
                    @forelse($purchaseOrders as $po)
                        <div class="rounded-2xl border border-slate-200/80 bg-slate-50/70 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="text-sm font-extrabold text-slate-900">{{ $po->order_number }} • {{ $po->supplier->name }}</div>
                                    <div class="text-xs text-slate-500">Tanggal: {{ $po->ordered_at?->translatedFormat('d F Y H:i') }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $po->status === 'received' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' }}">
                                        {{ strtoupper($po->status) }}
                                    </span>
                                    @if($po->status !== 'cancelled')
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $po->payment_status === 'paid' ? 'bg-sky-100 text-sky-700' : 'bg-rose-100 text-rose-700' }}">
                                            {{ $po->payment_status === 'paid' ? 'LUNAS' : 'BELUM BAYAR' }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 space-y-1 border-t border-slate-200/80 pt-2 text-xs">
                                @foreach($po->items as $item)
                                    <div class="flex justify-between text-slate-700">
                                        <span>{{ $item->ingredient->name }} ({{ number_format($item->quantity, 2) }} {{ $item->ingredient->unit }} × Rp {{ number_format($item->unit_price, 0, ',', '.') }})</span>
                                        <span class="font-semibold">Rp {{ number_format($item->quantity * $item->unit_price, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                                <div class="flex justify-between pt-1.5 text-sm font-extrabold text-slate-900">
                                    <span>Total PO</span>
                                    <span>Rp {{ number_format($po->totalAmount(), 0, ',', '.') }}</span>
                                </div>
                            </div>

                            @if($po->status === 'draft')
                                <div class="mt-3 flex flex-col gap-2 border-t border-slate-100 pt-3 sm:flex-row sm:items-center sm:justify-between">
                                    <select wire:model="paymentSource" class="w-full sm:w-auto rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700">
                                        <option value="bank">Sumber: Bank (1002)</option>
                                        <option value="cash">Sumber: Kas (1001)</option>
                                    </select>
                                    <div class="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap sm:items-center">
                                        <button type="button" wire:click="receivePo({{ $po->id }}, false)" class="rounded-xl border border-blue-300 bg-white px-3 py-1.5 text-xs font-bold text-blue-700 hover:bg-blue-50">Terima Barang (Catat Utang)</button>
                                        <button type="button" wire:click="receivePo({{ $po->id }}, true)" class="rounded-xl bg-blue-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-blue-800">Terima &amp; Bayar Lunas</button>
                                        <button type="button" wire:click="cancelPo({{ $po->id }})" data-swal-confirm="Batalkan PO {{ $po->order_number }}?" class="rounded-xl border border-rose-200 bg-white px-3 py-1.5 text-xs font-bold text-rose-600 hover:bg-rose-50">Batalkan</button>
                                    </div>
                                </div>
                            @elseif($po->status === 'received' && $po->payment_status === 'unpaid')
                                <div class="mt-3 flex justify-end border-t border-slate-100 pt-3">
                                    <button type="button" wire:click="payPo({{ $po->id }})" class="w-full sm:w-auto rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">Lunasi Utang Supplier</button>
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="py-8 text-center text-sm text-slate-400">Belum ada Purchase Order di cabang ini.</div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Forms: Create PO & Supplier -->
        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Buat Purchase Order Baru</h3>
                <form wire:submit="createPurchaseOrder" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Supplier</label>
                        <select wire:model="poSupplierId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Pilih Supplier...</option>
                            @foreach($suppliers as $sup)
                                <option value="{{ $sup->id }}">{{ $sup->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-600">Item Bahan</span>
                            <button type="button" wire:click="addPoRow" class="text-xs font-bold text-blue-700 hover:underline">Tambah Baris</button>
                        </div>
                        @foreach($poItems as $idx => $row)
                            <div x-data="{ qty: {{ (float) ($row['quantity'] ?? 1) }}, total: {{ (float) ($row['total_price'] ?? 0) }} }" class="rounded-xl border border-slate-200 bg-slate-50 p-2.5 space-y-2">
                                <div class="flex items-center gap-1.5">
                                    <div class="flex-1 min-w-0">
                                        <select wire:model="poItems.{{ $idx }}.ingredient_id" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                            <option value="">Bahan...</option>
                                            @foreach($ingredients as $ing)
                                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if(count($poItems) > 1)
                                        <button type="button" wire:click="removePoRow({{ $idx }})" class="text-xs font-bold text-rose-500 px-1.5">✕</button>
                                    @endif
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <input type="number" step="0.01" min="0.01" wire:model="poItems.{{ $idx }}.quantity" @input="qty = parseFloat($event.target.value) || 0" required placeholder="Qty" class="h-[38px] rounded-xl border border-slate-200 bg-white px-3 text-xs">
                                    <input type="number" step="1" min="0" wire:model="poItems.{{ $idx }}.total_price" @input="total = parseFloat($event.target.value) || 0" required placeholder="Total Harga Beli" class="h-[38px] rounded-xl border border-slate-200 bg-white px-3 text-xs">
                                </div>
                                <div class="text-[11px] font-medium text-slate-500">
                                    Harga per satuan: <strong class="text-blue-700" x-text="'Rp ' + (qty > 0 ? Math.round(total / qty).toLocaleString('id-ID') : 0)"></strong>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="h-[38px] w-full rounded-xl bg-blue-700 text-xs font-bold text-white hover:bg-blue-800">Simpan Draft PO</button>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Supplier</h3>
                <form wire:submit="createSupplier" class="space-y-3">
                    <input type="text" wire:model="supName" required placeholder="Nama Supplier" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="text" wire:model="supPhone" placeholder="No. Telepon" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="text" wire:model="supAddress" placeholder="Alamat" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    <button type="submit" class="h-[38px] w-full rounded-xl bg-blue-700 text-xs font-bold text-white hover:bg-blue-800">Simpan Supplier</button>
                </form>
            </div>
        </div>
    </div>
</div>
