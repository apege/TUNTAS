@extends('layouts.admin-rt')

@section('header-title', 'Pengumuman')
@section('search-action', route('admin-rt.pengumuman.index'))
@section('search-placeholder', 'Cari judul atau isi pengumuman...')

@section('admin-rt-content')
<div class="space-y-5">

    <section class="clay-card-content p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar py-1 -my-1 px-1 -mx-1 lg:py-0 lg:my-0 lg:px-0 lg:mx-0 lg:flex-wrap lg:overflow-visible">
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
                <a href="{{ route('admin-rt.pengumuman.index', array_filter(['jenis' => $key !== 'semua' ? $key : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="shrink-0 whitespace-nowrap px-3.5 py-2 rounded-2xl text-xs font-bold transition-all {{ $activeJenis === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center justify-between sm:justify-end gap-2.5 shrink-0">
            <x-per-page-dropdown :per-page="$perPage ?? 10" id="pengumuman-rt-per-page" align="left" />
            <button type="button"
                    onclick="document.getElementById('buat-pengumuman-modal').classList.remove('hidden')"
                    class="clay-btn-green px-4 py-2 text-xs font-bold text-white shadow-sm shrink-0 whitespace-nowrap inline-flex items-center justify-center cursor-pointer">
                + Terbitkan Pengumuman RT
            </button>
        </div>
    </section>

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

                    @if ($rtWilayah && $item->wilayah_id === $rtWilayah->id)
                        <div class="flex items-center gap-3">
                            <button type="button"
                                    onclick="openEditPengumumanModal(@js(route('admin-rt.pengumuman.update', $item)), @js($item->judul), @js($item->jenis), @js($item->isi))"
                                    class="text-[#1B4332] font-bold hover:underline cursor-pointer">
                                Edit
                            </button>
                            <form action="{{ route('admin-rt.pengumuman.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?')" class="m-0">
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
                <p class="text-xs text-[#60776C] mt-1">Terbitkan pengumuman resmi RT untuk memberi informasi ke warga.</p>
            </div>
        @endforelse
    </section>

    <div>
        {{ $pengumumans->links() }}
    </div>
</div>

<!-- Modal Terbitkan Pengumuman -->
<div id="buat-pengumuman-modal" class="hidden fixed inset-0 z-[1200] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-lg p-6 sm:p-7 space-y-5 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3.5 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Warta Wilayah</span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">Terbitkan Pengumuman RT {{ $rtNomor }}</h3>
            </div>
            <button type="button" onclick="document.getElementById('buat-pengumuman-modal').classList.add('hidden')" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        <form action="{{ route('admin-rt.pengumuman.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Judul Pengumuman</label>
                <input type="text" name="judul" required placeholder="Contoh: Jadwal Kerja Bakti RT {{ $rtNomor }}"
                       class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-2.5 text-xs font-semibold text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30">
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Jenis Pengumuman</label>
                <input type="hidden" name="jenis" id="pengumuman-jenis-input" value="informasi">
                <div class="relative">
                    <button type="button"
                            onclick="toggleClayFilter('pengumuman-jenis-menu', event)"
                            class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl">
                        <span id="pengumuman-jenis-label">Informasi</span>
                        <svg id="pengumuman-jenis-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="pengumuman-jenis-menu"
                         data-clay-dropdown
                         data-clay-chevron="pengumuman-jenis-chevron"
                         class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] space-y-1">
                        @foreach (['informasi' => 'Informasi', 'kegiatan' => 'Kegiatan', 'imbauan' => 'Imbauan', 'darurat' => 'Darurat'] as $jKey => $jLabel)
                            <button type="button"
                                    data-value="{{ $jKey }}"
                                    onclick="selectClayFormOption('pengumuman-jenis-input', 'pengumuman-jenis-label', 'pengumuman-jenis-menu', '{{ $jKey }}', '{{ $jLabel }}')"
                                    class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left {{ $jKey === 'informasi' ? 'is-selected' : '' }}">
                                <span>{{ $jLabel }}</span>
                                <span data-check class="text-[#1B4332] {{ $jKey === 'informasi' ? '' : 'hidden' }}">✓</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Isi Pengumuman</label>
                <textarea name="isi" rows="4" required placeholder="Tuliskan informasi lengkap untuk warga RT..."
                          class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-3 text-xs font-medium text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30 resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-[#E3DDD1]">
                <button type="button" onclick="document.getElementById('buat-pengumuman-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Terbitkan Sekarang</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Pengumuman -->
<div id="edit-pengumuman-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4"
     onclick="if (event.target === this) this.classList.add('hidden')">
    <div class="clay-card-content w-full max-w-lg p-6 sm:p-7 space-y-5 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3.5 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Warta Wilayah</span>
                <h3 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">Edit Pengumuman RT {{ $rtNomor }}</h3>
            </div>
            <button type="button" onclick="document.getElementById('edit-pengumuman-modal').classList.add('hidden')" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        <form id="edit-pengumuman-form" action="" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Judul Pengumuman</label>
                <input type="text" name="judul" id="edit-pengumuman-judul" required
                       class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-2.5 text-xs font-semibold text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30">
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Jenis Pengumuman</label>
                <input type="hidden" name="jenis" id="edit-pengumuman-jenis-input" value="informasi">
                <div class="relative">
                    <button type="button"
                            onclick="toggleClayFilter('edit-pengumuman-jenis-menu', event)"
                            class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between text-xs font-bold text-[#142D21] rounded-2xl cursor-pointer">
                        <span id="edit-pengumuman-jenis-label">Informasi</span>
                        <svg id="edit-pengumuman-jenis-chevron" class="w-4 h-4 text-[#52665B] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="edit-pengumuman-jenis-menu"
                         data-clay-dropdown
                         data-clay-chevron="edit-pengumuman-jenis-chevron"
                         class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] space-y-1">
                        @foreach (['informasi' => 'Informasi', 'kegiatan' => 'Kegiatan', 'imbauan' => 'Imbauan', 'darurat' => 'Darurat'] as $jKey => $jLabel)
                            <button type="button"
                                    data-value="{{ $jKey }}"
                                    onclick="selectClayFormOption('edit-pengumuman-jenis-input', 'edit-pengumuman-jenis-label', 'edit-pengumuman-jenis-menu', '{{ $jKey }}', '{{ $jLabel }}')"
                                    class="clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] text-left">
                                <span>{{ $jLabel }}</span>
                                <span data-check class="text-[#1B4332] hidden">✓</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Isi Pengumuman</label>
                <textarea name="isi" id="edit-pengumuman-isi" rows="4" required
                          class="w-full bg-[#E6E1D6] rounded-2xl px-4 py-3 text-xs font-medium text-[#122A1E] placeholder-[#798D82] shadow-[inset_2.5px_2.5px_6px_rgba(150,140,125,0.38),inset_-2px_-2px_5px_rgba(255,255,255,0.9)] border border-white/60 focus:outline-none focus:ring-2 focus:ring-[#245640]/30 resize-none"></textarea>
            </div>

            <div class="flex justify-end gap-2.5 pt-2 border-t border-[#E3DDD1]">
                <button type="button" onclick="document.getElementById('edit-pengumuman-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B] cursor-pointer">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditPengumumanModal(actionUrl, judul, jenis, isi) {
        const labels = { informasi: 'Informasi', kegiatan: 'Kegiatan', imbauan: 'Imbauan', darurat: 'Darurat' };
        document.getElementById('edit-pengumuman-form').action = actionUrl;
        document.getElementById('edit-pengumuman-judul').value = judul || '';
        document.getElementById('edit-pengumuman-isi').value = isi || '';
        selectClayFormOption(
            'edit-pengumuman-jenis-input',
            'edit-pengumuman-jenis-label',
            'edit-pengumuman-jenis-menu',
            jenis || 'informasi',
            labels[jenis] || 'Informasi'
        );
        document.getElementById('edit-pengumuman-modal').classList.remove('hidden');
    }
</script>
@endsection
