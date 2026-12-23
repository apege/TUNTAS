@extends('layouts.admin-rt')

@section('header-title', 'Kelola Petugas')
@section('search-action', route('admin-rt.petugas.index'))
@section('search-placeholder', 'Cari nama, email, atau nomor HP petugas...')

@section('admin-rt-content')
<div class="space-y-5">

    <!-- Header & CTA -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <p class="text-xs sm:text-sm text-[#4E6457]">
            Daftarkan petugas lapangan baru atau angkat warga aktif di RT {{ $rtNomor ?? '01' }} agar dapat menerima penugasan kasus.
        </p>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button"
                    onclick="document.getElementById('angkat-warga-modal').classList.remove('hidden')"
                    class="clay-pill px-4 py-2.5 text-xs font-bold text-[#142D21] hover:text-[#245640] cursor-pointer">
                Angkat dari Warga
            </button>
            <button type="button"
                    onclick="document.getElementById('tambah-petugas-modal').classList.remove('hidden')"
                    class="clay-btn-green px-4 py-2.5 text-xs font-bold text-white shadow-sm cursor-pointer">
                + Tambah Petugas
            </button>
        </div>
    </section>

    @if ($errors->any())
        <div class="clay-card-content p-4 bg-[#FEE2E2]/80 border border-red-200 text-xs text-[#991B1B] space-y-1">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <!-- Filter Status & Per-Page -->
    <section class="clay-card-content p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    'semua' => 'Semua (' . ($tabCounts['semua'] ?? 0) . ')',
                    'aktif' => 'Aktif (' . ($tabCounts['aktif'] ?? 0) . ')',
                    'nonaktif' => 'Nonaktif (' . ($tabCounts['nonaktif'] ?? 0) . ')',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin-rt.petugas.index', array_filter(['status' => $key !== 'semua' ? $key : null, 'per_page' => ($perPage ?? 10) !== 10 ? $perPage : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3.5 py-2 rounded-2xl text-xs font-bold transition-all {{ $activeStatus === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center gap-2.5 ml-auto">
            @if ($search !== '' || $activeStatus !== 'semua')
                <a href="{{ route('admin-rt.petugas.index', ($perPage ?? 10) !== 10 ? ['per_page' => $perPage] : []) }}" class="text-xs font-bold text-[#245640] hover:underline">Reset filter</a>
            @endif
            <x-per-page-dropdown :per-page="$perPage ?? 10" id="rt-petugas-per-page" />
        </div>
    </section>

    <!-- Daftar Petugas -->
    <section class="clay-card-content p-5 sm:p-6">
        <div class="hidden md:block overflow-x-auto no-scrollbar lg:overflow-visible">
            <table class="w-full table-fixed text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E6E0D4] text-[11px] font-extrabold text-[#6A7F73]">
                        <th class="w-[22%] py-3 pr-2">Nama Petugas</th>
                        <th class="w-[24%] py-3 px-2">Email</th>
                        <th class="w-[15%] py-3 px-2">No. HP</th>
                        <th class="w-[13%] py-3 px-2 text-center">Tugas Aktif</th>
                        <th class="w-[11%] py-3 px-2 text-center">Status</th>
                        <th class="w-[15%] py-3 px-2 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFEAE0] text-xs">
                    @forelse ($petugasList as $petugas)
                        <tr>
                            <td class="py-3.5 pr-2 font-extrabold text-[#122A1E] truncate" title="{{ $petugas->nama }}">{{ $petugas->nama }}</td>
                            <td class="py-3.5 px-2 text-[#3B5246] truncate" title="{{ $petugas->email }}">{{ $petugas->email }}</td>
                            <td class="py-3.5 px-2 text-[#3B5246] truncate">{{ $petugas->telepon ?: '-' }}</td>
                            <td class="py-3.5 px-2 text-center font-bold text-[#1B4332]">{{ $petugas->tugas_aktif_count ?? 0 }} kasus</td>
                            <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                @if ($petugas->aktif)
                                    <span class="px-2.5 py-1 rounded-full bg-[#D8F3DC] text-[#1B4332] text-[10px] font-extrabold">Aktif</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full bg-[#FEE2E2] text-[#991B1B] text-[10px] font-extrabold">Nonaktif</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-2 text-center whitespace-nowrap">
                                <form action="{{ route('admin-rt.petugas.toggle', $petugas) }}" method="POST" class="inline m-0">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="clay-pill px-3 py-1.5 text-[11px] font-bold text-[#142D21] hover:text-[#245640] cursor-pointer">
                                        {{ $petugas->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-[#6A7F73]">
                                Belum ada akun petugas yang terdaftar untuk RT {{ $rtNomor ?? '01' }} / RW {{ $rwNomor ?? '05' }}.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden space-y-3">
            @forelse ($petugasList as $petugas)
                <div class="clay-item-card p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="text-sm font-extrabold text-[#122A1E] truncate">{{ $petugas->nama }}</h4>
                            <p class="text-[11px] text-[#3B5246] truncate">{{ $petugas->email }}</p>
                        </div>
                        @if ($petugas->aktif)
                            <span class="px-2.5 py-1 rounded-full bg-[#D8F3DC] text-[#1B4332] text-[10px] font-extrabold shrink-0">Aktif</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full bg-[#FEE2E2] text-[#991B1B] text-[10px] font-extrabold shrink-0">Nonaktif</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-[#60776C] pt-1 border-t border-[#EFEAE0]">
                        <span>{{ $petugas->telepon ?: 'Tanpa No. HP' }} • {{ $petugas->tugas_aktif_count ?? 0 }} tugas aktif</span>
                        <form action="{{ route('admin-rt.petugas.toggle', $petugas) }}" method="POST" class="m-0">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="clay-pill px-3 py-1.5 text-[11px] font-bold text-[#142D21]">
                                {{ $petugas->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-xs text-[#6A7F73]">
                    Belum ada akun petugas yang terdaftar untuk RT {{ $rtNomor ?? '01' }} / RW {{ $rwNomor ?? '05' }}.
                </p>
            @endforelse
        </div>

        @if ($petugasList->hasPages())
            <div class="mt-4">
                {{ $petugasList->links() }}
            </div>
        @endif
    </section>

</div>

<!-- Modal Tambah Petugas Baru -->
<div id="tambah-petugas-modal" class="hidden fixed inset-0 z-[1200] bg-black/35 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 relative shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Tim Lapangan RT {{ $rtNomor ?? '01' }}</span>
                <h3 class="text-base font-black text-[#122A1E] mt-0.5">Tambah Akun Petugas</h3>
            </div>
            <button type="button"
                    onclick="document.getElementById('tambah-petugas-modal').classList.add('hidden')"
                    class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#6A7F73] hover:text-[#122A1E] cursor-pointer">✕</button>
        </div>

        <form action="{{ route('admin-rt.petugas.store') }}" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-[#3B5246] mb-1">Nama Lengkap</label>
                <input type="text" name="nama" required class="neu-search-input w-full px-3.5 py-2.5 text-xs font-semibold text-[#122A1E]" placeholder="Contoh: Hendra Wijaya (Teknisi)">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#3B5246] mb-1">Email Login</label>
                <input type="email" name="email" required class="neu-search-input w-full px-3.5 py-2.5 text-xs font-semibold text-[#122A1E]" placeholder="petugas.baru@tuntas.id">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#3B5246] mb-1">Nomor HP (Opsional)</label>
                <input type="text" name="telepon" class="neu-search-input w-full px-3.5 py-2.5 text-xs font-semibold text-[#122A1E]" placeholder="081234567890">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#3B5246] mb-1">Alamat / Domisili (Opsional)</label>
                <input type="text" name="alamat" class="neu-search-input w-full px-3.5 py-2.5 text-xs font-semibold text-[#122A1E]" placeholder="Jl. Melati No. 10, RT {{ $rtNomor ?? '01' }}">
            </div>
            <div>
                <label class="block text-xs font-bold text-[#3B5246] mb-1">Password Awal (Opsional)</label>
                <input type="password" name="password" minlength="8" class="neu-search-input w-full px-3.5 py-2.5 text-xs font-semibold text-[#122A1E]" placeholder="Minimal 8 karakter (opsional)">
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('tambah-petugas-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-4 py-2 text-xs font-bold text-white cursor-pointer">Simpan Petugas</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Angkat Warga Jadi Petugas -->
<div id="angkat-warga-modal" class="hidden fixed inset-0 z-[1200] bg-black/35 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-md p-6 space-y-4 relative shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Promosi Peran</span>
                <h3 class="text-base font-black text-[#122A1E] mt-0.5">Angkat Warga Jadi Petugas</h3>
            </div>
            <button type="button"
                    onclick="document.getElementById('angkat-warga-modal').classList.add('hidden')"
                    class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#6A7F73] hover:text-[#122A1E] cursor-pointer">✕</button>
        </div>

        <form action="{{ route('admin-rt.petugas.promote') }}" method="POST" class="space-y-4">
            @csrf
            <p class="text-xs text-[#4E6457] leading-relaxed">
                Pilih akun warga aktif di RT {{ $rtNomor ?? '01' }} untuk diubah perannya menjadi <strong>Petugas Lapangan</strong>.
            </p>

            <div>
                <label for="angkat-warga-search" class="block text-xs font-bold text-[#3B5246] mb-1.5">Cari &amp; Pilih Warga</label>
                <input type="hidden" name="warga_id" id="angkat-warga-id-input" required>
                <div class="relative">
                    <div class="clay-select-trigger w-full flex items-center gap-2.5 px-4 py-2.5 rounded-2xl">
                        <svg class="w-4 h-4 text-[#6B8074] shrink-0 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/>
                        </svg>
                        <input type="text"
                               id="angkat-warga-search"
                               autocomplete="off"
                               placeholder="Ketik nama warga..."
                               onfocus="openAngkatWargaMenu(event)"
                               oninput="filterAngkatWarga(this.value)"
                               onclick="openAngkatWargaMenu(event)"
                               class="w-full min-w-0 bg-transparent border-0 p-0 text-xs font-bold text-[#142D21] placeholder:text-[#6B8074] focus:outline-none">
                        <button type="button"
                                onclick="togglePerPageDropdown('angkat-warga-menu', event)"
                                class="text-[#52665B] shrink-0 cursor-pointer"
                                aria-label="Buka daftar warga">
                            <svg id="angkat-warga-chevron" class="w-4 h-4 transition-transform duration-200 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </button>
                    </div>
                    <div id="angkat-warga-menu"
                         data-clay-dropdown
                         data-clay-chevron="angkat-warga-chevron"
                         class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] max-h-56 overflow-y-auto custom-scrollbar space-y-1">
                        @forelse ($wargaKandidat as $kandidat)
                            <button type="button"
                                    data-search="{{ mb_strtolower($kandidat->nama . ' rt ' . ($kandidat->wilayah?->nomor ?? '')) }}"
                                    onclick="selectAngkatWarga('{{ $kandidat->id }}', @js($kandidat->nama . ' • RT ' . ($kandidat->wilayah?->nomor ?? '-')))"
                                    class="angkat-warga-item clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left">
                                <span class="truncate">{{ $kandidat->nama }}</span>
                                <span class="text-[10px] font-bold text-[#60776C] shrink-0 ml-2">RT {{ $kandidat->wilayah?->nomor ?? '-' }}</span>
                            </button>
                        @empty
                            <p class="px-3 py-2 text-xs text-[#6B8074]">Tidak ada warga aktif yang tersedia.</p>
                        @endforelse
                        <p id="angkat-warga-empty" class="hidden px-3 py-2 text-xs text-[#6B8074]">Warga tidak ditemukan.</p>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('angkat-warga-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-4 py-2 text-xs font-bold text-white cursor-pointer" {{ $wargaKandidat->isEmpty() ? 'disabled' : '' }}>Jadikan Petugas</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAngkatWargaMenu(event) {
        if (event) event.stopPropagation();
        const menu = document.getElementById('angkat-warga-menu');
        const chevron = document.getElementById('angkat-warga-chevron');
        if (menu) menu.classList.remove('hidden');
        if (chevron) chevron.classList.add('rotate-180');
    }

    function filterAngkatWarga(query) {
        openAngkatWargaMenu();
        const input = document.getElementById('angkat-warga-id-input');
        if (input) input.value = '';

        const needle = (query || '').trim().toLowerCase();
        const items = document.querySelectorAll('.angkat-warga-item');
        let visibleCount = 0;

        items.forEach(item => {
            const haystack = item.getAttribute('data-search') || '';
            const match = needle === '' || haystack.includes(needle);
            item.classList.toggle('hidden', !match);
            if (match) visibleCount++;
        });

        const emptyEl = document.getElementById('angkat-warga-empty');
        if (emptyEl) {
            emptyEl.classList.toggle('hidden', visibleCount > 0 || items.length === 0);
        }
    }

    function selectAngkatWarga(id, label) {
        const input = document.getElementById('angkat-warga-id-input');
        const searchInput = document.getElementById('angkat-warga-search');
        const menu = document.getElementById('angkat-warga-menu');
        const chevron = document.getElementById('angkat-warga-chevron');
        if (input) input.value = id;
        if (searchInput) searchInput.value = label;
        if (menu) menu.classList.add('hidden');
        if (chevron) chevron.classList.remove('rotate-180');
    }
</script>
@endsection
