<div class="space-y-6">
    @if($errorMessage)
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">{{ $errorMessage }}</div>
    @endif

    @if(! $hasFullAccounting)
        <div class="mx-auto max-w-xl rounded-2xl border border-amber-200 bg-white p-8 text-center shadow-2xs">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-amber-100 text-amber-700 font-extrabold">Rp</div>
            <h3 class="mt-4 text-lg font-extrabold text-slate-900">Modul Akuntansi Penuh Terkunci (Paket Basic)</h3>
            <p class="mt-2 text-sm text-slate-600">Paket Anda saat ini hanya mencakup akuntansi dasar (pencatatan otomatis latar belakang &amp; laporan Laba Rugi). Upgrade ke paket <strong>Growth</strong> atau <strong>Enterprise</strong> untuk mengakses Jurnal Umum, Jurnal Manual, Jurnal Pembalik, dan Bagan Akun (COA).</p>
            <a href="{{ route('subscription') }}" wire:navigate class="mt-5 inline-block rounded-xl bg-blue-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Lihat &amp; Upgrade Paket →</a>
        </div>
    @else
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        <button type="button" wire:click="$set('tab', 'journals')" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'journals' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Jurnal Umum (Double-Entry)</button>
        <button type="button" wire:click="$set('tab', 'coa')" class="rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === 'coa' ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">Bagan Akun (Chart of Accounts)</button>
    </div>

    @if($tab === 'journals')
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <div data-datatable-list="1" class="space-y-3">
                @foreach($transactions as $tx)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                            <div>
                                <div class="text-sm font-extrabold text-slate-900">{{ $tx->transaction_number }} <span class="ml-1 rounded-lg bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-600 uppercase">{{ $tx->transaction_type }}</span></div>
                                <div class="text-xs text-slate-500">{{ $tx->transaction_date?->translatedFormat('d F Y') }} • {{ $tx->branch?->name ?? 'Pusat/HO' }} — {{ $tx->description }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-700">{{ strtoupper($tx->status) }}</span>
                                @if($tx->transaction_type !== 'reversal')
                                    <button type="button" wire:click="reverse({{ $tx->id }})" class="rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-600 hover:bg-rose-50 hover:text-rose-700">Jurnal Pembalik</button>
                                @endif
                            </div>
                        </div>

                        <table class="mt-2.5 w-full text-xs">
                            <thead>
                                <tr class="text-slate-400">
                                    <th class="py-1 text-left font-semibold">Akun</th>
                                    <th class="py-1 text-right font-semibold">Debit</th>
                                    <th class="py-1 text-right font-semibold">Kredit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50">
                                @foreach($tx->items as $item)
                                    <tr>
                                        <td class="py-1.5 font-medium text-slate-800">{{ $item->account->code }} — {{ $item->account->name }}</td>
                                        <td class="py-1.5 text-right font-semibold text-slate-900">{{ $item->debit > 0 ? 'Rp '.number_format($item->debit, 0, ',', '.') : '—' }}</td>
                                        <td class="py-1.5 text-right font-semibold text-slate-900">{{ $item->credit > 0 ? 'Rp '.number_format($item->credit, 0, ',', '.') : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Catat Jurnal Manual / Beban</h3>
                <p class="mb-3 text-xs text-slate-500">Jurnal otomatis terbuat dari POS, Pembelian, HPP, &amp; Opname. Gunakan form ini untuk beban operasional (gaji, listrik, sewa) atau setoran modal.</p>
                <form wire:submit="postQuickJournal" class="space-y-3">
                    <div class="grid grid-cols-1 gap-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Tipe</label>
                            <select wire:model="journalType" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                                <option value="expense">Beban Operasional</option>
                                <option value="capital">Setoran Modal</option>
                                <option value="general">Umum</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Tanggal</label>
                            <input type="date" wire:model="journalDate" required class="h-[38px] w-full rounded-xl border border-slate-200 px-3 text-xs">
                            @error('journalDate') <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Akun Debit</label>
                        <select wire:model="debitAccountId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Pilih Akun Debit...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }} ({{ $acc->account_type }})</option>
                            @endforeach
                        </select>
                        @error('debitAccountId') <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Akun Kredit</label>
                        <select wire:model="creditAccountId" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                            <option value="">Pilih Akun Kredit...</option>
                            @foreach($accounts as $acc)
                                <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }} ({{ $acc->account_type }})</option>
                            @endforeach
                        </select>
                        @error('creditAccountId') <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Nominal (Rp)</label>
                        <input type="number" min="1" wire:model="journalAmount" required placeholder="Contoh: 150000" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-sm">
                        @error('journalAmount') <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Keterangan</label>
                        <input type="text" wire:model="journalDescription" required placeholder="Contoh: Bayar listrik bulan ini" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Posting Jurnal</button>
                </form>
            </div>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <h3 class="mb-4 text-base font-bold text-slate-900">Bagan Akun (Chart of Accounts)</h3>
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="pb-2">Kode</th>
                            <th class="pb-2">Nama Akun</th>
                            <th class="pb-2">Tipe</th>
                            <th class="pb-2 text-right">Saldo Normal</th>
                            <th class="pb-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($accounts as $acc)
                            @php
                                $debit = (float) ($acc->total_debit ?? 0);
                                $credit = (float) ($acc->total_credit ?? 0);
                                $balance = in_array($acc->account_type, ['asset', 'expense'], true) ? ($debit - $credit) : ($credit - $debit);
                            @endphp
                            @if($editAccId === $acc->id)
                                <tr class="bg-blue-50/40">
                                    <td colspan="5" class="py-2.5">
                                        <form wire:submit="updateAccount" class="flex flex-wrap items-center gap-2">
                                            <input type="text" wire:model="editAccCode" required placeholder="Kode" class="w-24 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                            <input type="text" wire:model="editAccName" required placeholder="Nama Akun" class="flex-1 min-w-[140px] rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                            <select wire:model="editAccType" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs">
                                                <option value="asset">Asset</option>
                                                <option value="liability">Liability</option>
                                                <option value="equity">Equity</option>
                                                <option value="revenue">Revenue</option>
                                                <option value="expense">Expense</option>
                                            </select>
                                            <button type="submit" class="rounded-lg bg-blue-700 px-3 py-1.5 text-xs font-bold text-white hover:bg-blue-800">Simpan</button>
                                            <button type="button" wire:click="cancelEditAccount" class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Batal</button>
                                        </form>
                                    </td>
                                </tr>
                            @else
                                <tr>
                                    <td class="py-2.5 font-mono text-xs font-bold text-slate-600">{{ $acc->code }}</td>
                                    <td class="py-2.5 font-semibold text-slate-900">{{ $acc->name }}</td>
                                    <td class="py-2.5"><span class="rounded-lg bg-slate-100 px-2 py-0.5 text-xs uppercase text-slate-600">{{ $acc->account_type }}</span></td>
                                    <td class="py-2.5 text-right font-bold text-slate-900">Rp {{ number_format($balance, 0, ',', '.') }}</td>
                                    <td class="py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" wire:click="startEditAccount({{ $acc->id }})" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 hover:border-blue-500 hover:text-blue-700">Edit</button>
                                            <button type="button" wire:click="deleteAccount({{ $acc->id }})" data-swal-confirm="Hapus akun {{ $acc->name }}?" class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50">Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 h-fit">
                <h3 class="mb-3 text-base font-bold text-slate-900">Tambah Akun Baru</h3>
                <form wire:submit="createAccount" class="space-y-3">
                    <input type="text" wire:model="accCode" required placeholder="Kode (cth: 5105)" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <input type="text" wire:model="accName" required placeholder="Nama Akun" class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs">
                    <select wire:model="accType" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                        <option value="asset">Asset</option>
                        <option value="liability">Liability</option>
                        <option value="equity">Equity</option>
                        <option value="revenue">Revenue</option>
                        <option value="expense">Expense</option>
                    </select>
                    <button type="submit" class="w-full rounded-xl bg-blue-700 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Simpan Akun</button>
                </form>
            </div>
        </div>
    @endif
    @endif
</div>
