<div class="grid gap-6 lg:grid-cols-12">
    @include('components.bluetooth-printer-script')
    <!-- Left: Menu Grid -->
    <div class="space-y-4 lg:col-span-7 xl:col-span-8">
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4">
            <div class="relative flex-1">
                <input type="text" wire:model.live.debounce.250ms="search" placeholder="Cari nama menu atau SKU..." class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-4 pr-4 text-sm text-slate-900 focus:border-blue-500 focus:bg-white focus:outline-none">
            </div>
            <div class="flex flex-wrap gap-1.5">
                <button type="button" wire:click="$set('selectedCategoryId', null)" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $selectedCategoryId === null ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Semua Menu
                </button>
                @foreach($categories as $cat)
                    <button type="button" wire:click="$set('selectedCategoryId', {{ $cat->id }})" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $selectedCategoryId === $cat->id ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-3">
            @forelse($products as $product)
                @php
                    $branchPrice = $product->priceForBranch($branchId);
                    $inCartQty = collect($cart)->where('product_id', $product->id)->sum('qty');
                @endphp
                <button type="button" wire:click="selectProduct({{ $product->id }})"
                        wire:loading.class="ring-2 ring-blue-400 bg-blue-50/40"
                        wire:target="selectProduct({{ $product->id }})"
                        class="group flex flex-col justify-between overflow-hidden rounded-2xl border {{ $inCartQty > 0 ? 'border-blue-400 bg-blue-50/20' : 'border-slate-200 bg-white' }} text-left shadow-2xs hover:border-blue-400 hover:shadow-md active:scale-[0.97] transition">
                    <div class="w-full">
                        @if($product->imageUrl())
                            <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="h-32 w-full object-cover border-b border-slate-100">
                        @endif
                        <div class="p-3.5 pb-0">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="truncate rounded-md bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700">{{ $product->category?->name ?? 'Menu' }}</span>
                                    @if($product->earns_loyalty_point)
                                        <span class="shrink-0 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 border border-amber-200">+1 Poin</span>
                                    @endif
                                </div>
                                <span class="shrink-0 text-[10px] font-medium text-slate-400">{{ $product->sku }}</span>
                            </div>
                            <h3 class="mt-2 truncate text-sm font-bold text-slate-900 group-hover:text-blue-700">{{ $product->name }}</h3>
                            @if($product->description)
                                <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $product->description }}</p>
                            @endif
                        </div>
                    </div>
                    <div class="mt-3 flex w-full items-center justify-between border-t border-slate-100 px-3.5 py-2.5">
                        <div class="text-sm font-extrabold text-slate-900">
                            Rp {{ number_format($branchPrice, 0, ',', '.') }}
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] font-semibold text-blue-700">
                            @if($inCartQty > 0)
                                <span class="rounded-full bg-blue-700 px-2 py-0.5 text-[10px] font-extrabold text-white">{{ $inCartQty }}x</span>
                            @endif
                            <span wire:loading wire:target="selectProduct({{ $product->id }})" class="text-blue-600">Menambah...</span>
                            <span wire:loading.remove wire:target="selectProduct({{ $product->id }})">
                                @if($product->variants->isNotEmpty() || $product->addons->isNotEmpty())
                                    Pilih Opsi
                                @else
                                    + Tambah
                                @endif
                            </span>
                        </div>
                    </div>
                </button>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                    Tidak ada menu yang cocok atau tersedia di cabang ini.
                </div>
            @endforelse
        </div>
    </div>

    <!-- Right: Cart & Payment -->
    <div class="lg:col-span-5 xl:col-span-4">
        <div class="sticky top-20 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h2 class="text-base font-extrabold text-slate-900">Keranjang Order</h2>
                @if(!empty($cart))
                    <button type="button" wire:click="clearCart" class="text-xs font-semibold text-rose-600 hover:underline">Kosongkan</button>
                @endif
            </div>

            @if($errorMessage)
                <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700">
                    {{ $errorMessage }}
                </div>
            @endif

            <!-- Order Type & Customer -->
            <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-slate-100 p-1">
                @foreach(['dine_in' => 'Dine In', 'take_away' => 'Take Away', 'delivery' => 'Delivery'] as $typeKey => $typeLabel)
                    <button type="button" wire:click="$set('orderType', '{{ $typeKey }}')"
                            class="rounded-lg py-1.5 text-xs font-bold transition {{ $orderType === $typeKey ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-600 hover:text-slate-900' }}">
                        {{ $typeLabel }}
                    </button>
                @endforeach
            </div>

            @if($activeOpenBills->isNotEmpty())
                <div>
                    <label class="mb-1 block text-xs font-semibold text-amber-800">Tambah ke Open Bill Aktif (Opsional)</label>
                    <select wire:model.live="targetOpenBillId"
                        class="w-full rounded-xl border border-amber-300 bg-amber-50/70 px-3 py-2 text-xs font-semibold text-slate-800 focus:border-amber-500 focus:bg-white focus:outline-none">
                        <option value="">+ Buat Order / Open Bill Baru</option>
                        @foreach($activeOpenBills as $ob)
                            <option value="{{ $ob->id }}">
                                {{ $ob->customer?->name ?? $ob->guest_name ?? 'Walk-in Guest' }}
                                @if($ob->diningTable) • {{ $ob->diningTable->name }} @endif
                                • {{ $ob->order_number }} (Rp {{ number_format($ob->grand_total, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                    @if($selectedOpenBill)
                        <div class="mt-1.5 flex items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-[11px] font-semibold text-amber-900">
                            <span>Menambah item ke <strong>{{ $selectedOpenBill->order_number }}</strong> ({{ $selectedOpenBill->customer?->name ?? $selectedOpenBill->guest_name ?? 'Walk-in' }})</span>
                            <button type="button" wire:click="clearTargetOpenBill" class="shrink-0 font-bold text-amber-700 hover:underline">Batal</button>
                        </div>
                    @endif
                </div>
            @endif

            <div>
                <div class="mb-1 flex items-center justify-between">
                    <label class="text-xs font-semibold text-slate-600">Pelanggan / Member</label>
                    <button type="button" wire:click="$set('showCustomerModal', true)" class="text-xs font-bold text-blue-700 hover:underline">+ Pelanggan Baru</button>
                </div>
                <select wire:model.live="customerId" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none">
                    <option value="">Walk-in Guest (Tanpa Profil)</option>
                    @foreach($customers as $cust)
                        <option value="{{ $cust->id }}">
                            {{ $cust->name }} ({{ $cust->customer_number }}) {{ $cust->is_member ? '★ Member' : '' }}
                        </option>
                    @endforeach
                </select>
                @if(!$customerId)
                    @php
                        $openBillLookup = $activeOpenBills->map(fn ($ob) => [
                            'id' => $ob->id,
                            'name' => $ob->customer?->name ?? $ob->guest_name ?? 'Walk-in',
                            'order_number' => $ob->order_number,
                            'total' => number_format($ob->grand_total, 0, ',', '.'),
                        ])->values();
                    @endphp
                    <div x-data="{
                        query: @entangle('openBillName'),
                        bills: @js($openBillLookup),
                        get matches() {
                            const q = (this.query || '').trim().toLowerCase();
                            if (!q || {{ $selectedOpenBill ? 'true' : 'false' }}) return [];
                            return this.bills.filter(b => b.name.toLowerCase().includes(q)).slice(0, 3);
                        }
                    }">
                        <input type="text" x-model="query" placeholder="Nama Tamu / Walk-in (opsional, cth: Angga)"
                               class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                        <template x-if="matches.length > 0">
                            <div class="mt-1.5 space-y-1 rounded-xl border border-amber-200 bg-amber-50 p-2 text-[11px] text-amber-900">
                                <div class="font-bold">Ditemukan Open Bill aktif dengan nama mirip:</div>
                                <template x-for="m in matches" :key="m.id">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="truncate" x-text="m.name + ' • ' + m.order_number + ' (Rp ' + m.total + ')'"></span>
                                        <button type="button" x-on:click="$wire.selectOpenBill(m.id)" class="shrink-0 rounded-lg bg-amber-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-amber-700">Gabungkan</button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                @endif
                @if(isset($diningTables) && $diningTables->isNotEmpty())
                    <select wire:model="diningTableId" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none">
                        <option value="">-- Tanpa Meja / Pilih Meja --</option>
                        @foreach($diningTables as $tbl)
                            <option value="{{ $tbl->id }}">{{ $tbl->name }}</option>
                        @endforeach
                    </select>
                @endif
                @if($selectedCustomer && $selectedCustomer->is_member && $loyaltyEnabled)
                    <div class="mt-1.5 flex items-center justify-between rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800">
                        <span>Member Aktif</span>
                        <span>Saldo Poin: {{ $selectedCustomer->pointsBalance() }} pts</span>
                    </div>
                @endif
            </div>

            <!-- Cart Items -->
            <div class="max-h-64 space-y-2.5 overflow-y-auto pr-1">
                @forelse($cart as $row)
                    <div class="flex items-start justify-between gap-2 rounded-xl border border-slate-100 bg-slate-50/80 p-3">
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold text-slate-900">{{ $row['name'] }}</div>
                            @if(!empty($row['addon_names']))
                                <div class="mt-0.5 text-[11px] text-slate-500">+ {{ implode(', ', $row['addon_names']) }}</div>
                            @endif
                            <div class="mt-1 text-xs font-semibold text-blue-700">
                                Rp {{ number_format($row['unit_price'], 0, ',', '.') }} × {{ $row['quantity'] }}
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" wire:click="decrementItem('{{ $row['key'] }}')" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100">-</button>
                            <span class="w-5 text-center text-xs font-bold text-slate-900">{{ $row['quantity'] }}</span>
                            <button type="button" wire:click="incrementItem('{{ $row['key'] }}')" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100">+</button>
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-200 py-8 text-center text-xs text-slate-400">
                        Klik menu di sebelah kiri untuk menambahkan pesanan.
                    </div>
                @endforelse
            </div>

            <!-- Totals -->
            <div class="space-y-2 border-t border-slate-200 pt-3 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal</span>
                    <span class="font-semibold text-slate-900">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                </div>
                <div class="flex items-center justify-between text-slate-600">
                    <span>Diskon (Rp)</span>
                    <input type="number" min="0" step="500" wire:model.live="discount" placeholder="0" class="w-28 rounded-lg border border-slate-200 bg-slate-50 px-2 py-1 text-right text-xs font-semibold text-slate-900 focus:border-blue-500 focus:outline-none">
                </div>
                <div class="flex justify-between text-slate-600">
                    <span>Pajak ({{ $taxPercent }}%)</span>
                    <span class="font-semibold text-slate-900">Rp {{ number_format($tax, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-extrabold text-slate-900">
                    <span>Total Tagihan</span>
                    <span class="text-blue-700">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                </div>
            </div>

            <!-- Payment Section -->
            <div class="space-y-3 border-t border-slate-200 pt-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Metode Pembayaran</span>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    @foreach(['cash' => 'Tunai', 'qris' => 'QRIS'] as $mKey => $mLabel)
                        <button type="button" wire:click="$set('primaryMethod', '{{ $mKey }}')"
                                class="rounded-xl border py-2.5 text-xs font-bold transition {{ $primaryMethod === $mKey ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' }}">
                            {{ $mLabel }}
                        </button>
                    @endforeach
                </div>

                @if($primaryMethod === 'cash' && !$useSplitPayment)
                    <div x-data="{ cash: {{ (float) ($cashTendered ?: 0) }}, total: {{ (float) $grandTotal }} }">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Uang Diterima (Opsional untuk hitung kembalian)</label>
                        <input type="number" min="0" step="1000" wire:model="cashTendered" @input="cash = parseFloat($event.target.value) || 0" placeholder="Rp {{ number_format($grandTotal, 0, ',', '.') }}" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-semibold text-slate-900 focus:border-blue-500 focus:outline-none">
                        <div x-show="cash > total && total > 0" class="mt-1 text-right text-xs font-bold text-emerald-600">
                            Kembalian: <span x-text="'Rp ' + Math.round(cash - total).toLocaleString('id-ID')"></span>
                        </div>
                    </div>
                @endif

                @if($useSplitPayment)
                    <div class="grid grid-cols-2 gap-2 rounded-xl bg-slate-50 p-2.5 border border-slate-200">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Metode Kedua</label>
                            <select wire:model.live="splitMethod" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold">
                                <option value="qris">QRIS</option>
                                <option value="cash">Tunai</option>
                            </select>
                @if(!$customerId)
                    <input type="text" wire:model="openBillName" placeholder="Nama Tamu / Walk-in (opsional, cth: Angga)"
                           class="mt-1.5 w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                @endif
                @if(isset($diningTables) && $diningTables->isNotEmpty())
                    <select wire:model="diningTableId" class="mt-1.5 w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none">
                        <option value="">-- Tanpa Meja / Pilih Meja --</option>
                        @foreach($diningTables as $tbl)
                            <option value="{{ $tbl->id }}">{{ $tbl->name }}</option>
                        @endforeach
                    </select>
                @endif
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Nominal Kedua (Rp)</label>
                            <input type="number" min="0" wire:model.live="splitAmount" placeholder="Nominal bayar" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold">
                        </div>
                    </div>
                @endif

                @if($primaryMethod === 'qris' || ($useSplitPayment && $splitMethod === 'qris'))
                    @php
                        $qrisAmount = $useSplitPayment
                            ? ($splitMethod === 'qris' ? (float) ($splitAmount ?: 0) : max(0, $grandTotal - (float) ($splitAmount ?: 0)))
                            : $grandTotal;
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3.5 text-center space-y-2">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-extrabold text-slate-800">QRIS Statis — {{ $qrisData['merchant_name'] }}</span>
                            <span class="rounded bg-white border border-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-500">
                                {{ $qrisData['source'] === 'branch' ? 'Cabang' : ($qrisData['source'] === 'tenant' ? 'Bisnis' : 'Default') }}
                            </span>
                        </div>
                        @if($qrisData['url'])
                            <img src="{{ $qrisData['url'] }}" alt="QRIS Statis" class="mx-auto h-40 w-40 rounded-xl border border-slate-200 bg-white object-contain p-2 shadow-2xs">
                        @else
                            <div class="mx-auto flex h-32 w-32 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white p-2 text-[11px] text-slate-400">
                                <span>QRIS belum diupload</span>
                                <a href="{{ route('settings', ['tab' => 'config']) }}" class="mt-1 font-bold text-blue-700 hover:underline">Upload di Pengaturan</a>
                            </div>
                        @endif
                        @if($qrisData['nmid'])
                            <div class="font-mono text-[10px] text-slate-500">NMID: {{ $qrisData['nmid'] }}</div>
                        @endif
                        <div class="text-xs font-bold text-blue-700">Tagihan QRIS: Rp {{ number_format($qrisAmount, 0, ',', '.') }}</div>
                    </div>
                @endif

                @if($primaryMethod === 'qris' || $useSplitPayment)
                    <input type="text" wire:model="paymentReference" placeholder="No. Referensi QRIS (opsional)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">
                @endif

                <input type="text" wire:model="orderNotes" placeholder="Catatan pesanan (opsional, cth: kurang es / tanpa gula)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">

                <button type="button" wire:click="submitCheckout" wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-blue-700 py-3 text-sm font-extrabold text-white shadow-sm shadow-blue-200 hover:bg-blue-800 disabled:opacity-50 transition">
                    <span wire:loading.remove wire:target="submitCheckout">Bayar &amp; Selesaikan Order</span>
                    <span wire:loading wire:target="submitCheckout">Memproses Order &amp; Stok...</span>
                </button>

                <div class="pt-2 border-t border-slate-100">
                    <button type="button" wire:click="saveOpenBill" wire:loading.attr="disabled"
                            class="w-full rounded-xl border border-amber-300 bg-amber-50 py-2.5 text-xs font-bold text-amber-800 hover:bg-amber-100 disabled:opacity-50 transition">
                        <span wire:loading.remove wire:target="saveOpenBill">
                            {{ $selectedOpenBill ? 'Tambahkan ke Open Bill (' . $selectedOpenBill->order_number . ')' : 'Simpan Open Bill (Bayar Nanti)' }}
                        </span>
                        <span wire:loading wire:target="saveOpenBill">Menyimpan Open Bill...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pilih Varian & Addon -->
    @if($showOptionModal && $modalProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900">{{ $modalProduct->name }}</h3>
                        <p class="text-xs text-slate-500">Pilih varian ukuran/rasa dan topping tambahan.</p>
                    </div>
                    <button type="button" wire:click="$set('showOptionModal', false)" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                @if($modalProduct->variants->isNotEmpty())
                    <div class="mt-4">
                        <div class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Varian</div>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($modalProduct->variants as $v)
                                <label class="flex cursor-pointer items-center justify-between rounded-xl border p-3 text-xs {{ $modalVariantId == $v->id ? 'border-blue-500 bg-blue-50 text-blue-800' : 'border-slate-200 hover:bg-slate-50' }}">
                                    <div class="flex items-center gap-2">
                                        <input type="radio" wire:model.live="modalVariantId" value="{{ $v->id }}" class="text-blue-700">
                                        <span class="font-bold">{{ $v->name }}</span>
                                    </div>
                                    <span class="font-semibold">Rp {{ number_format($v->price, 0, ',', '.') }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if($modalProduct->addons->isNotEmpty())
                    <div class="mt-4">
                        <div class="mb-2 text-xs font-bold uppercase tracking-wide text-slate-500">Tambahan / Addon</div>
                        <div class="space-y-2">
                            @foreach($modalProduct->addons as $addon)
                                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-2.5 text-xs hover:bg-slate-50">
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" wire:model="modalAddonIds" value="{{ $addon->id }}" class="rounded text-blue-700">
                                        <div>
                                            <div class="font-semibold text-slate-800">{{ $addon->name }}</div>
                                            <div class="text-[10px] text-slate-400">{{ $addon->group_name }}</div>
                                        </div>
                                    </div>
                                    <span class="font-bold text-blue-700">+Rp {{ number_format($addon->additional_price, 0, ',', '.') }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showOptionModal', false)" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="button" wire:click="confirmProductOptions" class="rounded-xl bg-blue-700 px-5 py-2 text-xs font-bold text-white hover:bg-blue-800">Tambahkan ke Keranjang</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Pelanggan Baru -->
    @if($showCustomerModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-sm rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <h3 class="text-base font-extrabold text-slate-900">Tambah Pelanggan Cepat</h3>
                <form wire:submit="createCustomer" class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Pelanggan</label>
                        <input type="text" wire:model="newCustomerName" required placeholder="Contoh: Andi Pratama" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">No. Telepon</label>
                        <input type="text" wire:model="newCustomerPhone" placeholder="Contoh: 081234567890" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" wire:model="newCustomerIsMember" class="rounded text-blue-700">
                        <span>Daftarkan langsung sebagai Member Loyalty</span>
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showCustomerModal', false)" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold">Batal</button>
                        <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2 text-xs font-bold text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Struk / Receipt -->
    @if($completedOrder)
        <div id="receipt-modal-backdrop" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs print:static print:block print:bg-white print:p-0">
            <div id="receipt-print-area" class="w-full max-w-md max-h-[90vh] overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-xl print:max-h-none print:max-w-[80mm] print:mx-auto print:overflow-visible print:rounded-none print:border-0 print:p-2 print:shadow-none">
                <div class="text-center">
                    @php $receiptLogo = $completedOrder->branch?->setting('receipt_logo_path'); @endphp
                    <img src="{{ $receiptLogo ? asset('storage/' . $receiptLogo) : asset('images/landing/logo.png') }}" alt="Logo" style="max-height: 36px; max-width: 120px; width: auto; margin: 0 auto;" class="mx-auto h-8 w-auto object-contain" />
                    <h3 class="mt-2.5 text-lg font-extrabold text-slate-900">Pembayaran Berhasil</h3>
                    <div class="mt-1 text-xs font-bold text-slate-800">{{ $completedOrder->tenant?->name }} — {{ $completedOrder->branch?->name }}</div>
                    @if($completedOrder->branch?->address)
                        <div class="text-[11px] text-slate-500">{{ $completedOrder->branch->address }}</div>
                    @endif
                    <div class="mt-1.5 text-[11px] text-slate-500">
                        {{ $completedOrder->order_number }} • {{ $completedOrder->created_at?->translatedFormat('d F Y H:i') }}
                    </div>
                    <div class="text-[11px] text-slate-500">
                        Kasir: {{ $completedOrder->cashier?->name ?? '-' }} • Pelanggan: {{ $completedOrder->customer?->name ?? $completedOrder->guest_name ?? 'Walk-in Guest' }}
                    </div>
                </div>

                <div class="mt-4 divide-y divide-slate-100 border-y border-slate-200 py-3 text-xs">
                    @foreach($completedOrder->items as $item)
                        <div class="py-2 flex justify-between">
                            <div>
                                <div class="font-bold text-slate-900">{{ $item->product_name }} × {{ $item->quantity }}</div>
                                @if($item->addons->isNotEmpty())
                                    <div class="text-[11px] text-slate-500">+ {{ $item->addons->pluck('addon_name')->implode(', ') }}</div>
                                @endif
                                <div class="text-[10px] text-slate-400">HPP Snapshot: Rp {{ number_format($item->total_cost, 0, ',', '.') }}</div>
                            </div>
                            <div class="font-bold text-slate-900">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3 space-y-1 text-xs">
                    <div class="flex justify-between text-slate-600"><span>Subtotal</span><span>Rp {{ number_format($completedOrder->subtotal, 0, ',', '.') }}</span></div>
                    @if($completedOrder->discount > 0)
                        <div class="flex justify-between text-emerald-600"><span>Diskon</span><span>-Rp {{ number_format($completedOrder->discount, 0, ',', '.') }}</span></div>
                    @endif
                    <div class="flex justify-between text-slate-600"><span>Pajak</span><span>Rp {{ number_format($completedOrder->tax, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-1"><span>Total Dibayar</span><span>Rp {{ number_format($completedOrder->total, 0, ',', '.') }}</span></div>
                </div>

                <div class="mt-3 rounded-xl bg-slate-50 p-3 text-xs space-y-1">
                    @foreach($completedOrder->payments as $pay)
                        <div class="flex justify-between">
                            <span class="font-semibold uppercase text-slate-600">{{ $pay->payment_method }}</span>
                            <span class="font-bold text-slate-900">Rp {{ number_format($pay->amount, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    @if($completedOrder->loyaltyTransactions->isNotEmpty())
                        <div class="flex justify-between text-amber-700 font-semibold pt-1 border-t border-slate-200">
                            <span>Poin Loyalty Didapat</span>
                            <span>+{{ $completedOrder->loyaltyTransactions->sum('amount') }} pts</span>
                        </div>
                    @endif
                </div>

                @php
                    $receiptFooter = $completedOrder->branch?->setting('receipt_footer');
                    $wifiPass = $completedOrder->branch?->setting('wifi_password');
                @endphp
                @if($wifiPass)
                    <div class="mt-2 text-center text-[11px] font-semibold text-slate-600">
                        WiFi Password: <span class="font-mono">{{ $wifiPass }}</span>
                    </div>
                @endif
                @if($receiptFooter)
                    <div class="mt-3 border-t border-dashed border-slate-200 pt-3 text-center text-[11px] font-medium text-slate-500">
                        {{ $receiptFooter }}
                    </div>
                @endif

                <div class="mt-5 flex flex-wrap gap-2 print:hidden">
                    <button type="button"
                            onclick="window.btPrinter.printReceipt({
                                logoUrl: @js(($completedOrder->branch?->setting('receipt_logo_path')) ? asset('storage/' . $completedOrder->branch->setting('receipt_logo_path')) : asset('images/landing/logo.png')),
                                printerWidth: @js($completedOrder->branch?->setting('receipt_printer_width', '58mm') ?? '58mm'),
                                title: @js(($completedOrder->tenant?->name ?? '') . ' - ' . ($completedOrder->branch?->name ?? '')),
                                address: @js($completedOrder->branch?->address ?? ''),
                                meta: @js($completedOrder->order_number . ' • ' . ($completedOrder->ordered_at?->translatedFormat('d F Y H:i') ?? '')),
                                cashierLine: @js('Kasir: ' . ($completedOrder->cashier?->name ?? '-') . ' • Pelanggan: ' . ($completedOrder->customer?->name ?? $completedOrder->guest_name ?? 'Walk-in Guest')),
                                tableName: @js($completedOrder->diningTable?->name ?? ''),
                                items: @js($completedOrder->items->map(fn($i) => ['name' => $i->product_name, 'qty' => $i->quantity, 'total' => $i->subtotal])->values()),
                                subtotal: {{ (float) $completedOrder->subtotal }},
                                discount: {{ (float) $completedOrder->discount }},
                                tax: {{ (float) $completedOrder->tax }},
                                total: {{ (float) $completedOrder->total }},
                                payments: @js($completedOrder->payments->map(fn($p) => ['method' => $p->payment_method, 'amount' => $p->amount])->values()),
                                wifiPassword: @js($wifiPassword ?? ''),
                                footer: @js($receiptFooter ?? '')
                            })"
                            class="flex-1 rounded-xl border border-slate-300 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                        Cetak Bluetooth
                    </button>
                    <button type="button" wire:click="closeReceipt" class="w-full sm:w-auto sm:flex-1 rounded-xl bg-blue-700 py-2.5 px-4 text-xs font-bold text-white hover:bg-blue-800">Order Baru</button>
                </div>
            </div>
        </div>
    @endif
</div>
