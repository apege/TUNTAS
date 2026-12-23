@props([
    'tugasDetailMap' => [],
])

@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    @endpush
@endonce

<!-- Modal Detail Tugas, Peta Lokasi & Aksi Lapangan Petugas -->
<div id="petugas-task-modal"
     class="hidden fixed inset-0 z-[1250] bg-[#122A1E]/45 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4"
     onclick="if (event.target === this) closePetugasTaskModal()">
    <div class="clay-card-content w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-white/95">
        <!-- Modal Header -->
        <div class="px-5 sm:px-6 py-4 border-b border-[#E3DDD1] flex items-start justify-between gap-3 shrink-0">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 mb-1.5">
                    <span id="ptm-kode" class="text-[11px] font-black text-[#1E3A2B] font-mono tracking-tight bg-[#EFECE5] px-2 py-0.5 rounded-md border border-white/70 whitespace-nowrap"></span>
                    <span id="ptm-prioritas" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap"></span>
                    <span id="ptm-status" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap"></span>
                </div>
                <h3 id="ptm-judul" class="text-base sm:text-lg font-black text-[#122A1E] leading-snug"></h3>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-[11px] text-[#52645B]">
                    <span class="inline-flex items-center gap-1.5 font-semibold">
                        <span id="ptm-kategori-dot" class="w-2 h-2 rounded-full shrink-0"></span>
                        <span id="ptm-kategori-nama"></span>
                    </span>
                    <span>•</span>
                    <span>Pemberi tugas: <strong id="ptm-koordinator" class="text-[#142D21]"></strong></span>
                    <span>•</span>
                    <span id="ptm-ditugaskan"></span>
                </div>
            </div>
            <button type="button"
                    onclick="closePetugasTaskModal()"
                    class="clay-pill w-8 h-8 flex items-center justify-center text-xs font-bold text-[#52665B] hover:text-[#122A1E] shrink-0 cursor-pointer"
                    aria-label="Tutup detail tugas">
                ✕
            </button>
        </div>

        <!-- Modal Body (Scrollable) -->
        <div class="flex-1 overflow-y-auto custom-scrollbar p-5 sm:p-6 space-y-5">
            <!-- Mini Peta Lokasi & Rute Langsung -->
            <div class="clay-item-card p-3.5 sm:p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Titik Lokasi Penanganan</span>
                        <p id="ptm-lokasi" class="text-xs sm:text-sm font-extrabold text-[#122A1E] mt-0.5"></p>
                    </div>
                    <span id="ptm-gps-badge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 whitespace-nowrap"></span>
                </div>

                <div id="ptm-mini-map" class="w-full h-48 sm:h-56 rounded-2xl overflow-hidden border border-[#E3DDD1] bg-[#EFECE5] relative z-10"></div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                    <a id="ptm-gmaps-link"
                       href="#"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="clay-btn-green px-4 py-2 text-xs font-bold text-white inline-flex items-center gap-2 shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Buka Rute Google Maps ↗</span>
                    </a>
                    <a id="ptm-peta-link"
                       href="{{ route('petugas.peta.index') }}"
                       class="clay-pill px-3.5 py-2 text-xs font-bold text-[#1B4332] hover:text-[#245640] inline-flex items-center gap-1.5">
                        <span>Lihat Peta Lingkungan</span>
                        <span>→</span>
                    </a>
                </div>
            </div>

            <!-- Instruksi & Deskripsi Kasus -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="clay-sunken-note p-3.5">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Instruksi Lapangan</span>
                    <p id="ptm-instruksi" class="text-xs text-[#142D21] font-semibold mt-1 leading-relaxed"></p>
                </div>
                <div class="clay-sunken-note p-3.5">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Ringkasan Kasus</span>
                    <p id="ptm-deskripsi" class="text-xs text-[#30483C] mt-1 leading-relaxed"></p>
                </div>
            </div>

            <!-- Laporan Warga Terkait & Foto Bukti -->
            <div id="ptm-reports-wrap" class="space-y-2.5 hidden">
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#63796E]">Laporan Warga Terkait</h4>
                <div id="ptm-reports-list" class="space-y-2.5"></div>
            </div>

            <!-- Aksi Cepat & Catat Progres Petugas -->
            <div id="ptm-actions-wrap" class="clay-item-card p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E3DDD1]">
                    <div>
                        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Aksi Lapangan</span>
                        <h4 class="text-sm font-black text-[#122A1E]">Perbarui Status &amp; Progres Penanganan</h4>
                    </div>
                    <div id="ptm-quick-status-wrap" class="flex flex-wrap items-center gap-2"></div>
                </div>

                <form id="ptm-progres-form" method="POST" action="#" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-[#3B5246] mb-1">Jenis Pembaruan</label>
                            <input type="hidden" name="jenis" id="ptm-jenis-input" value="pembaruan">
                            <div class="relative">
                                <button type="button"
                                        onclick="togglePerPageDropdown('ptm-jenis-menu', event)"
                                        class="clay-select-trigger w-full px-3.5 py-2.5 flex items-center justify-between gap-2 text-xs font-bold text-[#142D21] cursor-pointer">
                                    <span id="ptm-jenis-label">Pembaruan Lapangan</span>
                                    <svg id="ptm-jenis-chevron" class="w-3.5 h-3.5 text-[#52665B] shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                                <div id="ptm-jenis-menu"
                                     data-clay-dropdown
                                     data-clay-chevron="ptm-jenis-chevron"
                                     class="clay-dropdown-panel hidden absolute left-0 right-0 mt-2 p-2 z-[1060] space-y-1">
                                    <button type="button" onclick="selectPtmJenis('pembaruan', 'Pembaruan Lapangan')" class="ptm-jenis-opt clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] is-selected" data-val="pembaruan">
                                        <span>Pembaruan Lapangan</span>
                                        <span class="ptm-jenis-check text-[#1B4332]">✓</span>
                                    </button>
                                    <button type="button" onclick="selectPtmJenis('kendala', 'Kendala Lapangan')" class="ptm-jenis-opt clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21]" data-val="kendala">
                                        <span>Kendala Lapangan</span>
                                        <span class="ptm-jenis-check hidden text-[#1B4332]">✓</span>
                                    </button>
                                    <button type="button" onclick="selectPtmJenis('penyelesaian', 'Selesai & Kirim Konfirmasi')" class="ptm-jenis-opt clay-dropdown-option w-full px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#15803D]" data-val="penyelesaian">
                                        <span>Selesai &amp; Kirim Konfirmasi</span>
                                        <span class="ptm-jenis-check hidden text-[#1B4332]">✓</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="ptm-foto-input" id="ptm-foto-heading" class="block text-xs font-bold text-[#3B5246] mb-1.5">Foto Bukti (Opsional)</label>
                            <input type="file"
                                   id="ptm-foto-input"
                                   name="foto"
                                   accept="image/jpeg,image/png,image/webp"
                                   class="hidden">
                            <input type="file"
                                   id="ptm-foto-camera-fallback"
                                   accept="image/jpeg,image/png,image/webp"
                                   capture="environment"
                                   class="hidden">

                            <div id="ptm-foto-dropzone"
                                 class="clay-upload-dropzone p-4 sm:p-5 flex flex-col items-center justify-center text-center transition-all">
                                <!-- State 1: Empty (Drag & Drop + Gallery + Live Camera) -->
                                <div id="ptm-foto-empty-state" class="flex flex-col items-center w-full">
                                    <div class="clay-pill w-10 h-10 flex items-center justify-center text-[#2D6A4F] mb-2.5 cursor-pointer"
                                         onclick="document.getElementById('ptm-foto-input').click()">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <p class="font-extrabold text-xs text-[#142D21]">
                                        Seret &amp; lepas foto ke sini, pilih file, atau foto langsung
                                    </p>
                                    <p class="text-[10px] text-[#63796E] mt-0.5 font-medium">
                                        JPG, PNG, atau WebP • maksimal 4 MB
                                    </p>

                                    <div class="mt-3 flex flex-wrap items-center justify-center gap-2">
                                        <button type="button"
                                                onclick="document.getElementById('ptm-foto-input').click()"
                                                class="clay-pill px-3.5 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-bold text-[#1B4332] cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                            </svg>
                                            <span>Pilih File</span>
                                        </button>
                                        <button type="button"
                                                onclick="ptmOpenCamera(event)"
                                                class="clay-btn-green px-3.5 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-bold text-white cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                                <circle cx="12" cy="13" r="3" />
                                            </svg>
                                            <span>Foto Langsung</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- State 2: Live Camera Viewfinder -->
                                <div id="ptm-foto-camera-state" class="hidden w-full flex flex-col items-center space-y-2.5">
                                    <div id="ptm-camera-video-wrap" class="relative w-full max-w-sm rounded-2xl overflow-hidden bg-[#112B1F] border-2 border-white shadow-md">
                                        <video id="ptm-camera-video" autoplay playsinline muted class="w-full aspect-video object-cover"></video>
                                        <span class="absolute top-2 left-2 px-2.5 py-0.5 rounded-full bg-black/50 backdrop-blur-xs text-[10px] font-bold text-white inline-flex items-center">
                                            Kamera Aktif
                                        </span>
                                    </div>

                                    <div id="ptm-camera-error-box" class="hidden w-full max-w-sm p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] text-center space-y-2">
                                        <p id="ptm-camera-error-text" class="font-medium leading-relaxed"></p>
                                        <div class="flex flex-wrap items-center justify-center gap-2">
                                            <button type="button"
                                                    id="ptm-btn-retry-camera"
                                                    onclick="ptmStartCameraStream()"
                                                    class="hidden clay-pill px-3 py-1.5 text-[11px] font-bold text-[#1B4332] cursor-pointer">
                                                Coba Lagi
                                            </button>
                                            <button type="button"
                                                    onclick="document.getElementById('ptm-foto-camera-fallback').click()"
                                                    class="clay-btn-green px-3 py-1.5 text-[11px] font-bold text-white cursor-pointer">
                                                Buka Kamera Perangkat
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center justify-center gap-2">
                                        <button type="button"
                                                onclick="ptmCloseCamera(event)"
                                                class="clay-pill px-3.5 py-1.5 text-[11px] font-bold text-[#52665B] cursor-pointer">
                                            Batal
                                        </button>
                                        <button type="button"
                                                id="ptm-btn-switch-camera"
                                                onclick="ptmSwitchCameraFacing(event)"
                                                class="clay-pill px-3 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-bold text-[#1B4332] cursor-pointer">
                                            <span>Balik Kamera</span>
                                        </button>
                                        <button type="button"
                                                id="ptm-btn-capture-snapshot"
                                                onclick="ptmCaptureSnapshot(event)"
                                                class="clay-btn-green px-4 py-1.5 inline-flex items-center gap-1.5 text-[11px] font-bold text-white cursor-pointer">
                                            <span>Jepret Foto</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- State 3: Preview -->
                                <div id="ptm-foto-preview-state" class="hidden w-full flex flex-col items-center space-y-2.5">
                                    <div class="relative max-w-xs rounded-2xl overflow-hidden border-2 border-white shadow-md">
                                        <img id="ptm-foto-preview-img" src="" alt="Pratinjau Foto Bukti" class="w-full h-40 object-cover">
                                        <button type="button"
                                                onclick="ptmClearPhoto(event)"
                                                class="absolute top-2 right-2 w-7 h-7 rounded-full bg-red-600/90 text-white flex items-center justify-center text-xs font-bold shadow-md hover:bg-red-700 cursor-pointer"
                                                title="Hapus foto">
                                            ✕
                                        </button>
                                    </div>
                                    <div class="text-center">
                                        <span id="ptm-foto-preview-name" class="block text-xs font-bold text-[#142D21]"></span>
                                        <span id="ptm-foto-preview-size" class="block text-[10px] text-[#63796E]"></span>
                                        <div class="mt-2 flex flex-wrap items-center justify-center gap-2">
                                            <button type="button"
                                                    onclick="document.getElementById('ptm-foto-input').click()"
                                                    class="clay-pill px-3 py-1 text-[11px] font-bold text-[#1B4332] cursor-pointer">
                                                Ganti File
                                            </button>
                                            <button type="button"
                                                    onclick="ptmOpenCamera(event)"
                                                    class="clay-pill px-3 py-1 text-[11px] font-bold text-[#1B4332] cursor-pointer">
                                                Foto Ulang
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <p id="ptm-foto-error" class="hidden text-[11px] font-bold text-[#991B1B] mt-1.5">
                                Foto bukti wajib diunggah untuk menyelesaikan tugas.
                            </p>
                        </div>
                    </div>

                    <div>
                        <label for="ptm-catatan" class="block text-xs font-bold text-[#3B5246] mb-1">Catatan Lapangan *</label>
                        <textarea id="ptm-catatan"
                                  name="catatan"
                                  rows="2"
                                  required
                                  minlength="5"
                                  class="neu-search-input w-full px-3.5 py-2.5 text-xs font-semibold text-[#122A1E] rounded-2xl focus:outline-none"
                                  placeholder="Tulis kondisi terkini atau hasil penanganan di lokasi..."></textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" id="ptm-submit-btn" class="clay-btn-green px-5 py-2 text-xs font-bold text-white cursor-pointer">
                            Simpan Progres
                        </button>
                    </div>
                </form>
            </div>

            <!-- Linimasa Progres -->
            <div class="space-y-2.5">
                <h4 class="text-xs font-extrabold uppercase tracking-wider text-[#63796E]">Linimasa Penanganan</h4>
                <div id="ptm-progres-list" class="space-y-2.5"></div>
            </div>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
        <script>
            window.__petugasTaskMapData = @json($tugasDetailMap);
            let __ptmLeafletMap = null;
            let __ptmLeafletMarker = null;

            function selectPtmJenis(val, label) {
                const input = document.getElementById('ptm-jenis-input');
                const lbl = document.getElementById('ptm-jenis-label');
                const btn = document.getElementById('ptm-submit-btn');
                const menu = document.getElementById('ptm-jenis-menu');
                const chevron = document.getElementById('ptm-jenis-chevron');
                const fotoHeading = document.getElementById('ptm-foto-heading');
                const fotoErr = document.getElementById('ptm-foto-error');
                const fotoDropzone = document.getElementById('ptm-foto-dropzone');

                if (input) input.value = val;
                if (lbl) lbl.textContent = label;
                if (btn) btn.textContent = val === 'penyelesaian' ? 'Tandai Selesai & Kirim' : 'Simpan Progres';
                if (fotoHeading) {
                    fotoHeading.textContent = val === 'penyelesaian'
                        ? 'Foto Bukti Penanganan *'
                        : 'Foto Bukti (Opsional)';
                }
                if (val !== 'penyelesaian') {
                    if (fotoErr) fotoErr.classList.add('hidden');
                    if (fotoDropzone) fotoDropzone.classList.remove('ring-2', 'ring-red-400');
                }

                document.querySelectorAll('.ptm-jenis-opt').forEach(opt => {
                    const active = opt.getAttribute('data-val') === val;
                    opt.classList.toggle('is-selected', active);
                    const chk = opt.querySelector('.ptm-jenis-check');
                    if (chk) chk.classList.toggle('hidden', !active);
                });

                if (menu) menu.classList.add('hidden');
                if (chevron) chevron.classList.remove('rotate-180');
            }

            function openPetugasTaskModal(penugasanId, mode) {
                const data = (window.__petugasTaskMapData || {})[penugasanId];
                const modal = document.getElementById('petugas-task-modal');
                if (!data || !modal) return;

                document.getElementById('ptm-kode').textContent = data.kasus?.kode || 'TUGAS';
                document.getElementById('ptm-judul').textContent = data.kasus?.judul || 'Penugasan Lapangan';
                document.getElementById('ptm-kategori-dot').style.backgroundColor = data.kasus?.kategori_warna || '#2D6A4F';
                document.getElementById('ptm-kategori-nama').textContent = data.kasus?.kategori_nama || 'Umum';
                document.getElementById('ptm-koordinator').textContent = data.kasus?.koordinator_nama || 'Pengurus RT/RW';
                document.getElementById('ptm-ditugaskan').textContent = data.ditugaskan_label || '-';
                document.getElementById('ptm-instruksi').textContent = data.instruksi || '-';
                document.getElementById('ptm-deskripsi').textContent = data.kasus?.deskripsi || 'Tidak ada deskripsi tambahan.';
                document.getElementById('ptm-lokasi').textContent = data.map?.lokasi_utama || '-';

                // Prioritas & Status Badges
                const prioritas = data.kasus?.prioritas || 'sedang';
                const pEl = document.getElementById('ptm-prioritas');
                pEl.textContent = data.kasus?.prioritas_label || 'Prioritas Sedang';
                pEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ' + (
                    ['mendesak', 'darurat', 'tinggi'].includes(prioritas)
                        ? 'bg-[#FEE2E2] text-[#991B1B]'
                        : (prioritas === 'sedang' ? 'bg-[#FEF3C7] text-[#B45309]' : 'bg-[#D8F3DC] text-[#1B4332]')
                );

                const sEl = document.getElementById('ptm-status');
                sEl.textContent = data.status_label || 'Ditugaskan';
                sEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold whitespace-nowrap ' + (
                    data.status === 'selesai'
                        ? 'bg-[#D8F3DC] text-[#15803D]'
                        : (['dikerjakan', 'diproses'].includes(data.status)
                            ? 'bg-[#DBEAFE] text-[#1D4ED8]'
                            : (data.status === 'diterima' ? 'bg-[#E0E7FF] text-[#4338CA]' : 'bg-[#EFECE5] text-[#3B5246]'))
                );

                // GPS Badge & Links
                const gpsEl = document.getElementById('ptm-gps-badge');
                const hasGps = Boolean(data.map?.has_gps);
                gpsEl.textContent = hasGps ? 'Koordinat GPS Akurat' : 'Titik Wilayah Perkiraan';
                gpsEl.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 whitespace-nowrap ' + (
                    hasGps ? 'bg-[#D8F3DC] text-[#1B4332]' : 'bg-[#FEF3C7] text-[#B45309]'
                );
                document.getElementById('ptm-gmaps-link').href = data.map?.google_maps_url || '#';
                document.getElementById('ptm-peta-link').href = data.map?.peta_url || '{{ route('petugas.peta.index') }}';

                // Linked Reports
                const reportsWrap = document.getElementById('ptm-reports-wrap');
                const reportsList = document.getElementById('ptm-reports-list');
                reportsList.innerHTML = '';
                const reports = data.reports || [];
                if (reports.length > 0) {
                    reportsWrap.classList.remove('hidden');
                    reports.forEach(rep => {
                        const card = document.createElement('div');
                        card.className = 'clay-sunken-note p-3 space-y-2';

                        const top = document.createElement('div');
                        top.className = 'flex flex-wrap items-center justify-between gap-2';
                        const left = document.createElement('div');
                        left.className = 'flex items-center gap-2 min-w-0';
                        const codeSpan = document.createElement('span');
                        codeSpan.className = 'text-[10px] font-black font-mono bg-white/80 text-[#1E3A2B] px-2 py-0.5 rounded-md border border-white shrink-0';
                        codeSpan.textContent = rep.kode;
                        const titleSpan = document.createElement('span');
                        titleSpan.className = 'text-xs font-bold text-[#122A1E] truncate';
                        titleSpan.textContent = rep.judul;
                        left.appendChild(codeSpan);
                        left.appendChild(titleSpan);

                        const locSpan = document.createElement('span');
                        locSpan.className = 'text-[11px] font-semibold text-[#52645B] shrink-0';
                        locSpan.textContent = (rep.rt_label || '') + (rep.lokasi_detail ? ' • ' + rep.lokasi_detail : '');
                        top.appendChild(left);
                        top.appendChild(locSpan);
                        card.appendChild(top);

                        if (rep.photos && rep.photos.length > 0) {
                            const photoRow = document.createElement('div');
                            photoRow.className = 'flex flex-wrap gap-2 pt-1';
                            rep.photos.forEach(ph => {
                                const a = document.createElement('a');
                                a.href = ph.url;
                                a.target = '_blank';
                                a.rel = 'noopener noreferrer';
                                const img = document.createElement('img');
                                img.src = ph.url;
                                img.alt = ph.name || 'Foto laporan';
                                img.className = 'w-16 h-16 rounded-xl object-cover border border-white shadow-xs hover:scale-105 transition-transform';
                                a.appendChild(img);
                                photoRow.appendChild(a);
                            });
                            card.appendChild(photoRow);
                        }

                        reportsList.appendChild(card);
                    });
                } else {
                    reportsWrap.classList.add('hidden');
                }

                // Actions & Quick Status Form
                const actionsWrap = document.getElementById('ptm-actions-wrap');
                const quickWrap = document.getElementById('ptm-quick-status-wrap');
                quickWrap.innerHTML = '';

                if (data.status === 'selesai' || data.status === 'dibatalkan') {
                    actionsWrap.classList.add('hidden');
                } else {
                    actionsWrap.classList.remove('hidden');
                    document.getElementById('ptm-progres-form').action = data.progres_url;
                    document.getElementById('ptm-catatan').value = '';
                    ptmClearPhoto();
                    if (mode === 'complete') {
                        selectPtmJenis('penyelesaian', 'Selesai & Kirim Konfirmasi');
                    } else {
                        selectPtmJenis('pembaruan', 'Pembaruan Lapangan');
                    }

                    if (data.status === 'ditugaskan') {
                        quickWrap.appendChild(buildQuickStatusForm(data.status_url, 'dikerjakan', 'Terima & Kerjakan', 'clay-btn-green px-3.5 py-1.5 text-xs font-bold text-white cursor-pointer'));
                    }
                }

                // Progres Timeline
                const progresList = document.getElementById('ptm-progres-list');
                progresList.innerHTML = '';
                const progres = data.progres || [];
                if (progres.length === 0) {
                    const emptyP = document.createElement('p');
                    emptyP.className = 'text-xs text-[#6A7F73] py-3 text-center clay-sunken-note';
                    emptyP.textContent = 'Belum ada catatan progres lapangan untuk tugas ini.';
                    progresList.appendChild(emptyP);
                } else {
                    progres.forEach(item => {
                        const row = document.createElement('div');
                        row.className = 'clay-sunken-note p-3 space-y-1.5';

                        const head = document.createElement('div');
                        head.className = 'flex flex-wrap items-center justify-between gap-2';
                        const badge = document.createElement('span');
                        badge.className = 'px-2 py-0.5 rounded-full text-[10px] font-bold ' + (
                            item.jenis === 'penyelesaian'
                                ? 'bg-[#D8F3DC] text-[#15803D]'
                                : (item.jenis === 'kendala' ? 'bg-[#FEE2E2] text-[#991B1B]' : 'bg-[#DBEAFE] text-[#1D4ED8]')
                        );
                        badge.textContent = item.jenis_label;
                        const time = document.createElement('span');
                        time.className = 'text-[10px] font-semibold text-[#687C71]';
                        time.textContent = (item.pencatat_nama || 'Petugas') + ' • ' + (item.waktu || '');
                        head.appendChild(badge);
                        head.appendChild(time);

                        const body = document.createElement('p');
                        body.className = 'text-xs text-[#142D21] leading-relaxed';
                        body.textContent = item.catatan;

                        row.appendChild(head);
                        row.appendChild(body);

                        if (item.photos && item.photos.length > 0) {
                            const photoRow = document.createElement('div');
                            photoRow.className = 'flex flex-wrap gap-2 pt-1';
                            item.photos.forEach(ph => {
                                const a = document.createElement('a');
                                a.href = ph.url;
                                a.target = '_blank';
                                a.rel = 'noopener noreferrer';
                                const img = document.createElement('img');
                                img.src = ph.url;
                                img.alt = ph.name || 'Foto progres';
                                img.className = 'w-16 h-16 rounded-xl object-cover border border-white shadow-xs';
                                a.appendChild(img);
                                photoRow.appendChild(a);
                            });
                            row.appendChild(photoRow);
                        }

                        progresList.appendChild(row);
                    });
                }

                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';

                // Render / Update Mini Leaflet Map
                renderPetugasMiniMap(data.map?.lat ?? -6.95839, data.map?.lng ?? 107.61025, data.kasus?.kategori_warna || '#2D6A4F', data.map?.lokasi_utama || 'Lokasi Tugas');
            }

            function buildQuickStatusForm(actionUrl, statusVal, buttonLabel, buttonClass) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = actionUrl;
                form.className = 'inline m-0';

                const csrf = document.createElement('input');
                csrf.type = 'hidden';
                csrf.name = '_token';
                csrf.value = '{{ csrf_token() }}';

                const method = document.createElement('input');
                method.type = 'hidden';
                method.name = '_method';
                method.value = 'PATCH';

                const statusInput = document.createElement('input');
                statusInput.type = 'hidden';
                statusInput.name = 'status';
                statusInput.value = statusVal;

                const btn = document.createElement('button');
                btn.type = 'submit';
                btn.className = buttonClass;
                btn.textContent = buttonLabel;

                form.appendChild(csrf);
                form.appendChild(method);
                form.appendChild(statusInput);
                form.appendChild(btn);
                return form;
            }

            function renderPetugasMiniMap(lat, lng, color, popupTitle) {
                if (typeof L === 'undefined') return;

                if (!__ptmLeafletMap) {
                    __ptmLeafletMap = L.map('ptm-mini-map', {
                        zoomControl: true,
                        attributionControl: false,
                    }).setView([lat, lng], 16);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 19,
                    }).addTo(__ptmLeafletMap);
                } else {
                    __ptmLeafletMap.setView([lat, lng], 16);
                }

                if (__ptmLeafletMarker) {
                    __ptmLeafletMap.removeLayer(__ptmLeafletMarker);
                }

                const icon = L.divIcon({
                    className: 'custom-pin-icon',
                    html: '<div style="width:28px;height:28px;border-radius:9999px;background:' + color + ';border:3px solid #fff;box-shadow:0 6px 14px rgba(0,0,0,0.28);display:flex;align-items:center;justify-content:center;"><div style="width:8px;height:8px;border-radius:9999px;background:#fff;"></div></div>',
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                });

                __ptmLeafletMarker = L.marker([lat, lng], { icon: icon }).addTo(__ptmLeafletMap);
                __ptmLeafletMarker.bindPopup('<strong style="font-size:12px;">' + String(popupTitle).replace(/</g, '&lt;') + '</strong>').openPopup();

                setTimeout(() => {
                    if (__ptmLeafletMap) {
                        __ptmLeafletMap.invalidateSize();
                    }
                }, 120);
            }

            function closePetugasTaskModal() {
                ptmStopCameraStream();
                const modal = document.getElementById('petugas-task-modal');
                if (modal) modal.classList.add('hidden');
                document.body.style.overflow = '';
            }

            // Drag & Drop + Live Camera Capture untuk Bukti Penanganan Petugas
            let ptmActiveStream = null;
            let ptmFacingMode = 'environment';

            function ptmStopCameraStream() {
                if (ptmActiveStream) {
                    ptmActiveStream.getTracks().forEach(track => track.stop());
                    ptmActiveStream = null;
                }
                const videoEl = document.getElementById('ptm-camera-video');
                if (videoEl) videoEl.srcObject = null;
            }

            function ptmSetCameraControlsVisible(visible) {
                const videoWrap = document.getElementById('ptm-camera-video-wrap');
                const btnCapture = document.getElementById('ptm-btn-capture-snapshot');
                const btnSwitch = document.getElementById('ptm-btn-switch-camera');
                if (videoWrap) videoWrap.classList.toggle('hidden', !visible);
                if (btnCapture) {
                    btnCapture.classList.toggle('hidden', !visible);
                    btnCapture.classList.toggle('inline-flex', visible);
                }
                if (btnSwitch) {
                    btnSwitch.classList.toggle('hidden', !visible);
                    btnSwitch.classList.toggle('inline-flex', visible);
                }
            }

            function ptmAssignFileToInput(file) {
                const fotoInput = document.getElementById('ptm-foto-input');
                if (!fotoInput || !file) return;
                const dt = new DataTransfer();
                dt.items.add(file);
                fotoInput.files = dt.files;
                ptmHandlePhotoFile(file);
            }

            function ptmHandlePhotoFile(file) {
                if (!file) return;
                const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
                const validExts = ['.jpg', '.jpeg', '.png', '.webp'];
                const lower = String(file.name || '').toLowerCase();
                if (!validTypes.includes(file.type) || !validExts.some(ext => lower.endsWith(ext))) {
                    alert('Format foto harus JPG, PNG, atau WebP.');
                    const inp = document.getElementById('ptm-foto-input');
                    if (inp) inp.value = '';
                    return;
                }
                if (file.size > 4 * 1024 * 1024) {
                    alert('Ukuran foto melebihi batas 4 MB.');
                    const inp = document.getElementById('ptm-foto-input');
                    if (inp) inp.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function (e) {
                    ptmStopCameraStream();
                    document.getElementById('ptm-foto-preview-img').src = e.target.result;
                    document.getElementById('ptm-foto-preview-name').textContent = file.name;
                    document.getElementById('ptm-foto-preview-size').textContent = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
                    document.getElementById('ptm-foto-empty-state')?.classList.add('hidden');
                    document.getElementById('ptm-foto-camera-state')?.classList.add('hidden');
                    document.getElementById('ptm-foto-preview-state')?.classList.remove('hidden');
                    document.getElementById('ptm-foto-error')?.classList.add('hidden');
                    document.getElementById('ptm-foto-dropzone')?.classList.remove('ring-2', 'ring-red-400');
                };
                reader.readAsDataURL(file);
            }

            function ptmClearPhoto(event) {
                if (event) event.stopPropagation();
                ptmStopCameraStream();
                const inp = document.getElementById('ptm-foto-input');
                const fb = document.getElementById('ptm-foto-camera-fallback');
                if (inp) inp.value = '';
                if (fb) fb.value = '';
                document.getElementById('ptm-foto-preview-img').src = '';
                document.getElementById('ptm-foto-preview-state')?.classList.add('hidden');
                document.getElementById('ptm-foto-camera-state')?.classList.add('hidden');
                document.getElementById('ptm-foto-empty-state')?.classList.remove('hidden');
            }

            async function ptmStartCameraStream() {
                ptmStopCameraStream();
                const errBox = document.getElementById('ptm-camera-error-box');
                const errText = document.getElementById('ptm-camera-error-text');
                const btnRetry = document.getElementById('ptm-btn-retry-camera');
                const videoEl = document.getElementById('ptm-camera-video');

                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    ptmSetCameraControlsVisible(false);
                    if (btnRetry) btnRetry.classList.add('hidden');
                    if (errBox && errText) {
                        errText.textContent = 'Browser tidak mengizinkan kamera langsung pada koneksi ini. Gunakan tombol "Buka Kamera Perangkat".';
                        errBox.classList.remove('hidden');
                    }
                    return;
                }

                ptmSetCameraControlsVisible(true);
                if (errBox) errBox.classList.add('hidden');
                if (btnRetry) btnRetry.classList.add('hidden');

                try {
                    ptmActiveStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: { ideal: ptmFacingMode }, width: { ideal: 1280 }, height: { ideal: 720 } },
                        audio: false,
                    });
                    if (videoEl) videoEl.srcObject = ptmActiveStream;
                } catch (err) {
                    try {
                        ptmActiveStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                        if (videoEl) videoEl.srcObject = ptmActiveStream;
                    } catch (fallbackErr) {
                        ptmSetCameraControlsVisible(false);
                        if (btnRetry) btnRetry.classList.remove('hidden');
                        if (errBox && errText) {
                            errText.textContent = 'Izin kamera belum diberikan atau tidak tersedia. Klik "Buka Kamera Perangkat" untuk mengambil foto.';
                            errBox.classList.remove('hidden');
                        }
                    }
                }
            }

            function ptmOpenCamera(event) {
                if (event) event.stopPropagation();
                const fb = document.getElementById('ptm-foto-camera-fallback');
                if ((!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) && fb) {
                    fb.click();
                    return;
                }
                document.getElementById('ptm-foto-empty-state')?.classList.add('hidden');
                document.getElementById('ptm-foto-preview-state')?.classList.add('hidden');
                document.getElementById('ptm-foto-camera-state')?.classList.remove('hidden');
                ptmStartCameraStream();
            }

            function ptmCloseCamera(event) {
                if (event) event.stopPropagation();
                ptmStopCameraStream();
                document.getElementById('ptm-foto-camera-state')?.classList.add('hidden');
                const hasFile = document.getElementById('ptm-foto-input')?.files?.length > 0;
                if (hasFile) {
                    document.getElementById('ptm-foto-preview-state')?.classList.remove('hidden');
                } else {
                    document.getElementById('ptm-foto-empty-state')?.classList.remove('hidden');
                }
            }

            function ptmSwitchCameraFacing(event) {
                if (event) event.stopPropagation();
                ptmFacingMode = ptmFacingMode === 'environment' ? 'user' : 'environment';
                ptmStartCameraStream();
            }

            function ptmCaptureSnapshot(event) {
                if (event) event.stopPropagation();
                const videoEl = document.getElementById('ptm-camera-video');
                if (!videoEl || !videoEl.videoWidth || !videoEl.videoHeight) return;
                const canvas = document.createElement('canvas');
                canvas.width = videoEl.videoWidth;
                canvas.height = videoEl.videoHeight;
                const ctx = canvas.getContext('2d');
                if (!ctx) return;
                ctx.drawImage(videoEl, 0, 0, canvas.width, canvas.height);
                canvas.toBlob(function (blob) {
                    if (!blob) return;
                    const stamp = new Date().toISOString().replace(/[:.]/g, '-').slice(0, 19);
                    const file = new File([blob], 'bukti_petugas_' + stamp + '.jpg', {
                        type: 'image/jpeg',
                        lastModified: Date.now(),
                    });
                    ptmAssignFileToInput(file);
                }, 'image/jpeg', 0.9);
            }

            (function initPtmPhotoDropzone() {
                const fotoInput = document.getElementById('ptm-foto-input');
                const fbInput = document.getElementById('ptm-foto-camera-fallback');
                const dropzone = document.getElementById('ptm-foto-dropzone');

                if (fotoInput) {
                    fotoInput.addEventListener('change', function () {
                        if (this.files && this.files[0]) ptmHandlePhotoFile(this.files[0]);
                    });
                }
                if (fbInput) {
                    fbInput.addEventListener('change', function () {
                        if (this.files && this.files[0]) ptmAssignFileToInput(this.files[0]);
                    });
                }
                if (dropzone) {
                    ['dragenter', 'dragover'].forEach(evtName => {
                        dropzone.addEventListener(evtName, function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            dropzone.classList.add('is-dragover', 'ring-2', 'ring-[#2D6A4F]');
                        });
                    });
                    ['dragleave', 'drop'].forEach(evtName => {
                        dropzone.addEventListener(evtName, function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            dropzone.classList.remove('is-dragover', 'ring-2', 'ring-[#2D6A4F]');
                        });
                    });
                    dropzone.addEventListener('drop', function (e) {
                        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
                            ptmAssignFileToInput(e.dataTransfer.files[0]);
                        }
                    });
                }
            })();

            document.getElementById('ptm-progres-form')?.addEventListener('submit', function (e) {
                const jenisVal = document.getElementById('ptm-jenis-input')?.value;
                const fotoInput = document.getElementById('ptm-foto-input');
                if (jenisVal === 'penyelesaian' && (!fotoInput || !fotoInput.files || fotoInput.files.length === 0)) {
                    e.preventDefault();
                    document.getElementById('ptm-foto-error')?.classList.remove('hidden');
                    const dropzone = document.getElementById('ptm-foto-dropzone');
                    if (dropzone) {
                        dropzone.classList.add('ring-2', 'ring-red-400');
                        dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    closePetugasTaskModal();
                }
            });
        </script>
    @endpush
@endonce
