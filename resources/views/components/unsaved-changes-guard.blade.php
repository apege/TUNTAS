@props([
    'forms' => [],
])

@php
    $normalizedForms = collect($forms)->map(function ($item) {
        if (is_string($item)) {
            return [
                'id' => $item,
                'title' => 'Perubahan Belum Disimpan',
                'barTitle' => 'Ada perubahan yang belum disimpan',
                'barSubtitle' => 'Simpan perubahan agar tidak hilang atau batalkan.',
                'modalMessage' => 'Anda memiliki perubahan yang belum disimpan. Simpan perubahan sebelum meninggalkan halaman atau batalkan?',
                'saveLabel' => 'Simpan Perubahan',
                'discardLabel' => 'Batalkan Perubahan',
            ];
        }

        return array_merge([
            'id' => '',
            'title' => 'Perubahan Belum Disimpan',
            'barTitle' => 'Ada perubahan yang belum disimpan',
            'barSubtitle' => 'Simpan perubahan agar tidak hilang atau batalkan.',
            'modalMessage' => 'Anda memiliki perubahan yang belum disimpan. Simpan perubahan sebelum meninggalkan halaman atau batalkan?',
            'saveLabel' => 'Simpan Perubahan',
            'discardLabel' => 'Batalkan Perubahan',
        ], $item);
    })->filter(fn ($f) => ! empty($f['id']))->values()->all();
@endphp

