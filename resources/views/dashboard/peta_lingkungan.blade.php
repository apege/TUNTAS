@php
    $isPetugas = Auth::user()?->peran === 'petugas';
    $routeName = $isPetugas ? 'petugas.peta.index' : 'warga.peta.index';
@endphp

@extends($isPetugas ? 'layouts.petugas' : 'layouts.warga')

@section('header-title', 'Peta Lingkungan')
@section('search-action', route($routeName))
@section('search-placeholder', $isPetugas ? 'Cari tugas atau lokasi di peta...' : 'Cari lokasi atau laporan di peta...')

@section($isPetugas ? 'petugas-content' : 'warga-content')
    <x-peta-lingkungan-workspace
        :role="$isPetugas ? 'petugas' : 'warga'"
        :route-name="$routeName"
        :subtitle="$isPetugas
            ? 'Pantau sebaran laporan warga di wilayah RW ' . ($rwNomor ?? '05') . ' pada peta geografis nyata untuk koordinasi lapangan.'
            : 'Pantau sebaran laporan warga di peta geografis nyata untuk penanganan yang cepat dan tepat sasaran.'"
        :map-heading="($mode ?? 'lokasi') === 'titik_rawan'
            ? 'Titik Rawan ' . ($scope === 'rw' ? 'RW ' . ($rwNomor ?? '05') : 'RT ' . ($rtNomor ?? '02'))
            : 'Sebaran Laporan ' . ($scope === 'rw' ? 'RW ' . ($rwNomor ?? '05') : 'RT ' . ($rtNomor ?? '02'))"
        :cta-label="$isPetugas ? 'Tugas Saya' : 'Laporkan'"
        :cta-url="$isPetugas ? route('petugas.tugas') : route('warga.laporan.create')"
        :action-base-url="$isPetugas ? route('petugas.tugas') : route('warga.laporan.index')"
        :action-label="$isPetugas ? 'Lihat di Tugas Saya' : 'Lihat di Laporan Saya'"
        :show-scope-switcher="true"
        :scope="$scope"
        :mode="$mode ?? 'lokasi'"
        :active-kategori="$activeKategori"
        :active-status="$activeStatus"
        :search="$search"
        :rt-nomor="$rtNomor ?? '02'"
        :rw-nomor="$rwNomor ?? '05'"
        :kelurahan="$kelurahan ?? 'Sukamaju'"
        :kategoris="$kategoris"
        :map-markers="$mapMarkers"
        :report-detail-map="$reportDetailMap"
        :map-center="$mapCenter"
    />
@endsection
