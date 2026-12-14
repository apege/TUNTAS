@extends('layouts.admin-rw')

@section('header-title', 'Direktori RT')
@section('search-action', route('admin-rw.direktori.index'))
@section('search-placeholder', 'Cari nomor RT atau nama pengurus...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Header Section -->
    <section class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#52665B]">TUNTAS • RW {{ $rwNomor ?? '05' }}</span>
            <h2 class="text-xl sm:text-2xl font-black text-[#122A1E] tracking-tight mt-0.5">Direktori RT</h2>
            <p class="text-xs sm:text-sm text-[#4E6457] mt-1">
                Kenali pengurus dan pantau kondisi penanganan di setiap RT.
            </p>
        </div>

        <div class="flex items-center gap-2.5">
            <span class="clay-pill px-3.5 py-2 text-xs font-extrabold text-[#142D21]">
                {{ $rtDirectory->count() }} Rukun Tetangga
            </span>
            @if ($search !== '')
                <a href="{{ route('admin-rw.direktori.index') }}" class="text-xs font-bold text-[#245640] hover:underline">
                    Reset pencarian
                </a>
            @endif
        </div>
    </section>

    <!-- Grid Kartu RT -->
    <section class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
        @forelse ($rtDirectory as $rt)
            <article class="clay-card-content p-5 flex flex-col justify-between gap-4">
                <div class="space-y-4">
                    <!-- Top Row: Badge Nomor RT & Status -->
                    <div class="flex items-center justify-between gap-2">
                        <div class="clay-icon-mint w-11 h-11 text-[#1B4332] flex items-center justify-center font-black text-sm shrink-0">
                            {{ $rt['nomor'] }}
                        </div>
                        @if ($rt['terhubung'])
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#D8F3DC] text-[#1B4332] text-[11px] font-extrabold">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#2D6A4F]"></span>
                                <span>Terhubung</span>
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[#FEF3C7] text-[#B45309] text-[11px] font-extrabold">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#D97706]"></span>
                                <span>Belum terdaftar</span>
                            </span>
                        @endif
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
                            <div class="w-9 h-9 rounded-xl bg-[#D8F3DC] text-[#1B4332] flex items-center justify-center font-black text-xs shrink-0">
                                {{ $rt['ketua_initials'] }}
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
            </article>
        @empty
            <div class="col-span-full clay-card-content p-10 text-center">
                <p class="text-sm font-bold text-[#142D21]">Tidak ada RT yang sesuai.</p>
                <p class="text-xs text-[#6A7F73] mt-1">Coba ubah kata kunci pencarian Anda.</p>
            </div>
        @endforelse
    </section>

</div>
@endsection
