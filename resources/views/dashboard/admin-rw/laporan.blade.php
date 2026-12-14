@extends('layouts.admin-rw')

@section('header-title', 'Laporan Masuk')
@section('search-action', route('admin-rw.laporan.index'))
@section('search-placeholder', 'Cari kode, judul, atau lokasi...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Filter Bar -->
    <section class="clay-card-content p-4 sm:p-5 space-y-4">
        <!-- Status Tabs -->
        <div class="flex flex-wrap items-center gap-2">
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
                   class="px-3.5 py-2 rounded-2xl text-xs font-bold transition-all {{ $activeStatus === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <!-- Dropdown Filters: RT & Kategori -->
        <form action="{{ route('admin-rw.laporan.index') }}" method="GET" class="flex flex-wrap items-center gap-3">
            <input type="hidden" name="status" value="{{ $activeStatus }}">
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif

            <select name="rt" onchange="this.form.submit()" class="neu-search-input px-3.5 py-2 text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                <option value="semua">Semua RT</option>
                @foreach ($rtList as $rt)
                    <option value="{{ $rt->id }}" {{ $activeRt === $rt->id ? 'selected' : '' }}>RT {{ $rt->nomor }}</option>
                @endforeach
            </select>

            <select name="kategori" onchange="this.form.submit()" class="neu-search-input px-3.5 py-2 text-xs font-bold text-[#142D21] rounded-xl focus:outline-none">
                <option value="semua">Semua Kategori</option>
                @foreach ($kategoris as $kat)
                    <option value="{{ $kat->id }}" {{ $activeKategori === $kat->id ? 'selected' : '' }}>{{ $kat->nama }}</option>
                @endforeach
            </select>

            @if ($activeStatus !== 'semua' || $activeRt !== 'semua' || $activeKategori !== 'semua' || $search !== '')
                <a href="{{ route('admin-rw.laporan.index') }}" class="text-xs font-bold text-[#245640] hover:underline ml-auto">Reset filter</a>
            @endif
        </form>
    </section>

    <!-- Daftar Laporan -->
    <section class="space-y-3.5">
        @forelse ($laporans as $lap)
            <article class="clay-card-content p-4 sm:p-5 transition-all">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-2 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-black text-[#1E3A2B] font-mono bg-[#EFECE5] px-2.5 py-0.5 rounded-md border border-white/70">
                                {{ $lap->kode }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#E8F1EC] text-[#1B4332]">
                                RT {{ $lap->wilayah?->nomor ?? '01' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $lap->status_badge['bg'] }} {{ $lap->status_badge['text'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $lap->status_badge['dot'] }}"></span>
                                <span>{{ $lap->status_label }}</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[#4E6457]">
                                <span class="w-2 h-2 rounded-full" style="background-color: {{ $lap->kategori?->warna_peta ?? '#2D6A4F' }}"></span>
                                <span>{{ $lap->kategori?->nama ?? 'Umum' }}</span>
                            </span>
                        </div>

                        <h3 class="text-sm sm:text-base font-black text-[#122A1E]">{{ $lap->judul }}</h3>
                        <p class="text-xs text-[#52645B] leading-relaxed">{{ $lap->uraian }}</p>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-[#60776C] pt-1">
                            <span>Pelapor: <strong class="text-[#142D21]">{{ $lap->pelapor?->nama ?? 'Warga' }}</strong></span>
                            <span>Lokasi: <strong class="text-[#142D21]">{{ $lap->lokasi_detail }}</strong>{{ $lap->blok ? ' ('.$lap->blok.')' : '' }}</span>
                            <span>Urgensi: <strong class="text-[#142D21]">{{ ucfirst($lap->urgensi) }}</strong></span>
                            <span>{{ $lap->created_at->locale('id')->diffForHumans() }}</span>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if ($lap->kasus)
                            <a href="{{ route('admin-rw.kasus.index', ['q' => $lap->kasus->kode]) }}"
                               class="clay-pill px-3.5 py-2 text-xs font-bold text-[#1B4332]">
                                Kasus: {{ $lap->kasus->kode }}
                            </a>
                        @endif

                        @if ($lap->status_penerimaan === 'baru')
                            <button type="button"
                                    onclick="openVerifikasiModal('{{ $lap->id }}', @js($lap->kode), @js($lap->judul))"
                                    class="clay-btn-green px-4 py-2 text-xs font-bold text-white shadow-sm">
                                Verifikasi Laporan
                            </button>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="clay-card-content p-10 text-center">
                <h3 class="text-base font-black text-[#142D21]">Tidak ada laporan ditemukan</h3>
                <p class="text-xs text-[#60776C] mt-1">Coba ubah filter status, RT, atau kata kunci pencarian.</p>
            </div>
        @endforelse
    </section>

    <div>
        {{ $laporans->links() }}
    </div>
</div>

<!-- Modal Verifikasi Laporan -->
<div id="verifikasi-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-lg p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#E3DDD1]">
            <div>
                <span id="modal-lap-kode" class="text-[11px] font-mono font-black text-[#245640]">LAP-...</span>
                <h3 id="modal-lap-judul" class="text-base font-black text-[#122A1E] mt-0.5">Verifikasi Laporan</h3>
            </div>
            <button type="button" onclick="closeVerifikasiModal()" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]">✕</button>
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
