@extends('layouts.admin-rw')

@section('header-title', 'Direktori RT')
@section('search-action', route('admin-rw.direktori.index'))
@section('search-placeholder', 'Cari nomor RT atau nama pengurus...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Header Section -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs sm:text-sm text-[#4E6457]">
            Kenali pengurus dan pantau kondisi penanganan di setiap RT.
        </p>

        <div class="flex flex-wrap items-center gap-2.5">
            <span class="clay-pill px-3.5 py-2 text-xs font-extrabold text-[#142D21]">
                {{ $rtDirectory->count() }} Rukun Tetangga
            </span>
            <button type="button"
                    onclick="document.getElementById('tambah-wilayah-rt-modal').classList.remove('hidden')"
                    class="clay-btn-green px-4 py-2 text-xs font-bold text-white shadow-xs cursor-pointer">
                + Tambah RT
            </button>
            @if ($search !== '')
                <a href="{{ route('admin-rw.direktori.index') }}" class="text-xs font-bold text-[#245640] hover:underline">
                    Reset pencarian
                </a>
            @endif
        </div>
    </section>

    @if (session('success'))
        <div class="clay-card-content p-3.5 bg-[#D8F3DC]/80 text-[#1B4332] text-xs font-bold">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="clay-card-content p-3.5 bg-[#FEE2E2]/90 text-[#991B1B] text-xs font-bold space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Grid Kartu RT -->
    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        @forelse ($rtDirectory as $rt)
            <article class="clay-card-content p-5 flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <!-- Top Row: Badge Nomor RT & Status + Aksi Edit/Hapus -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="clay-icon-mint w-11 h-11 text-[#1B4332] flex items-center justify-center font-black text-sm shrink-0">
                            {{ $rt['nomor'] }}
                        </div>
                        <div class="flex items-center gap-1.5">
                            @if ($rt['terhubung'])
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-[#D8F3DC] text-[#1B4332] text-[11px] font-extrabold">
                                    Terhubung
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-[#FEF3C7] text-[#B45309] text-[11px] font-extrabold">
                                    Belum terdaftar
                                </span>
                            @endif

                            <button type="button"
                                    onclick="openEditRtModal('{{ $rt['nomor'] }}', '{{ route('admin-rw.direktori.update-wilayah-rt', $rt['id']) }}', @js($rt['ketua_nama'] ?? ''), @js($rt['ketua_email'] ?? ''), @js($rt['ketua_telepon'] ?? ''), {{ $rt['terhubung'] ? 'true' : 'false' }})"
                                    class="clay-pill w-7 h-7 flex items-center justify-center text-[#1B4332] hover:text-[#122A1E] cursor-pointer"
                                    title="Edit RT &amp; Pengurus"
                                    aria-label="Edit RT {{ $rt['nomor'] }}">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                </svg>
                            </button>

                            <form action="{{ route('admin-rw.direktori.destroy-wilayah-rt', $rt['id']) }}" method="POST" class="inline m-0"
                                  onsubmit="return confirm('Hapus wilayah RT {{ $rt['nomor'] }}?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="clay-pill w-7 h-7 flex items-center justify-center text-[#991B1B] hover:text-[#7F1D1D] cursor-pointer"
                                        title="Hapus wilayah RT"
                                        aria-label="Hapus RT {{ $rt['nomor'] }}">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Judul & Kelurahan -->
                    <div>
                        <h3 class="text-base font-extrabold text-[#122A1E]">Rukun Tetangga {{ $rt['nomor'] }}</h3>
                        <p class="text-xs text-[#6A7F73] mt-0.5 flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Kelurahan {{ $kelurahan ?? 'Sukamaju' }}</span>
                        </p>
                    </div>

                    <!-- Info Pengurus / Ketua RT -->
                    <div class="clay-item-card p-3 flex items-center gap-3">
                        @if ($rt['terhubung'])
                            <div class="w-9 h-9 rounded-full overflow-hidden bg-[#D8F3DC] border border-white text-[#1B4332] flex items-center justify-center font-black text-xs shrink-0">
                                @if (!empty($rt['ketua_foto_url']))
                                    <img src="{{ $rt['ketua_foto_url'] }}" alt="{{ $rt['ketua_nama'] }}" class="w-full h-full object-cover">
                                @else
                                    {{ $rt['ketua_initials'] }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-extrabold text-[#122A1E] truncate">{{ $rt['ketua_nama'] }}</p>
                                <p class="text-[11px] text-[#6A7F73]">Ketua RT {{ $rt['nomor'] }}</p>
                            </div>
                        @else
                            <div class="w-9 h-9 rounded-xl bg-[#E8F1EC] text-[#52665B] flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-[#4E6457] truncate">Pengurus belum terdaftar</p>
                                <p class="text-[11px] text-[#6A7F73]">Ketua RT {{ $rt['nomor'] }}</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Statistik RT -->
                <div class="grid grid-cols-2 gap-3 pt-3 border-t border-[#E6E0D4]">
                    <div>
                        <span class="block text-xl font-black text-[#122A1E]">{{ $rt['total_laporan'] }}</span>
                        <span class="text-[11px] font-semibold text-[#6A7F73]">Laporan</span>
                    </div>
                    <div class="border-l border-[#E6E0D4] pl-3">
                        <span class="block text-xl font-black text-[#122A1E]">{{ $rt['kasus_aktif'] }}</span>
                        <span class="text-[11px] font-semibold text-[#6A7F73]">Kasus aktif</span>
                    </div>
                </div>

                @if (! $rt['terhubung'])
                    <button type="button"
                            onclick="openDaftarRtModal('{{ $rt['id'] }}', '{{ $rt['nomor'] }}')"
                            class="clay-btn-green w-full py-2 text-xs font-bold text-white shadow-xs">
                        + Daftarkan Ketua RT {{ $rt['nomor'] }}
                    </button>
                @endif
            </article>
        @empty
            <div class="col-span-full clay-card-content p-10 text-center">
                <p class="text-sm font-bold text-[#142D21]">Tidak ada RT yang sesuai.</p>
                <p class="text-xs text-[#6A7F73] mt-1">Coba ubah kata kunci pencarian Anda.</p>
            </div>
        @endforelse
    </section>

</div>

<!-- Modal Tambah Wilayah RT -->
<div id="tambah-wilayah-rt-modal" class="hidden fixed inset-0 z-[1200] bg-black/35 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-sm p-6 space-y-4 relative">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-black text-[#122A1E]">Tambah Wilayah RT</h3>
            <button type="button"
                    onclick="document.getElementById('tambah-wilayah-rt-modal').classList.add('hidden')"
                    class="text-sm font-bold text-[#6A7F73] hover:text-[#122A1E] cursor-pointer">✕</button>
        </div>

        <form action="{{ route('admin-rw.direktori.store-wilayah-rt') }}" method="POST" class="space-y-3.5">
            @csrf
            <p class="text-xs text-[#4E6457]">
                Tambahkan wilayah RT baru di bawah <strong>RW {{ $rwNomor ?? '05' }}</strong> • Kelurahan {{ $kelurahan ?? 'Sukamaju' }}.
            </p>
            <div>
                <label for="tambah-rt-nomor" class="block text-xs font-bold text-[#142D21] mb-1">Nomor RT *</label>
                <input type="text"
                       id="tambah-rt-nomor"
                       name="nomor"
                       required
                       inputmode="numeric"
                       pattern="[0-9]{1,3}"
                       maxlength="3"
                       value="{{ old('nomor') }}"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs font-bold rounded-xl focus:outline-none"
                       placeholder="Contoh: 07">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        onclick="document.getElementById('tambah-wilayah-rt-modal').classList.add('hidden')"
                        class="clay-pill px-4 py-2 text-xs font-bold text-[#4E6457] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">
                    Simpan RT
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Wilayah RT & Pengurus -->
<div id="edit-wilayah-rt-modal" class="hidden fixed inset-0 z-[1200] bg-black/35 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 relative">
        <div class="flex items-center justify-between">
            <h3 id="edit-rt-title" class="text-base font-black text-[#122A1E]">Edit Wilayah RT</h3>
            <button type="button"
                    onclick="document.getElementById('edit-wilayah-rt-modal').classList.add('hidden')"
                    class="text-sm font-bold text-[#6A7F73] hover:text-[#122A1E] cursor-pointer">✕</button>
        </div>

        <form id="edit-wilayah-rt-form" action="" method="POST" class="space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label for="edit-rt-nomor" class="block text-xs font-bold text-[#142D21] mb-1">Nomor RT *</label>
                <input type="text"
                       id="edit-rt-nomor"
                       name="nomor"
                       required
                       inputmode="numeric"
                       pattern="[0-9]{1,3}"
                       maxlength="3"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs font-bold rounded-xl focus:outline-none"
                       placeholder="Contoh: 07">
            </div>

            <div class="pt-2 border-t border-[#E6E0D4] space-y-3">
                <p id="edit-rt-pengurus-heading" class="text-[11px] font-extrabold uppercase tracking-wider text-[#52665B]">
                    Data Pengurus (Ketua RT)
                </p>

                <div>
                    <label for="edit-rt-ketua-nama" class="block text-xs font-bold text-[#142D21] mb-1">Nama Lengkap Ketua RT</label>
                    <input type="text"
                           id="edit-rt-ketua-nama"
                           name="ketua_nama"
                           class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                           placeholder="Nama pengurus RT">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="edit-rt-ketua-email" class="block text-xs font-bold text-[#142D21] mb-1">Email</label>
                        <input type="email"
                               id="edit-rt-ketua-email"
                               name="ketua_email"
                               class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                               placeholder="ketuart@email.com">
                    </div>

                    <div>
                        <label for="edit-rt-ketua-telepon" class="block text-xs font-bold text-[#142D21] mb-1">Nomor HP</label>
                        <input type="text"
                               id="edit-rt-ketua-telepon"
                               name="ketua_telepon"
                               class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                               placeholder="08xxxxxxxxxx">
                    </div>
                </div>

                <div>
                    <label for="edit-rt-ketua-password" class="block text-xs font-bold text-[#142D21] mb-1">
                        Password Baru <span class="font-normal text-[#6A7F73]">(opsional)</span>
                    </label>
                    <input type="password"
                           id="edit-rt-ketua-password"
                           name="ketua_password"
                           minlength="8"
                           class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                           placeholder="Kosongkan jika tidak diubah">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        onclick="document.getElementById('edit-wilayah-rt-modal').classList.add('hidden')"
                        class="clay-pill px-4 py-2 text-xs font-bold text-[#4E6457] cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Daftarkan Ketua RT -->
<div id="daftar-rt-modal" class="hidden fixed inset-0 z-[1200] bg-black/35 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 relative">
        <div class="flex items-center justify-between">
            <h3 id="daftar-rt-title" class="text-base font-black text-[#122A1E]">Daftarkan Ketua RT</h3>
            <button type="button"
                    onclick="document.getElementById('daftar-rt-modal').classList.add('hidden')"
                    class="text-sm font-bold text-[#6A7F73] hover:text-[#122A1E]">✕</button>
        </div>

        <form action="{{ route('admin-rw.direktori.store-rt') }}" method="POST" class="space-y-3.5">
            @csrf
            <input type="hidden" name="wilayah_id" id="daftar-rt-wilayah-id" value="{{ old('wilayah_id') }}">

            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Nama Lengkap Ketua RT *</label>
                <input type="text" name="nama" required value="{{ old('nama') }}"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                       placeholder="Contoh: Andi Saputra">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Email *</label>
                <input type="email" name="email" required value="{{ old('email') }}"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                       placeholder="ketuart@email.com">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Nomor HP</label>
                <input type="text" name="telepon" value="{{ old('telepon') }}"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                       placeholder="08xxxxxxxxxx">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Password Awal *</label>
                <input type="password" name="password" required minlength="8"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                       placeholder="Minimal 8 karakter">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button"
                        onclick="document.getElementById('daftar-rt-modal').classList.add('hidden')"
                        class="clay-pill px-4 py-2 text-xs font-bold text-[#4E6457]">
                    Batal
                </button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm">
                    Simpan Akun RT
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openDaftarRtModal(wilayahId, nomorRt) {
        document.getElementById('daftar-rt-wilayah-id').value = wilayahId;
        document.getElementById('daftar-rt-title').textContent = 'Daftarkan Ketua RT ' + nomorRt;
        document.getElementById('daftar-rt-modal').classList.remove('hidden');
    }

    function openEditRtModal(nomorRt, updateUrl, ketuaNama, ketuaEmail, ketuaTelepon, terhubung) {
        document.getElementById('edit-wilayah-rt-form').action = updateUrl;
        document.getElementById('edit-rt-nomor').value = nomorRt;
        document.getElementById('edit-rt-ketua-nama').value = ketuaNama || '';
        document.getElementById('edit-rt-ketua-email').value = ketuaEmail || '';
        document.getElementById('edit-rt-ketua-telepon').value = ketuaTelepon || '';
        document.getElementById('edit-rt-ketua-password').value = '';
        document.getElementById('edit-rt-title').textContent = 'Edit RT ' + nomorRt + ' & Pengurus';
        document.getElementById('edit-rt-pengurus-heading').textContent = terhubung
            ? 'Data Pengurus (Ketua RT)'
            : 'Daftarkan Pengurus (Opsional)';
        document.getElementById('edit-wilayah-rt-modal').classList.remove('hidden');
    }
</script>
@endpush
@endsection
