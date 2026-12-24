<div class="space-y-6">
    @include('components.loyalty-card-script')

    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        <button type="button" wire:click="$set('tab', 'customers')"
            class="h-[38px] inline-flex items-center rounded-xl px-4 text-xs font-bold transition {{ $tab === 'customers' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Daftar
            Pelanggan &amp; Member</button>
        <button type="button" wire:click="$set('tab', 'loyalty')"
            class="h-[38px] inline-flex items-center gap-1.5 rounded-xl px-4 text-xs font-bold transition {{ $tab === 'loyalty' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">
            <span>Program Loyalty &amp; Penukaran Reward</span>
            @if (!$loyaltyEnabled)
                <span
                    class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-800">Growth+</span>
            @endif
        </button>
    </div>

    @if ($tab === 'customers')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <h3 class="mb-4 text-base font-bold text-slate-900">Pelanggan &amp; Saldo Poin
                    ({{ $customers->count() }})</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                            <tr>
                                <th class="pb-2.5">Kode</th>
                                <th class="pb-2.5">Nama &amp; Kontak</th>
                                <th class="pb-2.5">Status</th>
                                <th class="pb-2.5 text-right">Saldo Poin</th>
                                <th class="pb-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($customers as $c)
                                <tr>
                                    <td class="py-3 text-xs font-semibold text-slate-500">{{ $c->customer_number }}</td>
                                    <td class="py-3">
                                        <div class="font-bold text-slate-900">{{ $c->name }}</div>
                                        <div class="text-xs text-slate-400">{{ $c->phone ?? '-' }}
                                            {{ $c->email ? '• ' . $c->email : '' }}</div>
                                    </td>
                                    <td class="py-3">
                                        <span
                                            class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $c->is_member ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                                            {{ $c->is_member ? 'Member Aktif' : 'Guest' }}
                                        </span>
                                    </td>
                                    <td class="py-3 text-right font-extrabold text-blue-700">
                                        {{ (int) ($c->points_balance ?? 0) }} pts</td>
                                    <td class="py-3 text-right">
                                        <div class="inline-flex items-center justify-end gap-1.5">
                                            <button type="button"
                                                onclick="window.downloadLoyaltyCard({
                                                        tenantName: @js(app(\App\Services\TenantContextService::class)->tenant()?->name ?? 'Raya POS'),
                                                        customerName: @js($c->name),
                                                        customerNumber: @js($c->customer_number),
                                                        phone: @js($c->phone ?? '-'),
                                                        points: {{ (int) ($c->points_balance ?? 0) }},
                                                        isMember: {{ $c->is_member ? 'true' : 'false' }}
                                                    })"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                                Kartu Loyalty
                                            </button>
                                            @if (!$c->is_member)
                                                <button type="button" wire:click="activateMember({{ $c->id }})"
                                                    class="rounded-lg bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 hover:bg-blue-100">Upgrade
                                                    Member</button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Pelanggan</h3>
                <form wire:submit="createCustomer" class="space-y-3">
                    <input type="text" wire:model="custName" required placeholder="Nama lengkap"
                        class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="text" wire:model="custPhone" placeholder="No. Telepon"
                        class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="email" wire:model="custEmail" placeholder="Email (opsional)"
                        class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                    <label class="flex items-center gap-2 text-xs font-medium text-slate-700">
                        <input type="checkbox" wire:model="custIsMember" class="rounded text-blue-700">
                        <span>Aktifkan sebagai Member Loyalty</span>
                    </label>
                    <button type="submit"
                        class="h-[38px] w-full rounded-xl bg-blue-700 text-xs font-bold text-white hover:bg-blue-800">Simpan
                        Pelanggan</button>
                </form>
            </div>
        </div>
    @elseif(!$loyaltyEnabled)
        <div class="mx-auto max-w-xl rounded-2xl border border-amber-200 bg-white p-8 text-center shadow-2xs">
            <div
                class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700 font-extrabold">
                ★</div>
            <h3 class="mt-4 text-lg font-extrabold text-slate-900">Program Loyalty &amp; Reward Terkunci</h3>
            <p class="mt-2 text-sm text-slate-600">Paket langganan Anda saat ini tidak mencakup modul Loyalty Poin &amp;
                Penukaran Reward. Upgrade ke paket <strong>Growth</strong> atau <strong>Enterprise</strong> untuk
                mengaktifkan fitur ini.</p>
            <a href="{{ route('subscription') }}" wire:navigate
                class="mt-5 inline-block rounded-xl bg-blue-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Lihat
                &amp; Upgrade Paket</a>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <!-- Event Switcher & Buat Event Baru -->
                <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-3">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Daftar Event
                                Loyalty</span>
                            <span class="text-[11px] text-slate-400">{{ $programs->count() }} Event</span>
                        </div>
                        <div class="divide-y divide-slate-100 rounded-xl border border-slate-200 overflow-hidden">
                            @forelse ($programs as $pg)
                                <div
                                    class="flex w-full items-center justify-between gap-3 px-3.5 py-2.5 transition {{ $program?->id === $pg->id ? 'bg-blue-50/80' : 'bg-white hover:bg-slate-50' }}">
                                    <button type="button" wire:click="selectProgram({{ $pg->id }})"
                                        class="min-w-0 flex-1 text-left">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="truncate text-xs font-bold {{ $program?->id === $pg->id ? 'text-blue-700' : 'text-slate-800' }}">{{ $pg->name }}</span>
                                            @if ($program?->id === $pg->id)
                                                <span
                                                    class="rounded bg-blue-700 px-1.5 py-0.5 text-[10px] font-bold text-white">Dipilih</span>
                                            @endif
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-slate-500">
                                            <span
                                                class="font-semibold text-slate-600">{{ $pg->branch?->name ?? 'Semua Cabang' }}</span>
                                            <span>•</span>
                                            @if ($pg->starts_at || $pg->ends_at)
                                                {{ $pg->starts_at?->translatedFormat('d F Y') ?? '...' }} –
                                                {{ $pg->ends_at?->translatedFormat('d F Y') ?? '...' }}
                                            @else
                                                Tanpa batas waktu
                                            @endif
                                        </div>
                                    </button>
                                    <div class="flex shrink-0 items-center gap-2">
                                        <span
                                            class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $pg->isCurrentlyRunning() ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                            {{ $pg->isCurrentlyRunning() ? 'Berlangsung' : 'Nonaktif / Berakhir' }}
                                        </span>
                                        <button type="button" wire:click="deleteProgram({{ $pg->id }})"
                                            data-swal-confirm="Hapus event {{ $pg->name }} beserta reward-nya?"
                                            class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                    </div>
                                </div>
                            @empty
                                <div class="bg-white px-4 py-5 text-center text-xs text-slate-400">
                                    Belum ada event loyalty. Buat event baru di bawah.
                                </div>
                            @endforelse
                        </div>
                    </div>
                    <form wire:submit="createEvent"
                        class="grid grid-cols-1 gap-2.5 border-t border-slate-100 pt-3 sm:grid-cols-12">
                        <div class="{{ $isOwner ? 'sm:col-span-7' : 'sm:col-span-12' }}">
                            <input type="text" wire:model="newEventName" required
                                placeholder="Nama Event Baru (cth: Promo Ramadhan)"
                                class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        </div>
                        @if ($isOwner)
                            <div class="sm:col-span-5">
                                <select wire:model="newEventBranchId"
                                    class="w-full rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                    <option value="">Semua Cabang</option>
                                    @foreach ($branches as $br)
                                        <option value="{{ $br->id }}">{{ $br->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                        <div class="sm:col-span-4">
                            <input type="date" wire:model="newEventStartsAt" placeholder="Mulai"
                                class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        </div>
                        <div class="sm:col-span-4">
                            <input type="date" wire:model="newEventEndsAt" placeholder="Selesai"
                                class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        </div>
                        <div class="sm:col-span-4">
                            <button type="submit"
                                class="h-[38px] w-full rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Buat
                                Event</button>
                        </div>
                    </form>
                </div>

                @if ($program)
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">{{ $program?->name ?? 'Program Loyalty' }}
                            </h3>
                            <p class="text-xs text-slate-500">Aturan: 1 Poin setiap kelipatan belanja Rp
                                {{ number_format($program?->target_amount ?? 10000, 0, ',', '.') }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-full px-3 py-1 text-xs font-bold {{ $program?->isCurrentlyRunning() ?? false ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $program?->isCurrentlyRunning() ?? false ? 'Aktif' : 'Nonaktif / Berakhir' }}
                            </span>
                            <button type="button" wire:click="toggleProgramActive"
                                class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50">
                                {{ $program?->is_active ?? false ? 'Matikan Event' : 'Aktifkan Event' }}
                            </button>
                        </div>
                    </div>

                    <form wire:submit="saveEventPeriod" style="align-items: end;"
                        class="mt-3 grid grid-cols-1 items-end gap-2.5 border-t border-slate-100 pt-3 sm:grid-cols-3">
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Mulai Event</label>
                            <input type="date" wire:model="eventStartsAt"
                                class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-semibold text-slate-500">Selesai Event</label>
                            <input type="date" wire:model="eventEndsAt"
                                class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        </div>
                        <div>
                            <button type="submit"
                                class="h-[38px] w-full rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Simpan
                                Periode</button>
                        </div>
                    </form>
                    @if ($program?->starts_at || $program?->ends_at)
                        <p class="mt-2 text-[11px] text-slate-500">Aktif:
                            {{ $program->starts_at?->translatedFormat('d F Y') ?? 'Kapan saja' }} –
                            {{ $program->ends_at?->translatedFormat('d F Y') ?? 'Tanpa batas' }}</p>
                    @endif

                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($program?->rewards ?? [] as $rw)
                            <div
                                class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-slate-900">{{ $rw->name }}</div>
                                    <div class="text-xs text-slate-500">Syarat: {{ $rw->required_amount }} poin</div>
                                    @if ($rw->product)
                                        <div class="mt-1">
                                            <span
                                                class="inline-flex items-center rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700">Stok:
                                                {{ $rw->product->name }}</span>
                                        </div>
                                    @endif
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <span
                                        class="whitespace-nowrap rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-extrabold text-amber-800">{{ $rw->required_amount }}
                                        pts</span>
                                    <button type="button" wire:click="deleteReward({{ $rw->id }})"
                                        data-swal-confirm="Hapus reward {{ $rw->name }}?"
                                        class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Histori Transaksi Poin</h3>
                    <div data-datatable-list="1" class="space-y-2 text-xs">
                        @foreach ($transactions as $tx)
                            <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $tx->customer->name }}</div>
                                    <div class="text-slate-500">{{ $tx->description }}</div>
                                </div>
                                <span
                                    class="font-extrabold {{ $tx->amount >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">{{ $tx->amount >= 0 ? '+' : '' }}{{ $tx->amount }}
                                    pts</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                @include('components.loyalty-card-script')
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Tukar Reward Member</h3>
                    <form wire:submit="redeem" class="space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Pilih Member</label>
                            <select wire:model="redeemCustomerId" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih Member...</option>
                                @foreach ($customers->where('is_member', true) as $m)
                                    <option value="{{ $m->id }}">{{ $m->name }}
                                        ({{ (int) ($m->points_balance ?? 0) }} pts)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Pilih Reward</label>
                            <select wire:model="redeemRewardId" required
                                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih Hadiah...</option>
                                @foreach ($program?->rewards ?? [] as $rw)
                                    <option value="{{ $rw->id }}">{{ $rw->name }}
                                        ({{ $rw->required_amount }} pts)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            class="h-[38px] w-full rounded-xl bg-blue-700 text-xs font-bold text-white hover:bg-blue-800">Proses
                            Penukaran</button>
                    </form>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Katalog Reward</h3>
                    <form wire:submit="createReward" class="space-y-3">
                        <input type="text" wire:model="rewardName" required placeholder="Nama Reward"
                            class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        <input type="number" wire:model="rewardPoints" required min="1"
                            placeholder="Poin dibutuhkan"
                            class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        <select wire:model="rewardProductId"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Tanpa Produk (Voucher / Poin Saja)</option>
                            @foreach ($products as $prod)
                                <option value="{{ $prod->id }}">Potong Stok: {{ $prod->name }}</option>
                            @endforeach
                        </select>
                        <button type="submit"
                            class="h-[38px] w-full rounded-xl bg-blue-700 text-xs font-bold text-white hover:bg-blue-800">Tambah
                            Reward</button>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
