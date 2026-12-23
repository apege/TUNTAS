@extends('layouts.petugas')

@section('header-title', 'Riwayat Pekerjaan')
@section('search-action', route('petugas.riwayat'))
@section('search-placeholder', 'Cari tugas atau lokasi...')

@section('petugas-content')
@php
    $totalRiwayat = method_exists($riwayatTugas ?? null, 'total') ? $riwayatTugas->total() : ($riwayatTugas ?? collect())->count();
@endphp

    <p class="text-xs sm:text-sm text-[#5B6D63] mb-5 xl:mb-6">
        Hasil yang dikirim untuk verifikasi dan pekerjaan yang telah dikonfirmasi warga.
    </p>

    <!-- Main Card -->
    <section class="clay-card-content p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-5 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    Penugasan Tim Kebersihan
                </span>
                <h2 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                    {{ $totalRiwayat }} Hasil Pekerjaan & Verifikasi
                </h2>
            </div>

            <x-per-page-dropdown :per-page="$perPage ?? 10" id="petugas-riwayat-per-page" />
        </div>

        @if (($riwayatTugas ?? collect())->isEmpty())
            <div class="py-16 px-4 text-center">
                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] shadow-sm border border-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <h3 class="text-sm sm:text-base font-extrabold text-[#122A1E]">Belum ada pekerjaan yang diselesaikan.</h3>
                <p class="text-xs text-[#6A7F73] mt-1 max-w-sm mx-auto">
                    Periksa kembali nanti atau sesuaikan pencarian dan filter.
                </p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($riwayatTugas as $penugasan)
                    @php
                        $kasus = $penugasan->kasus;
                    @endphp
                    <div role="button"
                         tabindex="0"
                         onclick="openPetugasTaskModal('{{ $penugasan->id }}')"
                         onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openPetugasTaskModal('{{ $penugasan->id }}'); }"
                         class="clay-item-card p-4 sm:p-5 cursor-pointer">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($kasus?->kode)
                                    <span class="text-[11px] font-black text-[#1E3A2B] font-mono tracking-tight bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 shrink-0 whitespace-nowrap">
                                        {{ $kasus->kode }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#D8F3DC] text-[#15803D] shrink-0 whitespace-nowrap">
                                    Selesai
                                </span>
                            </div>
                            <span class="text-[11px] font-semibold text-[#687C71] shrink-0 whitespace-nowrap">
                                {{ optional($penugasan->selesai_at ?? $penugasan->updated_at)?->locale('id')->diffForHumans() ?? 'Selesai' }}
                            </span>
                        </div>

                        @if ($kasus?->kategori)
                            <div class="mb-1.5">
                                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#4E6457]">
                                    <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $kasus->kategori->warna_peta ?? '#2D6A4F' }}"></span>
                                    <span>{{ $kasus->kategori->nama }}</span>
                                </span>
                            </div>
                        @endif

                        <h3 class="text-sm sm:text-base font-extrabold text-[#122A1E] leading-snug">
                            {{ $kasus?->judul ?? 'Penugasan Lapangan' }}
                        </h3>
                        @if (! empty($penugasan->instruksi))
                            <p class="text-xs text-[#52645B] mt-1 leading-relaxed">{{ $penugasan->instruksi }}</p>
                        @endif
                        <div class="flex items-center justify-between gap-2 mt-2.5 pt-2 border-t border-[#E3DDD1] text-[11px] font-semibold text-[#1B4332]">
                            <span>Klik untuk lihat lokasi &amp; linimasa penyelesaian</span>
                            <span>→</span>
                        </div>
                    </div>
                @endforeach
            </div>

            @if (method_exists($riwayatTugas, 'hasPages') && $riwayatTugas->hasPages())
                <div class="pt-4">
                    {{ $riwayatTugas->links() }}
                </div>
            @endif
        @endif
    </section>

    <x-petugas-task-modal :tugas-detail-map="$tugasDetailMap ?? []" />
@endsection
