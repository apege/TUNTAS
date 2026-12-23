@props([
    'action',
    'placeholder' => 'Cari...',
    'search' => '',
])

<form action="{{ $action }}"
      method="GET"
      id="header-search-form"
      data-autocomplete-url="{{ route('search.autocomplete') }}"
      class="order-3 lg:order-2 relative w-full lg:w-64 xl:w-80 2xl:w-96 shrink-0 m-0">
    <div class="neu-search-input flex items-center px-4 py-2.5 sm:py-3 border border-white/75">
        <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5 text-[#3B5246] shrink-0 mr-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.3">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
        <input type="text"
               name="q"
               id="dashboard-search"
               value="{{ $search }}"
               placeholder="{{ $placeholder }}"
               autocomplete="off"
               aria-autocomplete="list"
               aria-controls="header-search-dropdown"
               aria-expanded="false"
               class="w-full bg-transparent border-0 p-0 text-xs sm:text-sm font-semibold text-[#122A1E] placeholder-[#5F7469] focus:outline-none focus:ring-0">
        @if (!empty($search))
            <a href="{{ $action }}"
               class="w-5 h-5 rounded-full bg-[#D5CEC0] hover:bg-[#C6BEB0] text-[#142D21] text-[10px] font-black flex items-center justify-center ml-2 shrink-0 transition-colors"
               title="Hapus pencarian"
               aria-label="Hapus pencarian">✕</a>
        @endif
    </div>

    <!-- Live Autocomplete Dropdown -->
    <div id="header-search-dropdown"
         role="listbox"
         class="hidden absolute left-0 right-0 mt-2 clay-card-content p-2 z-[1150] shadow-2xl border border-white/95 max-h-80 overflow-y-auto custom-scrollbar space-y-1 text-left">
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('header-search-form');
    const input = document.getElementById('dashboard-search');
    const dropdown = document.getElementById('header-search-dropdown');
    if (!form || !input || !dropdown) return;

    const endpoint = form.dataset.autocompleteUrl;
    let debounceTimer = null;
    let activeIndex = -1;
    let currentItems = [];
    let abortCtrl = null;

    const badgeTone = (type) => {
        switch (type) {
            case 'kasus':
                return 'bg-[#DBEAFE] text-[#1D4ED8]';
            case 'pengumuman':
                return 'bg-[#FEF3C7] text-[#B45309]';
            case 'warga':
            case 'petugas':
                return 'bg-[#EDE9FE] text-[#6D28D9]';
            case 'riwayat':
                return 'bg-[#E8F1EC] text-[#1B4332]';
            default:
                return 'bg-[#D8F3DC] text-[#1B4332]';
        }
    };

    const closeDropdown = () => {
        dropdown.classList.add('hidden');
        input.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
    };

    const openDropdown = () => {
        dropdown.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
    };

    const highlightItem = (nextIdx) => {
        const optionEls = dropdown.querySelectorAll('[data-ac-index]');
        if (optionEls.length === 0) {
            activeIndex = -1;
            return;
        }
        activeIndex = ((nextIdx % optionEls.length) + optionEls.length) % optionEls.length;
        optionEls.forEach((el, idx) => {
            const selected = idx === activeIndex;
            el.classList.toggle('bg-[#E8F1EC]', selected);
            el.setAttribute('aria-selected', selected ? 'true' : 'false');
        });
    };

    const renderItems = (items, query) => {
        currentItems = items || [];
        activeIndex = -1;
        dropdown.innerHTML = '';

        if (currentItems.length === 0) {
            const emptyDiv = document.createElement('div');
            emptyDiv.className = 'px-3 py-2.5 text-xs text-[#60776C] font-medium';
            emptyDiv.textContent = `Tidak ada saran cepat untuk "${query}". Tekan Enter untuk cari semua.`;
            dropdown.appendChild(emptyDiv);
            openDropdown();
            return;
        }

        currentItems.forEach((item, index) => {
            const link = document.createElement('a');
            link.href = item.url;
            link.setAttribute('role', 'option');
            link.setAttribute('aria-selected', 'false');
            link.dataset.acIndex = String(index);
            link.className = 'flex items-start justify-between gap-2.5 px-3 py-2 rounded-xl hover:bg-[#EFEAE0] transition-colors cursor-pointer';

            const leftWrap = document.createElement('div');
            leftWrap.className = 'min-w-0 flex-1';

            const titleEl = document.createElement('p');
            titleEl.className = 'text-xs font-extrabold text-[#122A1E] truncate';
            titleEl.textContent = item.title || '';

            const subEl = document.createElement('p');
            subEl.className = 'text-[11px] text-[#60776C] truncate mt-0.5';
            subEl.textContent = item.subtitle || '';

            leftWrap.appendChild(titleEl);
            leftWrap.appendChild(subEl);

            const badge = document.createElement('span');
            badge.className = `px-2 py-0.5 rounded-full text-[10px] font-extrabold shrink-0 ${badgeTone(item.type)}`;
            badge.textContent = item.badge || 'Hasil';

            link.appendChild(leftWrap);
            link.appendChild(badge);
            dropdown.appendChild(link);
        });

        openDropdown();
    };

    const fetchSuggestions = async (query) => {
        if (!endpoint || query.length < 1) {
            closeDropdown();
            return;
        }

        if (abortCtrl) abortCtrl.abort();
        abortCtrl = new AbortController();

        try {
            const url = `${endpoint}?q=${encodeURIComponent(query)}`;
            const resp = await fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                signal: abortCtrl.signal,
            });
            if (!resp.ok) return;
            const data = await resp.json();
            if (input.value.trim() === query) {
                renderItems(data.items || [], query);
            }
        } catch (err) {
            if (err && err.name !== 'AbortError') {
                closeDropdown();
            }
        }
    };

    input.addEventListener('input', () => {
        const q = input.value.trim();
        clearTimeout(debounceTimer);
        if (q.length < 1) {
            closeDropdown();
            return;
        }
        debounceTimer = setTimeout(() => fetchSuggestions(q), 180);
    });

    input.addEventListener('focus', () => {
        const q = input.value.trim();
        if (q.length >= 1) {
            if (currentItems.length > 0) {
                openDropdown();
            } else {
                fetchSuggestions(q);
            }
        }
    });

    input.addEventListener('keydown', (e) => {
        if (dropdown.classList.contains('hidden')) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            highlightItem(activeIndex + 1);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            highlightItem(activeIndex - 1);
        } else if (e.key === 'Enter' && activeIndex >= 0 && currentItems[activeIndex]) {
            e.preventDefault();
            window.location.href = currentItems[activeIndex].url;
        } else if (e.key === 'Escape') {
            closeDropdown();
        }
    });

    document.addEventListener('click', (e) => {
        if (!form.contains(e.target)) {
            closeDropdown();
        }
    });
});
</script>
