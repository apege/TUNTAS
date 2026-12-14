@extends('layouts.admin-rt')

@section('header-title', 'Pengaturan RT')
@section('search-action', route('admin-rt.laporan.index'))
@section('search-placeholder', 'Cari laporan atau lokasi...')

@section('admin-rt-content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6 items-start">

    <!-- Left Column (8 cols): Profil Administrator, Informasi Wilayah & Keamanan -->
    <div class="lg:col-span-8 space-y-5">
        <form id="profil-rt-form" action="{{ route('admin-rt.profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <!-- Card 1: Profil Administrator -->
            <section class="clay-card-content p-5 sm:p-6 space-y-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                            Akun Pengelola
                        </span>
                        <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                            Profil Administrator
                        </h3>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-[#E8F1EC] text-[#1B4332] text-[11px] font-extrabold shrink-0">
                        <span>Admin RT {{ $rtNomor }}</span>
                    </span>
                </div>

                <!-- Avatar & Name Summary -->
                <div class="flex items-center gap-4 pb-4 border-b border-[#E3DDD1]">
                    <div class="relative shrink-0">
                        <button type="button"
                                id="btn-avatar-preview-trigger"
                                class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-[#DCEFE4] text-[#1B4332] font-black text-base flex items-center justify-center shadow-inner border border-white overflow-hidden cursor-pointer hover:scale-[1.03] transition-transform"
                                aria-label="Ubah foto profil"
                                title="Ubah foto profil">
                            <img id="preview-foto-img"
                                 src="{{ $user->foto_profil_url ?? '' }}"
                                 alt="{{ $user->nama }}"
                                 class="w-full h-full object-cover {{ $user->foto_profil_url ? '' : 'hidden' }}">
                            <span id="preview-initials" class="{{ $user->foto_profil_url ? 'hidden' : '' }}">
                                {{ $initials }}
                            </span>
                        </button>

                        <button type="button"
                                id="btn-open-foto-modal"
                                class="clay-btn-green absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-full text-white border-2 border-[#FAF6F0] flex items-center justify-center shadow-md hover:scale-105 active:scale-95 transition-transform cursor-pointer"
                                aria-label="Edit foto profil"
                                title="Edit foto profil">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z" />
                            </svg>
                        </button>

                        <input type="file"
                               id="input-foto-profil"
                               name="foto_profil"
                               accept="image/jpeg,image/png,image/webp"
                               class="sr-only">
                        <input type="hidden" name="hapus_foto_profil" id="input-hapus-foto" value="0">
                    </div>

                    <div class="min-w-0">
                        <h4 class="text-sm sm:text-base font-black text-[#122A1E] truncate">{{ $user->nama }}</h4>
                        <p class="text-xs text-[#60776C] truncate">Administrator lingkungan RT {{ $rtNomor }}</p>
                        @error('foto_profil')
                            <p class="text-[11px] font-bold text-[#B91C1C] mt-1">{{ $message }}</p>
                        @enderror
                        <p id="foto-error-inline" class="hidden text-[11px] font-bold text-[#B91C1C] mt-1"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Nama lengkap</label>
                        <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" required
                               class="w-full neu-search-input px-4 py-2.5 text-xs font-semibold text-[#122A1E] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Nomor telepon</label>
                        <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}" placeholder="08xxxxxxxxxx"
                               class="w-full neu-search-input px-4 py-2.5 text-xs font-semibold text-[#122A1E] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Email akun</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                           class="w-full neu-search-input px-4 py-2.5 text-xs font-semibold text-[#122A1E] focus:outline-none">
                </div>
            </section>

            <!-- Card 2: Informasi Wilayah -->
            <section class="clay-card-content p-5 sm:p-6 space-y-4">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Identitas Lingkungan
                    </span>
                    <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                        Informasi Wilayah
                    </h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">RT</label>
                        <input type="text" value="RT {{ $rtNomor }}" readonly
                               class="w-full neu-search-input px-4 py-2.5 text-xs font-bold text-[#60776C] cursor-not-allowed focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">RW</label>
                        <input type="text" value="RW {{ $rwNomor }}" readonly
                               class="w-full neu-search-input px-4 py-2.5 text-xs font-bold text-[#60776C] cursor-not-allowed focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Alamat sekretariat</label>
                    <textarea name="alamat" rows="2" placeholder="Alamat pos/sekretariat RT..."
                              class="w-full clay-sunken-note px-4 py-3 text-xs font-semibold text-[#122A1E] focus:outline-none">{{ old('alamat', $user->alamat) }}</textarea>
                </div>

                <input type="hidden" name="notifikasi_aktif" id="notifikasi_aktif_input" value="{{ old('notifikasi_aktif', $user->notifikasi_aktif) ? '1' : '0' }}">

                <div class="flex justify-end pt-1">
                    <button type="submit" class="clay-btn-green px-5 py-2.5 text-xs font-bold text-white shadow-sm">
                        Simpan Perubahan
                    </button>
                </div>
            </section>
        </form>

        <!-- Card 3: Ubah Kata Sandi -->
        <section class="clay-card-content p-5 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-[#E3DDD1]">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    Keamanan Akun
                </span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                    Ubah Kata Sandi
                </h3>
            </div>

            <form action="{{ route('admin-rt.profil.password') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                @if ($errors->passwordUpdate->any())
                    <div class="p-3 rounded-2xl bg-red-50 border border-red-200 text-xs font-bold text-red-800">
                        {{ $errors->passwordUpdate->first() }}
                    </div>
                @endif

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Kata sandi saat ini</label>
                    <input type="password" name="current_password" required
                           class="w-full neu-search-input px-4 py-2.5 text-xs text-[#122A1E] focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Kata sandi baru</label>
                        <input type="password" name="password" required
                               class="w-full neu-search-input px-4 py-2.5 text-xs text-[#122A1E] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Konfirmasi kata sandi baru</label>
                        <input type="password" name="password_confirmation" required
                               class="w-full neu-search-input px-4 py-2.5 text-xs text-[#122A1E] focus:outline-none">
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="clay-pill px-5 py-2.5 text-xs font-bold text-[#153425] hover:text-[#245640] cursor-pointer">
                        Perbarui Kata Sandi
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- Right Column (4 cols): Preferensi Notifikasi & Info -->
    <div class="lg:col-span-4 space-y-5">
        <section class="clay-card-content p-5 sm:p-6 space-y-4">
            <div class="pb-3 border-b border-[#E3DDD1]">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    Preferensi
                </span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                    Notifikasi
                </h3>
            </div>

            <form action="{{ route('admin-rt.profil.notifikasi') }}" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <label class="clay-item-card p-3.5 flex items-center justify-between gap-3 cursor-pointer">
                    <div>
                        <span class="block text-xs font-extrabold text-[#122A1E]">Notifikasi Aktif</span>
                        <span class="block text-[11px] text-[#60776C] mt-0.5">Tampilkan tanda pemberitahuan laporan &amp; kasus di header.</span>
                    </div>
                    <div class="relative inline-flex items-center shrink-0">
                        <input type="checkbox"
                               name="notifikasi_aktif"
                               value="1"
                               {{ $user->notifikasi_aktif ? 'checked' : '' }}
                               onchange="this.form.submit()"
                               class="sr-only peer">
                        <div class="w-11 h-6 rounded-full bg-[#D8D2C5] shadow-inner peer-checked:bg-[#1B4332] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow-md after:transition-transform peer-checked:after:translate-x-5"></div>
                    </div>
                </label>
            </form>
        </section>

        <!-- Ringkasan Statistik RT -->
        <section class="clay-card-content p-5 space-y-3">
            <div class="grid grid-cols-2 gap-3">
                <div class="clay-item-card p-3 text-center">
                    <span class="block text-xl font-black text-[#122A1E]">{{ $totalLaporanWilayah ?? 0 }}</span>
                    <span class="text-[11px] text-[#60776C]">Laporan RT</span>
                </div>
                <div class="clay-item-card p-3 text-center">
                    <span class="block text-xl font-black text-[#15803D]">{{ $kasusSelesai ?? 0 }}</span>
                    <span class="text-[11px] text-[#60776C]">Kasus Selesai</span>
                </div>
            </div>
        </section>

        <!-- Info Note -->
        <section class="clay-sunken-note p-4 space-y-1">
            <h4 class="text-xs font-extrabold text-[#1B4332]">Sinkronisasi akun</h4>
            <p class="text-[11px] text-[#52685C] leading-relaxed">
                Perubahan profil, alamat sekretariat, dan preferensi notifikasi disimpan langsung ke database akun Admin RT Anda.
            </p>
        </section>
    </div>
</div>

<x-foto-profil-modal :has-foto="(bool) $user->foto_profil_url" />
@endsection
