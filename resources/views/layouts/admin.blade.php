<!DOCTYPE html>
<html lang="id" x-data="{ sidebarOpen: false }" x-cloak>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — Logistik Material Tagamon</title>

    <!-- Typography: Helvetica System Font -->

    <!-- Tailwind CSS, Alpine.js, Chart.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

    <style>
        [x-cloak] { display: none !important; }

        :root {
            /* Palette Modern Industrial & Architectural Contractor (Clean, Soft, Professional) */
            --ink: #F8F9FA;            /* Warm Off-White / Architectural Canvas */
            --panel: #FFFFFF;          /* Pure White Card */
            --panel-2: #F1F5F9;        /* Soft Slate Tint */
            --line: #E2E8F0;           /* Precision Slate Border */
            --line-soft: #EDF2F7;

            --brand-red: #DC2626;      /* Tagamon Artha Selaras Signature Red */
            --brand-red-hover: #B91C1C;
            --brand-red-soft: #FEF2F2;

            --steel-navy: #0F172A;     /* Deep Engineering Slate */
            --steel-navy-soft: #F8FAFC;
            --blue-soft: #EFF6FF;

            --safety-amber: #F59E0B;   /* Construction Safety Amber */
            --amber-soft: #FFFBEB;
            --green-mint: #10B981;     /* Validated / Receiving Green */
            --green-soft: #ECFDF5;
            --rose-coral: #E11D48;     /* Distribution Outflow Rose */
            --rose-soft: #FFF1F2;

            --text: #0F172A;           /* Deep Slate High-Contrast Text */
            --muted: #64748B;          /* Architectural Slate Gray */
        }

        body {
            background-color: var(--ink);
            color: var(--text);
            font-family: Helvetica, Arial, sans-serif;
            min-height: 100vh;
        }

        .font-display {
            font-family: Helvetica, Arial, sans-serif;
            font-weight: 700;
        }

        /* Technical Precision Accent Line (Architectural Red & Slate) */
        .technical-accent-line {
            background: linear-gradient(90deg, #DC2626 0%, #EA580C 30%, #0F172A 70%, #DC2626 100%);
            height: 4px;
            width: 100%;
        }

        /* Custom Soft Scrollbar */
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94A3B8; }
        ::-webkit-scrollbar-track { background: transparent; }

        /* Card: Architectural Spec Sheet Design */
        .card {
            background: #FFFFFF;
            border: 1.5px solid var(--line);
            border-radius: 1.25rem;
            box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.04), 0 1px 3px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }
        .card:hover {
            box-shadow: 0 8px 24px -4px rgba(15, 23, 42, 0.08);
            border-color: #CBD5E1;
        }

        /* Navigation Links: Modern Industrial Sidebar */
        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.65rem 0.95rem;
            border-radius: 0.75rem;
            color: #475569;
            font-size: 0.88rem;
            font-weight: 600;
            transition: all 0.15s ease;
            border: 1.5px solid transparent;
        }
        .nav-link:hover {
            background: #F1F5F9;
            color: #0F172A;
            border-color: #E2E8F0;
            transform: translateX(2px);
        }
        .nav-link.active {
            background: #0F172A;
            color: #FFFFFF !important;
            border-color: #0F172A;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
        }
        .nav-link.active svg {
            color: #FFFFFF !important;
        }

        .nav-group-label {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 0.7rem;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #94A3B8;
            font-weight: 800;
            padding: 1rem 0.75rem 0.35rem;
        }

        /* Buttons (Industrial Precision) */
        .btn-primary {
            background: #DC2626;
            color: #FFFFFF;
            border-radius: 0.75rem;
            font-weight: 700;
            padding: 0.62rem 1.25rem;
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.25);
            transition: all 0.2s ease;
        }
        .btn-primary:hover {
            background: #B91C1C;
            transform: translateY(-1.5px);
            box-shadow: 0 6px 18px rgba(220, 38, 38, 0.35);
        }
        .btn-primary:active {
            transform: translateY(1px);
        }

        .btn-dark {
            background: #0F172A;
            color: #FFFFFF;
            border-radius: 0.75rem;
            font-weight: 700;
            padding: 0.62rem 1.25rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.2);
            transition: all 0.2s ease;
        }
        .btn-dark:hover {
            background: #1E293B;
            transform: translateY(-1.5px);
        }

        .btn-pink {
            background: #DC2626;
            color: #FFFFFF;
            border-radius: 0.75rem;
            font-weight: 700;
            padding: 0.62rem 1.25rem;
            box-shadow: 0 4px 14px rgba(220, 38, 38, 0.25);
            transition: all 0.2s ease;
        }
        .btn-pink:hover {
            background: #B91C1C;
            transform: translateY(-1.5px);
        }

        .btn-mint {
            background: #10B981;
            color: #FFFFFF;
            border-radius: 0.75rem;
            font-weight: 700;
            padding: 0.62rem 1.25rem;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.2);
            transition: all 0.2s ease;
        }
        .btn-mint:hover {
            background: #059669;
            transform: translateY(-1.5px);
        }

        .btn-outline {
            border: 1.5px solid var(--line);
            color: var(--text);
            background: #FFFFFF;
            border-radius: 0.75rem;
            padding: 0.58rem 1.1rem;
            font-size: 0.85rem;
            font-weight: 700;
            transition: all 0.2s ease;
        }
        .btn-outline:hover {
            border-color: #0F172A;
            color: #0F172A;
            background: #F8FAFC;
            transform: translateY(-1px);
        }

        /* Forms (Clean Architectural) */
        .form-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #1E293B;
            margin-bottom: 0.4rem;
        }
        .form-input, .form-select, .form-textarea {
            width: 100%;
            background: #FFFFFF;
            border: 1.5px solid #E2E8F0;
            border-radius: 0.75rem;
            padding: 0.65rem 0.95rem;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--text);
            outline: none;
            transition: all 0.2s ease;
        }
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            border-color: #DC2626;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
            background: #FFFFFF;
        }
        .form-error {
            color: #DC2626;
            font-size: 0.75rem;
            font-weight: 700;
            margin-top: 0.35rem;
        }

        /* Badges */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.8rem;
            border-radius: 9999px;
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        /* Tables (Crisp Architectural Sheet) */
        .table-wrap table { width: 100%; font-size: 0.88rem; }
        .table-wrap thead th {
            text-align: left;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748B;
            font-weight: 800;
            padding: 0.85rem 1.25rem;
            background: #F8FAFC;
            border-bottom: 1.5px solid var(--line);
        }
        .table-wrap tbody td {
            padding: 0.95rem 1.25rem;
            border-bottom: 1px solid #EDF2F7;
            color: var(--text);
            font-weight: 600;
        }
        .table-wrap tbody tr:last-child td { border-bottom: none; }
        .table-wrap tbody tr:hover { background: #F8FAFC; }

        /* Blueprint Spec Divider Line */
        .spec-divider {
            border-top: 1.5px dashed #E2E8F0;
        }

        /* Smooth Marquee Track */
        @keyframes marqueeScroll {
            0% { transform: translateX(0%); }
            100% { transform: translateX(-50%); }
        }
        .marquee-track {
            display: flex;
            width: 200%;
            animation: marqueeScroll 28s linear infinite;
        }
        .marquee-track:hover {
            animation-play-state: paused;
        }
    </style>
    @stack('styles')
</head>
<body class="min-h-screen flex flex-col">

    <!-- TOP TECHNICAL ACCENT LINE -->
    <div class="technical-accent-line"></div>

    <!-- OPERATIONAL DISPATCH TICKER (INDUSTRIAL PRECISION) -->
    <div class="bg-[#F8FAFC] border-b border-[#E2E8F0] overflow-hidden py-1.5 text-xs font-semibold text-[#334155] select-none">
        <div class="marquee-track flex items-center whitespace-nowrap gap-8">
            <span class="flex items-center gap-2">
                <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-3.5 h-3.5 object-contain">
                <span class="font-bold text-[#0F172A]">PT TAGAMON ARTHA SELARAS</span>
            </span>
            <span class="text-[#DC2626]">▪</span>
            <span class="flex items-center gap-2">
                <span>🏗️</span>
                <span>LOGISTIK &amp; MATERIAL KONTRAKTOR</span>
            </span>
            <span class="text-[#DC2626]">▪</span>
            <span class="flex items-center gap-2">
                <span>🚚</span>
                <span>ARMADA DISTRIBUSI REAL-TIME</span>
            </span>
            <span class="text-[#10B981]">▪</span>
            <span class="flex items-center gap-2">
                <span>🧱</span>
                <span>KONTROL MUTASI SEMEN &amp; BESI TERVALIDASI</span>
            </span>
            <span class="text-[#DC2626]">▪</span>
            <!-- Seamless loop clone -->
            <span class="flex items-center gap-2">
                <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-3.5 h-3.5 object-contain">
                <span class="font-bold text-[#0F172A]">PT TAGAMON ARTHA SELARAS</span>
            </span>
            <span class="text-[#DC2626]">▪</span>
            <span class="flex items-center gap-2">
                <span>🏗️</span>
                <span>LOGISTIK &amp; MATERIAL KONTRAKTOR</span>
            </span>
            <span class="text-[#DC2626]">▪</span>
            <span class="flex items-center gap-2">
                <span>🚚</span>
                <span>ARMADA DISTRIBUSI REAL-TIME</span>
            </span>
            <span class="text-[#10B981]">▪</span>
            <span class="flex items-center gap-2">
                <span>🧱</span>
                <span>KONTROL MUTASI SEMEN &amp; BESI TERVALIDASI</span>
            </span>
            <span class="text-[#DC2626]">▪</span>
        </div>
    </div>

    <!-- Mobile overlay -->
    <div x-show="sidebarOpen" @click="sidebarOpen=false" class="fixed inset-0 bg-[#192A4A]/40 backdrop-blur-sm z-30 lg:hidden" x-cloak></div>

    <div class="flex flex-1 min-h-[calc(100vh-50px)]">

        <!-- SIDEBAR -->
        <aside
            class="fixed lg:static z-40 top-0 left-0 h-full w-[16.5rem] shrink-0 bg-[#FFFFFF] border-r border-[#E2E8F0] flex flex-col transition-transform duration-200 -translate-x-full lg:translate-x-0 shadow-sm"
            :class="sidebarOpen && '!translate-x-0'"
        >
            <!-- BRAND / LOGO -->
            <div class="p-5 border-b border-[#E2E8F0] bg-[#FFFFFF]">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-xl bg-white border border-[#E2E8F0] flex items-center justify-center p-1.5 shadow-sm shrink-0">
                        <img src="{{ asset('images/tagamon-logo.png') }}" alt="Logo Tagamon Artha" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <div class="flex items-center gap-1.5">
                            <h2 class="font-display font-extrabold text-base text-[#0F172A] tracking-tight leading-none">TAGAMON</h2>
                            <span class="bg-red-50 text-red-700 border border-red-200 text-[10px] font-extrabold px-2 py-0.5 rounded-md">LOGISTIK</span>
                        </div>
                        <p class="text-[11px] font-semibold text-[#64748B] tracking-wide mt-1">PT Tagamon Artha Selaras</p>
                    </div>
                </div>
            </div>

            <!-- NAVIGATION -->
            <nav class="flex-1 overflow-y-auto px-3.5 py-4 space-y-1">
                <p class="nav-group-label flex items-center gap-1.5">
                    <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-3.5 h-3.5 object-contain">
                    Utama
                </p>
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'grid', 'class'=>'w-4 h-4 text-[#DC2626]'])
                    <span>Dashboard</span>
                </a>

                <p class="nav-group-label flex items-center gap-1.5 mt-3">
                    <span class="text-[#10B981]">▪</span>
                    Transaksi Gudang
                </p>
                <a href="{{ url('/material-masuk') }}" class="nav-link {{ request()->is('material-masuk*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'truck', 'class'=>'w-4 h-4 text-[#10B981]'])
                    <span>Material Masuk</span>
                </a>
                <a href="{{ url('/material-keluar') }}" class="nav-link {{ request()->is('material-keluar*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'crane', 'class'=>'w-4 h-4 text-[#EA580C]'])
                    <span>Material Keluar</span>
                </a>
                <a href="{{ url('/stok-material') }}" class="nav-link {{ request()->is('stok-material*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'layers', 'class'=>'w-4 h-4 text-[#6366F1]'])
                    <span>Stok Material</span>
                </a>
                @if(auth()->user()?->hasPermission('logistics.warehouse.manage'))
                    <a href="{{ route('logistics.warehouses.index') }}" class="nav-link {{ request()->is('logistics/warehouses*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'grid', 'class'=>'w-4 h-4 text-[#059669]'])
                        <span>Multi-Gudang</span>
                    </a>
                @endif
                @if(auth()->user()?->hasPermission('logistics.stock.view'))
                    <a href="{{ route('logistics.ledger.index') }}" class="nav-link {{ request()->is('logistics/ledger*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'file-text', 'class'=>'w-4 h-4 text-[#475569]'])
                        <span>Inventory Ledger</span>
                    </a>
                @endif
                @if(auth()->user()?->hasPermission('logistics.reserve.manage'))
                    <a href="{{ route('logistics.reservations.index') }}" class="nav-link {{ request()->is('logistics/reservations*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'tag', 'class'=>'w-4 h-4 text-[#D97706]'])
                        <span>Reservasi Stok</span>
                    </a>
                @endif
                @if(auth()->user()?->hasPermission('logistics.issue.manage'))
                    <a href="{{ route('logistics.issues.index') }}" class="nav-link {{ request()->is('logistics/issues*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'crane', 'class'=>'w-4 h-4 text-[#DC2626]'])
                        <span>Material Issue</span>
                    </a>
                @endif
                @if(auth()->user()?->hasPermission('logistics.return.manage'))
                    <a href="{{ route('logistics.returns.index') }}" class="nav-link {{ request()->is('logistics/returns*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'truck', 'class'=>'w-4 h-4 text-[#0284C7]'])
                        <span>Material Return</span>
                    </a>
                @endif
                @if(auth()->user()?->hasPermission('logistics.opname.manage'))
                    <a href="{{ route('logistics.opnames.index') }}" class="nav-link {{ request()->is('logistics/opnames*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'check', 'class'=>'w-4 h-4 text-[#10B981]'])
                        <span>Stock Opname</span>
                    </a>
                @endif

                <p class="nav-group-label flex items-center gap-1.5 mt-3">
                    <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-3.5 h-3.5 object-contain">
                    Data Master
                </p>
                <a href="{{ url('/data-material') }}" class="nav-link {{ request()->is('data-material*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'brick', 'class'=>'w-4 h-4 text-[#F59E0B]'])
                    <span>Data Material</span>
                </a>
                <a href="{{ url('/kategori-material') }}" class="nav-link {{ request()->is('kategori-material*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'tag', 'class'=>'w-4 h-4 text-[#EC4899]'])
                    <span>Kategori</span>
                </a>
                <a href="{{ url('/data-supplier') }}" class="nav-link {{ request()->is('data-supplier*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'truck', 'class'=>'w-4 h-4 text-[#059669]'])
                    <span>Supplier / Vendor</span>
                </a>
                <a href="{{ url('/data-proyek') }}" class="nav-link {{ request()->is('data-proyek*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'briefcase', 'class'=>'w-4 h-4 text-[#0284C7]'])
                    <span>Data Proyek</span>
                </a>

                @if(auth()->user()?->hasPermission('engineering.manage'))
                    <p class="nav-group-label flex items-center gap-1.5 mt-3">
                        <span class="text-[#0284C7]">▪</span>
                        Engineering &amp; Planning
                    </p>
                    <a href="{{ route('engineering.index') }}" class="nav-link {{ request()->is('engineering*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'grid', 'class'=>'w-4 h-4 text-[#0284C7]'])
                        <span>WBS, BOQ, RAB &amp; Gantt</span>
                    </a>
                @endif

                @if(auth()->user()?->hasPermission('procurement.mr.manage') || auth()->user()?->hasPermission('procurement.manage') || auth()->user()?->hasPermission('procurement.qc.inspect'))
                    <p class="nav-group-label flex items-center gap-1.5 mt-3">
                        <span class="text-[#059669]">▪</span>
                        Procurement &amp; QC
                    </p>
                    @if(auth()->user()?->hasPermission('procurement.mr.manage') || auth()->user()?->hasPermission('procurement.manage'))
                        <a href="{{ route('procurement.mr.index') }}" class="nav-link {{ request()->is('procurement/material-requests*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'file-text', 'class'=>'w-4 h-4 text-[#059669]'])
                            <span>MR, PR &amp; Quotation</span>
                        </a>
                    @endif
                    @if(auth()->user()?->hasPermission('procurement.manage'))
                        <a href="{{ route('procurement.po.index') }}" class="nav-link {{ request()->is('procurement/purchase-orders*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'truck', 'class'=>'w-4 h-4 text-[#D97706]'])
                            <span>Purchase Order (PO)</span>
                        </a>
                    @endif
                    @if(auth()->user()?->hasPermission('procurement.manage') || auth()->user()?->hasPermission('procurement.qc.inspect'))
                        <a href="{{ route('procurement.grn.index') }}" class="nav-link {{ request()->is('procurement/goods-receipts*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'check', 'class'=>'w-4 h-4 text-[#10B981]'])
                            <span>GRN &amp; QC Inspection</span>
                        </a>
                    @endif
                @endif

                @if(auth()->user()?->hasPermission('equipment.manage'))
                    <p class="nav-group-label flex items-center gap-1.5 mt-3">
                        <span class="text-[#F59E0B]">▪</span>
                        Alat Berat &amp; Fleet
                    </p>
                    <a href="{{ route('equipment.index') }}" class="nav-link {{ request()->routeIs('equipment.index') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'crane', 'class'=>'w-4 h-4 text-[#F59E0B]'])
                        <span>Master Armada Alat</span>
                    </a>
                    <a href="{{ route('equipment.operations.index') }}" class="nav-link {{ request()->is('equipment/operations*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'truck', 'class'=>'w-4 h-4 text-[#EA580C]'])
                        <span>Assignment, Sewa &amp; Log</span>
                    </a>
                @endif

                @if(auth()->user()?->hasPermission('execution.manage') || auth()->user()?->hasPermission('execution.verify'))
                    <p class="nav-group-label flex items-center gap-1.5 mt-3">
                        <span class="text-[#10B981]">▪</span>
                        Eksekusi, Mutu &amp; HSE
                    </p>
                    <a href="{{ route('execution.daily-reports.index') }}" class="nav-link {{ request()->is('execution/daily-reports*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'file-text', 'class'=>'w-4 h-4 text-[#0284C7]'])
                        <span>Daily Project Report</span>
                    </a>
                    <a href="{{ route('execution.progress.index') }}" class="nav-link {{ request()->is('execution/progress*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'check', 'class'=>'w-4 h-4 text-[#10B981]'])
                        <span>Verifikasi Progres Fisik</span>
                    </a>
                    <a href="{{ route('execution.hse-ncr.index') }}" class="nav-link {{ request()->is('execution/hse-ncr*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'layers', 'class'=>'w-4 h-4 text-[#DC2626]'])
                        <span>Inspeksi HSE &amp; NCR</span>
                    </a>
                @endif

                @if(auth()->user()?->hasPermission('finance.manage'))
                    <p class="nav-group-label flex items-center gap-1.5 mt-3">
                        <span class="text-[#6366F1]">▪</span>
                        Finance &amp; Cost Control
                    </p>
                    <a href="{{ route('finance.cost-control.index') }}" class="nav-link {{ request()->is('finance/cost-control*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'grid', 'class'=>'w-4 h-4 text-[#6366F1]'])
                        <span>Cost Control Proyek</span>
                    </a>
                    <a href="{{ route('finance.ap.index') }}" class="nav-link {{ request()->is('finance/ap*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'file-text', 'class'=>'w-4 h-4 text-[#DC2626]'])
                        <span>Hutang Usaha (AP)</span>
                    </a>
                    <a href="{{ route('finance.ar.index') }}" class="nav-link {{ request()->is('finance/ar*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'check', 'class'=>'w-4 h-4 text-[#10B981]'])
                        <span>Piutang &amp; Termin (AR)</span>
                    </a>
                @endif

                <p class="nav-group-label flex items-center gap-1.5 mt-3">
                    <span class="text-[#64748B]">▪</span>
                    Laporan &amp; Akun
                </p>
                @if(auth()->user()?->hasPermission('reports.view'))
                    <a href="{{ url('/laporan') }}" class="nav-link {{ request()->is('laporan*') ? 'active' : '' }}">
                        @include('partials.icon', ['name'=>'file-text', 'class'=>'w-4 h-4 text-[#D97706]'])
                        <span>Lihat Laporan</span>
                    </a>
                @endif
                <a href="{{ url('/profil') }}" class="nav-link {{ request()->is('profil*') ? 'active' : '' }}">
                    @include('partials.icon', ['name'=>'user', 'class'=>'w-4 h-4 text-[#475569]'])
                    <span>Kelola Profil</span>
                </a>

                @if(auth()->user()?->hasPermission('core.approvals.view') || auth()->user()?->hasPermission('core.documents.view') || auth()->user()?->hasPermission('core.users.manage') || auth()->user()?->hasPermission('core.roles.manage') || auth()->user()?->hasPermission('core.audit.view'))
                    <p class="nav-group-label flex items-center gap-1.5 mt-3">
                        <span class="text-[#DC2626]">▪</span>
                        Enterprise &amp; Tata Kelola
                    </p>
                    @if(auth()->user()?->hasPermission('core.approvals.view'))
                        <a href="{{ route('core.approvals.index') }}" class="nav-link {{ request()->is('core/approvals*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'check', 'class'=>'w-4 h-4 text-[#10B981]'])
                            <span>Pusat Persetujuan</span>
                        </a>
                    @endif
                    @if(auth()->user()?->hasPermission('core.documents.view'))
                        <a href="{{ route('core.documents.index') }}" class="nav-link {{ request()->is('core/documents*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'file-text', 'class'=>'w-4 h-4 text-[#0284C7]'])
                            <span>Dokumen Proyek</span>
                        </a>
                    @endif
                    @if(auth()->user()?->hasPermission('core.users.manage'))
                        <a href="{{ route('core.users.index') }}" class="nav-link {{ request()->is('core/users*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'user', 'class'=>'w-4 h-4 text-[#6366F1]'])
                            <span>User &amp; Akses Proyek</span>
                        </a>
                    @endif
                    @if(auth()->user()?->hasPermission('core.roles.manage'))
                        <a href="{{ route('core.roles.index') }}" class="nav-link {{ request()->is('core/roles*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'tag', 'class'=>'w-4 h-4 text-[#EC4899]'])
                            <span>Role &amp; Permission</span>
                        </a>
                    @endif
                    @if(auth()->user()?->hasPermission('core.audit.view'))
                        <a href="{{ route('core.audit-logs.index') }}" class="nav-link {{ request()->is('core/audit-logs*') ? 'active' : '' }}">
                            @include('partials.icon', ['name'=>'layers', 'class'=>'w-4 h-4 text-[#475569]'])
                            <span>Audit Trail</span>
                        </a>
                    @endif
                @endif
            </nav>

            <!-- FOOTER LOGOUT -->
            <div class="p-3.5 border-t border-[#E2E8F0] bg-[#FFFFFF]">
                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" class="nav-link w-full text-left text-red-600 hover:bg-red-50 hover:text-red-700 rounded-lg font-bold">
                        @include('partials.icon', ['name'=>'log-out', 'class'=>'w-4 h-4 text-red-600'])
                        <span>Keluar Sistem</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- MAIN -->
        <div class="flex-1 flex flex-col min-w-0">

            <!-- TOPBAR -->
            <header class="sticky top-0 z-20 flex items-center gap-3 px-4 sm:px-6 h-16 bg-[#FFFFFF]/95 backdrop-blur border-b border-[#E2E8F0]">
                <button @click="sidebarOpen=!sidebarOpen" class="lg:hidden p-2 -ml-2 text-[#0F172A] rounded-lg border border-[#E2E8F0] bg-[#F8FAFC]">
                    @include('partials.icon', ['name'=>'menu'])
                </button>

                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-white border border-[#E2E8F0] flex items-center justify-center p-1 shadow-xs shrink-0">
                        <img src="{{ asset('images/tagamon-logo.png') }}" alt="Logo Tagamon Artha" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <h1 class="font-display font-extrabold text-base sm:text-lg text-[#0F172A] leading-none">@yield('title', 'Dashboard')</h1>
                        <p class="text-[11px] font-semibold text-[#64748B] mt-0.5 hidden sm:block">@yield('subtitle', 'Sistem Logistik Material Tagamon')</p>
                    </div>
                </div>

                <div class="ml-auto flex items-center gap-3">
                    <!-- SEARCH BAR -->
                    <form action="{{ url('/data-material') }}" method="GET" class="hidden md:flex items-center gap-2 bg-[#F8FAFC] border border-[#E2E8F0] focus-within:border-[#DC2626] rounded-lg px-3.5 py-1.5 w-64 transition">
                        @include('partials.icon', ['name'=>'search', 'class'=>'w-4 h-4 text-[#64748B]'])
                        <input type="text" name="q" placeholder="Cari material / proyek…" class="bg-transparent text-xs font-semibold outline-none w-full placeholder:text-[#94A3B8] text-[#0F172A]">
                    </form>

                    <!-- NOTIF DROPDOWN (ACTIVE & REAL-TIME) -->
                    <div class="relative" x-data="{ notifOpen: false }" @click.outside="notifOpen = false">
                        <button 
                            @click="notifOpen = !notifOpen" 
                            type="button" 
                            class="relative p-2 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] hover:bg-[#F1F5F9] text-[#0F172A] transition focus:outline-none focus:ring-2 focus:ring-red-500/20"
                            title="Pemberitahuan Sistem Logistik"
                        >
                            @include('partials.icon', ['name'=>'bell', 'class'=>'w-4 h-4 text-[#475569]'])
                            @if(isset($totalNotif) && $totalNotif > 0)
                                <span class="absolute -top-1 -right-1 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-[#DC2626] text-[10px] font-extrabold text-white shadow-xs animate-pulse">
                                    {{ $totalNotif }}
                                </span>
                            @endif
                        </button>

                        <!-- NOTIF PANEL POPUP -->
                        <div 
                            x-show="notifOpen" 
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                            class="absolute right-0 mt-2 w-80 sm:w-96 rounded-xl bg-white border border-[#E2E8F0] shadow-2xl z-50 overflow-hidden" 
                            x-cloak
                        >
                            <!-- HEADER POPUP -->
                            <div class="p-3.5 bg-slate-50 border-b border-[#E2E8F0] flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-md bg-red-100 text-red-600 flex items-center justify-center text-xs">
                                        🔔
                                    </div>
                                    <h4 class="font-display font-extrabold text-xs text-slate-900 uppercase tracking-wide">
                                        Notifikasi Inventaris
                                    </h4>
                                </div>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">
                                    {{ $totalNotif ?? 0 }} Perhatian
                                </span>
                            </div>

                            <!-- LIST NOTIFIKASI ITEM -->
                            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100">
                                @forelse($notifMenipis ?? [] as $m)
                                    <a href="{{ url('/data-material/' . $m->id) }}" class="p-3 flex items-start gap-3 hover:bg-slate-50 transition block">
                                        <div class="w-8 h-8 rounded-lg bg-amber-100 border border-amber-200 text-amber-700 flex items-center justify-center shrink-0 text-sm mt-0.5">
                                            ⚠️
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-2">
                                                <p class="text-xs font-bold text-slate-900 truncate">{{ $m->nama }}</p>
                                                <span class="text-[10px] font-mono font-bold text-slate-400 shrink-0">{{ $m->kode_material }}</span>
                                            </div>
                                            <p class="text-[11px] text-red-600 font-semibold mt-0.5">
                                                Sisa stok kritis: <strong class="text-red-700">{{ $m->stok }} {{ $m->satuan }}</strong> (Min: {{ $m->stok_minimum }})
                                            </p>
                                            <span class="inline-block text-[10px] text-slate-400 mt-1">Segera buat Purchase Order (PO)</span>
                                        </div>
                                    </a>
                                @empty
                                    <div class="p-6 text-center text-slate-500">
                                        <span class="text-2xl block mb-1">✅</span>
                                        <p class="text-xs font-bold text-slate-800">Semua Stok Material Aman!</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">Tidak ada material yang berada di bawah stok minimum.</p>
                                    </div>
                                @endforelse
                            </div>

                            <!-- FOOTER POPUP -->
                            <div class="p-2.5 bg-slate-50 border-t border-[#E2E8F0] text-center">
                                <a href="{{ url('/stok-material?status=menipis') }}" class="text-xs font-bold text-[#DC2626] hover:text-[#B91C1C] hover:underline flex items-center justify-center gap-1.5">
                                    <span>Lihat Semua Stok Menipis</span>
                                    <span>→</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- USER PILL -->
                    <div class="flex items-center gap-2.5 pl-3 border-l border-[#E2E8F0]">
                        <div class="w-9 h-9 rounded-lg bg-[#0F172A] border border-slate-700 flex items-center justify-center font-display font-bold text-white text-xs">
                            {{ strtoupper(substr(auth()->user()->name ?? 'AD', 0, 2)) }}
                        </div>
                        <div class="hidden sm:block leading-tight">
                            <p class="text-xs font-bold text-[#0F172A]">{{ auth()->user()->name ?? 'Admin Logistik' }}</p>
                            <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-slate-600 bg-slate-100 px-2 py-0.5 rounded">
                                🦺 {{ auth()->user()?->roles->first()?->name ?? (auth()->user()?->jabatan ?: 'Staff ICMS') }}
                            </span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- PAGE CONTENT -->
            <main class="flex-1 p-4 sm:p-6 lg:p-7 max-w-7xl w-full mx-auto">
                @include('partials.alerts')
                @yield('content')
            </main>

            <!-- FOOTER WITH ARCHITECTURAL CLEAN FINISH -->
            <footer class="mt-auto border-t border-[#E2E8F0] bg-[#FFFFFF] py-4 px-6 text-center text-xs font-medium text-[#64748B]">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-2 max-w-7xl mx-auto">
                    <p class="flex items-center gap-2">
                        <img src="{{ asset('images/tagamon-logo.png') }}" alt="TAS" class="w-4 h-4 object-contain">
                        <span>© {{ date('Y') }} <strong>PT Tagamon Artha Selaras</strong> — Sistem Manajemen Logistik &amp; Material</span>
                    </p>
                    <p class="flex items-center gap-2 text-[11px] font-semibold text-[#475569]">
                        <span>🏗️ Jobsite Ready</span>
                        <span>•</span>
                        <span>🧱 Stok Akurat</span>
                        <span>•</span>
                        <span>🚚 Distribusi Cepat</span>
                    </p>
                </div>
            </footer>
        </div>
    </div>
</body>
</html>
