<div id="report-print-area" class="space-y-6">
    <!-- Print Header (hanya tampil saat dicetak) -->
    <div class="hidden print:block border-b-2 border-slate-800 pb-4 mb-4">
        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-xl font-extrabold text-slate-900">{{ $tenant?->name ?? 'Raya POS' }}</h1>
                <p class="text-xs text-slate-600">Cabang: {{ $branch?->name ?? 'Semua Cabang' }}</p>
            </div>
            <div class="text-right">
                <h2 class="text-base font-bold text-slate-900">Laporan Bulanan Owner</h2>
                <p class="text-xs text-slate-600">
                    Periode: {{ $selectedMonth === 'all' ? 'Semua Periode' : \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->translatedFormat('F Y') }}
                </p>
                <p class="text-[11px] text-slate-500">Dicetak: {{ now()->format('d M Y H:i') }}</p>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 pb-3 print:hidden">
        <div class="flex flex-wrap gap-2">
            @foreach(['pnl' => 'Laba Rugi (P&L)', 'balance' => 'Neraca & Arus Kas', 'margin' => 'HPP & Margin Produk', 'sales' => 'Penjualan & Pembelian'] as $tKey => $tLabel)
                <button type="button" wire:click="$set('tab', '{{ $tKey }}')" class="inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold transition {{ $tab === $tKey ? 'bg-blue-700 text-white' : 'bg-white border border-slate-200 text-slate-700' }}">
                    <span>{{ $tLabel }}</span>
                    @if($tKey === 'balance' && ! $hasFullAccounting)
                        <span class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-800">Growth+</span>
                    @endif
                </button>
            @endforeach
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="selectedMonth" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
                @for($i = 0; $i < 12; $i++)
                    @php $m = now()->subMonths($i); @endphp
                    <option value="{{ $m->format('Y-m') }}">{{ $m->translatedFormat('F Y') }}</option>
                @endfor
                <option value="all">Semua Periode</option>
            </select>
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-slate-800 transition">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0110.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0l.229 2.523a1.125 1.125 0 01-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0021 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 00-1.913-.247M6.34 18H5.25A2.25 2.25 0 013 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 011.913-.247m10.5 0a48.536 48.536 0 00-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z" />
                </svg>
                <span>Cetak / PDF</span>
            </button>
            <button type="button" onclick="window.exportReportExcel()" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-emerald-700 transition">
                <span>Export Excel</span>
            </button>
        </div>
    </div>

    @if($tab === 'pnl')
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="text-base font-extrabold text-slate-900">Laporan Laba Rugi ({{ $branch?->name ?? 'Semua Cabang' }})</h3>
                <div class="mt-4 space-y-4 text-sm">
                    <div>
                        <div class="mb-2 text-xs font-bold uppercase tracking-wider text-emerald-700">Pendapatan</div>
                        @foreach($revenues as $r)
                            <div class="flex justify-between py-1">
                                <span class="text-slate-600">{{ $r['code'] }} — {{ $r['name'] }}</span>
                                <span class="font-bold text-slate-900">Rp {{ number_format($r['balance'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="border-t border-slate-100 pt-3">
                        <div class="mb-2 text-xs font-bold uppercase tracking-wider text-rose-700">HPP &amp; Beban Operasional</div>
                        @foreach($expenses as $e)
                            <div class="flex justify-between py-1">
                                <span class="text-slate-600">{{ $e['code'] }} — {{ $e['name'] }}</span>
                                <span class="font-semibold text-slate-800">Rp {{ number_format($e['balance'], 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-between border-t-2 border-slate-200 pt-3 text-base font-extrabold">
                        <span>Laba / (Rugi) Bersih</span>
                        <span class="{{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">Rp {{ number_format($netProfit, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-6 h-fit">
                <h3 class="text-base font-extrabold text-slate-900">Ringkasan Arus Kas &amp; Bank</h3>
                <div class="mt-4 space-y-3">
                    @foreach($cashAccounts as $ca)
                        <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                            <div class="flex justify-between text-sm font-bold text-slate-900">
                                <span>{{ $ca['code'] }} — {{ $ca['name'] }}</span>
                                <span class="text-emerald-700">Rp {{ number_format($ca['balance'], 0, ',', '.') }}</span>
                            </div>
                            <div class="mt-2 flex justify-between text-xs text-slate-500">
                                <span>Kas Masuk (Debit): Rp {{ number_format($ca['debit'], 0, ',', '.') }}</span>
                                <span>Kas Keluar (Kredit): Rp {{ number_format($ca['credit'], 0, ',', '.') }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @elseif($tab === 'balance')
        @if(! $hasFullAccounting)
            <div class="mx-auto max-w-xl rounded-2xl border border-amber-200 bg-white p-8 text-center shadow-2xs">
                <h3 class="text-lg font-extrabold text-slate-900">Laporan Neraca &amp; Arus Kas Terkunci</h3>
                <p class="mt-2 text-sm text-slate-600">Laporan Neraca dan Arus Kas rinci tersedia pada paket <strong>Growth</strong> dan <strong>Enterprise</strong>. Upgrade paket Anda untuk membuka akses penuh.</p>
                <a href="{{ route('subscription') }}" wire:navigate class="mt-5 inline-block rounded-xl bg-blue-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-blue-800">Upgrade Paket →</a>
            </div>
        @else
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="mb-4 text-base font-extrabold text-slate-900">Posisi Aset (Neraca)</h3>
                <div class="space-y-2 text-sm">
                    @foreach($assets as $a)
                        <div class="flex justify-between border-b border-slate-100 py-2">
                            <span class="text-slate-700">{{ $a['code'] }} — {{ $a['name'] }}</span>
                            <span class="font-bold text-slate-900">Rp {{ number_format($a['balance'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between pt-2 text-base font-extrabold text-slate-900">
                        <span>Total Aset</span>
                        <span>Rp {{ number_format($assets->sum('balance'), 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-6">
                <h3 class="mb-4 text-base font-extrabold text-slate-900">Kewajiban &amp; Ekuitas</h3>
                <div class="space-y-2 text-sm">
                    @foreach($liabilities as $l)
                        <div class="flex justify-between border-b border-slate-100 py-2">
                            <span class="text-slate-700">{{ $l['code'] }} — {{ $l['name'] }}</span>
                            <span class="font-bold text-slate-900">Rp {{ number_format($l['balance'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    @foreach($equities as $eq)
                        <div class="flex justify-between border-b border-slate-100 py-2">
                            <span class="text-slate-700">{{ $eq['code'] }} — {{ $eq['name'] }}</span>
                            <span class="font-bold text-slate-900">Rp {{ number_format($eq['balance'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    <div class="flex justify-between border-b border-slate-100 py-2">
                        <span class="text-slate-700">Laba/(Rugi) Periode Berjalan</span>
                        <span class="font-bold {{ $netProfit >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">Rp {{ number_format($netProfit, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pt-2 text-base font-extrabold text-slate-900">
                        <span>Total Kewajiban + Ekuitas</span>
                        <span>Rp {{ number_format($liabilities->sum('balance') + $equities->sum('balance') + $netProfit, 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>
        </div>
        @endif
    @elseif($tab === 'margin')
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-4 text-base font-extrabold text-slate-900">Laporan HPP &amp; Margin Kotor per Menu</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-100 text-xs uppercase text-slate-400">
                        <tr>
                            <th class="pb-2">Menu</th>
                            <th class="pb-2 text-right">Qty Terjual</th>
                            <th class="pb-2 text-right">Omzet Penjualan</th>
                            <th class="pb-2 text-right">Total HPP</th>
                            <th class="pb-2 text-right">Margin Kotor</th>
                            <th class="pb-2 text-right">% Margin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($productMargins as $pm)
                            @php
                                $margin = (float) $pm->sales - (float) $pm->cogs;
                                $pct = $pm->sales > 0 ? ($margin / $pm->sales) * 100 : 0;
                            @endphp
                            <tr>
                                <td class="py-3 font-bold text-slate-900">{{ $pm->product_name }}</td>
                                <td class="py-3 text-right font-semibold">{{ $pm->qty }}</td>
                                <td class="py-3 text-right font-semibold">Rp {{ number_format($pm->sales, 0, ',', '.') }}</td>
                                <td class="py-3 text-right text-slate-600">Rp {{ number_format($pm->cogs, 0, ',', '.') }}</td>
                                <td class="py-3 text-right font-bold text-emerald-700">Rp {{ number_format($margin, 0, ',', '.') }}</td>
                                <td class="py-3 text-right font-bold text-blue-700">{{ number_format($pct, 1) }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-extrabold text-slate-900">Penjualan per Metode Pembayaran ({{ $orderCount }} Order)</h3>
                <div class="space-y-2.5 text-sm">
                    @foreach($paymentsByMethod as $pm)
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 px-4 py-3">
                            <div>
                                <div class="font-bold uppercase text-slate-900">{{ $pm->payment_method }}</div>
                                <div class="text-xs text-slate-500">{{ $pm->tx_count }} transaksi pembayaran</div>
                            </div>
                            <div class="font-extrabold text-blue-700">Rp {{ number_format($pm->total_amount, 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="mb-3 text-base font-extrabold text-slate-900">Ringkasan Pembelian Supplier ({{ $purchases->count() }} PO)</h3>
                <div data-datatable-list="1" class="space-y-2 text-xs">
                    @foreach($purchases as $po)
                        <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2.5">
                            <div>
                                <div class="font-bold text-slate-900">{{ $po->order_number }} — {{ $po->supplier->name }}</div>
                                <div class="text-slate-500">{{ strtoupper($po->status) }} • {{ strtoupper($po->payment_status) }}</div>
                            </div>
                            <div class="font-bold text-slate-900">Rp {{ number_format($po->totalAmount(), 0, ',', '.') }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
    <script>
        window.exportReportExcel = function () {
            const area = document.getElementById('report-print-area');
            if (!area) return;
            const clone = area.cloneNode(true);
            clone.querySelectorAll('.print\\:hidden').forEach(el => el.remove());
            const html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel"><head><meta charset="UTF-8"></head><body>' + clone.innerHTML + '</body></html>';
            const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel' });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'Laporan-Bisnis-{{ $selectedMonth ?: "semua" }}.xls';
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1000);
        };
    </script>
</div>
