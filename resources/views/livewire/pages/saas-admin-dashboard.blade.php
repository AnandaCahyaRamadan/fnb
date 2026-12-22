<div class="space-y-6">
    @if ($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
            {{ $errorMessage }}</div>
    @endif

    <!-- Top Context Header -->
    <div class="flex flex-col justify-between gap-4 border-b border-slate-200 pb-5 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-xl font-extrabold tracking-tight text-slate-900">Control Center Internal SaaS Raya POS</h2>
            <p class="mt-0.5 text-sm text-slate-500">{{ $platformAdminCount }} Internal Admin • {{ $totalUsers }} Total
                User • Kelola MRR, tenant, domain, paket, dan billing.</p>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:flex-wrap lg:flex-nowrap shrink-0 gap-2">
            <button type="button" wire:click="syncAllSubscriptions"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-xl border border-blue-200 bg-white px-3.5 py-2 text-xs font-bold text-blue-700 hover:bg-blue-50 transition">
                ↻ Sync Trial/Expired
            </button>
            <button type="button" wire:click="$set('showCreateTenantModal', true)"
                class="inline-flex items-center justify-center whitespace-nowrap rounded-xl bg-blue-700 px-4 py-2 text-xs font-bold text-white shadow-sm hover:bg-blue-800 transition">
                + Onboard Tenant Baru
            </button>
        </div>
    </div>

    @if ($section === 'overview')
        <!-- Platform KPI Grid -->
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Monthly Recurring Revenue (MRR)</div>
                <div class="mt-2 text-2xl font-extrabold text-indigo-700">Rp {{ number_format($mrr, 0, ',', '.') }}
                </div>
                <div class="mt-1 text-xs text-slate-500">Proyeksi ARR: Rp {{ number_format($mrr * 12, 0, ',', '.') }}
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Pendapatan Invoice Lunas</div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-700">Rp
                    {{ number_format($totalSaasRevenue, 0, ',', '.') }}</div>
                <div class="mt-1 text-xs text-amber-600 font-semibold">Pending: Rp
                    {{ number_format($pendingInvoiceTotal, 0, ',', '.') }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Kesehatan Langganan</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">{{ $activeSubsCount }} Aktif</div>
                <div class="mt-1 text-xs text-slate-500">{{ $trialSubsCount }} Trial • {{ $expiredSubsCount }}
                    Expired/Past Due</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">GMV Transaksi Outlet</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">Rp {{ number_format($totalGmv, 0, ',', '.') }}
                </div>
                <div class="mt-1 text-xs text-slate-500">{{ $totalOrders }} order selesai di {{ $totalBranches }}
                    cabang</div>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Top Tenants by GMV -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <div class="mb-4 flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900">Performa Tenant &amp; Peringkat GMV</h3>
                    <button type="button" wire:click="$set('section', 'tenants')"
                        class="text-xs font-semibold text-indigo-600 hover:underline">Kelola Semua Tenant →</button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                            <tr>
                                <th class="pb-2.5">Bisnis</th>
                                <th class="pb-2.5">Paket</th>
                                <th class="pb-2.5 text-center">Cabang / Staf</th>
                                <th class="pb-2.5 text-right">Order</th>
                                <th class="pb-2.5 text-right">Total GMV</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($tenants->sortByDesc('gmv_total') as $t)
                                <tr>
                                    <td class="py-3">
                                        <div class="font-bold text-slate-900">{{ $t->name }}</div>
                                        <div class="text-xs text-slate-400">/{{ $t->slug }}</div>
                                    </td>
                                    <td class="py-3">
                                        <span
                                            class="rounded-lg bg-indigo-50 px-2 py-0.5 text-xs font-bold text-indigo-700">{{ $t->activeSubscription?->plan?->name ?? '-' }}</span>
                                    </td>
                                    <td class="py-3 text-center text-xs text-slate-600">{{ $t->branches_count }} cbg •
                                        {{ $t->users_count }} staf</td>
                                    <td class="py-3 text-right font-semibold">{{ $t->orders_count }}</td>
                                    <td class="py-3 text-right font-extrabold text-emerald-700">Rp
                                        {{ number_format($t->gmv_total ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Plan Distribution & Trial Watchlist -->
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Distribusi Paket SaaS</h3>
                    <div class="space-y-3">
                        @php $maxSubCount = max(1, (int) $plans->max('subscriptions_count')); @endphp
                        @foreach ($plans as $p)
                            <div>
                                <div class="flex justify-between text-xs font-semibold">
                                    <span class="text-slate-800">{{ $p->name }}</span>
                                    <span class="text-indigo-700">{{ $p->subscriptions_count }} tenant</span>
                                </div>
                                <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                    <div class="h-full rounded-full bg-indigo-600"
                                        style="width: {{ round(($p->subscriptions_count / $maxSubCount) * 100) }}%">
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Watchlist Masa Trial</h3>
                    <div class="space-y-2 text-xs">
                        @forelse($expiringTrials as $tr)
                            <div
                                class="flex items-center justify-between rounded-xl border border-amber-200 bg-amber-50/70 px-3 py-2">
                                <div>
                                    <div class="font-bold text-amber-950">{{ $tr?->tenant?->name }}</div>
                                    <div class="text-amber-700">Paket {{ $tr->plan->name }}</div>
                                </div>
                                <div class="text-right font-bold text-amber-800">
                                    {{ $tr->trial_ends_at?->translatedFormat('d F Y') }}
                                </div>
                            </div>
                        @empty
                            <div class="text-slate-400">Tidak ada tenant dalam masa trial.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @elseif($section === 'tenants')
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-bold text-slate-900">Daftar Tenant &amp; Kuota</h3>
                <select wire:model.live="statusFilter"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold text-slate-700">
                    <option value="">Semua Status Tenant</option>
                    <option value="active">Active</option>
                    <option value="suspended">Suspended</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Tenant / Bisnis</th>
                            <th class="px-4 py-3 font-semibold">Kuota Cabang &amp; Staf</th>
                            <th class="px-4 py-3 font-semibold text-right">Order &amp; GMV</th>
                            <th class="px-4 py-3 font-semibold">Paket &amp; Langganan</th>
                            <th class="px-4 py-3 font-semibold">Status Bisnis</th>
                            <th class="px-4 py-3 font-semibold text-right">Aksi Internal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tenants as $t)
                            @php
                                $sub = $t->activeSubscription;
                                $maxBranches = $sub?->plan?->featureValue('max_branches', '∞') ?? '∞';
                                $maxUsers = $sub?->plan?->featureValue('max_users', '∞') ?? '∞';
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ $t->name }}</div>
                                    <div class="text-xs text-slate-400">/{{ $t->slug }} • {{ $t->domains_count }}
                                        domain</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-semibold text-slate-800">{{ $t->branches_count }} /
                                        {{ $maxBranches }} Cabang</div>
                                    <div class="text-slate-500">{{ $t->users_count }} / {{ $maxUsers }} Staf</div>
                                </td>
                                <td class="px-4 py-3 text-right text-xs">
                                    <div class="font-bold text-slate-900">Rp
                                        {{ number_format($t->gmv_total ?? 0, 0, ',', '.') }}</div>
                                    <div class="text-slate-500">{{ $t->orders_count }} order</div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-800">{{ $sub?->plan?->name ?? 'Tanpa Paket' }}
                                    </div>
                                    <div class="text-xs text-slate-500">
                                        <span
                                            class="uppercase font-semibold {{ $sub?->status === 'active' ? 'text-emerald-600' : ($sub?->status === 'trial' ? 'text-amber-600' : 'text-rose-600') }}">{{ $sub?->status ?? '-' }}</span>
                                        @if ($sub?->end_date)
                                            • s/d {{ $sub->end_date->translatedFormat('d F Y') }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $t->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                        {{ strtoupper($t->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <select
                                            wire:change="updateTenantPlanDirect({{ $t->id }}, $event.target.value)"
                                            class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
                                            @foreach ($plans as $pl)
                                                <option value="{{ $pl->id }}" @selected($sub?->plan_id === $pl->id)>
                                                    {{ $pl->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="button" wire:click="toggleTenantStatus({{ $t->id }})"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold {{ $t->status === 'active' ? 'text-rose-600 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                            {{ $t->status === 'active' ? 'Suspend' : 'Aktifkan' }}
                                        </button>
                                        <button type="button" wire:click="deleteTenant({{ $t->id }})"
                                            data-swal-confirm="Hapus permanen tenant {{ $t->name }} beserta seluruh datanya?"
                                            class="rounded-lg bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
</div>
@elseif($section === 'users')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
        <h3 class="mb-3 text-base font-bold text-slate-900">Daftar Pengguna &amp; Admin</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Keanggotaan Tenant</th>
                        <th class="px-4 py-3 text-center">Tipe</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Kontrol</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $u)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-bold text-slate-900">{{ $u->name }}</div>
                                <div class="text-xs text-slate-500">{{ $u->email }}</div>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if ($u->tenants->isEmpty())
                                    <span class="text-slate-400">Internal Platform Only</span>
                                @else
                                    {{ $u->tenants->pluck('name')->implode(', ') }}
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $u->is_platform_admin ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $u->is_platform_admin ? 'SUPER ADMIN' : 'TENANT USER' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $u->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">
                                    {{ $u->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1">
                                <button type="button" wire:click="startEditUser({{ $u->id }})"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-blue-700 hover:bg-blue-50">
                                    Edit
                                </button>
                                <button type="button" wire:click="toggleUserPlatformAdmin({{ $u->id }})"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-indigo-700 hover:bg-indigo-50">
                                    {{ $u->is_platform_admin ? 'Cabut Admin' : 'Jadikan Admin' }}
                                </button>
                                <button type="button" wire:click="toggleUserActive({{ $u->id }})"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold {{ $u->is_active ? 'text-rose-600 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50' }}">
                                    {{ $u->is_active ? 'Blokir' : 'Aktifkan' }}
                                </button>
                                <button type="button" wire:click="deleteUser({{ $u->id }})" data-swal-confirm="Hapus permanen pengguna {{ $u->name }}?"
                                    class="rounded-lg bg-rose-50 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-100">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
        <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Admin Internal SaaS</h3>
        <p class="mb-3 text-xs text-slate-500">Buat akun baru khusus tim internal pengelola platform Raya POS.</p>
        <form wire:submit="createPlatformAdmin" class="space-y-3">
            <input type="text" wire:model="adminName" required placeholder="Nama Lengkap"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            <input type="email" wire:model="adminEmail" required placeholder="Email Internal"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            @error('adminEmail')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
            <input type="password" wire:model="adminPassword" required placeholder="Kata Sandi"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            <button type="submit"
                class="w-full rounded-xl bg-indigo-600 py-2.5 text-xs font-bold text-white hover:bg-indigo-700">Buat
                Platform Admin</button>
        </form>
    </div>
</div>
@elseif($section === 'domains')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white lg:col-span-2">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Domain / Host</th>
                        <th class="px-4 py-3">Tenant</th>
                        <th class="px-4 py-3">Cabang</th>
                        <th class="px-4 py-3 text-center">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($domains as $dom)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs font-bold text-slate-900">
                                @php
                                    $port = request()->getPort();
                                    $portSuffix = $port && !in_array($port, [80, 443], true) ? ':' . $port : '';
                                @endphp
                                <a href="{{ request()->getScheme() }}://{{ $dom->domain }}{{ $portSuffix }}"
                                    target="_blank" class="hover:text-indigo-600">
                                    {{ $dom->domain }} ↗
                                </a>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $dom->tenant?->name }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $dom->branch?->name ?? 'Default' }}
                                ({{ $dom->branch?->code }})</td>
                            <td class="px-4 py-3 text-center">
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $dom->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $dom->is_active ? 'AKTIF' : 'NONAKTIF' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right space-x-1">
                                <button type="button" wire:click="toggleDomain({{ $dom->id }})"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-semibold hover:bg-slate-50">
                                    {{ $dom->is_active ? 'Off' : 'On' }}
                                </button>
                                <button type="button" wire:click="deleteDomain({{ $dom->id }})"
                                    data-swal-confirm="Hapus domain {{ $dom->domain }}?"
                                    class="rounded-lg border border-rose-200 px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
        <h3 class="mb-3 text-base font-bold text-slate-900">Daftarkan Domain Cabang</h3>
        <form wire:submit="createDomain" class="space-y-3">
            <select wire:model="domBranchId" required
                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="">Pilih Tenant &amp; Cabang...</option>
                @foreach ($allBranches as $ab)
                    <option value="{{ $ab->id }}">{{ $ab->tenant?->name }} — {{ $ab->name }}
                        ({{ $ab->code }})</option>
                @endforeach
            </select>
            <input type="text" wire:model="domHostname" required placeholder="cth: cabang2.kopi-senja.localhost"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono">
            @error('domHostname')
                <p class="text-xs text-rose-600">{{ $message }}</p>
            @enderror
            <button type="submit"
                class="w-full rounded-xl bg-indigo-600 py-2.5 text-xs font-bold text-white hover:bg-indigo-700">Simpan
                Domain</button>
        </form>
    </div>
</div>
@elseif($section === 'plans')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-4 lg:col-span-2">
        @foreach ($plans as $plan)
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                @if ($editingPlanId === $plan->id)
                    <form wire:submit="saveEditPlan" class="space-y-3">
                        <div class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Nama Paket</label>
                                <input type="text" wire:model="editPlanName" required placeholder="Nama paket"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Harga (Rp)</label>
                                <input type="number" wire:model="editPlanPrice" required min="0"
                                    placeholder="Harga paket"
                                    class="w-full rounded-xl border border-slate-200 px-3 py-1.5 text-xs">
                            </div>
                            <div>
                                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Siklus Tagihan</label>
                                <select wire:model="editPlanBillingCycle" data-no-select2
                                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                                    <option value="monthly">Monthly</option>
                                    <option value="yearly">Yearly</option>
                                </select>
                            </div>
                        </div>
                        @if ($plan->features->isNotEmpty())
                            <div class="grid gap-2 sm:grid-cols-2 rounded-xl border border-slate-100 bg-slate-50 p-3">
                                @foreach ($plan->features as $feat)
                                    <div>
                                        <label class="mb-1 block text-[10px] font-bold text-slate-600">{{ $feat->feature_key }}</label>
                                        <input type="text" wire:model="editPlanFeatures.{{ $feat->id }}" required
                                            class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs">
                                    </div>
                                @endforeach
                            </div>
                        @endif
                        <div class="flex justify-end gap-1.5">
                            <button type="button" wire:click="$set('editingPlanId', null)"
                                class="rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                            <button type="submit"
                                class="rounded-xl bg-indigo-600 px-4 py-1.5 text-xs font-bold text-white hover:bg-indigo-700">Simpan</button>
                        </div>
                    </form>
                @else
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-base font-extrabold text-slate-900">{{ $plan->name }} <span
                                    class="ml-1 text-xs font-medium text-slate-500">({{ $plan->subscriptions_count }}
                                    tenant)</span></div>
                            <div class="text-sm font-bold text-indigo-700">Rp
                                {{ number_format($plan->price, 0, ',', '.') }} / {{ $plan->billing_cycle }}</div>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="startEditPlan({{ $plan->id }})"
                                class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</button>
                            <button type="button" wire:click="togglePlanActive({{ $plan->id }})"
                                class="rounded-full px-3 py-1 text-xs font-bold {{ $plan->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                {{ $plan->is_active ? 'AKTIF' : 'NONAKTIF' }}
                            </button>
                            <button type="button" wire:click="deletePlan({{ $plan->id }})"
                                data-swal-confirm="Hapus paket {{ $plan->name }} secara permanen?"
                                class="rounded-lg border border-rose-200 px-3 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                        </div>
                    </div>
                @endif

                <div class="mt-3 flex flex-wrap gap-2 border-t border-slate-100 pt-3">
                    @foreach ($plan->features as $feat)
                        <span
                            class="inline-flex items-center gap-1.5 rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1 text-xs text-slate-700">
                            <strong>{{ $feat->feature_key }}</strong>: {{ $feat->feature_value }}
                            <button type="button" wire:click="deletePlanFeature({{ $feat->id }})"
                                class="text-rose-500 hover:text-rose-700 font-bold">×</button>
                        </span>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>

    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Paket SaaS Baru</h3>
            <form wire:submit="createPlan" class="space-y-3">
                <input type="text" wire:model="planName" required placeholder="Nama Paket (cth: Scale)"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <input type="number" wire:model="planPrice" required min="0" placeholder="Harga (Rp)"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <select wire:model="planBillingCycle"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="monthly">Monthly</option>
                    <option value="yearly">Yearly</option>
                </select>
                <button type="submit"
                    class="w-full rounded-xl bg-indigo-600 py-2.5 text-xs font-bold text-white hover:bg-indigo-700">Simpan
                    Paket</button>
            </form>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-base font-bold text-slate-900">Atur Fitur Paket</h3>
            <form wire:submit="savePlanFeature" class="space-y-3">
                <select wire:model="featurePlanId" required
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    <option value="">Pilih Paket...</option>
                    @foreach ($plans as $p)
                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
                <input type="text" wire:model="featureKey" required placeholder="Key (cth: max_branches)"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <input type="text" wire:model="featureValue" required placeholder="Value (cth: 10 atau true)"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <button type="submit"
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 py-2 text-xs font-bold text-slate-800 hover:bg-slate-100">Simpan
                    Fitur</button>
            </form>
        </div>
    </div>
</div>
@elseif($section === 'billing')
<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-base font-bold text-slate-900">Daftar Invoice Langganan</h3>
                <select wire:model.live="invoiceFilter"
                    class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs font-semibold">
                    <option value="">Semua Status</option>
                    <option value="paid">Paid</option>
                    <option value="pending">Pending</option>
                    <option value="failed">Failed</option>
                </select>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-4 py-3">No. Invoice</th>
                            <th class="px-4 py-3">Tenant / Paket</th>
                            <th class="px-4 py-3 text-right">Nominal</th>
                            <th class="px-4 py-3 text-center">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($payments as $pay)
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-900 text-xs">
                                    <div>{{ $pay->invoice_number }}</div>
                                    <div class="text-[11px] font-normal text-slate-400 uppercase">
                                        {{ $pay->payment_method }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-bold text-slate-800">
                                        {{ $pay->subscription?->tenant?->name ?? '-' }}</div>
                                    <div class="text-slate-500">{{ $pay->subscription?->plan?->name ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-slate-900">Rp
                                    {{ number_format($pay->amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $pay->status === 'paid' ? 'bg-emerald-100 text-emerald-700' : ($pay->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') }}">
                                        {{ strtoupper($pay->status) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right space-x-1">
                                    @if ($pay->status === 'pending')
                                        <button type="button" wire:click="markInvoicePaid({{ $pay->id }})"
                                            class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700">Lunas</button>
                                        <button type="button" wire:click="markInvoiceFailed({{ $pay->id }})"
                                            class="rounded-lg border border-rose-200 px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Batal</button>
                                    @else
                                        <span
                                            class="text-xs text-slate-400">{{ $pay->paid_at?->translatedFormat('d F Y') ?? '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-sm text-slate-400">Belum ada
                                    invoice langganan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-base font-bold text-slate-900">Audit Log Perubahan Langganan (Subscription Histories)
            </h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-400">
                        <tr>
                            <th class="pb-2.5">Tenant</th>
                            <th class="pb-2.5">Aksi</th>
                            <th class="pb-2.5">Perubahan Paket</th>
                            <th class="pb-2.5 text-right">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($subHistories as $hist)
                            <tr>
                                <td class="py-2.5 font-bold text-slate-900">{{ $hist->subscription?->tenant?->name }}
                                </td>
                                <td class="py-2.5 font-semibold uppercase text-blue-700">
                                    {{ str_replace('_', ' ', $hist->action) }}</td>
                                <td class="py-2.5 text-slate-500">{{ $hist->oldPlan?->name ?? '-' }} →
                                    {{ $hist->newPlan?->name ?? '-' }}</td>
                                <td class="py-2.5 text-right text-slate-400">
                                    {{ $hist->created_at?->translatedFormat('d F Y H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
        <h3 class="mb-3 text-base font-bold text-slate-900">Terbitkan Invoice Manual</h3>
        <form wire:submit="createManualInvoice" class="space-y-3">
            <select wire:model="invoiceTenantId" required
                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="">Pilih Tenant...</option>
                @foreach ($allTenants as $at)
                    <option value="{{ $at->id }}">{{ $at->name }}
                        ({{ $at->activeSubscription?->plan?->name ?? 'No Plan' }})</option>
                @endforeach
            </select>
            <input type="number" wire:model="invoiceAmount" required min="1000"
                placeholder="Nominal Tagihan (Rp)"
                class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
            <select wire:model="invoiceMethod"
                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="bank_transfer">Bank Transfer</option>
                <option value="qris">QRIS</option>
                <option value="credit_card">Credit Card</option>
                <option value="cash">Cash</option>
            </select>
            <select wire:model="invoiceStatus"
                class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="pending">Pending (Menunggu Bayar)</option>
                <option value="paid">Paid (Langsung Lunas)</option>
            </select>
            <button type="submit"
                class="w-full rounded-xl bg-indigo-600 py-2.5 text-xs font-bold text-white hover:bg-indigo-700">Buat
                Invoice</button>
        </form>
    </div>
</div>

@endif

<!-- Modal Onboard Tenant Baru -->
@if ($showCreateTenantModal)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
        <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Onboard Tenant Baru dari Internal SaaS</h3>
                    <p class="text-xs text-slate-500">Membuat akun Owner, bisnis, cabang utama, domain, COA, dan
                        subscription.</p>
                </div>
                <button type="button" wire:click="$set('showCreateTenantModal', false)"
                    class="text-slate-400 hover:text-slate-700">✕</button>
            </div>

            <form wire:submit="createTenantFromAdmin" class="mt-4 space-y-3">
                <div class="grid gap-3 sm:grid-cols-2">
                    <input type="text" wire:model="newOwnerName" required placeholder="Nama Owner *"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input type="text" wire:model="newOwnerPhone" placeholder="No. HP Owner"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <input type="email" wire:model="newOwnerEmail" required placeholder="Email Login Owner *"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input type="password" wire:model="newOwnerPassword" required placeholder="Password *"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                </div>
                <input type="text" wire:model="newBusinessName" required placeholder="Nama Bisnis / Brand *"
                    class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                <div class="grid gap-3 sm:grid-cols-3">
                    <input type="text" wire:model="newBranchName" required placeholder="Cabang Pertama"
                        class="sm:col-span-2 rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input type="text" wire:model="newBranchCode" required placeholder="Kode (CAB01)"
                        class="rounded-xl border border-slate-200 px-3 py-2 text-xs uppercase">
                </div>
                <select wire:model="newTenantPlanId"
                    class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                    @foreach ($plans as $p)
                        <option value="{{ $p->id }}">{{ $p->name }} (Rp
                            {{ number_format($p->price, 0, ',', '.') }})</option>
                    @endforeach
                </select>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('showCreateTenantModal', false)"
                        class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-indigo-600 px-5 py-2 text-xs font-bold text-white hover:bg-indigo-700">Buat
                        Tenant</button>
                </div>
            </form>
        </div>
    </div>
@endif

<!-- Modal Inspect Detail Tenant -->
@if ($inspectedTenant)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
        <div
            class="w-full max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-xl max-h-[85vh] overflow-y-auto space-y-4">
            <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                <div>
                    <h3 class="text-lg font-extrabold text-slate-900">{{ $inspectedTenant->name }}</h3>
                    <p class="text-xs text-slate-500">Slug: /{{ $inspectedTenant->slug }} •
                        {{ $inspectedTenant->orders_count }} order • {{ $inspectedTenant->products_count }} menu •
                        {{ $inspectedTenant->customers_count }} pelanggan</p>
                </div>
                <button type="button" wire:click="$set('inspectTenantId', null)"
                    class="text-slate-400 hover:text-slate-700">✕</button>
            </div>

            <div>
                <div class="mb-2 text-xs font-bold uppercase text-slate-500">Cabang &amp; Domain
                    ({{ $inspectedTenant->branches->count() }})</div>
                <div class="space-y-2 text-xs">
                    @foreach ($inspectedTenant->branches as $br)
                        <div
                            class="flex flex-wrap items-center justify-between rounded-xl bg-slate-50 px-3 py-2 border border-slate-100">
                            <div>
                                <span class="font-bold text-slate-900">{{ $br->name }}
                                    ({{ $br->code }})</span>
                                <span class="ml-2 text-slate-500">{{ $br->address }}</span>
                            </div>
                            <div class="font-mono text-indigo-700">
                                {{ $br->domains->pluck('domain')->implode(', ') ?: 'Belum ada domain' }}</div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div>
                <div class="mb-2 text-xs font-bold uppercase text-slate-500">Pengguna Terdaftar
                    ({{ $inspectedTenant->users->count() }})</div>
                <div class="grid gap-2 sm:grid-cols-2 text-xs">
                    @foreach ($inspectedTenant->users as $tu)
                        <div class="rounded-xl bg-slate-50 px-3 py-2 border border-slate-100">
                            <div class="font-bold text-slate-900">{{ $tu->name }}</div>
                            <div class="text-slate-500">{{ $tu->email }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endif

<!-- Modal Kelola Paket & Perpanjang Tenant -->
@if ($editingTenant)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 class="text-base font-extrabold text-slate-900">Kelola Langganan — {{ $editingTenant->name }}</h3>
            <form wire:submit="saveTenantSubscription" class="mt-4 space-y-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Paket SaaS</label>
                    <select wire:model="assignPlanId"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                        @foreach ($plans as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} (Rp
                                {{ number_format($p->price, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Status Langganan</label>
                        <select wire:model="assignSubStatus"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                            <option value="trial">Trial</option>
                            <option value="active">Active</option>
                            <option value="past_due">Past Due</option>
                            <option value="expired">Expired</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Durasi (+ Hari)</label>
                        <input type="number" min="1" wire:model="extendDays" placeholder="Contoh: 30"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="$set('editingTenantId', null)"
                        class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold">Batal</button>
                    <button type="submit"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-700">Simpan
                        Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endif

@if ($editingUserId)
    <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4 backdrop-blur-xs">
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h3 class="text-base font-extrabold text-slate-900">Edit Pengguna</h3>
            <form wire:submit="saveEditUser" class="mt-4 space-y-3">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                    <input type="text" wire:model="editUserName" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Email</label>
                    <input type="email" wire:model="editUserEmail" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Password Baru (opsional)</label>
                    <input type="password" wire:model="editUserPassword" placeholder="Kosongkan jika tidak ingin ubah" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" wire:click="cancelEditUser" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="rounded-xl bg-blue-700 px-5 py-2 text-xs font-bold text-white hover:bg-blue-800">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endif
</div>
