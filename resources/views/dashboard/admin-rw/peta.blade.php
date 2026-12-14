@extends('layouts.admin-rw')

@section('header-title', 'Peta Lingkungan')
@section('search-action', route('admin-rw.peta.index'))
@section('search-placeholder', 'Cari lokasi atau laporan di peta...')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />
    <style>
        #leaflet-map .leaflet-tile-pane {
            filter: sepia(0.08) saturate(0.94) brightness(1.01);
        }
        .tuntas-pin-wrapper {
            background: transparent;
            border: none;
        }
    </style>
@endpush

@section('admin-rw-content')
<div class="space-y-5">
    <!-- Filter Bar -->
    <section class="clay-card-content p-4 sm:p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-3.5">
        <p class="text-xs sm:text-sm text-[#4E6457]">
            Sebaran titik laporan warga di seluruh RT dalam wilayah RW {{ $rwNomor }}.
        </p>

        <form action="{{ route('admin-rw.peta.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            <select name="rt" onchange="this.form.submit()" class="neu-search-input px-3 py-2 text-xs font-bold text-[#142D21] rounded-xl">
                <option value="semua">Semua RT</option>
                @foreach ($rtList as $rt)
                    <option value="{{ $rt->id }}" {{ $activeRt === $rt->id ? 'selected' : '' }}>RT {{ $rt->nomor }}</option>
                @endforeach
            </select>

            <select name="kategori" onchange="this.form.submit()" class="neu-search-input px-3 py-2 text-xs font-bold text-[#142D21] rounded-xl">
                <option value="semua">Semua Kategori</option>
                @foreach ($kategoris as $kat)
                    <option value="{{ $kat->id }}" {{ $activeKategori === $kat->id ? 'selected' : '' }}>{{ $kat->nama }}</option>
                @endforeach
            </select>

            <select name="status" onchange="this.form.submit()" class="neu-search-input px-3 py-2 text-xs font-bold text-[#142D21] rounded-xl">
                <option value="semua" {{ $activeStatus === 'semua' ? 'selected' : '' }}>Semua Status</option>
                <option value="menunggu" {{ $activeStatus === 'menunggu' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="diproses" {{ $activeStatus === 'diproses' ? 'selected' : '' }}>Sedang Ditangani</option>
                <option value="selesai" {{ $activeStatus === 'selesai' ? 'selected' : '' }}>Selesai</option>
            </select>
        </form>
    </section>

    <!-- Map Container -->
    <section class="clay-card-content p-3 sm:p-4 relative">
        <div id="leaflet-map" class="w-full h-[460px] lg:h-[540px] rounded-[24px] overflow-hidden z-10 border border-white/80"></div>
        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 px-1 text-xs text-[#52645B]">
            <span>Menampilkan <strong class="text-[#122A1E]">{{ count($mapMarkers) }}</strong> titik laporan berkoordinat.</span>
            <span class="font-semibold text-[#245640]">Klik pin pada peta untuk melihat detail laporan &amp; RT.</span>
        </div>
    </section>
</div>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const markersData = @json($mapMarkers);
        const defaultLat = {{ $defaultLat }};
        const defaultLng = {{ $defaultLng }};

        const map = L.map('leaflet-map').setView([defaultLat, defaultLng], 16);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        const bounds = [];
        markersData.forEach(function(item) {
            const icon = L.divIcon({
                className: 'tuntas-pin-wrapper',
                html: `<div style="width:18px;height:18px;border-radius:9999px;background:${item.warna};border:3px solid #fff;box-shadow:0 3px 8px rgba(0,0,0,0.35);"></div>`,
                iconSize: [18, 18],
                iconAnchor: [9, 9]
            });

            const popupHtml = `
                <div style="min-width:210px;font-family:'Plus Jakarta Sans',sans-serif;">
                    <div style="font-size:10px;font-weight:800;color:#245640;margin-bottom:4px;">${item.kode} • ${item.rt}</div>
                    <div style="font-size:13px;font-weight:800;color:#122A1E;margin-bottom:4px;">${item.judul}</div>
                    <div style="font-size:11px;color:#52645B;margin-bottom:6px;">${item.lokasi}</div>
                    <div style="font-size:10px;font-weight:700;color:#1B4332;">${item.kategori} • ${item.status}</div>
                </div>
            `;

            L.marker([item.lat, item.lng], { icon: icon }).addTo(map).bindPopup(popupHtml);
            bounds.push([item.lat, item.lng]);
        });

        if (bounds.length > 0) {
            map.fitBounds(bounds, { padding: [40, 40], maxZoom: 17 });
        }
    });
</script>
@endpush
@endsection
