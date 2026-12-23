@extends('layouts.app')

@section('content')
<main class="min-h-[100dvh] lg:min-h-screen w-full flex items-center justify-center p-4 sm:p-5 lg:py-6 lg:px-8">
    <div class="w-full max-w-5xl grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-7 items-stretch">
        
        <!-- ================= LEFT PANEL: GREEN CLAY BANNER / MOBILE HERO ================= -->
        <section class="lg:col-span-6 clay-panel-green text-white p-6 sm:p-7 lg:p-7 flex flex-col justify-between relative overflow-hidden">
            
            <!-- Ambient Glow Overlay -->
            <div class="absolute -top-24 -left-24 w-72 h-72 rounded-full bg-emerald-500/15 blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-80 h-80 rounded-full bg-[#34D399]/10 blur-3xl pointer-events-none"></div>

            <!-- Top Header & Brand -->
            <div class="relative z-10 space-y-3 sm:space-y-4 shrink-0">
                <!-- Brand Badge -->
                <div class="flex items-center gap-3">
                    <div class="clay-badge-leaf w-10 h-10 sm:w-11 sm:h-11 p-1.5 flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/tuntas-icon.png') }}" alt="Logo TUNTAS" class="w-full h-full object-contain">
                    </div>
                    <div>
                        <span class="block font-extrabold text-lg sm:text-xl tracking-tight text-white leading-tight">TUNTAS</span>
                        <span class="block text-[11px] font-medium text-[#A7C8B4] tracking-wide">Lingkungan Lebih Baik</span>
                    </div>
                </div>

                <!-- Main Slogan & Subtitle -->
                <div class="space-y-1.5 sm:space-y-2 pt-0.5">
                    <h1 class="text-[24px] sm:text-3xl lg:text-[30px] font-extrabold tracking-tight text-white leading-[1.16]">
                        Lingkungan lebih baik,<br>
                        <span class="text-[#88D4A8]">kita tuntaskan bersama.</span>
                    </h1>
                    <p class="text-xs sm:text-sm text-[#D0E4D8] leading-relaxed max-w-sm font-normal">
                        Satu ruang untuk warga, pengurus, dan petugas. Dari laporan pertama sampai masalah benar-benar tertangani.
                    </p>
                </div>
            </div>

            <!-- Middle/Bottom Graphic: 3D Claymorphic Neighborhood Map Illustration -->
            <div class="relative z-10 my-5 lg:mt-5 lg:mb-0">
                <div class="w-full aspect-[16/9] max-h-[26dvh] lg:aspect-auto lg:max-h-none lg:h-48 relative clay-sunken-frame overflow-hidden">
                    <img 
                        src="{{ asset('images/tuntas-map-illustration.jpg') }}" 
                        alt="Ilustrasi peta pelaporan lingkungan TUNTAS" 
                        class="w-full h-full object-cover object-center opacity-95"
                    />
                </div>
            </div>

            <!-- Mobile Only: Bottom CTA Button to trigger Slide-Up Login Sheet -->
            <div class="lg:hidden shrink-0">
                <button
                    type="button"
                    onclick="openLoginDrawer()"
                    class="clay-btn-mobile w-full py-3.5 px-6 font-extrabold text-[#153828] text-sm sm:text-base flex items-center justify-center gap-2.5 shadow-lg active:scale-[0.99] transition-transform cursor-pointer"
                >
                    <span>Masuk ke TUNTAS</span>
                    <svg class="w-5 h-5 text-[#245640]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </button>
            </div>

        </section>

        <!-- ================= MOBILE BACKDROP OVERLAY ================= -->
        <div 
            id="drawerBackdrop" 
            onclick="closeLoginDrawer()" 
            class="lg:hidden fixed inset-0 bg-black/60 backdrop-blur-xs z-40 transition-opacity duration-300 opacity-0 pointer-events-none"
            aria-hidden="true"
        ></div>

        <!-- ================= RIGHT PANEL: CLAYMORPHIC LOGIN CARD / MOBILE BOTTOM SHEET ================= -->
        <section 
            id="loginDrawer"
            class="fixed inset-0 z-50 overflow-y-auto overscroll-contain pointer-events-none lg:pointer-events-auto lg:static lg:z-auto lg:overflow-visible lg:col-span-6 lg:flex lg:flex-col lg:justify-center"
        >
            <div 
                class="min-h-full lg:min-h-0 flex flex-col justify-end lg:block"
                onclick="if (event.target === this && window.innerWidth < 1024) closeLoginDrawer()"
            >
                <div id="drawerCard" class="clay-card clay-drawer-sheet p-5 sm:p-6 lg:p-7 relative w-full transition-transform duration-300 ease-out transform translate-y-full lg:translate-y-0">
                
                <!-- Mobile Handle Bar & Close Button -->
                <div class="lg:hidden relative flex items-center justify-center pt-0.5 pb-2.5 -mt-0.5" id="drawerHeader">
                    <div class="w-12 h-1.5 bg-[#CFC8BA] rounded-full"></div>
                    <button 
                        type="button" 
                        onclick="closeLoginDrawer()" 
                        class="absolute right-0 top-0 w-8 h-8 rounded-full clay-pill flex items-center justify-center text-[#55695F] hover:text-[#183B2C] text-xs font-bold shrink-0"
                        aria-label="Tutup form login"
                    >
                        ✕
                    </button>
                </div>

                <!-- Section Subtitle & Header -->
                <div class="mb-3 sm:mb-5 lg:mb-4">
                    <span class="inline-block text-[10px] sm:text-[11px] font-bold tracking-widest text-[#2D6A4F] uppercase mb-0.5 sm:mb-1">
                        AKSES AKUN
                    </span>
                    <h2 class="text-xl sm:text-2xl lg:text-[28px] font-extrabold text-[#122A1E] tracking-tight">
                        Masuk ke TUNTAS
                    </h2>
                    <p class="text-xs sm:text-sm text-[#54685E] mt-0.5 sm:mt-1 leading-normal">
                        Gunakan akun Anda untuk membuka ruang kerja sesuai peran.
                    </p>
                </div>

                <!-- Alert Messages -->
                @if (session('status'))
                    <div class="mb-3 sm:mb-4 p-2.5 sm:p-3 rounded-2xl bg-[#E8F5E9] text-[#1B4332] text-xs font-medium border border-[#C8E6C9] flex items-center gap-2.5 shadow-sm">
                        <svg class="w-4 h-4 shrink-0 text-[#2E7D32]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                            <polyline points="22 4 12 14.01 9 11.01"/>
                        </svg>
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                @if ($errors->has('login_failed') || $errors->has('email') || $errors->has('password'))
                    <div class="mb-3 sm:mb-4 p-2.5 sm:p-3 rounded-2xl bg-[#FDE8E8] text-[#9B1C1C] text-xs font-medium border border-[#F8B4B4] flex items-start gap-2.5 shadow-sm" role="alert">
                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-[#E02424]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="12" cy="12" r="10"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        <div>
                            @if ($errors->has('login_failed'))
                                <span>{{ $errors->first('login_failed') }}</span>
                            @else
                                <ul class="space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>
                @endif

                <!-- Login Form -->
                <form action="{{ route('login.store') }}" method="POST" class="space-y-2.5 sm:space-y-4 lg:space-y-3.5" novalidate>
                    @csrf

                    <!-- Email Field -->
                    <div class="space-y-1">
                        <label for="email" class="block text-xs sm:text-sm font-semibold text-[#1F372B]">
                            Alamat email
                        </label>
                        <div class="relative">
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="nama@domain.id"
                                required
                                autocomplete="email"
                                class="clay-input w-full px-4 py-3.5 lg:py-2.5 text-base lg:text-sm text-[#122A1E] placeholder:text-[#8D9B93] focus:ring-0"
                            />
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between">
                            <label for="password" class="block text-xs sm:text-sm font-semibold text-[#1F372B]">
                                Kata sandi
                            </label>
                        </div>
                        <div class="relative">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                required
                                autocomplete="current-password"
                                class="clay-input w-full pl-4 pr-28 py-3.5 lg:py-2.5 text-base lg:text-sm text-[#122A1E] placeholder:text-[#8D9B93] focus:ring-0"
                            />
                            <!-- Toggle Show/Hide Password -->
                            <button
                                type="button"
                                id="togglePasswordBtn"
                                onclick="togglePasswordVisibility()"
                                class="clay-btn-toggle absolute right-3 top-1/2 -translate-y-1/2 text-xs font-bold text-[#245640] px-3 py-1.5 lg:py-1"
                            >
                                Tampilkan
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me Option -->
                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                            <input 
                                type="checkbox" 
                                name="remember" 
                                id="remember" 
                                {{ old('remember') ? 'checked' : '' }}
                                class="w-4 h-4 rounded border-[#C4C0B6] text-[#245640] focus:ring-[#245640]/30 accent-[#245640]"
                            >
                            <span class="text-xs text-[#52645B] font-medium">Ingat saya di perangkat ini</span>
                        </label>
                    </div>

                    <!-- Submit Button -->
                    <div class="pt-1">
                        <button
                            type="submit"
                            class="clay-btn-green w-full py-3.5 sm:py-4 lg:py-3 px-6 font-bold text-white text-base lg:text-sm flex items-center justify-center gap-2 cursor-pointer shadow-md"
                        >
                            <span>Masuk</span>
                            <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="5" y1="12" x2="19" y2="12"></line>
                                <polyline points="12 5 19 12 12 19"></polyline>
                            </svg>
                        </button>
                    </div>
                </form>

                <!-- Divider / Info Box -->
                <div class="mt-3.5 pt-3 sm:mt-5 sm:pt-4 lg:mt-4 lg:pt-3.5 border-t border-[#DFDBD0] flex items-start gap-2.5 text-xs text-[#52645B]">
                    <div class="clay-pill w-6 h-6 sm:w-7 sm:h-7 rounded-lg flex items-center justify-center shrink-0 text-[#2D6A4F] mt-0.5">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect width="18" height="18" x="3" y="3" rx="2"/>
                            <path d="M3 9h18"/>
                            <path d="M9 21V9"/>
                        </svg>
                    </div>
                    <div class="space-y-0.5">
                        <p class="font-bold text-[#1F372B]">Belum memiliki akses?</p>
                        <p class="leading-relaxed text-[11px] sm:text-xs">Hubungi pengurus RT atau RW untuk informasi akun Anda.</p>
                    </div>
                </div>

            </div>
            </div>
        </section>

    </div>
</main>

<script>
    function togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePasswordBtn');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleBtn.textContent = 'Sembunyikan';
        } else {
            passwordInput.type = 'password';
            toggleBtn.textContent = 'Tampilkan';
        }
    }

    function openLoginDrawer() {
        const drawer = document.getElementById('loginDrawer');
        const drawerCard = document.getElementById('drawerCard');
        const backdrop = document.getElementById('drawerBackdrop');
        if (!drawer || !drawerCard || !backdrop) return;

        drawer.classList.remove('pointer-events-none');
        drawer.classList.add('pointer-events-auto');
        drawerCard.classList.remove('translate-y-full');
        drawerCard.classList.add('translate-y-0');
        backdrop.classList.remove('opacity-0', 'pointer-events-none');
        backdrop.classList.add('opacity-100', 'pointer-events-auto');

        // Prevent body scroll when drawer is open on mobile
        document.body.style.overflow = 'hidden';

        // Hanya auto-focus pada desktop agar keyboard ponsel tidak langsung menutupi kartu
        if (window.innerWidth >= 1024) {
            setTimeout(() => {
                const emailInput = document.getElementById('email');
                if (emailInput) emailInput.focus();
            }, 320);
        }
    }

    function closeLoginDrawer() {
        const drawer = document.getElementById('loginDrawer');
        const drawerCard = document.getElementById('drawerCard');
        const backdrop = document.getElementById('drawerBackdrop');
        if (!drawer || !drawerCard || !backdrop) return;

        // Blur any focused input to collapse virtual keyboard
        if (document.activeElement && (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'BUTTON')) {
            document.activeElement.blur();
        }

        drawer.classList.add('pointer-events-none');
        drawer.classList.remove('pointer-events-auto');
        drawerCard.classList.add('translate-y-full');
        drawerCard.classList.remove('translate-y-0');

        backdrop.classList.add('opacity-0', 'pointer-events-none');
        backdrop.classList.remove('opacity-100', 'pointer-events-auto');

        document.body.style.overflow = '';
    }

    // Touch Swipe down to dismiss gesture on mobile
    (function initTouchGesture() {
        const drawerHeader = document.getElementById('drawerHeader');
        if (!drawerHeader) return;

        let startY = 0;
        let currentY = 0;

        drawerHeader.addEventListener('touchstart', (e) => {
            startY = e.touches[0].clientY;
        }, { passive: true });

        drawerHeader.addEventListener('touchmove', (e) => {
            currentY = e.touches[0].clientY;
        }, { passive: true });

        drawerHeader.addEventListener('touchend', () => {
            if (currentY - startY > 60) {
                closeLoginDrawer();
            }
            startY = 0;
            currentY = 0;
        });
    })();

    // Auto-open drawer on mobile if there are errors or old input
    @if ($errors->any() || old('email'))
        if (window.innerWidth < 1024) {
            document.addEventListener('DOMContentLoaded', () => {
                openLoginDrawer();
            });
        }
    @endif
</script>
@endsection
