<div class="grid gap-6 lg:grid-cols-3">
    <!-- Daftar Gaji Pegawai -->
    <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-extrabold text-slate-900">Daftar Gaji, Bonus &amp; Kasbon Pegawai</h3>
                <p class="text-xs text-slate-500">Total Gaji Bersih Periode Ini: <span class="font-bold text-blue-700">Rp {{ number_format($totalNet, 0, ',', '.') }}</span></p>
            </div>
            <div class="flex items-center gap-2">
                <select wire:model.live="filterMonth" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
                    <option value="">Semua Bulan</option>
                    @foreach(['01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'] as $mNum => $mName)
                        <option value="{{ $mNum }}">{{ $mName }}</option>
                    @endforeach
                </select>
                <input type="number" min="2000" max="2099" wire:model.live.debounce.300ms="filterYear" placeholder="Semua Tahun" class="h-[38px] w-28 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-200 text-xs uppercase text-slate-400">
                        <th class="pb-3">Pegawai</th>
                        <th class="pb-3 text-right">Gaji Pokok</th>
                        <th class="pb-3 text-right">Bonus</th>
                        <th class="pb-3 text-right">Kasbon</th>
                        <th class="pb-3 text-right">Potongan</th>
                        <th class="pb-3 text-right">Gaji Bersih</th>
                        <th class="pb-3 text-center">Status</th>
                        <th class="pb-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payrolls as $p)
                        <tr>
                            <td class="py-3">
                                <div class="font-bold text-slate-900">{{ $p->user?->name ?? '-' }}</div>
                                @if($p->notes)
                                    <div class="text-[11px] text-slate-400">{{ $p->notes }}</div>
                                @endif
                            </td>
                            <td class="py-3 text-right text-xs text-slate-700">Rp {{ number_format($p->base_salary, 0, ',', '.') }}</td>
                            <td class="py-3 text-right text-xs font-semibold text-emerald-700">+Rp {{ number_format($p->bonus, 0, ',', '.') }}</td>
                            <td class="py-3 text-right text-xs font-semibold text-rose-600">-Rp {{ number_format($p->kasbon_deduction, 0, ',', '.') }}</td>
                            <td class="py-3 text-right text-xs font-semibold text-rose-600">-Rp {{ number_format($p->other_deduction, 0, ',', '.') }}</td>
                            <td class="py-3 text-right font-extrabold text-slate-900">Rp {{ number_format($p->net_salary, 0, ',', '.') }}</td>
                            <td class="py-3 text-center">
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $p->status === 'paid' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $p->status === 'paid' ? 'DIBAYAR' : 'DRAFT' }}
                                </span>
                            </td>
                            <td class="py-3 text-right">
                                @if($p->status === 'draft')
                                    <div class="inline-flex gap-1.5">
                                        <button type="button" wire:click="markPaid({{ $p->id }})" class="rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700">Bayar</button>
                                        <button type="button" wire:click="deletePayroll({{ $p->id }})" data-swal-confirm="Hapus draft gaji ini?" class="rounded-lg bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 hover:bg-rose-100">Hapus</button>
                                    </div>
                                @else
                                    <span class="text-[11px] text-slate-400">{{ $p->paid_at?->format('d M') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center text-xs text-slate-400">Belum ada data gaji pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Form Input Gaji, Bonus & Kasbon -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 h-fit"
         x-data="{
            base: 0,
            bonus: 0,
            kasbon: 0,
            other: 0,
            get net() { return Math.max(0, (parseFloat(this.base)||0) + (parseFloat(this.bonus)||0) - (parseFloat(this.kasbon)||0) - (parseFloat(this.other)||0)); }
         }">
        <h3 class="mb-4 text-base font-extrabold text-slate-900">Input Slip Gaji Pegawai</h3>
        <form wire:submit="createPayroll" class="space-y-3">
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Pegawai</label>
                <select wire:model="userId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                    <option value="">-- Pilih Pegawai --</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Gaji Pokok (Rp)</label>
                <input type="number" min="0" step="1000" wire:model="baseSalary" x-model="base" required class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-emerald-700">Bonus / Tunjangan (+Rp)</label>
                <input type="number" min="0" step="1000" wire:model="bonus" x-model="bonus" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-rose-600">Potongan Kasbon (-Rp)</label>
                <input type="number" min="0" step="1000" wire:model="kasbonDeduction" x-model="kasbon" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-rose-600">Potongan Lainnya / Telat (-Rp)</label>
                <input type="number" min="0" step="1000" wire:model="otherDeduction" x-model="other" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-slate-600">Catatan (opsional)</label>
                <input type="text" wire:model="notes" placeholder="Contoh: Bonus target & kasbon tgl 5" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
            </div>

            <div class="rounded-xl bg-slate-50 p-3 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-600">Estimasi Gaji Bersih</span>
                <span class="text-sm font-extrabold text-blue-700" x-text="'Rp ' + Math.round(net).toLocaleString('id-ID')"></span>
            </div>

            <button type="submit" class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800 transition">
                Simpan Slip Gaji
            </button>
        </form>
    </div>
</div>
