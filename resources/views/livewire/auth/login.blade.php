<div class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 py-8 sm:px-6 lg:px-8"
    style="background-image: linear-gradient(to right, rgba(15, 23, 42, 0.045) 1px, transparent 1px), linear-gradient(to bottom, rgba(15, 23, 42, 0.045) 1px, transparent 1px); background-size: 36px 36px;">
    <style>
        @keyframes fadeUpIn {
            from {
                opacity: 0;
                transform: translateY(16px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-up {
            animation: fadeUpIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
    </style>
    <div
        class="animate-fade-up grid w-full max-w-5xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10 lg:grid-cols-12">
        {{-- Left Visual Panel --}}
        <div class="relative hidden lg:col-span-5 lg:flex lg:flex-col lg:justify-between bg-slate-900 p-8 text-white">
            <img src="{{ asset('images/landing/cafe-pos.jpg') }}" alt="Raya POS"
                class="absolute inset-0 h-full w-full object-cover opacity-40" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-900/60 to-slate-900/40"></div>

            <div class="relative z-10">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                    <img src="{{ asset('images/landing/logo-putih.png') }}" alt="Raya POS" class="h-7 w-auto object-contain" />
                </a>
            </div>

            <div class="relative z-10 space-y-4">
                <h2 class="text-2xl font-extrabold leading-snug">
                    Kendalikan Kasir, Stok Resep, dan Keuangan dalam Satu Dashboard.
                </h2>
                <ul class="space-y-2 text-xs text-slate-300">
                    <li class="flex items-center gap-2"><span class="text-blue-400 font-bold">✓</span> Sinkronisasi
                        order &amp; stok bahan real-time</li>
                    <li class="flex items-center gap-2"><span class="text-blue-400 font-bold">✓</span> Loyalty event
                        &amp; penukaran poin member</li>
                    <li class="flex items-center gap-2"><span class="text-blue-400 font-bold">✓</span> Jurnal akuntansi
                        double-entry otomatis</li>
                </ul>
            </div>
        </div>

        {{-- Right Form Panel --}}
        <div class="p-8 sm:p-10 lg:col-span-7">
            <div class="mb-7">
                <div class="mb-4 flex items-center justify-between">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 lg:hidden">
                        <img src="{{ asset('images/landing/logo.png') }}" alt="Raya POS" class="h-8 w-auto object-contain" />
                    </a>
                    <a href="{{ route('home') }}"
                        class="ml-auto text-xs font-semibold text-slate-500 hover:text-blue-700 transition-colors">
                        ← Kembali ke Beranda
                    </a>
                </div>

                @if ($isDomainLocked && $domainTenant)
                    <div
                        class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-3 py-0.5 text-xs font-bold text-blue-700">
                        <span>{{ $domainBranch?->name }} ({{ $domainBranch?->code }})</span>
                        <span>•</span>
                        <span class="font-mono text-[11px]">{{ $domainHost }}</span>
                    </div>
                    <h1 class="mt-3 text-xl font-bold text-slate-900">Login Staf {{ $domainTenant->name }}</h1>
                    <p class="mt-1 text-xs text-slate-500">Hanya menerima akun staf yang terdaftar di
                        {{ $domainTenant->name }} ({{ $domainBranch?->code }}).</p>
                @else
                    <h1 class="mt-4 text-xl font-bold text-slate-900">Masuk ke Workspace Bisnis</h1>
                    <p class="mt-1 text-sm text-slate-500">Kelola kasir, resep, stok, dan keuangan cafe Anda.</p>
                @endif
            </div>

            <form wire:submit="login" class="space-y-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Email</label>
                    <input type="email" wire:model="email" required autofocus
                        class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                        placeholder="Masukkan email (misal: owner@kopisenja.test)">
                    @error('email')
                        <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div x-data="{ show: false }">
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Kata
                        Sandi</label>
                    <div class="relative">
                        <input :type="show ? 'text' : 'password'" wire:model="password" required
                            style="padding-right: 2.5rem;"
                            class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 focus:outline-none"
                            placeholder="Masukkan kata sandi">
                        <button type="button" @click="show = !show" aria-label="Lihat Kata Sandi"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-400 hover:text-slate-700">
                            <svg x-show="!show" class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <svg x-show="show" x-cloak class="h-4.5 w-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600">
                        <input type="checkbox" wire:model="remember"
                            class="rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                        <span>Ingat saya</span>
                    </label>
                    @if (!$isDomainLocked)
                        <a href="{{ route('register') }}"
                            class="font-semibold text-blue-700 hover:text-blue-700">Daftar Bisnis Baru</a>
                    @else
                        <a href="{{ route('home') }}" class="font-semibold text-blue-700 hover:text-blue-700">←
                            Storefront Cabang</a>
                    @endif
                </div>

                <button type="submit"
                    class="w-full rounded-xl bg-blue-700 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-blue-800 transition">
                    Masuk Sekarang
                </button>
            </form>

            @if ($isDomainLocked && $domainTenant)
                <div class="mt-6 border-t border-slate-200 pt-5">
                    <div class="mb-2.5 text-xs font-bold uppercase tracking-wider text-slate-400">Akun Staf
                        {{ $domainTenant->name }}</div>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($domainUsers as $du)
                            <button type="button" wire:click="loginDemo('{{ $du['email'] }}')"
                                class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-left text-xs hover:border-blue-300 hover:bg-blue-50 transition">
                                <div class="font-bold text-slate-900">{{ $du['role'] }}</div>
                                <div class="text-slate-500 truncate">{{ $du['email'] }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
