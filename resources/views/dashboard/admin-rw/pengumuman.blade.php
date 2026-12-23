@extends('layouts.admin-rw')

@section('header-title', 'Pengumuman')
@section('search-action', route('admin-rw.pengumuman.index'))
@section('search-placeholder', 'Cari judul atau isi pengumuman...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Filter & CTA Bar -->
    <section class="clay-card-content p-3.5 sm:p-5 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar xl:overflow-visible">
            @php
                $tabs = [
                    'semua' => 'Semua (' . ($tabCounts['semua'] ?? 0) . ')',
                    'darurat' => 'Darurat (' . ($tabCounts['darurat'] ?? 0) . ')',
                    'informasi' => 'Informasi (' . ($tabCounts['informasi'] ?? 0) . ')',
                    'kegiatan' => 'Kegiatan (' . ($tabCounts['kegiatan'] ?? 0) . ')',
                    'imbauan' => 'Imbauan (' . ($tabCounts['imbauan'] ?? 0) . ')',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin-rw.pengumuman.index', array_filter(['jenis' => $key !== 'semua' ? $key : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3 py-1.5 rounded-2xl text-[11px] font-bold whitespace-nowrap shrink-0 transition-all {{ $activeJenis === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0">
            <x-per-page-dropdown :per-page="$perPage ?? 10" id="pengumuman-rw-per-page" />
            <button type="button"
                    onclick="document.getElementById('buat-pengumuman-modal').classList.remove('hidden')"
                    class="clay-btn-green px-3.5 sm:px-4 py-2 text-[11px] sm:text-xs font-bold text-white shadow-sm shrink-0 whitespace-nowrap cursor-pointer">
                + Terbitkan Pengumuman
            </button>
        </div>
    </section>

    <!-- Daftar Pengumuman -->
    <section class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
        @forelse ($pengumumans as $item)
            <article class="clay-card-content p-5 flex flex-col justify-between gap-3">
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $item->jenis_badge['bg'] }} {{ $item->jenis_badge['text'] }}">
                                {{ $item->jenis_badge['label'] }}
                            </span>
                            <span class="text-[11px] font-bold text-[#2D6A4F]">
                                {{ $item->wilayah?->tingkat === 'rw' ? 'RW ' . $item->wilayah->nomor : 'RT ' . $item->wilayah?->nomor }}
                            </span>
                        </div>
                        <span class="text-[11px] text-[#6A7F73]">
                            {{ ($item->terbit_at ?? $item->created_at)->locale('id')->diffForHumans() }}
                        </span>
                    </div>

                    <h3 class="text-sm sm:text-base font-black text-[#122A1E]">{{ $item->judul }}</h3>
                    <p class="text-xs text-[#52645B] leading-relaxed">{{ $item->isi }}</p>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-[#E3DDD1] text-[11px] text-[#60776C]">
                    <span>Oleh: <strong class="text-[#142D21]">{{ $item->pembuat?->nama ?? 'Pengurus' }}</strong></span>

                    @if ($rwWilayah && $item->wilayah_id === $rwWilayah->id)
                        <div class="flex items-center gap-3">
                            <button type="button"
                                    onclick="openEditPengumumanRwModal('{{ route('admin-rw.pengumuman.update', $item) }}', @js($item->judul), @js($item->jenis), @js($item->isi))"
                                    class="text-[#1B4332] font-bold hover:underline cursor-pointer">
                                Edit
                            </button>
                            <form action="{{ route('admin-rw.pengumuman.destroy', $item) }}" method="POST" class="inline m-0" onsubmit="return confirm('Hapus pengumuman ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-[#B91C1C] font-bold hover:underline cursor-pointer">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>
            </article>
        @empty
            <div class="md:col-span-2 clay-card-content p-10 text-center">
                <h3 class="text-base font-black text-[#142D21]">Belum ada pengumuman</h3>
                <p class="text-xs text-[#60776C] mt-1">Terbitkan pengumuman resmi RW untuk memberi informasi ke seluruh warga.</p>
            </div>
        @endforelse
    </section>

    <div>
        {{ $pengumumans->links() }}
    </div>
</div>

<!-- Modal Terbitkan Pengumuman -->
<div id="buat-pengumuman-modal" class="hidden fixed inset-0 z-[1200] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <h3 class="text-base font-black text-[#122A1E]">Terbitkan Pengumuman RW {{ $rwNomor }}</h3>
            <button type="button" onclick="document.getElementById('buat-pengumuman-modal').classList.add('hidden')" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        <form action="{{ route('admin-rw.pengumuman.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Judul Pengumuman</label>
                <input type="text" name="judul" required placeholder="Contoh: Jadwal Kerja Bakti Akbar RW {{ $rwNomor }}" class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Jenis Pengumuman</label>
                <select name="jenis" required class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                    <option value="informasi">Informasi</option>
                    <option value="kegiatan">Kegiatan</option>
                    <option value="imbauan">Imbauan</option>
                    <option value="darurat">Darurat</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Isi Pengumuman</label>
                <textarea name="isi" rows="4" required placeholder="Tuliskan informasi lengkap untuk seluruh warga..." class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" onclick="document.getElementById('buat-pengumuman-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B]">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm">Terbitkan Sekarang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengumuman -->
<div id="edit-pengumuman-modal" class="hidden fixed inset-0 z-[1200] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <h3 class="text-base font-black text-[#122A1E]">Edit Pengumuman RW {{ $rwNomor }}</h3>
            <button type="button" onclick="document.getElementById('edit-pengumuman-modal').classList.add('hidden')" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        <form id="edit-pengumuman-rw-form" action="" method="POST" class="space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Judul Pengumuman</label>
                <input type="text" name="judul" id="edit-pengumuman-rw-judul" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Jenis Pengumuman</label>
                <input type="hidden" name="jenis" id="edit-pengumuman-rw-jenis-input" value="informasi">
                <div class="relative">
                    <button type="button"
                            onclick="togglePerPageDropdown('edit-pengumuman-rw-jenis-menu', event)"
                            class="clay-select-trigger w-full px-3.5 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-xl cursor-pointer">
                        <span id="edit-pengumuman-rw-jenis-label">Informasi</span>
                        <svg id="edit-pengumuman-rw-jenis-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="edit-pengumuman-rw-jenis-menu"
                         data-clay-dropdown
                         data-clay-chevron="edit-pengumuman-rw-jenis-chevron"
                         class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1250] space-y-1">
                        @foreach (['informasi' => 'Informasi', 'kegiatan' => 'Kegiatan', 'imbauan' => 'Imbauan', 'darurat' => 'Darurat'] as $jKey => $jLabel)
                            <button type="button"
                                    data-value="{{ $jKey }}"
                                    onclick="selectEditPengumumanRwJenis('{{ $jKey }}', '{{ $jLabel }}')"
                                    class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left">
                                <span>{{ $jLabel }}</span>
                                <span data-check class="text-[#1B4332] hidden">✓</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Isi Pengumuman</label>
                <textarea name="isi" id="edit-pengumuman-rw-isi" rows="4" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" onclick="document.getElementById('edit-pengumuman-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function selectEditPengumumanRwJenis(value, label) {
        document.getElementById('edit-pengumuman-rw-jenis-input').value = value;
        document.getElementById('edit-pengumuman-rw-jenis-label').textContent = label;
        const menu = document.getElementById('edit-pengumuman-rw-jenis-menu');
        if (menu) {
            menu.querySelectorAll('.clay-dropdown-option').forEach(function (opt) {
                const selected = opt.getAttribute('data-value') === value;
                opt.classList.toggle('is-selected', selected);
                const chk = opt.querySelector('[data-check]');
                if (chk) chk.classList.toggle('hidden', !selected);
            });
            menu.classList.add('hidden');
        }
        const chev = document.getElementById('edit-pengumuman-rw-jenis-chevron');
        if (chev) chev.classList.remove('rotate-180');
    }

    function openEditPengumumanRwModal(actionUrl, judul, jenis, isi) {
        const labels = { informasi: 'Informasi', kegiatan: 'Kegiatan', imbauan: 'Imbauan', darurat: 'Darurat' };
        document.getElementById('edit-pengumuman-rw-form').action = actionUrl;
        document.getElementById('edit-pengumuman-rw-judul').value = judul || '';
        document.getElementById('edit-pengumuman-rw-isi').value = isi || '';
        selectEditPengumumanRwJenis(jenis || 'informasi', labels[jenis] || 'Informasi');
        document.getElementById('edit-pengumuman-modal').classList.remove('hidden');
    }
</script>

<!-- Modal Edit Pengumuman -->
<div id="edit-pengumuman-modal" class="hidden fixed inset-0 z-[1200] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <h3 class="text-base font-black text-[#122A1E]">Edit Pengumuman RW {{ $rwNomor }}</h3>
            <button type="button" onclick="document.getElementById('edit-pengumuman-modal').classList.add('hidden')" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        <form id="edit-pengumuman-form" action="" method="POST" class="space-y-3.5">
            @csrf
            @method('PUT')
            <div>
                <label for="edit-pengumuman-judul" class="block text-xs font-extrabold text-[#142D21] mb-1">Judul Pengumuman</label>
                <input type="text" id="edit-pengumuman-judul" name="judul" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
            </div>

            <div>
                <label for="edit-pengumuman-jenis" class="block text-xs font-extrabold text-[#142D21] mb-1">Jenis Pengumuman</label>
                <select id="edit-pengumuman-jenis" name="jenis" required class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                    <option value="informasi">Informasi</option>
                    <option value="kegiatan">Kegiatan</option>
                    <option value="imbauan">Imbauan</option>
                    <option value="darurat">Darurat</option>
                </select>
            </div>

            <div>
                <label for="edit-pengumuman-isi" class="block text-xs font-extrabold text-[#142D21] mb-1">Isi Pengumuman</label>
                <textarea id="edit-pengumuman-isi" name="isi" rows="4" required class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" onclick="document.getElementById('edit-pengumuman-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditPengumumanModal(updateUrl, judul, jenis, isi) {
        document.getElementById('edit-pengumuman-form').action = updateUrl;
        document.getElementById('edit-pengumuman-judul').value = judul || '';
        document.getElementById('edit-pengumuman-jenis').value = jenis || 'informasi';
        document.getElementById('edit-pengumuman-isi').value = isi || '';
        document.getElementById('edit-pengumuman-modal').classList.remove('hidden');
    }
</script>
@endsection
