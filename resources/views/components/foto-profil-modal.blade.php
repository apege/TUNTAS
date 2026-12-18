@props([
    'hasFoto' => false,
    'modalId' => 'foto-profil-modal',
    'fileInputId' => 'input-foto-profil',
    'deleteInputId' => 'input-hapus-foto',
    'previewImgId' => 'preview-foto-img',
    'previewInitialsId' => 'preview-initials',
    'inlineErrorId' => 'foto-error-inline',
    'autoSubmitFormId' => null,
    'triggerIds' => ['btn-open-foto-modal', 'btn-avatar-preview-trigger'],
])

@php
    $hasFotoBool = (bool) ($hasFoto ?? false);
    $autoSubmitId = $autoSubmitFormId ?? '';
    $triggersJson = json_encode($triggerIds ?? ['btn-open-foto-modal', 'btn-avatar-preview-trigger']);
@endphp

<!-- Modal Ubah Foto Profil (Shared across all roles) -->
<div id="{{ $modalId }}"
     class="hidden fixed inset-0 z-[1250] bg-[#122A1E]/45 backdrop-blur-sm items-center justify-center p-4"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $modalId }}-title">
    <div class="clay-card-content w-full max-w-md border border-white/95 shadow-2xl overflow-hidden">
        <!-- Header -->
        <div class="px-5 py-4 border-b border-[#E3DDD1] flex items-center justify-between gap-3">
            <div>
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-[#63796E]">Foto Profil</span>
                <h3 id="{{ $modalId }}-title" class="text-base font-black text-[#122A1E] mt-0.5">Ubah Foto Profil</h3>
            </div>
            <button type="button"
                    data-close-foto-modal
                    class="w-8 h-8 rounded-full bg-[#EFECE5] hover:bg-[#E3DDD1] text-[#142D21] text-sm font-black flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup">
                ✕
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 space-y-4">
            <!-- Segmented Mode Switcher -->
            <div class="clay-sunken-note p-1 grid grid-cols-2 gap-1 rounded-2xl">
                <button type="button"
                        id="{{ $modalId }}-tab-storage"
                        class="px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer clay-nav-active shadow-xs inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    <span>Penyimpanan</span>
                </button>
                <button type="button"
                        id="{{ $modalId }}-tab-camera"
                        class="px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer text-[#44594D] hover:text-[#122A1E] inline-flex items-center justify-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Ambil Kamera</span>
                </button>
            </div>

            <!-- Panel 1: Penyimpanan (Drag & Drop) -->
            <div id="{{ $modalId }}-panel-storage" class="space-y-3">
                <div id="{{ $modalId }}-dropzone"
                     tabindex="0"
                     role="button"
                     aria-label="Seret dan lepas foto di sini atau klik untuk memilih file"
                     class="clay-upload-dropzone p-7 flex flex-col items-center justify-center text-center cursor-pointer transition-all">
                    <div class="clay-pill w-12 h-12 flex items-center justify-center text-[#1B4332] mb-3">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <p class="text-xs sm:text-sm font-extrabold text-[#122A1E]">
                        Seret &amp; lepas foto ke sini
                    </p>
                    <p class="text-[11px] text-[#52645B] mt-1">
                        atau <span class="font-bold text-[#1B4332] underline underline-offset-2">klik untuk pilih dari perangkat</span>
                    </p>
                    <span class="mt-3 px-2.5 py-0.5 rounded-full bg-white/70 border border-[#DFDAD0] text-[10px] font-semibold text-[#60776C]">
                        JPG, PNG, atau WebP • Maksimal 2 MB
                    </span>
                </div>
            </div>

            <!-- Panel 2: Ambil Kamera -->
            <div id="{{ $modalId }}-panel-camera" class="hidden space-y-3">
                <div id="{{ $modalId }}-camera-view-wrap" class="relative rounded-2xl overflow-hidden bg-[#122A1E] aspect-[4/3] border-2 border-white shadow-inner flex items-center justify-center">
                    <video id="{{ $modalId }}-camera-video" autoplay playsinline muted class="w-full h-full object-cover scale-x-[-1] hidden"></video>
                    <canvas id="{{ $modalId }}-camera-canvas" class="hidden"></canvas>

                    <div id="{{ $modalId }}-camera-placeholder" class="px-5 text-center text-[#D8F3DC] space-y-2">
                        <div class="w-11 h-11 mx-auto rounded-2xl bg-white/10 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </div>
                        <p id="{{ $modalId }}-camera-status" class="text-xs font-semibold leading-relaxed">
                            Mengaktifkan kamera perangkat...
                        </p>
                    </div>
                </div>

                <div id="{{ $modalId }}-camera-controls" class="flex items-center justify-between gap-2">
                    <button type="button"
                            id="{{ $modalId }}-btn-switch"
                            class="clay-pill px-3.5 py-2 text-xs font-bold text-[#1B4332] inline-flex items-center gap-1.5 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>Balik Kamera</span>
                    </button>

                    <button type="button"
                            id="{{ $modalId }}-btn-capture"
                            class="clay-btn-green px-5 py-2 text-xs font-bold text-white inline-flex items-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 2v2m0 16v2m10-10h-2M4 12H2" />
                        </svg>
                        <span>Ambil Foto</span>
                    </button>
                </div>

                <input type="file" id="{{ $modalId }}-camera-fallback" accept="image/jpeg,image/png,image/webp" capture="user" class="sr-only">
                <div id="{{ $modalId }}-fallback-wrap" class="hidden clay-upload-dropzone p-6 text-center space-y-3">
                    <div class="clay-pill w-12 h-12 mx-auto flex items-center justify-center text-[#1B4332]">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-[#122A1E]">Ambil Foto dengan Kamera HP</p>
                        <p id="{{ $modalId }}-fallback-desc" class="text-xs text-[#52645B] mt-1 leading-relaxed">
                            Ketuk tombol hijau di bawah untuk langsung memotret.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-2">
                        <button type="button"
                                id="{{ $modalId }}-btn-retry"
                                class="hidden clay-pill px-4 py-2 text-xs font-bold text-[#1B4332] cursor-pointer">
                            Coba Lagi
                        </button>
                        <label for="{{ $modalId }}-camera-fallback" class="clay-btn-green px-5 py-2.5 text-xs font-bold text-white inline-flex items-center gap-2 cursor-pointer shadow-sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Buka Kamera HP</span>
                        </label>
                    </div>
                </div>
            </div>

            <p id="{{ $modalId }}-error" class="hidden text-[11px] font-bold text-[#B91C1C] text-center"></p>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3.5 border-t border-[#E3DDD1] flex items-center justify-between gap-3">
            <button type="button"
                    id="{{ $modalId }}-btn-hapus"
                    class="{{ $hasFotoBool ? '' : 'hidden' }} px-3 py-1.5 rounded-full text-xs font-bold text-[#9E2A2B] hover:bg-red-50 transition-colors cursor-pointer">
                Hapus Foto
            </button>
            <button type="button"
                    data-close-foto-modal
                    class="clay-btn-cancel ml-auto px-4 py-2 text-xs font-bold cursor-pointer">
                Batal
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById(@json($modalId));
    if (!modal || modal.dataset.initialized === '1') return;
    modal.dataset.initialized = '1';

    const fotoInput = document.getElementById(@json($fileInputId));
    const hapusInput = document.getElementById(@json($deleteInputId));
    const previewImg = document.getElementById(@json($previewImgId));
    const previewInitials = document.getElementById(@json($previewInitialsId));
    const inlineError = document.getElementById(@json($inlineErrorId));
    const autoSubmitFormId = @json($autoSubmitId);
    const triggerIds = {!! $triggersJson !!};

    const tabStorage = document.getElementById(@json($modalId . '-tab-storage'));
    const tabCamera = document.getElementById(@json($modalId . '-tab-camera'));
    const panelStorage = document.getElementById(@json($modalId . '-panel-storage'));
    const panelCamera = document.getElementById(@json($modalId . '-panel-camera'));
    const dropzone = document.getElementById(@json($modalId . '-dropzone'));
    const cameraViewWrap = document.getElementById(@json($modalId . '-camera-view-wrap'));
    const cameraLiveActions = document.getElementById(@json($modalId . '-live-actions'));
    const cameraVideo = document.getElementById(@json($modalId . '-camera-video'));
    const cameraCanvas = document.getElementById(@json($modalId . '-camera-canvas'));
    const cameraPlaceholder = document.getElementById(@json($modalId . '-camera-placeholder'));
    const cameraStatus = document.getElementById(@json($modalId . '-camera-status'));
    const switchBtn = document.getElementById(@json($modalId . '-btn-switch'));
    const captureBtn = document.getElementById(@json($modalId . '-btn-capture'));
    const fallbackWrap = document.getElementById(@json($modalId . '-fallback-wrap'));
    const fallbackDesc = document.getElementById(@json($modalId . '-fallback-desc'));
    const retryBtn = document.getElementById(@json($modalId . '-btn-retry'));
    const fallbackInput = document.getElementById(@json($modalId . '-camera-fallback'));
    const modalError = document.getElementById(@json($modalId . '-error'));
    const hapusBtn = document.getElementById(@json($modalId . '-btn-hapus'));

    let cameraStream = null;
    let currentFacingMode = 'user';
    let tempObjectUrl = null;

    const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    const ALLOWED_EXTS = ['.jpg', '.jpeg', '.png', '.webp'];
    const MAX_BYTES = 2 * 1024 * 1024;

    const showError = (msg) => {
        if (modalError) {
            modalError.textContent = msg;
            modalError.classList.toggle('hidden', !msg);
        }
        if (inlineError) {
            inlineError.textContent = msg;
            inlineError.classList.toggle('hidden', !msg);
        }
    };

    const validateFile = (file) => {
        if (!file) return 'File tidak ditemukan.';
        const nameLower = String(file.name || '').toLowerCase();
        const hasValidExt = ALLOWED_EXTS.some((ext) => nameLower.endsWith(ext));
        if (!ALLOWED_TYPES.includes(file.type) || !hasValidExt) {
            return 'Format foto harus JPG, PNG, atau WebP.';
        }
        if (file.size > MAX_BYTES) {
            return 'Ukuran foto maksimal 2 MB.';
        }
        return '';
    };

    const stopCamera = () => {
        if (cameraStream) {
            cameraStream.getTracks().forEach((t) => t.stop());
            cameraStream = null;
        }
        if (cameraVideo) {
            cameraVideo.srcObject = null;
            cameraVideo.classList.add('hidden');
        }
        if (cameraPlaceholder) cameraPlaceholder.classList.remove('hidden');
    };

    const cameraViewWrap = document.getElementById(@json($modalId . '-camera-view-wrap'));
    const cameraControls = document.getElementById(@json($modalId . '-camera-controls'));
    const fallbackDesc = document.getElementById(@json($modalId . '-fallback-desc'));
    const retryBtn = document.getElementById(@json($modalId . '-btn-retry'));

    const showCameraFallback = (desc, allowRetry) => {
        if (cameraViewWrap) cameraViewWrap.classList.add('hidden');
        if (cameraControls) {
            cameraControls.classList.add('hidden');
            cameraControls.classList.remove('flex');
        }
        if (fallbackWrap) fallbackWrap.classList.remove('hidden');
        if (fallbackDesc && desc) fallbackDesc.textContent = desc;
        if (retryBtn) retryBtn.classList.toggle('hidden', !allowRetry);
    };

    const startCamera = async () => {
        stopCamera();
        if (fallbackWrap) fallbackWrap.classList.add('hidden');
        if (retryBtn) retryBtn.classList.add('hidden');
        if (cameraViewWrap) cameraViewWrap.classList.remove('hidden');
        if (cameraControls) {
            cameraControls.classList.remove('hidden');
            cameraControls.classList.add('flex');
        }
        if (captureBtn) captureBtn.disabled = true;
        if (cameraStatus) cameraStatus.textContent = 'Mengaktifkan kamera perangkat...';

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showCameraFallback('Ketuk tombol hijau di bawah untuk langsung memotret dari kamera HP Anda.', false);
            return;
        }

        try {
            cameraStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: currentFacingMode },
                audio: false,
            });
            if (cameraVideo) {
                cameraVideo.srcObject = cameraStream;
                cameraVideo.classList.toggle('scale-x-[-1]', currentFacingMode === 'user');
                cameraVideo.classList.remove('hidden');
            }
            if (cameraPlaceholder) cameraPlaceholder.classList.add('hidden');
            if (captureBtn) captureBtn.disabled = false;
        } catch (_) {
            showCameraFallback('Izin kamera belum aktif. Anda bisa ketuk "Coba Lagi" atau langsung pakai kamera HP.', true);
        }
    };

    if (retryBtn) retryBtn.addEventListener('click', startCamera);

    const switchTab = (mode) => {
        showError('');
        const isCam = mode === 'camera';
        if (panelStorage) panelStorage.classList.toggle('hidden', isCam);
        if (panelCamera) panelCamera.classList.toggle('hidden', !isCam);
        if (tabStorage && tabCamera) {
            tabStorage.className = 'px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5 ' + (isCam ? 'text-[#44594D] hover:text-[#122A1E]' : 'clay-nav-active shadow-xs');
            tabCamera.className = 'px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer inline-flex items-center justify-center gap-1.5 ' + (isCam ? 'clay-nav-active shadow-xs' : 'text-[#44594D] hover:text-[#122A1E]');
        }
        if (isCam) {
            startCamera();
        } else {
            stopCamera();
        }
    };

    const closeModal = () => {
        stopCamera();
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        if (modalError) {
            modalError.textContent = '';
            modalError.classList.add('hidden');
        }
    };

    const openModal = () => {
        switchTab('storage');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    };

    const setPreview = (src) => {
        if (!previewImg || !previewInitials) return;
        if (src) {
            previewImg.src = src;
            previewImg.classList.remove('hidden');
            previewInitials.classList.add('hidden');
            if (hapusBtn) hapusBtn.classList.remove('hidden');
        } else {
            previewImg.removeAttribute('src');
            previewImg.classList.add('hidden');
            previewInitials.classList.remove('hidden');
            if (hapusBtn) hapusBtn.classList.add('hidden');
        }
    };

    const applyFile = (file) => {
        const err = validateFile(file);
        if (err) {
            showError(err);
            return false;
        }
        showError('');
        if (fotoInput) {
            try {
                const dt = new DataTransfer();
                dt.items.add(file);
                fotoInput.files = dt.files;
            } catch (_) {
                // ignore if DataTransfer unsupported
            }
        }
        if (hapusInput) hapusInput.value = '0';
        if (tempObjectUrl) URL.revokeObjectURL(tempObjectUrl);
        tempObjectUrl = URL.createObjectURL(file);
        setPreview(tempObjectUrl);
        closeModal();

        if (autoSubmitFormId) {
            const targetForm = document.getElementById(autoSubmitFormId);
            if (targetForm) targetForm.submit();
        }
        return true;
    };

    triggerIds.forEach((id) => {
        const btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', openModal);
    });

    modal.querySelectorAll('[data-close-foto-modal]').forEach((btn) => {
        btn.addEventListener('click', closeModal);
    });
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    if (tabStorage) tabStorage.addEventListener('click', () => switchTab('storage'));
    if (tabCamera) tabCamera.addEventListener('click', () => switchTab('camera'));

    if (fotoInput) {
        fotoInput.addEventListener('change', () => {
            const file = fotoInput.files && fotoInput.files[0];
            if (!file) return;
            if (!applyFile(file)) fotoInput.value = '';
        });
    }

    if (fallbackInput) {
        fallbackInput.addEventListener('change', () => {
            const file = fallbackInput.files && fallbackInput.files[0];
            if (!file) return;
            applyFile(file);
            fallbackInput.value = '';
        });
    }

    if (dropzone) {
        dropzone.addEventListener('click', () => {
            if (fotoInput) fotoInput.click();
        });
        dropzone.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (fotoInput) fotoInput.click();
            }
        });
        ['dragenter', 'dragover'].forEach((evtName) => {
            dropzone.addEventListener(evtName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                dropzone.classList.add('border-[#2D6A4F]', 'bg-[#E6F3EB]/70');
            });
        });
        ['dragleave', 'drop'].forEach((evtName) => {
            dropzone.addEventListener(evtName, (event) => {
                event.preventDefault();
                event.stopPropagation();
                dropzone.classList.remove('border-[#2D6A4F]', 'bg-[#E6F3EB]/70');
            });
        });
        dropzone.addEventListener('drop', (event) => {
            const files = event.dataTransfer && event.dataTransfer.files;
            if (files && files.length > 0) applyFile(files[0]);
        });
    }

    if (switchBtn) {
        switchBtn.addEventListener('click', () => {
            currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
            startCamera();
        });
    }

    if (captureBtn) {
        captureBtn.addEventListener('click', () => {
            if (!cameraVideo || !cameraCanvas || !cameraStream) return;
            const vw = cameraVideo.videoWidth || 640;
            const vh = cameraVideo.videoHeight || 480;
            cameraCanvas.width = vw;
            cameraCanvas.height = vh;
            const ctx = cameraCanvas.getContext('2d');
            if (!ctx) return;
            if (currentFacingMode === 'user') {
                ctx.translate(vw, 0);
                ctx.scale(-1, 1);
            }
            ctx.drawImage(cameraVideo, 0, 0, vw, vh);
            cameraCanvas.toBlob((blob) => {
                if (!blob) {
                    showError('Gagal menangkap gambar dari kamera.');
                    return;
                }
                const capturedFile = new File([blob], 'foto-profil-kamera.jpg', { type: 'image/jpeg' });
                applyFile(capturedFile);
            }, 'image/jpeg', 0.9);
        });
    }

    if (hapusBtn) {
        hapusBtn.addEventListener('click', () => {
            if (fotoInput) fotoInput.value = '';
            if (tempObjectUrl) {
                URL.revokeObjectURL(tempObjectUrl);
                tempObjectUrl = null;
            }
            if (hapusInput) hapusInput.value = '1';
            setPreview('');
            closeModal();

            if (autoSubmitFormId) {
                const targetForm = document.getElementById(autoSubmitFormId);
                if (targetForm) targetForm.submit();
            }
        });
    }
});
</script>
