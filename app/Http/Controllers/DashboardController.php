<?php

namespace App\Http\Controllers;

use App\Models\Lampiran;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\Penugasan;
use App\Models\Progres;
use App\Models\Report;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dashboard untuk peran Warga (Dinamis dari Database).
     *
     * Logika dashboard disusun modular agar mudah dipresentasikan:
     * 1. Resolusi Profil & Hierarki Wilayah Warga (RT & RW induk)
     * 2. Agregasi 4 Indikator Statistik Laporan Pribadi
     * 3. Pengambilan Riwayat Laporan Terkini dengan Filter Pencarian
     * 4. Pengambilan Pengumuman Resmi Multi-Tier (RT lokal + RW induk)
     * 5. Sinkronisasi Notifikasi Interaktif Real-Time
     */
    public function warga(Request $request): View
    {
        $user = Auth::user();
        abort_unless($user && $user->peran === 'warga', 403, 'Halaman ini khusus untuk peran Warga.');
        $user->loadMissing(['wilayah.parent']);

        $search = trim((string) $request->query('q', ''));

        // 1. Informasi Wilayah & Profil Warga
        $profil = $this->resolveProfilWarga($user);

        // 2. Statistik 4 Indikator Laporan Pribadi
        $stats = $this->resolveStatistikLaporan($user);

        // 3. Daftar Laporan Warga (Mendukung scroll & pencarian kata kunci)
        $laporanTerbaru = $this->getLaporanTerbaru($user, $search, limit: 10);

        // 4. Daftar Pengumuman Wilayah (Tingkat RT dan RW)
        $pengumumanTerbaru = $this->getPengumumanWilayah($user, $search, limit: 10);

        // 5. Notifikasi Interaktif Pengguna
        $notifikasiData = $this->getNotifikasiWarga($user, limit: 8);

        return view('dashboard.warga', array_merge($profil, [
            'user' => $user,
            'search' => $search,
            'stats' => $stats,
            'laporanTerbaru' => $laporanTerbaru,
            'pengumumanTerbaru' => $pengumumanTerbaru,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Resolusi identitas warga, inisial avatar, dan hierarki wilayah (RT/RW).
     *
     * @return array{
     *     namaPanggilan: string,
     *     initials: string,
     *     rtNomor: string,
     *     rwNomor: string,
     *     kelurahan: string,
     *     tanggalHariIni: string
     * }
     */
    protected function resolveProfilWarga(?User $user): array
    {
        $rtNomor = '02';
        $rwNomor = '05';
        $kelurahan = 'Sukamaju';

        if ($user && $user->wilayah) {
            if ($user->wilayah->tingkat === 'rt') {
                $rtNomor = $user->wilayah->nomor ?? '02';
                $rwNomor = $user->wilayah->parent?->nomor ?? '05';
                $kelurahan = $user->wilayah->parent?->kelurahan ?? $user->wilayah->kelurahan ?? 'Sukamaju';
            } else {
                $rwNomor = $user->wilayah->nomor ?? '05';
                $kelurahan = $user->wilayah->kelurahan ?? 'Sukamaju';
            }
        }

        $namaPanggilan = $user ? explode(' ', trim($user->nama))[0] : 'Siti';

        $initials = 'SA';
        if ($user && ! empty($user->nama)) {
            $words = explode(' ', trim($user->nama));
            $initials = strtoupper(substr($words[0], 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : ''));
        }

        $tanggalHariIni = Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y');

        return [
            'namaPanggilan' => $namaPanggilan,
            'initials' => $initials,
            'rtNomor' => $rtNomor,
            'rwNomor' => $rwNomor,
            'kelurahan' => $kelurahan,
            'tanggalHariIni' => $tanggalHariIni,
        ];
    }

    /**
     * Menghitung statistik 4 kartu status laporan warga secara real-time.
     *
     * @return array{
     *     total: int,
     *     sedang_ditangani: int,
     *     menunggu_verifikasi: int,
     *     selesai: int
     * }
     */
    protected function resolveStatistikLaporan(?User $user): array
    {
        $baseQuery = Report::query()
            ->when($user, fn ($q) => $q->where('pelapor_id', $user->id));

        $totalReports = (clone $baseQuery)->count();

        // Status 1: Menunggu Verifikasi (laporan baru dari warga belum diverifikasi pengurus)
        $menungguVerifikasiCount = (clone $baseQuery)
            ->where('status_penerimaan', 'baru')
            ->count();

        // Status 2: Sedang Ditangani (sudah diverifikasi dan kasus sedang dalam penanganan)
        $sedangDitanganiCount = (clone $baseQuery)
            ->where('status_penerimaan', 'diverifikasi')
            ->where(function ($query) {
                $query->whereDoesntHave('kasus')
                    ->orWhereHas('kasus', function ($q) {
                        $q->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali']);
                    });
            })
            ->count();

        // Status 3: Selesai (laporan diverifikasi & kasus telah rampung)
        $selesaiCount = (clone $baseQuery)
            ->where('status_penerimaan', 'diverifikasi')
            ->whereHas('kasus', function ($q) {
                $q->where('status', 'selesai');
            })
            ->count();

        return [
            'total' => $totalReports,
            'sedang_ditangani' => $sedangDitanganiCount,
            'menunggu_verifikasi' => $menungguVerifikasiCount,
            'selesai' => $selesaiCount,
        ];
    }

    /**
     * Mengambil daftar laporan terbaru milik warga dengan relasi kategori & kasus.
     */
    protected function getLaporanTerbaru(?User $user, string $search, int $limit = 10): Collection
    {
        return Report::query()
            ->when($user, fn ($q) => $q->where('pelapor_id', $user->id))
            ->with(['kategori', 'kasus'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('uraian', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->take($limit)
            ->get();
    }

    /**
     * Mengambil pengumuman relevan untuk warga berdasarkan wilayahnya (RT setempat & RW induk).
     */
    protected function getPengumumanWilayah(?User $user, string $search, int $limit = 10): Collection
    {
        $targetWilayahIds = array_filter([
            $user?->wilayah_id,
            $user?->wilayah?->parent_id,
        ]);

        return Pengumuman::query()
            ->where('status', 'diterbitkan')
            ->when(! empty($targetWilayahIds), function ($query) use ($targetWilayahIds) {
                $query->whereIn('wilayah_id', $targetWilayahIds);
            })
            ->with(['pembuat', 'wilayah'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('isi', 'like', "%{$search}%");
                });
            })
            ->latest('terbit_at')
            ->take($limit)
            ->get();
    }

    /**
     * Mengambil daftar notifikasi pengguna dan menghitung jumlah notifikasi yang belum dibaca.
     *
     * @return array{list: Collection, unread_count: int}
     */
    protected function getNotifikasiWarga(?User $user, int $limit = 8): array
    {
        return Notifikasi::forUser($user, $limit);
    }

    /**
     * Dashboard untuk peran Petugas.
     */
    public function petugas(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->peran === 'petugas', 403, 'Halaman ini khusus untuk peran Petugas.');
        $user->loadMissing(['wilayah.parent']);

        $search = trim((string) $request->query('q', ''));
        $perPage = $this->resolvePerPage($request);
        $profil = $this->resolveProfilWarga($user);

        $activeStatuses = ['ditugaskan', 'diterima', 'dikerjakan', 'diproses'];
        $inProgressStatuses = ['diterima', 'dikerjakan', 'diproses'];

        $tugasAktifCount = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->whereIn('status', $activeStatuses)
                ->count()
            : 0;

        $sedangDiprosesCount = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->whereIn('status', $inProgressStatuses)
                ->count()
            : 0;

        $prioritasTinggiCount = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->whereIn('status', $activeStatuses)
                ->whereHas('kasus', fn ($q) => $q->whereIn('prioritas', ['tinggi', 'darurat', 'mendesak']))
                ->count()
            : 0;

        $tugasSelesaiCount = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->where('status', 'selesai')
                ->count()
            : 0;

        $tugasPerluPerhatian = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->whereIn('status', $activeStatuses)
                ->with($this->petugasTaskRelations())
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('instruksi', 'like', "%{$search}%")
                            ->orWhereHas('kasus', function ($kasusQ) use ($search) {
                                $kasusQ->where('judul', 'like', "%{$search}%")
                                    ->orWhere('kode', 'like', "%{$search}%")
                                    ->orWhere('deskripsi', 'like', "%{$search}%");
                            });
                    });
                })
                ->latest('ditugaskan_at')
                ->take(10)
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiWarga($user, limit: 8);

        return view('dashboard.petugas', array_merge($profil, [
            'user' => $user,
            'search' => $search,
            'stats' => [
                'tugas_aktif' => $tugasAktifCount,
                'sedang_diproses' => $sedangDiprosesCount,
                'prioritas_tinggi' => $prioritasTinggiCount,
                'tugas_selesai' => $tugasSelesaiCount,
            ],
            'tugasPerluPerhatian' => $tugasPerluPerhatian,
            'tugasDetailMap' => $this->buildPetugasTaskPayload($tugasPerluPerhatian),
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Halaman Tugas Saya untuk peran Petugas.
     */
    public function petugasTugas(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->peran === 'petugas', 403, 'Halaman ini khusus untuk peran Petugas.');
        $user->loadMissing(['wilayah.parent']);

        $search = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $perPage = $this->resolvePerPage($request);
        $profil = $this->resolveProfilWarga($user);
        $activeStatuses = ['ditugaskan', 'diterima', 'dikerjakan', 'diproses'];

        $tugasAktifCount = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->whereIn('status', $activeStatuses)
                ->count()
            : 0;

        $daftarTugas = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->whereIn('status', $activeStatuses)
                ->with($this->petugasTaskRelations())
                ->when($statusFilter !== '' && in_array($statusFilter, $activeStatuses, true), function ($q) use ($statusFilter) {
                    if ($statusFilter === 'dikerjakan') {
                        $q->whereIn('status', ['diterima', 'dikerjakan', 'diproses']);
                    } else {
                        $q->where('status', $statusFilter);
                    }
                })
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('instruksi', 'like', "%{$search}%")
                            ->orWhereHas('kasus', function ($kasusQ) use ($search) {
                                $kasusQ->where('judul', 'like', "%{$search}%")
                                    ->orWhere('kode', 'like', "%{$search}%")
                                    ->orWhere('deskripsi', 'like', "%{$search}%");
                            });
                    });
                })
                ->latest('ditugaskan_at')
                ->paginate($perPage)
                ->withQueryString()
            : collect();

        $notifikasiData = $this->getNotifikasiWarga($user, limit: 8);

        return view('dashboard.petugas_tugas', array_merge($profil, [
            'user' => $user,
            'search' => $search,
            'statusFilter' => $statusFilter,
            'perPage' => $perPage,
            'stats' => [
                'tugas_aktif' => $tugasAktifCount,
            ],
            'daftarTugas' => $daftarTugas,
            'tugasDetailMap' => $this->buildPetugasTaskPayload(
                method_exists($daftarTugas, 'getCollection') ? $daftarTugas->getCollection() : $daftarTugas
            ),
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Halaman Riwayat Pekerjaan untuk peran Petugas.
     */
    public function petugasRiwayat(Request $request): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->peran === 'petugas', 403, 'Halaman ini khusus untuk peran Petugas.');
        $user->loadMissing(['wilayah.parent']);

        $search = trim((string) $request->query('q', ''));
        $perPage = $this->resolvePerPage($request);
        $profil = $this->resolveProfilWarga($user);

        $tugasAktifCount = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->whereIn('status', ['ditugaskan', 'diterima', 'dikerjakan', 'diproses'])
                ->count()
            : 0;

        $riwayatTugas = $user
            ? Penugasan::where('petugas_id', $user->id)
                ->where('status', 'selesai')
                ->with($this->petugasTaskRelations())
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($inner) use ($search) {
                        $inner->where('instruksi', 'like', "%{$search}%")
                            ->orWhereHas('kasus', function ($kasusQ) use ($search) {
                                $kasusQ->where('judul', 'like', "%{$search}%")
                                    ->orWhere('kode', 'like', "%{$search}%")
                                    ->orWhere('deskripsi', 'like', "%{$search}%");
                            });
                    });
                })
                ->latest('selesai_at')
                ->paginate($perPage)
                ->withQueryString()
            : collect();

        $notifikasiData = $this->getNotifikasiWarga($user, limit: 8);

        return view('dashboard.petugas_riwayat', array_merge($profil, [
            'user' => $user,
            'search' => $search,
            'perPage' => $perPage,
            'stats' => [
                'tugas_aktif' => $tugasAktifCount,
            ],
            'riwayatTugas' => $riwayatTugas,
            'tugasDetailMap' => $this->buildPetugasTaskPayload(
                method_exists($riwayatTugas, 'getCollection') ? $riwayatTugas->getCollection() : $riwayatTugas
            ),
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Perbarui status cepat penugasan oleh Petugas (Terima / Mulai Kerjakan).
     */
    public function updatePetugasTugasStatus(Request $request, Penugasan $penugasan): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->peran === 'petugas' && $penugasan->petugas_id === $user->id, 403);

        $validated = $request->validate([
            'status' => ['required', 'in:diterima,dikerjakan'],
        ]);

        $newStatus = $validated['status'];

        DB::transaction(function () use ($penugasan, $newStatus, $user): void {
            $penugasan->loadMissing('kasus');

            $updates = ['status' => $newStatus];
            if (! $penugasan->diterima_at) {
                $updates['diterima_at'] = now();
            }
            $penugasan->update($updates);

            if ($penugasan->kasus && $penugasan->kasus->status === 'menunggu') {
                $penugasan->kasus->update(['status' => 'diproses']);
            }

            Progres::create([
                'penugasan_id' => $penugasan->id,
                'pencatat_id' => $user->id,
                'jenis' => 'pembaruan',
                'catatan' => $newStatus === 'diterima'
                    ? 'Petugas menerima penugasan dan bersiap menuju lokasi.'
                    : 'Petugas menerima penugasan dan mulai menangani di lokasi.',
                'created_at' => now(),
            ]);

            $penerimaId = $penugasan->pemberi_tugas_id ?? $penugasan->kasus?->koordinator_id;
            if ($penerimaId && $penerimaId !== $user->id) {
                Notifikasi::create([
                    'penerima_id' => $penerimaId,
                    'kasus_id' => $penugasan->kasus_id,
                    'judul' => $newStatus === 'diterima' ? 'Tugas Diterima Petugas' : 'Penanganan Dimulai Petugas',
                    'pesan' => "{$user->nama} memperbarui status tugas {$penugasan->kasus?->kode} menjadi ".($newStatus === 'diterima' ? 'Diterima' : 'Sedang Dikerjakan').'.',
                ]);
            }
        });

        return back()->with('success', $newStatus === 'diterima' ? 'Tugas berhasil diterima.' : 'Tugas diterima dan status kini Sedang Dikerjakan.');
    }

    /**
     * Simpan catatan progres lapangan (opsional foto bukti & tandai selesai) oleh Petugas.
     */
    public function storePetugasProgres(Request $request, Penugasan $penugasan): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && $user->peran === 'petugas' && $penugasan->petugas_id === $user->id, 403);

        $validated = $request->validate([
            'jenis' => ['required', 'in:pembaruan,kendala,penyelesaian'],
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'foto' => [
                Rule::requiredIf($request->input('jenis') === 'penyelesaian'),
                'nullable',
                'image',
                'max:4096',
            ],
        ], [
            'foto.required' => 'Foto bukti penanganan wajib diunggah saat menyelesaikan tugas.',
        ]);

        DB::transaction(function () use ($request, $validated, $penugasan, $user): void {
            $penugasan->loadMissing(['kasus.reports']);

            $progres = Progres::create([
                'penugasan_id' => $penugasan->id,
                'pencatat_id' => $user->id,
                'jenis' => $validated['jenis'],
                'catatan' => trim($validated['catatan']),
                'created_at' => now(),
            ]);

            if ($request->hasFile('foto')) {
                $file = $request->file('foto');
                $storageKey = $file->store('lampirans/progres', 'public');
                Lampiran::create([
                    'pengunggah_id' => $user->id,
                    'progres_id' => $progres->id,
                    'storage_key' => $storageKey,
                    'nama_file' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'ukuran_byte' => $file->getSize() ?: 0,
                    'created_at' => now(),
                ]);
            }

            if ($validated['jenis'] === 'penyelesaian') {
                $penugasan->update([
                    'status' => 'selesai',
                    'diterima_at' => $penugasan->diterima_at ?? now(),
                    'selesai_at' => now(),
                ]);

                if ($penugasan->kasus && $penugasan->kasus->status !== 'selesai') {
                    $penugasan->kasus->update(['status' => 'menunggu_konfirmasi']);
                }

                $notifiedIds = [];
                $koordinatorId = $penugasan->pemberi_tugas_id ?? $penugasan->kasus?->koordinator_id;
                if ($koordinatorId && $koordinatorId !== $user->id) {
                    $notifiedIds[] = $koordinatorId;
                    Notifikasi::create([
                        'penerima_id' => $koordinatorId,
                        'kasus_id' => $penugasan->kasus_id,
                        'judul' => 'Penanganan Selesai — Menunggu Konfirmasi',
                        'pesan' => "{$user->nama} menyelesaikan penanganan {$penugasan->kasus?->kode}: {$penugasan->kasus?->judul}.",
                    ]);
                }

                foreach ($penugasan->kasus?->reports ?? [] as $report) {
                    if ($report->pelapor_id && ! in_array($report->pelapor_id, $notifiedIds, true)) {
                        $notifiedIds[] = $report->pelapor_id;
                        Notifikasi::create([
                            'penerima_id' => $report->pelapor_id,
                            'laporan_id' => $report->id,
                            'kasus_id' => $penugasan->kasus_id,
                            'judul' => 'Laporan Telah Ditangani Petugas',
                            'pesan' => "Penanganan laporan \"{$report->judul}\" telah selesai dan menunggu konfirmasi.",
                        ]);
                    }
                }
            } elseif (in_array($penugasan->status, ['ditugaskan', 'diterima'], true)) {
                $penugasan->update([
                    'status' => 'dikerjakan',
                    'diterima_at' => $penugasan->diterima_at ?? now(),
                ]);

                if ($penugasan->kasus && $penugasan->kasus->status === 'menunggu') {
                    $penugasan->kasus->update(['status' => 'diproses']);
                }
            }
        });

        return back()->with(
            'success',
            $validated['jenis'] === 'penyelesaian'
                ? 'Tugas ditandai selesai dan laporan hasil kerja berhasil dikirim.'
                : 'Catatan progres lapangan berhasil disimpan.'
        );
    }

    /**
     * Daftar relasi standar untuk modal detail tugas petugas.
     *
     * @return list<string>
     */
    protected function petugasTaskRelations(): array
    {
        return [
            'kasus.kategori',
            'kasus.wilayah',
            'kasus.koordinator',
            'kasus.reports.wilayah',
            'kasus.reports.lampirans',
            'pemberiTugas',
            'progres.pencatat',
            'progres.lampirans',
        ];
    }

    /**
     * Susun payload terstruktur untuk modal interaktif detail & lokasi tugas petugas.
     *
     * @param  SupportCollection<int, Penugasan>  $penugasans
     * @return array<string, array<string, mixed>>
     */
    protected function buildPetugasTaskPayload(SupportCollection $penugasans): array
    {
        $map = [];

        foreach ($penugasans as $penugasan) {
            $kasus = $penugasan->kasus;
            $reports = $kasus?->reports ?? collect();
            $primaryReport = $reports->first(fn (Report $r): bool => $r->latitude !== null && $r->longitude !== null)
                ?? $reports->first();

            $hasGps = $primaryReport && $primaryReport->latitude !== null && $primaryReport->longitude !== null;
            $lat = $hasGps ? (float) $primaryReport->latitude : -6.95839;
            $lng = $hasGps ? (float) $primaryReport->longitude : 107.61025;

            $lokasiUtama = $primaryReport?->lokasi_detail
                ?: ($kasus?->wilayah ? 'RW '.$kasus->wilayah->nomor.' • '.$kasus->wilayah->kelurahan : 'Wilayah Sukamaju');

            $reportItems = $reports->map(function (Report $report): array {
                $photos = $report->lampirans->map(function (Lampiran $lampiran): array {
                    return [
                        'name' => $lampiran->nama_file,
                        'url' => Storage::disk('public')->exists($lampiran->storage_key)
                            ? asset('storage/'.$lampiran->storage_key)
                            : null,
                    ];
                })->filter(fn (array $p): bool => ! empty($p['url']))->values()->all();

                return [
                    'kode' => $report->kode,
                    'judul' => $report->judul,
                    'lokasi_detail' => $report->lokasi_detail,
                    'rt_label' => $report->wilayah ? 'RT '.$report->wilayah->nomor : 'RT -',
                    'lat' => $report->latitude !== null ? (float) $report->latitude : null,
                    'lng' => $report->longitude !== null ? (float) $report->longitude : null,
                    'photos' => $photos,
                ];
            })->values()->all();

            $progresItems = $penugasan->progres
                ->sortByDesc('created_at')
                ->map(function (Progres $prog): array {
                    $photos = $prog->lampirans->map(function (Lampiran $lampiran): array {
                        return [
                            'name' => $lampiran->nama_file,
                            'url' => Storage::disk('public')->exists($lampiran->storage_key)
                                ? asset('storage/'.$lampiran->storage_key)
                                : null,
                        ];
                    })->filter(fn (array $p): bool => ! empty($p['url']))->values()->all();

                    return [
                        'jenis' => $prog->jenis,
                        'jenis_label' => match ($prog->jenis) {
                            'kendala' => 'Kendala Lapangan',
                            'penyelesaian' => 'Penyelesaian Tugas',
                            default => 'Pembaruan Lapangan',
                        },
                        'catatan' => $prog->catatan,
                        'pencatat_nama' => $prog->pencatat?->nama ?? 'Petugas',
                        'waktu' => optional($prog->created_at)?->locale('id')->diffForHumans() ?? 'Baru saja',
                        'photos' => $photos,
                    ];
                })->values()->all();

            $statusLabel = match ($penugasan->status) {
                'diterima' => 'Diterima',
                'dikerjakan', 'diproses' => 'Sedang Dikerjakan',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
                default => 'Ditugaskan',
            };

            $map[$penugasan->id] = [
                'id' => $penugasan->id,
                'status' => $penugasan->status,
                'status_label' => $statusLabel,
                'instruksi' => $penugasan->instruksi ?: 'Lakukan peninjauan dan penanganan di lokasi sesuai laporan warga.',
                'ditugaskan_label' => optional($penugasan->ditugaskan_at)?->locale('id')->isoFormat('D MMM Y, HH:mm') ?? '-',
                'status_url' => route('petugas.tugas.status', $penugasan),
                'progres_url' => route('petugas.tugas.progres', $penugasan),
                'kasus' => [
                    'kode' => $kasus?->kode ?? 'TUGAS',
                    'judul' => $kasus?->judul ?? 'Penugasan Lapangan',
                    'deskripsi' => $kasus?->deskripsi ?? '',
                    'prioritas' => $kasus?->prioritas ?? 'sedang',
                    'prioritas_label' => 'Prioritas '.ucfirst($kasus?->prioritas ?? 'sedang'),
                    'kategori_nama' => $kasus?->kategori?->nama ?? 'Umum',
                    'kategori_warna' => $kasus?->kategori?->warna_peta ?? '#2D6A4F',
                    'koordinator_nama' => $penugasan->pemberiTugas?->nama ?? $kasus?->koordinator?->nama ?? 'Pengurus RT/RW',
                    'target_selesai_label' => $kasus?->target_selesai ? $kasus->target_selesai->locale('id')->isoFormat('D MMM Y') : null,
                ],
                'map' => [
                    'lat' => $lat,
                    'lng' => $lng,
                    'has_gps' => $hasGps,
                    'lokasi_utama' => $lokasiUtama,
                    'google_maps_url' => "https://www.google.com/maps/dir/?api=1&destination={$lat},{$lng}",
                    'peta_url' => $primaryReport
                        ? route('petugas.peta.index', ['fokus' => $primaryReport->id])
                        : route('petugas.peta.index'),
                ],
                'reports' => $reportItems,
                'progres' => $progresItems,
            ];
        }

        return $map;
    }
}
