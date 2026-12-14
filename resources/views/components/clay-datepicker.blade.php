@props([
    'name',
    'id' => null,
    'value' => '',
    'placeholder' => 'Pilih tanggal...',
])

@php
    $uid = $id ?? 'clay-dp-' . \Illuminate\Support\Str::random(6);
@endphp

<div class="relative" data-clay-datepicker-wrap="{{ $uid }}">
    <input type="hidden" name="{{ $name }}" id="{{ $uid }}-input" value="{{ $value }}">

    <button type="button"
            onclick="toggleClayDatepicker('{{ $uid }}', event)"
            class="clay-select-trigger w-full px-4 py-2.5 flex items-center justify-between gap-2 text-xs font-bold text-[#142D21] rounded-2xl cursor-pointer">
        <span class="flex items-center gap-2 min-w-0">
            <svg class="w-4 h-4 text-[#245640] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <rect x="3" y="4" width="18" height="18" rx="3" />
                <line x1="16" y1="2" x2="16" y2="6" />
                <line x1="8" y1="2" x2="8" y2="6" />
                <line x1="3" y1="10" x2="21" y2="10" />
            </svg>
            <span id="{{ $uid }}-label" class="truncate {{ $value ? 'text-[#122A1E]' : 'text-[#798D82] font-semibold' }}">
                {{ $value ? \Carbon\Carbon::parse($value)->locale('id')->isoFormat('D MMM Y') : $placeholder }}
            </span>
        </span>
        <svg class="w-3.5 h-3.5 text-[#52665B] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>

    <div id="{{ $uid }}-panel"
         data-clay-dropdown
         class="clay-dropdown-panel hidden absolute left-0 sm:left-auto sm:right-0 bottom-full mb-2 w-72 max-w-[calc(100vw-2rem)] p-3.5 z-[1080] space-y-3 shadow-2xl">
        <!-- Month / Year Header -->
        <div class="flex items-center justify-between gap-2">
            <button type="button" onclick="shiftClayDatepickerMonth('{{ $uid }}', -1, event)"
                    class="clay-pill w-7 h-7 flex items-center justify-center text-xs font-black text-[#1B4332] cursor-pointer" aria-label="Bulan sebelumnya">
                ‹
            </button>
            <span id="{{ $uid }}-month-title" class="text-xs font-black text-[#122A1E]"></span>
            <button type="button" onclick="shiftClayDatepickerMonth('{{ $uid }}', 1, event)"
                    class="clay-pill w-7 h-7 flex items-center justify-center text-xs font-black text-[#1B4332] cursor-pointer" aria-label="Bulan berikutnya">
                ›
            </button>
        </div>

        <!-- Day Names -->
        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-extrabold text-[#6B8074]">
            <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
        </div>

        <!-- Days Grid -->
        <div id="{{ $uid }}-grid" class="grid grid-cols-7 gap-1 text-center"></div>

        <!-- Footer Actions -->
        <div class="pt-2 border-t border-[#E3DDD1] flex items-center justify-between text-[11px]">
            <button type="button" onclick="clearClayDatepicker('{{ $uid }}', '{{ $placeholder }}', event)"
                    class="font-bold text-[#9E2A2B] hover:underline cursor-pointer">
                Hapus
            </button>
            <button type="button" onclick="selectTodayClayDatepicker('{{ $uid }}', event)"
                    class="font-extrabold text-[#1B4332] hover:underline cursor-pointer">
                Hari Ini
            </button>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
    window._clayDpState = window._clayDpState || {};

    window.toggleClayDatepicker = function(uid, event) {
        if (event) event.stopPropagation();
        const panel = document.getElementById(uid + '-panel');
        if (!panel) return;

        if (typeof window.closeAllAdminRtDropdowns === 'function') {
            window.closeAllAdminRtDropdowns(uid + '-panel');
        }

        const isHidden = panel.classList.contains('hidden');
        panel.classList.toggle('hidden');

        if (isHidden) {
            const val = document.getElementById(uid + '-input')?.value;
            const base = val ? new Date(val + 'T00:00:00') : new Date();
            window._clayDpState[uid] = { year: base.getFullYear(), month: base.getMonth() };
            window.renderClayDatepicker(uid);
            if (typeof window.clampDropdownToViewport === 'function') {
                window.clampDropdownToViewport(panel);
            }
        }
    };

    window.shiftClayDatepickerMonth = function(uid, delta, event) {
        if (event) event.stopPropagation();
        const st = window._clayDpState[uid] || { year: new Date().getFullYear(), month: new Date().getMonth() };
        st.month += delta;
        if (st.month < 0) { st.month = 11; st.year--; }
        if (st.month > 11) { st.month = 0; st.year++; }
        window._clayDpState[uid] = st;
        window.renderClayDatepicker(uid);
    };

    window.renderClayDatepicker = function(uid) {
        const st = window._clayDpState[uid];
        if (!st) return;

        const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        document.getElementById(uid + '-month-title').textContent = months[st.month] + ' ' + st.year;

        const grid = document.getElementById(uid + '-grid');
        grid.innerHTML = '';

        const firstDay = new Date(st.year, st.month, 1).getDay();
        const daysInMonth = new Date(st.year, st.month + 1, 0).getDate();
        const selectedVal = document.getElementById(uid + '-input')?.value;
        const today = new Date();
        const todayStr = today.getFullYear() + '-' + String(today.getMonth() + 1).padStart(2, '0') + '-' + String(today.getDate()).padStart(2, '0');

        for (let i = 0; i < firstDay; i++) {
            grid.appendChild(document.createElement('span'));
        }

        for (let d = 1; d <= daysInMonth; d++) {
            const iso = st.year + '-' + String(st.month + 1).padStart(2, '0') + '-' + String(d).padStart(2, '0');
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.textContent = d;

            const isSelected = iso === selectedVal;
            const isToday = iso === todayStr;

            btn.className = 'w-8 h-8 mx-auto rounded-xl text-[11px] font-bold transition-all cursor-pointer ' +
                (isSelected
                    ? 'clay-nav-active shadow-xs'
                    : (isToday
                        ? 'bg-[#DCEFE4] text-[#1B4332] ring-1 ring-[#245640]/30'
                        : 'text-[#142D21] hover:bg-[#EFECE5]'));

            btn.onclick = function(e) {
                e.stopPropagation();
                document.getElementById(uid + '-input').value = iso;
                const labelEl = document.getElementById(uid + '-label');
                labelEl.textContent = d + ' ' + shortMonths[st.month] + ' ' + st.year;
                labelEl.classList.remove('text-[#798D82]', 'font-semibold');
                labelEl.classList.add('text-[#122A1E]');
                document.getElementById(uid + '-panel').classList.add('hidden');
            };

            grid.appendChild(btn);
        }
    };

    window.clearClayDatepicker = function(uid, placeholder, event) {
        if (event) event.stopPropagation();
        document.getElementById(uid + '-input').value = '';
        const labelEl = document.getElementById(uid + '-label');
        labelEl.textContent = placeholder;
        labelEl.classList.add('text-[#798D82]', 'font-semibold');
        labelEl.classList.remove('text-[#122A1E]');
        document.getElementById(uid + '-panel').classList.add('hidden');
    };

    window.selectTodayClayDatepicker = function(uid, event) {
        if (event) event.stopPropagation();
        const now = new Date();
        const iso = now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0') + '-' + String(now.getDate()).padStart(2, '0');
        const shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        document.getElementById(uid + '-input').value = iso;
        const labelEl = document.getElementById(uid + '-label');
        labelEl.textContent = now.getDate() + ' ' + shortMonths[now.getMonth()] + ' ' + now.getFullYear();
        labelEl.classList.remove('text-[#798D82]', 'font-semibold');
        labelEl.classList.add('text-[#122A1E]');
        document.getElementById(uid + '-panel').classList.add('hidden');
    };
</script>
@endpush
@endonce
