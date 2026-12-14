<?php

use App\Http\Controllers\AdminRtController;
use App\Http\Controllers\AdminRwController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PengumumanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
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

    Route::get('/warga/dashboard', [DashboardController::class, 'warga'])->name('warga.dashboard');
    Route::get('/warga/laporan', [ReportController::class, 'index'])->name('warga.laporan.index');
    Route::get('/warga/laporan/buat', [ReportController::class, 'create'])->name('warga.laporan.create');
    Route::post('/warga/laporan', [ReportController::class, 'store'])->name('warga.laporan.store');
    Route::post('/warga/laporan/{report}/konfirmasi', [ReportController::class, 'confirmResolution'])->name('warga.laporan.confirm');
    Route::get('/warga/peta', [ReportController::class, 'peta'])->name('warga.peta.index');
    Route::get('/warga/pengumuman', [PengumumanController::class, 'index'])->name('warga.pengumuman.index');
    Route::get('/warga/profil', [ProfileController::class, 'index'])->name('warga.profil.index');
    Route::put('/warga/profil', [ProfileController::class, 'update'])->name('warga.profil.update');
    Route::put('/warga/profil/password', [ProfileController::class, 'updatePassword'])->name('warga.profil.password');
    // Workspace Admin RT
    Route::prefix('admin-rt')->name('admin-rt.')->group(function () {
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
        Route::delete('/pengumuman/{pengumuman}', [AdminRtController::class, 'destroyPengumuman'])->name('pengumuman.destroy');
        Route::get('/profil', [AdminRtController::class, 'profil'])->name('profil.index');
        Route::put('/profil', [AdminRtController::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil/notifikasi', [AdminRtController::class, 'updateNotifikasi'])->name('profil.notifikasi');
        Route::put('/profil/password', [AdminRtController::class, 'updatePassword'])->name('profil.password');
    });

    // Workspace Admin RW
    Route::prefix('admin-rw')->name('admin-rw.')->group(function () {
        Route::get('/dashboard', [AdminRwController::class, 'dashboard'])->name('dashboard');
        Route::get('/laporan', [AdminRwController::class, 'laporan'])->name('laporan.index');
        Route::post('/laporan/{report}/verifikasi', [AdminRwController::class, 'verifikasiLaporan'])->name('laporan.verifikasi');
        Route::get('/kasus', [AdminRwController::class, 'kasus'])->name('kasus.index');
        Route::post('/kasus', [AdminRwController::class, 'storeKasus'])->name('kasus.store');
        Route::put('/kasus/{kasus}', [AdminRwController::class, 'updateKasus'])->name('kasus.update');
        Route::post('/kasus/{kasus}/tugaskan', [AdminRwController::class, 'tugaskanPetugas'])->name('kasus.tugaskan');
        Route::get('/direktori', [AdminRwController::class, 'direktori'])->name('direktori.index');
        Route::get('/peta', [AdminRwController::class, 'peta'])->name('peta.index');
        Route::get('/analitik', [AdminRwController::class, 'analitik'])->name('analitik.index');
        Route::get('/pengumuman', [AdminRwController::class, 'pengumuman'])->name('pengumuman.index');
        Route::post('/pengumuman', [AdminRwController::class, 'storePengumuman'])->name('pengumuman.store');
        Route::delete('/pengumuman/{pengumuman}', [AdminRwController::class, 'destroyPengumuman'])->name('pengumuman.destroy');
        Route::get('/profil', [AdminRwController::class, 'profil'])->name('profil.index');
        Route::put('/profil', [AdminRwController::class, 'updateProfil'])->name('profil.update');
        Route::put('/profil/foto', [ProfileController::class, 'updateFoto'])->name('profil.foto');
        Route::put('/profil/password', [AdminRwController::class, 'updatePassword'])->name('profil.password');
    });

    Route::get('/petugas/dashboard', [DashboardController::class, 'petugas'])->name('petugas.dashboard');
    Route::put('/petugas/profil/foto', [ProfileController::class, 'updateFoto'])->name('petugas.profil.foto');

    // Manajemen Notifikasi
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua'])->name('notifikasi.baca-semua');
    Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca'])->name('notifikasi.baca');
});
