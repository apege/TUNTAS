@extends('layouts.admin-rw')

@section('header-title', 'Analitik RW')
@section('search-action', route('admin-rw.laporan.index'))
@section('search-placeholder', 'Cari laporan, RT, atau kasus...')

@section('admin-rw-content')
<div class="space-y-5 xl:space-y-6">

    <!-- Header Section + Period Filter + Export CSV -->
    <section class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#52665B]">TUNTAS • RW {{ $rwNomor ?? '05' }}</span>
            <h2 class="text-xl sm:text-2xl font-black text-[#122A1E] tracking-tight mt-0.5">Analitik Lingkungan</h2>
            <p class="text-xs sm:text-sm text-[#4E6457] mt-1">
                Evaluasi laporan dan penanganan masalah untuk lingkungan yang lebih baik.
            </p>
        </div>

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
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Tren Laporan Masuk -->
        <div class="lg:col-span-7 clay-card-content p-5 sm:p-6 flex flex-col justify-between">
            <div class="flex items-start justify-between gap-2 mb-5">
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#52665B]">PERKEMBANGAN LAPORAN</span>
                    <h3 class="text-base sm:text-lg font-extrabold text-[#122A1E] mt-0.5">Tren Laporan Masuk</h3>
                </div>
                <span class="text-xs font-semibold text-[#6A7F73]">{{ $periode }} hari terakhir</span>
            </div>

            <div class="grid grid-cols-4 gap-3 sm:gap-4 items-end h-44 pt-4 pb-2 border-b border-[#E6E0D4]">
                @foreach ($trenMingguan as $bucket)
                    @php
                        $heightPct = $bucket['jumlah'] > 0 ? max(16, (int) round(($bucket['jumlah'] / $maxTren) * 100)) : 6;
                    @endphp
                    <div class="flex flex-col items-center justify-end h-full gap-2">
                        <span class="text-xs font-extrabold text-[#122A1E]">{{ $bucket['jumlah'] }}</span>
                        <div class="w-10 sm:w-12 rounded-t-xl bg-[#2D6A4F]/85 transition-all duration-500" style="height: {{ $heightPct }}%"></div>
                    </div>
                @endforeach
            </div>
            <div class="grid grid-cols-4 gap-3 sm:gap-4 pt-2.5 text-center">
                @foreach ($trenMingguan as $bucket)
                    <span class="text-[10px] sm:text-[11px] font-semibold text-[#6A7F73]">{{ $bucket['label'] }}</span>
                @endforeach
            </div>

            <p class="text-[11px] text-[#6A7F73] mt-4">
                Jumlah laporan berdasarkan tanggal pengajuan pada periode terpilih.
            </p>
        </div>

        <!-- Jenis Permasalahan -->
        <div class="lg:col-span-5 clay-card-content p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-[#52665B]">SEBARAN KATEGORI</span>
                <h3 class="text-base sm:text-lg font-extrabold text-[#122A1E] mt-0.5 mb-4">Jenis Permasalahan</h3>

                <div class="space-y-3.5">
                    @foreach ($sebaranKategori as $kat)
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="font-bold text-[#142D21]">{{ $kat['nama'] }}</span>
                                <span class="font-extrabold text-[#122A1E]">{{ $kat['jumlah'] }} laporan</span>
                            </div>
                            <div class="w-full h-2 rounded-full bg-[#E3DDD1] overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500"
                                     style="width: {{ max($kat['persen'], $kat['jumlah'] > 0 ? 8 : 0) }}%; background-color: {{ $kat['warna'] }}"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <p class="text-[11px] text-[#6A7F73] mt-5">
                Proporsi terhadap {{ $analitikStats['diterima'] }} laporan terpilih.
            </p>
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

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-[#E6E0D4] text-[11px] font-extrabold text-[#6A7F73]">
                        <th class="py-3 pr-4">Tim Pelaksana</th>
                        <th class="py-3 px-4">Kasus Ditugaskan</th>
                        <th class="py-3 px-4">Sedang Diproses</th>
                        <th class="py-3 px-4">Selesai</th>
                        <th class="py-3 pl-4">Tingkat Penyelesaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EFEAE0] text-xs">
                    @forelse ($timPelaksana as $tim)
                        <tr>
                            <td class="py-3.5 pr-4 font-bold text-[#122A1E]">{{ $tim['nama'] }}</td>
                            <td class="py-3.5 px-4 font-semibold text-[#3B5246]">{{ $tim['ditugaskan'] }}</td>
                            <td class="py-3.5 px-4 font-semibold text-[#3B5246]">{{ $tim['diproses'] }}</td>
                            <td class="py-3.5 px-4 font-semibold text-[#3B5246]">{{ $tim['selesai'] }}</td>
                            <td class="py-3.5 pl-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-24 h-2 rounded-full bg-[#E3DDD1] overflow-hidden">
                                        <div class="h-full rounded-full bg-[#2D6A4F]" style="width: {{ $tim['persen'] }}%"></div>
                                    </div>
                                    <span class="font-bold text-[#122A1E]">{{ $tim['persen'] }}%</span>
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
