<div class="space-y-6">
    @if ($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
            {{ $errorMessage }}</div>
    @endif

    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        <button type="button" wire:click="$set('tab', 'branches')"
            class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'branches' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Cabang
            &amp; Meja ({{ $branches->count() }})</button>
        <button type="button" wire:click="$set('tab', 'staff')"
            class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'staff' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Staf
            &amp; Role RBAC</button>
        <button type="button" wire:click="$set('tab', 'shifts')"
            class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'shifts' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Shift
            &amp; Jadwal</button>
        <button type="button" wire:click="$set('tab', 'config')"
            class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'config' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">Pajak,
            QRIS &amp; Stok</button>
    </div>

    @if ($tab === 'branches')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h3 class="mb-4 text-base font-bold text-slate-900">Daftar Cabang &amp; Domain {{ $tenant?->name }}</h3>
                <div class="space-y-3">
                    @foreach ($branches as $b)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <div class="text-sm font-bold text-slate-900">{{ $b->name }} <span
                                            class="ml-1 rounded-md bg-blue-100 px-2 py-0.5 text-[11px] text-blue-700">{{ $b->code }}</span>
                                    </div>
                                    <div class="text-xs text-slate-500">{{ $b->address ?? 'Belum ada alamat' }}</div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($tenant)
                                        <a href="{{ route('storefront.branch', ['tenantSlug' => $tenant->slug, 'branchCode' => $b->code]) }}"
                                            target="_blank"
                                            class="rounded-lg border border-blue-200 bg-white px-2.5 py-1 text-xs font-bold text-blue-700 hover:bg-blue-50">Buka
                                            Storefront ↗</a>
                                    @endif
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $b->is_default ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                        {{ $b->is_default ? 'Cabang Utama' : 'Cabang' }}
                                    </span>
                                    @if (!$b->is_default)
                                        <button type="button" wire:click="deleteBranch({{ $b->id }})"
                                            data-swal-confirm="Hapus cabang {{ $b->name }}?"
                                            class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                    @endif
                                </div>
                            </div>
                            @if ($b->domains->isNotEmpty())
                                <div class="flex flex-wrap gap-1.5 border-t border-slate-200/70 pt-2">
                                    @foreach ($b->domains as $dom)
                                        @php
                                            $port = request()->getPort();
                                            $portSuffix = $port && !in_array($port, [80, 443], true) ? ':' . $port : '';
                                        @endphp
                                        <div
                                            class="inline-flex items-center gap-1.5 rounded-lg border {{ $dom->is_active ? 'border-emerald-200 bg-white' : 'border-slate-200 bg-slate-100 opacity-60' }} px-2.5 py-1 text-xs">
                                            <a href="{{ request()->getScheme() }}://{{ $dom->domain }}{{ $portSuffix }}"
                                                target="_blank"
                                                class="font-mono font-bold text-slate-800 hover:text-blue-700">
                                                {{ $dom->domain }} ↗
                                            </a>
                                            <span
                                                class="text-[10px] font-semibold {{ $dom->is_active ? 'text-emerald-600' : 'text-slate-500' }}">
                                                ({{ $dom->is_active ? 'aktif' : 'nonaktif' }})
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="border-t border-slate-200/70 pt-2 text-[11px] text-slate-500">
                                    Belum ada domain terdaftar (aktivasi domain cabang hanya melalui Admin SaaS).
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
                </div>

                <!-- Master Meja -->
                <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Master Meja ({{ $branch?->name ?? 'Cabang' }})</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Daftar meja yang tersedia untuk order Dine In dan penggabungan Open Bill.</p>
                    </div>
                    <form wire:submit="createTable" class="mt-4 flex flex-wrap gap-2">
                        <input type="text" wire:model="tableName" placeholder="Nama Meja (cth: Meja 1, VIP 2)" required
                            class="h-[38px] flex-1 min-w-[200px] rounded-xl border border-slate-200 px-3 text-xs">
                        <button type="submit"
                            class="h-[38px] rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Tambah Meja</button>
                    </form>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @forelse($diningTables as $tbl)
                            <div
                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs">
                                <span class="font-bold text-slate-900">{{ $tbl->name }}</span>
                                <button type="button" wire:click="toggleTable({{ $tbl->id }})"
                                    class="rounded px-1.5 py-0.5 text-[10px] font-bold {{ $tbl->is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-600' }}">
                                    {{ $tbl->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                                <button type="button" wire:click="deleteTable({{ $tbl->id }})"
                                    data-swal-confirm="Hapus meja ini?"
                                    class="text-rose-600 font-bold hover:text-rose-800">×</button>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">Belum ada meja. Tambahkan meja di atas.</p>
                        @endforelse
                    </div>
                </div>
            </div>
            <div class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Cabang Baru</h3>
                    <form wire:submit="createBranch" class="space-y-3">
                        <input type="text" wire:model="branchName" required
                            placeholder="Nama Cabang (cth: Cabang Malang)"
                            class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        <input type="text" wire:model="branchCode" required placeholder="Kode Cabang (cth: MLG01)"
                            class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs uppercase">
                        <input type="text" wire:model="branchAddress" placeholder="Alamat lengkap"
                            class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                        <button type="submit"
                            class="h-[38px] w-full rounded-xl bg-blue-700 text-xs font-bold text-white hover:bg-blue-800">Tambah
                            Cabang</button>
                    </form>
                </div>
            </div>
        </div>
    @elseif($tab === 'staff')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="space-y-6 lg:col-span-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-base font-bold text-slate-900">Daftar Staf &amp; Cakupan Cabang</h3>
                    <div class="divide-y divide-slate-100 text-sm">
                        @foreach ($staffRoles as $ur)
                            <div class="flex items-center justify-between py-2.5">
                                <div>
                                    <div class="font-bold text-slate-900">{{ $ur->user->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $ur->user->email }}</div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <div class="text-right">
                                        <span
                                            class="rounded-lg bg-blue-50 px-2.5 py-0.5 text-xs font-bold text-blue-700">{{ $ur->role->name }}</span>
                                        <div class="mt-0.5 text-[11px] text-slate-400">
                                            {{ $ur->branch?->name ?? 'Semua Cabang Tenant' }}</div>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <button type="button" wire:click="editStaff({{ $ur->id }})"
                                            class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Edit</button>
                                        @if (!($ur->user_id === auth()->id() && $ur->role->name === 'Owner'))
                                            <button type="button" wire:click="removeStaffRole({{ $ur->id }})"
                                                data-swal-confirm="Hapus staf {{ $ur->user->name }} ({{ $ur->role->name }})?"
                                                class="rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Matriks Role &amp; Permissions
                                ({{ $tenant?->name }})</h3>
                            <p class="text-xs text-slate-500">Centang hak akses untuk mengatur menu sidebar dan izin
                                akses masing-masing role di tenant ini.</p>
                        </div>
                        <button type="button" wire:click="openCreateRoleModal"
                            class="rounded-xl bg-blue-700 px-3.5 py-2 text-xs font-bold text-white hover:bg-blue-800">Buat
                            Role Baru</button>
                    </div>
                    <div class="space-y-3">
                        @foreach ($roles as $role)
                            <div class="rounded-xl border border-slate-200/70 bg-slate-50 p-3.5">
                                <div class="flex items-center justify-between">
                                    <div class="text-xs font-extrabold text-slate-900">{{ $role->name }}</div>
                                    @if ($role->name === 'Owner')
                                        <span
                                            class="rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Akses
                                            Penuh</span>
                                    @else
                                        <button type="button" wire:click="deleteRole({{ $role->id }})"
                                            data-swal-confirm="Hapus role {{ $role->name }} secara permanen?"
                                            class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-[11px] font-bold text-rose-600 hover:bg-rose-50">
                                            Hapus Role
                                        </button>
                                    @endif
                                </div>
                                <div class="mt-2.5 grid gap-1.5 sm:grid-cols-2">
                                    @foreach ($allPermissions as $perm)
                                        @php $hasPerm = $role->name === 'Owner' || $role->permissions->contains('id', $perm->id); @endphp
                                        <label
                                            class="flex items-center gap-2 rounded-lg bg-white border border-slate-200/80 px-2.5 py-1.5 text-[11px] {{ $role->name === 'Owner' ? 'opacity-70' : 'cursor-pointer hover:border-blue-300' }}">
                                            <input type="checkbox" @checked($hasPerm)
                                                @disabled($role->name === 'Owner')
                                                wire:click="toggleRolePermission({{ $role->id }}, {{ $perm->id }})"
                                                class="rounded text-blue-700">
                                            <span class="font-medium text-slate-700">{{ $perm->display_name }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Undang / Tambah Staf</h3>
                <form wire:submit="addStaff" class="flex flex-col gap-3">
                    <input type="text" wire:model="staffName" required placeholder="Nama Lengkap"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input type="email" wire:model="staffEmail" required placeholder="Email Login"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input type="text" wire:model="staffPhone" placeholder="No. HP"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input type="password" wire:model="staffPassword" required placeholder="Password awal"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <div>
                        <select wire:model="staffRoleId" required
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Pilih Role...</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <select wire:model="staffBranchId"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Akses Semua Cabang</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}">Khusus {{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit"
                        class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Simpan
                        Staf</button>
                </form>
            </div>
        </div>
    @elseif($tab === 'shifts')
        <div class="space-y-6">
            <!-- Pengaturan Shift Pegawai -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Pengaturan Shift Pegawai
                            ({{ $branch?->name ?? 'Semua Cabang' }})</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Atur jadwal shift untuk absensi pegawai. Pegawai yang absen melewati jam mulai shift otomatis tercatat terlambat.</p>
                    </div>
                </div>

                <form wire:submit="createShift" class="mt-4 grid gap-3 sm:grid-cols-4">
                    <input type="text" wire:model="shiftName" placeholder="Nama Shift (cth: Shift Pagi)" required
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="time" wire:model="shiftStart" required
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="time" wire:model="shiftEnd" required
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <button type="submit"
                        class="h-[38px] rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Tambah
                        Shift</button>
                </form>

                <div class="mt-4 divide-y divide-slate-100">
                    @forelse($shifts as $s)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-2.5">
                            <div>
                                <span class="text-sm font-bold text-slate-900">{{ $s->name }}</span>
                                <span
                                    class="ml-2 rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-mono font-semibold text-slate-700">
                                    {{ substr($s->start_time, 0, 5) }} — {{ substr($s->end_time, 0, 5) }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="toggleShift({{ $s->id }})"
                                    class="rounded-lg px-2.5 py-1 text-xs font-bold {{ $s->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                                <button type="button" wire:click="deleteShift({{ $s->id }})"
                                    data-swal-confirm="Hapus shift ini?"
                                    class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-slate-400">Belum ada shift. Tambahkan shift di atas agar pegawai bisa memilih shift saat absen.</p>
                    @endforelse
                </div>
            </div>

            <!-- Jadwal Shift Mingguan (Senin - Minggu) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h3 class="text-base font-bold text-slate-900">Jadwal Shift Mingguan (Senin – Minggu)</h3>
                <p class="mt-0.5 text-xs text-slate-500">Atur pembagian pegawai per hari untuk setiap shift atau jadwal Off (libur).</p>

                <form wire:submit="assignSchedule" class="mt-4 mb-5 grid grid-cols-1 gap-2.5 sm:grid-cols-5">
                    <select wire:model="scheduleShiftId"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                        <option value="off">Off (Libur)</option>
                        @foreach ($shifts as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}
                                ({{ substr($s->start_time, 0, 5) }}-{{ substr($s->end_time, 0, 5) }})</option>
                        @endforeach
                    </select>
                    <select wire:model="scheduleDay"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                        @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $dNum => $dName)
                            <option value="{{ $dNum }}">{{ $dName }}</option>
                        @endforeach
                    </select>
                    <select wire:model="scheduleUserId" required
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                        <option value="">-- Pilih Pegawai --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" wire:model="scheduleNote" placeholder="Catatan (cth: Split 12.00)"
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <button type="submit"
                        class="h-[38px] rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Tambah ke Jadwal</button>
                </form>

                @php
                    $days = [
                        1 => 'Senin',
                        2 => 'Selasa',
                        3 => 'Rabu',
                        4 => 'Kamis',
                        5 => 'Jumat',
                        6 => 'Sabtu',
                        7 => 'Minggu',
                    ];
                @endphp
                <div class="mt-4 overflow-x-auto">
                    <table data-no-datatable class="w-full min-w-[720px] border-collapse border border-slate-200 text-xs">
                        <thead>
                            <tr class="bg-slate-50">
                                @foreach ($days as $dName)
                                    <th class="border border-slate-200 px-3 py-2 text-center font-bold text-slate-700">
                                        {{ $dName }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shifts as $s)
                                <tr class="bg-blue-50/50">
                                    <td colspan="7"
                                        class="border border-slate-200 px-3 py-1.5 text-center font-bold text-blue-900">
                                        {{ $s->name }} ({{ substr($s->start_time, 0, 5) }} –
                                        {{ substr($s->end_time, 0, 5) }})
                                    </td>
                                </tr>
                                <tr>
                                    @foreach ($days as $dNum => $dName)
                                        @php $cellItems = $shiftSchedules->where('shift_id', $s->id)->where('day_of_week', $dNum); @endphp
                                        <td class="border border-slate-200 p-2 align-top">
                                            <div class="space-y-1">
                                                @forelse($cellItems as $item)
                                                    <div
                                                        class="flex items-start justify-between gap-1 rounded-lg bg-slate-50 px-2 py-1">
                                                        <div>
                                                            <div class="font-bold text-slate-800">
                                                                {{ $item->user?->name }}</div>
                                                            @if ($item->note)
                                                                <div class="text-[10px] text-slate-500">
                                                                    {{ $item->note }}</div>
                                                            @endif
                                                        </div>
                                                        <button type="button"
                                                            wire:click="removeSchedule({{ $item->id }})"
                                                            class="text-[10px] font-bold text-rose-500 hover:text-rose-700">×</button>
                                                    </div>
                                                @empty
                                                    <span class="text-slate-300">-</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-amber-50/70">
                                <td colspan="7"
                                    class="border border-slate-200 px-3 py-1.5 text-center font-bold text-amber-900">
                                    Off (Libur)</td>
                            </tr>
                            <tr>
                                @foreach ($days as $dNum => $dName)
                                    @php $offItems = $shiftSchedules->whereNull('shift_id')->where('day_of_week', $dNum); @endphp
                                    <td class="border border-slate-200 p-2 align-top">
                                        <div class="space-y-1">
                                            @forelse($offItems as $item)
                                                <div
                                                    class="flex items-start justify-between gap-1 rounded-lg bg-amber-50/50 px-2 py-1">
                                                    <div class="font-bold text-slate-800">{{ $item->user?->name }}</div>
                                                    <button type="button"
                                                        wire:click="removeSchedule({{ $item->id }})"
                                                        class="text-[10px] font-bold text-rose-500 hover:text-rose-700">×</button>
                                                </div>
                                            @empty
                                                <span class="text-slate-300">-</span>
                                            @endforelse
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @elseif($tab === 'shifts')
        <div class="space-y-6">
            <!-- Pengaturan Shift Pegawai -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Pengaturan Shift Pegawai
                            ({{ $branch?->name ?? 'Semua Cabang' }})</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Atur jadwal shift untuk absensi pegawai. Pegawai yang absen melewati jam mulai shift otomatis tercatat terlambat.</p>
                    </div>
                </div>

                <form wire:submit="createShift" class="mt-4 grid gap-3 sm:grid-cols-4">
                    <input type="text" wire:model="shiftName" placeholder="Nama Shift (cth: Shift Pagi)" required
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="time" wire:model="shiftStart" required
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <input type="time" wire:model="shiftEnd" required
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <button type="submit"
                        class="h-[38px] rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Tambah
                        Shift</button>
                </form>

                <div class="mt-4 divide-y divide-slate-100">
                    @forelse($shifts as $s)
                        <div class="flex flex-wrap items-center justify-between gap-3 py-2.5">
                            <div>
                                <span class="text-sm font-bold text-slate-900">{{ $s->name }}</span>
                                <span
                                    class="ml-2 rounded-lg bg-slate-100 px-2 py-0.5 text-xs font-mono font-semibold text-slate-700">
                                    {{ substr($s->start_time, 0, 5) }} — {{ substr($s->end_time, 0, 5) }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" wire:click="toggleShift({{ $s->id }})"
                                    class="rounded-lg px-2.5 py-1 text-xs font-bold {{ $s->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                                <button type="button" wire:click="deleteShift({{ $s->id }})"
                                    data-swal-confirm="Hapus shift ini?"
                                    class="rounded-lg border border-rose-200 bg-white px-2.5 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-slate-400">Belum ada shift. Tambahkan shift di atas agar pegawai bisa memilih shift saat absen.</p>
                    @endforelse
                </div>
            </div>

            <!-- Jadwal Shift Mingguan (Senin - Minggu) -->
            <div class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6">
                <h3 class="text-base font-bold text-slate-900">Jadwal Shift Mingguan (Senin – Minggu)</h3>
                <p class="mt-0.5 text-xs text-slate-500">Atur pembagian pegawai per hari untuk setiap shift atau jadwal Off (libur).</p>

                <form wire:submit="assignSchedule" class="mt-4 mb-5 grid grid-cols-1 gap-2.5 sm:grid-cols-5">
                    <select wire:model="scheduleShiftId"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                        <option value="off">Off (Libur)</option>
                        @foreach ($shifts as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}
                                ({{ substr($s->start_time, 0, 5) }}-{{ substr($s->end_time, 0, 5) }})</option>
                        @endforeach
                    </select>
                    <select wire:model="scheduleDay"
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                        @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $dNum => $dName)
                            <option value="{{ $dNum }}">{{ $dName }}</option>
                        @endforeach
                    </select>
                    <select wire:model="scheduleUserId" required
                        class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold">
                        <option value="">-- Pilih Pegawai --</option>
                        @foreach ($employees as $emp)
                            <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                        @endforeach
                    </select>
                    <input type="text" wire:model="scheduleNote" placeholder="Catatan (cth: Split 12.00)"
                        class="h-[38px] rounded-xl border border-slate-200 px-3 text-xs">
                    <button type="submit"
                        class="h-[38px] rounded-xl bg-blue-700 px-4 text-xs font-bold text-white hover:bg-blue-800">Tambah ke Jadwal</button>
                </form>

                @php
                    $days = [
                        1 => 'Senin',
                        2 => 'Selasa',
                        3 => 'Rabu',
                        4 => 'Kamis',
                        5 => 'Jumat',
                        6 => 'Sabtu',
                        7 => 'Minggu',
                    ];
                @endphp
                <div class="mt-4 overflow-x-auto">
                    <table data-no-datatable class="w-full min-w-[720px] border-collapse border border-slate-200 text-xs">
                        <thead>
                            <tr class="bg-slate-50">
                                @foreach ($days as $dName)
                                    <th class="border border-slate-200 px-3 py-2 text-center font-bold text-slate-700">
                                        {{ $dName }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($shifts as $s)
                                <tr class="bg-blue-50/50">
                                    <td colspan="7"
                                        class="border border-slate-200 px-3 py-1.5 text-center font-bold text-blue-900">
                                        {{ $s->name }} ({{ substr($s->start_time, 0, 5) }} –
                                        {{ substr($s->end_time, 0, 5) }})
                                    </td>
                                </tr>
                                <tr>
                                    @foreach ($days as $dNum => $dName)
                                        @php $cellItems = $shiftSchedules->where('shift_id', $s->id)->where('day_of_week', $dNum); @endphp
                                        <td class="border border-slate-200 p-2 align-top">
                                            <div class="space-y-1">
                                                @forelse($cellItems as $item)
                                                    <div
                                                        class="flex items-start justify-between gap-1 rounded-lg bg-slate-50 px-2 py-1">
                                                        <div>
                                                            <div class="font-bold text-slate-800">
                                                                {{ $item->user?->name }}</div>
                                                            @if ($item->note)
                                                                <div class="text-[10px] text-slate-500">
                                                                    {{ $item->note }}</div>
                                                            @endif
                                                        </div>
                                                        <button type="button"
                                                            wire:click="removeSchedule({{ $item->id }})"
                                                            class="text-[10px] font-bold text-rose-500 hover:text-rose-700">×</button>
                                                    </div>
                                                @empty
                                                    <span class="text-slate-300">-</span>
                                                @endforelse
                                            </div>
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr class="bg-amber-50/70">
                                <td colspan="7"
                                    class="border border-slate-200 px-3 py-1.5 text-center font-bold text-amber-900">
                                    Off (Libur)</td>
                            </tr>
                            <tr>
                                @foreach ($days as $dNum => $dName)
                                    @php $offItems = $shiftSchedules->whereNull('shift_id')->where('day_of_week', $dNum); @endphp
                                    <td class="border border-slate-200 p-2 align-top">
                                        <div class="space-y-1">
                                            @forelse($offItems as $item)
                                                <div
                                                    class="flex items-start justify-between gap-1 rounded-lg bg-amber-50/50 px-2 py-1">
                                                    <div class="font-bold text-slate-800">{{ $item->user?->name }}</div>
                                                    <button type="button"
                                                        wire:click="removeSchedule({{ $item->id }})"
                                                        class="text-[10px] font-bold text-rose-500 hover:text-rose-700">×</button>
                                                </div>
                                            @empty
                                                <span class="text-slate-300">-</span>
                                            @endforelse
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <form wire:submit="saveSettings" class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6 space-y-4 h-fit">
                <h3 class="text-base font-bold text-slate-900">Pengaturan Bisnis &amp; Operasional Cabang</h3>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tarif Pajak PB1 / PPN (%)</label>
                    <input type="number" step="0.1" min="0" wire:model="taxRate"
                        placeholder="Contoh: 11" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" wire:model="allowNegativeStock" class="rounded text-blue-700">
                    <span>Izinkan transaksi POS saat stok bahan negatif (Negative Stock Policy)</span>
                </label>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Alamat Cabang</label>
                    <input type="text" wire:model="settingBranchAddress"
                        placeholder="Contoh: Jl. Jenderal Ahmad Yani No. 45"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Password WiFi</label>
                    <input type="text" wire:model="wifiPassword" placeholder="Contoh: kopisenja2026"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Footer Struk Kasir</label>
                    <input type="text" wire:model="receiptFooter"
                        placeholder="Contoh: Terima kasih telah berkunjung!"
                        class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Ukuran Printer Struk
                        ({{ $branch?->name }})</label>
                    <select wire:model="printerWidth"
                        class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                        <option value="58mm">58mm Thermal</option>
                        <option value="80mm">80mm Thermal</option>
                    </select>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2">
                    <label class="block text-xs font-semibold text-slate-700">Logo Tenant untuk Struk
                        ({{ $tenant?->name }})</label>
                    @php $currentTenantLogo = $branch?->setting('receipt_logo_path'); @endphp
                    @if ($currentTenantLogo)
                        <div
                            class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white p-2">
                            <img src="{{ asset('storage/' . $currentTenantLogo) }}" alt="Logo Tenant"
                                class="h-10 w-auto object-contain">
                            <button type="button" wire:click="removeTenantLogo"
                                class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100">Hapus
                                Logo</button>
                        </div>
                    @endif
                    <input type="file" wire:model="tenantLogoFile"
                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                        class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-blue-700 hover:file:bg-blue-100">
                    <p class="text-[11px] text-slate-500">Format PNG/JPG/WebP/SVG, maks 2MB. Otomatis tampil di semua
                        struk cabang tenant ini.</p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-semibold text-slate-700">Lokasi &amp; Radius Absensi GPS
                            ({{ $branch?->name }})</label>
                        <button type="button"
                            onclick="if(navigator.geolocation){navigator.geolocation.getCurrentPosition(p=>{ @this.set('attendanceLat', p.coords.latitude.toFixed(6)); @this.set('attendanceLng', p.coords.longitude.toFixed(6)); }, ()=>alert('Gagal mengambil lokasi GPS.'))}"
                            class="rounded-lg bg-slate-900 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-slate-800">
                            Ambil Lokasi Saya
                        </button>
                    </div>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        <input type="text" wire:model="attendanceLat" placeholder="Latitude (cth: -8.219233)"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                        <input type="text" wire:model="attendanceLng" placeholder="Longitude (cth: 114.369227)"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                        <input type="number" min="0" wire:model="attendanceRadius"
                            placeholder="Radius (meter)"
                            class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                    </div>
                    <p class="text-[11px] text-slate-500">Isi 0 pada radius atau kosongkan koordinat jika tidak ingin
                        membatasi radius absensi.</p>
                </div>
                <button type="submit"
                    class="rounded-xl bg-blue-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Simpan
                    Semua Pengaturan</button>
            </div>

            <!-- QRIS Statis Cabang -->
            <div class="space-y-6">
                @if ($branch)
                    <div class="rounded-2xl border border-blue-200 bg-white p-6 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-base font-bold text-slate-900">QRIS Statis Cabang
                                    ({{ $branch->name }})</h3>
                                <p class="text-xs text-slate-500">Ditampilkan saat pelanggan memilih pembayaran QRIS di
                                    kasir maupun storefront cabang ini.</p>
                            </div>
                            @if ($branchQrisUrl)
                                <button type="button" wire:click="removeBranchQris"
                                    class="text-xs font-bold text-rose-600 hover:underline">Hapus QR Cabang</button>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="text" wire:model="branchQrisMerchantName"
                                placeholder="Nama Merchant Cabang"
                                class="rounded-xl border border-slate-200 px-3 py-2 text-xs">
                            <input type="text" wire:model="branchQrisNmid" placeholder="NMID Cabang (opsional)"
                                class="rounded-xl border border-slate-200 px-3 py-2 text-xs font-mono">
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Upload QRIS Khusus
                                {{ $branch->code }}</label>
                            <input type="file" wire:model="branchQrisFile" accept=".png,.jpg,.jpeg,.webp,.svg"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs">
                            @error('branchQrisFile')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        @if ($branchQrisUrl)
                            <div class="flex items-center gap-3 rounded-xl border border-blue-100 bg-blue-50/50 p-3">
                                <img src="{{ $branchQrisUrl }}" alt="QRIS Cabang"
                                    class="h-24 w-24 rounded-lg border border-blue-200 bg-white object-contain p-1">
                                <div class="text-xs">
                                    <div class="font-bold text-slate-800">
                                        {{ $branchQrisMerchantName ?: $tenant?->name }}</div>
                                    @if ($branchQrisNmid)
                                        <div class="font-mono text-slate-500">NMID: {{ $branchQrisNmid }}</div>
                                    @endif
                                    <span
                                        class="mt-1 inline-block rounded bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-700">Aktif
                                        di Cabang Ini</span>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </form>
    @endif

    @if ($editingUserRoleId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Edit Staf</h3>
                        <p class="text-xs text-slate-500">Perbarui data akun, role, dan cakupan cabang staf.</p>
                    </div>
                    <button type="button" wire:click="cancelEditStaff"
                        class="text-slate-400 hover:text-slate-700">âœ•</button>
                </div>

                <form wire:submit="updateStaff" wire:key="edit-staff-modal-{{ $editingUserRoleId }}"
                    class="mt-4 flex flex-col gap-3">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Lengkap</label>
                        <input type="text" wire:model="editStaffName" required placeholder="Nama Lengkap"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @error('editStaffName')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Email Login</label>
                        <input type="email" wire:model="editStaffEmail" required placeholder="Email Login"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @error('editStaffEmail')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">No. HP</label>
                        <input type="text" wire:model="editStaffPhone" placeholder="No. HP"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @error('editStaffPhone')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Password Baru (Opsional)</label>
                        <input type="password" wire:model="editStaffPassword"
                            placeholder="Kosongkan jika tidak diubah"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                        @error('editStaffPassword')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Role</label>
                        <select wire:model="editStaffRoleId" required
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Pilih Role...</option>
                            @foreach ($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                        @error('editStaffRoleId')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Cakupan Cabang</label>
                        <select wire:model="editStaffBranchId"
                            class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Akses Semua Cabang</option>
                            @foreach ($branches as $b)
                                <option value="{{ $b->id }}">Khusus {{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                        <button type="button" wire:click="cancelEditStaff"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                        <button type="submit"
                            class="rounded-xl bg-blue-700 px-5 py-2 text-xs font-bold text-white hover:bg-blue-800">Simpan
                            Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showCreateRoleModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/35 p-4 backdrop-blur-xs">
            <div class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-extrabold text-slate-900">Buat Role Baru ({{ $tenant?->name }})</h3>
                        <p class="text-xs text-slate-500">Draft tidak akan tersimpan ke database sebelum Anda menekan
                            Simpan Role.</p>
                    </div>
                    <button type="button" wire:click="discardCreateRole"
                        class="text-slate-400 hover:text-slate-700">âœ•</button>
                </div>

                <form wire:submit="createRole" class="mt-4 space-y-4">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Nama Role</label>
                        <input type="text" wire:model="newRoleName" required placeholder="Contoh: Barista Senior"
                            class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm focus:border-blue-500 focus:outline-none">
                        @error('newRoleName')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="mb-2 text-xs font-semibold text-slate-600">Pilih Hak Akses Awal (Opsional)</div>
                        <div class="grid max-h-56 gap-1.5 overflow-y-auto sm:grid-cols-2">
                            @foreach ($allPermissions as $perm)
                                <label
                                    class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-2 text-[11px] hover:border-blue-300">
                                    <input type="checkbox" wire:model="newRolePermissionIds"
                                        value="{{ $perm->id }}" class="rounded text-blue-700">
                                    <span class="font-medium text-slate-700">{{ $perm->display_name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                        <button type="button" wire:click="discardCreateRole"
                            class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Batal
                            / Discard</button>
                        <button type="submit"
                            class="rounded-xl bg-blue-700 px-5 py-2 text-xs font-bold text-white hover:bg-blue-800">Simpan
                            Role</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
