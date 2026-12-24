<div class="space-y-6">
    <!-- Tabs -->
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        <button type="button" wire:click="$set('tab', 'products')" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'products' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Daftar Produk &amp; Menu</button>
        <button type="button" wire:click="$set('tab', 'categories')" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'categories' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Kategori</button>
        @if($selectedProduct)
            <button type="button" wire:click="$set('tab', 'detail')" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'detail' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Detail &amp; Resep: {{ $selectedProduct->name }}</button>
        @endif
    </div>

    @if($tab === 'products')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <h3 class="mb-4 text-base font-bold text-slate-900">Menu Katalog ({{ $products->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                            <tr>
                                <th class="pb-2.5">Menu</th>
                                <th class="pb-2.5">Kategori</th>
                                <th class="pb-2.5 text-right">Harga Dasar</th>
                                <th class="pb-2.5 text-center">Varian / Resep</th>
                                <th class="pb-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($products as $p)
                                <tr>
                                    <td class="py-3">
                                        <div class="flex items-center gap-2.5">
                                            @if($p->imageUrl())
                                                <img src="{{ $p->imageUrl() }}" alt="{{ $p->name }}" class="h-9 w-9 shrink-0 rounded-lg border border-slate-200 object-cover">
                                            @endif
                                            <div>
                                                <div class="font-bold text-slate-900">{{ $p->name }}</div>
                                                <div class="text-xs text-slate-400">{{ $p->sku }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 text-xs text-slate-600">{{ $p->category?->name ?? '-' }}</td>
                                    <td class="py-3 text-right font-semibold text-slate-900">Rp {{ number_format($p->base_price, 0, ',', '.') }}</td>
                                    <td class="py-3 text-center text-xs text-slate-500">
                                        <div>{{ $p->variants->count() }} var • {{ $p->addons->count() }} addon • {{ $p->recipes->count() }} resep</div>
                                        @if($p->track_stock && $p->recipes->isEmpty())
                                            <span class="mt-1 inline-block rounded-md bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">Belum ada resep</span>
                                        @elseif(! $p->track_stock)
                                            <span class="mt-1 inline-block rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-500">Non-Stok</span>
                                        @endif
                                    </td>
                                    <td class="py-3 text-right space-x-1">
                                        <button type="button" wire:click="selectProduct({{ $p->id }})" class="rounded-lg bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 hover:bg-blue-100">Atur Opsi &amp; Resep</button>
                                        <button type="button" wire:click="toggleProductActive({{ $p->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold {{ $p->is_active ? 'text-amber-700 hover:bg-amber-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                            {{ $p->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                        <button type="button" wire:click="deleteProduct({{ $p->id }})" data-swal-confirm="Hapus produk {{ $p->name }}?" class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Add Product -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="text-base font-bold text-slate-900">Tambah Produk Baru</h3>
                <form wire:submit="createProduct" class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Menu</label>
                        <input type="text" wire:model="prodName" required placeholder="Contoh: Es Kopi Susu Aren" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">SKU</label>
                            <input type="text" wire:model="prodSku" required placeholder="MENU-001" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm uppercase">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Harga Dasar</label>
                            <input type="number" wire:model="prodPrice" required min="0" placeholder="Contoh: 22000" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        </div>
                        <label class="col-span-2 inline-flex items-center gap-2 text-xs font-semibold text-slate-700 pt-1">
                            <input type="checkbox" wire:model="prodEarnsPoint" class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                            <span>Pembelian menu ini dapat poin loyalty</span>
                        </label>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Kategori</label>
                        <select wire:model="prodCategoryId" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Deskripsi</label>
                        <textarea wire:model="prodDesc" rows="2" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Gambar Produk (opsional, maks 2MB)</label>
                        <input type="file" wire:model="prodImage" accept="image/*" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs">
                        @error('prodImage') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-start gap-2.5 rounded-xl border border-slate-200/80 bg-slate-50/70 p-2.5 text-xs text-slate-700">
                        <input type="checkbox" wire:model="prodTrackStock" class="mt-0.5 rounded text-blue-700">
                        <div>
                            <div class="font-semibold text-slate-800">Lacak &amp; potong stok otomatis saat terjual</div>
                            <div class="mt-0.5 text-[11px] text-slate-500">Stok bahan dipotong sesuai resep ketika order selesai. Matikan hanya untuk item jasa/non-stok.</div>
                        </div>
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Simpan Produk</button>
                </form>
            </div>
        </div>
    @elseif($tab === 'categories')
        <div class="grid gap-6 md:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-bold text-slate-900">Daftar Kategori</h3>
                <div class="divide-y divide-slate-100">
                    @foreach($categories as $cat)
                        <div class="flex items-center justify-between py-2.5 text-sm">
                            <span class="font-semibold text-slate-800">{{ $cat->name }}</span>
                            <div class="flex items-center gap-2">
                                <span class="rounded-lg bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">{{ $cat->products_count }} produk</span>
                                <button type="button" wire:click="deleteCategory({{ $cat->id }})" data-swal-confirm="Hapus kategori {{ $cat->name }}?" class="rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Kategori</h3>
                <form wire:submit="createCategory" class="flex gap-2">
                    <input type="text" wire:model="catName" required placeholder="Nama kategori..." class="flex-1 rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    <button type="submit" class="rounded-xl bg-blue-700 px-4 py-2 text-xs font-bold text-white hover:bg-blue-800">Tambah</button>
                </form>
            </div>
        </div>
    @elseif($tab === 'detail' && $selectedProduct)
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-base font-bold text-slate-900">Edit Informasi Produk</h3>
            <form wire:submit="updateProduct" class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Menu</label>
                        <input type="text" wire:model="editProdName" required placeholder="Nama menu" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">SKU</label>
                        <input type="text" wire:model="editProdSku" required placeholder="Kode SKU" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs uppercase">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Kategori</label>
                        <select wire:model="editProdCategoryId" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Tanpa Kategori</option>
                            @foreach($categories as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Harga Dasar (Rp)</label>
                        <input type="number" wire:model="editProdPrice" required min="0" placeholder="Harga jual" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Deskripsi</label>
                        <input type="text" wire:model="editProdDesc" placeholder="Deskripsi singkat menu..." class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Ganti Gambar (maks 2MB)</label>
                        <input type="file" wire:model="editProdImage" accept="image/*" class="h-[38px] w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <div class="flex flex-wrap items-center gap-5">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" wire:model="editProdEarnsPoint" class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                            <span>Dapat poin loyalty</span>
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" wire:model="editProdTrackStock" class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                            <span>Lacak Stok</span>
                        </label>
                    </div>
                    <button type="submit" class="h-[38px] rounded-xl bg-blue-700 px-5 text-xs font-bold text-white hover:bg-blue-800">Simpan Perubahan</button>
                </div>
            </form>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <!-- Variants & Addons -->
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-base font-bold text-slate-900">Varian Produk</h3>
                    <div class="mt-3 space-y-2">
                        @forelse($selectedProduct->variants as $v)
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-xs">
                                <span class="font-bold text-slate-800">{{ $v->name }}</span>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-blue-700">Rp {{ number_format($v->price, 0, ',', '.') }}</span>
                                    <button type="button" wire:click="deleteVariant({{ $v->id }})" class="rounded-md px-1.5 py-0.5 text-[11px] font-bold text-rose-600 hover:bg-rose-50">Hapus</button>
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-slate-400">Belum ada varian (menggunakan harga dasar).</div>
                        @endforelse
                    </div>
                    <form wire:submit="addVariant" class="mt-4 flex flex-wrap gap-2">
                        <input type="text" wire:model="variantName" required placeholder="Contoh: Large" class="h-[38px] flex-1 min-w-[140px] rounded-xl border border-slate-200 px-3 text-xs">
                        <input type="number" wire:model="variantPrice" required min="0" placeholder="Harga" class="h-[38px] w-28 rounded-xl border border-slate-200 px-3 text-xs">
                        <button type="submit" class="h-[38px] rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Tambah Varian</button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-base font-bold text-slate-900">Addon / Topping</h3>
                    <div class="mt-3 space-y-2">
                        @forelse($selectedProduct->addons as $a)
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2 text-xs">
                                <span><strong class="text-slate-800">{{ $a->name }}</strong> <span class="text-slate-400">({{ $a->group_name }})</span></span>
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-blue-700">+Rp {{ number_format($a->additional_price, 0, ',', '.') }}</span>
                                    <button type="button" wire:click="deleteAddon({{ $a->id }})" class="rounded-md px-1.5 py-0.5 text-[11px] font-bold text-rose-600 hover:bg-rose-50">Hapus</button>
                                </div>
                            </div>
                        @empty
                            <div class="text-xs text-slate-400">Belum ada addon.</div>
                        @endforelse
                    </div>
                    <form wire:submit="addAddon" class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <input type="text" wire:model="addonGroup" required placeholder="Grup" class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                        <input type="text" wire:model="addonName" required placeholder="Nama Addon" class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                        <div class="flex gap-2">
                            <input type="number" wire:model="addonPrice" required min="0" placeholder="Harga" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                            <button type="submit" class="h-[38px] shrink-0 rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Tambah</button>
                        </div>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="text-base font-bold text-slate-900">Harga &amp; Ketersediaan Cabang ({{ $branch?->name }})</h3>
                    <form wire:submit="saveBranchPricing" class="mt-3 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Override Harga Cabang (Kosongkan untuk pakai harga dasar)</label>
                            <input type="number" wire:model="branchOverridePrice" min="0" placeholder="Rp {{ number_format($selectedProduct->base_price, 0, ',', '.') }}" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                            <input type="checkbox" wire:model="branchIsAvailable" class="rounded text-blue-700">
                            <span>Menu tersedia dijual di cabang ini</span>
                        </label>
                        <button type="submit" class="h-[38px] rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Simpan Pengaturan Cabang</button>
                    </form>
                </div>
            </div>

            <!-- Recipes / BOM -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="text-base font-bold text-slate-900">Komposisi Resep Bahan Baku</h3>
                <p class="mt-1 text-xs text-slate-500">Kuantitas bahan yang dikurangi per 1 porsi penjualan.</p>

                <div class="mt-4 space-y-2">
                    @forelse($selectedProduct->recipes as $r)
                        <div class="flex items-center justify-between rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 text-xs">
                            <div>
                                <div class="font-bold text-slate-800">{{ $r->ingredient->name }}</div>
                                <div class="text-[11px] text-slate-500">Varian: {{ $r->variant?->name ?? 'Semua / Default' }}</div>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="font-bold text-blue-700">{{ number_format($r->quantity, 2) }} {{ $r->ingredient->unit }}</span>
                                <button type="button" wire:click="deleteRecipe({{ $r->id }})" class="text-rose-500 hover:text-rose-700">Hapus</button>
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border border-dashed border-slate-200 py-6 text-center text-xs text-slate-400">Belum ada resep bahan baku.</div>
                    @endforelse
                </div>

                <form wire:submit="addRecipe" class="mt-5 space-y-3 border-t border-slate-100 pt-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Untuk Varian (Opsional)</label>
                        <select wire:model="recipeVariantId" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Default / Semua Varian</option>
                            @foreach($selectedProduct->variants as $v)
                                <option value="{{ $v->id }}">{{ $v->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Bahan Baku</label>
                            <select wire:model="recipeIngredientId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih Bahan...</option>
                                @foreach($ingredients as $ing)
                                    <option value="{{ $ing->id }}">{{ $ing->name }} ({{ $ing->unit }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Qty per Porsi</label>
                            <input type="number" step="0.01" min="0.01" wire:model="recipeQty" required placeholder="Qty resep" class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        </div>
                    </div>
                    <button type="submit" class="h-[38px] w-full rounded-xl bg-blue-700 text-xs font-bold text-white hover:bg-blue-800">Tambah Bahan ke Resep</button>
                </form>
            </div>
        </div>
    @endif
</div>
