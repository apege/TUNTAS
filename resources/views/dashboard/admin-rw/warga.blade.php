@extends('layouts.admin-rw')

@section('header-title', 'Kelola Warga')
@section('search-action', route('admin-rw.warga.index'))
@section('search-placeholder', 'Cari nama, email, HP, atau alamat...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Header + CTA -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs sm:text-sm text-[#4E6457]">
            Pantau dan kelola akun warga di seluruh RT dalam wilayah RW {{ $rwNomor ?? '05' }}.
        </p>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0 self-start sm:self-auto">
            <button type="button"
                    onclick="document.getElementById('import-warga-modal').classList.remove('hidden')"
                    class="clay-pill px-4 py-2.5 text-xs font-bold text-[#1B4332] hover:text-[#245640] inline-flex items-center gap-2 cursor-pointer">
                <span>Import CSV / Excel</span>
            </button>
            <button type="button"
                    onclick="document.getElementById('tambah-warga-modal').classList.remove('hidden')"
                    class="clay-btn-green px-4 py-2.5 text-xs font-bold text-white shadow-sm inline-flex items-center gap-2 cursor-pointer">
                <span>+ Tambah Warga</span>
            </button>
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

    <!-- Filter Bar -->
    <section class="clay-card-content p-3.5 sm:p-5 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar xl:overflow-visible">
            @php
                $tabs = [
                    'semua' => 'Semua (' . ($tabCounts['semua'] ?? 0) . ')',
                    'aktif' => 'Aktif (' . ($tabCounts['aktif'] ?? 0) . ')',
                    'nonaktif' => 'Nonaktif (' . ($tabCounts['nonaktif'] ?? 0) . ')',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin-rw.warga.index', array_filter(['status' => $key !== 'semua' ? $key : null, 'rt' => $activeRt !== 'semua' ? $activeRt : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3 py-1.5 rounded-2xl text-[11px] font-bold whitespace-nowrap shrink-0 transition-all {{ $activeStatus === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2 sm:gap-2.5 shrink-0">
            <form action="{{ route('admin-rw.warga.index') }}" method="GET" class="m-0">
                <input type="hidden" name="status" value="{{ $activeStatus }}">
                @if (($perPage ?? 10) !== 10)
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                @endif
                @if ($search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif
                <select name="rt" onchange="this.form.submit()" class="neu-search-input px-3 py-2 text-[11px] sm:text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                    <option value="semua">Semua RT</option>
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}" {{ $activeRt === $rt->id ? 'selected' : '' }}>RT {{ $rt->nomor }}</option>
                    @endforeach
                </select>
            </form>

            <x-per-page-dropdown :per-page="$perPage ?? 10" id="warga-rw-per-page" />

            @if ($activeStatus !== 'semua' || $activeRt !== 'semua' || $search !== '')
                <a href="{{ route('admin-rw.warga.index') }}" class="text-xs font-bold text-[#245640] hover:underline">Reset filter</a>
            @endif
        </div>
    </section>

    <!-- Daftar Warga (Mobile Card + Desktop Tabel) -->
    <section class="clay-card-content p-3.5 sm:p-5">
        @if ($wargaList->isNotEmpty())
            <!-- Mobile Card View -->
            <div class="md:hidden space-y-3">
                @foreach ($wargaList as $warga)
                    <article class="clay-item-card p-3.5 space-y-2.5 overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <div class="min-w-0">
                                <h3 class="text-xs font-extrabold text-[#122A1E] truncate">{{ $warga->nama }}</h3>
                                <p class="text-[11px] text-[#60776C] truncate">{{ $warga->email }}</p>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E8F1EC] text-[#1B4332]">
                                    RT {{ $warga->wilayah?->nomor ?? '-' }}
                                </span>
                                @if ($warga->aktif)
                                    <span class="px-2 py-0.5 rounded-full bg-[#D8F3DC] text-[#1B4332] text-[10px] font-extrabold">Aktif</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-[#FEE2E2] text-[#991B1B] text-[10px] font-extrabold">Nonaktif</span>
                                @endif
                            </div>
                        </div>

                        <div class="text-[11px] text-[#60776C] space-y-0.5">
                            <p>HP: <span class="font-semibold text-[#3B5246]">{{ $warga->telepon ?: '-' }}</span></p>
                            <p class="truncate">Alamat: <span class="font-semibold text-[#3B5246]">{{ $warga->alamat ?: '-' }}</span></p>
                        </div>

                        <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-[#E6E0D4]">
                            <button type="button"
                                    onclick="openEditWargaModal('{{ route('admin-rw.warga.update', $warga) }}', '{{ $warga->wilayah_id }}', @js($warga->nama), @js($warga->email), @js($warga->telepon ?? ''), @js($warga->alamat ?? ''))"
                                    class="clay-pill px-3 py-1.5 text-[10px] font-bold text-[#1B4332] cursor-pointer">
                                Edit
                            </button>
                            <form action="{{ route('admin-rw.warga.promote-petugas', $warga) }}" method="POST" class="inline m-0"
                                  onsubmit="return confirm('Jadikan {{ addslashes($warga->nama) }} sebagai petugas lapangan?')">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="clay-btn-green px-3 py-1.5 text-[10px] font-bold text-white cursor-pointer">
                                    Jadikan Petugas
                                </button>
                            </form>
                            <form action="{{ route('admin-rw.warga.toggle', $warga) }}" method="POST" class="inline m-0">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="clay-pill px-3 py-1.5 text-[10px] font-bold text-[#142D21] cursor-pointer">
                                    {{ $warga->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block overflow-x-auto no-scrollbar lg:overflow-visible">
                <table class="w-full table-fixed text-left border-collapse min-w-[780px]">
                    <thead>
                        <tr class="border-b border-[#E3DDD1] text-[11px] font-bold text-[#6B8074]">
                            <th class="w-[19%] py-3 pr-2">Nama Warga</th>
                            <th class="w-[9%] py-3 px-2 whitespace-nowrap">Wilayah</th>
                            <th class="w-[21%] py-3 px-2">Email</th>
                            <th class="w-[13%] py-3 px-2 whitespace-nowrap">No. HP</th>
                            <th class="w-[18%] py-3 px-2">Alamat</th>
                            <th class="w-[10%] py-3 px-2 text-center whitespace-nowrap">Status</th>
                            <th class="w-[10%] py-3 px-2 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE7DC] text-xs">
                        @foreach ($wargaList as $warga)
                            <tr class="hover:bg-[#F7F4ED]/70 transition-colors">
                                <td class="py-3.5 pr-2 font-extrabold text-[#122A1E] truncate">{{ $warga->nama }}</td>
                                <td class="py-3.5 px-2 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E8F1EC] text-[#1B4332]">
                                        RT {{ $warga->wilayah?->nomor ?? '-' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-2 text-[#3B5246] truncate">{{ $warga->email }}</td>
                                <td class="py-3.5 px-2 text-[#3B5246] whitespace-nowrap">{{ $warga->telepon ?: '-' }}</td>
                                <td class="py-3.5 px-2 text-[#6A7F73] truncate">{{ $warga->alamat ?: '-' }}</td>
                                <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                    @if ($warga->aktif)
                                        <span class="px-2.5 py-1 rounded-full bg-[#D8F3DC] text-[#1B4332] text-[10px] font-extrabold">Aktif</span>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full bg-[#FEE2E2] text-[#991B1B] text-[10px] font-extrabold">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                    <div class="relative inline-block text-left">
                                        <button type="button"
                                                onclick="toggleClayFilter('aksi-warga-rw-menu-{{ $warga->id }}', event)"
                                                class="clay-pill w-8 h-8 inline-flex items-center justify-center text-[#1B4332] hover:text-[#245640] cursor-pointer"
                                                aria-label="Menu Aksi Warga">
                                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                                                <circle cx="5" cy="12" r="2" />
                                                <circle cx="12" cy="12" r="2" />
                                                <circle cx="19" cy="12" r="2" />
                                            </svg>
                                        </button>
                                        <div id="aksi-warga-rw-menu-{{ $warga->id }}"
                                             data-clay-dropdown
                                             class="clay-dropdown-panel hidden absolute right-0 mt-1.5 w-44 p-1.5 z-[1050] space-y-1 text-left">
                                            <button type="button"
                                                    onclick="openEditWargaModal('{{ route('admin-rw.warga.update', $warga) }}', '{{ $warga->wilayah_id }}', @js($warga->nama), @js($warga->email), @js($warga->telepon ?? ''), @js($warga->alamat ?? ''))"
                                                    class="clay-dropdown-option w-full px-3 py-2 text-left text-xs font-semibold text-[#142D21] cursor-pointer">
                                                Edit Data Warga
                                            </button>
                                            <form action="{{ route('admin-rw.warga.promote-petugas', $warga) }}" method="POST" class="m-0"
                                                  onsubmit="return confirm('Jadikan {{ addslashes($warga->nama) }} sebagai petugas lapangan?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="clay-dropdown-option w-full px-3 py-2 text-left text-xs font-semibold text-[#1B4332] cursor-pointer">
                                                    Jadikan Petugas
                                                </button>
                                            </form>
                                            <form action="{{ route('admin-rw.warga.toggle', $warga) }}" method="POST" class="m-0">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="clay-dropdown-option w-full px-3 py-2 text-left text-xs font-semibold {{ $warga->aktif ? 'text-[#991B1B]' : 'text-[#1B4332]' }} cursor-pointer">
                                                    {{ $warga->aktif ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center">
                <h3 class="text-sm sm:text-base font-black text-[#142D21]">Tidak ada warga ditemukan</h3>
                <p class="text-xs text-[#6A7F73] mt-1">Coba ubah filter RT, status, atau kata kunci pencarian.</p>
            </div>
        @endif
    </section>

    @if ($wargaList->hasPages())
        <div>
            {{ $wargaList->links() }}
        </div>
    @endif

</div>

<!-- Modal Tambah Warga -->
<div id="tambah-warga-modal" class="hidden fixed inset-0 z-[1200] bg-black/35 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 relative">
        <div class="flex items-center justify-between pb-2 border-b border-[#E3DDD1]">
            <h3 class="text-base font-black text-[#122A1E]">Tambah Akun Warga RW {{ $rwNomor ?? '05' }}</h3>
            <button type="button" onclick="document.getElementById('tambah-warga-modal').classList.add('hidden')" class="text-sm font-bold text-[#6A7F73] hover:text-[#122A1E] cursor-pointer">✕</button>
        </div>

        <form action="{{ route('admin-rw.warga.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Wilayah RT *</label>
                <select name="wilayah_id" required class="w-full neu-search-input px-3.5 py-2.5 text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}">RT {{ $rt->nomor }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" required value="{{ old('nama') }}"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                       placeholder="Contoh: Budi Santoso">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-[#142D21] mb-1">Email *</label>
                    <input type="email" name="email" required value="{{ old('email') }}"
                           class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                           placeholder="warga@email.com">
                </div>
                <div>
                    <label class="block text-xs font-bold text-[#142D21] mb-1">Nomor HP</label>
                    <input type="text" name="telepon" value="{{ old('telepon') }}"
                           class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                           placeholder="08xxxxxxxxxx">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Alamat Rumah</label>
                <input type="text" name="alamat" value="{{ old('alamat') }}"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                       placeholder="Blok / Nomor Rumah">
            </div>

            <div>
                <label class="block text-xs font-bold text-[#142D21] mb-1">Password Awal *</label>
                <input type="password" name="password" required minlength="8"
                       class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none"
                       placeholder="Minimal 8 karakter">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('tambah-warga-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#4E6457] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Warga -->
<div id="edit-warga-modal" class="hidden fixed inset-0 z-[1200] bg-black/35 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 relative">
        <div class="flex items-center justify-between pb-2 border-b border-[#E3DDD1]">
            <h3 class="text-base font-black text-[#122A1E]">Edit Data Warga</h3>
            <button type="button" onclick="document.getElementById('edit-warga-modal').classList.add('hidden')" class="text-sm font-bold text-[#6A7F73] hover:text-[#122A1E] cursor-pointer">✕</button>
        </div>

        <form id="edit-warga-form" action="" method="POST" class="space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label for="edit-warga-wilayah" class="block text-xs font-bold text-[#142D21] mb-1">Wilayah RT *</label>
                <select id="edit-warga-wilayah" name="wilayah_id" required class="w-full neu-search-input px-3.5 py-2.5 text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}">RT {{ $rt->nomor }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="edit-warga-nama" class="block text-xs font-bold text-[#142D21] mb-1">Nama Lengkap *</label>
                <input type="text" id="edit-warga-nama" name="nama" required class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="edit-warga-email" class="block text-xs font-bold text-[#142D21] mb-1">Email *</label>
                    <input type="email" id="edit-warga-email" name="email" required class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none">
                </div>
                <div>
                    <label for="edit-warga-telepon" class="block text-xs font-bold text-[#142D21] mb-1">Nomor HP</label>
                    <input type="text" id="edit-warga-telepon" name="telepon" class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none">
                </div>
            </div>

            <div>
                <label for="edit-warga-alamat" class="block text-xs font-bold text-[#142D21] mb-1">Alamat Rumah</label>
                <input type="text" id="edit-warga-alamat" name="alamat" class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none">
            </div>

            <div>
                <label for="edit-warga-password" class="block text-xs font-bold text-[#142D21] mb-1">Password Baru <span class="font-normal text-[#6A7F73]">(opsional)</span></label>
                <input type="password" id="edit-warga-password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah" class="w-full neu-search-input px-3.5 py-2.5 text-xs rounded-xl focus:outline-none">
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('edit-warga-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#4E6457] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Import Akun Warga -->
<div id="import-warga-modal" class="hidden fixed inset-0 z-[1200] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-lg p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3.5 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Import Massal</span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">Import Akun Warga RW {{ $rwNomor ?? '05' }}</h3>
            </div>
            <button type="button" onclick="document.getElementById('import-warga-modal').classList.add('hidden')" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        <div class="clay-sunken-note p-3.5 rounded-2xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <span class="text-xs font-semibold text-[#3B5246]">Template sudah dilengkapi kolom <strong>rt</strong>.</span>
            <a href="{{ route('admin-rw.warga.template') }}" class="clay-pill px-3.5 py-2 text-xs font-extrabold text-[#1B4332] hover:text-[#245640] shrink-0 inline-flex items-center justify-center gap-1.5">
                <span>Unduh Template CSV / Excel</span>
                <span>↓</span>
            </a>
        </div>

        <form action="{{ route('admin-rw.warga.import') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Unggah File CSV / Excel</label>
                <div id="warga-rw-dropzone"
                     onclick="document.getElementById('warga-rw-file-input').click()"
                     ondragover="event.preventDefault(); this.classList.add('ring-2', 'ring-[#1B4332]', 'bg-[#DCEFE4]/70');"
                     ondragleave="this.classList.remove('ring-2', 'ring-[#1B4332]', 'bg-[#DCEFE4]/70');"
                     ondrop="event.preventDefault(); this.classList.remove('ring-2', 'ring-[#1B4332]', 'bg-[#DCEFE4]/70'); if (event.dataTransfer.files.length) { const inp = document.getElementById('warga-rw-file-input'); inp.files = event.dataTransfer.files; setWargaRwDropzoneFile(event.dataTransfer.files[0]); }"
                     class="clay-sunken-note p-6 rounded-2xl border-2 border-dashed border-[#B7C7BE] text-center cursor-pointer transition-all hover:border-[#245640]">
                    <input type="file" id="warga-rw-file-input" name="file" accept=".csv,.xls,.xlsx" required class="hidden"
                           onchange="if (this.files.length) setWargaRwDropzoneFile(this.files[0]);">

                    <div id="warga-rw-dropzone-empty">
                        <div class="clay-icon-mint w-11 h-11 mx-auto mb-2.5 flex items-center justify-center text-[#1B4332]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                            </svg>
                        </div>
                        <p class="text-xs font-extrabold text-[#122A1E]">Tarik &amp; lepas file ke sini, atau klik untuk memilih</p>
                        <p class="text-[11px] text-[#60776C] mt-1">Mendukung format .csv, .xls, atau .xlsx (maks. 4MB)</p>
                    </div>

                    <div id="warga-rw-dropzone-selected" class="hidden flex items-center justify-between gap-3 text-left">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="clay-icon-emerald w-11 h-11 flex items-center justify-center text-[#15803D] shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <span class="inline-block px-2 py-0.5 rounded-full bg-[#DCFCE7] text-[#166534] text-[10px] font-extrabold mb-1">File Siap Diimpor</span>
                                <p id="warga-rw-file-name" class="text-xs font-black text-[#122A1E] truncate"></p>
                                <p id="warga-rw-file-size" class="text-[11px] text-[#4E6457]"></p>
                            </div>
                        </div>
                        <button type="button"
                                onclick="event.stopPropagation(); resetWargaRwDropzone();"
                                class="clay-pill px-3 py-1.5 text-[11px] font-bold text-[#9E2A2B] shrink-0 cursor-pointer">
                            Hapus
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-[#E3DDD1]">
                <button type="button" onclick="document.getElementById('import-warga-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Mulai Import</button>
            </div>
        </form>
    </div>
</div>

<script>
    function setWargaRwDropzoneFile(file) {
        const dz = document.getElementById('warga-rw-dropzone');
        document.getElementById('warga-rw-dropzone-empty').classList.add('hidden');
        document.getElementById('warga-rw-dropzone-selected').classList.remove('hidden');
        document.getElementById('warga-rw-file-name').textContent = file.name;
        document.getElementById('warga-rw-file-size').textContent = (file.size / 1024).toFixed(1) + ' KB';
        dz.classList.add('bg-[#E8F5ED]/90', 'border-[#2D6A4F]', 'ring-2', 'ring-[#2D6A4F]/25');
        dz.classList.remove('border-[#B7C7BE]');
    }

    function resetWargaRwDropzone() {
        const dz = document.getElementById('warga-rw-dropzone');
        document.getElementById('warga-rw-file-input').value = '';
        document.getElementById('warga-rw-dropzone-empty').classList.remove('hidden');
        document.getElementById('warga-rw-dropzone-selected').classList.add('hidden');
        dz.classList.remove('bg-[#E8F5ED]/90', 'border-[#2D6A4F]', 'ring-2', 'ring-[#2D6A4F]/25');
        dz.classList.add('border-[#B7C7BE]');
    }

    function openEditWargaModal(updateUrl, wilayahId, nama, email, telepon, alamat) {
        document.getElementById('edit-warga-form').action = updateUrl;
        document.getElementById('edit-warga-wilayah').value = wilayahId || '';
        document.getElementById('edit-warga-nama').value = nama || '';
        document.getElementById('edit-warga-email').value = email || '';
        document.getElementById('edit-warga-telepon').value = telepon || '';
        document.getElementById('edit-warga-alamat').value = alamat || '';
        document.getElementById('edit-warga-password').value = '';
        document.getElementById('edit-warga-modal').classList.remove('hidden');
    }
</script>
@endsection
