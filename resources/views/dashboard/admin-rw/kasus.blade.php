@extends('layouts.admin-rw')

@section('header-title', 'Kelola Kasus')
@section('search-action', route('admin-rw.kasus.index'))
@section('search-placeholder', 'Cari kode atau judul kasus...')

@section('admin-rw-content')
<div class="space-y-5">

    <!-- Top Filter & Action Bar -->
    <section class="clay-card-content p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-2">
            @php
                $tabs = [
                    'semua' => 'Semua (' . ($tabCounts['semua'] ?? 0) . ')',
                    'menunggu' => 'Menunggu (' . ($tabCounts['menunggu'] ?? 0) . ')',
                    'diproses' => 'Diproses (' . ($tabCounts['diproses'] ?? 0) . ')',
                    'menunggu_konfirmasi' => 'Konfirmasi (' . ($tabCounts['menunggu_konfirmasi'] ?? 0) . ')',
                    'selesai' => 'Selesai (' . ($tabCounts['selesai'] ?? 0) . ')',
                ];
            @endphp
            @foreach ($tabs as $key => $label)
                <a href="{{ route('admin-rw.kasus.index', array_filter(['status' => $key !== 'semua' ? $key : null, 'prioritas' => $activePrioritas !== 'semua' ? $activePrioritas : null, 'q' => $search !== '' ? $search : null])) }}"
                   class="px-3.5 py-2 rounded-2xl text-xs font-bold transition-all {{ $activeStatus === $key ? 'clay-nav-active shadow-xs' : 'clay-pill text-[#3B5246] hover:text-[#122A1E]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        <button type="button"
                onclick="document.getElementById('buat-kasus-modal').classList.remove('hidden')"
                class="clay-btn-green px-4 py-2.5 text-xs font-bold text-white shadow-sm inline-flex items-center gap-2 shrink-0 self-start lg:self-auto">
            <span>+ Buat Kasus Baru</span>
        </button>
    </section>

    <!-- Daftar Kasus -->
    <section class="space-y-4">
        @forelse ($kasusList as $kasus)
            @php
                $penugasanTerakhir = $kasus->penugasans->last();
            @endphp
            <article class="clay-card-content p-5 space-y-3.5">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="space-y-2 flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[11px] font-black text-[#1E3A2B] font-mono bg-[#EFECE5] px-2.5 py-0.5 rounded-md border border-white/70">
                                {{ $kasus->kode }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold {{ $kasus->prioritas_badge['bg'] }} {{ $kasus->prioritas_badge['text'] }}">
                                Prioritas {{ $kasus->prioritas_label }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $kasus->status_badge['bg'] }} {{ $kasus->status_badge['text'] }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $kasus->status_badge['dot'] }}"></span>
                                <span>{{ $kasus->status_label }}</span>
                            </span>
                            @if ($kasus->perlu_verifikasi_rw)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-[#FEE2E2] text-[#B91C1C]">
                                    Perlu Verifikasi RW
                                </span>
                            @endif
                        </div>

                        <h3 class="text-sm sm:text-base font-black text-[#122A1E]">{{ $kasus->judul }}</h3>
                        <p class="text-xs text-[#52645B] leading-relaxed">{{ $kasus->deskripsi }}</p>

                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-[#60776C]">
                            <span>Kategori: <strong class="text-[#142D21]">{{ $kasus->kategori?->nama ?? 'Umum' }}</strong></span>
                            <span>Laporan Tergabung: <strong class="text-[#142D21]">{{ $kasus->reports->count() }}</strong></span>
                            <span>Petugas: <strong class="text-[#142D21]">{{ $penugasanTerakhir?->petugas?->nama ?? 'Belum ditugaskan' }}</strong></span>
                            <span>Dibuat: {{ $kasus->created_at->locale('id')->diffForHumans() }}</span>
                        </div>
                    </div>

                    <!-- Quick Update & Assign Petugas -->
                    <div class="flex flex-col sm:flex-row lg:flex-col gap-2 shrink-0">
                        <button type="button"
                                onclick="openTugaskanModal('{{ $kasus->id }}', @js($kasus->kode), @js($kasus->judul))"
                                class="clay-btn-green px-4 py-2 text-xs font-bold text-white shadow-xs">
                            {{ $penugasanTerakhir ? 'Ganti / Tambah Petugas' : 'Tugaskan Petugas' }}
                        </button>

                        <form action="{{ route('admin-rw.kasus.update', $kasus) }}" method="POST" class="flex items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="prioritas" value="{{ $kasus->prioritas }}">
                            @if ($kasus->perlu_verifikasi_rw)
                                <input type="hidden" name="setujui_verifikasi_rw" value="1">
                            @endif
                            <select name="status" onchange="this.form.submit()" class="neu-search-input px-3 py-1.5 text-xs font-bold text-[#142D21] rounded-xl">
                                <option value="menunggu" {{ $kasus->status === 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                <option value="diproses" {{ $kasus->status === 'diproses' ? 'selected' : '' }}>Diproses</option>
                                <option value="menunggu_konfirmasi" {{ $kasus->status === 'menunggu_konfirmasi' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                                <option value="selesai" {{ $kasus->status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                                <option value="dibuka_kembali" {{ $kasus->status === 'dibuka_kembali' ? 'selected' : '' }}>Dibuka Kembali</option>
                            </select>
                        </form>
                    </div>
                </div>
            </article>
        @empty
            <div class="clay-card-content p-10 text-center">
                <h3 class="text-base font-black text-[#142D21]">Belum ada kasus yang sesuai filter</h3>
                <p class="text-xs text-[#60776C] mt-1">Buat kasus baru atau verifikasi laporan warga untuk memulai penanganan.</p>
            </div>
        @endforelse
    </section>

    <div>
        {{ $kasusList->links() }}
    </div>
</div>

<!-- Modal Buat Kasus Baru -->
<div id="buat-kasus-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="clay-card-content w-full max-w-xl p-5 sm:p-6 space-y-4 shadow-2xl border border-white my-8">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <h3 class="text-base font-black text-[#122A1E]">Buat Kasus Baru RW {{ $rwNomor }}</h3>
            <button type="button" onclick="document.getElementById('buat-kasus-modal').classList.add('hidden')" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]">✕</button>
        </div>

        <form action="{{ route('admin-rw.kasus.store') }}" method="POST" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Judul Kasus</label>
                <input type="text" name="judul" required placeholder="Contoh: Normalisasi Saluran Air Jalan Mawar" class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Kategori</label>
                    <select name="kategori_id" required class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                        @foreach ($kategoris as $kat)
                            <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Prioritas</label>
                    <select name="prioritas" required class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                        <option value="sedang">Sedang</option>
                        <option value="tinggi">Tinggi</option>
                        <option value="mendesak">Mendesak</option>
                        <option value="rendah">Rendah</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Deskripsi Penanganan</label>
                <textarea name="deskripsi" rows="3" required placeholder="Jelaskan ruang lingkup penanganan lintas RT..." class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl"></textarea>
            </div>

            @if ($laporanSiapGabung->isNotEmpty())
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Gabungkan Laporan Warga (Opsional)</label>
                    <div class="max-h-32 overflow-y-auto space-y-1.5 p-2 rounded-xl bg-[#EFECE5] border border-white/70 custom-scrollbar">
                        @foreach ($laporanSiapGabung as $lap)
                            <label class="flex items-center gap-2 text-xs text-[#142D21] cursor-pointer">
                                <input type="checkbox" name="laporan_ids[]" value="{{ $lap->id }}">
                                <span class="font-mono text-[10px] font-bold">{{ $lap->kode }}</span>
                                <span class="truncate">{{ $lap->judul }} (RT {{ $lap->wilayah?->nomor }})</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Tugaskan Petugas (Opsional)</label>
                    <select name="petugas_id" class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                        <option value="">-- Tugaskan Nanti --</option>
                        @foreach ($petugasList as $p)
                            <option value="{{ $p->id }}">{{ $p->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-extrabold text-[#142D21] mb-1">Target Selesai (Opsional)</label>
                    <input type="date" name="target_selesai" class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl">
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" onclick="document.getElementById('buat-kasus-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B]">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm">Simpan Kasus</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tugaskan Petugas -->
<div id="tugaskan-modal" class="hidden fixed inset-0 z-50 bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-md p-5 sm:p-6 space-y-4 shadow-2xl border border-white">
        <div class="flex items-start justify-between gap-3 pb-3 border-b border-[#E3DDD1]">
            <div>
                <span id="tugaskan-kode" class="text-[11px] font-mono font-black text-[#245640]">KAS-...</span>
                <h3 id="tugaskan-judul" class="text-base font-black text-[#122A1E] mt-0.5">Tugaskan Petugas</h3>
            </div>
            <button type="button" onclick="document.getElementById('tugaskan-modal').classList.add('hidden')" class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B]">✕</button>
        </div>

        <form id="tugaskan-form" method="POST" action="" class="space-y-3.5">
            @csrf
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Pilih Petugas Lapangan</label>
                <select name="petugas_id" required class="w-full neu-search-input px-3.5 py-2.5 text-xs font-semibold text-[#142D21] rounded-xl">
                    <option value="">-- Pilih Petugas --</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p->id }}">{{ $p->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1.5">Instruksi Penugasan</label>
                <textarea name="instruksi" rows="3" placeholder="Arahan teknis untuk petugas di lapangan..." class="w-full neu-search-input px-3.5 py-2.5 text-xs text-[#122A1E] rounded-xl"></textarea>
            </div>
            <div class="flex justify-end gap-2.5 pt-2">
                <button type="button" onclick="document.getElementById('tugaskan-modal').classList.add('hidden')" class="clay-pill px-4 py-2 text-xs font-bold text-[#52665B]">Batal</button>
                <button type="submit" class="clay-btn-green px-5 py-2 text-xs font-bold text-white shadow-sm">Kirim Penugasan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function openTugaskanModal(id, kode, judul) {
        document.getElementById('tugaskan-kode').textContent = kode;
        document.getElementById('tugaskan-judul').textContent = judul;
        document.getElementById('tugaskan-form').action = '/admin-rw/kasus/' + id + '/tugaskan';
        document.getElementById('tugaskan-modal').classList.remove('hidden');
    }
</script>
@endpush
@endsection
