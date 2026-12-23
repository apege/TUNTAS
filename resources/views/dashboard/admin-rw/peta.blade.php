@extends('layouts.admin-rw')

@section('header-title', 'Peta Lingkungan')
@section('search-action', route('admin-rw.peta.index'))
@section('search-placeholder', 'Cari lokasi atau laporan di peta...')

@section('admin-rw-content')
    <x-peta-lingkungan-workspace
        role="admin_rw"
        route-name="admin-rw.peta.index"
        :subtitle="'Pantau sebaran laporan warga di seluruh RT wilayah RW ' . ($rwNomor ?? '05') . ' pada peta geografis nyata.'"
        :map-heading="($mode ?? 'lokasi') === 'titik_rawan' ? 'Titik Rawan RW ' . ($rwNomor ?? '05') : 'Sebaran Laporan RW ' . ($rwNomor ?? '05')"
        cta-label="Kelola Laporan"
        :cta-url="route('admin-rw.laporan.index')"
        :action-base-url="route('admin-rw.laporan.index')"
        action-label="Tinjau di Laporan Masuk"
        :show-rt-filter="true"
        :rt-list="$rtList"
        :active-rt="$activeRt"
        :mode="$mode ?? 'lokasi'"
        :active-kategori="$activeKategori"
        :active-status="$activeStatus"
        :search="$search"
        :rw-nomor="$rwNomor ?? '05'"
        :kelurahan="$kelurahan ?? 'Sukamaju'"
        :kategoris="$kategoris"
        :map-markers="$mapMarkers"
        :report-detail-map="$reportDetailMap"
        :map-center="$mapCenter"
    />
@endsection
