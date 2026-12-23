@props([
    'user' => null,
    'notifikasis' => [],
    'unreadCount' => 0,
    'emptySubtitle' => 'Pembaruan laporan & pengumuman akan muncul di sini',
    'footerLabel' => null,
])

<div class="relative" id="notification-dropdown-container">
    <button type="button"
            id="notification-toggle-btn"
            onclick="toggleNotificationDropdown(event)"
            class="clay-pill w-9 h-9 sm:w-10 sm:h-10 flex items-center justify-center text-[#245640] relative shrink-0 transition-transform active:scale-95 cursor-pointer"
            title="Pemberitahuan"
            aria-label="Pemberitahuan"
            aria-expanded="false">
        <svg class="w-4 h-4 sm:w-4.5 sm:h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        <span id="notification-unread-dot" class="{{ $unreadCount > 0 ? '' : 'hidden' }} absolute top-1.5 right-1.5 w-2.5 h-2.5 rounded-full bg-[#1B4332] ring-2 ring-white"></span>
    </button>

    <!-- Notification Dropdown Menu -->
    <div id="notification-dropdown-menu"
         data-clay-dropdown
         data-clay-trigger="notification-toggle-btn"
         onclick="event.stopPropagation()"
         class="hidden absolute right-0 top-full mt-2 w-[calc(100vw-1.5rem)] max-w-sm sm:w-96 sm:max-w-[calc(100vw-1.5rem)] rounded-2xl sm:rounded-[28px] !bg-[#FCFAF5] p-3 sm:p-4 z-[1170] shadow-[0_16px_40px_rgba(18,42,30,0.22)] border border-[#E3DDD1] text-left">
        <div class="flex items-center justify-between pb-3 border-b border-[#E3DDD1]">
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-black text-[#122A1E]">Pemberitahuan</h3>
                <span id="notification-unread-badge" class="{{ $unreadCount > 0 ? '' : 'hidden' }} px-2 py-0.5 rounded-full bg-[#1B4332] text-white text-[10px] font-black">
                    {{ $unreadCount }} baru
                </span>
            </div>
            @if ($unreadCount > 0)
                <button type="button"
                        id="btn-mark-all-read"
                        onclick="markAllNotificationsAsRead(event)"
                        class="text-[11px] font-bold text-[#245640] hover:text-[#122A1E] transition-colors cursor-pointer">
                    Tandai semua dibaca
                </button>
            @endif
        </div>

        <div id="notification-list" class="my-2 max-h-72 sm:max-h-80 overflow-y-auto space-y-2 pr-1 custom-scrollbar">
            @forelse ($notifikasis as $notif)
                @php
                    $targetUrl = $notif->resolveTargetUrl($user);
                    $isUnread = $notif->isUnread();
                @endphp
                <div id="notif-item-{{ $notif->id }}"
                     data-notif-unread="{{ $isUnread ? '1' : '0' }}"
                     data-notif-url="{{ $targetUrl ?? '' }}"
                     onclick="handleNotificationClick('{{ $notif->id }}', event)"
                     role="button"
                     tabindex="0"
                     onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); handleNotificationClick('{{ $notif->id }}', event); }"
                     class="clay-item-card p-2.5 sm:p-3 flex items-start gap-2.5 cursor-pointer transition-all hover:-translate-y-0.5 {{ $isUnread ? 'bg-[#FCFAF5] border-l-4 border-l-[#1B4332]' : 'opacity-70' }}">

                    @if ($notif->pengumuman_id)
                        <div class="clay-icon-amber w-8 h-8 flex items-center justify-center text-[#B45309] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>
                    @elseif ($notif->kasus_id)
                        <div class="clay-icon-blue w-8 h-8 flex items-center justify-center text-[#1D4ED8] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    @else
                        <div class="clay-icon-mint w-8 h-8 flex items-center justify-center text-[#1B4332] shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                        </div>
                    @endif

                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-1.5">
                            <h4 class="text-xs font-black text-[#122A1E] truncate">{{ $notif->judul }}</h4>
                            @if ($isUnread)
                                <span id="notif-dot-{{ $notif->id }}" class="w-2 h-2 rounded-full bg-[#1B4332] shrink-0" title="Belum dibaca"></span>
                            @else
                                <span class="text-[9px] font-bold text-[#7C8F83] shrink-0">Dibaca</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-[#55695D] line-clamp-2 mt-0.5 leading-snug">{{ $notif->pesan }}</p>
                        <div class="flex items-center justify-between gap-2 mt-1">
                            <span class="text-[10px] text-[#7C8F83] font-medium">
                                {{ $notif->created_at ? $notif->created_at->diffForHumans() : 'Baru saja' }}
                            </span>
                            @if ($targetUrl)
                                <span class="text-[10px] font-bold text-[#245640]">Buka →</span>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center flex flex-col items-center justify-center text-[#6A7F73]">
                    <div class="w-10 h-10 rounded-2xl bg-[#E8F1EB]/60 flex items-center justify-center text-[#558269] mb-2 shadow-sm border border-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <p class="text-xs font-bold text-[#142D21]">Belum ada pemberitahuan</p>
                    <p class="text-[11px] text-[#718579] mt-0.5">{{ $emptySubtitle }}</p>
                </div>
            @endforelse
        </div>

        @if ($footerLabel)
            <div class="pt-2 border-t border-[#E3DDD1] flex items-center justify-between text-[10px] text-[#6A7F73]">
                <span>Lingkungan Sukamaju</span>
                <span class="font-bold text-[#245640]">{{ $footerLabel }}</span>
            </div>
        @endif
    </div>
</div>

<script>
    function syncUnreadNotificationIndicators(delta = 0, forceZero = false) {
        const badge = document.getElementById('notification-unread-badge');
        const topDot = document.getElementById('notification-unread-dot');
        const btnMarkAll = document.getElementById('btn-mark-all-read');

        let count = badge ? (parseInt(badge.textContent, 10) || 0) : 0;
        count = forceZero ? 0 : Math.max(0, count + delta);

        if (count > 0) {
            if (badge) {
                badge.textContent = count + ' baru';
                badge.classList.remove('hidden');
            }
            if (topDot) topDot.classList.remove('hidden');
        } else {
            if (badge) badge.classList.add('hidden');
            if (topDot) topDot.classList.add('hidden');
            if (btnMarkAll) btnMarkAll.remove();
        }
    }

    function markItemVisuallyRead(item, id) {
        if (!item) return;
        item.dataset.notifUnread = '0';
        item.classList.remove('border-l-4', 'border-l-[#1B4332]', 'bg-[#FCFAF5]');
        item.classList.add('opacity-70');

        const dot = document.getElementById('notif-dot-' + id);
        if (dot) {
            const readLabel = document.createElement('span');
            readLabel.className = 'text-[9px] font-bold text-[#7C8F83] shrink-0';
            readLabel.textContent = 'Dibaca';
            dot.replaceWith(readLabel);
        }
    }

    function handleNotificationClick(id, event) {
        if (event) event.stopPropagation();

        const item = document.getElementById('notif-item-' + id);
        const wasUnread = item && item.dataset.notifUnread === '1';
        const targetUrl = item ? (item.dataset.notifUrl || '') : '';

        if (wasUnread) {
            markItemVisuallyRead(item, id);
            syncUnreadNotificationIndicators(-1);

            fetch('/notifikasi/' + id + '/baca', {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            }).catch(err => console.error(err));
        }

        if (targetUrl) {
            window.location.href = targetUrl;
        }
    }

    function markNotificationAsRead(id) {
        handleNotificationClick(id);
    }

    function markAllNotificationsAsRead(event) {
        if (event) event.stopPropagation();

        document.querySelectorAll('#notification-list [id^="notif-item-"]').forEach((item) => {
            const id = item.id.replace('notif-item-', '');
            markItemVisuallyRead(item, id);
        });
        syncUnreadNotificationIndicators(0, true);

        fetch('{{ route("notifikasi.baca-semua") }}', {
            method: 'POST',
            keepalive: true,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            }
        }).catch(err => console.error(err));
    }
</script>
