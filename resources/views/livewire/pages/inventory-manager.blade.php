<div class="space-y-6">
    @if($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $errorMessage }}</div>
    @endif

    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        @foreach(['stocks' => 'Saldo Stok & Avg Cost', 'ingredients' => 'Master Bahan', 'adjustments' => 'Penyesuaian / Opname', 'transfers' => 'Transfer Cabang', 'history' => 'Mutasi & Biaya'] as $tKey => $tLabel)
            <button type="button" wire:click="$set('tab', '{{ $tKey }}')" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === $tKey ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
                {{ $tLabel }}
            </button>
        @endforeach
    </div>

    @if($tab === 'stocks')
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-4 text-base font-bold text-slate-900">Saldo Bahan Baku — {{ $branch?->name }}</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="pb-2.5">SKU</th>
                            <th class="pb-2.5">Bahan Baku</th>
                            <th class="pb-2.5 text-right">Saldo Stok</th>
                            <th class="pb-2.5 text-right">Min. Stok</th>
                            <th class="pb-2.5 text-right">Moving Average Cost</th>
                            <th class="pb-2.5 text-right">Nilai Persediaan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($stocks as $s)
                            <tr class="{{ $s->isLow() ? 'bg-rose-50/40' : '' }}">
                                <td class="py-3 text-xs font-semibold text-slate-500">{{ $s->ingredient->sku }}</td>
                                <td class="py-3 font-bold text-slate-900">{{ $s->ingredient->name }}</td>
                                <td class="py-3 text-right font-extrabold {{ $s->isLow() ? 'text-rose-600' : 'text-slate-900' }}">
                                    {{ number_format($s->quantity, 2) }} {{ $s->ingredient->unit }}
                                </td>
                                <td class="py-3 text-right text-xs text-slate-500">{{ number_format($s->minimum_stock, 0) }} {{ $s->ingredient->unit }}</td>
                                <td class="py-3 text-right font-semibold text-slate-700">Rp {{ number_format($s->average_cost, 2, ',', '.') }} / {{ $s->ingredient->unit }}</td>
                                <td class="py-3 text-right font-bold text-emerald-700">Rp {{ number_format($s->quantity * $s->average_cost, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @elseif($tab === 'ingredients')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <h3 class="mb-3 text-base font-bold text-slate-900">Master Bahan Baku Tenant</h3>
                <div class="divide-y divide-slate-100">
                    @foreach($ingredients as $ing)
                        <div class="py-2.5 text-sm">
                            @if($editIngId === $ing->id)
                                <form wire:submit="updateIngredient" class="space-y-2 rounded-xl border border-blue-200 bg-blue-50/40 p-3">
                                    <div class="grid gap-2 sm:grid-cols-2">
                                        <input type="text" wire:model="editIngName" required placeholder="Nama bahan" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                        <input type="text" wire:model="editIngSku" required placeholder="SKU" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs uppercase">
                                        <select wire:model="editIngUnit" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                            <option value="gram">gram</option>
                                            <option value="ml">ml</option>
                                            <option value="pcs">pcs</option>
                                            <option value="kg">kg</option>
                                            <option value="liter">liter</option>
                                        </select>
                                        <input type="number" min="0" step="0.01" wire:model="editIngMinStock" required placeholder="Min. stok" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="submit" class="rounded-lg bg-blue-700 px-3 py-1 text-xs font-bold text-white hover:bg-blue-800">Simpan</button>
                                        <button type="button" wire:click="cancelEditIngredient" class="rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                                    </div>
                                </form>
                            @else
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $ing->name }}</div>
                                        <div class="text-xs text-slate-400">{{ $ing->sku }}</div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Satuan: {{ $ing->unit }}</span>
                                        <button type="button" wire:click="startEditIngredient({{ $ing->id }})" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 hover:border-blue-500 hover:text-blue-700">Edit</button>
                                        <button type="button" wire:click="deleteIngredient({{ $ing->id }})" data-swal-confirm="Hapus bahan {{ $ing->name }}?" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Bahan Baku</h3>
                <form wire:submit="createIngredient" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Bahan</label>
                        <input type="text" wire:model="ingName" required placeholder="Contoh: Biji Kopi Arabica" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">SKU</label>
                            <input type="text" wire:model="ingSku" required placeholder="ING-001" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Satuan</label>
                            <select wire:model="ingUnit" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                                <option value="gram">gram</option>
                                <option value="ml">ml</option>
                                <option value="pcs">pcs</option>
                                <option value="kg">kg</option>
                                <option value="liter">liter</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Minimum Stok</label>
                        <input type="number" wire:model="ingMinStock" min="0" placeholder="Contoh: 1000" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Simpan Bahan</button>
                </form>
            </div>
        </div>
    @elseif($tab === 'adjustments')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <h3 class="mb-3 text-base font-bold text-slate-900">Riwayat Penyesuaian Stok ({{ $branch?->name }})</h3>
                <div data-datatable-list="1" class="space-y-2.5">
                    @foreach($adjustments as $adj)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                            <div class="flex justify-between font-bold text-slate-900">
                                <span>{{ $adj->adjustment_number }} — {{ $adj->reason }}</span>
                                <span class="text-emerald-700">{{ strtoupper($adj->status) }}</span>
                            </div>
                            <div class="mt-1 text-slate-600">
                                @foreach($adj->items as $it)
                                    {{ $it->ingredient->name }}: {{ $it->quantity_change > 0 ? '+' : '' }}{{ number_format($it->quantity_change, 2) }} {{ $it->ingredient->unit }}
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Buat Penyesuaian Stok</h3>
                <form wire:submit="submitAdjustment" class="space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Alasan</label>
                        <select wire:model="adjReason" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="Stock Opname">Stock Opname</option>
                            <option value="Bahan Rusak / Expired">Bahan Rusak / Expired</option>
                            <option value="Hilang / Selisih">Hilang / Selisih</option>
                            <option value="Koreksi Input">Koreksi Input</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Bahan Baku</label>
                        <select wire:model="adjIngredientId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Pilih Bahan...</option>
                            @foreach($ingredients as $ing)
                                <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Perubahan Qty (negatif = kurangi, positif = tambah)</label>
                        <input type="number" step="0.01" wire:model="adjQtyChange" required placeholder="Contoh: 500 atau -100" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Catatan</label>
                        <input type="text" wire:model="adjNotes" placeholder="Catatan penyesuaian stok..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Posting Penyesuaian &amp; Jurnal</button>
                </form>
            </div>
        </div>
    @elseif($tab === 'transfers')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <h3 class="mb-3 text-base font-bold text-slate-900">Riwayat Transfer Antar Cabang</h3>
                <div data-datatable-list="1" class="space-y-2.5">
                    @foreach($transfers as $trf)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-xs">
                            <div class="flex justify-between font-bold text-slate-900">
                                <span>{{ $trf->transfer_number }} ({{ $trf->fromBranch->code }} → {{ $trf->toBranch->code }})</span>
                                <span class="text-emerald-700">{{ strtoupper($trf->status) }}</span>
                            </div>
                            <div class="mt-1 text-slate-600">
                                @foreach($trf->items as $it)
                                    {{ $it->ingredient->name }}: {{ number_format($it->quantity, 2) }} {{ $it->ingredient->unit }}
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Kirim Stok dari {{ $branch?->code }}</h3>
                @if($otherBranches->isEmpty())
                    <p class="text-xs text-slate-500">Buat minimal 2 cabang untuk melakukan transfer stok antar-cabang.</p>
                @else
                    <form wire:submit="submitTransfer" class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Cabang Tujuan</label>
                            <select wire:model="toBranchId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih Cabang Tujuan...</option>
                                @foreach($otherBranches as $ob)
                                    <option value="{{ $ob->id }}">{{ $ob->name }} ({{ $ob->code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Bahan Baku</label>
                            <select wire:model="trfIngredientId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih Bahan...</option>
                                @foreach($ingredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Kuantitas Transfer</label>
                            <input type="number" step="0.01" min="0.01" wire:model="trfQty" required placeholder="Jumlah transfer" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        </div>
                        <button type="submit" class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Proses Transfer Cabang</button>
                    </form>
                @endif
            </div>
        </div>
    @elseif($tab === 'history')
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Mutasi Stok (Stock Movements)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="pb-2.5">Bahan</th>
                                <th class="pb-2.5">Tipe &amp; Waktu</th>
                                <th class="pb-2.5 text-right">Qty</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($movements as $m)
                                <tr>
                                    <td class="py-2.5 font-bold text-slate-800">{{ $m->ingredient->name }}</td>
                                    <td class="py-2.5 text-slate-400">{{ strtoupper($m->movement_type) }} • {{ $m->created_at?->timezone('Asia/Jakarta')->format('d M H:i') }}</td>
                                    <td class="py-2.5 text-right font-extrabold {{ $m->quantity >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                        {{ $m->quantity >= 0 ? '+' : '' }}{{ number_format($m->quantity, 2) }} {{ $m->ingredient->unit }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Riwayat Biaya Penerimaan (Ingredient Costs)</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-400">
                            <tr>
                                <th class="pb-2.5">Bahan</th>
                                <th class="pb-2.5">Tanggal &amp; Qty</th>
                                <th class="pb-2.5 text-right">Biaya Satuan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($costs as $c)
                                <tr>
                                    <td class="py-2.5 font-bold text-slate-800">{{ $c->ingredient->name }}</td>
                                    <td class="py-2.5 text-slate-400">{{ $c->effective_date?->translatedFormat('d F Y') }} • {{ number_format($c->quantity, 0) }} {{ $c->ingredient->unit }}</td>
                                    <td class="py-2.5 text-right">
                                        <div class="font-bold text-slate-900">Rp {{ number_format($c->unit_cost, 2, ',', '.') }} / {{ $c->ingredient->unit }}</div>
                                        <div class="text-slate-500">Total Rp {{ number_format($c->total_cost, 0, ',', '.') }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
