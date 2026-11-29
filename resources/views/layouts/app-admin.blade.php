<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Desa Tirta App') | BUMDes Tirta Makmur</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600;700&family=Plus+Jakarta+Sans:wght@600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS & Alpine.js -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                        heading: ['Plus Jakarta Sans', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    },
                    colors: {
                        mint: {
                            bg: '#F1FCF0',
                            surface: '#F8FAF6',
                            border: '#E0EBDF',
                            inputBorder: '#D3DCD0',
                            badge: '#D0E6C4',
                            badgeLight: '#E6F1E5',
                            cream: '#FAF8F2',
                        },
                        forest: {
                            DEFAULT: '#344C3D',
                            dark: '#1E3527',
                            text: '#141E17',
                            muted: '#586359',
                            subtle: '#7B887C',
                            sage: '#A7B59A',
                            progress: '#516449',
                        }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-mint-bg text-forest-text font-sans antialiased">
    <div class="min-h-screen flex">

        <!-- Left Navigation Sidebar -->
        <aside class="w-[260px] bg-forest fixed inset-y-0 left-0 z-20 flex flex-col justify-between shadow-md">
            <div>
                <!-- Logo Header -->
                <div class="h-[72px] px-6 flex items-center gap-3 bg-forest-dark/25 border-b border-white/10">
                    <div class="w-9 h-9 bg-white rounded-lg flex items-center justify-center shadow-sm shrink-0">
                        <svg class="w-5 h-5 text-forest" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/>
                        </svg>
                    </div>
                    <div>
                        <div class="font-heading font-bold text-[15px] text-white leading-tight tracking-tight">Tirta Makmur</div>
                        <div class="text-[11px] font-medium text-forest-sage tracking-wide">BUMDes Terpadu</div>
                    </div>
                </div>

                <!-- Navigation Menu -->
                <div class="px-3 py-6 space-y-6 overflow-y-auto">
                    <div>
                        <div class="px-3 mb-2.5 text-[10px] font-semibold uppercase tracking-wider text-forest-sage">
                            Navigasi Utama
                        </div>
                        <nav class="space-y-1">
                            <a href="{{ route(config('bumdes.roles.'.auth()->user()->role.'.home')) }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-medium text-white/80 hover:bg-forest-dark/50 hover:text-white transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                Dashboard Utama
                            </a>
                            @if(auth()->user()->role === 'pengelola')
                            <a href="{{ route('profil-bumdes.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-semibold {{ request()->routeIs('profil-bumdes.*') ? 'bg-forest-dark text-white shadow-sm' : 'text-white/80 hover:bg-forest-dark/50 hover:text-white' }} transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                Profil BUMDes
                            </a>
                            <a href="{{ route('unit-usaha.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-semibold {{ request()->routeIs('unit-usaha.*') ? 'bg-forest-dark text-white shadow-sm' : 'text-white/80 hover:bg-forest-dark/50 hover:text-white' }} transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                Unit Usaha BUMDes
                            </a>
                            <a href="{{ route('data-master.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-semibold {{ request()->routeIs('data-master.*') ? 'bg-forest-dark text-white shadow-sm' : 'text-white/80 hover:bg-forest-dark/50 hover:text-white' }} transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7c0-2-1.5-3-3.5-3h-9C5.5 4 4 5 4 7zm0 3h16M9 4v16"/></svg>
                                Data Master
                            </a>
                            @endif
                            @if(auth()->user()->role === 'admin')
                            <a href="{{ route('bumdes.create') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-semibold {{ request()->routeIs('bumdes.*') ? 'bg-forest-dark text-white shadow-sm' : 'text-white/80 hover:bg-forest-dark/50 hover:text-white' }} transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                Registrasi BUMDes
                            </a>
                            @endif
                            <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-medium text-white/80 hover:bg-forest-dark/50 hover:text-white transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                                Unit Usaha BUMDes
                            </a>
                            <a href="{{ route('transaksi-keuangan.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-medium {{ request()->routeIs('transaksi-keuangan.*') ? 'bg-forest-dark text-white shadow-sm' : 'text-white/80 hover:bg-forest-dark/50 hover:text-white' }} transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/></svg>
                                Transaksi Keuangan
                            </a>
                            <a href="#" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-medium text-white/80 hover:bg-forest-dark/50 hover:text-white transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Laporan & Audit Log
                            </a>
                        </nav>
                    </div>

                    <div>
                        <div class="px-3 mb-2.5 text-[10px] font-semibold uppercase tracking-wider text-forest-sage">
                            Tata Kelola
                        </div>
                        <nav class="space-y-1">
                            @if(auth()->user()->role === 'admin')
                            <a href="{{ route('akun.index') }}" class="flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-[13.5px] font-medium text-white/80 hover:bg-forest-dark/50 hover:text-white transition">
                                <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                Pengaturan Akun & Peran
                            </a>
                            @endif
                        </nav>
                    </div>
                </div>
            </div>

            <!-- System Status Footer -->
            <div class="p-4 bg-forest-dark/40 border-t border-white/10">
                <div class="p-2.5 rounded-lg bg-black/15 border border-white/5 flex items-center justify-between">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        <div>
                            <div class="text-[11.5px] font-semibold text-white leading-tight">Server Online</div>
                            <div class="text-[10px] text-forest-sage">Desa Tirta Tenancy</div>
                        </div>
                    </div>
                    <svg class="w-4 h-4 text-forest-sage" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 pl-[260px] flex flex-col min-w-0">

            <!-- Topbar Header -->
            <header class="h-[72px] px-8 bg-white/95 backdrop-blur-md border-b border-mint-border sticky top-0 z-10 flex items-center justify-between gap-6">
                <div class="flex items-center gap-6 flex-1">
                    <!-- Platform Label -->
                    <div class="flex items-center gap-3 text-[12.5px] shrink-0">
                        <div class="flex items-center gap-2 font-medium text-forest-muted">
                            <svg class="w-4 h-4 text-forest" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16"/></svg>
                            <span>BUMDes<br>Platform</span>
                        </div>
                        <span class="text-gray-300">/</span>
                        <span class="font-semibold text-forest">Panel<br>Administrasi</span>
                    </div>

                    <!-- Global Search -->
                    <div class="relative flex-1 max-w-[420px]">
                        <svg class="w-4 h-4 text-forest-subtle absolute left-3.5 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" placeholder="Cari BUMDes, transaksi, NIK, atau akun..."
                               class="w-full h-[42px] pl-10 pr-4 bg-mint-bg/80 border border-mint-inputBorder rounded-lg text-[13px] text-forest-text placeholder-forest-subtle focus:outline-none focus:border-forest focus:bg-white transition">
                    </div>
                </div>

                <!-- Right: User Info & Logout -->
                <div class="flex items-center gap-4 shrink-0">
                    <div class="h-6 w-px bg-mint-border"></div>
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-forest text-white flex items-center justify-center shadow-sm">
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd"/></svg>
                        </div>
                        <div>
                            <div class="text-[13px] font-semibold text-forest-text leading-tight">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-forest-muted capitalize">{{ config('bumdes.roles.'.auth()->user()->role.'.label') }}</div>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" title="Keluar" class="p-2 rounded-lg text-forest-muted hover:bg-mint-surface hover:text-forest transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                            </svg>
                        </button>
                    </form>
                </div>
            </header>

            <!-- Main Page Body -->
            <main class="p-8 max-w-[1440px] w-full mx-auto">
                @yield('content')
            </main>

        </div>
    </div>
</body>
</html>
