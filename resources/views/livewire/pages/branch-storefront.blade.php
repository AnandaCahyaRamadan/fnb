<div class="min-h-screen bg-slate-50 overflow-x-hidden">
    @include('components.loyalty-card-script')
    <!-- Storefront Header -->
    <header class="sticky top-0 z-20 border-b border-slate-200 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-col gap-2.5 px-4 py-3 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <a href="{{ route('home') }}" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-blue-700 text-xs font-extrabold text-white shadow-sm">
                        {{ strtoupper(substr($tenant->name, 0, 2)) }}
                    </a>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5">
                            <h1 class="truncate text-sm sm:text-base font-extrabold text-slate-900">{{ $tenant->name }}</h1>
                            <span class="shrink-0 rounded-lg bg-blue-100 px-2 py-0.5 text-[10px] font-bold text-blue-700">{{ $branch->code }}</span>
                        </div>
                        <p class="truncate text-[11px] text-slate-500">{{ $branch->name }}</p>
                    </div>
                </div>
                <button type="button" wire:click="$set('showTrackModal', true)" class="shrink-0 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-50 sm:hidden">Cek Order</button>
            </div>

            <div class="flex items-center gap-2 overflow-x-auto pb-0.5 sm:pb-0">
                <button type="button" wire:click="$set('showTrackModal', true)" class="hidden sm:inline-flex shrink-0 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">Cek Status Order</button>
            </div>
        </div>
    </header>

    <!-- Main Storefront Grid -->
    <main class="mx-auto max-w-7xl px-4 py-6 pb-24 sm:px-6 lg:px-8 lg:pb-8">
        @if(! $isStoreAvailable)
            <div class="mx-auto max-w-lg rounded-2xl border border-rose-200 bg-white p-8 text-center shadow-xs">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-rose-100 text-rose-600 text-xl font-bold">!</div>
                <h2 class="mt-4 text-lg font-extrabold text-slate-900">Outlet Sementara Tidak Menerima Pesanan Online</h2>
                <p class="mt-2 text-sm text-slate-600">Masa trial atau langganan SaaS untuk <strong>{{ $tenant->name }}</strong> telah berakhir. Silakan hubungi pengelola outlet atau login staf untuk mengaktifkan paket.</p>
                <a href="{{ route('login') }}" class="mt-5 inline-block rounded-xl bg-blue-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Login Staf / Pemilik</a>
            </div>
        @else
        <div class="grid gap-6 lg:grid-cols-12">
            <!-- Left: Menu Catalog -->
            <div class="min-w-0 space-y-4 lg:col-span-7 xl:col-span-8">
                <div class="border-b border-slate-200 pb-4">
                    <h2 class="text-xl font-extrabold tracking-tight text-slate-900">{{ $tenant->name }}@if(! $branch->is_default) — {{ $branch->name }}@endif</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Pilih menu favorit Anda. Harga dan ketersediaan disesuaikan dengan stok {{ $branch->name }}.</p>
                </div>

                <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center sm:justify-between">
                    <input type="text" wire:model.live.debounce.250ms="search" placeholder="Cari kopi, matcha, pastry..." class="w-full max-w-xs rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-sm focus:border-blue-500 focus:bg-white focus:outline-none">
                    <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 sm:flex-wrap sm:overflow-visible sm:pb-0">
                        <button type="button" wire:click="$set('selectedCategoryId', null)" class="shrink-0 whitespace-nowrap rounded-xl px-3 py-1.5 text-xs font-bold transition {{ $selectedCategoryId === null ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Semua</button>
                        @foreach($categories as $cat)
                            <button type="button" wire:click="$set('selectedCategoryId', {{ $cat->id }})" class="shrink-0 whitespace-nowrap rounded-xl px-3 py-1.5 text-xs font-bold transition {{ $selectedCategoryId === $cat->id ? 'bg-blue-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">{{ $cat->name }}</button>
                        @endforeach
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-3">
                    @forelse($products as $product)
                        @php $price = $product->priceForBranch($branch->id); @endphp
                        <div class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xs hover:border-blue-400 hover:shadow-md transition">
                            <div>
                                @if($product->imageUrl())
                                    <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="h-36 w-full object-cover border-b border-slate-100">
                                @endif
                                <div class="p-4 pb-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-1.5 min-w-0">
                                            <span class="truncate rounded-md bg-blue-50 px-2 py-0.5 text-[10px] font-bold text-blue-700">{{ $product->category?->name ?? 'Menu' }}</span>
                                            @if($product->earns_loyalty_point)
                                                <span class="shrink-0 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-700 border border-amber-200">+1 Poin</span>
                                            @endif
                                        </div>
                                        @if($product->variants->isNotEmpty())
                                            <span class="shrink-0 text-[10px] font-medium text-slate-400">{{ $product->variants->count() }} varian</span>
                                        @endif
                                    </div>
                                    <h3 class="mt-2 truncate text-sm font-extrabold text-slate-900">{{ $product->name }}</h3>
                                    @if($product->description)
                                        <p class="mt-1 line-clamp-2 text-xs text-slate-500">{{ $product->description }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-1.5 border-t border-slate-100 px-3 py-2.5 sm:px-4 sm:py-3">
                                <span class="whitespace-nowrap text-xs sm:text-sm font-extrabold text-slate-900">Rp {{ number_format($price, 0, ',', '.') }}</span>
                                <button type="button" wire:click="selectProduct({{ $product->id }})" class="shrink-0 whitespace-nowrap rounded-xl bg-blue-700 px-2.5 py-1.5 text-[11px] sm:px-3.5 sm:text-xs font-bold text-white hover:bg-blue-800 transition">
                                    + Pesan
                                </button>
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-400">
                            Belum ada menu tersedia di cabang ini.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Right: Checkout Cart -->
            <div class="lg:col-span-5 xl:col-span-4">
                <div class="sticky top-20 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h3 id="storefront-cart" class="text-base font-extrabold text-slate-900">Pesanan Anda</h3>
                        <span class="rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">{{ collect($cart)->sum('quantity') }} item</span>
                    </div>

                    @if($errorMessage)
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-semibold text-rose-700">{{ $errorMessage }}</div>
                    @endif

                    <!-- Cart List -->
                    <div class="max-h-56 space-y-2 overflow-y-auto pr-1">
                        @forelse($cart as $row)
                            <div class="flex items-start justify-between gap-2 rounded-xl bg-slate-50 p-3 border border-slate-100">
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-slate-900">{{ $row['name'] }}</div>
                                    @if(!empty($row['addon_names']))
                                        <div class="text-[11px] text-slate-500">+ {{ implode(', ', $row['addon_names']) }}</div>
                                    @endif
                                    <div class="mt-1 text-xs font-semibold text-blue-700">Rp {{ number_format($row['unit_price'], 0, ',', '.') }}</div>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" wire:click="decrementItem('{{ $row['key'] }}')" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-bold">-</button>
                                    <span class="w-5 text-center text-xs font-bold">{{ $row['quantity'] }}</span>
                                    <button type="button" wire:click="incrementItem('{{ $row['key'] }}')" class="flex h-7 w-7 items-center justify-center rounded-lg border border-slate-200 bg-white text-xs font-bold">+</button>
                                </div>
                            </div>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-200 py-7 text-center text-xs text-slate-400">
                                Keranjang Anda kosong. Pilih menu di sebelah kiri.
                            </div>
                        @endforelse
                    </div>

                    <!-- Totals -->
                    <div class="space-y-1.5 border-t border-slate-200 pt-3 text-xs">
                        <div class="flex justify-between text-slate-600"><span>Subtotal</span><span class="font-semibold">Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between text-slate-600"><span>Pajak ({{ $taxPercent }}%)</span><span class="font-semibold">Rp {{ number_format($tax, 0, ',', '.') }}</span></div>
                        <div class="flex justify-between border-t border-slate-100 pt-2 text-base font-extrabold text-slate-900">
                            <span>Total Bayar</span>
                            <span class="text-blue-700">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <!-- Customer Details & Payment -->
                    <form wire:submit="submitOrder" class="space-y-3 border-t border-slate-200 pt-3">
                        <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-slate-100 p-1">
                            @foreach(['take_away' => 'Pickup', 'dine_in' => 'Dine In', 'delivery' => 'Delivery'] as $tKey => $tLabel)
                                <button type="button" wire:click="$set('orderType', '{{ $tKey }}')" class="rounded-lg py-1.5 text-xs font-bold transition {{ $orderType === $tKey ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-600' }}">{{ $tLabel }}</button>
                            @endforeach
                        </div>
                        <input type="text" wire:model="orderNotes" placeholder="Catatan pesanan (opsional, cth: kurang es / tanpa gula)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs text-slate-800 focus:border-blue-500 focus:outline-none">

                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">Status Keanggotaan</label>
                            <div class="grid {{ $loyaltyEnabled ? 'grid-cols-3' : 'grid-cols-2' }} gap-1.5 rounded-xl bg-slate-100 p-1">
                                <button type="button" wire:click="$set('memberMode', 'non_member')" class="rounded-lg py-1.5 text-[11px] font-bold transition {{ $memberMode === 'non_member' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-600' }}">Guest</button>
                                <button type="button" wire:click="$set('memberMode', 'existing_member')" class="rounded-lg py-1.5 text-[11px] font-bold transition {{ $memberMode === 'existing_member' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-600' }}">Sudah Member</button>
                                @if($loyaltyEnabled)
                                    <button type="button" wire:click="$set('memberMode', 'new_member')" class="rounded-lg py-1.5 text-[11px] font-bold transition {{ $memberMode === 'new_member' ? 'bg-white text-blue-700 shadow-2xs' : 'text-slate-600' }}">Daftar Member</button>
                                @endif
                            </div>
                        </div>

                        @if($memberMode === 'existing_member')
                            <div class="space-y-2">
                                <input type="text" wire:model.live.debounce.300ms="memberLookup" required placeholder="Kode Member (C-00002), No. HP, atau Email *" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none">
                                @if($matchedMember)
                                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                                        <div class="font-bold">✓ {{ $matchedMember->name }} ({{ $matchedMember->customer_number }})</div>
                                        @if($loyaltyEnabled)
                                            <div class="text-[11px]">Member Aktif • Saldo Poin: <strong>{{ $matchedMember->pointsBalance() }} pts</strong></div>
                                        @endif
                                    </div>
                                @elseif(trim($memberLookup) !== '')
                                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] font-medium text-rose-700">
                                        Member tidak ditemukan. Cek Kode Member / No. HP / Email atau pilih "Daftar Member".
                                    </div>
                                @else
                                    <div class="text-[11px] text-slate-400">Masukkan kode member, nomor HP, atau email yang sudah terdaftar.</div>
                                @endif
                            </div>
                        @else
                            <input type="text" wire:model="customerName" required placeholder="Nama Lengkap Anda *" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none">
                            @if($memberMode === 'new_member')
                                <input type="text" wire:model="customerPhone" placeholder="No. WhatsApp / HP (opsional)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none">
                                <input type="email" wire:model="customerEmail" placeholder="Email (opsional)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-blue-500 focus:outline-none">
                                @if($loyaltyEnabled)
                                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] font-medium text-amber-800">
                                        Anda akan langsung terdaftar sebagai <strong>Member Loyalty</strong> &amp; memperoleh poin saat pesanan selesai.
                                    </div>
                                @endif
                            @endif
                        @endif

                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500">Metode Pembayaran</label>
                            <div class="grid grid-cols-2 gap-2">
                                @foreach(['qris' => 'QRIS', 'cash' => 'Tunai di Kasir'] as $pmKey => $pmLabel)
                                    <button type="button" wire:click="$set('paymentMethod', '{{ $pmKey }}')" class="rounded-xl border py-2 text-xs font-bold transition {{ $paymentMethod === $pmKey ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">{{ $pmLabel }}</button>
                                @endforeach
                            </div>
                        </div>

                        @if($paymentMethod === 'qris')
                            <div class="rounded-2xl border border-slate-200 bg-slate-50 p-3 text-center space-y-1.5">
                                <div class="text-[11px] font-extrabold text-slate-800">QRIS Statis — {{ $qrisData['merchant_name'] }}</div>
                                @if($qrisData['url'])
                                    <img src="{{ $qrisData['url'] }}" alt="QRIS Statis" class="mx-auto h-36 w-36 rounded-xl border border-slate-200 bg-white object-contain p-1.5">
                                @else
                                    <div class="mx-auto flex h-28 w-28 items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white p-2 text-[10px] text-slate-400">
                                        Scan QRIS di kasir outlet
                                    </div>
                                @endif
                                @if($qrisData['nmid'])
                                    <div class="font-mono text-[10px] text-slate-500">NMID: {{ $qrisData['nmid'] }}</div>
                                @endif
                                <div class="text-[11px] font-bold text-blue-700">Total Scan: Rp {{ number_format($grandTotal, 0, ',', '.') }}</div>
                            </div>
                        @endif

                        <button type="submit" wire:loading.attr="disabled" class="w-full rounded-xl bg-blue-700 py-3 text-sm font-extrabold text-white shadow-sm shadow-blue-200 hover:bg-blue-800 disabled:opacity-50 transition">
                            Buat Pesanan Sekarang
                        </button>
                    </form>
                </div>
            </div>
        </div>
        @endif
    </main>

    @if($isStoreAvailable)
        <!-- Mobile Sticky Bottom Bar -->
        <div class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 px-4 py-3 shadow-lg backdrop-blur-md lg:hidden">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-3">
                <div>
                    <div class="text-[11px] font-semibold text-slate-500">{{ collect($cart)->sum('quantity') }} Item di Keranjang</div>
                    <div class="text-sm font-extrabold text-blue-700">Rp {{ number_format($grandTotal ?? 0, 0, ',', '.') }}</div>
                </div>
                <button type="button" onclick="document.getElementById('storefront-cart')?.scrollIntoView({ behavior: 'smooth' })" class="rounded-xl bg-blue-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-blue-800">
                    Lihat Pesanan ({{ collect($cart)->sum('quantity') }})
                </button>
            </div>
        </div>
    @endif

    <!-- Option Modal -->
    @if($showOptionModal && $modalProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between">
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900">{{ $modalProduct->name }}</h3>
                        <p class="text-xs text-slate-500">Sesuaikan varian dan topping favorit Anda.</p>
                    </div>
                    <button type="button" wire:click="$set('showOptionModal', false)" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>

                @if($modalProduct->variants->isNotEmpty())
                    <div class="mt-4">
                        <div class="mb-2 text-xs font-bold uppercase text-slate-500">Pilih Varian</div>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($modalProduct->variants as $v)
                                <label class="flex cursor-pointer items-center justify-between rounded-xl border p-3 text-xs {{ $modalVariantId == $v->id ? 'border-blue-500 bg-blue-50 text-blue-800' : 'border-slate-200' }}">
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
                        <div class="mb-2 text-xs font-bold uppercase text-slate-500">Tambahan / Addon</div>
                        <div class="space-y-2">
                            @foreach($modalProduct->addons as $addon)
                                <label class="flex cursor-pointer items-center justify-between rounded-xl border border-slate-200 p-2.5 text-xs hover:bg-slate-50">
                                    <div class="flex items-center gap-2">
                                        <input type="checkbox" wire:model="modalAddonIds" value="{{ $addon->id }}" class="rounded text-blue-700">
                                        <span class="font-semibold text-slate-800">{{ $addon->name }}</span>
                                    </div>
                                    <span class="font-bold text-blue-700">+Rp {{ number_format($addon->additional_price, 0, ',', '.') }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" wire:click="$set('showOptionModal', false)" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold">Batal</button>
                    <button type="button" wire:click="confirmProductOptions" class="rounded-xl bg-blue-700 px-5 py-2 text-xs font-bold text-white hover:bg-blue-800">Tambah ke Pesanan</button>
                </div>
            </div>
        </div>
    @endif

    <!-- Order Ticket & Live Status Modal -->
    @if($completedOrder)
        @php
            $statusMeta = match($completedOrder->status) {
                'pending_payment' => ['badge' => 'bg-amber-100 text-amber-800', 'title' => 'Menunggu Validasi Kasir', 'desc' => 'Tunjukkan nomor pesanan ini ke kasir untuk konfirmasi & pembayaran sebelum pesanan diproses.'],
                'paid' => ['badge' => 'bg-sky-100 text-sky-800', 'title' => 'Pembayaran Divalidasi • Sedang Diproses', 'desc' => 'Kasir telah memvalidasi pembayaran Anda. Pesanan sedang disiapkan!'],
                'completed' => ['badge' => 'bg-emerald-100 text-emerald-700', 'title' => 'Pesanan Selesai', 'desc' => 'Pesanan Anda telah selesai dan diserahkan. Terima kasih!'],
                default => ['badge' => 'bg-rose-100 text-rose-700', 'title' => 'Pesanan Dibatalkan', 'desc' => 'Pesanan ini telah dibatalkan oleh kasir.'],
            };
        @endphp
        <div wire:poll.5s class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="text-center">
                    <span class="inline-flex rounded-full px-3 py-1 text-xs font-extrabold {{ $statusMeta['badge'] }}">
                        {{ $statusMeta['title'] }}
                    </span>
                    <h3 class="mt-3 text-xl font-extrabold text-slate-900">{{ $completedOrder->order_number }}</h3>
                    <p class="mt-1 text-xs text-slate-500">{{ $completedOrder->branch->name }} • {{ str_replace('_', ' ', ucfirst($completedOrder->order_type)) }}</p>
                    <p class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">{{ $statusMeta['desc'] }}</p>
                </div>

                <!-- Step Progress -->
                <div class="mt-4 grid grid-cols-3 gap-1.5 text-center text-[10px] font-bold">
                    <div class="rounded-lg py-1.5 {{ in_array($completedOrder->status, ['pending_payment', 'paid', 'completed'], true) ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-400' }}">1. Validasi Kasir</div>
                    <div class="rounded-lg py-1.5 {{ in_array($completedOrder->status, ['paid', 'completed'], true) ? 'bg-sky-100 text-sky-800' : 'bg-slate-100 text-slate-400' }}">2. Diproses</div>
                    <div class="rounded-lg py-1.5 {{ $completedOrder->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">3. Selesai</div>
                </div>

                <div class="mt-4 divide-y divide-slate-100 border-y border-slate-200 py-3 text-xs">
                    @foreach($completedOrder->items as $item)
                        <div class="py-2 flex justify-between">
                            <div>
                                <div class="font-bold text-slate-900">{{ $item->product_name }} × {{ $item->quantity }}</div>
                                @if($item->addons->isNotEmpty())
                                    <div class="text-[11px] text-slate-500">+ {{ $item->addons->pluck('addon_name')->implode(', ') }}</div>
                                @endif
                            </div>
                            <span class="font-bold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3 space-y-1 text-xs">
                    <div class="flex justify-between"><span>Subtotal</span><span>Rp {{ number_format($completedOrder->subtotal, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between"><span>Pajak</span><span>Rp {{ number_format($completedOrder->tax, 0, ',', '.') }}</span></div>
                    <div class="flex justify-between text-sm font-extrabold text-slate-900 pt-1">
                        <span>Total ({{ strtoupper($completedOrder->payments->first()?->payment_method ?? '-') }})</span>
                        <span>Rp {{ number_format($completedOrder->total, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if($completedOrder->status === 'pending_payment' && $completedOrder->payments->first()?->payment_method === 'qris' && $qrisData['url'])
                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-center space-y-1.5">
                        <div class="text-[11px] font-bold text-slate-700">Scan QRIS &amp; Tunjukkan ke Kasir</div>
                        <img src="{{ $qrisData['url'] }}" alt="QRIS Statis" class="mx-auto h-36 w-36 rounded-lg border border-slate-200 bg-white object-contain p-1.5">
                        <div class="text-xs font-extrabold text-blue-700">Rp {{ number_format($completedOrder->total, 0, ',', '.') }}</div>
                    </div>
                @endif

                @if($completedOrder->loyaltyTransactions->isNotEmpty())
                    <div class="mt-3 rounded-xl bg-amber-50 p-2.5 text-center text-xs font-bold text-amber-800">
                        Selamat! Anda mendapatkan +{{ $completedOrder->loyaltyTransactions->sum('amount') }} Poin Loyalty ★
                    </div>
                @endif

                @if($completedOrder->customer)
                    <button type="button"
                            onclick="window.downloadLoyaltyCard({
                                tenantName: @js($completedOrder->tenant?->name ?? $tenant?->name ?? 'Raya POS'),
                                customerName: @js($completedOrder->customer->name),
                                customerNumber: @js($completedOrder->customer->customer_number),
                                phone: @js($completedOrder->customer->phone ?? '-'),
                                points: {{ (int) ($completedOrder->customer->points_balance ?? 0) }},
                                isMember: {{ $completedOrder->customer->is_member ? 'true' : 'false' }}
                            })"
                            class="mt-3 w-full rounded-xl border border-amber-300 bg-amber-50 py-2.5 text-xs font-bold text-amber-800 hover:bg-amber-100 transition">
                        Download Kartu Loyalty (PNG)
                    </button>
                @endif

                <button type="button" wire:click="closeConfirmation" class="mt-5 w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">
                    Pesan Menu Lainnya
                </button>
            </div>
        </div>
    @endif

    <!-- Cek Status Order Modal -->
    @if($showTrackModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-extrabold text-slate-900">Cek Status Pesanan</h3>
                    <button type="button" wire:click="$set('showTrackModal', false)" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>
                <input type="text" wire:model.live.debounce.300ms="trackOrderNumber" placeholder="Masukkan No. Order (cth: {{ $branch->code }}-{{ now()->format('Ymd') }}-0001)" class="w-full rounded-xl border border-slate-200 px-3.5 py-2.5 text-xs font-mono uppercase focus:border-blue-500 focus:outline-none">
                @if($trackedOrder)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="font-extrabold text-slate-900">{{ $trackedOrder->order_number }}</span>
                            <span class="rounded-full px-2.5 py-0.5 font-bold uppercase {{ $trackedOrder->status === 'completed' ? 'bg-emerald-100 text-emerald-700' : ($trackedOrder->status === 'paid' ? 'bg-sky-100 text-sky-800' : ($trackedOrder->status === 'pending_payment' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700')) }}">
                                {{ str_replace('_', ' ', $trackedOrder->status) }}
                            </span>
                        </div>
                        <div class="text-slate-600">Total: <strong>Rp {{ number_format($trackedOrder->total, 0, ',', '.') }}</strong> ({{ $trackedOrder->items->sum('quantity') }} item)</div>
                    </div>
                @elseif(trim($trackOrderNumber) !== '')
                    <div class="text-xs text-slate-500">Nomor pesanan tidak ditemukan di {{ $branch->name }}.</div>
                @endif
            </div>
        </div>
    @endif
</div>
