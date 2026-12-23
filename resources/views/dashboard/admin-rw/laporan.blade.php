@extends('layouts.admin-rw')

@section('header-title', 'Laporan Masuk')
@section('search-action', route('admin-rw.laporan.index'))
@section('search-placeholder', 'Cari kode, judul, atau lokasi...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Filter Bar -->
    <section class="clay-card-content p-3.5 sm:p-5 flex flex-col xl:flex-row xl:items-center justify-between gap-3">
        <!-- Status Tabs -->
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar xl:overflow-visible">
            @php
                $tabs = [
                    'semua' => 'Semua (' . ($tabCounts['semua'] ?? 0) . ')',
                    'baru' => 'Menunggu Verifikasi (' . ($tabCounts['baru'] ?? 0) . ')',
                    'diverifikasi' => 'Diverifikasi (' . ($tabCounts['diverifikasi'] ?? 0) . ')',
                    'ditolak' => 'Ditolak (' . ($tabCounts['ditolak'] ?? 0) . ')',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin-rw.laporan.index', array_filter(['status' => $key !== 'semua' ? $key : null, 'rt' => $activeRt !== 'semua' ? $activeRt : null, 'kategori' => $activeKategori !== 'semua' ? $activeKategori : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3 py-1.5 rounded-2xl text-[11px] font-bold whitespace-nowrap shrink-0 transition-all {{ $activeStatus === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Dropdown Filters: RT, Kategori & Per Page -->
        <div class="flex flex-wrap items-center gap-2 sm:gap-2.5 shrink-0">
            <form action="{{ route('admin-rw.laporan.index') }}" method="GET" class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2 sm:gap-2.5 w-full sm:w-auto m-0">
                <input type="hidden" name="status" value="{{ $activeStatus }}">
                @if (($perPage ?? 10) !== 10)
                    <input type="hidden" name="per_page" value="{{ $perPage }}">
                @endif
                @if ($search !== '')
                    <input type="hidden" name="q" value="{{ $search }}">
                @endif

                <select name="rt" onchange="this.form.submit()" class="w-full sm:w-auto neu-search-input px-3 py-2 text-[11px] sm:text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                    <option value="semua">Semua RT</option>
                    @foreach ($rtList as $rt)
                        <option value="{{ $rt->id }}" {{ $activeRt === $rt->id ? 'selected' : '' }}>RT {{ $rt->nomor }}</option>
                    @endforeach
                </select>

                <select name="kategori" onchange="this.form.submit()" class="w-full sm:w-auto neu-search-input px-3 py-2 text-[11px] sm:text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                    <option value="semua">Semua Kategori</option>
                    @foreach ($kategoris as $kat)
                        <option value="{{ $kat->id }}" {{ $activeKategori === $kat->id ? 'selected' : '' }}>{{ $kat->nama }}</option>
                    @endforeach
                </select>
            </form>

            <x-per-page-dropdown :per-page="$perPage ?? 10" id="lap-rw-per-page" />

            @if ($activeStatus !== 'semua' || $activeRt !== 'semua' || $activeKategori !== 'semua' || $search !== '')
                <a href="{{ route('admin-rw.laporan.index') }}" class="text-xs font-bold text-[#245640] hover:underline ml-auto sm:ml-0">Reset filter</a>
            @endif
        </div>
    </section>

    <!-- Daftar Laporan (Mobile Card + Desktop Tabel) -->
    <section class="clay-card-content p-3.5 sm:p-5">
        @if ($laporans->isNotEmpty())
            <!-- Mobile Card View -->
            <div class="md:hidden space-y-3">
                @foreach ($laporans as $lap)
                    <article class="clay-item-card p-3.5 space-y-2.5 overflow-hidden">
                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 shrink-0">
                                    {{ $lap->kode }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E8F1EC] text-[#1B4332] shrink-0">
                                    RT {{ $lap->wilayah?->nomor ?? '01' }}
                                </span>
                            </div>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $lap->status_badge['bg'] }} {{ $lap->status_badge['text'] }}">
                                <span>{{ $lap->status_label }}</span>
                            </span>
                        </div>

                        <div>
                            <h3 class="text-xs font-extrabold text-[#122A1E] leading-snug">{{ $lap->judul }}</h3>
                            <span class="inline-flex items-center gap-1.5 text-[11px] text-[#60776C] mt-1">
                                <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $lap->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                <span>{{ $lap->kategori?->nama ?? 'Umum' }}</span>
                            </span>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-[#E6E0D4] text-[11px] text-[#60776C]">
                            <div class="min-w-0 truncate">
                                <span class="font-semibold text-[#3B5246]">{{ $lap->pelapor?->nama ?? 'Warga' }}</span>
                                <span class="mx-1">•</span>
                                <span>{{ $lap->created_at?->locale('id')->diffForHumans() }}</span>
                            </div>
                            @if ($lap->status_penerimaan === 'baru')
                                <button type="button"
                                        onclick="openVerifikasiModal('{{ $lap->id }}', @js($lap->kode), @js($lap->judul))"
                                        class="clay-btn-green px-3 py-1.5 text-[10px] font-bold text-white shadow-xs shrink-0 cursor-pointer">
                                    Verifikasi
                                </button>
                            @elseif ($lap->kasus)
                                <a href="{{ route('admin-rw.kasus.index', ['q' => $lap->kasus->kode]) }}"
                                   class="clay-pill px-2.5 py-1 text-[10px] font-bold text-[#1B4332] shrink-0">
                                    {{ $lap->kasus->kode }}
                                </a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Desktop Table View -->
            <div class="hidden md:block overflow-x-auto no-scrollbar lg:overflow-visible">
                <table class="w-full table-fixed text-left border-collapse min-w-[820px]">
                    <thead>
                        <tr class="border-b border-[#E3DDD1] text-[11px] font-bold text-[#6B8074]">
                            <th class="w-[13%] py-3 pr-2 whitespace-nowrap">ID Laporan</th>
                            <th class="w-[23%] py-3 px-2">Judul &amp; Kategori</th>
                            <th class="w-[8%] py-3 px-2 whitespace-nowrap">Wilayah</th>
                            <th class="w-[14%] py-3 px-2 whitespace-nowrap">Pelapor</th>
                            <th class="w-[13%] py-3 px-2 whitespace-nowrap">Tanggal</th>
                            <th class="w-[16%] py-3 px-3 text-center whitespace-nowrap">Status</th>
                            <th class="w-[13%] py-3 pl-3 pr-2 text-center whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#ECE7DC] text-xs">
                        @foreach ($laporans as $lap)
                            <tr class="hover:bg-[#F7F4ED]/70 transition-colors">
                                <td class="py-3.5 pr-2 whitespace-nowrap">
                                    <span class="font-mono text-[10px] font-black text-[#1E3A2B] bg-[#EFECE5] px-1.5 py-1 rounded-md border border-white/70 inline-block max-w-full truncate">
                                        {{ $lap->kode }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-2">
                                    <p class="font-extrabold text-[#122A1E] truncate">{{ $lap->judul }}</p>
                                    <span class="inline-flex items-center gap-1.5 text-[11px] text-[#60776C] mt-0.5 max-w-full">
                                        <span class="w-2 h-2 rounded-full shrink-0" style="background-color: {{ $lap->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                        <span class="truncate">{{ $lap->kategori?->nama ?? 'Umum' }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 px-2 whitespace-nowrap">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E8F1EC] text-[#1B4332]">
                                        RT {{ $lap->wilayah?->nomor ?? '01' }}
                                    </span>
                                </td>
                                <td class="py-3.5 px-2 text-[11px] text-[#3B5246] font-semibold">
                                    <span class="block truncate">{{ $lap->pelapor?->nama ?? 'Warga' }}</span>
                                </td>
                                <td class="py-3.5 px-2 whitespace-nowrap text-[11px] text-[#60776C]">
                                    {{ $lap->created_at?->locale('id')->diffForHumans() }}
                                </td>
                                <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                    <span class="w-full px-2.5 py-1.5 rounded-full text-[10px] font-extrabold inline-flex items-center justify-center border border-white/80 shadow-[0_4px_10px_-2px_rgba(135,120,100,0.18),inset_1.5px_1.5px_3px_rgba(255,255,255,0.85),inset_-1.5px_-2px_4px_rgba(0,0,0,0.06)] {{ $lap->status_badge['bg'] }} {{ $lap->status_badge['text'] }}">
                                        <span class="truncate">{{ $lap->status_label }}</span>
                                    </span>
                                </td>
                                <td class="py-3.5 pl-3 pr-2 text-center whitespace-nowrap">
                                    @if ($lap->status_penerimaan === 'baru')
                                        <button type="button"
                                                onclick="openVerifikasiModal('{{ $lap->id }}', @js($lap->kode), @js($lap->judul))"
                                                class="clay-btn-green px-3 py-1.5 text-[10px] xl:text-[11px] font-bold text-white shadow-xs cursor-pointer">
                                            Verifikasi
                                        </button>
                                    @elseif ($lap->kasus)
                                        <a href="{{ route('admin-rw.kasus.index', ['q' => $lap->kasus->kode]) }}"
                                           class="clay-pill px-2.5 py-1 text-[10px] font-bold text-[#1B4332] inline-block">
                                            {{ $lap->kasus->kode }}
                                        </a>
                                    @else
                                        <span class="text-[11px] text-[#6A7F73]">-</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="p-8 text-center">
                <h3 class="text-base font-black text-[#142D21]">Tidak ada laporan ditemukan</h3>
                <p class="text-xs text-[#60776C] mt-1">Coba ubah filter status, RT, atau kata kunci pencarian.</p>
            </div>
        @endif
    </section>

    <div>
        {{ $laporans->links() }}
    </div>
</div>

<!-- Modal Verifikasi Laporan -->
<div id="verifikasi-modal" class="hidden fixed inset-0 z-[1200] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#E3DDD1]">
            <div>
                <span id="modal-lap-kode" class="text-[11px] font-mono font-black text-[#245640]">LAP-...</span>
                <h3 id="modal-lap-judul" class="text-base font-black text-[#122A1E] mt-0.5">Verifikasi Laporan</h3>
            </div>
            <button type="button" onclick="closeVerifikasiModal()" class="clay-pill w-8 h-8 shrink-0 flex items-center justify-center text-xs font-bold text-[#52665B] cursor-pointer">✕</button>
        </div>

        <form id="verifikasi-form" method="POST" action="" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Keputusan Verifikasi</label>
                <div class="grid grid-cols-2 gap-2.5">
                    <label class="clay-item-card p-3 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="aksi" value="terima" checked onchange="toggleTindakanKasus(true)" class="text-[#1B4332]">
                        <span class="text-xs font-bold text-[#166534]">Terima &amp; Verifikasi</span>
                    </label>
                    <label class="clay-item-card p-3 flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="aksi" value="tolak" onchange="toggleTindakanKasus(false)" class="text-[#B91C1C]">
                        <span class="text-xs font-bold text-[#B91C1C]">Tolak Laporan</span>
                    </label>
                </div>
            </div>

            <div id="tindakan-kasus-wrap" class="space-y-3">
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Tindak Lanjut Kasus</label>
                    <select name="tindakan_kasus" id="tindakan_kasus_select" onchange="toggleGabungKasusSelect()" class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                        <option value="buat_kasus">Buat Kasus Baru Otomatis dari Laporan Ini</option>
                        <option value="gabung_kasus">Gabungkan ke Kasus Aktif yang Sudah Ada</option>
                        <option value="tanpa_kasus">Verifikasi Saja (Tautkan Nanti)</option>
                    </select>
                </div>

                <div id="gabung-kasus-select-wrap" class="hidden">
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Pilih Kasus Aktif</label>
                    <select name="kasus_id" class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                        <option value="">-- Pilih Kasus --</option>
                        @foreach ($kasusAktifList as $k)
                            <option value="{{ $k->id }}">{{ $k->kode }} — {{ $k->judul }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Catatan Pemeriksa (Opsional)</label>
                <textarea name="catatan" rows="3" placeholder="Tuliskan catatan verifikasi atau alasan penolakan..." class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl"></textarea>
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeVerifikasiModal()" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B]">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm">Simpan Keputusan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openVerifikasiModal(id, kode, judul) {
        const modal = document.getElementById('verifikasi-modal');
        const form = document.getElementById('verifikasi-form');
        document.getElementById('modal-lap-kode').textContent = kode;
        document.getElementById('modal-lap-judul').textContent = judul;
        form.action = '/admin-rw/laporan/' + id + '/verifikasi';
        modal.classList.remove('hidden');
    }

    function closeVerifikasiModal() {
        document.getElementById('verifikasi-modal').classList.add('hidden');
    }

    function toggleTindakanKasus(show) {
        document.getElementById('tindakan-kasus-wrap').classList.toggle('hidden', !show);
    }

    function toggleGabungKasusSelect() {
        const val = document.getElementById('tindakan_kasus_select').value;
        document.getElementById('gabung-kasus-select-wrap').classList.toggle('hidden', val !== 'gabung_kasus');
    }
</script>
@endpush
@endsection
