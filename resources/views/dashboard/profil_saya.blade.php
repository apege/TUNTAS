@extends('layouts.warga')

@section('title', 'Profil Saya — TUNTAS')
@section('header-title', 'Profil Saya')
@section('search-action', route('warga.laporan.index'))

@section('warga-content')
@php
    $joinedLabel = $user->created_at
        ? $user->created_at->locale('id')->isoFormat('MMMM Y')
        : 'Baru bergabung';
    $isNotifChecked = (bool) old('notifikasi_aktif', $user->notifikasi_aktif);
@endphp

<div class="space-y-5">

    <!-- ================= TOP BAR: SUBTITLE + ACCOUNT STATUS ================= -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs sm:text-sm text-[#4E6457] leading-relaxed">
            Sesuaikan informasi profil, detail kontak, kata sandi, dan preferensi pemberitahuan akun Anda.
        </p>

        <div class="clay-pill px-3.5 py-1.5 inline-flex items-center gap-2 text-[11px] font-bold text-[#1B4332] shrink-0 self-start sm:self-auto">
            <span class="w-2 h-2 rounded-full {{ $user->aktif ? 'bg-[#16A34A]' : 'bg-[#DC2626]' }}"></span>
            <span>{{ $user->aktif ? 'Akun Aktif' : 'Nonaktif' }}</span>
            <span class="text-[#9AB0A3]">•</span>
            <span class="text-[#52645B]">Sejak {{ $joinedLabel }}</span>
        </div>
    </section>

    <!-- ================= PROFILE & NOTIFICATION FORM GRID ================= -->
    <form id="profil-form" action="{{ route('warga.profil.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

            <!-- LEFT COLUMN: PROFIL & KONTAK -->
            <section class="xl:col-span-8 clay-card-content p-5 sm:p-6">
                <!-- Card Header -->
                <div class="pb-4 border-b border-[#E3DDD1] mb-5">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        INFORMASI AKUN
                    </span>
                    <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                        Profil &amp; Kontak
                    </h3>
                </div>

                <!-- Live Profile Preview & Avatar Edit Strip -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 mb-5 border-b border-[#E3DDD1]/80">
                    <div class="flex items-center gap-4 min-w-0">
                        <div class="relative shrink-0">
                            <button
                                type="button"
                                id="btn-avatar-preview-trigger"
                                class="clay-icon-mint w-16 h-16 sm:w-[70px] sm:h-[70px] rounded-2xl overflow-hidden flex items-center justify-center text-[#1B4332] border border-white/85 cursor-pointer hover:scale-[1.03] transition-transform"
                                aria-label="Ubah foto profil"
                                title="Ubah foto profil"
                            >
                                <img
                                    id="preview-foto-img"
                                    src="{{ $user->foto_profil_url ?? '' }}"
                                    alt="{{ $user->nama }}"
                                    class="w-full h-full object-cover {{ $user->foto_profil_url ? '' : 'hidden' }}"
                                >
                                <span id="preview-initials" class="text-lg font-black text-[#1B4332] {{ $user->foto_profil_url ? 'hidden' : '' }}">
                                    {{ $initials }}
                                </span>
                            </button>

                            <button
                                type="button"
                                id="btn-open-foto-modal"
                                class="clay-btn-green absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-full text-white border-2 border-[#FAF6F0] flex items-center justify-center shadow-md hover:scale-105 active:scale-95 transition-transform cursor-pointer"
                                aria-label="Edit foto profil"
                                title="Edit foto profil"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                                </svg>
                            </button>

                            <input
                                type="file"
                                id="input-foto-profil"
                                name="foto_profil"
                                accept="image/jpeg,image/png,image/webp"
                                class="sr-only"
                            >
                            <input type="hidden" name="hapus_foto_profil" id="input-hapus-foto" value="0">
                        </div>

                        <div class="min-w-0">
                            <h4 id="preview-nama" class="text-base font-black text-[#122A1E] truncate">
                                {{ old('nama', $user->nama) }}
                            </h4>
                            <p class="text-xs text-[#52645B] mt-0.5 truncate">
                                Warga RT {{ $rtNomor }} / RW {{ $rwNomor }} • Kelurahan {{ $kelurahan }}
                            </p>
                            @error('foto_profil')
                                <p class="text-[11px] font-bold text-[#B91C1C] mt-1">{{ $message }}</p>
                            @enderror
                            <p id="foto-error-inline" class="hidden text-[11px] font-bold text-[#B91C1C] mt-1"></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0 self-start sm:self-center">
                        <span class="neu-pill-tag px-3 py-1 text-[11px] font-extrabold text-[#153425]">
                            {{ $totalLaporanSaya }} Laporan
                        </span>
                        <span class="neu-pill-tag px-3 py-1 text-[11px] font-extrabold text-[#166534]">
                            {{ $laporanSelesaiCount }} Selesai
                        </span>
                    </div>
                </div>

                <!-- Form Inputs -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Nama Lengkap -->
                    <div>
                        <label for="input-nama" class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                            Nama lengkap <span class="text-[#B91C1C]">*</span>
                        </label>
                        <input
                            type="text"
                            id="input-nama"
                            name="nama"
                            value="{{ old('nama', $user->nama) }}"
                            required
                            maxlength="150"
                            placeholder="Masukkan nama lengkap Anda"
                            class="clay-input w-full px-4 py-3 text-sm font-medium text-[#122A1E] placeholder-[#7C8E83]"
                        >
                        @error('nama')
                            <p class="text-[11px] font-bold text-[#B91C1C] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Nomor Telepon -->
                    <div>
                        <label for="input-telepon" class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                            Nomor telepon <span class="text-[#63796E] font-semibold">(opsional)</span>
                        </label>
                        <input
                            type="tel"
                            id="input-telepon"
                            name="telepon"
                            value="{{ old('telepon', $user->telepon) }}"
                            maxlength="20"
                            placeholder="Contoh: 081234567890"
                            class="clay-input w-full px-4 py-3 text-sm font-medium text-[#122A1E] placeholder-[#7C8E83]"
                        >
                        @error('telepon')
                            <p class="text-[11px] font-bold text-[#B91C1C] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email Akun -->
                    <div>
                        <label for="input-email" class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                            Email akun <span class="text-[#B91C1C]">*</span>
                        </label>
                        <input
                            type="email"
                            id="input-email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            maxlength="150"
                            placeholder="nama@email.com"
                            class="clay-input w-full px-4 py-3 text-sm font-medium text-[#122A1E] placeholder-[#7C8E83]"
                        >
                        @error('email')
                            <p class="text-[11px] font-bold text-[#B91C1C] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Wilayah / Penugasan (Read-Only) -->
                    <div>
                        <span class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                            Wilayah domisili
                        </span>
                        <div class="clay-sunken-note px-4 py-3 flex items-center justify-between gap-2 text-sm font-bold text-[#30483C]">
                            <span class="truncate">Warga RT {{ $rtNomor }} / RW {{ $rwNomor }} ({{ $kelurahan }})</span>
                            <svg class="w-4 h-4 text-[#63796E] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </div>
                        <p class="text-[10px] text-[#63796E] mt-1">
                            Diatur sesuai pencatatan wilayah pengurus RT/RW.
                        </p>
                    </div>

                    <!-- Alamat Lengkap -->
                    <div class="md:col-span-2">
                        <label for="input-alamat" class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                            Alamat lengkap <span class="text-[#63796E] font-semibold">(opsional)</span>
                        </label>
                        <textarea
                            id="input-alamat"
                            name="alamat"
                            rows="3"
                            maxlength="500"
                            placeholder="Contoh: Jl. Mawar Blok B-3 No. 12, RT {{ $rtNomor }} / RW {{ $rwNomor }}"
                            class="clay-input w-full px-4 py-3 text-sm font-medium text-[#122A1E] placeholder-[#7C8E83] resize-none"
                        >{{ old('alamat', $user->alamat) }}</textarea>
                        @error('alamat')
                            <p class="text-[11px] font-bold text-[#B91C1C] mt-1.5">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Card Action Footer -->
                <div class="mt-6 pt-4 border-t border-[#E3DDD1] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p id="profil-dirty-status" class="text-xs font-semibold text-[#52645B]">
                        Data profil Anda sudah tersimpan.
                    </p>

                    <div class="flex items-center gap-2.5 self-end sm:self-auto">
                        <button
                            type="button"
                            id="btn-reset-profil"
                            class="clay-btn-cancel px-4 py-2.5 text-xs font-bold cursor-pointer"
                        >
                            Batalkan
                        </button>
                        <button
                            type="submit"
                            class="clay-btn-green px-5 py-2.5 text-xs font-bold text-white inline-flex items-center gap-2 cursor-pointer"
                        >
                            <span>Simpan Perubahan</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                        </button>
                    </div>
                </div>
            </section>

            <!-- RIGHT COLUMN: PREFERENSI & SYNC INFO -->
            <div class="xl:col-span-4 space-y-5">
                <!-- Preferensi Pemberitahuan -->
                <section class="clay-card-content p-5 sm:p-6">
                    <div class="pb-3.5 border-b border-[#E3DDD1] mb-4">
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                            PREFERENSI
                        </span>
                        <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                            Pemberitahuan
                        </h3>
                    </div>

                    <input type="hidden" name="notifikasi_aktif" value="0">

                    <label for="input-notifikasi-aktif" class="flex items-start justify-between gap-4 cursor-pointer select-none">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="text-xs sm:text-sm font-extrabold text-[#122A1E]">
                                    Notifikasi aktivitas
                                </span>
                                <span id="notifikasi-status-badge" class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $isNotifChecked ? 'bg-[#D8F3DC] text-[#1B4332]' : 'bg-[#EAE4D8] text-[#52645B]' }}">
                                    {{ $isNotifChecked ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </div>
                            <p class="text-[11px] sm:text-xs text-[#52645B] mt-1 leading-relaxed">
                                Tampilkan ringkasan pembaruan status laporan dan pengumuman RT/RW di lonceng notifikasi header.
                            </p>
                        </div>

                        <div class="relative inline-flex items-center shrink-0 mt-0.5">
                            <input
                                type="checkbox"
                                id="input-notifikasi-aktif"
                                name="notifikasi_aktif"
                                value="1"
                                {{ $isNotifChecked ? 'checked' : '' }}
                                class="sr-only peer"
                            >
                            <div class="w-12 h-7 rounded-full bg-[#D8D1C4] shadow-inner transition-colors duration-200 peer-checked:bg-[#1B4332] peer-focus-visible:ring-2 peer-focus-visible:ring-[#2D6A4F]/40 after:content-[''] after:absolute after:top-1 after:left-1 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow-md after:transition-transform after:duration-200 peer-checked:after:translate-x-5"></div>
                        </div>
                    </label>
                </section>

                <!-- Sinkronisasi Akun -->
                <section class="clay-helper-card p-5 space-y-2.5">
                    <div class="flex items-center gap-3">
                        <div class="clay-icon-mint w-10 h-10 flex items-center justify-center text-[#1B4332] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <h4 class="text-sm font-black text-[#122A1E]">Tersimpan di Akun TUNTAS</h4>
                    </div>
                    <p class="text-[11px] sm:text-xs text-[#4E6457] leading-relaxed">
                        Setiap pembaruan kontak dan preferensi disimpan permanen ke basis data akun Anda agar pengurus RT/RW dapat menghubungi Anda saat tindak lanjut laporan.
                    </p>
                </section>
            </div>

        </div>
    </form>

    <!-- ================= SECURITY (PASSWORD) & QUICK SHORTCUTS ================= -->
    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">

        <!-- LEFT: UBAH KATA SANDI -->
        <section class="xl:col-span-8 clay-card-content p-5 sm:p-6">
            <div class="pb-4 border-b border-[#E3DDD1] mb-5">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    KEAMANAN AKUN
                </span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                    Ubah Kata Sandi
                </h3>
            </div>

            <form action="{{ route('warga.profil.password') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <!-- Kata sandi saat ini -->
                <div>
                    <label for="input-current-password" class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                        Kata sandi saat ini <span class="text-[#B91C1C]">*</span>
                    </label>
                    <div class="relative">
                        <input
                            type="password"
                            id="input-current-password"
                            name="current_password"
                            required
                            autocomplete="current-password"
                            placeholder="Masukkan kata sandi saat ini"
                            class="clay-input w-full pl-4 pr-12 py-3 text-sm font-medium text-[#122A1E] placeholder-[#7C8E83]"
                        >
                        <button
                            type="button"
                            data-toggle-password="input-current-password"
                            class="clay-btn-toggle absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-[#52645B] hover:text-[#122A1E] cursor-pointer"
                            aria-label="Tampilkan kata sandi saat ini"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                        </button>
                    </div>
                    @if ($errors->passwordUpdate->has('current_password'))
                        <p class="text-[11px] font-bold text-[#B91C1C] mt-1.5">{{ $errors->passwordUpdate->first('current_password') }}</p>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Kata sandi baru -->
                    <div>
                        <label for="input-new-password" class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                            Kata sandi baru <span class="text-[#B91C1C]">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="password"
                                id="input-new-password"
                                name="password"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Minimal 8 karakter"
                                class="clay-input w-full pl-4 pr-12 py-3 text-sm font-medium text-[#122A1E] placeholder-[#7C8E83]"
                            >
                            <button
                                type="button"
                                data-toggle-password="input-new-password"
                                class="clay-btn-toggle absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-[#52645B] hover:text-[#122A1E] cursor-pointer"
                                aria-label="Tampilkan kata sandi baru"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>
                        @if ($errors->passwordUpdate->has('password'))
                            <p class="text-[11px] font-bold text-[#B91C1C] mt-1.5">{{ $errors->passwordUpdate->first('password') }}</p>
                        @endif
                    </div>

                    <!-- Konfirmasi kata sandi baru -->
                    <div>
                        <label for="input-password-confirmation" class="block text-xs font-extrabold text-[#142D21] mb-1.5">
                            Konfirmasi kata sandi baru <span class="text-[#B91C1C]">*</span>
                        </label>
                        <div class="relative">
                            <input
                                type="password"
                                id="input-password-confirmation"
                                name="password_confirmation"
                                required
                                minlength="8"
                                autocomplete="new-password"
                                placeholder="Ulangi kata sandi baru"
                                class="clay-input w-full pl-4 pr-12 py-3 text-sm font-medium text-[#122A1E] placeholder-[#7C8E83]"
                            >
                            <button
                                type="button"
                                data-toggle-password="input-password-confirmation"
                                class="clay-btn-toggle absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center text-[#52645B] hover:text-[#122A1E] cursor-pointer"
                                aria-label="Tampilkan konfirmasi kata sandi"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-[#E3DDD1] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <p class="text-[11px] sm:text-xs text-[#60776C]">
                        Gunakan minimal 8 karakter dengan kombinasi huruf dan angka.
                    </p>
                    <button
                        type="submit"
                        class="clay-btn-green px-5 py-2.5 text-xs font-bold text-white inline-flex items-center justify-center gap-2 shrink-0 cursor-pointer"
                    >
                        <span>Perbarui Kata Sandi</span>
                    </button>
                </div>
            </form>
        </section>

        <!-- RIGHT: AKSES CEPAT & SESI -->
        <section class="xl:col-span-4 clay-card-content p-5 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-[#E3DDD1]">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    AKSES CEPAT
                </span>
                <h3 class="text-base font-black text-[#122A1E] mt-0.5">
                    Navigasi &amp; Sesi
                </h3>
            </div>

            <div class="space-y-2.5">
                <a href="{{ route('warga.laporan.index') }}" class="clay-item-card p-3.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="clay-icon-mint w-9 h-9 flex items-center justify-center text-[#1B4332] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-extrabold text-[#122A1E]">Laporan Saya</span>
                            <span class="block text-[11px] text-[#60776C]">{{ $totalLaporanSaya }} riwayat pengaduan</span>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-[#2D6A4F]">→</span>
                </a>

                <a href="{{ route('warga.pengumuman.index') }}" class="clay-item-card p-3.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="clay-icon-amber w-9 h-9 flex items-center justify-center text-[#B45309] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <span class="block text-xs font-extrabold text-[#122A1E]">Pengumuman Warga</span>
                            <span class="block text-[11px] text-[#60776C]">Info resmi RT {{ $rtNomor }} &amp; RW {{ $rwNomor }}</span>
                        </div>
                    </div>
                    <span class="text-xs font-bold text-[#2D6A4F]">→</span>
                </a>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="pt-2 border-t border-[#E3DDD1]">
                @csrf
                <button type="submit" class="clay-pill w-full px-4 py-2.5 text-xs font-bold text-[#9E2A2B] inline-flex items-center justify-center gap-2 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                    <span>Keluar dari Akun</span>
                </button>
            </form>
        </section>

    </div>
</div>

<!-- =========================================================================
     MODAL POPUP: UBAH FOTO PROFIL (DRAG & DROP PENYIMPANAN / AMBIL KAMERA)
     ========================================================================= -->
<div id="foto-profil-modal"
     class="fixed inset-0 z-[1200] hidden items-center justify-center p-3 sm:p-6 bg-[#122A1E]/45 backdrop-blur-xs"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-foto-title">
    <div class="clay-card-content w-full max-w-md overflow-hidden flex flex-col">

        <!-- Header -->
        <div class="p-5 pb-4 border-b border-[#E3DDD1] flex items-start justify-between gap-3">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    FOTO PROFIL
                </span>
                <h3 id="modal-foto-title" class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                    Ubah Foto Profil
                </h3>
            </div>

            <button type="button"
                    data-close-foto-modal
                    class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B] hover:text-[#122A1E] shrink-0 cursor-pointer"
                    aria-label="Tutup popup foto profil">
                ✕
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 space-y-4">
            <!-- Segmented Mode Switcher -->
            <div class="clay-sunken-note p-1 grid grid-cols-2 gap-1 rounded-2xl">
                <button type="button"
                        id="tab-foto-storage"
                        class="px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer clay-nav-active shadow-xs inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <span>Penyimpanan</span>
                </button>
                <button type="button"
                        id="tab-foto-camera"
                        class="px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer text-[#44594D] hover:text-[#122A1E] inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Ambil Kamera</span>
                </button>
            </div>

            <!-- Panel 1: Penyimpanan (Drag & Drop) -->
            <div id="panel-foto-storage" class="space-y-3">
                <div id="foto-dropzone"
                     tabindex="0"
                     role="button"
                     aria-label="Seret dan lepas foto di sini atau klik untuk memilih file"
                     class="clay-upload-dropzone p-7 flex flex-col items-center justify-center text-center cursor-pointer transition-all">
                    <div class="clay-pill w-12 h-12 flex items-center justify-center text-[#1B4332] mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <p class="text-xs sm:text-sm font-extrabold text-[#122A1E]">
                        Seret &amp; lepas foto ke sini
                    </p>
                    <p class="text-[11px] text-[#52645B] mt-1">
                        atau <span class="font-bold text-[#1B4332] underline underline-offset-2">klik untuk pilih dari perangkat</span>
                    </p>
                    <span class="mt-3 px-2.5 py-0.5 rounded-full bg-white/70 border border-[#DFDAD0] text-[10px] font-semibold text-[#60776C]">
                        JPG, PNG, atau WebP • Maksimal 2 MB
                    </span>
                </div>
            </div>

            <!-- Panel 2: Ambil Kamera -->
            <div id="panel-foto-camera" class="hidden space-y-3">
                <div class="relative rounded-2xl overflow-hidden bg-[#122A1E] aspect-[4/3] border-2 border-white shadow-inner flex items-center justify-center">
                    <video id="camera-video" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1] hidden"></video>
                    <canvas id="camera-canvas" class="hidden"></canvas>

                    <div id="camera-placeholder" class="px-5 text-center text-[#D8F3DC] space-y-2">
                        <div class="w-11 h-11 mx-auto rounded-2xl bg-white/10 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <p id="camera-status-text" class="text-xs font-semibold leading-relaxed">
                            Mengaktifkan kamera perangkat...
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2">
                    <button type="button"
                            id="btn-switch-camera"
                            class="clay-pill px-3.5 py-2 text-xs font-bold text-[#1B4332] inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Balik Kamera</span>
                    </button>

                    <button type="button"
                            id="btn-capture-camera"
                            class="clay-btn-green px-5 py-2 text-xs font-bold text-white inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v2m0 16v2m10-10h-2M4 12H2" />
                        </svg>
                        <span>Ambil Foto</span>
                    </button>
                </div>

                <input type="file" id="input-camera-fallback" accept="image/jpeg,image/png,image/webp" capture="user" class="sr-only">
                <div id="camera-fallback-wrap" class="hidden text-center">
                    <label for="input-camera-fallback" class="clay-pill px-4 py-2 text-xs font-bold text-[#1B4332] inline-flex items-center gap-1.5 cursor-pointer">
                        <span>Buka Kamera Bawaan Perangkat</span>
                    </label>
                </div>
            </div>

            <p id="foto-modal-error" class="hidden text-[11px] font-bold text-[#B91C1C] text-center"></p>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 border-t border-[#E3DDD1] flex items-center justify-between gap-3">
            <button type="button"
                    id="btn-hapus-foto"
                    class="{{ $user->foto_profil_url ? '' : 'hidden' }} px-3 py-1.5 rounded-full text-xs font-bold text-[#9E2A2B] hover:bg-red-50 transition-colors cursor-pointer">
                Hapus Foto
            </button>
            <button type="button"
                    data-close-foto-modal
                    class="clay-btn-cancel ml-auto px-4 py-2 text-xs font-bold cursor-pointer">
                Batal
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('profil-form');
    const namaInput = document.getElementById('input-nama');
    const emailInput = document.getElementById('input-email');
    const teleponInput = document.getElementById('input-telepon');
    const alamatInput = document.getElementById('input-alamat');
    const notifToggle = document.getElementById('input-notifikasi-aktif');
    const notifBadge = document.getElementById('notifikasi-status-badge');
    const previewNama = document.getElementById('preview-nama');
    const previewInitials = document.getElementById('preview-initials');
    const previewFotoImg = document.getElementById('preview-foto-img');
    const fotoInput = document.getElementById('input-foto-profil');
    const hapusFotoInput = document.getElementById('input-hapus-foto');
    const hapusFotoBtn = document.getElementById('btn-hapus-foto');
    const fotoInlineError = document.getElementById('foto-error-inline');
    const fotoModalError = document.getElementById('foto-modal-error');
    const dirtyStatus = document.getElementById('profil-dirty-status');
    const resetBtn = document.getElementById('btn-reset-profil');

    // Modal & camera elements
    const fotoModal = document.getElementById('foto-profil-modal');
    const openModalBtn = document.getElementById('btn-open-foto-modal');
    const avatarTriggerBtn = document.getElementById('btn-avatar-preview-trigger');
    const tabStorage = document.getElementById('tab-foto-storage');
    const tabCamera = document.getElementById('tab-foto-camera');
    const panelStorage = document.getElementById('panel-foto-storage');
    const panelCamera = document.getElementById('panel-foto-camera');
    const dropzone = document.getElementById('foto-dropzone');
    const cameraVideo = document.getElementById('camera-video');
    const cameraCanvas = document.getElementById('camera-canvas');
    const cameraPlaceholder = document.getElementById('camera-placeholder');
    const cameraStatusText = document.getElementById('camera-status-text');
    const switchCameraBtn = document.getElementById('btn-switch-camera');
    const captureCameraBtn = document.getElementById('btn-capture-camera');
    const cameraFallbackWrap = document.getElementById('camera-fallback-wrap');
    const cameraFallbackInput = document.getElementById('input-camera-fallback');

    let cameraStream = null;
    let currentFacingMode = 'user';
    let tempObjectUrl = null;

    const showFotoError = (message) => {
        if (fotoModalError) {
            fotoModalError.textContent = message;
            fotoModalError.classList.toggle('hidden', !message);
        }
        if (fotoInlineError) {
            fotoInlineError.textContent = message;
            fotoInlineError.classList.toggle('hidden', !message);
        }
    };

    const stopCameraStream = () => {
        if (cameraStream) {
            cameraStream.getTracks().forEach((track) => track.stop());
            cameraStream = null;
        }
        if (cameraVideo) {
            cameraVideo.srcObject = null;
            cameraVideo.classList.add('hidden');
        }
        if (cameraPlaceholder) {
            cameraPlaceholder.classList.remove('hidden');
        }
    };

    const startCameraStream = async () => {
        stopCameraStream();
        if (cameraFallbackWrap) cameraFallbackWrap.classList.add('hidden');
        if (captureCameraBtn) captureCameraBtn.disabled = true;
        if (cameraStatusText) cameraStatusText.textContent = 'Mengaktifkan kamera perangkat...';

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            if (cameraStatusText) cameraStatusText.textContent = 'Browser ini tidak mendukung akses kamera langsung.';
            if (cameraFallbackWrap) cameraFallbackWrap.classList.remove('hidden');
            return;
        }

        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: currentFacingMode },
                audio: false,
            });
            if (cameraVideo) {
                cameraVideo.srcObject = cameraStream;
                cameraVideo.classList.toggle('scale-x-[-1]', currentFacingMode === 'user');
                cameraVideo.classList.remove('hidden');
            }
            if (cameraPlaceholder) cameraPlaceholder.classList.add('hidden');
            if (captureCameraBtn) captureCameraBtn.disabled = false;
        } catch (_) {
            if (cameraStatusText) cameraStatusText.textContent = 'Izin kamera ditolak atau kamera tidak ditemukan.';
            if (cameraFallbackWrap) cameraFallbackWrap.classList.remove('hidden');
        }
    };

    const switchFotoTab = (mode) => {
        showFotoError('');
        const isCamera = mode === 'camera';
        if (panelStorage) panelStorage.classList.toggle('hidden', isCamera);
        if (panelCamera) panelCamera.classList.toggle('hidden', !isCamera);

        if (tabStorage && tabCamera) {
            tabStorage.className = 'px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5 ' + (isCamera ? 'text-[#44594D] hover:text-[#122A1E]' : 'clay-nav-active shadow-xs');
            tabCamera.className = 'px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5 ' + (isCamera ? 'clay-nav-active shadow-xs' : 'text-[#44594D] hover:text-[#122A1E]');
        }

        if (isCamera) {
            startCameraStream();
        } else {
            stopCameraStream();
        }
    };

    const closeFotoModal = () => {
        stopCameraStream();
        if (fotoModal) {
            fotoModal.classList.add('hidden');
            fotoModal.classList.remove('flex');
        }
        document.body.classList.remove('overflow-hidden');
        if (fotoModalError) {
            fotoModalError.textContent = '';
            fotoModalError.classList.add('hidden');
        }
    };

    const openFotoModal = () => {
        if (!fotoModal) return;
        switchFotoTab('storage');
        fotoModal.classList.remove('hidden');
        fotoModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    };

    if (form && namaInput && emailInput && teleponInput && alamatInput && notifToggle) {
        const initialFotoUrl = previewFotoImg ? previewFotoImg.getAttribute('src') : '';
        const initialSnapshot = {
            nama: namaInput.value,
            email: emailInput.value,
            telepon: teleponInput.value,
            alamat: alamatInput.value,
            notif: notifToggle.checked,
            hasFoto: Boolean(initialFotoUrl),
        };

        const computeInitials = (fullName) => {
            const parts = String(fullName || '').trim().split(/\s+/).filter(Boolean);
            if (parts.length >= 2) {
                return (parts[0][0] + parts[1][0]).toUpperCase();
            }
            if (parts.length === 1) {
                return parts[0].slice(0, 2).toUpperCase();
            }
            return 'WG';
        };

        const setAvatarPreview = (srcUrl) => {
            if (!previewFotoImg || !previewInitials) return;
            if (srcUrl) {
                previewFotoImg.src = srcUrl;
                previewFotoImg.classList.remove('hidden');
                previewInitials.classList.add('hidden');
                if (hapusFotoBtn) hapusFotoBtn.classList.remove('hidden');
            } else {
                previewFotoImg.removeAttribute('src');
                previewFotoImg.classList.add('hidden');
                previewInitials.classList.remove('hidden');
                if (hapusFotoBtn) hapusFotoBtn.classList.add('hidden');
            }
        };

        const refreshUiState = () => {
            if (previewNama) {
                previewNama.textContent = namaInput.value.trim() || initialSnapshot.nama;
            }
            if (previewInitials) {
                previewInitials.textContent = computeInitials(namaInput.value);
            }

            if (notifBadge) {
                notifBadge.textContent = notifToggle.checked ? 'Aktif' : 'Nonaktif';
                notifBadge.className = 'px-2 py-0.5 rounded-full text-[10px] font-extrabold ' + (
                    notifToggle.checked
                        ? 'bg-[#D8F3DC] text-[#1B4332]'
                        : 'bg-[#EAE4D8] text-[#52645B]'
                );
            }

            const hasNewPhoto = Boolean(fotoInput && fotoInput.files && fotoInput.files.length > 0);
            const willDeletePhoto = Boolean(hapusFotoInput && hapusFotoInput.value === '1' && initialSnapshot.hasFoto);
            const isDirty =
                namaInput.value !== initialSnapshot.nama ||
                emailInput.value !== initialSnapshot.email ||
                teleponInput.value !== initialSnapshot.telepon ||
                alamatInput.value !== initialSnapshot.alamat ||
                notifToggle.checked !== initialSnapshot.notif ||
                hasNewPhoto ||
                willDeletePhoto;

            if (dirtyStatus) {
                dirtyStatus.textContent = isDirty
                    ? 'Ada perubahan yang belum disimpan. Klik Simpan Perubahan.'
                    : 'Data profil Anda sudah tersimpan.';
                dirtyStatus.className = isDirty
                    ? 'text-xs font-bold text-[#9A3412]'
                    : 'text-xs font-semibold text-[#52645B]';
            }
        };

        const applySelectedFile = (file) => {
            showFotoError('');
            if (!file) {
                return false;
            }

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const allowedExts = ['.jpg', '.jpeg', '.png', '.webp'];
            const fileNameLower = String(file.name || '').toLowerCase();
            const hasValidExt = allowedExts.some((ext) => fileNameLower.endsWith(ext));

            if (!allowedTypes.includes(file.type) || !hasValidExt) {
                showFotoError('Format foto harus JPG, PNG, atau WebP.');
                return false;
            }
            if (file.size > 2 * 1024 * 1024) {
                showFotoError('Ukuran foto maksimal 2 MB.');
                return false;
            }

            if (fotoInput) {
                try {
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    fotoInput.files = dt.files;
                } catch (_) {
                    // Fallback if DataTransfer is restricted
                }
            }

            if (tempObjectUrl) URL.revokeObjectURL(tempObjectUrl);
            tempObjectUrl = URL.createObjectURL(file);
            if (hapusFotoInput) hapusFotoInput.value = '0';
            setAvatarPreview(tempObjectUrl);
            refreshUiState();
            closeFotoModal();
            return true;
        };

        if (openModalBtn) openModalBtn.addEventListener('click', openFotoModal);
        if (avatarTriggerBtn) avatarTriggerBtn.addEventListener('click', openFotoModal);
        if (tabStorage) tabStorage.addEventListener('click', () => switchFotoTab('storage'));
        if (tabCamera) tabCamera.addEventListener('click', () => switchFotoTab('camera'));

        if (fotoInput) {
            fotoInput.addEventListener('change', () => {
                const file = fotoInput.files && fotoInput.files[0];
                if (!file) return;
                const ok = applySelectedFile(file);
                if (!ok) fotoInput.value = '';
            });
        }

        if (cameraFallbackInput) {
            cameraFallbackInput.addEventListener('change', () => {
                const file = cameraFallbackInput.files && cameraFallbackInput.files[0];
                if (!file) return;
                applySelectedFile(file);
                cameraFallbackInput.value = '';
            });
        }

        if (dropzone) {
            dropzone.addEventListener('click', () => {
                if (fotoInput) fotoInput.click();
            });
            dropzone.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    if (fotoInput) fotoInput.click();
                }
            });

            ['dragenter', 'dragover'].forEach((evtName) => {
                dropzone.addEventListener(evtName, (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    dropzone.classList.add('border-[#2D6A4F]', 'bg-[#E6F3EB]/70');
                });
            });
            ['dragleave', 'drop'].forEach((evtName) => {
                dropzone.addEventListener(evtName, (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    dropzone.classList.remove('border-[#2D6A4F]', 'bg-[#E6F3EB]/70');
                });
            });
            dropzone.addEventListener('drop', (event) => {
                const files = event.dataTransfer && event.dataTransfer.files;
                if (files && files.length > 0) {
                    applySelectedFile(files[0]);
                }
            });
        }

        if (switchCameraBtn) {
            switchCameraBtn.addEventListener('click', () => {
                currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
                startCameraStream();
            });
        }

        if (captureCameraBtn) {
            captureCameraBtn.addEventListener('click', () => {
                if (!cameraVideo || !cameraCanvas || !cameraStream) return;
                const vw = cameraVideo.videoWidth || 640;
                const vh = cameraVideo.videoHeight || 480;
                cameraCanvas.width = vw;
                cameraCanvas.height = vh;
                const ctx = cameraCanvas.getContext('2d');
                if (!ctx) return;

                if (currentFacingMode === 'user') {
                    ctx.translate(vw, 0);
                    ctx.scale(-1, 1);
                }
                ctx.drawImage(cameraVideo, 0, 0, vw, vh);

                cameraCanvas.toBlob((blob) => {
                    if (!blob) {
                        showFotoError('Gagal menangkap gambar dari kamera.');
                        return;
                    }
                    const capturedFile = new File([blob], 'foto-profil-kamera.jpg', { type: 'image/jpeg' });
                    applySelectedFile(capturedFile);
                }, 'image/jpeg', 0.9);
            });
        }

        if (hapusFotoBtn) {
            hapusFotoBtn.addEventListener('click', () => {
                if (fotoInput) fotoInput.value = '';
                if (tempObjectUrl) {
                    URL.revokeObjectURL(tempObjectUrl);
                    tempObjectUrl = null;
                }
                if (hapusFotoInput) hapusFotoInput.value = '1';
                setAvatarPreview('');
                refreshUiState();
                closeFotoModal();
            });
        }

        [namaInput, emailInput, teleponInput, alamatInput].forEach((field) => {
            field.addEventListener('input', refreshUiState);
        });
        notifToggle.addEventListener('change', refreshUiState);

        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                namaInput.value = initialSnapshot.nama;
                emailInput.value = initialSnapshot.email;
                teleponInput.value = initialSnapshot.telepon;
                alamatInput.value = initialSnapshot.alamat;
                notifToggle.checked = initialSnapshot.notif;
                if (fotoInput) fotoInput.value = '';
                if (hapusFotoInput) hapusFotoInput.value = '0';
                showFotoError('');
                setAvatarPreview(initialFotoUrl);
                refreshUiState();
            });
        }
    }

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-close-foto-modal]') || event.target === fotoModal) {
            closeFotoModal();
            return;
        }

        const toggleBtn = event.target.closest('[data-toggle-password]');
        if (!toggleBtn) {
            return;
        }

        const targetId = toggleBtn.getAttribute('data-toggle-password');
        const inputEl = targetId ? document.getElementById(targetId) : null;
        if (!inputEl) {
            return;
        }

        inputEl.type = inputEl.type === 'password' ? 'text' : 'password';
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && fotoModal && !fotoModal.classList.contains('hidden')) {
            closeFotoModal();
        }
    });
});
</script>
@endpush