<!-- Floating Unsaved Changes Bar -->
<div id="unsaved-changes-bar"
     class="hidden fixed bottom-24 lg:bottom-6 left-1/2 -translate-x-1/2 z-[1140] w-[calc(100%-1.5rem)] max-w-2xl pointer-events-auto transition-all duration-200">
    <div class="rounded-2xl sm:rounded-[28px] bg-[#FCFAF5] px-3.5 py-2.5 sm:px-5 sm:py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-3 border border-[#E3DDD1] shadow-[0_14px_36px_rgba(18,42,30,0.22)]">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-8 h-8 rounded-xl bg-[#FEF3C7] text-[#B45309] flex items-center justify-center shrink-0">
                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                </svg>
            </span>
            <div class="min-w-0">
                <p id="unsaved-bar-title" class="text-xs font-extrabold text-[#122A1E] leading-snug">Ada perubahan yang belum disimpan</p>
                <p id="unsaved-bar-subtitle" class="text-[11px] text-[#60776C] leading-snug">Simpan agar perubahan tidak hilang atau batalkan.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-end gap-2 shrink-0">
            <button type="button"
                    id="btn-unsaved-discard"
                    class="clay-pill px-3 py-1.5 sm:px-3.5 sm:py-2 text-[11px] sm:text-xs font-bold text-[#991B1B] hover:bg-[#FEE2E2] cursor-pointer">
                Batalkan
            </button>
            <button type="button"
                    id="btn-unsaved-save-alt"
                    class="hidden clay-pill px-3 py-1.5 sm:px-3.5 sm:py-2 text-[11px] sm:text-xs font-bold text-[#153425] cursor-pointer">
                Perbarui Kata Sandi
            </button>
            <button type="button"
                    id="btn-unsaved-save"
                    class="clay-btn-green px-3.5 py-1.5 sm:px-4 sm:py-2 text-[11px] sm:text-xs font-bold text-white shadow-sm cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Perubahan Belum Disimpan -->
<div id="unsaved-changes-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="unsaved-modal-title"
     class="hidden fixed inset-0 z-[1260] bg-[#122A1E]/45 backdrop-blur-sm items-center justify-center p-4">
    <div class="clay-card-content w-full max-w-md p-5 sm:p-6 space-y-4">
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-[#FEF3C7] text-[#B45309] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                    </svg>
                </div>
                <div>
                    <h3 id="unsaved-modal-title" class="text-base font-black text-[#122A1E]">Perubahan Belum Disimpan</h3>
                    <p id="unsaved-modal-subtitle" class="text-xs text-[#60776C] mt-0.5">Ada data yang belum tersimpan di halaman ini.</p>
                </div>
            </div>
            <button type="button"
                    id="btn-unsaved-modal-close"
                    class="w-8 h-8 shrink-0 rounded-full bg-[#EFECE5] hover:bg-[#E3DDD1] text-[#142D21] text-sm font-black flex items-center justify-center transition-colors cursor-pointer"
                    aria-label="Tutup peringatan">
                ✕
            </button>
        </div>

        <p id="unsaved-modal-message" class="text-xs text-[#3B5246] leading-relaxed">
            Apakah Anda ingin menyimpan perubahan terlebih dahulu atau membatalkan perubahan sebelum berpindah halaman?
        </p>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2 pt-2">
            <button type="button"
                    id="btn-unsaved-modal-stay"
                    class="clay-pill px-4 py-2 text-xs font-bold text-[#142D21] cursor-pointer">
                Lanjut Edit
            </button>
            <button type="button"
                    id="btn-unsaved-modal-leave"
                    class="px-4 py-2 rounded-full bg-[#FEE2E2] hover:bg-[#FECACA] text-[#991B1B] text-xs font-bold transition-colors cursor-pointer">
                Batalkan Perubahan
            </button>
            <button type="button"
                    id="btn-unsaved-modal-save"
                    class="clay-btn-green px-4 py-2 text-xs font-bold text-white shadow-sm cursor-pointer">
                Simpan Perubahan
            </button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const formConfigs = @json($normalizedForms);
    const registered = formConfigs
        .map((cfg) => ({ cfg, el: document.getElementById(cfg.id) }))
        .filter((entry) => entry.el !== null);

    if (registered.length === 0) return;

    const forms = registered.map((entry) => entry.el);
    const bar = document.getElementById('unsaved-changes-bar');
    const barTitle = document.getElementById('unsaved-bar-title');
    const barSubtitle = document.getElementById('unsaved-bar-subtitle');
    const modal = document.getElementById('unsaved-changes-modal');
    const modalTitle = document.getElementById('unsaved-modal-title');
    const modalSubtitle = document.getElementById('unsaved-modal-subtitle');
    const modalMessage = document.getElementById('unsaved-modal-message');

    const btnBarDiscard = document.getElementById('btn-unsaved-discard');
    const btnBarSave = document.getElementById('btn-unsaved-save');
    const btnBarSaveAlt = document.getElementById('btn-unsaved-save-alt');
    const btnModalClose = document.getElementById('btn-unsaved-modal-close');
    const btnModalStay = document.getElementById('btn-unsaved-modal-stay');
    const btnModalLeave = document.getElementById('btn-unsaved-modal-leave');
    const btnModalSave = document.getElementById('btn-unsaved-modal-save');

    let isSubmitting = false;
    let pendingHref = null;
    let dirtyEntries = [];

    const getFieldKey = (el, index) => `${el.name || el.id || 'field'}_${index}`;

    const readFieldValue = (el) => {
        if (el.type === 'checkbox' || el.type === 'radio') {
            return el.checked ? '1' : '0';
        }
        if (el.type === 'file') {
            return el.files && el.files.length > 0 ? el.files[0].name : '';
        }
        return el.value ?? '';
    };

    const snapshots = new Map();
    const captureSnapshots = () => {
        forms.forEach((form) => {
            const snap = {};
            Array.from(form.elements).forEach((el, idx) => {
                if (!el.name || el.disabled || ((el.type === 'hidden') && (el.name === '_token' || el.name === '_method'))) {
                    return;
                }
                if (el.tagName === 'BUTTON' || el.type === 'submit') return;
                snap[getFieldKey(el, idx)] = readFieldValue(el);
            });
            snapshots.set(form, snap);
        });
    };

    const updateContextualCopy = () => {
        if (dirtyEntries.length === 0) return;

        if (dirtyEntries.length === 1) {
            const { cfg } = dirtyEntries[0];
            if (barTitle) barTitle.textContent = cfg.barTitle;
            if (barSubtitle) barSubtitle.textContent = cfg.barSubtitle;
            if (btnBarSave) btnBarSave.textContent = cfg.saveLabel;
            if (btnBarSaveAlt) btnBarSaveAlt.classList.add('hidden');
            if (btnBarDiscard) btnBarDiscard.textContent = cfg.discardLabel;

            if (modalTitle) modalTitle.textContent = cfg.title;
            if (modalSubtitle) modalSubtitle.textContent = cfg.barTitle;
            if (modalMessage) modalMessage.textContent = cfg.modalMessage;
            if (btnModalSave) btnModalSave.textContent = cfg.saveLabel;
            if (btnModalLeave) btnModalLeave.textContent = cfg.discardLabel;
            return;
        }

        // More than one form is dirty at the same time (e.g., Informasi Akun AND Ubah Kata Sandi)
        const primary = dirtyEntries[0].cfg;
        const secondary = dirtyEntries[1].cfg;
        if (barTitle) barTitle.textContent = 'Informasi akun & kata sandi belum disimpan';
        if (barSubtitle) barSubtitle.textContent = 'Pilih bagian yang ingin disimpan atau batalkan semua perubahan.';
        if (btnBarSave) btnBarSave.textContent = primary.saveLabel;
        if (btnBarSaveAlt) {
            btnBarSaveAlt.textContent = secondary.saveLabel;
            btnBarSaveAlt.classList.remove('hidden');
        }
        if (btnBarDiscard) btnBarDiscard.textContent = 'Batalkan Semua';

        if (modalTitle) modalTitle.textContent = 'Perubahan Profil & Kata Sandi Belum Disimpan';
        if (modalSubtitle) modalSubtitle.textContent = 'Ada dua bagian yang sedang diubah dan belum disimpan.';
        if (modalMessage) modalMessage.textContent = 'Anda mengubah informasi akun sekaligus mengisi pembaruan kata sandi. Pilih lanjut edit untuk menyimpan masing-masing, atau batalkan sebelum meninggalkan halaman.';
        if (btnModalSave) btnModalSave.textContent = primary.saveLabel;
        if (btnModalLeave) btnModalLeave.textContent = 'Batalkan & Tinggalkan';
    };

    const checkDirty = () => {
        dirtyEntries = [];
        for (const entry of registered) {
            const snap = snapshots.get(entry.el) || {};
            const elements = Array.from(entry.el.elements);
            for (let idx = 0; idx < elements.length; idx++) {
                const el = elements[idx];
                if (!el.name || el.disabled || ((el.type === 'hidden') && (el.name === '_token' || el.name === '_method'))) {
                    continue;
                }
                if (el.tagName === 'BUTTON' || el.type === 'submit') continue;
                const key = getFieldKey(el, idx);
                if ((snap[key] ?? '') !== readFieldValue(el)) {
                    dirtyEntries.push(entry);
                    break;
                }
            }
        }

        const isDirty = dirtyEntries.length > 0;
        if (bar) {
            bar.classList.toggle('hidden', !isDirty);
        }
        if (isDirty) {
            updateContextualCopy();
            if (typeof syncBarForMobileKeyboard === 'function') {
                syncBarForMobileKeyboard();
            }
        }
        return isDirty;
    };

    const resetForms = () => {
        forms.forEach((form) => {
            form.reset();
            form.querySelectorAll('input').forEach((inp) => {
                inp.dispatchEvent(new Event('input', { bubbles: true }));
            });
        });
        checkDirty();
    };

    const submitTargetForm = (entryIndex = 0) => {
        const target = dirtyEntries[entryIndex]?.el || dirtyEntries[0]?.el || forms[0];
        if (!target) return;

        if (typeof target.requestSubmit === 'function') {
            // Only fires `submit` (which sets isSubmitting = true) if HTML5 validation succeeds
            target.requestSubmit();
        } else {
            isSubmitting = true;
            target.submit();
        }
    };

    const openLeaveModal = (href) => {
        pendingHref = href;
        updateContextualCopy();
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    };

    const closeLeaveModal = () => {
        pendingHref = null;
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    captureSnapshots();

    forms.forEach((form) => {
        form.addEventListener('input', checkDirty);
        form.addEventListener('change', checkDirty);
        form.addEventListener('submit', () => {
            isSubmitting = true;
        });
    });

    // Any other form on the profile page (notification toggle, auto-submit photo form, logout) should not trigger beforeunload
    document.querySelectorAll('form').forEach((otherForm) => {
        if (!forms.includes(otherForm)) {
            otherForm.addEventListener('submit', () => {
                isSubmitting = true;
            });
        }
    });

    if (btnBarDiscard) btnBarDiscard.addEventListener('click', resetForms);
    if (btnBarSave) btnBarSave.addEventListener('click', () => submitTargetForm(0));
    if (btnBarSaveAlt) btnBarSaveAlt.addEventListener('click', () => submitTargetForm(1));
    if (btnModalClose) btnModalClose.addEventListener('click', closeLeaveModal);
    if (btnModalStay) btnModalStay.addEventListener('click', closeLeaveModal);
    if (btnModalSave) {
        btnModalSave.addEventListener('click', () => {
            closeLeaveModal();
            submitTargetForm();
        });
    }
    if (btnModalLeave) {
        btnModalLeave.addEventListener('click', () => {
            const targetUrl = pendingHref;
            resetForms();
            closeLeaveModal();
            if (targetUrl) {
                window.location.href = targetUrl;
            }
        });
    }
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeLeaveModal();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeLeaveModal();
        }
    });

    // Intercept any internal link click when there are unsaved changes
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.target === '_blank' || link.hasAttribute('download')) {
            return;
        }
        if (checkDirty() && !isSubmitting) {
            e.preventDefault();
            openLeaveModal(link.href);
        }
    });

    window.addEventListener('beforeunload', (e) => {
        if (checkDirty() && !isSubmitting) {
            e.preventDefault();
            e.returnValue = '';
        }
    });

    // Pindahkan floating bar ke atas layar saat keyboard mobile terbuka (support resizes-visual & resizes-content)
    let baseViewportHeight = Math.max(
        window.innerHeight,
        window.visualViewport ? window.visualViewport.height : 0
    );
    let lastViewportWidth = window.innerWidth;

    const syncBarForMobileKeyboard = () => {
        if (!bar) return;
        if (Math.abs(window.innerWidth - lastViewportWidth) > 80) {
            lastViewportWidth = window.innerWidth;
            baseViewportHeight = Math.max(
                window.innerHeight,
                window.visualViewport ? window.visualViewport.height : 0
            );
        }

        const currentHeight = window.visualViewport ? window.visualViewport.height : window.innerHeight;
        if (currentHeight > baseViewportHeight) {
            baseViewportHeight = currentHeight;
        }

        const isMobile = window.innerWidth < 1024;
        const viewportShrink = (baseViewportHeight - currentHeight) > 140;
        const dockTop = isMobile && viewportShrink;

        bar.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-6');
        bar.classList.toggle('top-3', dockTop);
        bar.classList.toggle('bottom-24', !dockTop);
        bar.style.top = dockTop ? `${Math.max(12, Math.round((window.visualViewport?.offsetTop || 0) + 12))}px` : '';
    };

    syncBarForMobileKeyboard();

    if (window.visualViewport) {
        window.visualViewport.addEventListener('resize', syncBarForMobileKeyboard);
        window.visualViewport.addEventListener('scroll', syncBarForMobileKeyboard);
    }
    window.addEventListener('resize', syncBarForMobileKeyboard);
});
</script>
