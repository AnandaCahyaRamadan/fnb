@php
    $ctx = app(\App\Services\TenantContextService::class);
    $domainCtx = app(\App\Services\DomainContextService::class);
    $activeTenant = $ctx->tenant();
    $activeBranch = $ctx->branch();
    $isPlatformAdmin = !$domainCtx->isDomainLocked() && (auth()->user()?->is_platform_admin ?? false);
    $activeRole = $isPlatformAdmin && !$activeTenant ? 'Platform Super Admin' : $ctx->activeRoleName();
    $subGuard = app(\App\Services\SubscriptionGuardService::class);
    $subEval = $activeTenant ? $subGuard->evaluate($activeTenant) : null;
    $fullAccountingEnabled = $activeTenant ? $subGuard->hasFullAccounting($activeTenant) : true;
    $pendingOrdersCount =
        $activeTenant && $ctx->hasAnyPermission(['pos.access', 'reports.view'])
            ? \App\Models\Order::query()
                ->where('tenant_id', $activeTenant->id)
                ->when($activeBranch, fn($q) => $q->where('branch_id', $activeBranch->id))
                ->where('status', 'pending_payment')
                ->count()
            : 0;

    $navGroups = [];

    if ($isPlatformAdmin) {
        $currentSection = request()->routeIs('saas.admin') ? request()->query('section', 'overview') : null;
        $navGroups = array_merge($navGroups, [
            [
                'label' => 'Platform Overview',
                'items' => [
                    [
                        'url' => route('saas.admin', ['section' => 'overview']),
                        'active' => $currentSection === 'overview',
                        'label' => 'Ringkasan & MRR',
                        'icon' =>
                            'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z',
                    ],
                ],
            ],
            [
                'label' => 'Pelanggan & Akses',
                'items' => [
                    [
                        'url' => route('saas.admin', ['section' => 'tenants']),
                        'active' => $currentSection === 'tenants',
                        'label' => 'Tenant & Kuota',
                        'icon' =>
                            'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
                    ],
                    [
                        'url' => route('saas.admin', ['section' => 'users']),
                        'active' => $currentSection === 'users',
                        'label' => 'Pengguna & Admin',
                        'icon' =>
                            'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                    ],
                    [
                        'url' => route('saas.admin', ['section' => 'domains']),
                        'active' => $currentSection === 'domains',
                        'label' => 'Domain Cabang',
                        'icon' =>
                            'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9',
                    ],
                ],
            ],
            [
                'label' => 'Billing & Sistem',
                'items' => [
                    [
                        'url' => route('saas.admin', ['section' => 'plans']),
                        'active' => $currentSection === 'plans',
                        'label' => 'Paket & Fitur SaaS',
                        'icon' =>
                            'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                    ],
                    [
                        'url' => route('saas.admin', ['section' => 'billing']),
                        'active' => $currentSection === 'billing',
                        'label' => 'Invoice & Audit Billing',
                        'icon' =>
                            'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
                    ],
                ],
            ],
        ]);
    }

    if ($activeTenant) {
        $tenantNavGroups = [
            [
                'label' => 'Utama',
                'items' => [
                    [
                        'route' => 'dashboard',
                        'label' => 'Dashboard',
                        'permissions' => [],
                        'icon' =>
                            'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
                    ],
                    [
                        'route' => 'pos',
                        'label' => 'Kasir POS',
                        'permissions' => ['pos.access'],
                        'icon' =>
                            'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
                    ],
                    [
                        'route' => 'orders',
                        'label' => 'Riwayat Order',
                        'badge' => $pendingOrdersCount > 0 ? (string) $pendingOrdersCount : null,
                        'permissions' => ['pos.access', 'reports.view'],
                        'icon' =>
                            'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
                    ],
                ],
            ],
            [
                'label' => 'Menu & Pelanggan',
                'items' => [
                    [
                        'route' => 'catalog',
                        'label' => 'Katalog & Resep',
                        'permissions' => ['catalog.manage'],
                        'icon' =>
                            'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
                    ],
                    [
                        'route' => 'customers',
                        'label' => 'Pelanggan & Loyalty',
                        'permissions' => ['customers.manage', 'loyalty.manage'],
                        'icon' =>
                            'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
                    ],
                ],
            ],
            [
                'label' => 'Stok & Pembelian',
                'items' => [
                    [
                        'route' => 'inventory',
                        'label' => 'Bahan, Opname & Transfer',
                        'permissions' => ['inventory.manage'],
                        'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                    ],
                    [
                        'route' => 'purchases',
                        'label' => 'Pembelian & Supplier',
                        'permissions' => ['purchase.manage'],
                        'icon' =>
                            'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
                    ],
                ],
            ],
            [
                'label' => 'Keuangan & SaaS',
                'items' => [
                    [
                        'route' => 'accounting',
                        'label' => 'Akuntansi & Jurnal',
                        'permissions' => ['accounting.manage'],
                        'badge' => !$fullAccountingEnabled ? 'Growth+' : null,
                        'icon' =>
                            'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                    ],
                    [
                        'route' => 'reports',
                        'label' => 'Laporan Lengkap',
                        'permissions' => ['reports.view'],
                        'icon' =>
                            'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
                    ],
                    [
                        'route' => 'attendances',
                        'label' => 'Absensi Pegawai',
                        'permissions' => [],
                        'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    ],
                    [
                        'route' => 'payrolls',
                        'label' => 'Gaji & Kasbon',
                        'permissions' => ['accounting.manage', 'settings.manage'],
                        'icon' =>
                            'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
                    ],
                    [
                        'route' => 'settings',
                        'label' => 'Cabang, Role & Pengaturan',
                        'permissions' => ['settings.manage', 'users.manage'],
                        'icon' =>
                            'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
                    ],
                    [
                        'route' => 'subscription',
                        'label' => 'Langganan SaaS',
                        'permissions' => ['subscription.manage'],
                        'icon' =>
                            'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
                    ],
                ],
            ],
        ];

        foreach ($tenantNavGroups as $group) {
            $visibleItems = array_values(
                array_filter($group['items'], fn(array $item): bool => $ctx->hasAnyPermission($item['permissions'])),
            );

            if (!empty($visibleItems)) {
                $navGroups[] = [
                    'label' => $group['label'],
                    'items' => $visibleItems,
                ];
            }
        }
    }
@endphp
<!DOCTYPE html>
<html lang="id" class="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Raya POS - POS SaaS F&B' }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/landing/icon.png') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800" rel="stylesheet"
        media="print" onload="this.media='all'" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        .notyf__toast {
            border-radius: 0.75rem !important;
            overflow: hidden !important;
            padding: 0.65rem 1rem !important;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.18) !important;
            font-size: 0.78rem !important;
            font-weight: 600 !important;
            max-width: 22rem !important;
        }

        .notyf__toast--success {
            background: #059669 !important;
            color: #ffffff !important;
        }

        .notyf__toast--error {
            background: #dc2626 !important;
            color: #ffffff !important;
        }

        .notyf__ripple {
            display: none !important;
        }

        .notyf__dismiss,
        .notyf__dismiss-btn {
            background: transparent !important;
            color: rgba(255, 255, 255, 0.85) !important;
        }
    </style>
    <style>
        main .grid {
            align-items: start;
        }

        main .grid>* {
            min-width: 0;
        }

        main .overflow-hidden.rounded-2xl.border.bg-white:has(table) {
            padding: 1.25rem;
        }

        main table th,
        main table td {
            white-space: nowrap;
            padding: 0.65rem 0.75rem !important;
        }

        main table tbody tr:hover {
            background-color: rgba(248, 250, 252, 0.8);
        }

        @media (max-width: 768px) {
            main .overflow-hidden.rounded-2xl.border.bg-white:has(table) {
                padding: 1.25rem;
            }

            main table th,
            main table td {
                padding-left: 0.75rem !important;
                padding-right: 0.75rem !important;
            }
        }

        @media print {
            body * {
                visibility: hidden !important;
            }

            #receipt-print-area,
            #receipt-print-area *,
            #report-print-area,
            #report-print-area * {
                visibility: visible !important;
            }

            #receipt-print-area {
                position: fixed !important;
                left: 0 !important;
                right: 0 !important;
                top: 0 !important;
                margin: 0 auto !important;
            }

            #report-print-area {
                position: absolute !important;
                left: 0 !important;
                right: 0 !important;
                top: 0 !important;
                width: 100% !important;
                padding: 12px !important;
            }
        }

        .swal2-popup {
            width: 22rem !important;
            max-width: 92vw !important;
            border-radius: 1.25rem !important;
            padding: 1.25rem 1.5rem 1.5rem !important;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        }

        .swal2-icon {
            transform: scale(0.72);
            margin: 0.25rem auto 0.25rem !important;
        }

        .swal2-title {
            font-size: 1rem !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            padding-top: 0.25rem !important;
        }

        .swal2-html-container {
            font-size: 0.8125rem !important;
            color: #64748b !important;
            margin-top: 0.35rem !important;
        }

        .swal2-actions {
            gap: 0.1rem !important;
            margin-top: 1.25rem !important;
        }

        button:not(:disabled),
        [role="button"]:not(:disabled),
        [wire\:click]:not(:disabled) {
            transition: transform 90ms ease, opacity 90ms ease;
            -webkit-tap-highlight-color: transparent;
        }

        button:not(:disabled):active,
        [role="button"]:not(:disabled):active,
        [wire\:click]:not(:disabled):active {
            transform: scale(0.97);
        }

        .space-y-2>.select2-container:not(:last-child) {
            margin-bottom: 0.5rem !important;
        }

        .space-y-2\.5>.select2-container:not(:last-child) {
            margin-bottom: 0.625rem !important;
        }

        .space-y-3>.select2-container:not(:last-child) {
            margin-bottom: 0.75rem !important;
        }

        .space-y-4>.select2-container:not(:last-child) {
            margin-bottom: 1rem !important;
        }

        .space-y-5>.select2-container:not(:last-child) {
            margin-bottom: 1.25rem !important;
        }

        .space-y-6>.select2-container:not(:last-child) {
            margin-bottom: 1.5rem !important;
        }

        .select2-container--default .select2-selection--single {
            height: 38px !important;
            border-radius: 0.75rem !important;
            border: 1px solid #e2e8f0 !important;
            background-color: #ffffff !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 0.5rem !important;
            font-size: 0.8125rem !important;
        }

        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.12) !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #0f172a !important;
            line-height: 36px !important;
            padding-left: 0.25rem !important;
            font-weight: 500 !important;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px !important;
            right: 6px !important;
        }

        .select2-dropdown {
            margin-top: 4px !important;
            border-radius: 0.75rem !important;
            border: 1px solid #e2e8f0 !important;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.12) !important;
            overflow: hidden !important;
            padding: 0.25rem !important;
            background: #ffffff !important;
            z-index: 9999 !important;
        }

        .select2-search--dropdown {
            padding: 0.25rem 0.25rem 0.375rem !important;
        }

        .select2-search__field {
            border-radius: 0.5rem !important;
            border: 1px solid #e2e8f0 !important;
            padding: 0.375rem 0.625rem !important;
            font-size: 0.75rem !important;
            outline: none !important;
        }

        .select2-search__field:focus {
            border-color: #3b82f6 !important;
        }

        .select2-results__option {
            border-radius: 0.5rem !important;
            padding: 0.45rem 0.625rem !important;
            font-size: 0.8125rem !important;
            color: #334155 !important;
            margin-bottom: 1px !important;
        }

        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background-color: #1d4ed8 !important;
            color: #ffffff !important;
        }

        .select2-container--default .select2-results__option--selected {
            background-color: #eff6ff !important;
            color: #1d4ed8 !important;
            font-weight: 600 !important;
        }

        @media (max-width: 1023px) {

            *,
            *::before,
            *::after {
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
            }

            #app-sidebar {
                transform: translateX(-100%);
                transition: transform 200ms ease-out;
                will-change: transform;
            }

            #app-sidebar.sidebar-open {
                transform: translateX(0);
            }

            #app-sidebar-backdrop {
                display: none;
            }

            #app-sidebar-backdrop.sidebar-open {
                display: block;
            }
        }
    </style>
    <script>
        window.__openSidebar = function() {
            var sb = document.getElementById('app-sidebar');
            var bd = document.getElementById('app-sidebar-backdrop');
            if (sb) sb.classList.add('sidebar-open');
            if (bd) {
                bd.classList.add('sidebar-open');
                bd.style.display = 'block';
            }
        };
        window.__closeSidebar = function() {
            var sb = document.getElementById('app-sidebar');
            var bd = document.getElementById('app-sidebar-backdrop');
            if (sb) sb.classList.remove('sidebar-open');
            if (bd) {
                bd.classList.remove('sidebar-open');
                bd.style.display = 'none';
            }
        };
    </script>
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <div class="flex min-h-screen">
        <!-- Mobile backdrop -->
        <div id="app-sidebar-backdrop" onclick="window.__closeSidebar()" style="display: none; z-index: 35;"
            class="fixed inset-0 bg-slate-900/25 lg:hidden"></div>

        <!-- Light Sidebar -->
        <aside id="app-sidebar" style="z-index: 40;"
            class="fixed inset-y-0 left-0 flex w-72 sm:w-64 shrink-0 flex-col border-r border-slate-200 bg-white lg:sticky lg:top-0 lg:h-screen">
            <div class="flex h-16 items-center justify-between gap-3 border-b border-slate-100 px-5">
                <div class="flex items-center gap-3 min-w-0">
                    <img src="{{ asset('images/landing/icon.png') }}" alt="Raya POS"
                        class="h-9 w-9 shrink-0 rounded-xl object-contain" />
                    <div class="min-w-0">
                        <div class="truncate text-base font-extrabold tracking-tight text-slate-900">Raya POS</div>
                        <div class="truncate text-[11px] font-medium text-slate-500">F&amp;B Multi-Branch SaaS</div>
                    </div>
                </div>
                <button type="button" onclick="window.__closeSidebar()"
                    class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 lg:hidden"
                    aria-label="Tutup Menu">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
                @foreach ($navGroups as $group)
                    <div>
                        <div class="mb-1.5 px-3 text-[11px] font-bold uppercase tracking-wider text-slate-400">
                            {{ $group['label'] }}
                        </div>
                        <div class="space-y-0.5">
                            @foreach ($group['items'] as $item)
                                @php
                                    $isActive = $item['active'] ?? request()->routeIs($item['route'] ?? '');
                                    $href = $item['url'] ?? route($item['route']);
                                @endphp
                                <a href="{{ $href }}" onclick="window.__closeSidebar()"
                                    style="{{ $isActive ? 'color:#1d4ed8;' : 'color:#475569;' }}"
                                    class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors {{ $isActive ? 'bg-blue-100/80 text-blue-700 font-semibold' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    <svg class="h-4.5 w-4.5 shrink-0 {{ $isActive ? 'text-blue-700' : 'text-slate-400' }}"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}" />
                                    </svg>
                                    <span class="flex-1">{{ $item['label'] }}</span>
                                    @if (!empty($item['badge']))
                                        <span
                                            class="rounded-md bg-amber-100 px-1.5 py-0.5 text-[10px] font-extrabold text-amber-800">{{ $item['badge'] }}</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </nav>
        </aside>

        <!-- Main Workspace -->
        <div class="flex min-w-0 flex-1 flex-col">
            <!-- Top Header -->
            <header style="z-index: 30;"
                class="sticky top-0 flex h-16 items-center justify-between gap-2 border-b border-slate-200 bg-white px-3 sm:px-6">
                <div class="flex shrink-0 items-center gap-2 lg:min-w-0 lg:flex-1">
                    <button type="button" onclick="window.__openSidebar()" style="color:#334155;"
                        class="shrink-0 rounded-lg border border-slate-200 bg-white p-2 text-slate-700 hover:bg-slate-100 lg:hidden"
                        aria-label="Buka Menu">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="hidden sm:block truncate text-base sm:text-lg font-bold text-slate-900">
                        {{ $title ?? 'Dashboard' }}</h1>
                </div>

                <div class="flex min-w-0 flex-1 items-center justify-end gap-1.5 sm:gap-2 lg:flex-initial">
                    <livewire:components.tenant-branch-switcher />
                    <div class="relative shrink-0" id="profile-menu-wrapper">
                        <button type="button" onclick="event.stopPropagation(); window.__toggleProfileMenu()"
                            class="flex items-center gap-2 rounded-xl p-1 pr-2 hover:bg-slate-100 transition"
                            aria-label="Menu Profil" aria-expanded="false" id="profile-menu-btn">
                            <div
                                class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-700">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                                </svg>
                            </div>
                            <div class="hidden md:block min-w-0 max-w-[150px] text-left leading-tight">
                                <div class="truncate text-xs font-semibold text-slate-900">{{ auth()->user()->name }}
                                </div>
                                <div class="truncate text-[10px] text-slate-500">{{ $activeRole }}</div>
                            </div>
                            <svg class="h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div id="profile-dropdown-menu"
                            class="hidden absolute right-0 mt-2 w-56 origin-top-right rounded-2xl border border-slate-200 bg-white p-1.5 shadow-lg z-50">
                            <div class="border-b border-slate-100 px-3 py-2">
                                <div class="truncate text-xs font-bold text-slate-900">{{ auth()->user()->name }}
                                </div>
                                <div class="truncate text-[11px] text-slate-500">{{ $activeRole }}</div>
                            </div>
                            <button type="button" onclick="window.__closeProfileMenu(); confirmLogout();"
                                class="mt-1 flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-xs font-semibold text-rose-600 hover:bg-rose-50 transition">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                </svg>
                                <span>Logout</span>
                            </button>
                        </div>
                    </div>
                    <form id="logout-form-header" method="POST" action="{{ route('logout') }}" class="hidden">
                        @csrf
                    </form>
                </div>
            </header>

            <!-- Content -->
            <main class="flex-1 min-w-0 max-w-full overflow-x-hidden p-3 sm:p-6">
                @if (session('subscription_blocked') || ($subEval && !$subEval['allowed']))
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-800">
                        <span>{{ session('subscription_blocked') ?? $subEval['message'] }}</span>
                        @if ($ctx->hasPermission('subscription.manage'))
                            <a href="{{ route('subscription') }}"
                                class="rounded-lg bg-rose-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-rose-700">Aktifkan
                                Paket Sekarang</a>
                        @endif
                    </div>
                @elseif($subEval && $subEval['status'] === 'trial')
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs font-semibold text-amber-900">
                        <span>Masa Trial Gratis tersisa <strong>{{ $subEval['days_remaining'] }} hari</strong>
                            (berakhir {{ $subEval['subscription']->trial_ends_at?->format('d M Y') }}).</span>
                        @if ($ctx->hasPermission('subscription.manage'))
                            <a href="{{ route('subscription') }}"
                                class="rounded-lg bg-amber-600 px-3 py-1 text-xs font-bold text-white hover:bg-amber-700">Pilih
                                Paket</a>
                        @endif
                    </div>
                @elseif($subEval && $subEval['status'] === 'past_due')
                    <div
                        class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-800">
                        <span>{{ $subEval['message'] }}</span>
                        @if ($ctx->hasPermission('subscription.manage'))
                            <a href="{{ route('subscription') }}"
                                class="rounded-lg bg-rose-600 px-3 py-1 text-xs font-bold text-white hover:bg-rose-700">Bayar
                                Tagihan</a>
                        @endif
                    </div>
                @endif
                @if (session('status'))
                    <div
                        class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('status') }}
                    </div>
                @endif
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
    <script>
        window.Toast = {
            fire: ({
                icon = 'success',
                title = ''
            }) => {
                if (!title || !window.Notyf) return;
                if (!window.__notyfInstance) {
                    window.__notyfInstance = new window.Notyf({
                        duration: 3200,
                        ripple: false,
                        position: {
                            x: 'right',
                            y: 'top'
                        },
                        dismissible: true,
                    });
                }
                if (icon === 'error') {
                    window.__notyfInstance.error(title);
                } else {
                    window.__notyfInstance.success(title);
                }
            },
        };

        window.printReceipt = function() {
            const area = document.getElementById('receipt-print-area');
            if (!area) return;
            const clone = area.cloneNode(true);
            clone.querySelectorAll('button, [data-no-print]').forEach((el) => el.remove());

            const iframe = document.createElement('iframe');
            iframe.style.position = 'fixed';
            iframe.style.right = '0';
            iframe.style.bottom = '0';
            iframe.style.width = '0';
            iframe.style.height = '0';
            iframe.style.border = '0';
            document.body.appendChild(iframe);

            const doc = iframe.contentWindow.document;
            doc.open();
            doc.write(`<!DOCTYPE html><html><head><meta charset="utf-8"><title>Struk Pembayaran</title><style>
                body { font-family: system-ui, -apple-system, sans-serif; margin: 0; padding: 16px; color: #0f172a; }
                .receipt { max-width: 320px; margin: 0 auto; font-size: 12px; }
                .text-center { text-align: center; }
                .font-bold, .font-extrabold { font-weight: 700; }
                .flex { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
                .divide-y > * { border-top: 1px dashed #cbd5e1; padding: 6px 0; }
                .border-y { border-top: 1px dashed #94a3b8; border-bottom: 1px dashed #94a3b8; margin: 10px 0; padding: 6px 0; }
                .bg-slate-50 { background: #f8fafc; padding: 8px; border-radius: 6px; margin-top: 8px; }
                .text-slate-500, .text-slate-400 { color: #64748b; font-size: 11px; }
                .mt-3 { margin-top: 10px; }
                .pt-3 { padding-top: 10px; }
                .border-t { border-top: 1px dashed #cbd5e1; }
                @media print { @page { margin: 8mm; } }
                .swal2-popup {
            width: 22rem !important;
            max-width: 92vw !important;
            border-radius: 1.25rem !important;
            padding: 1.25rem 1.5rem 1.5rem !important;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
        }
        .swal2-icon {
            transform: scale(0.72);
            margin: 0.25rem auto 0.25rem !important;
        }
        .swal2-title {
            font-size: 1rem !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            padding-top: 0.25rem !important;
        }
        .swal2-html-container {
            font-size: 0.8125rem !important;
            color: #64748b !important;
            margin-top: 0.35rem !important;
        }
        .swal2-actions {
            gap: 0.5rem !important;
            margin-top: 1.25rem !important;
        }
        .notyf__toast {
            border-radius: 0.875rem !important;
            overflow: hidden !important;
            padding: 0.75rem 1rem !important;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            box-shadow: 0 10px 25px -5px rgba(15, 23, 42, 0.18) !important;
            max-width: 22rem !important;
        }
        .notyf__toast--success {
            background: #059669 !important;
        }
        .notyf__toast--error {
            background: #dc2626 !important;
        }
        .notyf__ripple {
            display: none !important;
        }
        .notyf__dismiss,
        .notyf__dismiss-btn {
            background: transparent !important;
        }
    </style><\/head><body><div class="receipt">${clone.innerHTML}</div><\/body><\/html>`);
            doc.close();

            iframe.contentWindow.focus();
            setTimeout(() => {
                iframe.contentWindow.print();
                setTimeout(() => iframe.remove(), 1000);
            }, 150);
        };

        window.swalConfirm = function(title, text = '', confirmText = 'Ya, Lanjutkan') {
            return Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                showCancelButton: true,
                buttonsStyling: false,
                confirmButtonText: confirmText,
                cancelButtonText: 'Batal',
                customClass: {
                    confirmButton: 'mx-1.5 rounded-xl bg-blue-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-blue-800 cursor-pointer',
                    cancelButton: 'mx-1.5 rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-200 cursor-pointer',
                },
            });
        };

        window.__toggleProfileMenu = function() {
            const menu = document.getElementById('profile-dropdown-menu');
            const btn = document.getElementById('profile-menu-btn');
            if (!menu) return;
            const isHidden = menu.classList.contains('hidden');
            menu.classList.toggle('hidden', !isHidden);
            if (btn) btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        };

        window.__closeProfileMenu = function() {
            const menu = document.getElementById('profile-dropdown-menu');
            const btn = document.getElementById('profile-menu-btn');
            if (menu) menu.classList.add('hidden');
            if (btn) btn.setAttribute('aria-expanded', 'false');
        };

        if (!window.__profileMenuClickBound) {
            window.__profileMenuClickBound = true;
            document.addEventListener('click', function(e) {
                const wrapper = document.getElementById('profile-menu-wrapper');
                if (wrapper && !wrapper.contains(e.target)) {
                    window.__closeProfileMenu();
                }
            });
        }

        window.confirmLogout = function() {
            Swal.fire({
                title: 'Keluar dari Raya POS?',
                text: 'Sesi Anda akan diakhiri.',
                icon: 'question',
                showCancelButton: true,
                buttonsStyling: false,
                confirmButtonText: 'Ya, Keluar',
                cancelButtonText: 'Batal',
                customClass: {
                    confirmButton: 'mx-1.5 rounded-xl bg-blue-700 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-blue-800 cursor-pointer',
                    cancelButton: 'mx-1.5 rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-200 cursor-pointer',
                },
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('logout-form-header').submit();
                }
            });
        };

        // Convert wire:confirm to data-swal-confirm so native window.confirm never fires
        function upgradeWireConfirm() {
            document.querySelectorAll('[wire\\:confirm]').forEach((el) => {
                el.dataset.swalConfirm = el.getAttribute('wire:confirm') || 'Lanjutkan tindakan ini?';
                el.removeAttribute('wire:confirm');
            });
        }
        document.addEventListener('DOMContentLoaded', upgradeWireConfirm);
        document.addEventListener('livewire:navigated', upgradeWireConfirm);
        if (window.Livewire) {
            Livewire.hook('commit', ({
                succeed
            }) => succeed(() => setTimeout(upgradeWireConfirm, 50)));
        }

        if (!window.__swalConfirmBound) {
            window.__swalConfirmBound = true;
            document.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-swal-confirm]');
                if (!btn || btn.dataset.swalBypass === '1') {
                    if (btn) delete btn.dataset.swalBypass;
                    return;
                }
                e.preventDefault();
                e.stopImmediatePropagation();
                const msg = btn.dataset.swalConfirm || 'Lanjutkan tindakan ini?';
                window.swalConfirm('Konfirmasi', msg, 'Ya, Lanjutkan').then((res) => {
                    if (res.isConfirmed) {
                        btn.dataset.swalBypass = '1';
                        btn.click();
                    }
                });
            }, true);
        }

        if (!window.__toastListenerBound) {
            window.__toastListenerBound = true;
            window.addEventListener('toast', (e) => {
                const detail = Array.isArray(e.detail) ? (e.detail[0] || {}) : (e.detail || {});
                if (detail.message) {
                    window.Toast.fire({
                        icon: detail.icon || 'success',
                        title: detail.message,
                    });
                }
            });
        }

        @if (session('status'))
            document.addEventListener('DOMContentLoaded', () => {
                window.Toast.fire({
                    icon: 'success',
                    title: @json(session('status'))
                });
            });
        @endif
        @if (session('error'))
            document.addEventListener('DOMContentLoaded', () => {
                window.Toast.fire({
                    icon: 'error',
                    title: @json(session('error'))
                });
            });
        @endif
    </script>
    <script>
        (function() {
            function parseSortValue(text) {
                const clean = (text || '').trim();
                const rpMatch = clean.replace(/\./g, '').replace(',', '.').match(/^-?Rp\s*([\d.]+)/i);
                if (rpMatch) return parseFloat(rpMatch[1]);
                const numClean = clean.replace(/\./g, '').replace(',', '.');
                if (/^-?\d+(\.\d+)?$/.test(numClean)) return parseFloat(numClean);
                return clean.toLowerCase();
            }

            function initDataTables() {
                document.querySelectorAll('main table').forEach((table) => {
                    if (table.hasAttribute('data-no-datatable')) return;
                    const existingWrapper = table.closest('.overflow-x-auto') || table.parentElement;
                    if (table.dataset.dtInit === '1' && existingWrapper?.previousElementSibling?.classList
                        .contains('dt-toolbar')) return;
                    const tbody = table.querySelector('tbody');
                    const thead = table.querySelector('thead');
                    if (!tbody || !thead) return;

                    const allRows = Array.from(tbody.querySelectorAll('tr'));
                    const headerText = Array.from(thead.querySelectorAll('th')).map((th) => th.textContent
                        .trim().toLowerCase()).join('|');
                    if (headerText === 'akun|debit|kredit') return;

                    table.dataset.dtInit = '1';
                    let wrapper = table.closest('.overflow-x-auto');
                    if (!wrapper) {
                        wrapper = document.createElement('div');
                        wrapper.className = 'overflow-x-auto w-full';
                        table.parentNode.insertBefore(wrapper, table);
                        wrapper.appendChild(table);
                    }

                    let searchTerm = '';
                    let sortCol = -1;
                    let sortAsc = true;
                    let pageSize = 10;
                    let currentPage = 1;

                    // Toolbar
                    const toolbar = document.createElement('div');
                    toolbar.className =
                        'dt-toolbar mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3 py-2';
                    toolbar.innerHTML = `
                        <div class="relative flex-1 min-w-[180px] max-w-xs">
                            <input type="search" placeholder="Cari data di tabel..." class="dt-search w-full rounded-lg border border-slate-200 bg-white pl-8 pr-3 py-1.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                            <svg class="pointer-events-none absolute left-2.5 top-2 h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-slate-600">
                            <span class="font-medium">Tampil</span>
                            <select class="dt-size rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="9999">Semua</option>
                            </select>
                        </div>
                    `;
                    wrapper.parentNode.insertBefore(toolbar, wrapper);

                    // Pagination footer
                    const footer = document.createElement('div');
                    footer.className =
                        'mt-2 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500';
                    footer.innerHTML = `
                        <div class="dt-info"></div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" class="dt-prev whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40">Prev</button>
                            <span class="dt-page whitespace-nowrap px-2 font-semibold text-slate-700"></span>
                            <button type="button" class="dt-next whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40">Next</button>
                        </div>
                    `;
                    wrapper.parentNode.insertBefore(footer, wrapper.nextSibling);

                    const headers = Array.from(thead.querySelectorAll('th'));
                    headers.forEach((th, idx) => {
                        if (th.textContent.trim() === '' || /aksi|action/i.test(th.textContent)) return;
                        th.classList.add('cursor-pointer', 'select-none', 'hover:text-slate-900');
                        const indicator = document.createElement('span');
                        indicator.className = 'ml-1 inline-block text-[10px] text-slate-400';
                        indicator.textContent = '↕';
                        th.appendChild(indicator);

                        th.addEventListener('click', () => {
                            if (sortCol === idx) {
                                sortAsc = !sortAsc;
                            } else {
                                sortCol = idx;
                                sortAsc = true;
                            }
                            headers.forEach((h, i) => {
                                const ind = h.querySelector('span');
                                if (ind) ind.textContent = i === sortCol ? (sortAsc ?
                                    '↑' : '↓') : '↕';
                            });
                            currentPage = 1;
                            render();
                        });
                    });

                    function render() {
                        const q = searchTerm.toLowerCase();
                        let filtered = allRows.filter((row) => !q || row.textContent.toLowerCase().includes(q));

                        if (sortCol >= 0) {
                            filtered.sort((a, b) => {
                                const va = parseSortValue(a.children[sortCol]?.textContent);
                                const vb = parseSortValue(b.children[sortCol]?.textContent);
                                if (va < vb) return sortAsc ? -1 : 1;
                                if (va > vb) return sortAsc ? 1 : -1;
                                return 0;
                            });
                        }

                        const total = filtered.length;
                        const totalPages = Math.max(1, Math.ceil(total / pageSize));
                        if (currentPage > totalPages) currentPage = totalPages;

                        const start = (currentPage - 1) * pageSize;
                        const end = start + pageSize;
                        const visibleSet = new Set(filtered.slice(start, end));

                        allRows.forEach((r) => (r.style.display = 'none'));
                        const existingEmpty = tbody.querySelector('.dt-empty-row');
                        if (existingEmpty) existingEmpty.remove();

                        if (total === 0) {
                            const emptyTr = document.createElement('tr');
                            emptyTr.className = 'dt-empty-row';
                            const colCount = Math.max(1, headers.length);
                            emptyTr.innerHTML =
                                `<td colspan="${colCount}" class="py-8 text-center text-xs font-medium text-slate-400">${q ? 'Tidak ada data yang cocok dengan pencarian.' : 'Belum ada data yang tersedia.'}</td>`;
                            tbody.appendChild(emptyTr);
                        } else {
                            filtered.slice(start, end).forEach((r) => {
                                r.style.display = '';
                                tbody.appendChild(r);
                            });
                        }

                        const showStart = total === 0 ? 0 : start + 1;
                        const showEnd = Math.min(end, total);
                        footer.querySelector('.dt-info').textContent =
                            `Menampilkan ${showStart}–${showEnd} dari ${total} data`;
                        footer.querySelector('.dt-page').textContent = `${currentPage} / ${totalPages}`;
                        footer.querySelector('.dt-prev').disabled = currentPage <= 1;
                        footer.querySelector('.dt-next').disabled = currentPage >= totalPages;
                    }

                    toolbar.querySelector('.dt-search').addEventListener('input', (e) => {
                        searchTerm = e.target.value;
                        currentPage = 1;
                        render();
                    });
                    toolbar.querySelector('.dt-size').addEventListener('change', (e) => {
                        pageSize = parseInt(e.target.value, 10) || 10;
                        currentPage = 1;
                        render();
                    });
                    footer.querySelector('.dt-prev').addEventListener('click', () => {
                        if (currentPage > 1) {
                            currentPage--;
                            render();
                        }
                    });
                    footer.querySelector('.dt-next').addEventListener('click', () => {
                        currentPage++;
                        render();
                    });

                    render();
                });
            }

            function initEmptyListStates() {
                if (window.location.pathname === '/pos' || window.location.pathname.endsWith('/pos')) return;
                document.querySelectorAll('main .divide-y, main .space-y-2.text-xs, main .space-y-3').forEach((
                    container) => {
                    if (container.tagName === 'FORM' || container.closest('form') || container.closest(
                            'table') || container.dataset.emptyInit === '1') return;
                    if (container.children.length === 0 && container.textContent.trim() === '') {
                        container.dataset.emptyInit = '1';
                        const empty = document.createElement('div');
                        empty.className =
                            'rounded-xl border border-dashed border-slate-200 py-6 text-center text-xs font-medium text-slate-400';
                        empty.textContent = 'Belum ada data yang tersedia.';
                        container.appendChild(empty);
                    }
                });

                document.querySelectorAll('main [data-datatable-list]').forEach((container) => {
                    const items = Array.from(container.children).filter((el) => !el.classList.contains(
                        'dt-list-empty'));
                    if (container.dataset.dtListInit === '1' && container.previousElementSibling?.classList
                        .contains('dt-toolbar')) return;
                    container.dataset.dtListInit = '1';

                    let searchTerm = '';
                    let pageSize = 10;
                    let currentPage = 1;

                    const toolbar = document.createElement('div');
                    toolbar.className =
                        'dt-toolbar mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-slate-50/80 px-3 py-2';
                    toolbar.innerHTML = `
                        <div class="relative flex-1 min-w-[160px] max-w-xs">
                            <input type="search" placeholder="Cari data..." class="dt-search w-full rounded-lg border border-slate-200 bg-white pl-8 pr-3 py-1.5 text-xs text-slate-700 placeholder:text-slate-400 focus:border-blue-500 focus:outline-none">
                            <svg class="pointer-events-none absolute left-2.5 top-2 h-3.5 w-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <div class="flex items-center gap-2 text-xs text-slate-600">
                            <span class="font-medium">Tampil</span>
                            <select class="dt-size rounded-lg border border-slate-200 bg-white px-2 py-1 text-xs font-semibold text-slate-700">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="9999">Semua</option>
                            </select>
                        </div>
                    `;
                    container.parentNode.insertBefore(toolbar, container);

                    const footer = document.createElement('div');
                    footer.className =
                        'mt-3 flex flex-col sm:flex-row items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-slate-500';
                    footer.innerHTML = `
                        <div class="dt-info"></div>
                        <div class="flex items-center gap-1 shrink-0">
                            <button type="button" class="dt-prev whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40">Prev</button>
                            <span class="dt-page whitespace-nowrap px-2 font-semibold text-slate-700"></span>
                            <button type="button" class="dt-next whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1 font-semibold text-slate-600 hover:bg-slate-50 disabled:opacity-40">Next</button>
                        </div>
                    `;
                    container.parentNode.insertBefore(footer, container.nextSibling);

                    function renderList() {
                        const q = searchTerm.toLowerCase();
                        const filtered = items.filter((el) => !q || el.textContent.toLowerCase().includes(q));
                        const total = filtered.length;
                        const totalPages = Math.max(1, Math.ceil(total / pageSize));
                        if (currentPage > totalPages) currentPage = totalPages;

                        const start = (currentPage - 1) * pageSize;
                        const end = start + pageSize;
                        const visibleSet = new Set(filtered.slice(start, end));

                        items.forEach((el) => (el.style.display = visibleSet.has(el) ? '' : 'none'));

                        const oldEmpty = container.querySelector('.dt-list-empty');
                        if (oldEmpty) oldEmpty.remove();
                        if (total === 0) {
                            const empty = document.createElement('div');
                            empty.className =
                                'dt-list-empty rounded-xl border border-dashed border-slate-200 py-6 text-center text-xs font-medium text-slate-400';
                            empty.textContent = q ? 'Tidak ada data yang cocok dengan pencarian.' :
                                'Belum ada data yang tersedia.';
                            container.appendChild(empty);
                        }

                        const showStart = total === 0 ? 0 : start + 1;
                        const showEnd = Math.min(end, total);
                        footer.querySelector('.dt-info').textContent =
                            `Menampilkan ${showStart}–${showEnd} dari ${total} data`;
                        footer.querySelector('.dt-page').textContent = `${currentPage} / ${totalPages}`;
                        footer.querySelector('.dt-prev').disabled = currentPage <= 1;
                        footer.querySelector('.dt-next').disabled = currentPage >= totalPages;
                    }

                    toolbar.querySelector('.dt-search').addEventListener('input', (e) => {
                        searchTerm = e.target.value;
                        currentPage = 1;
                        renderList();
                    });
                    toolbar.querySelector('.dt-size').addEventListener('change', (e) => {
                        pageSize = parseInt(e.target.value, 10) || 10;
                        currentPage = 1;
                        renderList();
                    });
                    footer.querySelector('.dt-prev').addEventListener('click', () => {
                        if (currentPage > 1) {
                            currentPage--;
                            renderList();
                        }
                    });
                    footer.querySelector('.dt-next').addEventListener('click', () => {
                        currentPage++;
                        renderList();
                    });

                    renderList();
                });
            }

            let dtTimer = null;

            function scheduleDataTableInit() {
                clearTimeout(dtTimer);
                dtTimer = setTimeout(() => {
                    initDataTables();
                    initEmptyListStates();
                }, 150);
            }

            document.addEventListener('DOMContentLoaded', () => {
                initDataTables();
                initEmptyListStates();
            });
            document.addEventListener('livewire:navigated', () => {
                initDataTables();
                initEmptyListStates();
            });
            if (window.Livewire) {
                Livewire.hook('commit', ({
                    succeed
                }) => {
                    succeed(() => setTimeout(() => {
                        initDataTables();
                        initEmptyListStates();
                    }, 60));
                });
            }
        })();
    </script>
    <script>
        document.addEventListener('livewire:navigated', window.__closeSidebar);
        (function() {
            function registerHooks() {
                if (!window.Livewire || !Livewire.hook || window.__lwHooksRegistered) return;
                window.__lwHooksRegistered = true;
                Livewire.hook('request', function({
                    fail
                }) {
                    fail(function({
                        status,
                        content,
                        preventDefault
                    }) {
                        if (status === 422) {
                            try {
                                const data = JSON.parse(content);
                                if (data && data.message) {
                                    preventDefault();
                                    if (window.Toast) {
                                        window.Toast.fire({
                                            icon: 'error',
                                            title: data.message
                                        });
                                    } else {
                                        window.dispatchEvent(new CustomEvent('toast', {
                                            detail: {
                                                icon: 'error',
                                                message: data.message
                                            }
                                        }));
                                    }
                                }
                            } catch (e) {}
                        }
                    });
                });
            }
            registerHooks();
            document.addEventListener('livewire:init', registerHooks);
        })();
    </script>
</body>

</html>
