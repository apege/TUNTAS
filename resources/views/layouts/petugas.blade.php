@extends('layouts.app')

@section('content')
<div class="min-h-screen dashboard-canvas flex flex-col lg:flex-row antialiased relative selection:bg-[#245640] selection:text-white">

    <!-- =========================================================================
         DESKTOP SIDEBAR (Identical dimensions across all pages: w-60 xl:w-68 2xl:w-72)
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

            <!-- Tim & Wilayah Kerja Card -->
            <div>
                <span class="block text-[10px] xl:text-[11px] font-bold uppercase tracking-wider text-[#687C71] mb-1.5 px-1">Tim & Wilayah Kerja</span>
                <div class="clay-territory-card p-3 xl:p-3.5">
                    <div class="flex items-center gap-2.5">
                        <div class="clay-icon-mint w-8 h-8 xl:w-9 xl:h-9 text-[#1B4332] flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block font-black text-xs xl:text-sm text-[#142D21] truncate">Tim Kebersihan</span>
                            <span class="block text-[10px] xl:text-xs text-[#60776C] truncate">Seluruh wilayah RW {{ $rwNomor ?? '05' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ruang Petugas Navigation -->
            <nav class="space-y-1" aria-label="Menu Ruang Petugas">
                <span class="block text-[10px] xl:text-[11px] font-bold uppercase tracking-wider text-[#687C71] mb-1 px-1">Ruang Petugas</span>
                
                <!-- Beranda Petugas -->
                @php
                    $sidebarTugasAktif = $stats['tugas_aktif'] ?? ($user
                        ? \App\Models\Penugasan::where('petugas_id', $user->id)
                            ->whereIn('status', ['ditugaskan', 'diterima', 'dikerjakan', 'diproses'])
                            ->count()
                        : 0);
                @endphp
                <a href="{{ route('petugas.dashboard') }}" class="{{ request()->routeIs('petugas.dashboard') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('petugas.dashboard') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"></rect>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"></rect>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"></rect>
                    </svg>
                    <span>Beranda</span>
                </a>

                <!-- Tugas Saya -->
                <a href="{{ route('petugas.tugas') }}" class="{{ request()->routeIs('petugas.tugas*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center justify-between font-semibold text-xs xl:text-sm">
                    <div class="flex items-center gap-3">
                        <svg class="w-4 h-4 {{ request()->routeIs('petugas.tugas*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>Tugas Saya</span>
                    </div>
                    <span class="{{ request()->routeIs('petugas.tugas*') ? 'bg-white/20 text-white' : 'neu-pill-tag text-[#142D21]' }} px-2 py-0.5 text-[10px] xl:text-[11px] font-bold rounded-full">{{ $sidebarTugasAktif }}</span>
                </a>

                <!-- Riwayat Pekerjaan -->
                <a href="{{ route('petugas.riwayat') }}" class="{{ request()->routeIs('petugas.riwayat') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('petugas.riwayat') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>Riwayat Pekerjaan</span>
                </a>

                <!-- Peta Lingkungan -->
                <a href="{{ route('petugas.peta.index') }}" class="{{ request()->routeIs('petugas.peta.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('petugas.peta.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                    </svg>
                    <span>Peta Lingkungan</span>
                </a>

                <!-- Pengumuman -->
                <a href="{{ route('petugas.pengumuman.index') }}" class="{{ request()->routeIs('petugas.pengumuman.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('petugas.pengumuman.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                    </svg>
                    <span>Pengumuman</span>
                </a>

                <!-- Profil Saya -->
                <a href="{{ route('petugas.profil.index') }}" class="{{ request()->routeIs('petugas.profil.*') ? 'clay-nav-active' : 'neu-nav-item' }} px-3.5 py-2 xl:px-4 xl:py-2.5 flex items-center gap-3 font-semibold text-xs xl:text-sm">
                    <svg class="w-4 h-4 {{ request()->routeIs('petugas.profil.*') ? '' : 'text-[#52665B]' }} shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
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
                        <h3 class="font-extrabold text-xs text-[#122A1E] leading-snug">Pusat Bantuan</h3>
                        <p class="text-[10px] text-[#4A6054] mt-0.5 leading-tight">Alur pelaporan dan penanganan.</p>
                        <a href="{{ route('petugas.tugas') }}" class="inline-flex items-center gap-1 text-[10px] font-bold text-[#1B4332] mt-1.5 hover:underline">
                            <span>Lihat daftar tugas</span>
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
         MAIN VIEWPORT (Identical padding: p-4 sm:p-5 lg:p-6 xl:p-8)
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

            @if (session('error'))
                <div data-flash-toast class="mb-4 sm:mb-5 p-3.5 sm:p-4 rounded-2xl bg-red-50 border border-red-200 text-red-900 shadow-sm flex items-center justify-between gap-3">
                    <span class="text-xs sm:text-sm font-bold">{{ session('error') }}</span>
                    <button type="button" onclick="this.closest('[data-flash-toast]').remove()" class="text-red-700 hover:text-red-900 font-bold text-xs px-2 py-1 rounded-lg hover:bg-black/5" aria-label="Tutup pemberitahuan">✕</button>
                </div>
            @endif

            <!-- ================= SHARED TOP HEADER BAR (Responsive Mobile + Desktop) ================= -->
            <section class="flex flex-wrap lg:flex-nowrap items-center justify-between gap-3 sm:gap-4 mb-5 xl:mb-6">
                <!-- Title & Breadcrumb & Territory Badge -->
                <div class="order-1 min-w-0 flex-1">
                    <span class="inline-flex items-center gap-1.5 text-[11px] sm:text-xs font-semibold text-[#667B70] tracking-wide max-w-full truncate">
                        <img src="{{ asset('images/tuntas-icon.png') }}" alt="" class="lg:hidden w-4 h-4 object-contain shrink-0" aria-hidden="true">
                        <span class="lg:hidden font-extrabold text-[#245640] truncate">TUNTAS • RW {{ $rwNomor ?? '05' }}</span>
                        <span class="hidden lg:inline">Petugas Lapangan • Lingkungan {{ $kelurahan ?? 'Sukamaju' }}</span>
                    </span>
                    <div class="flex items-center gap-2.5 mt-0.5">
                        <h2 class="text-[22px] sm:text-2xl 2xl:text-3xl font-black text-[#122A1E] tracking-tight leading-tight truncate">
                            @yield('header-title', 'Dashboard Petugas')
                        </h2>
                        <!-- RW Neumorphic Pill Badge (Desktop inline with title) -->
                        <div class="hidden lg:flex neu-pill-tag px-2.5 py-1 items-center gap-1.5 text-[11px] font-extrabold text-[#153425] shrink-0 whitespace-nowrap">
                            <span>RW {{ $rwNomor ?? '05' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Search Form (Full-width row 2 on mobile, inline on desktop) -->
                <x-header-search :action="trim($__env->yieldContent('search-action', route('petugas.dashboard')))"
                                 :placeholder="trim($__env->yieldContent('search-placeholder', 'Cari tugas atau lokasi...'))"
                                 :search="$search ?? ''" />

                <!-- Notification & Profile Actions (Top-right on both mobile & desktop) -->
                <div class="order-2 lg:order-3 flex items-center gap-2 sm:gap-3 shrink-0">
                    <x-notification-dropdown
                        :user="$user ?? Auth::user()"
                        :notifikasis="$notifikasis ?? []"
                        :unread-count="$unreadNotifikasiCount ?? 0"
                        empty-subtitle="Pembaruan tugas lapangan akan muncul di sini"
                        :footer-label="'RT ' . ($rtNomor ?? '02') . ' / RW ' . ($rwNomor ?? '05')" />

                    <!-- User Profile Dropdown Toggle -->
                    <div class="relative" id="profile-dropdown-container">
                        <button type="button" 
                                id="profile-toggle-btn"
                                onclick="toggleProfileDropdown(event)" 
                                class="clay-pill pl-1 pr-2.5 sm:pr-3 py-1 flex items-center gap-2 text-left group shrink-0 transition-transform active:scale-95"
                                aria-label="Menu Pengguna"
                                aria-expanded="false">
                            <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full overflow-hidden bg-[#D8F3DC] text-[#1B4332] font-black text-xs flex items-center justify-center shadow-inner border border-white/80 shrink-0">
                                @if (!empty($user?->foto_profil_url))
                                    <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama }}" class="w-full h-full object-cover">
                                @else
                                    {{ $initials ?? 'SA' }}
                                @endif
                            </div>
                            <div class="hidden sm:block leading-tight max-w-[115px] xl:max-w-[140px]">
                                <span class="block text-xs font-bold text-[#142D21] group-hover:text-[#245640] transition-colors truncate">
                                    {{ $user->nama ?? 'Petugas' }}
                                </span>
                                <span class="block text-[10px] text-[#697D71]">Petugas Lapangan</span>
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
                                <span class="block text-xs font-black text-[#142D21] truncate">{{ $user->nama ?? 'Petugas' }}</span>
                                <span class="block text-[11px] text-[#60776C] truncate mt-0.5">{{ $user->email ?? 'petugas@tuntas.id' }}</span>
                                <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[9px] font-bold bg-[#E8F1EC] text-[#1B4332]">
                                    Petugas • RW {{ $rwNomor ?? '05' }}
                                </span>
                            </div>
                            <div class="py-1.5 space-y-0.5">
                                <a href="{{ route('petugas.profil.index') }}" class="block px-2.5 py-2 text-xs font-bold {{ request()->routeIs('petugas.profil.*') ? 'bg-[#E8F1EC] text-[#1B4332]' : 'text-[#30483C] hover:bg-[#EAE5DC]' }} rounded-xl transition-colors">
                                    Pengaturan Profil
                                </a>
                                <a href="{{ route('petugas.tugas') }}" class="block px-2.5 py-2 text-xs font-bold {{ request()->routeIs('petugas.tugas') ? 'bg-[#E8F1EC] text-[#1B4332]' : 'text-[#30483C] hover:bg-[#EAE5DC]' }} rounded-xl transition-colors">
                                    Tugas Saya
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
            @yield('petugas-content')

        </div>

        <!-- ================= SHARED FOOTER ================= -->
        <footer class="mt-8 pt-4 border-t border-[#E3DDD1] flex flex-col sm:flex-row items-center justify-between text-[11px] text-[#697D71] gap-2">
            <span>Lingkungan Lebih Baik</span>
            <span>TUNTAS v1.0 • Petugas Lapangan • RW {{ $rwNomor ?? '05' }}</span>
        </footer>
    </main>

    <!-- =========================================================================
         MOBILE "LAINNYA" BOTTOM SHEET (Replaces drawer on < lg)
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
        <div class="clay-card-content rounded-[28px] p-4 sm:p-5 space-y-4 shadow-2xl border border-white/95">
            <!-- Handle & Header -->
            <div class="flex flex-col items-center">
                <span class="w-10 h-1 rounded-full bg-[#CFC8BB] mb-3" aria-hidden="true"></span>
                <div class="w-full flex items-center justify-between">
                    <div>
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Menu Tambahan</span>
                        <h3 class="text-sm font-black text-[#122A1E]">Ruang Petugas</h3>
                    </div>
                    <button type="button"
                            onclick="toggleMobileMoreSheet(false)"
                            class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]"
                            aria-label="Tutup menu lainnya">
                        ✕
                    </button>
                </div>
            </div>

            <!-- Compact Wilayah & Akun Card -->
            <div class="clay-territory-card p-3 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-9 h-9 rounded-full overflow-hidden bg-[#D8F3DC] text-[#1B4332] font-black text-xs flex items-center justify-center border border-white shrink-0">
                        @if (!empty($user?->foto_profil_url))
                            <img src="{{ $user->foto_profil_url }}" alt="{{ $user->nama }}" class="w-full h-full object-cover">
                        @else
                            {{ $initials ?? 'PL' }}
                        @endif
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-black text-[#142D21] truncate">{{ $user->nama ?? 'Petugas' }}</span>
                        <span class="block text-[11px] text-[#60776C] truncate">RW {{ $rwNomor ?? '05' }} • {{ $kelurahan ?? 'Sukamaju' }}</span>
                    </div>
                </div>
                <span class="neu-pill-tag px-2.5 py-1 text-[10px] font-extrabold text-[#1B4332] shrink-0">Petugas</span>
            </div>

            <!-- Secondary Menu Grid -->
            <div class="grid grid-cols-2 gap-2.5">
                <a href="{{ route('petugas.peta.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('petugas.peta.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
                    <div class="clay-icon-mint w-9 h-9 flex items-center justify-center text-[#1B4332] shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <span class="block text-xs font-extrabold text-[#122A1E] truncate">Peta Wilayah</span>
                        <span class="block text-[10px] text-[#60776C] truncate">Sebaran kasus</span>
                    </div>
                </a>

                <a href="{{ route('petugas.profil.index') }}"
                   class="clay-item-card p-3 flex items-center gap-2.5 {{ request()->routeIs('petugas.profil.*') ? 'ring-2 ring-[#2D6A4F]/40' : '' }}">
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
                    <button type="submit" class="clay-item-card w-full p-3 flex items-center justify-center gap-2.5 text-left">
                        <div class="w-9 h-9 rounded-[14px] bg-gradient-to-br from-[#FFF5F5] to-[#FEE2E2] border border-white/80 shadow-xs flex items-center justify-center text-[#B91C1C] shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-extrabold text-[#9E2A2B] truncate">Keluar</span>
                            <span class="block text-[10px] text-[#7F5A5A] truncate">Tutup sesi</span>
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
        $isMoreActive = request()->routeIs('petugas.peta.*') || request()->routeIs('petugas.profil.*');
    @endphp
    <nav aria-label="Navigasi Utama Mobile"
         class="lg:hidden fixed bottom-0 inset-x-0 z-[1080] neu-bottom-bar px-2 pt-2 pb-[max(0.55rem,env(safe-area-inset-bottom))] grid grid-cols-5 items-end text-[#52665B]">
        <!-- 1. Beranda -->
        <a href="{{ route('petugas.dashboard') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('petugas.dashboard') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('petugas.dashboard') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('petugas.dashboard') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.1">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Beranda</span>
        </a>

        <!-- 2. Riwayat -->
        <a href="{{ route('petugas.riwayat') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('petugas.riwayat') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('petugas.riwayat') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('petugas.riwayat') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Riwayat</span>
        </a>

        <!-- 3. Center Raised Action (Tugas Saya) -->
        <a href="{{ route('petugas.tugas') }}"
           class="flex flex-col items-center justify-end gap-1 pb-1 -mt-7 group"
           aria-label="Tugas Saya">
            <span class="clay-btn-fab w-14 h-14 rounded-full flex items-center justify-center text-white border-[3px] border-[#F8F6F1] {{ request()->routeIs('petugas.tugas*') ? 'ring-4 ring-[#2D6A4F]/35' : '' }} transition-transform active:scale-95">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                </svg>
            </span>
            <span class="text-[10px] leading-none {{ request()->routeIs('petugas.tugas*') ? 'font-black text-[#1B4332]' : 'font-extrabold text-[#1B4332]' }}">Tugas</span>
        </a>

        <!-- 4. Pengumuman -->
        <a href="{{ route('petugas.pengumuman.index') }}"
           class="flex flex-col items-center justify-end gap-1 py-1 rounded-xl transition-colors {{ request()->routeIs('petugas.pengumuman.*') ? 'text-[#1B4332] font-black' : 'hover:text-[#142D21]' }}">
            <span class="w-8 h-7 rounded-xl flex items-center justify-center {{ request()->routeIs('petugas.pengumuman.*') ? 'bg-[#D8F3DC] shadow-xs' : '' }}">
                <svg class="w-4.5 h-4.5 {{ request()->routeIs('petugas.pengumuman.*') ? 'text-[#1B4332]' : 'text-[#52665B]' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
            </span>
            <span class="text-[10px] leading-none">Pengumuman</span>
        </a>

        <!-- 5. Lainnya (More Sheet Trigger) -->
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

<!-- =========================================================================
     SHARED SCRIPTS (Interactivity, Notifications)
     ========================================================================= -->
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

    window.closeAllWargaDropdowns = function(exceptId) {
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

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const sheet = document.getElementById('mobile-more-sheet');
            if (sheet && !sheet.classList.contains('hidden')) {
                toggleMobileMoreSheet(false);
            }
            window.closeAllWargaDropdowns();
        }
    });

    window.addEventListener('resize', function() {
        document.querySelectorAll('[data-clay-dropdown]:not(.hidden)').forEach(function(menu) {
            window.clampDropdownToViewport(menu);
        });
    });

    function toggleNotificationDropdown(event) {
        if (event) {
            event.stopPropagation();
        }

        const notifMenu = document.getElementById('notification-dropdown-menu');
        const notifBtn = document.getElementById('notification-toggle-btn');
        if (!notifMenu) return;

        window.closeAllWargaDropdowns('notification-dropdown-menu');

        const isHidden = notifMenu.classList.contains('hidden');
        notifMenu.classList.toggle('hidden');
        if (notifBtn) {
            notifBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        }
        if (isHidden) {
            window.clampDropdownToViewport(notifMenu);
        } else {
            notifMenu.style.transform = '';
        }
    }

    function toggleProfileDropdown(event) {
        if (event) {
            event.stopPropagation();
        }

        const menu = document.getElementById('profile-dropdown-menu');
        const profileBtn = document.getElementById('profile-toggle-btn');
        if (!menu) return;

        window.closeAllWargaDropdowns('profile-dropdown-menu');

        const isHidden = menu.classList.contains('hidden');
        menu.classList.toggle('hidden');
        if (profileBtn) {
            profileBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        }
        if (isHidden) {
            window.clampDropdownToViewport(menu);
        } else {
            menu.style.transform = '';
        }
    }

    document.addEventListener('click', function(e) {
        const notifContainer = document.getElementById('notification-dropdown-container');
        const profileContainer = document.getElementById('profile-dropdown-container');
        const notifMenu = document.getElementById('notification-dropdown-menu');
        const profileMenu = document.getElementById('profile-dropdown-menu');

        if (profileMenu && !profileMenu.classList.contains('hidden') && (!profileContainer || !profileContainer.contains(e.target))) {
            window.closeAllWargaDropdowns();
            return;
        }

        if (notifMenu && !notifMenu.classList.contains('hidden') && (!notifContainer || !notifContainer.contains(e.target))) {
            window.closeAllWargaDropdowns();
        }
    });

    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', function() {
            const bottomBar = document.querySelector('nav.neu-bottom-bar');
            if (!bottomBar || window.innerWidth >= 1024) return;

            const isKeyboardOpen = (window.innerHeight - window.visualViewport.height) > 120;
            if (isKeyboardOpen) {
                bottomBar.style.transform = 'translateY(120%)';
                bottomBar.style.transition = 'transform 0.2s ease-in-out';
            } else {
                bottomBar.style.transform = 'translateY(0)';
            }
        });
    }
</script>
@endsection
