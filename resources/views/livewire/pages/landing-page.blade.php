<div
    class="min-h-screen bg-[#F8FAFC] bg-grid-pattern text-slate-900 overflow-x-hidden selection:bg-blue-700 selection:text-white">
    <style>
        html {
            scroll-behavior: smooth;
        }

        @keyframes floatSlow {

            0%,
            100% {
                transform: translateY(0px);
            }

            50% {
                transform: translateY(-8px);
            }
        }

        .animate-float-slow {
            animation: floatSlow 4.5s ease-in-out infinite;
        }

        .bg-grid-pattern {
            background-image: linear-gradient(to right, rgba(15, 23, 42, 0.045) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(15, 23, 42, 0.045) 1px, transparent 1px);
            background-size: 36px 36px;
        }

        .bg-grid-dark {
            background-image: linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
            background-size: 40px 40px;
        }

        .reveal-section {
            transition: opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1), transform 0.65s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .reveal-section.reveal-hidden {
            opacity: 0;
            transform: translateY(24px);
        }

        .reveal-section.reveal-visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>

    {{-- 1. FIXED NAVBAR --}}
    <header class="fixed top-0 inset-x-0 z-50 border-b border-slate-200/80 bg-white/95 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <img src="{{ asset('images/landing/logo.png') }}" alt="Raya POS" class="h-9 w-auto object-contain" />
            </a>

            <nav class="hidden md:flex items-center gap-8 text-sm font-semibold text-slate-600">
                <a href="#fitur" class="hover:text-slate-900 transition-colors">Fitur</a>
                <a href="#bisnis" class="hover:text-slate-900 transition-colors">Tipe Bisnis</a>
                <a href="#outlet" class="hover:text-slate-900 transition-colors">Outlet</a>
                <a href="#harga" class="hover:text-slate-900 transition-colors">Harga</a>
                <a href="#faq" class="hover:text-slate-900 transition-colors">FAQ</a>
            </nav>

            <div class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
                @if (auth()->user())
                    <a href="{{ auth()->user()->is_super_admin ? route('saas.admin') : route('dashboard') }}"
                        class="whitespace-nowrap rounded-lg bg-blue-700 px-3 py-1.5 text-xs sm:px-4 sm:py-2 sm:text-sm font-semibold text-white hover:bg-blue-800 transition-colors">
                        Buka Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                        class="whitespace-nowrap rounded-lg px-2.5 py-1.5 text-xs sm:px-3.5 sm:py-2 sm:text-sm font-semibold text-slate-700 hover:bg-slate-100 transition-colors">
                        Masuk
                    </a>
                    <a href="{{ route('register') }}"
                        class="whitespace-nowrap rounded-lg bg-blue-700 px-3 py-1.5 text-xs sm:px-4 sm:py-2 sm:text-sm font-semibold text-white hover:bg-blue-800 transition-colors">
                        Daftar Gratis
                    </a>
                @endif
            </div>
        </div>
        {{-- Scroll Progress Bar --}}
        <div x-data="{ progress: 0 }"
            @scroll.window="const h = document.documentElement.scrollHeight - window.innerHeight; progress = h > 0 ? Math.min(100, (window.scrollY / h) * 100) : 0;"
            class="absolute bottom-0 left-0 right-0 h-[3px] bg-transparent">
            <div class="h-full bg-gradient-to-r from-blue-700 to-blue-700 transition-[width] duration-150 ease-out"
                :style="'width: ' + progress + '%'"></div>
        </div>
    </header>

    {{-- 2. HERO SECTION --}}
    <section
        class="relative pt-28 pb-16 sm:pt-32 sm:pb-24 bg-[#F8FAFC] bg-grid-pattern text-slate-900 border-b border-slate-200/80 overflow-hidden">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 sm:px-6 lg:grid-cols-12 lg:px-8">
            <div class="lg:col-span-6 space-y-6 lg:pt-6">
                <h1 class="mb-6 text-4xl font-extrabold tracking-tight text-slate-900 sm:text-5xl lg:leading-[1.06]">
                    Kelola Kasir, Stok Resep, dan Keuangan dalam
                    <span class="text-blue-700">Satu Sistem.</span>
                </h1>

                <p class="max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    Dirancang untuk kedai kopi, restoran, dan bakery modern. Setiap transaksi kasir langsung
                    memotong stok bahan baku, mencatat HPP, hingga membentuk jurnal akuntansi otomatis.
                </p>

                <div class="grid grid-cols-2 gap-2.5 pt-1 sm:flex sm:flex-wrap sm:items-center sm:gap-3">
                    <a href="{{ route('register') }}"
                        class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-blue-700 px-3 py-3 text-xs font-bold text-white hover:bg-blue-800 transition-colors sm:px-6 sm:py-3.5 sm:text-sm">
                        Mulai Gratis Sekarang
                    </a>
                    <a href="#outlet"
                        class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-lg border border-slate-300 bg-white px-3 py-3 text-xs font-bold text-slate-700 hover:bg-slate-50 transition-colors sm:px-6 sm:py-3.5 sm:text-sm">
                        Lihat Storefront Outlet
                    </a>
                </div>

                <div class="grid grid-cols-3 gap-4 border-t border-slate-200 pt-6 text-left">
                    <div>
                        <p class="text-lg font-extrabold text-slate-900">Real-Time</p>
                        <p class="text-xs text-slate-500">Sinkronisasi stok &amp; order</p>
                    </div>
                    <div>
                        <p class="text-lg font-extrabold text-slate-900">Multi-Cabang</p>
                        <p class="text-xs text-slate-500">Transfer bahan antar outlet</p>
                    </div>
                    <div>
                        <p class="text-lg font-extrabold text-slate-900">Double-Entry</p>
                        <p class="text-xs text-slate-500">Jurnal &amp; HPP otomatis</p>
                    </div>
                </div>
            </div>

            {{-- Hero Visual Photo --}}
            <div class="lg:col-span-6 lg:-mt-8">
                <div class="overflow-hidden rounded-2xl">
                    <img src="{{ asset('images/landing/hero-pos.jpg') }}" alt="Kasir Raya POS"
                        class="h-[400px] sm:h-[460px] w-full object-cover scale-105 mix-blend-multiply brightness-110 contrast-110" />
                </div>
            </div>
        </div>
    </section>

    {{-- 3. TIPE BISNIS F&B --}}
    <section id="bisnis" data-aos="fade-up" class="py-16 sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Untuk Semua Skala F&amp;B</p>
                <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">
                    Disesuaikan dengan Alur Kerja Dapur &amp; Kasir Anda
                </h2>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-3">
                <div
                    class="group overflow-hidden rounded-2xl border border-slate-200 bg-white hover:-translate-y-1.5 hover:border-blue-300 hover:shadow-xl transition-all duration-300">
                    <div class="h-48 w-full overflow-hidden bg-slate-100">
                        <img src="{{ asset('images/landing/cafe-pos.jpg') }}" alt="Kedai Kopi & Minuman"
                            class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500" />
                    </div>
                    <div class="p-6">
                        <h3 class="text-base font-extrabold text-slate-900">Kedai Kopi &amp; Minuman</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Catat pesanan cepat saat jam sibuk, potong stok susu dan biji kopi per gramasi, serta
                            jalankan program poin member.
                        </p>
                    </div>
                </div>
                <div
                    class="group overflow-hidden rounded-2xl border border-slate-200 bg-white hover:-translate-y-1.5 hover:border-blue-300 hover:shadow-xl transition-all duration-300">
                    <div class="h-48 w-full overflow-hidden bg-slate-100">
                        <img src="{{ asset('images/landing/restaurant-kitchen.jpg') }}" alt="Restoran & Bistro"
                            class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500" />
                    </div>
                    <div class="p-6">
                        <h3 class="text-base font-extrabold text-slate-900">Restoran &amp; Bistro</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Kelola pesanan dine-in maupun takeaway, pantau HPP setiap porsi makanan, dan rekap omzet
                            harian per kasir.
                        </p>
                    </div>
                </div>
                <div
                    class="group overflow-hidden rounded-2xl border border-slate-200 bg-white hover:-translate-y-1.5 hover:border-blue-300 hover:shadow-xl transition-all duration-300">
                    <div class="h-48 w-full overflow-hidden bg-slate-100">
                        <img src="{{ asset('images/landing/bakery-display.jpg') }}" alt="Bakery & Multi-Cabang"
                            class="h-full w-full object-cover group-hover:scale-105 transition-transform duration-500" />
                    </div>
                    <div class="p-6">
                        <h3 class="text-base font-extrabold text-slate-900">Bakery &amp; Multi-Cabang</h3>
                        <p class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Atur transfer stok bahan antar cabang, stok opname berkala, dan storefront pemesanan online
                            untuk tiap outlet.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. INTERACTIVE ACCORDION FEATURE SHOWCASE --}}
    <section id="fitur" data-aos="fade-up" x-data="{ activeFeature: 'pos' }"
        class="bg-white/85 py-16 sm:py-24 border-y border-slate-200/80">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Modul Terintegrasi</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Lima Fitur Inti dalam Satu Aplikasi
                </h2>
                <p class="mt-3 text-base text-slate-600">
                    Pilih modul di bawah untuk melihat bagaimana setiap bagian saling terhubung.
                </p>
            </div>

            <div class="mt-10 grid items-start gap-8 lg:grid-cols-12">
                <div class="lg:col-span-6 space-y-2.5">
                    <button type="button" @click="activeFeature = 'pos'"
                        :class="activeFeature === 'pos' ? 'border-blue-700 bg-blue-50/50' :
                            'border-slate-200 bg-white hover:border-slate-300'"
                        class="w-full rounded-xl border p-4 text-left transition-colors">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-900">1. Kasir POS &amp; Manajemen Order</span>
                            <span class="text-sm font-bold text-blue-700"
                                x-text="activeFeature === 'pos' ? '−' : '+'"></span>
                        </div>
                        <p x-show="activeFeature === 'pos'" x-collapse
                            class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Proses transaksi dine-in dan takeaway dengan cepat, lengkap dengan riwayat order dan
                            dukungan pembayaran tunai maupun non-tunai.
                        </p>
                    </button>

                    <button type="button" @click="activeFeature = 'stok'"
                        :class="activeFeature === 'stok' ? 'border-blue-700 bg-blue-50/50' :
                            'border-slate-200 bg-white hover:border-slate-300'"
                        class="w-full rounded-xl border p-4 text-left transition-colors">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-900">2. Stok Bahan Baku, Opname &amp;
                                Transfer</span>
                            <span class="text-sm font-bold text-blue-700"
                                x-text="activeFeature === 'stok' ? '−' : '+'"></span>
                        </div>
                        <p x-show="activeFeature === 'stok'" x-collapse
                            class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Stok bahan otomatis berkurang sesuai resep menu saat transaksi selesai, disertai fitur
                            opname dan transfer antar cabang.
                        </p>
                    </button>

                    <button type="button" @click="activeFeature = 'loyalty'"
                        :class="activeFeature === 'loyalty' ? 'border-blue-700 bg-blue-50/50' :
                            'border-slate-200 bg-white hover:border-slate-300'"
                        class="w-full rounded-xl border p-4 text-left transition-colors">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-900">3. Loyalty Event &amp; Penukaran Poin</span>
                            <span class="text-sm font-bold text-blue-700"
                                x-text="activeFeature === 'loyalty' ? '−' : '+'"></span>
                        </div>
                        <p x-show="activeFeature === 'loyalty'" x-collapse
                            class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Buat event loyalty per periode dengan katalog hadiah masing-masing. Pelanggan bisa
                            mengumpulkan dan menukar poin langsung.
                        </p>
                    </button>

                    <button type="button" @click="activeFeature = 'akuntansi'"
                        :class="activeFeature === 'akuntansi' ? 'border-blue-700 bg-blue-50/50' :
                            'border-slate-200 bg-white hover:border-slate-300'"
                        class="w-full rounded-xl border p-4 text-left transition-colors">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-900">4. Akuntansi Double-Entry Otomatis</span>
                            <span class="text-sm font-bold text-blue-700"
                                x-text="activeFeature === 'akuntansi' ? '−' : '+'"></span>
                        </div>
                        <p x-show="activeFeature === 'akuntansi'" x-collapse
                            class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Setiap penjualan, pembelian supplier, dan beban HPP langsung membentuk jurnal umum yang rapi
                            tanpa input manual.
                        </p>
                    </button>

                    <button type="button" @click="activeFeature = 'cabang'"
                        :class="activeFeature === 'cabang' ? 'border-blue-700 bg-blue-50/50' :
                            'border-slate-200 bg-white hover:border-slate-300'"
                        class="w-full rounded-xl border p-4 text-left transition-colors">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-bold text-slate-900">5. Multi-Cabang &amp; Storefront
                                Online</span>
                            <span class="text-sm font-bold text-blue-700"
                                x-text="activeFeature === 'cabang' ? '−' : '+'"></span>
                        </div>
                        <p x-show="activeFeature === 'cabang'" x-collapse
                            class="mt-2 text-sm text-slate-600 leading-relaxed">
                            Setiap cabang memiliki katalog, stok, dan tautan storefront pemesanan online sendiri yang
                            terhubung ke kasir.
                        </p>
                    </button>
                </div>

                <div class="lg:col-span-6">
                    <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] p-6 sm:p-8">
                        <div x-show="activeFeature === 'pos'" x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Kasir POS</p>
                            <h3 class="text-xl font-extrabold text-slate-900">Antarmuka Kasir Cepat &amp; Ringan</h3>
                            <p class="text-sm text-slate-600">Dirancang agar kasir baru bisa langsung mengoperasikan
                                tanpa pelatihan panjang.</p>
                            <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-2 text-sm">
                                <div class="flex justify-between"><span class="text-slate-500">Order
                                        #BW01-2026-0042</span><span class="font-bold text-emerald-700">Selesai</span>
                                </div>
                                <div class="flex justify-between"><span class="font-semibold text-slate-900">2x Es
                                        Kopi Susu, 1x Croissant</span><span class="font-bold text-slate-900">Rp
                                        69.000</span></div>
                            </div>
                        </div>

                        <div x-show="activeFeature === 'stok'" x-cloak
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Stok &amp; Resep</p>
                            <h3 class="text-xl font-extrabold text-slate-900">Kontrol Bahan Baku Hingga Gramasi</h3>
                            <p class="text-sm text-slate-600">Pantau sisa bahan di setiap cabang dan lakukan transfer
                                stok antar outlet.</p>
                            <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-2 text-sm">
                                <div class="flex justify-between"><span class="text-slate-600">Biji Kopi
                                        Arabica</span><span class="font-bold text-slate-900">12.4 kg</span></div>
                                <div class="flex justify-between"><span class="text-slate-600">Fresh Milk</span><span
                                        class="font-bold text-blue-700">8.5 L (Perlu Restock)</span></div>
                            </div>
                        </div>

                        <div x-show="activeFeature === 'loyalty'" x-cloak
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Loyalty Event</p>
                            <h3 class="text-xl font-extrabold text-slate-900">Program Poin Berbasis Event</h3>
                            <p class="text-sm text-slate-600">Atur tanggal mulai &amp; selesai event, aturan kelipatan
                                belanja, serta katalog reward.</p>
                            <div
                                class="rounded-xl border border-slate-200 bg-white p-4 flex items-center justify-between text-sm">
                                <div>
                                    <p class="font-bold text-slate-900">Senja Club Points</p>
                                    <p class="text-xs text-slate-500">1 Poin / Rp 10.000</p>
                                </div>
                                <span
                                    class="rounded-md bg-emerald-50 px-2.5 py-1 text-xs font-bold text-emerald-700">Aktif</span>
                            </div>
                        </div>

                        <div x-show="activeFeature === 'akuntansi'" x-cloak
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Akuntansi</p>
                            <h3 class="text-xl font-extrabold text-slate-900">Jurnal Umum Terbentuk Otomatis</h3>
                            <p class="text-sm text-slate-600">Tidak perlu rekap manual di akhir bulan untuk mengetahui
                                margin keuntungan bersih.</p>
                            <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-2 text-sm">
                                <div class="flex justify-between"><span class="text-slate-600">Pendapatan
                                        Penjualan</span><span class="font-bold text-emerald-700">+ Rp 42.500.000</span>
                                </div>
                                <div class="flex justify-between"><span class="text-slate-600">Beban HPP</span><span
                                        class="font-bold text-slate-900">Rp 15.200.000</span></div>
                            </div>
                        </div>

                        <div x-show="activeFeature === 'cabang'" x-cloak
                            x-transition:enter="transition ease-out duration-300"
                            x-transition:enter-start="opacity-0 translate-y-2"
                            x-transition:enter-end="opacity-100 translate-y-0" class="space-y-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-blue-700">Multi-Cabang</p>
                            <h3 class="text-xl font-extrabold text-slate-900">Satu Akun Owner untuk Semua Outlet</h3>
                            <p class="text-sm text-slate-600">Pisahkan hak akses kasir dan manajer per cabang sambil
                                tetap memantau seluruh performa bisnis.</p>
                            <div
                                class="rounded-xl border border-slate-200 bg-white p-4 flex items-center justify-between text-sm">
                                <span class="font-bold text-slate-900">Cabang Banyuwangi &amp; Surabaya</span>
                                <span class="text-xs font-semibold text-blue-700">Tersinkronisasi</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. OUTLET / STOREFRONT SHOWCASE --}}
    <section id="outlet" data-aos="fade-up" class="py-16 sm:py-24 bg-grid-pattern">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-center gap-10 lg:grid-cols-12">
                <div class="lg:col-span-5 space-y-4">
                    <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Storefront Online</p>
                    <h2 class="text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                        Setiap Outlet Punya Halaman Menu Online Sendiri
                    </h2>
                    <p class="text-base text-slate-600 leading-relaxed">
                        Pelanggan bisa melihat menu, harga, dan memesan langsung dari tautan storefront cabang
                        Anda—terhubung otomatis ke kasir dan stok dapur.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('register') }}"
                            class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-5 py-3 text-sm font-bold text-white hover:bg-slate-800 transition-colors">
                            Buat Storefront Outlet Anda →
                        </a>
                    </div>
                </div>



                <div class="lg:col-span-7" x-data="{ activeTenant: 0 }">

                    {{-- Storefront Slider --}}
                    <div class="flex items-center gap-3 sm:gap-4">

                        {{-- Previous Button --}}
                        @if ($tenants->count() > 1)
                            <button type="button"
                                @click="activeTenant = activeTenant === 0
                                ? {{ $tenants->count() - 1 }}
                                : activeTenant - 1"
                                aria-label="Storefront sebelumnya"
                                class="hidden sm:flex h-10 w-10 sm:h-11 sm:w-11 shrink-0
                                items-center justify-center rounded-xl
                                bg-blue-700 text-white
                                shadow-lg shadow-blue-700/25
                                transition-all hover:bg-blue-800
                                hover:scale-105 active:scale-95 p-3">

                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">

                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                        @endif

                        {{-- Tenant Cards --}}
                        <div class="min-w-0 flex-1">

                            @forelse($tenants as $tenant)

                                <div x-show="activeTenant === {{ $loop->index }}" x-cloak
                                    x-transition:enter="transition ease-out duration-300"
                                    x-transition:enter-start="opacity-0 translate-x-4"
                                    x-transition:enter-end="opacity-100 translate-x-0"
                                    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5">

                                    {{-- Browser Top Bar --}}
                                    <div
                                        class="flex items-center justify-between border-b border-slate-200 bg-slate-50 px-3 sm:px-4 py-2.5">

                                        {{-- Browser Dots --}}
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>
                                            <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
                                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                                        </div>

                                        {{-- Storefront URL --}}
                                        <span
                                            class="mx-2 truncate rounded-md border border-slate-200 bg-white px-2 sm:px-3 py-1 text-[10px] sm:text-[11px] font-mono text-slate-500">
                                            Raya POS.id/store/{{ $tenant->slug }}
                                        </span>

                                        {{-- Live Status --}}
                                        <span
                                            class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-0.5 text-[10px] font-bold text-emerald-700">
                                            Live
                                        </span>

                                    </div>

                                    {{-- Storefront Banner --}}
                                    <div class="relative h-32 w-full overflow-hidden bg-slate-900">

                                        <img src="{{ asset('images/landing/cafe-pos.jpg') }}"
                                            alt="{{ $tenant->name }}"
                                            class="h-full w-full object-cover opacity-55" />

                                        <div
                                            class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-900/40 to-transparent">
                                        </div>

                                        <div
                                            class="absolute bottom-4 left-5 right-5 flex items-end justify-between text-white">

                                            <div class="min-w-0">
                                                <span
                                                    class="text-[11px] font-bold uppercase tracking-wider text-amber-400">
                                                    Storefront Resmi
                                                </span>

                                                <h3 class="truncate text-xl font-extrabold">
                                                    {{ $tenant->name }}
                                                </h3>
                                            </div>

                                            <span
                                                class="shrink-0 rounded-full border border-white/20 bg-white/15 px-3 py-1 text-xs font-bold text-white backdrop-blur-md">
                                                {{ $tenant->branches->count() }} Cabang Aktif
                                            </span>

                                        </div>
                                    </div>

                                    {{-- Branch Links --}}
                                    <div class="p-4 sm:p-5">

                                        <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-400">
                                            Pilih Cabang untuk Pesan Online
                                        </p>

                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                                            @foreach ($tenant->branches as $branch)
                                                <a href="{{ route('storefront.branch', [
                                                    'tenantSlug' => $tenant->slug,
                                                    'branchCode' => $branch->code,
                                                ]) }}"
                                                    class="group flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-[#F8FAFC] px-4 py-3 text-sm font-semibold text-slate-800 transition-all hover:border-blue-500 hover:bg-blue-50/60 hover:text-blue-700">

                                                    <div class="min-w-0">
                                                        <span class="block truncate font-bold">
                                                            {{ $branch->name }}
                                                        </span>

                                                        <span class="block text-[11px] text-slate-500">
                                                            Kode: {{ $branch->code }}
                                                        </span>
                                                    </div>

                                                    <span
                                                        class="shrink-0 rounded-lg bg-white px-2.5 py-1 text-xs font-bold text-blue-700 shadow-sm transition-colors group-hover:bg-blue-700 group-hover:text-white">
                                                        Buka ↗
                                                    </span>

                                                </a>
                                            @endforeach

                                        </div>
                                    </div>

                                </div>

                            @empty

                                <div
                                    class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                                    Belum ada outlet terdaftar. Daftar sekarang untuk membuat storefront pertama Anda.
                                </div>

                            @endforelse

                        </div>

                        {{-- Next Button --}}
                        @if ($tenants->count() > 1)
                            <button type="button"
                                @click="activeTenant = activeTenant === {{ $tenants->count() - 1 }}
                            ? 0
                            : activeTenant + 1"
                                aria-label="Storefront berikutnya"
                                class="hidden sm:flex h-10 w-10 sm:h-11 sm:w-11 shrink-0
                                items-center justify-center rounded-xl
                                bg-blue-700 text-white
                                shadow-lg shadow-blue-700/25
                                transition-all hover:bg-blue-800
                                hover:scale-105 active:scale-95 p-3">

                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">

                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        @endif

                    </div>

                    {{-- Slider Indicators --}}
                    @if ($tenants->count() > 1)
                        <div class="mt-5 flex justify-center items-center gap-2">

                            @foreach ($tenants as $tenant)
                                <button type="button" @click="activeTenant = {{ $loop->index }}"
                                    aria-label="Pilih storefront {{ $tenant->name }}"
                                    class="h-2 rounded-full transition-all duration-300"
                                    :style="activeTenant === {{ $loop->index }} ?
                                        'width: 24px; background-color: #1d4ed8;' :
                                        'width: 8px; background-color: #64748b;'"></button>
                            @endforeach

                        </div>
                    @endif

                </div>


            </div>
        </div>
    </section>

    {{-- 6. PRICING PLANS --}}
    <section id="harga" data-aos="fade-up" class="bg-white/85 py-16 sm:py-24 border-y border-slate-200/80">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-700">Paket Berlangganan</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Harga Transparan Sesuai Skala Bisnis
                </h2>
                <p class="mt-3 text-base text-slate-600">
                    Mulai dari satu kedai hingga jaringan restoran multi-cabang.
                </p>
            </div>

            <div class="mt-12 grid gap-6 lg:grid-cols-3">
                @foreach ($plans as $plan)
                    <div
                        class="flex flex-col justify-between rounded-2xl border {{ $loop->index === 1 ? 'border-blue-700 bg-blue-50/20 shadow-md' : 'border-slate-200 bg-white' }} p-7">
                        <div>
                            <div class="flex items-center justify-between">
                                <h3 class="text-xl font-extrabold text-slate-900">{{ $plan->name }}</h3>
                                @if ($loop->index === 1)
                                    <span
                                        class="rounded-md bg-blue-700 px-2.5 py-1 text-[11px] font-bold text-white">Populer</span>
                                @endif
                            </div>
                            <div class="mt-4 flex items-baseline gap-1">
                                <span class="text-3xl font-extrabold text-slate-900">
                                    {{ (float) $plan->price <= 0 ? 'Gratis' : 'Rp ' . number_format($plan->price, 0, ',', '.') }}
                                </span>
                                <span class="text-sm text-slate-500">
                                    {{ (float) $plan->price <= 0 ? '/14 hari' : ($plan->billing_cycle === 'yearly' ? '/tahun' : '/bulan') }}
                                </span>
                            </div>
                            <ul class="mt-6 space-y-3 text-sm text-slate-600">
                                @foreach ($plan->features ?? [] as $feature)
                                    @php
                                        $key = is_object($feature) ? $feature->feature_key ?? '' : '';
                                        $val = is_object($feature) ? $feature->feature_value ?? '' : (string) $feature;
                                        $label = match ($key) {
                                            'max_branches' => "Maksimal {$val} Cabang",
                                            'max_users' => "Maksimal {$val} Pengguna",
                                            'loyalty_module' => $val === 'true' || $val === '1'
                                                ? 'Modul Loyalty & Reward Aktif'
                                                : 'Tanpa Modul Loyalty',
                                            'accounting_module' => 'Modul Akuntansi: ' . ucfirst($val),
                                            default => $key
                                                ? ucfirst(str_replace('_', ' ', $key)) . ': ' . $val
                                                : $val,
                                        };
                                    @endphp
                                    <li class="flex items-start gap-2.5">
                                        <span class="mt-0.5 text-emerald-600 font-bold">✓</span>
                                        <span>{{ $label }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <a href="{{ route('register') }}"
                            class="mt-8 block w-full rounded-lg {{ $loop->index === 1 ? 'bg-blue-700 text-white hover:bg-blue-800' : 'bg-slate-900 text-white hover:bg-slate-800' }} py-3 text-center text-sm font-bold transition-colors">
                            Daftar Sekarang
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 7. FAQ ACCORDION --}}
    <section id="faq" data-aos="fade-up" x-data="{ openFaq: 1 }" class="py-16 sm:py-24">
        <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8">
            <div class="text-center">
                <p class="text-xs font-bold uppercase tracking-widest text-blue-700">FAQ</p>
                <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">
                    Pertanyaan yang Sering Diajukan
                </h2>
            </div>

            <div class="mt-10 space-y-3">
                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <button type="button" @click="openFaq = openFaq === 1 ? null : 1"
                        class="flex w-full items-center justify-between px-6 py-4 text-left text-sm font-bold text-slate-900">
                        <span>Apakah Raya POS bisa digunakan untuk banyak cabang sekaligus?</span>
                        <span class="text-blue-700" x-text="openFaq === 1 ? '−' : '+'"></span>
                    </button>
                    <div x-show="openFaq === 1" x-collapse class="px-6 pb-4 text-sm text-slate-600">
                        Ya. Anda dapat mengelola banyak cabang dari satu dashboard owner, lengkap dengan stok terpisah,
                        transfer bahan antar cabang, dan laporan gabungan.
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <button type="button" @click="openFaq = openFaq === 2 ? null : 2"
                        class="flex w-full items-center justify-between px-6 py-4 text-left text-sm font-bold text-slate-900">
                        <span>Bagaimana cara kerja pemotongan stok &amp; HPP otomatis?</span>
                        <span class="text-blue-700" x-text="openFaq === 2 ? '−' : '+'"></span>
                    </button>
                    <div x-show="openFaq === 2" x-collapse class="px-6 pb-4 text-sm text-slate-600">
                        Setiap menu dapat dihubungkan dengan resep bahan baku. Saat kasir menyelesaikan order, stok
                        bahan otomatis berkurang dan jurnal HPP langsung tercatat.
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <button type="button" @click="openFaq = openFaq === 3 ? null : 3"
                        class="flex w-full items-center justify-between px-6 py-4 text-left text-sm font-bold text-slate-900">
                        <span>Apakah bisa membuat event loyalty poin dengan periode tertentu?</span>
                        <span class="text-blue-700" x-text="openFaq === 3 ? '−' : '+'"></span>
                    </button>
                    <div x-show="openFaq === 3" x-collapse class="px-6 pb-4 text-sm text-slate-600">
                        Bisa. Anda dapat membuat beberapa event loyalty dengan tanggal mulai dan selesai, serta katalog
                        reward masing-masing.
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 8. CTA BANNER --}}
    <section data-aos="fade-up" class="px-4 pb-16 sm:px-6 lg:px-8">
        <div
            class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm sm:flex-row sm:items-center sm:p-10">
            <div class="max-w-xl">
                <h2 class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Belum tahu mulai dari
                    mana?</h2>
                <p class="mt-2 text-sm text-slate-600 sm:text-base">
                    Buat akun gratis dalam hitungan menit dan kelola kasir, stok, loyalty, dan akuntansi F&amp;B dalam
                    satu tempat.
                </p>
            </div>
            <div class="flex flex-wrap shrink-0 gap-3">
                <a href="{{ route('register') }}"
                    class="rounded-lg bg-blue-700 px-6 py-3 text-sm font-bold text-white hover:bg-blue-800 transition-colors">
                    Daftar Gratis Sekarang
                </a>
                <a href="{{ route('login') }}"
                    class="rounded-lg border border-slate-300 bg-white px-6 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50 transition-colors">
                    Masuk ke Akun
                </a>
            </div>
        </div>
    </section>

    {{-- 9. FOOTER --}}
    <footer class="border-t border-slate-200 bg-white pt-14 pb-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="grid gap-10 pb-12 sm:grid-cols-2 lg:grid-cols-12">
                <div class="lg:col-span-4 space-y-3">
                    <div class="flex items-center gap-2.5">
                        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                            <img src="{{ asset('images/landing/logo.png') }}" alt="Raya POS"
                                class="h-9 w-auto object-contain" />
                        </a>
                    </div>
                    <p class="max-w-xs text-sm leading-relaxed text-slate-500">
                        Platform kasir POS, stok bahan baku, loyalty event, dan akuntansi double-entry untuk bisnis
                        F&amp;B modern.
                    </p>
                </div>

                <div class="lg:col-span-3 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-900">Produk</p>
                    <ul class="space-y-2.5 text-sm text-slate-600">
                        <li><a href="#fitur" class="hover:text-blue-700 transition-colors">Fitur Utama</a></li>
                        <li><a href="#bisnis" class="hover:text-blue-700 transition-colors">Tipe Bisnis F&amp;B</a>
                        </li>
                        <li><a href="#outlet" class="hover:text-blue-700 transition-colors">Storefront Outlet</a></li>
                        <li><a href="#harga" class="hover:text-blue-700 transition-colors">Harga Paket</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-2 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-900">Akses</p>
                    <ul class="space-y-2.5 text-sm text-slate-600">
                        <li><a href="{{ route('login') }}" class="hover:text-blue-700 transition-colors">Masuk</a>
                        </li>
                        <li><a href="{{ route('register') }}" class="hover:text-blue-700 transition-colors">Daftar
                                Gratis</a></li>
                        <li><a href="#faq" class="hover:text-blue-700 transition-colors">FAQ</a></li>
                    </ul>
                </div>

                <div class="lg:col-span-3 space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-900">Dukungan</p>
                    <ul class="space-y-2.5 text-sm text-slate-600">
                        <li>support@Raya POS.id</li>
                        <li>Senin – Minggu, 08.00 – 22.00 WIB</li>
                    </ul>
                </div>
            </div>

            <div
                class="flex flex-col items-center justify-between gap-3 border-t border-slate-200 pt-6 text-xs text-slate-500 sm:flex-row">
                <p>&copy; {{ date('Y') }} Raya POS. Seluruh hak cipta dilindungi.</p>
                <p>Dibuat untuk operasional F&amp;B multi-cabang.</p>
            </div>
        </div>
    </footer>

    {{-- FLOATING ACTION BUTTONS (SCROLL TOP + WHATSAPP) --}}
    <div x-data="{ showTop: false }" @scroll.window="showTop = window.scrollY > 300"
        class="fixed bottom-5 right-5 z-50 flex flex-col items-end gap-2.5">
        <button type="button" x-show="showTop" x-cloak x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })" aria-label="Kembali ke atas"
            class="flex h-11 w-11 items-center justify-center rounded-xl bg-blue-700 text-white shadow-lg shadow-blue-700/25 hover:bg-blue-800 hover:-translate-y-0.5 transition-all">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
            </svg>
        </button>

        <a href="https://wa.me/6281234567890?text=Halo%20Raya POS%2C%20saya%20ingin%20tanya%20tentang%20aplikasi%20kasir%20F%26B"
            target="_blank" rel="noopener noreferrer"
            class="inline-flex items-center gap-2.5 rounded-full bg-[#25D366] px-4 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-600/25 hover:bg-[#20BD5A] hover:-translate-y-0.5 transition-all">
            <svg class="h-5 w-5 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                <path
                    d="M20.52 3.48A11.86 11.86 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.96L0 24l6.31-1.65a11.86 11.86 0 005.75 1.47h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.45-8.44zM12.07 21.8h-.01a9.86 9.86 0 01-5.02-1.37l-.36-.21-3.74.98 1-3.65-.24-.37a9.86 9.86 0 01-1.52-5.28c0-5.45 4.44-9.89 9.9-9.89 2.64 0 5.12 1.03 6.99 2.9a9.82 9.82 0 012.89 6.99c0 5.46-4.44 9.9-9.89 9.9zm5.42-7.41c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.61-.92-2.21-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.79.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.22 3.08.15.2 2.1 3.2 5.08 4.49.71.31 1.26.49 1.69.63.71.23 1.36.2 1.87.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.41-.07-.13-.27-.2-.57-.35z" />
            </svg>
            <span>Chat WhatsApp</span>
        </a>
    </div>

    <script>
        (function() {
            const initScrollReveal = () => {
                const sections = document.querySelectorAll('.reveal-section');
                if (!('IntersectionObserver' in window)) return;

                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (entry.isIntersecting) {
                            entry.target.classList.remove('reveal-hidden');
                            entry.target.classList.add('reveal-visible');
                            observer.unobserve(entry.target);
                        }
                    });
                }, {
                    threshold: 0.08,
                    rootMargin: '0px 0px -40px 0px'
                });

                sections.forEach((el) => {
                    const rect = el.getBoundingClientRect();
                    if (rect.top > window.innerHeight * 0.92) {
                        el.classList.add('reveal-hidden');
                    } else {
                        el.classList.add('reveal-visible');
                    }
                    observer.observe(el);
                });
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initScrollReveal);
            } else {
                initScrollReveal();
            }
            document.addEventListener('livewire:navigated', initScrollReveal);
        })();
    </script>
</div>
