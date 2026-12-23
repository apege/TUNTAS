<?php

use App\Http\Controllers\AdminRtController;
use App\Http\Controllers\AdminRwController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SearchAutocompleteController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        $peran = Auth::user()->peran;

        return match ($peran) {
            'admin_rt' => redirect()->route('admin-rt.dashboard'),
            'admin_rw' => redirect()->route('admin-rw.dashboard'),
            'petugas' => redirect()->route('petugas.dashboard'),
            default => redirect()->route('warga.dashboard'),
        };
    }

    return redirect()->route('login');
});

// Autentikasi
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

// Workspace Dashboard per Peran (PRD Section 08)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', function () {
        $peran = Auth::user()->peran;

        return match ($peran) {
            'admin_rt' => redirect()->route('admin-rt.dashboard'),
            'admin_rw' => redirect()->route('admin-rw.dashboard'),
            'petugas' => redirect()->route('petugas.dashboard'),
            default => redirect()->route('warga.dashboard'),
        };
    })->name('dashboard');

    // Workspace Warga
    Route::middleware('role:warga')->group(function () {
        Route::get('/warga/dashboard', [DashboardController::class, 'warga'])->name('warga.dashboard');
        Route::get('/warga/laporan', [ReportController::class, 'index'])->name('warga.laporan.index');
        Route::get('/warga/laporan/buat', [ReportController::class, 'create'])->name('warga.laporan.create');
        Route::post('/warga/laporan', [ReportController::class, 'store'])->name('warga.laporan.store');
        Route::post('/warga/laporan/{report}/konfirmasi', [ReportController::class, 'confirmResolution'])->name('warga.laporan.confirm');
        Route::get('/warga/peta', [ReportController::class, 'peta'])->name('warga.peta.index');
        Route::get('/warga/pengumuman', [PengumumanController::class, 'index'])->name('warga.pengumuman.index');
        Route::get('/warga/profil', [ProfileController::class, 'index'])->name('warga.profil.index');
        Route::put('/warga/profil', [ProfileController::class, 'update'])->name('warga.profil.update');
        Route::put('/warga/profil/foto', [ProfileController::class, 'updateFoto'])->name('warga.profil.foto');
        Route::put('/warga/profil/notifikasi', [ProfileController::class, 'updateNotifikasi'])->name('warga.profil.notifikasi');
        Route::put('/warga/profil/password', [ProfileController::class, 'updatePassword'])->name('warga.profil.password');
    });

    // Workspace Admin RT
    Route::middleware('role:admin_rt')->prefix('admin-rt')->name('admin-rt.')->group(function () {
        Route::get('/dashboard', [AdminRtController::class, 'dashboard'])->name('dashboard');
        Route::get('/laporan', [AdminRtController::class, 'laporan'])->name('laporan.index');
        Route::post('/laporan/{report}/verifikasi', [AdminRtController::class, 'verifikasiLaporan'])->name('laporan.verifikasi');
        Route::get('/kasus', [AdminRtController::class, 'kasus'])->name('kasus.index');
        Route::post('/kasus', [AdminRtController::class, 'storeKasus'])->name('kasus.store');
        Route::put('/kasus/{kasus}', [AdminRtController::class, 'updateKasus'])->name('kasus.update');
        Route::post('/kasus/{kasus}/tugaskan', [AdminRtController::class, 'tugaskanPetugas'])->name('kasus.tugaskan');
        Route::get('/rekomendasi', [AdminRtController::class, 'rekomendasi'])->name('rekomendasi.index');
        Route::post('/rekomendasi/gabung', [AdminRtController::class, 'gabungRekomendasi'])->name('rekomendasi.gabung');
        Route::get('/peta', [AdminRtController::class, 'peta'])->name('peta.index');
        Route::get('/analitik', [AdminRtController::class, 'analitik'])->name('analitik.index');
        Route::get('/analitik/export', [AdminRtController::class, 'exportAnalitikCsv'])->name('analitik.export');
        Route::get('/pengumuman', [AdminRtController::class, 'pengumuman'])->name('pengumuman.index');
        Route::post('/pengumuman', [AdminRtController::class, 'storePengumuman'])->name('pengumuman.store');
        Route::put('/pengumuman/{pengumuman}', [AdminRtController::class, 'updatePengumuman'])->name('pengumuman.update');
        Route::delete('/pengumuman/{pengumuman}', [AdminRtController::class, 'destroyPengumuman'])->name('pengumuman.destroy');
        Route::get('/warga', [AdminRtController::class, 'warga'])->name('warga.index');
        Route::post('/warga', [AdminRtController::class, 'storeWarga'])->name('warga.store');
        Route::put('/warga/{warga}', [AdminRtController::class, 'updateWarga'])->name('warga.update');
        Route::get('/warga/template', [AdminRtController::class, 'downloadTemplateWarga'])->name('warga.template');
        Route::post('/warga/import', [AdminRtController::class, 'importWarga'])->name('warga.import');
        Route::patch('/warga/{warga}/toggle', [AdminRtController::class, 'toggleWarga'])->name('warga.toggle');
        Route::patch('/warga/{warga}/jadikan-petugas', [AdminRtController::class, 'promoteWargaToPetugas'])->name('warga.promote-petugas');
        Route::get('/petugas', [AdminRtController::class, 'petugas'])->name('petugas.index');
        Route::post('/petugas', [AdminRtController::class, 'storePetugas'])->name('petugas.store');
        Route::post('/petugas/angkat', [AdminRtController::class, 'promoteWargaFromPetugasPage'])->name('petugas.promote');
        Route::patch('/petugas/{petugas}/toggle', [AdminRtController::class, 'togglePetugas'])->name('petugas.toggle');
        Route::get('/profil', [AdminRtController::class, 'profil'])->name('profil.index');
        Route::put('/profil', [AdminRtController::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil/foto', [ProfileController::class, 'updateFoto'])->name('profil.foto');
        Route::put('/profil/notifikasi', [AdminRtController::class, 'updateNotifikasi'])->name('profil.notifikasi');
        Route::put('/profil/password', [AdminRtController::class, 'updatePassword'])->name('profil.password');
    });

    // Workspace Admin RW
    Route::middleware('role:admin_rw')->prefix('admin-rw')->name('admin-rw.')->group(function () {
        Route::get('/dashboard', [AdminRwController::class, 'dashboard'])->name('dashboard');
        Route::get('/laporan', [AdminRwController::class, 'laporan'])->name('laporan.index');
        Route::post('/laporan/{report}/verifikasi', [AdminRwController::class, 'verifikasiLaporan'])->name('laporan.verifikasi');
        Route::get('/kasus', [AdminRwController::class, 'kasus'])->name('kasus.index');
        Route::post('/kasus', [AdminRwController::class, 'storeKasus'])->name('kasus.store');
        Route::put('/kasus/{kasus}', [AdminRwController::class, 'updateKasus'])->name('kasus.update');
        Route::post('/kasus/{kasus}/tugaskan', [AdminRwController::class, 'tugaskanPetugas'])->name('kasus.tugaskan');
        Route::get('/direktori', [AdminRwController::class, 'direktori'])->name('direktori.index');
        Route::post('/direktori/rt', [AdminRwController::class, 'storeRt'])->name('direktori.store-rt');
        Route::post('/direktori/wilayah-rt', [AdminRwController::class, 'storeWilayahRt'])->name('direktori.store-wilayah-rt');
        Route::put('/direktori/wilayah-rt/{wilayah}', [AdminRwController::class, 'updateWilayahRt'])->name('direktori.update-wilayah-rt');
        Route::delete('/direktori/wilayah-rt/{wilayah}', [AdminRwController::class, 'destroyWilayahRt'])->name('direktori.destroy-wilayah-rt');
        Route::get('/peta', [AdminRwController::class, 'peta'])->name('peta.index');
        Route::get('/analitik', [AdminRwController::class, 'analitik'])->name('analitik.index');
        Route::get('/pola', [AdminRwController::class, 'pola'])->name('pola.index');
        Route::get('/pengumuman', [AdminRwController::class, 'pengumuman'])->name('pengumuman.index');
        Route::post('/pengumuman', [AdminRwController::class, 'storePengumuman'])->name('pengumuman.store');
        Route::put('/pengumuman/{pengumuman}', [AdminRwController::class, 'updatePengumuman'])->name('pengumuman.update');
        Route::delete('/pengumuman/{pengumuman}', [AdminRwController::class, 'destroyPengumuman'])->name('pengumuman.destroy');
        Route::get('/petugas', [AdminRwController::class, 'petugas'])->name('petugas.index');
        Route::post('/petugas', [AdminRwController::class, 'storePetugas'])->name('petugas.store');
        Route::post('/petugas/angkat', [AdminRwController::class, 'promoteWargaToPetugas'])->name('petugas.promote');
        Route::patch('/petugas/{petugas}/toggle', [AdminRwController::class, 'togglePetugas'])->name('petugas.toggle');
        Route::get('/warga', [AdminRwController::class, 'warga'])->name('warga.index');
        Route::get('/warga/template', [AdminRwController::class, 'downloadTemplateWarga'])->name('warga.template');
        Route::post('/warga/import', [AdminRwController::class, 'importWarga'])->name('warga.import');
        Route::post('/warga', [AdminRwController::class, 'storeWarga'])->name('warga.store');
        Route::put('/warga/{warga}', [AdminRwController::class, 'updateWarga'])->name('warga.update');
        Route::patch('/warga/{warga}/toggle', [AdminRwController::class, 'toggleWarga'])->name('warga.toggle');
        Route::patch('/warga/{warga}/jadikan-petugas', [AdminRwController::class, 'promoteWargaFromWargaPage'])->name('warga.promote-petugas');
        Route::get('/profil', [AdminRwController::class, 'profil'])->name('profil.index');
        Route::put('/profil', [AdminRwController::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil/notifikasi', [AdminRwController::class, 'updateNotifikasi'])->name('profil.notifikasi');
        Route::put('/profil/foto', [ProfileController::class, 'updateFoto'])->name('profil.foto');
        Route::put('/profil/password', [AdminRwController::class, 'updatePassword'])->name('profil.password');
    });

    // Workspace Petugas
    Route::middleware('role:petugas')->group(function () {
        Route::get('/petugas/dashboard', [DashboardController::class, 'petugas'])->name('petugas.dashboard');
        Route::get('/petugas/tugas', [DashboardController::class, 'petugasTugas'])->name('petugas.tugas');
        Route::patch('/petugas/tugas/{penugasan}/status', [DashboardController::class, 'updatePetugasTugasStatus'])->name('petugas.tugas.status');
        Route::post('/petugas/tugas/{penugasan}/progres', [DashboardController::class, 'storePetugasProgres'])->name('petugas.tugas.progres');
        Route::get('/petugas/riwayat', [DashboardController::class, 'petugasRiwayat'])->name('petugas.riwayat');
        Route::get('/petugas/peta', [ReportController::class, 'peta'])->name('petugas.peta.index');
        Route::get('/petugas/pengumuman', [PengumumanController::class, 'index'])->name('petugas.pengumuman.index');
        Route::get('/petugas/profil', [ProfileController::class, 'index'])->name('petugas.profil.index');
        Route::put('/petugas/profil', [ProfileController::class, 'update'])->name('petugas.profil.update');
        Route::put('/petugas/profil/notifikasi', [ProfileController::class, 'updateNotifikasi'])->name('petugas.profil.notifikasi');
        Route::put('/petugas/profil/foto', [ProfileController::class, 'updateFoto'])->name('petugas.profil.foto');
        Route::put('/petugas/profil/password', [ProfileController::class, 'updatePassword'])->name('petugas.profil.password');
    });

    // Manajemen Notifikasi
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');

    // Autocomplete Pencarian Global Header
    Route::get('/search/autocomplete', [SearchAutocompleteController::class, 'index'])->name('search.autocomplete');
});
