<div class="flex min-h-screen items-center justify-center bg-[#FAF8F5] px-4 py-8 sm:px-6 lg:px-8"
     style="background-image: linear-gradient(to right, rgba(15, 23, 42, 0.045) 1px, transparent 1px), linear-gradient(to bottom, rgba(15, 23, 42, 0.045) 1px, transparent 1px); background-size: 36px 36px;">
    <style>
        @keyframes fadeUpIn {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-up { animation: fadeUpIn 0.55s cubic-bezier(0.16, 1, 0.3, 1) both; }
    </style>
    <div class="animate-fade-up grid w-full max-w-6xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10 lg:grid-cols-12">
        {{-- Left Visual Panel --}}
        <div class="relative hidden lg:col-span-4 lg:flex lg:flex-col lg:justify-between bg-slate-900 p-8 text-white">
            <img src="{{ asset('images/landing/restaurant-kitchen.jpg') }}" alt="SajiPOS" class="absolute inset-0 h-full w-full object-cover opacity-40" />
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/95 via-slate-900/60 to-slate-900/40"></div>

            <div class="relative z-10">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white font-extrabold text-sm">S</div>
                    <span class="text-lg font-extrabold tracking-tight">SajiPOS</span>
                </a>
            </div>

            <div class="relative z-10 space-y-4">
                <h2 class="text-2xl font-extrabold leading-snug">
                    Mulai Trial 14 Hari Gratis untuk Bisnis F&amp;B Anda.
                </h2>
                <ul class="space-y-2 text-xs text-slate-300">
                    <li class="flex items-center gap-2"><span class="text-orange-400 font-bold">✓</span> Akun Owner &amp; cabang pertama langsung aktif</li>
                    <li class="flex items-center gap-2"><span class="text-orange-400 font-bold">✓</span> Chart of Accounts &amp; jurnal otomatis</li>
                    <li class="flex items-center gap-2"><span class="text-orange-400 font-bold">✓</span> Storefront menu online siap pakai</li>
                </ul>
            </div>
        </div>

        {{-- Right Form Panel --}}
        <div class="p-8 sm:p-10 lg:col-span-8">
        <div class="mb-6">
            <div class="mb-4 flex items-center justify-between">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 lg:hidden">
                    <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-amber-500 to-orange-600 text-white font-extrabold text-sm">
                        S
                    </div>
                    <span class="text-lg font-extrabold tracking-tight text-slate-900">SajiPOS</span>
                </a>
                <a href="{{ route('home') }}" class="ml-auto text-xs font-semibold text-slate-500 hover:text-orange-600 transition-colors">
                    ← Kembali ke Beranda
                </a>
            </div>
            <h1 class="mt-4 text-xl font-bold text-slate-900">Daftarkan Bisnis F&amp;B Anda</h1>
            <p class="mt-1 text-sm text-slate-500">Otomatis membuat akun Owner, cabang pertama, Chart of Accounts, dan trial 14 hari.</p>
        </div>

        <form wire:submit="register" class="space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Pemilik</label>
                    <input type="text" wire:model="name" required placeholder="Contoh: Budi Santoso" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                    @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">No. HP / WhatsApp</label>
                    <input type="text" wire:model="phone" placeholder="Contoh: 081234567890" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Email Login</label>
                <input type="email" wire:model="email" required placeholder="Contoh: owner@kopinusantara.com" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Kata Sandi</label>
                    <input type="password" wire:model="password" required placeholder="Minimal 8 karakter" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Konfirmasi Kata Sandi</label>
                    <input type="password" wire:model="password_confirmation" required placeholder="Ulangi kata sandi" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                </div>
            </div>

            <div class="border-t border-slate-200 pt-4">
                <div class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-400">Informasi Bisnis &amp; Cabang Pertama</div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-3">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Bisnis / Brand (Tenant)</label>
                        <input type="text" wire:model="business_name" required placeholder="Contoh: Kopi Nusantara" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                        @error('business_name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Nama Cabang Pertama</label>
                        <input type="text" wire:model="branch_name" required placeholder="Contoh: Cabang Pusat" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Kode Cabang</label>
                        <input type="text" wire:model="branch_code" required placeholder="Contoh: PST01" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm uppercase focus:border-orange-500 focus:outline-none">
                    </div>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-semibold uppercase tracking-wide text-slate-600">Pilih Paket SaaS (Trial 14 Hari)</label>
                <select wire:model="plan_id" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-orange-500 focus:outline-none">
                    @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }} — Rp {{ number_format($plan->price, 0, ',', '.') }} / {{ $plan->billing_cycle }}</option>
                    @endforeach
                </select>
            </div>

            <button type="submit" class="w-full rounded-xl bg-orange-600 py-3 text-sm font-bold text-white shadow-sm hover:bg-orange-700 transition">
                Buat Bisnis &amp; Mulai Trial
            </button>

            <p class="text-center text-xs text-slate-500">
                Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-orange-600 hover:underline">Masuk di sini</a>
            </p>
        </form>
        </div>
    </div>
</div>
