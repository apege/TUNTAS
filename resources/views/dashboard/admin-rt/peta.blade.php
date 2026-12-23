@extends('layouts.admin-rt')

@section('header-title', 'Peta Lingkungan')
@section('search-action', route('admin-rt.peta.index'))
@section('search-placeholder', 'Cari laporan atau lokasi di peta...')

@section('admin-rt-content')
    <x-peta-lingkungan-workspace
        role="admin_rt"
        route-name="admin-rt.peta.index"
        :subtitle="'Pantau sebaran laporan warga RT ' . ($rtNomor ?? '01') . ' dan analisis titik rawan di peta geografis nyata.'"
        :map-heading="($mode ?? 'lokasi') === 'titik_rawan' ? 'Titik Rawan RT ' . ($rtNomor ?? '01') : 'Sebaran Laporan RT ' . ($rtNomor ?? '01')"
        cta-label="Kelola Laporan"
        :cta-url="route('admin-rt.laporan.index')"
        :action-base-url="route('admin-rt.laporan.index')"
        action-label="Tinjau di Laporan Masuk"
        :mode="$mode ?? 'lokasi'"
        :active-kategori="$activeKategori"
        :active-status="$activeStatus"
        :search="$search"
        :rt-nomor="$rtNomor ?? '01'"
        :rw-nomor="$rwNomor ?? '05'"
        :kelurahan="$kelurahan ?? 'Sukamaju'"
        :kategoris="$kategoris"
        :map-markers="$mapMarkers"
        :report-detail-map="$reportDetailMap"
        :map-center="$mapCenter"
    />
@endsection
