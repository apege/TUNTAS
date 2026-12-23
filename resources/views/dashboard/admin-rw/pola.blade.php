@extends('layouts.admin-rw')

@section('header-title', 'Pola Berulang')
@section('search-action', route('admin-rw.laporan.index'))
@section('search-placeholder', 'Cari laporan, RT, atau kasus...')

@section('admin-rw-content')
<div class="space-y-5 xl:space-y-6">

    <!-- Header Section -->
    <section class="space-y-1.5">
        <p class="text-xs sm:text-sm text-[#4E6457]">
            Bedakan laporan duplikat dari masalah yang benar-benar kembali muncul setelah ditangani.
        </p>
        <p class="text-[11px] text-[#6A7F73] flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-[#2D6A4F] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
            </svg>
            <span>Rekomendasi berbasis aturan. Periksa data sebelum menentukan tindak lanjut.</span>
        </p>
    </section>

    <!-- Rule & Filter Bar -->
    <section class="clay-card-content p-4 sm:p-5 bg-[#E8F1EC]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-xs font-semibold text-[#1B4332]">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
            </svg>
            <span>Minimal dua kasus pernah selesai, dengan laporan di bulan berbeda.</span>
        </div>

        <form action="{{ route('admin-rw.pola.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5 shrink-0 m-0">
            <select name="rt" onchange="this.form.submit()" class="neu-search-input px-3.5 py-2 text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                <option value="semua">Semua RT</option>
                @foreach ($rtList as $rt)
                    <option value="{{ $rt->id }}" {{ $activeRt === $rt->id ? 'selected' : '' }}>RT {{ $rt->nomor }}</option>
                @endforeach
            </select>

            <select name="periode" onchange="this.form.submit()" class="neu-search-input px-3.5 py-2 text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                <option value="30" {{ $periode === 30 ? 'selected' : '' }}>30 hari</option>
                <option value="60" {{ $periode === 60 ? 'selected' : '' }}>60 hari</option>
                <option value="90" {{ $periode === 90 ? 'selected' : '' }}>90 hari</option>
            </select>
        </form>
    </section>

    <!-- Daftar Pola Berulang / Empty State -->
    @if ($polaBerulang->isEmpty())
        <section class="clay-card-content p-10 sm:p-12 text-center space-y-2">
            <div class="w-11 h-11 mx-auto rounded-2xl bg-[#E8F1EC] text-[#2D6A4F] flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                </svg>
            </div>
            <h3 class="text-sm sm:text-base font-extrabold text-[#122A1E] pt-1">Belum ditemukan pola yang memenuhi kriteria.</h3>
            <p class="text-xs text-[#6A7F73] max-w-lg mx-auto leading-relaxed">
                Pilih periode 60 atau 90 hari untuk meninjau riwayat yang lebih panjang. Banyak laporan dalam satu kejadian tidak otomatis berarti masalah berulang.
            </p>
        </section>
    @else
        <section class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            @foreach ($polaBerulang as $pola)
                <article class="clay-card-content p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 text-xs font-extrabold text-[#122A1E]">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $pola['kategori_warna'] }}"></span>
                            <span>{{ $pola['kategori_nama'] }}</span>
                        </span>
                        <span class="px-2.5 py-1 rounded-full bg-[#FEF3C7] text-[#B45309] text-[11px] font-extrabold whitespace-nowrap shrink-0">
                            {{ $pola['jumlah_kasus'] }} kasus selesai
                        </span>
                    </div>
                    <p class="text-xs text-[#4E6457]">
                        Muncul di {{ $pola['jumlah_bulan'] }} bulan berbeda pada wilayah {{ $pola['rt_terdampak'] ?: 'RW '.$rwNomor }}.
                    </p>
                    <p class="text-[11px] text-[#6A7F73]">Terakhir tercatat {{ $pola['terakhir'] }}</p>
                </article>
            @endforeach
        </section>
    @endif

    <!-- Rencana Pencegahan -->
    <section class="clay-card-content p-5 sm:p-6">
        <div class="flex items-center justify-between gap-2">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#52665B]">DARI TEMUAN MENJADI LANGKAH NYATA</span>
                <div class="flex items-center gap-2 mt-0.5">
                    <h3 class="text-base sm:text-lg font-extrabold text-[#122A1E]">Rencana Pencegahan</h3>
                    <span class="px-2 py-0.5 rounded-full bg-[#E8F1EC] text-[#1B4332] text-xs font-extrabold">{{ $polaBerulang->count() }}</span>
                </div>
            </div>
        </div>
        <p class="text-xs text-[#6A7F73] mt-2">
            @if ($polaBerulang->isEmpty())
                Belum ada rencana pencegahan yang perlu dibuat karena belum ada pola berulang yang terdeteksi.
            @else
                Prioritaskan inspeksi berkala dan koordinasi lintas RT pada kategori di atas untuk mencegah laporan berulang.
            @endif
        </p>
    </section>

</div>
@endsection
