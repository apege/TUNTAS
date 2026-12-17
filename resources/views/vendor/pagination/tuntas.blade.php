@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $pages = [];

        if ($last <= 5) {
            $pages = range(1, $last);
        } elseif ($current <= 3) {
            $pages = [1, 2, 3, 4, '...', $last];
        } elseif ($current >= $last - 2) {
            $pages = [1, '...', $last - 3, $last - 2, $last - 1, $last];
        } else {
            $pages = [1, '...', $current - 1, $current, $current + 1, '...', $last];
        }
    @endphp

    <nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 w-full">
        <p class="text-xs font-semibold text-[#5E7368] text-center sm:text-left">
            Menampilkan
            <span class="font-extrabold text-[#122A1E]">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari
            <span class="font-extrabold text-[#122A1E]">{{ $paginator->total() }}</span>
            data
        </p>

        <div class="flex flex-wrap items-center justify-center sm:justify-end gap-1 sm:gap-1.5">
            {{-- Tombol Sebelumnya --}}
            @if ($paginator->onFirstPage())
                <span class="w-8 h-8 sm:w-auto sm:h-auto sm:px-3.5 sm:py-1.5 rounded-full inline-flex items-center justify-center text-xs font-bold text-[#9BA9A1] bg-[#EAE4D8] cursor-not-allowed select-none" aria-disabled="true" aria-label="Sebelumnya">
                    <svg class="w-3.5 h-3.5 sm:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya" class="clay-pill w-8 h-8 sm:w-auto sm:h-auto sm:px-3.5 sm:py-1.5 inline-flex items-center justify-center text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors">
                    <svg class="w-3.5 h-3.5 sm:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span class="hidden sm:inline">Sebelumnya</span>
                </a>
            @endif

            {{-- Nomor Halaman Ringkas (Maksimal 5 angka) --}}
            @foreach ($pages as $item)
                @if ($item === '...')
                    <span class="px-1 sm:px-1.5 py-1 text-xs font-bold text-[#60776C] select-none">...</span>
                @elseif ($item === $current)
                    <span aria-current="page" class="clay-btn-green min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center text-xs font-extrabold text-white select-none">
                        {{ $item }}
                    </span>
                @else
                    <a href="{{ $paginator->url($item) }}" class="clay-pill min-w-[32px] h-8 px-2.5 inline-flex items-center justify-center text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors">
                        {{ $item }}
                    </a>
                @endif
            @endforeach

            {{-- Tombol Berikutnya --}}
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Berikutnya" class="clay-pill w-8 h-8 sm:w-auto sm:h-auto sm:px-3.5 sm:py-1.5 inline-flex items-center justify-center text-xs font-bold text-[#1B4332] hover:text-[#245640] transition-colors">
                    <svg class="w-3.5 h-3.5 sm:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                    <span class="hidden sm:inline">Berikutnya</span>
                </a>
            @else
                <span class="w-8 h-8 sm:w-auto sm:h-auto sm:px-3.5 sm:py-1.5 rounded-full inline-flex items-center justify-center text-xs font-bold text-[#9BA9A1] bg-[#EAE4D8] cursor-not-allowed select-none" aria-disabled="true" aria-label="Berikutnya">
                    <svg class="w-3.5 h-3.5 sm:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                    </svg>
                    <span class="hidden sm:inline">Berikutnya</span>
                </span>
            @endif
        </div>
    </nav>
@endif
