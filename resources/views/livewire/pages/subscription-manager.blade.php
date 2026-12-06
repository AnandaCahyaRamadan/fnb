<div class="space-y-6">
    @if($subscription)
        <div class="rounded-2xl border border-orange-200 bg-gradient-to-r from-orange-50 via-white to-amber-50 p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-orange-600">Paket SaaS Aktif</div>
                    <h2 class="mt-1 text-2xl font-extrabold text-slate-900">{{ $subscription->plan->name }}</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Status: <strong class="uppercase text-emerald-700">{{ $subscription->status }}</strong>
                        • Berlaku s/d {{ $subscription->end_date?->format('d M Y') ?? '-' }}
                    </p>
                </div>
                <div class="text-right">
                    <div class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($subscription->plan->price, 0, ',', '.') }}</div>
                    <div class="text-xs text-slate-500">/ {{ $subscription->plan->billing_cycle }}</div>
                </div>
            </div>
        </div>
    @endif

    <div class="grid gap-5 lg:grid-cols-3">
        @foreach($plans as $plan)
            @php $isCurrent = $subscription?->plan_id === $plan->id; @endphp
            <div class="flex flex-col rounded-2xl border {{ $isCurrent ? 'border-orange-500 ring-2 ring-orange-100' : 'border-slate-200' }} bg-white p-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-extrabold text-slate-900">{{ $plan->name }}</h3>
                    @if($isCurrent)
                        <span class="rounded-full bg-orange-100 px-2.5 py-0.5 text-xs font-bold text-orange-700">Paket Saat Ini</span>
                    @endif
                </div>
                <div class="mt-3 text-2xl font-extrabold text-slate-900">
                    Rp {{ number_format($plan->price, 0, ',', '.') }}
                    <span class="text-xs font-normal text-slate-500">/ {{ $plan->billing_cycle }}</span>
                </div>
                <ul class="mt-5 flex-1 space-y-2 text-xs text-slate-600">
                    @foreach($plan->features as $feat)
                        <li class="flex justify-between border-b border-slate-100 pb-1.5">
                            <span>{{ str_replace('_', ' ', ucfirst($feat->feature_key)) }}</span>
                            <span class="font-bold text-slate-900">{{ $feat->feature_value }}</span>
                        </li>
                    @endforeach
                </ul>
                <button type="button" wire:click="switchPlan({{ $plan->id }})" class="mt-5 rounded-xl {{ $isCurrent ? 'bg-slate-900 text-white hover:bg-slate-800' : 'bg-orange-600 text-white hover:bg-orange-700' }} py-2.5 text-xs font-bold transition">
                    {{ $isCurrent ? 'Perpanjang Paket' : 'Pilih & Aktifkan Paket' }}
                </button>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-base font-bold text-slate-900">Riwayat Pembayaran Langganan</h3>
            <div class="space-y-2 text-xs">
                @forelse($subscription?->payments ?? [] as $pay)
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2.5">
                        <div>
                            <div class="font-bold text-slate-900">{{ $pay->invoice_number }}</div>
                            <div class="text-slate-500">{{ $pay->paid_at?->format('d M Y H:i') }} • {{ strtoupper($pay->payment_method) }}</div>
                        </div>
                        <div class="text-right">
                            <div class="font-bold text-slate-900">Rp {{ number_format($pay->amount, 0, ',', '.') }}</div>
                            <span class="font-bold uppercase {{ $pay->status === 'paid' ? 'text-emerald-600' : ($pay->status === 'pending' ? 'text-amber-600' : 'text-rose-600') }}">{{ $pay->status }}</span>
                        </div>
                    </div>
                @empty
                    <div class="text-slate-400">Belum ada pembayaran tagihan.</div>
                @endforelse
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-base font-bold text-slate-900">Histori Perubahan Paket</h3>
            <div class="space-y-2 text-xs">
                @forelse($subscription?->histories ?? [] as $hist)
                    <div class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-2.5">
                        <div>
                            <div class="font-bold text-slate-900 uppercase">{{ str_replace('_', ' ', $hist->action) }}</div>
                            <div class="text-slate-500">{{ $hist->oldPlan?->name ?? 'Awal' }} → {{ $hist->newPlan?->name ?? '-' }}</div>
                        </div>
                        <div class="text-slate-400">{{ $hist->created_at?->format('d M Y H:i') }}</div>
                    </div>
                @empty
                    <div class="text-slate-400">Belum ada histori perubahan paket.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
