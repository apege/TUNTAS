@extends('layouts.app')

@section('content')
<style>
    html, body {
        overflow-x: clip;
    }
</style>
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
                            <span class="block font-black text-xs xl:text-sm text-[#142D21] truncate">RW {{ $rwNomor ?? '05' }} • {{ $jumlahRt ?? 3 }} RT</span>
                            <span class="block text-[10px] xl:text-xs text-[#60776C] truncate">Kelurahan {{ $kelurahan ?? 'Sukamaju' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Menu Utama Admin RW -->
            <nav class="space-y-1" aria-label="Menu Ruang Admin RW">
                <span class="block text-[10px] xl:text-[11px] font-bold uppercase tracking-wider text-[#687C71] mb-1 px-1">Menu Utama</span>

                <!-- Ringkasan -->
                <a href="{{ route('admin-rw.dashboard') }}" class="{{ request()->routeIs('admin-rw.dashboard') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.dashboard') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                    </svg>
                    <span>Ringkasan</span>
                </a>

                <!-- Laporan Masuk -->
                <a href="{{ route('admin-rw.laporan.index') }}" class="{{ request()->routeIs('admin-rw.laporan.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center justify-between font-semibold text-xs xl:text-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.laporan.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                        </svg>
                        <span>Laporan Masuk</span>
                    </div>
                    <span class="{{ request()->routeIs('admin-rw.laporan.*') ? 'bg-white/20 text-white' : 'neu-pill-tag text-[#142D21]' }} px-2 py-0.5 text-[10px] xl:text-[11px] font-bold rounded-full">{{ $sidebarCounts['laporan_baru'] ?? 0 }}</span>
                </a>

                <!-- Kelola Kasus -->
                <a href="{{ route('admin-rw.kasus.index') }}" class="{{ request()->routeIs('admin-rw.kasus.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center justify-between font-semibold text-xs xl:text-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.kasus.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Kelola Kasus</span>
                    </div>
                    <span class="{{ request()->routeIs('admin-rw.kasus.*') ? 'bg-white/20 text-white' : 'neu-pill-tag text-[#142D21]' }} px-2 py-0.5 text-[10px] xl:text-[11px] font-bold rounded-full">{{ $sidebarCounts['kasus_aktif'] ?? 0 }}</span>
                </a>

                <!-- Direktori RT -->
                <a href="{{ route('admin-rw.direktori.index') }}" class="{{ request()->routeIs('admin-rw.direktori.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.direktori.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Direktori RT</span>
                </a>

                <!-- Kelola Petugas -->
                <a href="{{ route('admin-rw.petugas.index') }}" class="{{ request()->routeIs('admin-rw.petugas.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.petugas.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>Kelola Petugas</span>
                </a>

                <!-- Kelola Warga -->
                <a href="{{ route('admin-rw.warga.index') }}" class="{{ request()->routeIs('admin-rw.warga.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.warga.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <span>Kelola Warga</span>
                </a>

                <!-- Peta Lingkungan -->
                <a href="{{ route('admin-rw.peta.index') }}" class="{{ request()->routeIs('admin-rw.peta.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.peta.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                    <span>Peta Lingkungan</span>
                </a>

                <!-- Analitik RW -->
                <a href="{{ route('admin-rw.analitik.index') }}" class="{{ request()->routeIs('admin-rw.analitik.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.analitik.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                    </svg>
                    <span>Analitik RW</span>
                </a>

                <!-- Pola Berulang -->
                <a href="{{ route('admin-rw.pola.index') }}" class="{{ request()->routeIs('admin-rw.pola.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.pola.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Pola Berulang</span>
                </a>

                <!-- Pengumuman -->
                <a href="{{ route('admin-rw.pengumuman.index') }}" class="{{ request()->routeIs('admin-rw.pengumuman.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.pengumuman.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" />
                    </svg>
                    <span>Pengumuman</span>
                </a>

                <!-- Profil Saya -->
                <a href="{{ route('admin-rw.profil.index') }}" class="{{ request()->routeIs('admin-rw.profil.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('admin-rw.profil.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Profil Saya</span>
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
                        <p class="text-[10px] text-[#4A6054] mt-0.5 leading-tight">Alur koordinasi &amp; penugasan RW.</p>
                        <a href="{{ route('admin-rw.kasus.index') }}" class="inline-flex items-center gap-1 text-[10px] font-bold text-[#1B4332] mt-1.5 hover:underline">
                            <span>Kelola kasus aktif</span>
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
    <main class="flex-1 min-w-0 p-4 sm:p-5 lg:p-6 xl:p-8 pb-28 lg:pb-8 flex flex-col justify-between">
        <div>
            <!-- Flash Message Toast Notification -->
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
                <!-- Title & Breadcrumb & Territory Badge -->
                <div class="order-1 min-w-0 flex-1">
                    <span class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-[#667B70] tracking-wide max-w-full truncate">
                        <img src="{{ asset('images/tuntas-icon.png') }}" alt="" class="lg:hidden w-4 h-4 object-contain shrink-0" aria-hidden="true">
                        <span class="lg:hidden font-extrabold text-[#245640] truncate">TUNTAS • RW {{ $rwNomor ?? '05' }}</span>
                        <span class="hidden lg:inline">Pengelolaan Lingkungan • RW {{ $rwNomor ?? '05' }} Kelurahan {{ $kelurahan ?? 'Sukamaju' }}</span>
                    </span>
                    <div class="flex items-center gap-2.5 mt-0.5">
                        <h2 class="text-[22px] sm:text-2xl 2xl:text-3xl font-black text-[#122A1E] tracking-tight leading-tight truncate">
                            @yield('header-title', 'Dashboard RW')
                        </h2>
                        <!-- RW Pill Badge (Desktop inline) -->
                        <div class="hidden lg:flex neu-pill-tag px-2.5 py-1 items-center gap-1.5 text-[11px] font-extrabold text-[#153425] shrink-0 whitespace-nowrap">
                            <span>RW {{ $rwNomor ?? '05' }}</span>
                            <span class="w-1 h-1 rounded-full bg-[#8EA598]"></span>
                            <span>{{ $jumlahRt ?? 3 }} RT</span>
                        </div>
                    </div>
                </div>

                <!-- Search Form -->
                <x-header-search :action="trim($__env->yieldContent('search-action', route('admin-rw.dashboard')))"
                                 :placeholder="trim($__env->yieldContent('search-placeholder', 'Cari kasus atau laporan...'))"
                                 :search="$search ?? ''" />

                <!-- Notification & Profile Actions -->
                <div class="order-2 lg:order-3 flex items-center gap-2 sm:gap-3 shrink-0">
                    <x-notification-dropdown
                        :user="$user ?? Auth::user()"
                        :notifikasis="$notifikasis ?? []"
                        :unread-count="$unreadNotifikasiCount ?? 0"
                        empty-subtitle="Pembaruan kasus & laporan wilayah akan muncul di sini"
                        :footer-label="'RW ' . ($rwNomor ?? '05') . ' • ' . ($kelurahan ?? 'Sukamaju')" />

                    <!-- Profile Dropdown -->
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
                                    {{ $user->nama ?? 'Ketua RW' }}
                                </span>
                                <span class="block text-[10px] text-[#697D71]">Administrator RW</span>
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
                                <span class="block text-xs font-black text-[#142D21] truncate">{{ $user->nama ?? 'Ketua RW' }}</span>
                                <span class="block text-[11px] text-[#60776C] truncate mt-0.5">{{ $user->email ?? 'admin.rw@tuntas.id' }}</span>
                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-[#E8F1EC] text-[#1B4332]">
                                    Admin RW {{ $rwNomor ?? '05' }} • {{ $kelurahan ?? 'Sukamaju' }}
                                </span>
                            </div>
                            <div class="py-1.5 space-y-0.5">
                                <a href="{{ route('admin-rw.profil.index') }}" class="block px-2.5 py-2 text-xs font-bold {{ request()->routeIs('admin-rw.profil.*') ? 'bg-[#E8F1EC] text-[#1B4332]' : 'text-[#30483C] hover:bg-[#EAE5DC]' }} rounded-xl transition-colors">
                                    Pengaturan Profil
                                </a>
                                <a href="{{ route('admin-rw.pengumuman.index') }}" class="block px-2.5 py-2 text-xs font-bold text-[#30483C] hover:bg-[#EAE5DC] rounded-xl transition-colors">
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
            @yield('admin-rw-content')
        </div>

        <!-- ================= SHARED FOOTER ================= -->
        <footer class="mt-8 pt-4 border-t border-[#E3DDD1] flex flex-col sm:flex-row items-center justify-between text-[11px] text-[#697D71] gap-2">
            <span>Lingkungan Lebih Baik</span>
            <span>TUNTAS v1.0 • Admin RW {{ $rwNomor ?? '05' }} • Kelurahan {{ $kelurahan ?? 'Sukamaju' }}</span>
        </footer>
    </main>

    <!-- =========================================================================
         MOBILE "LAINNYA" BOTTOM SHEET
         ========================================================================= -->
    <div id="mobile-more-backdrop"
         onclick="toggleMobileMoreSheet(false)"
         class="lg:hidden fixed inset-0 z-[1150] bg-[#122A1E]/40 backdrop-blur-xs hidden opacity-0 transition-opacity duration-200"
         aria-hidden="true">
    </div>

    <section id="mobile-more-sheet"
             aria-label="Menu Lainnya"
             aria-hidden="true"
             class="lg:hidden fixed inset-x-0 bottom-0 z-[1160] hidden translate-y-full transition-transform duration-250 ease-out px-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
        <div class="clay-card-content rounded-[28px] p-4 sm:p-5 space-y-4 shadow-2xl border border-white/95 max-h-[85vh] overflow-y-auto custom-scrollbar">
            <div class="flex flex-col items-center">
                <span class="w-10 h-1 rounded-full bg-[#CFC8BB] mb-3" aria-hidden="true"></span>
                <div class="w-full flex items-center justify-between">
                    <div>
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Menu Tambahan</span>
                        <h3 class="text-sm font-black text-[#122A1E]">Ruang Admin RW</h3>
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
                        <span class="block text-xs font-black text-[#142D21] truncate">{{ $user->nama ?? 'Ketua RW' }}</span>
                        <span class="block text-[11px] text-[#60776C] truncate">RW {{ $rwNomor ?? '05' }} • {{ $kelurahan ?? 'Sukamaju' }}</span>
                    </div>
                </div>
                <span class="neu-pill-tag px-2.5 py-1 text-[10px] font-extrabold text-[#1B4332] shrink-0">Admin RW</span>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('admin-rw.direktori.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rw.direktori.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-mint w-9 h-9 flex items-center justify-center text-[#1B4332] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Direktori RT</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Daftar RT</span>
                    </div>
                </a>

                <a href="{{ route('admin-rw.petugas.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rw.petugas.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-mint w-9 h-9 flex items-center justify-center text-[#1B4332] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Kelola Petugas</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Tim lapangan RW</span>
                    </div>
                </a>

                <a href="{{ route('admin-rw.warga.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rw.warga.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-mint w-9 h-9 flex items-center justify-center text-[#1B4332] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Kelola Warga</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Akun warga se-RW</span>
                    </div>
                </a>

                <a href="{{ route('admin-rw.analitik.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rw.analitik.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-blue w-9 h-9 flex items-center justify-center text-[#1D4ED8] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Analitik RW</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Statistik &amp; tren</span>
                    </div>
                </a>

                <a href="{{ route('admin-rw.pola.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rw.pola.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-amber w-9 h-9 flex items-center justify-center text-[#B45309] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Pola Berulang</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Titik rawan RW</span>
                    </div>
                </a>

                <a href="{{ route('admin-rw.pengumuman.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rw.pengumuman.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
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

                <a href="{{ route('admin-rw.profil.index') }}"
                   class="col-span-2 clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('admin-rw.profil.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-blue w-9 h-9 flex items-center justify-center text-[#1D4ED8] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Profil Saya</span>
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
                            <span class="block text-[10px] text-[#7F5A5A] truncate">Tutup akun Admin RW</span>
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
        $isMoreActive = request()->routeIs('admin-rw.direktori.*')
            || request()->routeIs('admin-rw.petugas.*')
            || request()->routeIs('admin-rw.warga.*')
            || request()->routeIs('admin-rw.analitik.*')
            || request()->routeIs('admin-rw.pola.*')
            || request()->routeIs('admin-rw.pengumuman.*')
            || request()->routeIs('admin-rw.profil.*');
    @endphp
    <nav aria-label="Navigasi Utama Mobile"
         class="lg:hidden fixed bottom-0 inset-x-0 z-[1080] neu-bottom-bar px-2 pt-2 pb-[max(0.55rem,env(safe-area-inset-bottom))] grid grid-cols-5 items-end text-[#52665B]">
        <!-- 1. Ringkasan -->
        <a href="{{ route('admin-rw.dashboard') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('admin-rw.dashboard') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('admin-rw.dashboard') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('admin-rw.dashboard') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Ringkasan</span>
        </a>

        <!-- 2. Laporan -->
        <a href="{{ route('admin-rw.laporan.index') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('admin-rw.laporan.*') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('admin-rw.laporan.*') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('admin-rw.laporan.*') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Laporan</span>
        </a>

        <!-- 3. Center Raised Action: Kasus -->
        <a href="{{ route('admin-rw.kasus.index') }}"
           class="flex flex-col items-center justify-end gap-1 pb-1 -mt-7 group"
           aria-label="Kelola Kasus">
            <span class="clay-btn-fab w-14 h-14 rounded-full flex items-center justify-center text-white border-[3px] border-[#F8F6F1] {{ request()->routeIs('admin-rw.kasus.*') ? 'ring-4 ring-[#2D6A4F]/35' : '' }} transition-transform active:scale-95">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </span>
            <span class="text-[10px] leading-none font-extrabold text-[#1B4332]">Kasus</span>
        </a>

        <!-- 4. Peta -->
        <a href="{{ route('admin-rw.peta.index') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('admin-rw.peta.*') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('admin-rw.peta.*') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('admin-rw.peta.*') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Peta</span>
        </a>

        <!-- 5. Lainnya -->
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

    window.closeAllAdminRwDropdowns = function(exceptId) {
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
        });
    };

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const sheet = document.getElementById('mobile-more-sheet');
            if (sheet && !sheet.classList.contains('hidden')) {
                toggleMobileMoreSheet(false);
            }
            window.closeAllAdminRwDropdowns();
        }
    });

    function toggleNotificationDropdown(event) {
        if (event) event.stopPropagation();
        const notifMenu = document.getElementById('notification-dropdown-menu');
        const notifBtn = document.getElementById('notification-toggle-btn');
        if (!notifMenu) return;

        window.closeAllAdminRwDropdowns('notification-dropdown-menu');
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

        window.closeAllAdminRwDropdowns('profile-dropdown-menu');
        const isHidden = menu.classList.contains('hidden');
        menu.classList.toggle('hidden');
        if (profileBtn) profileBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        if (isHidden) window.clampDropdownToViewport(menu);
    }

    document.addEventListener('click', function(e) {
        const notifContainer = document.getElementById('notification-dropdown-container');
        const profileContainer = document.getElementById('profile-dropdown-container');
        const notifMenu = document.getElementById('notification-dropdown-menu');
        const profileMenu = document.getElementById('profile-dropdown-menu');

        if (profileMenu && !profileMenu.classList.contains('hidden') && (!profileContainer || !profileContainer.contains(e.target))) {
            window.closeAllAdminRwDropdowns();
            return;
        }
        if (notifMenu && !notifMenu.classList.contains('hidden') && (!notifContainer || !notifContainer.contains(e.target))) {
            window.closeAllAdminRwDropdowns();
        }
    });

    (function() {
        function syncCardZIndex(panel) {
            const card = panel.closest('.clay-item-card, .clay-card-content');
            if (!card) return;
            if (!panel.classList.contains('hidden')) {
                card.style.position = 'relative';
                card.style.zIndex = '60';
            } else {
                card.style.zIndex = '';
            }
        }

        const observer = new MutationObserver(function(mutations) {
            for (const m of mutations) {
                const target = m.target;
                if (target instanceof HTMLElement && target.classList.contains('clay-dropdown-panel')) {
                    syncCardZIndex(target);
                    if (!target.classList.contains('hidden')) {
                        requestAnimationFrame(function() {
                            window.clampDropdownToViewport(target);
                        });
                    }
                }
                if (m.addedNodes && m.addedNodes.length) {
                    m.addedNodes.forEach(function(node) {
                        if (node instanceof HTMLElement) {
                            if (node.classList.contains('clay-dropdown-panel') && !node.classList.contains('hidden')) {
                                requestAnimationFrame(function() {
                                    window.clampDropdownToViewport(node);
                                });
                            }
                            node.querySelectorAll && node.querySelectorAll('.clay-dropdown-panel:not(.hidden)').forEach(function(panel) {
                                requestAnimationFrame(function() {
                                    window.clampDropdownToViewport(panel);
                                });
                            });
                        }
                    });
                }
            }
        });
        observer.observe(document.body, {
            subtree: true,
            childList: true,
            attributes: true,
            attributeFilter: ['class']
        });
    })();
</script>
@endsection
