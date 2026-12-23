@extends('layouts.petugas')

@section('header-title', 'Tugas Saya')
@section('search-action', route('petugas.tugas'))
@section('search-placeholder', 'Cari tugas atau lokasi...')

@section('petugas-content')
@php
    $totalTugas = method_exists($daftarTugas ?? null, 'total') ? $daftarTugas->total() : ($daftarTugas ?? collect())->count();
    $statusOptions = [
        '' => 'Semua Status',
        'ditugaskan' => 'Ditugaskan',
        'dikerjakan' => 'Sedang Dikerjakan',
    ];
    $activeStatusLabel = $statusOptions[$statusFilter ?? ''] ?? 'Semua Status';
@endphp

    <p class="text-xs sm:text-sm text-[#5B6D63] mb-5 xl:mb-6">
        Lihat penugasan, periksa lokasi, dan laporkan perkembangan pekerjaan.
    </p>

    <!-- Main Card -->
    <section class="clay-card-content p-5 sm:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-5 border-b border-[#E3DDD1]">
            <div>
                <span class="block text-[10px] sm:text-[11px] font-extrabold uppercase tracking-wider text-[#63796E]">
                    Penugasan Tim Kebersihan
                </span>
                <h2 class="text-base sm:text-lg font-black text-[#122A1E] mt-0.5">
                    {{ $totalTugas }} Tugas Aktif
                </h2>
            </div>

            <!-- Custom Claymorphism Status Filter & Per-Page Dropdown -->
            <div class="flex flex-wrap items-center gap-2.5">
                @if (! empty($search) || ! empty($statusFilter))
                    <a href="{{ route('petugas.tugas', ($perPage ?? 10) !== 10 ? ['per_page' => $perPage] : []) }}"
                       class="text-xs font-bold text-[#245640] hover:underline">Reset filter</a>
                @endif

                <div class="relative shrink-0">
                    <button type="button"
                            onclick="togglePerPageDropdown('petugas-tugas-status-menu', event)"
                            class="clay-select-trigger px-3.5 py-2.5 sm:py-2 flex items-center gap-2 text-xs font-bold text-[#142D21] whitespace-nowrap cursor-pointer">
                        <span>{{ $activeStatusLabel }}</span>
                        <svg id="petugas-tugas-status-chevron" class="w-3.5 h-3.5 text-[#52665B] shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div id="petugas-tugas-status-menu"
                         data-clay-dropdown
                         data-clay-chevron="petugas-tugas-status-chevron"
                         class="clay-dropdown-panel hidden absolute right-0 mt-2 w-44 p-2 z-[1050] space-y-1">
                        @foreach ($statusOptions as $optKey => $optLabel)
                            <a href="{{ route('petugas.tugas', array_filter(['status' => $optKey !== '' ? $optKey : null, 'per_page' => ($perPage ?? 10) !== 10 ? $perPage : null, 'q' => ! empty($search) ? $search : null])) }}"
                               class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ ($statusFilter ?? '') === $optKey ? 'is-selected' : '' }}">
                                <span>{{ $optLabel }}</span>
                                @if (($statusFilter ?? '') === $optKey)
                                    <span class="text-[#1B4332]">✓</span>
                                @endif
                            </a>
                        @endforeach
                    </div>
                </div>

                <x-per-page-dropdown :per-page="$perPage ?? 10" id="petugas-tugas-per-page" />
            </div>
        </div>

        @if (($daftarTugas ?? collect())->isEmpty())
            <div class="py-16 px-4 text-center">
                <div class="w-14 h-14 mx-auto mb-3 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] shadow-sm border border-white">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <h3 class="text-sm sm:text-base font-extrabold text-[#122A1E]">Tidak ada tugas yang sesuai.</h3>
                <p class="text-xs text-[#6A7F73] mt-1 max-w-sm mx-auto">
                    Periksa kembali nanti atau sesuaikan pencarian dan filter.
                </p>
            </div>
        @else
            <div class="space-y-3">
                @foreach ($daftarTugas as $penugasan)
                    @php
                        $kasus = $penugasan->kasus;
                        $prioritas = $kasus?->prioritas ?? 'sedang';
                        $prioritasBadge = match ($prioritas) {
                            'mendesak', 'darurat', 'tinggi' => 'bg-[#FEE2E2] text-[#991B1B]',
                            'sedang' => 'bg-[#FEF3C7] text-[#B45309]',
                            default => 'bg-[#D8F3DC] text-[#1B4332]',
                        };
                        $statusBadge = match ($penugasan->status) {
                            'dikerjakan', 'diproses', 'diterima' => 'bg-[#DBEAFE] text-[#1D4ED8]',
                            default => 'bg-[#EFECE5] text-[#3B5246]',
                        };
                        $statusLabel = match ($penugasan->status) {
                            'dikerjakan', 'diproses', 'diterima' => 'Sedang Dikerjakan',
                            default => 'Ditugaskan',
                        };
                        $isWorking = in_array($penugasan->status, ['dikerjakan', 'diproses', 'diterima'], true);
                    @endphp
                    <div role="button"
                         tabindex="0"
                         onclick="openPetugasTaskModal('{{ $penugasan->id }}')"
                         onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); openPetugasTaskModal('{{ $penugasan->id }}'); }"
                         class="clay-item-card p-4 sm:p-5 cursor-pointer {{ $isWorking ? 'ring-1 ring-[#93C5FD] border-l-4 border-l-[#2563EB]' : '' }}">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($kasus?->kode)
                                    <span class="text-[11px] font-black text-[#1E3A2B] font-mono tracking-tight bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 shrink-0 whitespace-nowrap">
                                        {{ $kasus->kode }}
                                    </span>
                                @endif
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $prioritasBadge }} shrink-0 whitespace-nowrap">
                                    Prioritas {{ ucfirst($prioritas) }}
                                </span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $statusBadge }} shrink-0 whitespace-nowrap">
                                    {{ $statusLabel }}
                                </span>
                            </div>
                            <span class="text-[11px] font-semibold text-[#687C71] shrink-0 whitespace-nowrap">
                                {{ optional($penugasan->ditugaskan_at)?->locale('id')->diffForHumans() ?? 'Baru saja' }}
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
                        <div class="flex flex-wrap items-center justify-between gap-2 mt-3 pt-2.5 border-t border-[#E3DDD1]">
                            <span class="text-[11px] font-semibold text-[#60776C]">
                                Klik kartu untuk lihat peta lokasi &amp; linimasa
                            </span>
                            <div class="flex flex-wrap items-center gap-2" onclick="event.stopPropagation()">
                                @if ($penugasan->status === 'ditugaskan')
                                    <form action="{{ route('petugas.tugas.status', $penugasan) }}" method="POST" class="inline m-0">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="dikerjakan">
                                        <button type="submit" class="clay-btn-green px-3.5 py-1.5 text-[11px] font-bold text-white cursor-pointer">
                                            Terima &amp; Kerjakan
                                        </button>
                                    </form>
                                @else
                                    <button type="button"
                                            onclick="openPetugasTaskModal('{{ $penugasan->id }}', 'complete')"
                                            class="clay-btn-green px-3.5 py-1.5 text-[11px] font-bold text-white cursor-pointer">
                                        Konfirmasi Tugas Selesai
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            @if (method_exists($daftarTugas, 'hasPages') && $daftarTugas->hasPages())
                <div class="pt-4">
                    {{ $daftarTugas->links() }}
                </div>
            @endif
        @endif
    </section>

    <x-petugas-task-modal :tugas-detail-map="$tugasDetailMap ?? []" />
@endsection
