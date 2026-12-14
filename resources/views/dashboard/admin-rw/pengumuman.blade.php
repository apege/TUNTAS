@extends('layouts.admin-rw')

@section('header-title', 'Pengumuman')
@section('search-action', route('admin-rw.pengumuman.index'))
@section('search-placeholder', 'Cari judul atau isi pengumuman...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Filter & CTA Bar -->
    <section class="clay-card-content p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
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
                   class="px-3.5 py-2 rounded-2xl text-xs font-bold transition-all {{ $activeJenis === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <button type="button"
                onclick="document.getElementById('buat-pengumuman-modal').classList.remove('hidden')"
                class="clay-btn-green px-4 py-2.5 text-xs font-bold text-white shadow-sm shrink-0 self-start lg:self-auto">
            + Terbitkan Pengumuman RW
        </button>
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
                        <form action="{{ route('admin-rw.pengumuman.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-[#B91C1C] font-bold hover:underline">Hapus</button>
                        </form>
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
<div id="buat-pengumuman-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <h3 class="text-base font-black text-[#122A1E]">Terbitkan Pengumuman RW {{ $rwNomor }}</h3>
            <button type="button" onclick="document.getElementById('buat-pengumuman-modal').classList.add('hidden')" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]">✕</button>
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
@endsection
