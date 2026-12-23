@props([
    'action',
    'formId' => 'password-form',
])

<section class="clay-card-content p-5 sm:p-6">
    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E3DDD1] mb-4">
        <div>
            <h3 class="text-base font-black text-[#122A1E]">Ubah Kata Sandi</h3>
            <p class="text-[11px] text-[#60776C] mt-0.5">Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol.</p>
        </div>
        <span class="px-2.5 py-1 rounded-full bg-[#E8F1EC] text-[#1B4332] text-[10px] font-extrabold">Keamanan Akun</span>
    </div>

    <form id="{{ $formId }}" action="{{ $action }}" method="POST" class="space-y-4">
        @csrf
        @method('PUT')

        <div>
            <label class="block text-xs font-extrabold text-[#142D21] mb-1">Kata Sandi Saat Ini</label>
            <div class="relative">
                <input type="password"
                       name="current_password"
                       required
                       autocomplete="current-password"
                       placeholder="Masukkan kata sandi saat ini"
                       class="w-full neu-search-input px-3.5 py-2.5 pr-10 text-xs text-[#122A1E] rounded-xl focus:outline-none">
                <button type="button"
                        data-toggle-password
                        class="absolute inset-y-0 right-2.5 flex items-center text-[#60776C] hover:text-[#122A1E] cursor-pointer"
                        aria-label="Tampilkan atau sembunyikan kata sandi saat ini">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </button>
            </div>
            @error('current_password', 'passwordUpdate')
                <p class="text-[11px] font-bold text-[#B91C1C] mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-start">
            <div>
                <div class="flex items-center justify-between gap-2 mb-1 relative">
                    <div class="flex items-center gap-1.5">
                        <label class="block text-xs font-extrabold text-[#142D21]">Kata Sandi Baru</label>
                        <button type="button"
                                data-pw-info-toggle
                                aria-expanded="false"
                                aria-label="Lihat syarat keamanan kata sandi"
                                title="Syarat kata sandi"
                                class="w-4 h-4 rounded-full bg-[#E8F1EC] hover:bg-[#D8F3DC] text-[#1B4332] inline-flex items-center justify-center transition-colors cursor-pointer">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                            </svg>
                        </button>
                    </div>
                    <span data-pw-strength-label class="text-[10px] font-extrabold text-[#60776C]"></span>

                    <!-- Popover Checklist Syarat Kata Sandi -->
                    <div data-pw-info-popover
                         class="hidden absolute left-0 bottom-full mb-2 sm:bottom-auto sm:top-full sm:mt-2 w-64 max-w-[calc(100vw-3rem)] rounded-2xl !bg-[#FCFAF5] p-3.5 z-[1170] shadow-[0_14px_36px_rgba(18,42,30,0.22)] border border-[#E3DDD1] space-y-2 text-left">
                        <p class="text-[11px] font-black text-[#122A1E]">Syarat Kata Sandi Baru</p>
                        <div class="space-y-1.5 text-[11px] font-semibold">
                            <span data-pw-rule="length" class="flex items-center gap-2 text-[#60776C]">
                                <span data-pw-dot class="w-2 h-2 rounded-full bg-[#9BA9A1] shrink-0"></span>
                                Minimal 8 karakter
                            </span>
                            <span data-pw-rule="upper" class="flex items-center gap-2 text-[#60776C]">
                                <span data-pw-dot class="w-2 h-2 rounded-full bg-[#9BA9A1] shrink-0"></span>
                                Huruf besar (A–Z)
                            </span>
                            <span data-pw-rule="lower" class="flex items-center gap-2 text-[#60776C]">
                                <span data-pw-dot class="w-2 h-2 rounded-full bg-[#9BA9A1] shrink-0"></span>
                                Huruf kecil (a–z)
                            </span>
                            <span data-pw-rule="number" class="flex items-center gap-2 text-[#60776C]">
                                <span data-pw-dot class="w-2 h-2 rounded-full bg-[#9BA9A1] shrink-0"></span>
                                Angka (0–9)
                            </span>
                            <span data-pw-rule="symbol" class="flex items-center gap-2 text-[#60776C]">
                                <span data-pw-dot class="w-2 h-2 rounded-full bg-[#9BA9A1] shrink-0"></span>
                                Simbol (!@#$...)
                            </span>
                            <span data-pw-rule="match" class="flex items-center gap-2 text-[#60776C]">
                                <span data-pw-dot class="w-2 h-2 rounded-full bg-[#9BA9A1] shrink-0"></span>
                                Konfirmasi kata sandi cocok
                            </span>
                        </div>
                    </div>
                </div>

                <div class="relative">
                    <input type="password"
                           name="password"
                           data-pw-new
                           required
                           autocomplete="new-password"
                           placeholder="Min. 8 karakter + simbol"
                           class="w-full neu-search-input px-3.5 py-2.5 pr-10 text-xs text-[#122A1E] rounded-xl focus:outline-none">
                    <button type="button"
                            data-toggle-password
                            class="absolute inset-y-0 right-2.5 flex items-center text-[#60776C] hover:text-[#122A1E] cursor-pointer"
                            aria-label="Tampilkan atau sembunyikan kata sandi baru">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>
                </div>

                <!-- Compact Progress Bar (Merah -> Oren -> Kuning -> Hijau) -->
                <div class="mt-2 w-full h-1.5 rounded-full bg-[#E3DDD1] overflow-hidden">
                    <div data-pw-strength-bar class="h-full w-0 rounded-full transition-all duration-300 bg-[#9BA9A1]"></div>
                </div>

                @error('password', 'passwordUpdate')
                    <p class="text-[11px] font-bold text-[#B91C1C] mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-xs font-extrabold text-[#142D21] mb-1">Konfirmasi Kata Sandi Baru</label>
                <div class="relative">
                    <input type="password"
                           name="password_confirmation"
                           data-pw-confirm
                           required
                           autocomplete="new-password"
                           placeholder="Ulangi kata sandi baru"
                           class="w-full neu-search-input px-3.5 py-2.5 pr-10 text-xs text-[#122A1E] rounded-xl focus:outline-none">
                    <button type="button"
                            data-toggle-password
                            class="absolute inset-y-0 right-2.5 flex items-center text-[#60776C] hover:text-[#122A1E] cursor-pointer"
                            aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <button type="submit" class="sr-only" tabindex="-1">Perbarui Kata Sandi</button>
    </form>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById(@json($formId));
    if (!form) return;

    form.querySelectorAll('[data-toggle-password]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement?.querySelector('input');
            if (!input) return;
            input.type = input.type === 'password' ? 'text' : 'password';
        });
    });

    const infoToggle = form.querySelector('[data-pw-info-toggle]');
    const infoPopover = form.querySelector('[data-pw-info-popover]');

    const closePopover = () => {
        if (!infoPopover || !infoToggle) return;
        infoPopover.classList.add('hidden');
        infoToggle.setAttribute('aria-expanded', 'false');
    };

    if (infoToggle && infoPopover) {
        infoToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = infoPopover.classList.contains('hidden');
            infoPopover.classList.toggle('hidden', !isHidden);
            infoToggle.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        });

        document.addEventListener('click', (e) => {
            if (!infoPopover.contains(e.target) && !infoToggle.contains(e.target)) {
                closePopover();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closePopover();
        });
    }

    const newPw = form.querySelector('[data-pw-new]');
    const confirmPw = form.querySelector('[data-pw-confirm]');
    const bar = form.querySelector('[data-pw-strength-bar]');
    const label = form.querySelector('[data-pw-strength-label]');

    const setRuleState = (name, ok) => {
        const el = form.querySelector(`[data-pw-rule="${name}"]`);
        if (!el) return;
        const dot = el.querySelector('[data-pw-dot]');
        el.classList.toggle('text-[#16A34A]', ok);
        el.classList.toggle('font-bold', ok);
        el.classList.toggle('text-[#60776C]', !ok);
        if (dot) {
            dot.classList.toggle('bg-[#16A34A]', ok);
            dot.classList.toggle('bg-[#9BA9A1]', !ok);
        }
    };

    const evaluate = () => {
        const val = newPw ? newPw.value : '';
        const confirmVal = confirmPw ? confirmPw.value : '';

        const checks = {
            length: val.length >= 8,
            upper: /[A-Z]/.test(val),
            lower: /[a-z]/.test(val),
            number: /[0-9]/.test(val),
            symbol: /[^A-Za-z0-9]/.test(val),
            match: val.length > 0 && val === confirmVal,
        };

        Object.entries(checks).forEach(([k, v]) => setRuleState(k, v));

        const score = [checks.length, checks.upper, checks.lower, checks.number, checks.symbol].filter(Boolean).length;

        if (bar && label) {
            bar.className = 'h-full rounded-full transition-all duration-300';
            if (val.length === 0) {
                bar.style.width = '0%';
                bar.classList.add('bg-[#9BA9A1]');
                label.textContent = '';
                label.className = 'text-[10px] font-extrabold text-[#60776C]';
            } else if (score <= 2) {
                bar.style.width = score === 1 ? '20%' : '40%';
                bar.classList.add('bg-[#EF4444]');
                label.textContent = 'Lemah';
                label.className = 'text-[10px] font-extrabold text-[#DC2626]';
            } else if (score === 3) {
                bar.style.width = '60%';
                bar.classList.add('bg-[#F97316]');
                label.textContent = 'Sedang';
                label.className = 'text-[10px] font-extrabold text-[#EA580C]';
            } else if (score === 4) {
                bar.style.width = '80%';
                bar.classList.add('bg-[#EAB308]');
                label.textContent = 'Hampir Kuat';
                label.className = 'text-[10px] font-extrabold text-[#CA8A04]';
            } else {
                bar.style.width = '100%';
                bar.classList.add('bg-[#16A34A]');
                label.textContent = 'Kuat';
                label.className = 'text-[10px] font-extrabold text-[#16A34A]';
            }
        }

        if (newPw) {
            if (val.length > 0 && !(checks.length && checks.upper && checks.lower && checks.number && checks.symbol)) {
                newPw.setCustomValidity('Kata sandi baru harus minimal 8 karakter serta mengandung huruf besar, huruf kecil, angka, dan simbol.');
            } else {
                newPw.setCustomValidity('');
            }
        }

        if (confirmPw) {
            if (confirmVal.length > 0 && val !== confirmVal) {
                confirmPw.setCustomValidity('Konfirmasi kata sandi baru tidak cocok.');
            } else {
                confirmPw.setCustomValidity('');
            }
        }
    };

    if (newPw) newPw.addEventListener('input', evaluate);
    if (confirmPw) confirmPw.addEventListener('input', evaluate);
    evaluate();
});
</script>
