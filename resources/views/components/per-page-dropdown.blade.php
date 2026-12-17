@props([
    'perPage' => 10,
    'id' => 'table-per-page',
    'align' => 'right',
    'fullMobile' => false,
])

@php
    $currentPerPage = in_array((int) $perPage, [10, 20, 50, 100], true) ? (int) $perPage : 10;
    $menuId = $id . '-menu';
    $chevronId = $id . '-chevron';
    $alignClass = $align === 'left' ? 'left-0' : 'right-0';
    $wrapWidthClass = $fullMobile ? 'w-full sm:w-auto' : '';
    $btnLayoutClass = $fullMobile ? 'w-full sm:w-auto justify-between sm:justify-start' : '';
@endphp

<div class="relative shrink-0 {{ $wrapWidthClass }}">
    <button type="button"
            onclick="togglePerPageDropdown('{{ $menuId }}', event)"
            class="clay-select-trigger {{ $btnLayoutClass }} px-3.5 py-2.5 sm:py-2 flex items-center gap-2 text-xs font-bold text-[#142D21] whitespace-nowrap cursor-pointer">
        <span>Tampilkan {{ $currentPerPage }}</span>
        <svg id="{{ $chevronId }}" class="w-3.5 h-3.5 text-[#52665B] shrink-0 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </button>
    <div id="{{ $menuId }}"
         data-clay-dropdown
         data-clay-chevron="{{ $chevronId }}"
         class="clay-dropdown-panel hidden absolute {{ $alignClass }} mt-2 w-40 p-2 z-[1050] space-y-1">
        @foreach ([10, 20, 50, 100] as $limit)
            <a href="{{ request()->fullUrlWithQuery(['per_page' => $limit !== 10 ? $limit : null, 'page' => null]) }}"
               class="clay-dropdown-option px-3 py-2 flex items-center justify-between text-xs font-semibold text-[#142D21] {{ $currentPerPage === $limit ? 'is-selected' : '' }}">
                <span>{{ $limit }} data</span>
                @if ($currentPerPage === $limit)
                    <span class="text-[#1B4332]">✓</span>
                @endif
            </a>
        @endforeach
    </div>
</div>

@once
    <script>
        window.togglePerPageDropdown = function(menuId, event) {
            if (event) {
                event.stopPropagation();
            }
            const menu = document.getElementById(menuId);
            if (!menu) {
                return;
            }

            const isHidden = menu.classList.contains('hidden');
            document.querySelectorAll('[data-clay-dropdown], .clay-dropdown-panel').forEach(function(other) {
                if (other.id === menuId) {
                    return;
                }
                if (!other.classList.contains('hidden')) {
                    other.classList.add('hidden');
                    other.style.transform = '';
                }
                const chevId = other.getAttribute('data-clay-chevron');
                if (chevId) {
                    const chev = document.getElementById(chevId);
                    if (chev) {
                        chev.classList.remove('rotate-180');
                    }
                }
            });

            menu.classList.toggle('hidden');
            const chevronId = menu.getAttribute('data-clay-chevron');
            if (chevronId) {
                const chev = document.getElementById(chevronId);
                if (chev) {
                    chev.classList.toggle('rotate-180', isHidden);
                }
            }
            if (isHidden && typeof window.clampDropdownToViewport === 'function') {
                window.clampDropdownToViewport(menu);
            } else if (!isHidden) {
                menu.style.transform = '';
            }
        };
    </script>
@endonce
