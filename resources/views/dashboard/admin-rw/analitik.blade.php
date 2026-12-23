@extends('layouts.admin-rw')

@section('header-title', 'Analitik RW')
@section('search-action', route('admin-rw.laporan.index'))
@section('search-placeholder', 'Cari laporan, RT, atau kasus...')

@section('admin-rw-content')
<div class="space-y-5 xl:space-y-6">

    <!-- Header Section + Period Filter + Export CSV -->
    <section class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <p class="text-xs sm:text-sm text-[#4E6457]">
            Evaluasi laporan dan penanganan masalah untuk lingkungan yang lebih baik.
        </p>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <form action="{{ route('admin-rw.analitik.index') }}" method="GET" class="m-0">
                <select name="periode" onchange="this.form.submit()" class="neu-search-input px-3.5 py-2.5 text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                    <option value="7" {{ $periode === 7 ? 'selected' : '' }}>7 hari terakhir</option>
                    <option value="30" {{ $periode === 30 ? 'selected' : '' }}>30 hari terakhir</option>
                    <option value="90" {{ $periode === 90 ? 'selected' : '' }}>90 hari terakhir</option>
                </select>
            </form>

            <a href="{{ route('admin-rw.analitik.index', ['periode' => $periode, 'export' => 'csv']) }}"
               class="clay-btn-green inline-flex items-center gap-2 px-4 py-2.5 text-xs font-bold text-white shadow-sm">
                <span>Unduh CSV</span>
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
    </section>

    <!-- 4 Stat Cards -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 xl:gap-5">
        <!-- Laporan Diterima -->
        <div class="clay-card-stat p-4 xl:p-5 flex flex-col justify-between">
            <div class="clay-icon-mint w-10 h-10 xl:w-11 xl:h-11 text-[#1B4332] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl font-black text-[#142D21]">{{ $analitikStats['diterima'] }}</span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1">Laporan Diterima</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5">{{ $periode }} hari terakhir</p>
            </div>
        </div>

        <!-- Laporan Selesai -->
        <div class="clay-card-stat p-4 xl:p-5 flex flex-col justify-between">
            <div class="clay-icon-blue w-10 h-10 xl:w-11 xl:h-11 text-[#1D4ED8] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl font-black text-[#142D21]">{{ $analitikStats['selesai'] }}</span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1">Laporan Selesai</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5">Dari laporan pada periode terpilih</p>
            </div>
        </div>

        <!-- Belum Selesai -->
        <div class="clay-card-stat p-4 xl:p-5 flex flex-col justify-between">
            <div class="clay-icon-amber w-10 h-10 xl:w-11 xl:h-11 text-[#B45309] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl font-black text-[#142D21]">{{ $analitikStats['belum_selesai'] }}</span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1">Belum Selesai</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5">Masih memerlukan tindak lanjut</p>
            </div>
        </div>

        <!-- Tingkat Penyelesaian -->
        <div class="clay-card-stat p-4 xl:p-5 flex flex-col justify-between">
            <div class="clay-icon-emerald w-10 h-10 xl:w-11 xl:h-11 text-[#15803D] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4 xl:w-5 xl:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-3">
                <span class="block text-2xl sm:text-3xl font-black text-[#142D21]">{{ $analitikStats['tingkat_penyelesaian'] }}%</span>
                <h4 class="font-bold text-xs sm:text-sm text-[#183627] mt-1">Tingkat Penyelesaian</h4>
                <p class="text-[11px] text-[#6A7F73] mt-0.5">Laporan selesai / laporan diterima</p>
            </div>
        </div>
    </section>

    <!-- 2-Column Charts: Tren Laporan Masuk & Jenis Permasalahan -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-6">
        <!-- Left Panel (7 cols): Tren Laporan Masuk -->
        <div class="lg:col-span-7 clay-card-content p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between gap-3 pb-3.5 border-b border-[#E3DDD1]">
                <div>
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Perkembangan Laporan
                    </span>
                    <h4 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                        Tren Laporan Masuk
                    </h4>
                </div>
                <span class="text-xs font-semibold text-[#60776C]">{{ $periode }} hari terakhir</span>
            </div>

            <!-- 4-Bucket Column Chart inside Neumorphic Sunken Well -->
            <div class="clay-sunken-note p-5 mt-4 flex-1 flex flex-col justify-end rounded-3xl">
                <div class="grid grid-cols-4 gap-4 items-end h-52 border-b border-[#D7D0C3] pb-3 relative">
                    @foreach ($trenMingguan as $bucket)
                        @php
                            $heightPercent = $bucket['jumlah'] > 0 ? max((int) round(($bucket['jumlah'] / $maxTren) * 100), 14) : 6;
                        @endphp
                        <div class="flex flex-col items-center justify-end h-full gap-2">
                            <span class="neu-pill-tag px-2 py-0.5 text-[11px] font-black text-[#142D21]">{{ $bucket['jumlah'] }}</span>
                            <div class="w-full max-w-[48px] rounded-t-2xl transition-all duration-500 {{ $bucket['jumlah'] > 0 ? 'bg-gradient-to-t from-[#163B2B] via-[#245640] to-[#40916C] shadow-[inset_2px_2px_4px_rgba(255,255,255,0.45),0_8px_16px_rgba(27,67,50,0.22)] border border-white/30' : 'bg-[#D6CFC2] shadow-inner' }}"
                                 style="height: {{ $heightPercent }}%"></div>
                        </div>
                    @endforeach
                </div>
                <div class="grid grid-cols-4 gap-4 pt-3 text-center">
                    @foreach ($trenMingguan as $bucket)
                        <span class="text-[10px] sm:text-[11px] font-bold text-[#52645B] leading-tight">{{ $bucket['label'] }}</span>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Panel (5 cols): Jenis Permasalahan -->
        <div class="lg:col-span-5 clay-card-content p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div class="pb-3.5 border-b border-[#E3DDD1] mb-4">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">
                        Sebaran Kategori
                    </span>
                    <h4 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                        Jenis Permasalahan
                    </h4>
                </div>

                <div class="space-y-4">
                    @foreach ($sebaranKategori as $kat)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-bold text-[#142D21] flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full" style="background-color: {{ $kat['warna'] }}"></span>
                                    <span>{{ $kat['nama'] }}</span>
                                </span>
                                <span class="font-extrabold text-[#122A1E]">{{ $kat['jumlah'] }} laporan</span>
                            </div>
                            <div class="w-full h-3 rounded-full bg-[#E2DDD2] shadow-inner border border-white/60 overflow-hidden p-0.5">
                                <div class="h-full rounded-full transition-all duration-500 shadow-xs"
                                     style="width: {{ max($kat['persen'], $kat['jumlah'] > 0 ? 8 : 0) }}%; background-color: {{ $kat['warna'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- Ringkasan Tim Pelaksana -->
    <section class="clay-card-content p-5 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#52665B]">KOORDINASI PENANGANAN</span>
                <h3 class="text-base sm:text-lg font-extrabold text-[#122A1E] mt-0.5">Ringkasan Tim Pelaksana</h3>
            </div>
            <span class="text-[11px] font-semibold text-[#6A7F73]">Seluruh kasus · tidak mengikuti filter periode</span>
        </div>

        <!-- Mobile Card View -->
        <div class="md:hidden space-y-3">
            @forelse ($timPelaksana as $tim)
                <article class="clay-item-card p-3.5 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-xs font-extrabold text-[#122A1E] truncate">{{ $tim['nama'] }}</h4>
                        <span class="px-2 py-0.5 rounded-full bg-[#E8F1EC] text-[#1B4332] text-[10px] font-extrabold shrink-0">
                            {{ $tim['persen'] }}% selesai
                        </span>
                    </div>

                    <div class="w-full h-2 rounded-full bg-[#E3DDD1] overflow-hidden">
                        <div class="h-full rounded-full bg-[#2D6A4F]" style="width: {{ $tim['persen'] }}%"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 pt-1 text-center">
                        <div class="rounded-xl bg-[#F7F4ED] px-2 py-1.5">
                            <span class="block text-xs font-black text-[#122A1E]">{{ $tim['ditugaskan'] }}</span>
                            <span class="text-[10px] font-semibold text-[#6A7F73]">Ditugaskan</span>
                        </div>
                        <div class="rounded-xl bg-[#F7F4ED] px-2 py-1.5">
                            <span class="block text-xs font-black text-[#122A1E]">{{ $tim['diproses'] }}</span>
                            <span class="text-[10px] font-semibold text-[#6A7F73]">Diproses</span>
                        </div>
                        <div class="rounded-xl bg-[#F7F4ED] px-2 py-1.5">
                            <span class="block text-xs font-black text-[#122A1E]">{{ $tim['selesai'] }}</span>
                            <span class="text-[10px] font-semibold text-[#6A7F73]">Selesai</span>
                        </div>
                    </div>
                </article>
            @empty
                <div class="clay-item-card p-6 text-center text-xs text-[#6A7F73]">
                    Belum ada petugas/tim pelaksana terdaftar.
                </div>
            @endforelse
        </div>

        <!-- Desktop Table View -->
        <div class="hidden md:block overflow-x-auto no-scrollbar lg:overflow-visible">
            <table class="w-full table-fixed text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E6E0D4] text-[11px] font-extrabold text-[#6A7F73]">
                        <th class="w-[28%] py-3 pr-2">Tim Pelaksana</th>
                        <th class="w-[16%] py-3 px-2 text-center">Kasus Ditugaskan</th>
                        <th class="w-[16%] py-3 px-2 text-center">Sedang Diproses</th>
                        <th class="w-[14%] py-3 px-2 text-center">Selesai</th>
                        <th class="w-[26%] py-3 pl-2">Tingkat Penyelesaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFEAE0] text-xs">
                    @forelse ($timPelaksana as $tim)
                        <tr>
                            <td class="py-3.5 pr-2 font-bold text-[#122A1E] truncate">{{ $tim['nama'] }}</td>
                            <td class="py-3.5 px-2 text-center font-semibold text-[#3B5246]">{{ $tim['ditugaskan'] }}</td>
                            <td class="py-3.5 px-2 text-center font-semibold text-[#3B5246]">{{ $tim['diproses'] }}</td>
                            <td class="py-3.5 px-2 text-center font-semibold text-[#3B5246]">{{ $tim['selesai'] }}</td>
                            <td class="py-3.5 pl-2">
                                <div class="flex items-center gap-3">
                                    <div class="flex-1 max-w-24 h-2 rounded-full bg-[#E3DDD1] overflow-hidden">
                                        <div class="h-full rounded-full bg-[#2D6A4F]" style="width: {{ $tim['persen'] }}%"></div>
                                    </div>
                                    <span class="font-bold text-[#122A1E] shrink-0">{{ $tim['persen'] }}%</span>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-xs text-[#6A7F73]">
                                Belum ada petugas/tim pelaksana terdaftar.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

</div>
@endsection
