@extends('layouts.admin-rt')

@section('header-title', 'Pengaturan RT')
@section('search-action', route('admin-rt.laporan.index'))
@section('search-placeholder', 'Cari laporan atau lokasi...')

@section('admin-rt-content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 sm:gap-6 items-start">

    <!-- Left Column (1/3): Ringkasan Akun & Preferensi Notifikasi -->
    <div class="space-y-5">
        <section class="clay-card-content p-5 sm:p-6 space-y-5">
            <div class="flex flex-col items-center text-center space-y-3">
                <form id="admin-rt-foto-form" action="{{ route('admin-rt.profil.foto') }}" method="POST" enctype="multipart/form-data" class="relative">
                    @csrf
                    @method('PUT')
                    <button type="button"
                            id="btn-avatar-preview-trigger"
                            class="w-20 h-20 rounded-full bg-[#D8F3DC] text-[#1B4332] font-black text-2xl flex items-center justify-center shadow-inner border-2 border-white overflow-hidden cursor-pointer hover:scale-[1.03] transition-transform"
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
                            class="clay-btn-green absolute -bottom-1 -right-1 w-8 h-8 rounded-full text-white border-2 border-[#FAF6F0] flex items-center justify-center shadow-md hover:scale-105 active:scale-95 transition-transform cursor-pointer"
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
                </form>

                @error('foto_profil')
                    <p class="text-[11px] font-bold text-[#B91C1C]">{{ $message }}</p>
                @enderror
                <p id="foto-error-inline" class="hidden text-[11px] font-bold text-[#B91C1C]"></p>

                <div>
                    <h3 class="text-base font-black text-[#122A1E]">{{ $user->nama }}</h3>
                    <p class="text-xs text-[#60776C]">{{ $user->email }}</p>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-extrabold bg-[#E8F1EC] text-[#1B4332] mt-2">
                        Administrator RT {{ $rtNomor }} • RW {{ $rwNomor }}
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-4 border-t border-[#E3DDD1]">
                <div class="clay-item-card p-3 text-center">
                    <span class="block text-xl font-black text-[#122A1E]">{{ $totalLaporanRt ?? $totalLaporan ?? 0 }}</span>
                    <span class="text-[11px] text-[#60776C]">Laporan RT</span>
                </div>
                <div class="clay-item-card p-3 text-center">
                    <span class="block text-xl font-black text-[#15803D]">{{ $kasusSelesai ?? 0 }}</span>
                    <span class="text-[11px] text-[#60776C]">Kasus Selesai</span>
                </div>
            </div>
        </section>

        <!-- Preferensi Notifikasi -->
        <section class="clay-card-content p-5 sm:p-6 space-y-4">
            <h3 class="text-base font-black text-[#122A1E] pb-3 border-b border-[#E3DDD1]">Preferensi Notifikasi</h3>
            <form action="{{ route('admin-rt.profil.notifikasi') }}" method="POST" class="space-y-3">
                @csrf
                @method('PUT')
                <label class="flex items-center justify-between gap-3 clay-item-card p-3.5 cursor-pointer">
                    <div>
                        <span class="block text-xs font-extrabold text-[#122A1E]">Notifikasi Aktif</span>
                        <span class="block text-[11px] text-[#60776C]">Tampilkan tanda pemberitahuan laporan &amp; kasus di header.</span>
                    </div>
                    <input type="checkbox"
                           name="notifikasi_aktif"
                           value="1"
                           {{ $user->notifikasi_aktif ? 'checked' : '' }}
                           onchange="this.form.submit()"
                           class="sr-only peer">
                    <span class="w-11 h-6 rounded-full bg-[#D8D0C2] peer-checked:bg-[#1B4332] relative transition-colors shrink-0 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow after:transition-transform peer-checked:after:translate-x-5"></span>
                </label>
            </form>
        </section>
    </div>

    <!-- Right Column (2/3): Edit Profil & Ganti Kata Sandi -->
    <div class="lg:col-span-2 space-y-5">
        <section class="clay-card-content p-5 sm:p-6">
            <h3 class="text-base font-black text-[#122A1E] pb-3 border-b border-[#E3DDD1] mb-4">Informasi Akun &amp; Wilayah</h3>
            <form id="profil-rt-form" action="{{ route('admin-rt.profil.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">Nama Lengkap</label>
                        <input type="text" name="nama" value="{{ old('nama', $user->nama) }}" required
                               class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">Email</label>
                        <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                               class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">Nomor Telepon</label>
                        <input type="text" name="telepon" value="{{ old('telepon', $user->telepon) }}" placeholder="08xxxxxxxxxx"
                               class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">RT</label>
                        <input type="text" value="RT {{ $rtNomor }}" disabled
                               class="w-full neu-search-input px-3.5 py-2.5 text-xs font-bold text-[#60776C] rounded-xl opacity-80">
                    </div>
                    <div>
                        <label class="block text-xs font-extrabold text-[#142D21] mb-1">RW</label>
                        <input type="text" value="RW {{ $rwNomor }}" disabled
                               class="w-full neu-search-input px-3.5 py-2.5 text-xs font-bold text-[#60776C] rounded-xl opacity-80">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Alamat Sekretariat</label>
                    <textarea name="alamat" rows="2" placeholder="Masukkan alamat lengkap sekretariat RT..."
                              class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl focus:outline-none">{{ old('alamat', $user->alamat) }}</textarea>
                </div>

                <button type="submit" class="sr-only" tabindex="-1">Simpan Perubahan</button>
            </form>
        </section>

        <x-password-update-card :action="route('admin-rt.profil.password')" form-id="password-rt-form" />
    </div>

</div>

<x-foto-profil-modal :has-foto="(bool) $user->foto_profil_url" auto-submit-form-id="admin-rt-foto-form" />
<x-unsaved-changes-guard :forms="[
    [
        'id' => 'profil-rt-form',
        'title' => 'Perubahan Informasi Akun Belum Disimpan',
        'barTitle' => 'Informasi akun & wilayah telah diubah',
        'barSubtitle' => 'Simpan agar data akun & alamat sekretariat terbaru tersimpan.',
        'modalMessage' => 'Anda mengubah data informasi akun & wilayah RT. Simpan perubahan sebelum meninggalkan halaman atau batalkan?',
        'saveLabel' => 'Simpan Perubahan',
        'discardLabel' => 'Batalkan Perubahan',
    ],
    [
        'id' => 'password-rt-form',
        'title' => 'Pembaruan Kata Sandi Belum Disimpan',
        'barTitle' => 'Form ubah kata sandi belum disimpan',
        'barSubtitle' => 'Klik Perbarui Kata Sandi untuk mengganti sandi atau batalkan.',
        'modalMessage' => 'Anda sedang mengisi form pembaruan kata sandi. Perbarui kata sandi sekarang atau batalkan sebelum meninggalkan halaman?',
        'saveLabel' => 'Perbarui Kata Sandi',
        'discardLabel' => 'Batalkan Sandi',
    ],
]" />
@endsection
