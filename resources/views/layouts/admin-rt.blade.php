@extends('layouts.app')

@section('content')
<div class="min-h-screen dashboard-canvas flex flex-col lg:flex-row antialiased relative selection:bg-[#245640] selection:text-white">

    <!-- =========================================================================
         DESKTOP SIDEBAR (Identik dengan layout Warga: w-60 xl:w-68 2xl:w-72)
         ========================================================================= -->
    <aside class="hidden lg:flex w-60 xl:w-68 2xl:w-72 shrink-0 neu-sidebar min-h-screen p-4 xl:p-5 flex-col justify-between sticky top-0 h-screen overflow-y-auto no-scrollbar">
        <div class="space-y-4 xl:space-y-5">
            <!-- Brand Logo -->
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-[16px] bg-white/95 border border-white/90 shadow-[0_6px_14px_-2px_rgba(135,120,100,0.22),-3px_-3px_8px_rgba(255,255,255,0.95)] p-1.5 flex items-center justify-center shrink-0">
                    <img src="{{ asset('images/tuntas-icon.png') }}" alt="Logo TUNTAS" class="w-full h-full object-contain">
                </div>
                <div>
                    <h1 class="font-black text-lg xl:text-xl text-[#122A1E] tracking-tight leading-none">TUNTAS</h1>
                    <span class="text-[11px] font-medium text-[#5F7367]">Lingkungan Lebih Baik</span>
                </div>
            </div>

            <!-- Wilayah Anda Card -->
            <div>
                <span class="block text-[10px] xl:text-[11px] font-bold uppercase tracking-wider text-[#687C71] mb-1.5 px-1">Wilayah Anda</span>
                <div class="clay-territory-card p-3 xl:p-3.5">
                    <div class="flex items-center gap-2.5">
                        <div class="clay-icon-mint w-8 h-8 xl:w-9 xl:h-9 text-[#1B4332] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block font-black text-xs xl:text-sm text-[#142D21] truncate">RT {{ $rtNomor ?? '01' }} / RW {{ $rwNomor ?? '05' }}</span>
                            <span class="block text-[10px] xl:text-xs text-[#60776C] truncate">Kelurahan {{ $kelurahan ?? 'Sukamaju' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Menu Utama Admin RT -->
            <nav class="space-y-1" aria-label="Menu Ruang Admin RT">
                <span class="block text-[10px] xl:text-[11px] font-bold uppercase tracking-wider text-[#687C71] mb-1 px-1">Menu Utama</span>

                <!-- Ringkasan -->
                <a href="{{ route('admin-rt.dashboard') }}" class="{{ request()->routeIs('admin-rt.dashboard') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.dashboard') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                    </svg>
                    <span>Ringkasan</span>
                </a>

                <!-- Laporan Masuk -->
                <a href="{{ route('admin-rt.laporan.index') }}" class="{{ request()->routeIs('admin-rt.laporan.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center justify-between font-semibold text-xs xl:text-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.laporan.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                        </svg>
                        <span>Laporan Masuk</span>
                    </div>
                    <span class="{{ request()->routeIs('admin-rt.laporan.*') ? 'bg-white/20 text-white' : 'neu-pill-tag text-[#142D21]' }} px-2 py-0.5 text-[10px] xl:text-[11px] font-bold rounded-full">{{ $sidebarCounts['laporan_baru'] ?? 0 }}</span>
                </a>

                <!-- Kelola Kasus -->
                <a href="{{ route('admin-rt.kasus.index') }}" class="{{ request()->routeIs('admin-rt.kasus.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center justify-between font-semibold text-xs xl:text-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.kasus.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Kelola Kasus</span>
                    </div>
                    <span class="{{ request()->routeIs('admin-rt.kasus.*') ? 'bg-white/20 text-white' : 'neu-pill-tag text-[#142D21]' }} px-2 py-0.5 text-[10px] xl:text-[11px] font-bold rounded-full">{{ $sidebarCounts['kasus_aktif'] ?? 0 }}</span>
                </a>

                <!-- Rekomendasi -->
                <a href="{{ route('admin-rt.rekomendasi.index') }}" class="{{ request()->routeIs('admin-rt.rekomendasi.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.rekomendasi.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m0 12v3m9-9h-3M6 12H3m15.364-6.364l-2.121 2.121M8.757 15.243l-2.121 2.121m12.728 0l-2.121-2.121M8.757 8.757L6.636 6.636" />
                    </svg>
                    <span>Rekomendasi</span>
                </a>

                <!-- Peta Lingkungan -->
                <a href="{{ route('admin-rt.peta.index') }}" class="{{ request()->routeIs('admin-rt.peta.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.peta.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                    <span>Peta Lingkungan</span>
                </a>

                <!-- Analitik -->
                <a href="{{ route('admin-rt.analitik.index') }}" class="{{ request()->routeIs('admin-rt.analitik.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.analitik.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span>Analitik</span>
                </a>

                <!-- Pengumuman -->
                <a href="{{ route('admin-rt.pengumuman.index') }}" class="{{ request()->routeIs('admin-rt.pengumuman.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.pengumuman.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                    </svg>
                    <span>Pengumuman</span>
                </a>

                <!-- Pengaturan RT / Profil Saya -->
                <a href="{{ route('admin-rt.profil.index') }}" class="{{ request()->routeIs('admin-rt.profil.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rt.profil.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Pengaturan RT</span>
                </a>
            </nav>
        </div>

        <!-- Sidebar Bottom Helper Card -->
        <div class="mt-3 xl:mt-4">
            <div class="clay-helper-card p-3 xl:p-3.5 relative overflow-hidden">
                <div class="flex items-start gap-2.5 relative z-10">
                    <div class="clay-badge-help w-7 h-7 text-white flex items-center justify-center font-bold text-xs shrink-0">
                        ?
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="font-extrabold text-xs text-[#122A1E] leading-snug">Butuh bantuan?</h3>
                        <p class="text-[10px] text-[#4A6054] mt-0.5 leading-tight">Alur verifikasi &amp; penanganan RT.</p>
                        <a href="{{ route('admin-rt.laporan.index') }}" class="inline-flex items-center gap-1 text-[10px] font-bold text-[#1B4332] mt-1.5 hover:underline">
                            <span>Cek laporan masuk</span>
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <!-- =========================================================================
         MAIN VIEWPORT
         ========================================================================= -->
    <main class="flex-1 min-w-0 p-4 sm:p-5 lg:p-6 xl:p-8 pb-24 lg:pb-8 flex flex-col justify-between">
        <div>
            @if (session('success'))
                <div data-flash-toast class="mb-4 sm:mb-5 p-3.5 sm:p-4 rounded-2xl bg-[#E8F5ED] border border-[#A7D7B9] text-[#164E33] shadow-sm flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="clay-icon-emerald w-8 h-8 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4 text-[#15803D]" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </div>
                        <span class="text-xs sm:text-sm font-bold">{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.closest('[data-flash-toast]').remove()" class="text-[#4E7660] hover:text-[#164E33] font-bold text-xs px-2 py-1 rounded-lg hover:bg-black/5" aria-label="Tutup pemberitahuan">✕</button>
                </div>
            @endif

            @if ($errors->any())
                <div data-flash-toast class="mb-4 sm:mb-5 p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 shadow-sm flex items-center justify-between gap-3">
                    <span class="text-xs sm:text-sm font-bold">{{ $errors->first() }}</span>
                    <button type="button" onclick="this.closest('[data-flash-toast]').remove()" class="text-red-700 hover:text-red-900 font-bold text-xs px-2 py-1 rounded-lg hover:bg-black/5" aria-label="Tutup pemberitahuan">✕</button>
                </div>
            @endif

            <!-- ================= SHARED TOP HEADER BAR ================= -->
            <section class="flex flex-wrap lg:flex-nowrap items-center justify-between gap-3 sm:gap-4 mb-5 xl:mb-6">
                <div class="order-1 min-w-0 flex-1">
                    <span class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-[#667B70] tracking-wide max-w-full truncate">
                        <img src="{{ asset('images/tuntas-icon.png') }}" alt="" class="lg:hidden w-4 h-4 object-contain shrink-0" aria-hidden="true">
                        <span class="lg:hidden font-extrabold text-[#245640] truncate">TUNTAS • RT {{ $rtNomor ?? '01' }} / RW {{ $rwNomor ?? '05' }}</span>
                        <span class="hidden lg:inline">Pengelolaan lingkungan • RT {{ $rtNomor ?? '01' }}</span>
                    </span>
                    <div class="flex items-center gap-2.5 mt-0.5">
                        <h2 class="text-[22px] sm:text-2xl xl:text-3xl font-black text-[#122A1E] tracking-tight leading-tight truncate">
                            @yield('header-title', 'Dashboard RT')
                        </h2>
                        <div class="hidden lg:flex neu-pill-tag px-2.5 py-1 items-center gap-1.5 text-[11px] font-extrabold text-[#153425] shrink-0 whitespace-nowrap">
                            <span>RT {{ $rtNomor ?? '01' }}</span>
                            <span class="w-1 h-1 rounded-full bg-[#8EA598]"></span>
                            <span>RW {{ $rwNomor ?? '05' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Search Form -->
                <form action="@yield('search-action', route('admin-rt.dashboard'))" method="GET" class="order-3 lg:order-2 relative w-full lg:w-52 xl:w-64 shrink-0 m-0">
                    <div class="neu-search-input flex items-center px-3.5 py-2">
                        <svg class="w-3.5 h-3.5 text-[#73877C] shrink-0 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <input type="text"
                               name="q"
                               id="dashboard-search"
                               value="{{ $search ?? '' }}"
                               placeholder="@yield('search-placeholder', 'Cari laporan atau lokasi...')"
                               class="w-full bg-transparent border-0 p-0 text-xs text-[#122A1E] placeholder-[#798D82] focus:outline-none focus:ring-0">
                        @if (!empty($search))
                            <a href="@yield('search-action', route('admin-rt.dashboard'))" class="text-xs text-[#798D82] hover:text-[#122A1E] ml-1.5" title="Hapus pencarian">✕</a>
                        @endif
                    </div>
                </form>

                <!-- Notification & Profile Actions -->
                <div class="order-2 lg:order-3 flex items-center gap-2 sm:gap-3 shrink-0">
                    <div class="relative" id="notification-dropdown-container">
                        <button type="button"
                                id="notification-toggle-btn"
                                onclick="toggleNotificationDropdown(event)"
                                class="clay-pill w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center text-[#245640] relative shrink-0 transition-transform active:scale-95"
                                title="Pemberitahuan"
                                aria-label="Pemberitahuan"
                                aria-expanded="false">
                            <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                            <span id="notification-unread-dot" class="{{ ($unreadNotifikasiCount ?? 0) > 0 ? '' : 'hidden' }} absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-[#1B4332] ring-2 ring-white"></span>
                        </button>

                        <div id="notification-dropdown-menu"
                             data-clay-dropdown
                             data-clay-trigger="notification-toggle-btn"
                             class="hidden absolute right-0 mt-2 w-80 sm:w-96 max-w-[calc(100vw-1.5rem)] clay-card-content p-3 sm:p-4 z-[1100] shadow-2xl border border-white/95 text-left">
                            <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-sm font-black text-[#122A1E]">Pemberitahuan</h3>
                                    <span id="notification-unread-badge" class="{{ ($unreadNotifikasiCount ?? 0) > 0 ? '' : 'hidden' }} px-2 py-0.5 rounded-full bg-[#1B4332] text-white text-[10px] font-black">
                                        {{ $unreadNotifikasiCount ?? 0 }} baru
                                    </span>
                                </div>
                                @if (($unreadNotifikasiCount ?? 0) > 0)
                                    <button type="button"
                                            id="btn-mark-all-read"
                                            onclick="markAllNotificationsAsRead()"
                                            class="text-[11px] font-bold text-[#245640] hover:text-[#122A1E] transition-colors">
                                        Tandai semua dibaca
                                    </button>
                                @endif
                            </div>

                            <div id="notification-list" class="my-2 max-h-72 sm:max-h-80 overflow-y-auto space-y-2 pr-1 custom-scrollbar">
                                @forelse ($notifikasis ?? [] as $notif)
                                    <div id="notif-item-{{ $notif->id }}"
                                         onclick="markNotificationAsRead('{{ $notif->id }}')"
                                         class="clay-item-card p-2.5 sm:p-3 flex items-start gap-2.5 cursor-pointer transition-all hover:-translate-y-0.5 {{ $notif->isUnread() ? 'bg-[#FCFAF5] border-l-4 border-l-[#1B4332]' : 'opacity-85' }}">
                                        <div class="clay-icon-mint w-8 h-8 flex items-center justify-center text-[#1B4332] shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                            </svg>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <div class="flex items-center justify-between gap-1">
                                                <h4 class="text-xs font-black text-[#122A1E] truncate">{{ $notif->judul }}</h4>
                                                @if ($notif->isUnread())
                                                    <span id="notif-dot-{{ $notif->id }}" class="w-2 h-2 rounded-full bg-[#1B4332] shrink-0"></span>
                                                @endif
                                            </div>
                                            <p class="text-[11px] text-[#55695D] line-clamp-2 mt-0.5 leading-snug">{{ $notif->pesan }}</p>
                                            <span class="block text-[10px] text-[#7C8F83] font-medium mt-1">
                                                {{ $notif->created_at ? $notif->created_at->diffForHumans() : 'Baru saja' }}
                                            </span>
                                        </div>
                                    </div>
                                @empty
                                    <div class="py-8 text-center flex flex-col items-center justify-center text-[#6A7F73]">
                                        <p class="text-xs font-bold text-[#142D21]">Belum ada pemberitahuan</p>
                                        <p class="text-[11px] text-[#718579] mt-0.5">Pembaruan laporan &amp; kasus RT akan muncul di sini</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div class="relative" id="profile-dropdown-container">
                        <button type="button"
                                id="profile-toggle-btn"
                                onclick="toggleProfileDropdown(event)"
                                class="clay-pill pl-1 pr-2.5 sm:pr-3 py-1 flex items-center gap-2 text-left group shrink-0 transition-transform active:scale-95"
                                aria-label="Menu Pengguna"
                                aria-expanded="false">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-[#D8F3DC] text-[#1B4332] font-black text-xs flex items-center justify-center shadow-inner border border-white/80 overflow-hidden">
                                @if (!empty($user?->foto_profil_url))
                                    <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama }}" class="w-full h-full object-cover">
                                @else
                                    {{ $initials ?? 'AR' }}
                                @endif
                            </div>
                            <div class="hidden sm:block leading-tight max-w-[115px] xl:max-w-[140px]">
                                <span class="block text-xs font-bold text-[#142D21] group-hover:text-[#245640] transition-colors truncate">
                                    {{ $user->nama ?? 'Ketua RT' }}
                                </span>
                                <span class="block text-[10px] text-[#697D71]">Administrator RT</span>
                            </div>
                            <svg class="w-3.5 h-3.5 text-[#6B8074] group-hover:text-[#142D21] transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div id="profile-dropdown-menu"
                             data-clay-dropdown
                             data-clay-trigger="profile-toggle-btn"
                             class="hidden absolute right-0 mt-2 w-56 max-w-[calc(100vw-1.5rem)] clay-card-content p-3 z-[1100] shadow-2xl border border-white/95 text-left">
                            <div class="px-2.5 py-2 border-b border-[#E3DDD1]">
                                <span class="block text-xs font-black text-[#142D21] truncate">{{ $user->nama ?? 'Ketua RT' }}</span>
                                <span class="block text-[11px] text-[#60776C] truncate mt-0.5">{{ $user->email ?? 'admin.rt@tuntas.id' }}</span>
                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-[#E8F1EC] text-[#1B4332]">
                                    Admin RT {{ $rtNomor ?? '01' }} / RW {{ $rwNomor ?? '05' }}
                                </span>
                            </div>
                            <div class="py-1.5 space-y-0.5">
                                <a href="{{ route('admin-rt.profil.index') }}" class="block px-2.5 py-2 text-xs font-bold {{ request()->routeIs('admin-rt.profil.*') ? 'bg-[#E8F1EC] text-[#1B4332]' : 'text-[#30483C] hover:bg-[#EAE5DC]' }} rounded-xl transition-colors">
                                    Pengaturan RT
                                </a>
                                <a href="{{ route('admin-rt.pengumuman.index') }}" class="block px-2.5 py-2 text-xs font-bold text-[#30483C] hover:bg-[#EAE5DC] rounded-xl transition-colors">
                                    Kelola Pengumuman
                                </a>
                            </div>
                            <div class="pt-1.5 border-t border-[#E3DDD1]">
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-2.5 py-2 text-xs font-bold text-[#9E2A2B] hover:bg-red-50 rounded-xl transition-colors">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ================= PAGE SPECIFIC CONTENT ================= -->
            @yield('admin-rt-content')
        </div>

        <!-- ================= SHARED FOOTER ================= -->
        <footer class="mt-8 pt-4 border-t border-[#E3DDD1] flex flex-col sm:flex-row items-center justify-between text-[11px] text-[#697D71] gap-2">
            <span>Lingkungan Lebih Baik</span>
            <span>TUNTAS v1.0 • Admin RT {{ $rtNomor ?? '01' }} / RW {{ $rwNomor ?? '05' }}</span>
        </footer>
    </main>

    <!-- =========================================================================
         MOBILE "LAINNYA" BOTTOM SHEET
         ========================================================================= -->
    <div id="mobile-more-backdrop"
         onclick="toggleMobileMoreSheet(false)"
         class="lg:hidden fixed inset-0 z-50 bg-[#122A1E]/40 backdrop-blur-xs hidden opacity-0 transition-opacity duration-200"
         aria-hidden="true">
    </div>

    <section id="mobile-more-sheet"
             aria-label="Menu Lainnya"
             aria-hidden="true"
             class="lg:hidden fixed inset-x-0 bottom-0 z-50 hidden translate-y-full transition-transform duration-250 ease-out px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
        <div class="clay-card-content rounded-[28px] p-4 sm:p-5 space-y-4 shadow-2xl border border-white/95">
            <div class="flex flex-col items-center">
                <span class="w-10 h-1 rounded-full bg-[#CFC8BB] mb-3" aria-hidden="true"></span>
                <div class="w-full flex items-center justify-between">
                    <div>
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Menu Tambahan</span>
                        <h3 class="text-sm font-black text-[#122A1E]">Ruang Admin RT</h3>
                    </div>
                    <button type="button"
                            onclick="toggleMobileMoreSheet(false)"
                            class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]"
                            aria-label="Tutup menu lainnya">
                        ✕
                    </button>
                </div>
            </div>

            <div class="clay-territory-card p-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-full bg-[#D8F3DC] text-[#1B4332] font-black text-xs flex items-center justify-center border border-white shrink-0 overflow-hidden">
                        @if (!empty($user?->foto_profil_url))
                            <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama }}" class="w-full h-full object-cover">
                        @else
                            {{ $initials ?? 'AR' }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-black text-[#142D21] truncate">{{ $user->nama ?? 'Ketua RT' }}</span>
                        <span class="block text-[11px] text-[#60776C] truncate">RT {{ $rtNomor ?? '01' }} / RW {{ $rwNomor ?? '05' }} • {{ $kelurahan ?? 'Sukamaju' }}</span>
                    </div>
                </div>
                <span class="neu-pill-tag px-2.5 py-1 text-[10px] font-extrabold text-[#1B4332] shrink-0">Admin RT</span>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('admin-rt.pengumuman.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rt.pengumuman.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-amber w-9 h-9 flex items-center justify-center text-[#B45309] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Pengumuman</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Terbitkan info</span>
                    </div>
                </a>

                <a href="{{ route('admin-rt.profil.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rt.profil.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-blue w-9 h-9 flex items-center justify-center text-[#1D4ED8] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Pengaturan RT</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Akun &amp; sandi</span>
                    </div>
                </a>

                <form action="{{ route('logout') }}" method="POST" class="m-0 col-span-2">
                    @csrf
                    <button type="submit" class="clay-item-card w-full p-3 flex items-center gap-2.5 text-left">
                        <div class="w-9 h-9 rounded-[14px] bg-gradient-to-br from-[#FFF5F5] to-[#FEE2E2] border border-white/80 shadow-xs flex items-center justify-center text-[#B91C1C] shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-extrabold text-[#9E2A2B] truncate">Keluar dari Sesi</span>
                            <span class="block text-[10px] text-[#7F5A5A] truncate">Tutup akun Admin RT</span>
                        </div>
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- =========================================================================
         MOBILE BOTTOM NAVIGATION BAR
         ========================================================================= -->
    @php
        $isMoreActive = request()->routeIs('admin-rt.pengumuman.*') || request()->routeIs('admin-rt.profil.*');
    @endphp
    <nav aria-label="Navigasi Utama Mobile"
         class="lg:hidden fixed bottom-0 inset-x-0 z-40 neu-bottom-bar px-2 pt-2 pb-[max(0.55rem,env(safe-area-inset-bottom))] grid grid-cols-5 items-end text-[#52665B]">
        <a href="{{ route('admin-rt.dashboard') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('admin-rt.dashboard') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('admin-rt.dashboard') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('admin-rt.dashboard') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Ringkasan</span>
        </a>

        <a href="{{ route('admin-rt.laporan.index') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('admin-rt.laporan.*') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('admin-rt.laporan.*') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('admin-rt.laporan.*') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Laporan</span>
        </a>

        <a href="{{ route('admin-rt.kasus.index') }}"
           class="flex flex-col items-center justify-end gap-1 pb-1 -mt-7 group"
           aria-label="Kelola Kasus">
            <span class="clay-btn-fab w-14 h-14 rounded-full flex items-center justify-center text-white border-[3px] border-[#F8F6F1] {{ request()->routeIs('admin-rt.kasus.*') ? 'ring-4 ring-[#2D6A4F]/35' : '' }} transition-transform active:scale-95">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </span>
            <span class="text-[10px] leading-none font-extrabold text-[#1B4332]">Kasus</span>
        </a>

        <a href="{{ route('admin-rt.peta.index') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('admin-rt.peta.*') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('admin-rt.peta.*') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('admin-rt.peta.*') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Peta</span>
        </a>

        <button type="button"
                id="mobile-more-trigger"
                onclick="toggleMobileMoreSheet()"
                aria-expanded="false"
                aria-controls="mobile-more-sheet"
                class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ $isMoreActive ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ $isMoreActive ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ $isMoreActive ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                    <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                    <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                </svg>
            </span>
            <span class="text-[10px] leading-none">Lainnya</span>
        </button>
    </nav>
</div>

<script>
    function toggleMobileMoreSheet(forceState) {
        const sheet = document.getElementById('mobile-more-sheet');
        const backdrop = document.getElementById('mobile-more-backdrop');
        const trigger = document.getElementById('mobile-more-trigger');
        if (!sheet || !backdrop) return;

        const isCurrentlyClosed = sheet.classList.contains('hidden');
        const shouldOpen = typeof forceState === 'boolean' ? forceState : isCurrentlyClosed;

        if (shouldOpen) {
            backdrop.classList.remove('hidden');
            sheet.classList.remove('hidden');
            requestAnimationFrame(() => {
                backdrop.classList.remove('opacity-0');
                sheet.classList.remove('translate-y-full');
            });
            if (trigger) trigger.setAttribute('aria-expanded', 'true');
            sheet.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        } else {
            backdrop.classList.add('opacity-0');
            sheet.classList.add('translate-y-full');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
            sheet.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            setTimeout(() => {
                if (sheet.classList.contains('translate-y-full')) {
                    backdrop.classList.add('hidden');
                    sheet.classList.add('hidden');
                }
            }, 220);
        }
    }

    window.clampDropdownToViewport = function(menu) {
        if (!menu || menu.classList.contains('hidden')) return;
        menu.style.transform = '';
        const rect = menu.getBoundingClientRect();
        const padding = 12;
        const vw = window.innerWidth;
        if (rect.left < padding) {
            menu.style.transform = 'translateX(' + Math.ceil(padding - rect.left) + 'px)';
        } else if (rect.right > vw - padding) {
            menu.style.transform = 'translateX(' + Math.floor((vw - padding) - rect.right) + 'px)';
        }
    };

    window.closeAllAdminRtDropdowns = function(exceptId) {
        document.querySelectorAll('[data-clay-dropdown], .clay-dropdown-panel').forEach(function(menu) {
            if (exceptId && menu.id === exceptId) return;
            if (!menu.classList.contains('hidden')) {
                menu.classList.add('hidden');
                menu.style.transform = '';
            }
            const triggerId = menu.getAttribute('data-clay-trigger');
            if (triggerId) {
                const btn = document.getElementById(triggerId);
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
            const chevronId = menu.getAttribute('data-clay-chevron');
            if (chevronId) {
                const chev = document.getElementById(chevronId);
                if (chev) chev.classList.remove('rotate-180');
            }
        });
    };

    window.toggleClayFilter = function(menuId, event) {
        if (event) event.stopPropagation();
        const menu = document.getElementById(menuId);
        if (!menu) return;

        window.closeAllAdminRtDropdowns(menuId);
        const isHidden = menu.classList.contains('hidden');
        menu.classList.toggle('hidden');

        const chevronId = menu.getAttribute('data-clay-chevron');
        if (chevronId) {
            const chev = document.getElementById(chevronId);
            if (chev) chev.classList.toggle('rotate-180', isHidden);
        }
        if (isHidden) {
            window.clampDropdownToViewport(menu);
        } else {
            menu.style.transform = '';
        }
    };

    window.selectClayFormOption = function(inputId, labelId, menuId, value, label) {
        const input = document.getElementById(inputId);
        const labelEl = document.getElementById(labelId);
        if (input) {
            input.value = value;
            input.dispatchEvent(new Event('change'));
        }
        if (labelEl) {
            labelEl.textContent = label;
        }
        const menu = document.getElementById(menuId);
        if (menu) {
            menu.querySelectorAll('.clay-dropdown-option').forEach(function(opt) {
                const isMatch = opt.getAttribute('data-value') === String(value);
                opt.classList.toggle('is-selected', isMatch);
                const check = opt.querySelector('[data-check]');
                if (check) check.classList.toggle('hidden', !isMatch);
            });
        }
        window.closeAllAdminRtDropdowns();
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const sheet = document.getElementById('mobile-more-sheet');
            if (sheet && !sheet.classList.contains('hidden')) {
                toggleMobileMoreSheet(false);
            }
            window.closeAllAdminRtDropdowns();
        }
    });

    function toggleNotificationDropdown(event) {
        if (event) event.stopPropagation();
        const notifMenu = document.getElementById('notification-dropdown-menu');
        const notifBtn = document.getElementById('notification-toggle-btn');
        if (!notifMenu) return;

        window.closeAllAdminRtDropdowns('notification-dropdown-menu');
        const isHidden = notifMenu.classList.contains('hidden');
        notifMenu.classList.toggle('hidden');
        if (notifBtn) notifBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        if (isHidden) window.clampDropdownToViewport(notifMenu);
    }

    function toggleProfileDropdown(event) {
        if (event) event.stopPropagation();
        const menu = document.getElementById('profile-dropdown-menu');
        const profileBtn = document.getElementById('profile-toggle-btn');
        if (!menu) return;

        window.closeAllAdminRtDropdowns('profile-dropdown-menu');
        const isHidden = menu.classList.contains('hidden');
        menu.classList.toggle('hidden');
        if (profileBtn) profileBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        if (isHidden) window.clampDropdownToViewport(menu);
    }

    document.addEventListener('click', function(e) {
        if (e.target.closest('.clay-dropdown-panel') || e.target.closest('.clay-select-trigger')) {
            return;
        }
        const notifContainer = document.getElementById('notification-dropdown-container');
        const profileContainer = document.getElementById('profile-dropdown-container');
        const notifMenu = document.getElementById('notification-dropdown-menu');
        const profileMenu = document.getElementById('profile-dropdown-menu');

        if (profileMenu && !profileMenu.classList.contains('hidden') && (!profileContainer || !profileContainer.contains(e.target))) {
            window.closeAllAdminRtDropdowns();
            return;
        }
        if (notifMenu && !notifMenu.classList.contains('hidden') && (!notifContainer || !notifContainer.contains(e.target))) {
            window.closeAllAdminRtDropdowns();
            return;
        }
        window.closeAllAdminRtDropdowns();
    });

    function markNotificationAsRead(id) {
        const dot = document.getElementById('notif-dot-' + id);
        const item = document.getElementById('notif-item-' + id);
        if (dot) dot.remove();
        if (item) {
            item.classList.remove('border-l-4', 'border-l-[#1B4332]', 'bg-[#FCFAF5]');
            item.classList.add('opacity-85');
        }
        fetch('/notifikasi/' + id + '/baca', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).catch(err => console.error(err));
    }

    function markAllNotificationsAsRead() {
        const topDot = document.getElementById('notification-unread-dot');
        const badge = document.getElementById('notification-unread-badge');
        const btnMarkAll = document.getElementById('btn-mark-all-read');
        if (topDot) topDot.classList.add('hidden');
        if (badge) badge.classList.add('hidden');
        if (btnMarkAll) btnMarkAll.remove();
        document.querySelectorAll('[id^="notif-dot-"]').forEach(el => el.remove());
        fetch('{{ route("notifikasi.baca-semua") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).catch(err => console.error(err));
    }
</script>

@stack('scripts')
@endsection
