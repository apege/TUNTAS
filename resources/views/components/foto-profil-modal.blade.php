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
                    class="w-8 h-8 shrink-0 rounded-full bg-[#EFECE5] hover:bg-[#E3DDD1] text-[#142D21] text-sm font-black flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup">
                ✕
            </button>
        </div>

        <!-- Body -->
        <div class="p-5 space-y-4">
            <input type="file" id="{{ $modalId }}-camera-input" accept="image/jpeg,image/png,image/webp" capture="user" class="sr-only">

            <div id="{{ $modalId }}-dropzone"
                 class="clay-upload-dropzone p-6 sm:p-7 flex flex-col items-center justify-center text-center transition-all">
                <div id="{{ $modalId }}-icon-trigger"
                     role="button"
                     tabindex="0"
                     aria-label="Pilih foto dari perangkat"
                     class="clay-pill w-12 h-12 flex items-center justify-center text-[#1B4332] mb-3 cursor-pointer">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>

                <h4 class="font-extrabold text-xs sm:text-sm text-[#142D21]">
                    Pilih, seret, atau ambil foto profil
                </h4>
                <p class="text-[11px] text-[#63796E] mt-1 font-medium">
                    JPG, PNG, atau WebP • Maksimal 2 MB
                </p>

                <div class="mt-4 flex flex-wrap items-center justify-center gap-2.5">
                    <button type="button"
                            id="{{ $modalId }}-btn-gallery"
                            class="clay-pill px-4 py-2 inline-flex items-center gap-2 text-xs font-bold text-[#1B4332] cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                        </svg>
                        <span>Pilih dari Galeri</span>
                    </button>

                    <button type="button"
                            id="{{ $modalId }}-btn-camera"
                            class="clay-btn-green px-4 py-2 inline-flex items-center gap-2 text-xs font-bold text-white cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <circle cx="12" cy="13" r="3" />
                        </svg>
                        <span>Ambil Foto Kamera</span>
                    </button>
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

    const dropzone = document.getElementById(@json($modalId . '-dropzone'));
    const iconTrigger = document.getElementById(@json($modalId . '-icon-trigger'));
    const galleryBtn = document.getElementById(@json($modalId . '-btn-gallery'));
    const cameraBtn = document.getElementById(@json($modalId . '-btn-camera'));
    const cameraInput = document.getElementById(@json($modalId . '-camera-input'));
    const modalError = document.getElementById(@json($modalId . '-error'));
    const hapusBtn = document.getElementById(@json($modalId . '-btn-hapus'));

    let tempObjectUrl = null;
    let isInternalFotoChange = false;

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

    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
        if (modalError) {
            modalError.textContent = '';
            modalError.classList.add('hidden');
        }
    };

    const openModal = () => {
        showError('');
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
        if (hapusInput) {
            hapusInput.value = '0';
        }
        if (tempObjectUrl) URL.revokeObjectURL(tempObjectUrl);
        tempObjectUrl = URL.createObjectURL(file);
        setPreview(tempObjectUrl);
        closeModal();

        if (autoSubmitFormId) {
            const targetForm = document.getElementById(autoSubmitFormId);
            if (targetForm) {
                if (typeof targetForm.requestSubmit === 'function') {
                    targetForm.requestSubmit();
                } else {
                    targetForm.submit();
                }
            }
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

    if (iconTrigger) {
        iconTrigger.addEventListener('click', () => {
            if (fotoInput) fotoInput.click();
        });
        iconTrigger.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                if (fotoInput) fotoInput.click();
            }
        });
    }

    if (galleryBtn) {
        galleryBtn.addEventListener('click', () => {
            if (fotoInput) fotoInput.click();
        });
    }

    if (cameraBtn) {
        cameraBtn.addEventListener('click', () => {
            showError('');
            if (cameraInput) cameraInput.click();
        });
    }

    if (fotoInput) {
        fotoInput.addEventListener('change', () => {
            if (isInternalFotoChange) return;
            const file = fotoInput.files && fotoInput.files[0];
            if (!file) return;
            isInternalFotoChange = true;
            try {
                if (!applyFile(file)) fotoInput.value = '';
            } finally {
                isInternalFotoChange = false;
            }
        });
    }

    if (cameraInput) {
        cameraInput.addEventListener('change', () => {
            const file = cameraInput.files && cameraInput.files[0];
            if (!file) return;
            applyFile(file);
            cameraInput.value = '';
        });
    }

    if (dropzone) {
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

    if (hapusBtn) {
        hapusBtn.addEventListener('click', () => {
            if (fotoInput) fotoInput.value = '';
            if (tempObjectUrl) {
                URL.revokeObjectURL(tempObjectUrl);
                tempObjectUrl = null;
            }
            if (hapusInput) {
                hapusInput.value = '1';
                hapusInput.dispatchEvent(new Event('change', { bubbles: true }));
            }
            setPreview('');
            closeModal();

            if (autoSubmitFormId) {
                const targetForm = document.getElementById(autoSubmitFormId);
                if (targetForm) {
                    if (typeof targetForm.requestSubmit === 'function') {
                        targetForm.requestSubmit();
                    } else {
                        targetForm.submit();
                    }
                }
            }
        });
    }
});
</script>
