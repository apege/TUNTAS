<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ParsesWargaSpreadsheet;
use App\Models\Kasus;
use App\Models\Kategori;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\Penugasan;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminRwController extends Controller
{
    use ParsesWargaSpreadsheet;

    /**
     * Titik pusat koordinat peta default (Area Kelurahan Sukamaju).
     */
    protected const DEFAULT_CENTER_LAT = -6.95839;

    protected const DEFAULT_CENTER_LNG = 107.61025;

    /**
     * Pastikan pengguna yang mengakses adalah Admin RW.
     */
    protected function ensureAdminRw(): User
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user && $user->peran === 'admin_rw', 403, 'Halaman ini khusus untuk peran Admin RW.');

        return $user->loadMissing(['wilayah.children']);
    }

    /**
     * Resolusi profil Admin RW, wilayah RW, daftar RT di bawahnya, dan hitungan badge sidebar.
     *
     * @return array<string, mixed>
     */
    protected function resolveProfilRw(User $user): array
    {
        $rwWilayah = $user->wilayah;
        abort_unless($rwWilayah && $rwWilayah->tingkat === 'rw', 403, 'Akun Admin RW tidak terhubung ke wilayah RW yang valid.');

        $rtList = $rwWilayah
            ? Wilayah::where('parent_id', $rwWilayah->id)->where('tingkat', 'rt')->orderBy('nomor')->get()
            : collect();

        $rtIds = $rtList->pluck('id')->all();

        $namaBersih = trim(preg_replace('/\s*\(.*?\)\s*/', '', $user->nama) ?? $user->nama);
        $namaPanggilan = explode(' ', $namaBersih)[0] ?: 'Admin';

        $words = preg_split('/\s+/', $namaBersih) ?: ['AR'];
        $initials = strtoupper(substr($words[0], 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : ''));

        $laporanBaruCount = ! empty($rtIds)
            ? Report::whereIn('wilayah_id', $rtIds)->where('status_penerimaan', 'baru')->count()
            : 0;

        $kasusAktifCount = $rwWilayah
            ? Kasus::where('wilayah_id', $rwWilayah->id)
                ->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali'])
                ->count()
            : 0;

        return [
            'user' => $user,
            'namaPanggilan' => $namaPanggilan,
            'initials' => $initials,
            'rwWilayah' => $rwWilayah,
            'rwNomor' => $rwWilayah?->nomor ?? '05',
            'kelurahan' => $rwWilayah?->kelurahan ?? 'Sukamaju',
            'rtList' => $rtList,
            'rtIds' => $rtIds,
            'jumlahRt' => $rtList->count(),
            'tanggalHariIni' => Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y'),
            'sidebarCounts' => [
                'laporan_baru' => $laporanBaruCount,
                'kasus_aktif' => $kasusAktifCount,
            ],
        ];
    }

    /**
     * Ambil daftar notifikasi dan jumlah yang belum dibaca untuk Admin RW.
     *
     * @return array{list: Collection<int, Notifikasi>, unread_count: int}
     */
    protected function getNotifikasiRw(User $user, int $limit = 8): array
    {
        return Notifikasi::forUser($user, $limit);
    }

    /**
     * Halaman 1: Ringkasan Dashboard Admin RW.
     *
     * Alur logika (mudah dipresentasikan):
     * 1. Identifikasi wilayah RW dan seluruh RT di bawah naungannya.
     * 2. Hitung 4 indikator utama: Laporan Wilayah, Kasus Aktif, Perlu Verifikasi RW, Kasus Selesai.
     * 3. Ambil daftar Kasus Prioritas & Laporan Masuk Terbaru lintas RT.
     * 4. Susun rekapitulasi kondisi per RT dan ringkasan masalah per kategori (30 hari terakhir).
     */
    public function dashboard(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        $rtIds = $profil['rtIds'];
        $search = trim((string) $request->query('q', ''));

        // 2. Hitung 4 Statistik Utama
        $stats = [
            'total_laporan' => ! empty($rtIds) ? Report::whereIn('wilayah_id', $rtIds)->count() : 0,
            'laporan_baru' => $profil['sidebarCounts']['laporan_baru'],
            'kasus_aktif' => $profil['sidebarCounts']['kasus_aktif'],
            'perlu_verifikasi' => $rwId
                ? Kasus::where('wilayah_id', $rwId)
                    ->where(function (Builder $q): void {
                        $q->where('perlu_verifikasi_rw', true)
                            ->orWhere('status', 'menunggu_konfirmasi');
                    })->count()
                : 0,
            'kasus_selesai' => $rwId
                ? Kasus::where('wilayah_id', $rwId)->where('status', 'selesai')->count()
                : 0,
        ];

        // 3a. Kasus Prioritas & Lintas RT
        $kasusPrioritas = $rwId
            ? Kasus::where('wilayah_id', $rwId)
                ->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali'])
                ->with(['kategori', 'penugasans.petugas'])
                ->withCount('reports')
                ->when($search !== '', function (Builder $q) use ($search): void {
                    $q->where(function (Builder $inner) use ($search): void {
                        $inner->where('judul', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%");
                    });
                })
                ->orderByDesc('perlu_verifikasi_rw')
                ->orderByRaw("CASE prioritas WHEN 'mendesak' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")
                ->latest('created_at')
                ->take(8)
                ->get()
            : collect();

        // 3b. Laporan Masuk Terbaru dari seluruh RT
        $laporanTerbaru = ! empty($rtIds)
            ? Report::whereIn('wilayah_id', $rtIds)
                ->with(['kategori', 'wilayah', 'pelapor', 'kasus'])
                ->when($search !== '', function (Builder $q) use ($search): void {
                    $q->where(function (Builder $inner) use ($search): void {
                        $inner->where('judul', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%")
                            ->orWhere('lokasi_detail', 'like', "%{$search}%");
                    });
                })
                ->latest('created_at')
                ->take(8)
                ->get()
            : collect();

        // 4a. Rekapitulasi per RT
        $rekapPerRt = $profil['rtList']->map(function (Wilayah $rt): array {
            $total = Report::where('wilayah_id', $rt->id)->count();
            $baru = Report::where('wilayah_id', $rt->id)->where('status_penerimaan', 'baru')->count();
            $selesai = Report::where('wilayah_id', $rt->id)
                ->whereHas('kasus', fn (Builder $q) => $q->where('status', 'selesai'))
                ->count();

            return [
                'id' => $rt->id,
                'nomor' => $rt->nomor,
                'total' => $total,
                'baru' => $baru,
                'selesai' => $selesai,
            ];
        });

        // 4b. Ringkasan Masalah per Kategori (30 Hari Terakhir)
        $batasTanggal = Carbon::now()->subDays(30);
        $total30Hari = ! empty($rtIds)
            ? Report::whereIn('wilayah_id', $rtIds)->where('created_at', '>=', $batasTanggal)->count()
            : 0;

        $ringkasanKategori = Kategori::where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->map(function (Kategori $kat) use ($rtIds, $batasTanggal, $total30Hari): array {
                $jumlah = ! empty($rtIds)
                    ? Report::whereIn('wilayah_id', $rtIds)
                        ->where('kategori_id', $kat->id)
                        ->where('created_at', '>=', $batasTanggal)
                        ->count()
                    : 0;

                return [
                    'nama' => $kat->nama,
                    'warna' => $kat->warna_peta ?? '#2D6A4F',
                    'jumlah' => $jumlah,
                    'persen' => $total30Hari > 0 ? (int) round(($jumlah / $total30Hari) * 100) : 0,
                ];
            });

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw', array_merge($profil, [
            'search' => $search,
            'stats' => $stats,
            'kasusPrioritas' => $kasusPrioritas,
            'laporanTerbaru' => $laporanTerbaru,
            'rekapPerRt' => $rekapPerRt,
            'ringkasanKategori' => $ringkasanKategori,
            'total30Hari' => $total30Hari,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Halaman 2: Daftar Laporan Masuk Lintas RT.
     */
    public function laporan(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rtIds = $profil['rtIds'];
        $rwId = $profil['rwWilayah']?->id;

        $activeStatus = (string) $request->query('status', 'semua');
        if (! in_array($activeStatus, ['semua', 'baru', 'diverifikasi', 'ditolak'], true)) {
            $activeStatus = 'semua';
        }

        $activeRt = (string) $request->query('rt', 'semua');
        $activeKategori = (string) $request->query('kategori', 'semua');
        $search = trim((string) $request->query('q', ''));

        // Hitung jumlah per status penerimaan
        $baseQuery = Report::query()->when(! empty($rtIds), fn (Builder $q) => $q->whereIn('wilayah_id', $rtIds), fn (Builder $q) => $q->whereRaw('1 = 0'));
        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'baru' => (clone $baseQuery)->where('status_penerimaan', 'baru')->count(),
            'diverifikasi' => (clone $baseQuery)->where('status_penerimaan', 'diverifikasi')->count(),
            'ditolak' => (clone $baseQuery)->where('status_penerimaan', 'ditolak')->count(),
        ];

        $laporans = (clone $baseQuery)
            ->with(['kategori', 'wilayah', 'pelapor', 'kasus', 'lampirans'])
            ->when($activeStatus !== 'semua', fn (Builder $q) => $q->where('status_penerimaan', $activeStatus))
            ->when($activeRt !== 'semua' && Str::isUuid($activeRt), fn (Builder $q) => $q->where('wilayah_id', $activeRt))
            ->when($activeKategori !== 'semua' && Str::isUuid($activeKategori), fn (Builder $q) => $q->where('kategori_id', $activeKategori))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhere('lokasi_detail', 'like', "%{$search}%")
                        ->orWhere('uraian', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate($perPage = $this->resolvePerPage($request))
            ->withQueryString();

        $kasusAktifList = $rwId
            ? Kasus::where('wilayah_id', $rwId)
                ->whereIn('status', ['menunggu', 'diproses', 'dibuka_kembali'])
                ->latest('created_at')
                ->get()
            : collect();

        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();
        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.laporan', array_merge($profil, [
            'laporans' => $laporans,
            'tabCounts' => $tabCounts,
            'activeStatus' => $activeStatus,
            'activeRt' => $activeRt,
            'activeKategori' => $activeKategori,
            'search' => $search,
            'perPage' => $perPage,
            'kategoris' => $kategoris,
            'kasusAktifList' => $kasusAktifList,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Proses verifikasi atau penolakan laporan warga oleh Admin RW.
     */
    public function verifikasiLaporan(Request $request, Report $report): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        abort_unless(in_array($report->wilayah_id, $profil['rtIds'], true), 403);

        $validated = $request->validate([
            'aksi' => ['required', Rule::in(['terima', 'tolak'])],
            'tindakan_kasus' => ['nullable', Rule::in(['tanpa_kasus', 'gabung_kasus', 'buat_kasus'])],
            'kasus_id' => ['nullable', 'uuid', Rule::exists('cases', 'id')->where('wilayah_id', $profil['rwWilayah']?->id)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'aksi.required' => 'Pilih tindakan verifikasi terlebih dahulu.',
        ]);

        DB::transaction(function () use ($validated, $report, $user, $profil): void {
            $aksi = $validated['aksi'];
            $catatan = trim((string) ($validated['catatan'] ?? ''));

            if ($aksi === 'terima') {
                $kasusId = $report->kasus_id;
                $tindakan = $validated['tindakan_kasus'] ?? 'tanpa_kasus';

                if ($tindakan === 'gabung_kasus' && ! empty($validated['kasus_id'])) {
                    $kasusId = $validated['kasus_id'];
                } elseif ($tindakan === 'buat_kasus' && $profil['rwWilayah']) {
                    $kasusBaru = Kasus::create([
                        'kode' => 'KAS-'.now()->format('Ym').'-'.strtoupper(Str::random(4)),
                        'wilayah_id' => $profil['rwWilayah']->id,
                        'kategori_id' => $report->kategori_id,
                        'koordinator_id' => $user->id,
                        'judul' => $report->judul,
                        'deskripsi' => $report->uraian,
                        'prioritas' => $report->urgensi,
                        'status' => 'menunggu',
                        'perlu_verifikasi_rw' => false,
                    ]);
                    $kasusId = $kasusBaru->id;
                }

                $report->update([
                    'status_penerimaan' => 'diverifikasi',
                    'kasus_id' => $kasusId,
                ]);

                Review::create([
                    'jenis' => 'verifikasi_rw',
                    'laporan_id' => $report->id,
                    'kasus_id' => $kasusId,
                    'pemeriksa_id' => $user->id,
                    'keputusan' => 'diterima',
                    'catatan' => $catatan !== '' ? $catatan : 'Laporan diverifikasi oleh Admin RW.',
                ]);

                Notifikasi::create([
                    'penerima_id' => $report->pelapor_id,
                    'laporan_id' => $report->id,
                    'kasus_id' => $kasusId,
                    'judul' => 'Laporan Diverifikasi Admin RW',
                    'pesan' => "Laporan {$report->kode} ({$report->judul}) telah diverifikasi dan siap ditindaklanjuti.",
                ]);
            } else {
                $report->update([
                    'status_penerimaan' => 'ditolak',
                ]);

                Review::create([
                    'jenis' => 'verifikasi_rw',
                    'laporan_id' => $report->id,
                    'pemeriksa_id' => $user->id,
                    'keputusan' => 'ditolak',
                    'catatan' => $catatan !== '' ? $catatan : 'Laporan tidak memenuhi kriteria penanganan.',
                ]);

                Notifikasi::create([
                    'penerima_id' => $report->pelapor_id,
                    'laporan_id' => $report->id,
                    'judul' => 'Laporan Ditolak',
                    'pesan' => "Laporan {$report->kode} ditolak.".($catatan !== '' ? " Alasan: {$catatan}" : ''),
                ]);
            }
        });

        $pesanSukses = $validated['aksi'] === 'terima'
            ? "Laporan {$report->kode} berhasil diverifikasi."
            : "Laporan {$report->kode} telah ditandai ditolak.";

        return redirect()->route('admin-rw.laporan.index')->with('success', $pesanSukses);
    }

    /**
     * Halaman 3: Kelola Kasus & Penugasan Petugas Lintas RT.
     */
    public function kasus(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        $rtIds = $profil['rtIds'];

        $activeStatus = (string) $request->query('status', 'semua');
        if (! in_array($activeStatus, ['semua', 'menunggu', 'diproses', 'menunggu_konfirmasi', 'selesai', 'dibuka_kembali'], true)) {
            $activeStatus = 'semua';
        }

        $activePrioritas = (string) $request->query('prioritas', 'semua');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Kasus::query()->when($rwId, fn (Builder $q) => $q->where('wilayah_id', $rwId), fn (Builder $q) => $q->whereRaw('1 = 0'));

        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->where('status', 'menunggu')->count(),
            'diproses' => (clone $baseQuery)->where('status', 'diproses')->count(),
            'menunggu_konfirmasi' => (clone $baseQuery)->where('status', 'menunggu_konfirmasi')->count(),
            'selesai' => (clone $baseQuery)->where('status', 'selesai')->count(),
        ];

        $kasusList = (clone $baseQuery)
            ->with([
                'kategori',
                'koordinator',
                'reports.wilayah',
                'penugasans.petugas',
                'penugasans.progres.pencatat',
            ])
            ->when($activeStatus !== 'semua', fn (Builder $q) => $q->where('status', $activeStatus))
            ->when($activePrioritas !== 'semua', fn (Builder $q) => $q->where('prioritas', $activePrioritas))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('perlu_verifikasi_rw')
            ->latest('created_at')
            ->paginate($perPage = $this->resolvePerPage($request))
            ->withQueryString();

        $petugasList = User::where('peran', 'petugas')
            ->where('aktif', true)
            ->orderBy('nama')
            ->get();

        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();

        $laporanSiapGabung = ! empty($rtIds)
            ? Report::whereIn('wilayah_id', $rtIds)
                ->whereNull('kasus_id')
                ->where('status_penerimaan', '!=', 'ditolak')
                ->with(['wilayah', 'kategori'])
                ->latest('created_at')
                ->take(100)
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.kasus', array_merge($profil, [
            'kasusList' => $kasusList,
            'tabCounts' => $tabCounts,
            'activeStatus' => $activeStatus,
            'activePrioritas' => $activePrioritas,
            'search' => $search,
            'perPage' => $perPage,
            'petugasList' => $petugasList,
            'kategoris' => $kategoris,
            'laporanSiapGabung' => $laporanSiapGabung,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Buat kasus baru tingkat RW dan opsional langsung gabungkan laporan / tugaskan petugas.
     */
    public function storeKasus(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwWilayah = $profil['rwWilayah'];
        abort_unless($rwWilayah, 422, 'Wilayah RW belum terdaftar.');

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:4', 'max:200'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:2000'],
            'kategori_id' => ['required', 'uuid', 'exists:kategoris,id'],
            'prioritas' => ['required', Rule::in(['rendah', 'sedang', 'tinggi', 'mendesak'])],
            'target_selesai' => ['nullable', 'date'],
            'laporan_ids' => ['nullable', 'array'],
            'laporan_ids.*' => ['uuid', Rule::exists('reports', 'id')->whereIn('wilayah_id', $profil['rtIds'])],
            'petugas_id' => ['nullable', 'uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'petugas_ids' => ['nullable', 'array'],
            'petugas_ids.*' => ['uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ], [
            'judul.required' => 'Judul kasus wajib diisi.',
            'deskripsi.required' => 'Deskripsi penanganan kasus wajib diisi.',
            'kategori_id.required' => 'Kategori masalah wajib dipilih.',
        ]);

        $kasus = DB::transaction(function () use ($validated, $user, $rwWilayah, $profil): Kasus {
            $petugasIds = array_values(array_unique(array_filter(array_merge(
                $validated['petugas_ids'] ?? [],
                [$validated['petugas_id'] ?? null]
            ))));
            $hasPetugas = ! empty($petugasIds);

            $kasus = Kasus::create([
                'kode' => 'KAS-'.now()->format('Ym').'-'.strtoupper(Str::random(4)),
                'wilayah_id' => $rwWilayah->id,
                'kategori_id' => $validated['kategori_id'],
                'koordinator_id' => $user->id,
                'judul' => trim($validated['judul']),
                'deskripsi' => trim($validated['deskripsi']),
                'prioritas' => $validated['prioritas'],
                'status' => $hasPetugas ? 'diproses' : 'menunggu',
                'perlu_verifikasi_rw' => false,
                'target_selesai' => $validated['target_selesai'] ?? null,
            ]);

            if (! empty($validated['laporan_ids'])) {
                Report::whereIn('id', $validated['laporan_ids'])
                    ->whereIn('wilayah_id', $profil['rtIds'])
                    ->update([
                        'kasus_id' => $kasus->id,
                        'status_penerimaan' => 'diverifikasi',
                    ]);
            }

            $instruksi = trim((string) ($validated['instruksi'] ?? '')) ?: 'Mohon segera ditindaklanjuti di lapangan.';
            foreach ($petugasIds as $petugasId) {
                Penugasan::create([
                    'kasus_id' => $kasus->id,
                    'petugas_id' => $petugasId,
                    'pemberi_tugas_id' => $user->id,
                    'status' => 'ditugaskan',
                    'instruksi' => $instruksi,
                    'ditugaskan_at' => now(),
                ]);

                Notifikasi::create([
                    'penerima_id' => $petugasId,
                    'kasus_id' => $kasus->id,
                    'judul' => 'Penugasan Baru dari Admin RW',
                    'pesan' => "Anda ditugaskan menangani kasus {$kasus->kode}: {$kasus->judul}.",
                ]);
            }

            return $kasus;
        });

        return redirect()
            ->route('admin-rw.kasus.index')
            ->with('success', "Kasus {$kasus->kode} berhasil dibuat.");
    }

    /**
     * Perbarui status, prioritas, atau verifikasi eskalasi RW pada kasus.
     */
    public function updateKasus(Request $request, Kasus $kasus): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        abort_unless($profil['rwWilayah'] && $kasus->wilayah_id === $profil['rwWilayah']->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['menunggu', 'diproses', 'menunggu_konfirmasi', 'selesai', 'dibuka_kembali'])],
            'prioritas' => ['required', Rule::in(['rendah', 'sedang', 'tinggi', 'mendesak'])],
            'setujui_verifikasi_rw' => ['nullable', 'boolean'],
        ]);

        $kasus->update([
            'status' => $validated['status'],
            'prioritas' => $validated['prioritas'],
            'perlu_verifikasi_rw' => $request->boolean('setujui_verifikasi_rw') ? false : $kasus->perlu_verifikasi_rw,
            'selesai_at' => $validated['status'] === 'selesai' ? ($kasus->selesai_at ?? now()) : null,
        ]);

        if ($validated['status'] === 'selesai') {
            $kasus->penugasans()
                ->whereIn('status', ['ditugaskan', 'diterima', 'dikerjakan'])
                ->update([
                    'status' => 'selesai',
                    'selesai_at' => now(),
                ]);
        }

        return redirect()
            ->route('admin-rw.kasus.index')
            ->with('success', "Status kasus {$kasus->kode} berhasil diperbarui.");
    }

    /**
     * Tugaskan petugas lapangan ke sebuah kasus.
     */
    public function tugaskanPetugas(Request $request, Kasus $kasus): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        abort_unless($profil['rwWilayah'] && $kasus->wilayah_id === $profil['rwWilayah']->id, 403);

        $validated = $request->validate([
            'petugas_id' => ['required_without:petugas_ids', 'nullable', 'uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'petugas_ids' => ['required_without:petugas_id', 'nullable', 'array', 'min:1'],
            'petugas_ids.*' => ['uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ], [
            'petugas_id.required_without' => 'Pilih petugas lapangan terlebih dahulu.',
            'petugas_ids.required_without' => 'Pilih minimal satu petugas lapangan.',
        ]);

        $petugasIds = array_values(array_unique(array_filter(array_merge(
            $validated['petugas_ids'] ?? [],
            [$validated['petugas_id'] ?? null]
        ))));

        DB::transaction(function () use ($request, $validated, $petugasIds, $kasus, $user): void {
            $rawInstruksi = trim((string) ($validated['instruksi'] ?? ''));
            $instruksi = $rawInstruksi !== '' ? $rawInstruksi : 'Mohon segera ditindaklanjuti di lapangan.';
            $activeStatuses = ['ditugaskan', 'diterima', 'dikerjakan', 'diproses'];

            if ($request->has('petugas_ids')) {
                $kasus->penugasans()
                    ->whereIn('status', $activeStatuses)
                    ->whereNotIn('petugas_id', $petugasIds)
                    ->update(['status' => 'dibatalkan']);
            }

            $existingActiveIds = $kasus->penugasans()
                ->whereIn('status', $activeStatuses)
                ->pluck('petugas_id')
                ->all();

            foreach ($petugasIds as $petugasId) {
                if (in_array($petugasId, $existingActiveIds, true) && $request->has('petugas_ids')) {
                    if ($rawInstruksi !== '') {
                        $kasus->penugasans()
                            ->where('petugas_id', $petugasId)
                            ->whereIn('status', $activeStatuses)
                            ->update(['instruksi' => $rawInstruksi]);
                    }

                    continue;
                }

                Penugasan::create([
                    'kasus_id' => $kasus->id,
                    'petugas_id' => $petugasId,
                    'pemberi_tugas_id' => $user->id,
                    'status' => 'ditugaskan',
                    'instruksi' => $instruksi,
                    'ditugaskan_at' => now(),
                ]);

                Notifikasi::create([
                    'penerima_id' => $petugasId,
                    'kasus_id' => $kasus->id,
                    'judul' => 'Penugasan Baru dari Admin RW',
                    'pesan' => "Anda ditugaskan pada kasus {$kasus->kode}: {$kasus->judul}.",
                ]);
            }

            if ($kasus->status === 'menunggu') {
                $kasus->update(['status' => 'diproses']);
            }
        });

        return redirect()
            ->route('admin-rw.kasus.index')
            ->with('success', "Petugas berhasil ditugaskan untuk kasus {$kasus->kode}.");
    }

    /**
     * Halaman Direktori RT di wilayah RW.
     */
    public function direktori(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $search = trim((string) $request->query('q', ''));

        $rtIds = $profil['rtIds'];
        $ketuaRtByWilayah = ! empty($rtIds)
            ? User::where('peran', 'admin_rt')
                ->whereIn('wilayah_id', $rtIds)
                ->get()
                ->keyBy('wilayah_id')
            : collect();

        $rtDirectory = $profil['rtList']
            ->map(function (Wilayah $rt) use ($ketuaRtByWilayah): array {
                /** @var User|null $ketua */
                $ketua = $ketuaRtByWilayah->get($rt->id);
                $ketuaNama = $ketua
                    ? trim(preg_replace('/\s*\(.*?\)\s*/', '', $ketua->nama) ?? $ketua->nama)
                    : null;

                $initials = null;
                if ($ketuaNama) {
                    $words = preg_split('/\s+/', $ketuaNama) ?: ['RT'];
                    $initials = strtoupper(substr($words[0], 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : ''));
                }

                $totalLaporan = Report::where('wilayah_id', $rt->id)->count();
                $kasusAktif = Kasus::whereHas('reports', fn (Builder $q) => $q->where('wilayah_id', $rt->id))
                    ->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali'])
                    ->count();

                return [
                    'id' => $rt->id,
                    'nomor' => $rt->nomor,
                    'ketua_id' => $ketua?->id,
                    'ketua_nama' => $ketuaNama,
                    'ketua_email' => $ketua?->email,
                    'ketua_telepon' => $ketua?->telepon,
                    'ketua_initials' => $initials,
                    'ketua_foto_url' => $ketua?->foto_profil_url,
                    'terhubung' => $ketua !== null,
                    'total_laporan' => $totalLaporan,
                    'kasus_aktif' => $kasusAktif,
                ];
            })
            ->when($search !== '', function ($collection) use ($search) {
                $needle = mb_strtolower($search);

                return $collection->filter(function (array $item) use ($needle): bool {
                    return str_contains(mb_strtolower('rt '.$item['nomor']), $needle)
                        || str_contains(mb_strtolower($item['ketua_nama'] ?? ''), $needle);
                })->values();
            });

        return view('dashboard.admin-rw.direktori', array_merge($profil, [
            'notifikasi' => $this->getNotifikasiRw($user),
            'rtDirectory' => $rtDirectory,
            'search' => $search,
        ]));
    }

    /**
     * Daftarkan akun Ketua RT baru oleh Admin RW.
     */
    public function storeRt(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);

        $validated = $request->validate([
            'wilayah_id' => ['required', 'uuid', Rule::in($profil['rtIds'])],
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'wilayah_id' => $validated['wilayah_id'],
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'] ?? null,
            'password' => Hash::make($validated['password']),
            'peran' => 'admin_rt',
            'aktif' => true,
            'notifikasi_aktif' => true,
        ]);

        return redirect()->route('admin-rw.direktori.index')->with('success', 'Akun Ketua RT berhasil didaftarkan.');
    }

    /**
     * Tambah wilayah RT baru di bawah RW ini.
     */
    public function storeWilayahRt(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwWilayah = $profil['rwWilayah'];
        abort_unless($rwWilayah, 422, 'Wilayah RW belum terhubung.');

        $validated = $request->validate([
            'nomor' => ['required', 'digits_between:1,3'],
        ]);

        $nomor = str_pad((string) (int) $validated['nomor'], 2, '0', STR_PAD_LEFT);

        $exists = Wilayah::where('parent_id', $rwWilayah->id)
            ->where('tingkat', 'rt')
            ->where('nomor', $nomor)
            ->exists();

        if ($exists) {
            return redirect()
                ->route('admin-rw.direktori.index')
                ->withErrors(['nomor' => "RT {$nomor} sudah terdaftar di RW {$rwWilayah->nomor}."]);
        }

        Wilayah::create([
            'parent_id' => $rwWilayah->id,
            'tingkat' => 'rt',
            'nomor' => $nomor,
            'kelurahan' => $rwWilayah->kelurahan,
        ]);

        return redirect()->route('admin-rw.direktori.index')->with('success', "Wilayah RT {$nomor} berhasil ditambahkan.");
    }

    /**
     * Perbarui nomor wilayah RT beserta data akun Ketua RT (jika diisi).
     */
    public function updateWilayahRt(Request $request, Wilayah $wilayah): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwWilayah = $profil['rwWilayah'];

        abort_unless($rwWilayah && $wilayah->tingkat === 'rt' && $wilayah->parent_id === $rwWilayah->id, 403);

        /** @var User|null $ketua */
        $ketua = User::where('peran', 'admin_rt')
            ->where('wilayah_id', $wilayah->id)
            ->first();

        $validated = $request->validate([
            'nomor' => ['required', 'digits_between:1,3'],
            'ketua_nama' => ['nullable', 'string', 'max:120'],
            'ketua_email' => [
                'nullable',
                'email',
                'max:150',
                Rule::unique('users', 'email')->ignore($ketua?->id),
            ],
            'ketua_telepon' => ['nullable', 'string', 'max:30'],
            'ketua_password' => ['nullable', 'string', 'min:8'],
        ]);

        $nomor = str_pad((string) (int) $validated['nomor'], 2, '0', STR_PAD_LEFT);

        $exists = Wilayah::where('parent_id', $rwWilayah->id)
            ->where('tingkat', 'rt')
            ->where('nomor', $nomor)
            ->where('id', '!=', $wilayah->id)
            ->exists();

        if ($exists) {
            return redirect()
                ->route('admin-rw.direktori.index')
                ->withErrors(['nomor' => "RT {$nomor} sudah terdaftar di RW {$rwWilayah->nomor}."]);
        }

        $wilayah->update(['nomor' => $nomor]);

        if ($ketua) {
            $ketuaUpdates = array_filter([
                'nama' => $validated['ketua_nama'] ?? null,
                'email' => $validated['ketua_email'] ?? null,
            ], fn ($v) => $v !== null && $v !== '');
            $ketuaUpdates['telepon'] = $validated['ketua_telepon'] ?? null;

            if (! empty($validated['ketua_password'])) {
                $ketuaUpdates['password'] = Hash::make($validated['ketua_password']);
            }

            $ketua->update($ketuaUpdates);
        } elseif (! empty($validated['ketua_nama']) && ! empty($validated['ketua_email']) && ! empty($validated['ketua_password'])) {
            User::create([
                'wilayah_id' => $wilayah->id,
                'nama' => $validated['ketua_nama'],
                'email' => $validated['ketua_email'],
                'telepon' => $validated['ketua_telepon'] ?? null,
                'password' => Hash::make($validated['ketua_password']),
                'peran' => 'admin_rt',
                'aktif' => true,
                'notifikasi_aktif' => true,
            ]);
        }

        return redirect()->route('admin-rw.direktori.index')->with('success', "Data wilayah & pengurus RT {$nomor} berhasil diperbarui.");
    }

    /**
     * Hapus wilayah RT jika belum memiliki data pengguna atau laporan terkait.
     */
    public function destroyWilayahRt(Wilayah $wilayah): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwWilayah = $profil['rwWilayah'];

        abort_unless($rwWilayah && $wilayah->tingkat === 'rt' && $wilayah->parent_id === $rwWilayah->id, 403);

        $hasUsers = User::where('wilayah_id', $wilayah->id)->exists();
        $hasReports = Report::where('wilayah_id', $wilayah->id)->exists();

        if ($hasUsers || $hasReports) {
            return redirect()
                ->route('admin-rw.direktori.index')
                ->withErrors(['wilayah' => "RT {$wilayah->nomor} tidak dapat dihapus karena masih memiliki akun pengguna atau laporan terkait."]);
        }

        $nomor = $wilayah->nomor;
        $wilayah->delete();

        return redirect()->route('admin-rw.direktori.index')->with('success', "Wilayah RT {$nomor} berhasil dihapus.");
    }

    /**
     * Halaman Analitik RW.
     */
    public function analitik(Request $request): View|StreamedResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rtIds = $profil['rtIds'];
        $rwId = $profil['rwWilayah']?->id;

        $periode = in_array((int) $request->query('periode', 30), [7, 30, 90], true)
            ? (int) $request->query('periode', 30)
            : 30;
        $batasTanggal = Carbon::now()->subDays($periode)->startOfDay();

        $laporanPeriode = ! empty($rtIds)
            ? Report::whereIn('wilayah_id', $rtIds)
                ->where('created_at', '>=', $batasTanggal)
                ->with(['kategori', 'wilayah', 'kasus'])
                ->get()
            : collect();

        $totalDiterima = $laporanPeriode->count();
        $laporanSelesai = $laporanPeriode->filter(fn (Report $r): bool => $r->kasus?->status === 'selesai')->count();
        $belumSelesai = max(0, $totalDiterima - $laporanSelesai);
        $tingkatPenyelesaian = $totalDiterima > 0 ? (int) round(($laporanSelesai / $totalDiterima) * 100) : 0;

        if ($request->query('export') === 'csv') {
            $filename = 'analitik-rw-'.($profil['rwNomor'] ?? '05').'-'.$periode.'hari.csv';

            return response()->streamDownload(function () use ($laporanPeriode): void {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Kode', 'Judul', 'Wilayah', 'Kategori', 'Tanggal', 'Status Kasus']);
                foreach ($laporanPeriode as $lap) {
                    fputcsv($handle, [
                        $this->sanitizeCsvCell($lap->kode),
                        $this->sanitizeCsvCell($lap->judul),
                        $this->sanitizeCsvCell($lap->wilayah ? 'RT '.$lap->wilayah->nomor : '-'),
                        $this->sanitizeCsvCell($lap->kategori?->nama ?? '-'),
                        $lap->created_at?->format('Y-m-d H:i') ?? '-',
                        $this->sanitizeCsvCell($lap->kasus?->status ?? $lap->status_penerimaan),
                    ]);
                }
                fclose($handle);
            }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        // 4 bucket tren mingguan/periode
        $trenMingguan = collect();
        $bucketDays = max(1, (int) ceil($periode / 4));
        for ($i = 3; $i >= 0; $i--) {
            $end = Carbon::now()->subDays($i * $bucketDays)->endOfDay();
            $start = Carbon::now()->subDays((($i + 1) * $bucketDays) - 1)->startOfDay();
            $count = $laporanPeriode->filter(fn (Report $r): bool => $r->created_at && $r->created_at->between($start, $end))->count();
            $trenMingguan->push([
                'label' => $start->locale('id')->isoFormat('D MMM').' - '.$end->locale('id')->isoFormat('D MMM'),
                'jumlah' => $count,
            ]);
        }
        $maxTren = max(1, (int) $trenMingguan->max('jumlah'));

        $sebaranKategori = Kategori::where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->map(function (Kategori $kat) use ($laporanPeriode, $totalDiterima): array {
                $jumlah = $laporanPeriode->where('kategori_id', $kat->id)->count();

                return [
                    'nama' => $kat->nama,
                    'warna' => $kat->warna_peta ?? '#2D6A4F',
                    'jumlah' => $jumlah,
                    'persen' => $totalDiterima > 0 ? (int) round(($jumlah / $totalDiterima) * 100) : 0,
                ];
            });

        $timPelaksana = User::where('peran', 'petugas')
            ->orderBy('nama')
            ->get()
            ->map(function (User $petugas) use ($rwId): array {
                $penugasanQuery = Penugasan::where('petugas_id', $petugas->id)
                    ->whereHas('kasus', fn (Builder $q) => $rwId ? $q->where('wilayah_id', $rwId) : $q);

                $kasusIds = (clone $penugasanQuery)->pluck('kasus_id')->unique();
                $ditugaskan = $kasusIds->count();
                $diproses = $ditugaskan > 0
                    ? Kasus::whereIn('id', $kasusIds)->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali'])->count()
                    : 0;
                $selesai = $ditugaskan > 0
                    ? Kasus::whereIn('id', $kasusIds)->where('status', 'selesai')->count()
                    : 0;

                return [
                    'nama' => trim(preg_replace('/\s*\(.*?\)\s*/', '', $petugas->nama) ?? $petugas->nama),
                    'ditugaskan' => $ditugaskan,
                    'diproses' => $diproses,
                    'selesai' => $selesai,
                    'persen' => $ditugaskan > 0 ? (int) round(($selesai / $ditugaskan) * 100) : 0,
                ];
            });

        return view('dashboard.admin-rw.analitik', array_merge($profil, [
            'notifikasi' => $this->getNotifikasiRw($user),
            'periode' => $periode,
            'analitikStats' => [
                'diterima' => $totalDiterima,
                'selesai' => $laporanSelesai,
                'belum_selesai' => $belumSelesai,
                'tingkat_penyelesaian' => $tingkatPenyelesaian,
            ],
            'trenMingguan' => $trenMingguan,
            'maxTren' => $maxTren,
            'sebaranKategori' => $sebaranKategori,
            'timPelaksana' => $timPelaksana,
        ]));
    }

    /**
     * Halaman Pola Masalah Berulang lintas RT.
     */
    public function pola(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        $activeRt = (string) $request->query('rt', 'semua');
        $periode = in_array((int) $request->query('periode', 60), [30, 60, 90], true)
            ? (int) $request->query('periode', 60)
            : 60;

        $batasTanggal = Carbon::now()->subDays($periode)->startOfDay();

        $kasusSelesai = $rwId
            ? Kasus::where('wilayah_id', $rwId)
                ->where('status', 'selesai')
                ->where('created_at', '>=', $batasTanggal)
                ->with(['kategori', 'reports.wilayah'])
                ->when($activeRt !== 'semua', function (Builder $q) use ($activeRt): void {
                    $q->whereHas('reports', fn (Builder $r) => $r->where('wilayah_id', $activeRt));
                })
                ->get()
            : collect();

        $polaBerulang = $kasusSelesai
            ->groupBy('kategori_id')
            ->map(function (Collection $group): ?array {
                if ($group->count() < 2) {
                    return null;
                }

                $bulanUnik = $group->flatMap(fn (Kasus $k) => $k->reports->pluck('created_at'))
                    ->filter()
                    ->map(fn (Carbon $dt): string => $dt->format('Y-m'))
                    ->unique();

                if ($bulanUnik->count() < 2) {
                    return null;
                }

                /** @var Kasus $sample */
                $sample = $group->first();
                $rtList = $group->flatMap(fn (Kasus $k) => $k->reports->pluck('wilayah.nomor'))
                    ->filter()
                    ->unique()
                    ->sort()
                    ->values();

                return [
                    'kategori_nama' => $sample->kategori?->nama ?? 'Umum',
                    'kategori_warna' => $sample->kategori?->warna_peta ?? '#2D6A4F',
                    'jumlah_kasus' => $group->count(),
                    'jumlah_bulan' => $bulanUnik->count(),
                    'rt_terdampak' => $rtList->map(fn ($n) => 'RT '.$n)->implode(', '),
                    'terakhir' => $group->max('created_at')?->locale('id')->diffForHumans(),
                ];
            })
            ->filter()
            ->values();

        return view('dashboard.admin-rw.pola', array_merge($profil, [
            'notifikasi' => $this->getNotifikasiRw($user),
            'activeRt' => $activeRt,
            'periode' => $periode,
            'polaBerulang' => $polaBerulang,
        ]));
    }

    /**
     * Halaman 4: Peta Lingkungan Seluruh RW.
     */
    public function peta(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rtIds = $profil['rtIds'];

        $activeRt = (string) $request->query('rt', 'semua');
        $activeKategori = (string) $request->query('kategori', 'semua');
        $activeStatus = (string) $request->query('status', 'semua');
        $mode = in_array((string) $request->query('mode', 'lokasi'), ['lokasi', 'titik_rawan'], true)
            ? (string) $request->query('mode', 'lokasi')
            : 'lokasi';
        $search = trim((string) $request->query('q', ''));

        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();

        $reports = ! empty($rtIds)
            ? Report::whereIn('wilayah_id', $rtIds)
                ->where('status_penerimaan', '!=', 'ditolak')
                ->when($mode === 'titik_rawan', fn (Builder $q) => $q->where('created_at', '>=', Carbon::now()->subDays(60)))
                ->when($activeRt !== 'semua' && Str::isUuid($activeRt), fn (Builder $q) => $q->where('wilayah_id', $activeRt))
                ->when($activeKategori !== 'semua' && Str::isUuid($activeKategori), fn (Builder $q) => $q->where('kategori_id', $activeKategori))
                ->when($activeStatus !== 'semua', fn (Builder $q) => $q->filterStatus($activeStatus))
                ->excludeResolved()
                ->when($search !== '', function (Builder $q) use ($search): void {
                    $q->where(function (Builder $inner) use ($search): void {
                        $inner->where('judul', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%")
                            ->orWhere('lokasi_detail', 'like', "%{$search}%")
                            ->orWhere('blok', 'like', "%{$search}%");
                    });
                })
                ->with([
                    'kategori',
                    'wilayah',
                    'lampirans',
                    'pelapor',
                    'reviews.pemeriksa',
                    'kasus.koordinator',
                    'kasus.penugasans.petugas',
                    'kasus.penugasans.progres.pencatat',
                    'kasus.reviews.pemeriksa',
                ])
                ->latest('created_at')
                ->take(200)
                ->get()
            : collect();

        $petaData = Report::buildPetaData($reports, $kategoris, $user, '01');

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.peta', array_merge($profil, [
            'kategoris' => $kategoris,
            'activeRt' => $activeRt,
            'activeKategori' => $activeKategori,
            'activeStatus' => $activeStatus,
            'mode' => $mode,
            'search' => $search,
            'mapMarkers' => $petaData['mapMarkers'],
            'reportDetailMap' => $petaData['reportDetailMap'],
            'mapCenter' => $petaData['mapCenter'],
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Halaman 5: Kelola Pengumuman Resmi RW.
     */
    public function pengumuman(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        $allWilayahIds = array_values(array_filter(array_merge([$rwId], $profil['rtIds'])));

        $activeJenis = (string) $request->query('jenis', 'semua');
        if (! in_array($activeJenis, ['semua', 'darurat', 'informasi', 'kegiatan', 'imbauan'], true)) {
            $activeJenis = 'semua';
        }
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Pengumuman::query()
            ->when(! empty($allWilayahIds), fn (Builder $q) => $q->whereIn('wilayah_id', $allWilayahIds));

        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'darurat' => (clone $baseQuery)->where('jenis', 'darurat')->count(),
            'informasi' => (clone $baseQuery)->where('jenis', 'informasi')->count(),
            'kegiatan' => (clone $baseQuery)->where('jenis', 'kegiatan')->count(),
            'imbauan' => (clone $baseQuery)->where('jenis', 'imbauan')->count(),
        ];

        $pengumumans = (clone $baseQuery)
            ->when($activeJenis !== 'semua', fn (Builder $q) => $q->where('jenis', $activeJenis))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('isi', 'like', "%{$search}%");
                });
            })
            ->with(['pembuat', 'wilayah'])
            ->orderByRaw("CASE jenis WHEN 'darurat' THEN 0 ELSE 1 END")
            ->latest('terbit_at')
            ->latest('created_at')
            ->paginate($perPage = $this->resolvePerPage($request))
            ->withQueryString();

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.pengumuman', array_merge($profil, [
            'pengumumans' => $pengumumans,
            'tabCounts' => $tabCounts,
            'activeJenis' => $activeJenis,
            'search' => $search,
            'perPage' => $perPage,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Terbitkan pengumuman resmi baru untuk seluruh warga di wilayah RW.
     */
    public function storePengumuman(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwWilayah = $profil['rwWilayah'];
        abort_unless($rwWilayah, 422, 'Wilayah RW belum terdaftar.');

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:200'],
            'jenis' => ['required', Rule::in(['darurat', 'informasi', 'kegiatan', 'imbauan'])],
            'isi' => ['required', 'string', 'min:10', 'max:3000'],
        ], [
            'judul.required' => 'Judul pengumuman wajib diisi.',
            'jenis.required' => 'Jenis pengumuman wajib dipilih.',
            'isi.required' => 'Isi pengumuman wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $user, $rwWilayah, $profil): void {
            $pengumuman = Pengumuman::create([
                'pembuat_id' => $user->id,
                'wilayah_id' => $rwWilayah->id,
                'judul' => trim($validated['judul']),
                'isi' => trim($validated['isi']),
                'jenis' => $validated['jenis'],
                'status' => 'diterbitkan',
                'terbit_at' => now(),
            ]);

            $targetUserIds = User::where('aktif', true)
                ->whereIn('wilayah_id', array_merge([$rwWilayah->id], $profil['rtIds']))
                ->where('id', '!=', $user->id)
                ->pluck('id');

            foreach ($targetUserIds as $penerimaId) {
                Notifikasi::create([
                    'penerima_id' => $penerimaId,
                    'pengumuman_id' => $pengumuman->id,
                    'judul' => 'Pengumuman Baru RW '.$rwWilayah->nomor,
                    'pesan' => $pengumuman->judul,
                ]);
            }
        });

        return redirect()
            ->route('admin-rw.pengumuman.index')
            ->with('success', 'Pengumuman resmi RW berhasil diterbitkan ke seluruh warga.');
    }

    /**
     * Perbarui pengumuman yang diterbitkan di tingkat RW.
     */
    public function updatePengumuman(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        abort_unless($profil['rwWilayah'] && $pengumuman->wilayah_id === $profil['rwWilayah']->id, 403);

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:180'],
            'jenis' => ['required', Rule::in(['informasi', 'kegiatan', 'imbauan', 'darurat'])],
            'isi' => ['required', 'string', 'max:3000'],
        ]);

        $pengumuman->update([
            'judul' => trim($validated['judul']),
            'jenis' => $validated['jenis'],
            'isi' => trim($validated['isi']),
        ]);

        return redirect()
            ->route('admin-rw.pengumuman.index')
            ->with('success', 'Pengumuman RW berhasil diperbarui.');
    }

    /**
     * Hapus pengumuman yang diterbitkan di tingkat RW.
     */
    public function destroyPengumuman(Pengumuman $pengumuman): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        abort_unless($profil['rwWilayah'] && $pengumuman->wilayah_id === $profil['rwWilayah']->id, 403);

        $pengumuman->delete();

        return redirect()
            ->route('admin-rw.pengumuman.index')
            ->with('success', 'Pengumuman berhasil dihapus.');
    }

    /**
     * Halaman Kelola Warga seluruh RT di wilayah RW.
     */
    public function warga(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rtIds = $profil['rtIds'];

        $activeStatus = (string) $request->query('status', 'semua');
        $activeRt = (string) $request->query('rt', 'semua');
        $search = trim((string) $request->query('q', ''));
        $perPage = in_array((int) $request->query('per_page', 10), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page', 10)
            : 10;

        $baseQuery = User::where('peran', 'warga')
            ->when(! empty($rtIds), fn (Builder $q) => $q->whereIn('wilayah_id', $rtIds), fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when($activeRt !== 'semua' && Str::isUuid($activeRt), fn (Builder $q) => $q->where('wilayah_id', $activeRt));

        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'aktif' => (clone $baseQuery)->where('aktif', true)->count(),
            'nonaktif' => (clone $baseQuery)->where('aktif', false)->count(),
        ];

        $wargaList = (clone $baseQuery)
            ->with('wilayah')
            ->when($activeStatus === 'aktif', fn (Builder $q) => $q->where('aktif', true))
            ->when($activeStatus === 'nonaktif', fn (Builder $q) => $q->where('aktif', false))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telepon', 'like', "%{$search}%")
                        ->orWhere('alamat', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.warga', array_merge($profil, [
            'wargaList' => $wargaList,
            'tabCounts' => $tabCounts,
            'activeStatus' => $activeStatus,
            'activeRt' => $activeRt,
            'perPage' => $perPage,
            'search' => $search,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Tambah akun warga baru oleh Admin RW.
     */
    public function storeWarga(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);

        $validated = $request->validate([
            'wilayah_id' => ['required', 'uuid', Rule::in($profil['rtIds'])],
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'wilayah_id' => $validated['wilayah_id'],
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'password' => Hash::make($validated['password']),
            'peran' => 'warga',
            'aktif' => true,
            'notifikasi_aktif' => true,
        ]);

        return redirect()->route('admin-rw.warga.index')->with('success', 'Akun warga berhasil ditambahkan.');
    }

    /**
     * Perbarui data akun warga oleh Admin RW.
     */
    public function updateWarga(Request $request, User $warga): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);

        abort_unless($warga->peran === 'warga' && in_array($warga->wilayah_id, $profil['rtIds'], true), 403);

        $validated = $request->validate([
            'wilayah_id' => ['required', 'uuid', Rule::in($profil['rtIds'])],
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($warga->id)],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $updates = [
            'wilayah_id' => $validated['wilayah_id'],
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $warga->update($updates);

        return redirect()->route('admin-rw.warga.index')->with('success', 'Data warga berhasil diperbarui.');
    }

    /**
     * Aktifkan atau nonaktifkan akun warga oleh Admin RW.
     */
    public function toggleWarga(User $warga): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);

        abort_unless($warga->peran === 'warga' && in_array($warga->wilayah_id, $profil['rtIds'], true), 403);

        $warga->update(['aktif' => ! $warga->aktif]);

        return redirect()->route('admin-rw.warga.index')->with(
            'success',
            $warga->aktif ? 'Akun warga diaktifkan kembali.' : 'Akun warga dinonaktifkan.'
        );
    }

    /**
     * Angkat warga menjadi petugas lapangan langsung dari halaman Kelola Warga RW.
     */
    public function promoteWargaFromWargaPage(User $warga): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;

        abort_unless($rwId && $warga->peran === 'warga' && in_array($warga->wilayah_id, $profil['rtIds'], true), 403);

        $warga->update([
            'peran' => 'petugas',
            'wilayah_id' => $rwId,
            'aktif' => true,
        ]);

        return redirect()->route('admin-rw.warga.index')->with(
            'success',
            "{$warga->nama} berhasil dijadikan petugas lapangan dan siap ditugaskan."
        );
    }

    /**
     * Unduh template Excel (.xls) untuk import akun warga lintas RT di RW.
     */
    public function downloadTemplateWarga(): StreamedResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwNomor = $profil['rwNomor'];
        $sampleRt = $profil['rtList']->first()?->nomor ?? '01';
        $filename = 'template-import-warga-rw-'.$rwNomor.'.xls';

        $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<?mso-application progid="Excel.Sheet"?>
<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
          xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
    <Styles>
        <Style ss:ID="Header">
            <Font ss:Bold="1" ss:Color="#FFFFFF" ss:Size="11"/>
            <Interior ss:Color="#1B4332" ss:Pattern="Solid"/>
            <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#143324"/>
            </Borders>
        </Style>
        <Style ss:ID="Cell">
            <Font ss:Color="#122A1E" ss:Size="10"/>
            <Alignment ss:Horizontal="Left" ss:Vertical="Center"/>
            <Borders>
                <Border ss:Position="Bottom" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E3DDD1"/>
                <Border ss:Position="Right" ss:LineStyle="Continuous" ss:Weight="1" ss:Color="#E3DDD1"/>
            </Borders>
        </Style>
    </Styles>
    <Worksheet ss:Name="Data Warga RW {$rwNomor}">
        <Table>
            <Column ss:Width="70"/>
            <Column ss:Width="170"/>
            <Column ss:Width="200"/>
            <Column ss:Width="130"/>
            <Column ss:Width="220"/>
            <Column ss:Width="110"/>
            <Row ss:Height="26">
                <Cell ss:StyleID="Header"><Data ss:Type="String">rt</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">nama</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">email</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">telepon</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">alamat</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">password</Data></Cell>
            </Row>
            <Row ss:Height="22">
                <Cell ss:StyleID="Cell"><Data ss:Type="String">{$sampleRt}</Data></Cell>
                <Cell ss:StyleID="Cell"><Data ss:Type="String">Budi Santoso</Data></Cell>
                <Cell ss:StyleID="Cell"><Data ss:Type="String">budi.rw{$rwNomor}@tuntas.id</Data></Cell>
                <Cell ss:StyleID="Cell"><Data ss:Type="String">081234567890</Data></Cell>
                <Cell ss:StyleID="Cell"><Data ss:Type="String">Jl. Melati No. 12</Data></Cell>
                <Cell ss:StyleID="Cell"><Data ss:Type="String">password</Data></Cell>
            </Row>
        </Table>
    </Worksheet>
</Workbook>
XML;

        return response()->streamDownload(function () use ($xml): void {
            echo $xml;
        }, $filename, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
        ]);
    }

    /**
     * Import akun warga secara massal lintas RT dari file CSV/Excel.
     */
    public function importWarga(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rtByNomor = $profil['rtList']->keyBy('nomor');
        abort_unless($rtByNomor->isNotEmpty(), 422, 'Belum ada wilayah RT terdaftar di RW ini.');

        $request->validate([
            'file' => [
                'required',
                'file',
                'max:4096',
                'mimetypes:text/plain,text/csv,application/csv,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/xml,text/xml',
            ],
        ], [
            'file.required' => 'Pilih file CSV atau Excel terlebih dahulu.',
            'file.mimetypes' => 'Tipe file tidak valid. Hanya file CSV atau Excel (.xls/.xlsx) yang diizinkan.',
        ]);

        $uploadedFile = $request->file('file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        if (! in_array($ext, ['csv', 'xlsx', 'xls'], true)) {
            return redirect()->route('admin-rw.warga.index')->withErrors([
                'file' => 'Format file harus berupa .csv, .xls, atau .xlsx.',
            ]);
        }

        $path = $uploadedFile->getRealPath();
        if (! $path) {
            return redirect()->route('admin-rw.warga.index')->withErrors(['file' => 'Gagal membaca file yang diunggah.']);
        }

        $rows = $this->parseWargaSpreadsheet($path, $ext);
        if (count($rows) < 2) {
            return redirect()->route('admin-rw.warga.index')->withErrors(['file' => 'File kosong atau tidak memiliki baris data.']);
        }

        $headerRow = array_shift($rows);
        $columnMap = [];
        foreach ($headerRow as $idx => $colName) {
            $normalized = strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $colName)));
            if ($normalized !== '') {
                $columnMap[$normalized] = $idx;
            }
        }

        if (! isset($columnMap['rt'], $columnMap['nama'], $columnMap['email'])) {
            return redirect()->route('admin-rw.warga.index')->withErrors([
                'file' => "Format kolom tidak sesuai. Pastikan baris pertama memiliki kolom 'rt', 'nama', dan 'email'.",
            ]);
        }

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $columnMap, $rtByNomor, &$imported, &$skipped): void {
            foreach ($rows as $row) {
                $rtDigits = preg_replace('/\D+/', '', trim((string) ($row[$columnMap['rt']] ?? ''))) ?: '';
                $rtNomor = $rtDigits !== '' ? str_pad((string) (int) $rtDigits, 2, '0', STR_PAD_LEFT) : '';
                /** @var Wilayah|null $targetRt */
                $targetRt = $rtNomor !== '' ? $rtByNomor->get($rtNomor) : null;

                $nama = trim((string) ($row[$columnMap['nama']] ?? ''));
                $email = strtolower(trim((string) ($row[$columnMap['email']] ?? '')));
                $telepon = isset($columnMap['telepon']) ? trim((string) ($row[$columnMap['telepon']] ?? ''), " \t\n\r\0\x0B=\"'") : '';
                $alamat = isset($columnMap['alamat']) ? trim((string) ($row[$columnMap['alamat']] ?? '')) : '';
                $password = isset($columnMap['password']) ? trim((string) ($row[$columnMap['password']] ?? '')) : '';

                if (! $targetRt || $nama === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped++;

                    continue;
                }

                if (User::where('email', $email)->exists()) {
                    $skipped++;

                    continue;
                }

                User::create([
                    'wilayah_id' => $targetRt->id,
                    'nama' => $nama,
                    'email' => $email,
                    'telepon' => $telepon !== '' ? $telepon : null,
                    'alamat' => $alamat !== '' ? $alamat : null,
                    'password' => Hash::make($password !== '' ? $password : Str::password(16)),
                    'peran' => 'warga',
                    'notifikasi_aktif' => true,
                    'aktif' => true,
                ]);
                $imported++;
            }
        });

        $message = "Berhasil mengimpor {$imported} akun warga.";
        if ($skipped > 0) {
            $message .= " ({$skipped} baris dilewati karena RT tidak ditemukan atau email duplikat/tidak valid).";
        }

        return redirect()->route('admin-rw.warga.index')->with('success', $message);
    }

    /**
     * Halaman 6: Pengaturan Profil & Kata Sandi Admin RW.
     */
    public function profil(): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;

        $totalKasusDikoordinasi = $rwId ? Kasus::where('wilayah_id', $rwId)->count() : 0;
        $kasusSelesai = $rwId ? Kasus::where('wilayah_id', $rwId)->where('status', 'selesai')->count() : 0;
        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.profil', array_merge($profil, [
            'totalKasusDikoordinasi' => $totalKasusDikoordinasi,
            'kasusSelesai' => $kasusSelesai,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Perbarui profil Admin RW.
     */
    public function updateProfil(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]*$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'notifikasi_aktif' => ['nullable', 'boolean'],
            'foto_profil' => ProfileController::fotoProfilRules(),
            'hapus_foto_profil' => ['nullable', 'boolean'],
        ], ProfileController::fotoProfilMessages());

        $fotoProfilPath = ProfileController::syncFotoProfil($request, $user);

        $user->update([
            'nama' => trim($validated['nama']),
            'email' => strtolower(trim($validated['email'])),
            'telepon' => isset($validated['telepon']) && trim($validated['telepon']) !== '' ? trim($validated['telepon']) : null,
            'alamat' => isset($validated['alamat']) && trim($validated['alamat']) !== '' ? trim($validated['alamat']) : null,
            'foto_profil' => $fotoProfilPath,
            'notifikasi_aktif' => $request->has('notifikasi_aktif')
                ? $request->boolean('notifikasi_aktif')
                : (bool) ($user->notifikasi_aktif ?? true),
        ]);

        return redirect()->route('admin-rw.profil.index')->with('success', 'Profil Admin RW berhasil diperbarui.');
    }

    /**
     * Perbarui preferensi notifikasi header Admin RW.
     */
    public function updateNotifikasi(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();

        $aktif = $request->boolean('notifikasi_aktif');
        $user->update(['notifikasi_aktif' => $aktif]);

        $pesan = $aktif
            ? 'Notifikasi header berhasil diaktifkan.'
            : 'Notifikasi header berhasil dinonaktifkan.';

        return redirect()->route('admin-rw.profil.index')->with('success', $pesan);
    }

    /**
     * Perbarui kata sandi Admin RW.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();

        $validated = $request->validateWithBag(
            'passwordUpdate',
            ProfileController::strongPasswordRules(),
            ProfileController::strongPasswordMessages()
        );

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin-rw.profil.index')->with('success', 'Kata sandi akun berhasil diperbarui.');
    }

    /**
     * Halaman Kelola Petugas tingkat RW.
     */
    public function petugas(Request $request): View
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        $rtIds = $profil['rtIds'];

        $activeStatus = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));
        $perPage = $this->resolvePerPage($request);

        $baseQuery = User::where('peran', 'petugas')
            ->when($rwId, function (Builder $q) use ($rwId, $rtIds): void {
                $q->where(function (Builder $inner) use ($rwId, $rtIds): void {
                    $inner->where('wilayah_id', $rwId);
                    if (! empty($rtIds)) {
                        $inner->orWhereIn('wilayah_id', $rtIds);
                    }
                });
            });

        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'aktif' => (clone $baseQuery)->where('aktif', true)->count(),
            'nonaktif' => (clone $baseQuery)->where('aktif', false)->count(),
        ];

        $petugasList = (clone $baseQuery)
            ->when($activeStatus === 'aktif', fn (Builder $q) => $q->where('aktif', true))
            ->when($activeStatus === 'nonaktif', fn (Builder $q) => $q->where('aktif', false))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telepon', 'like', "%{$search}%");
                });
            })
            ->withCount(['penugasans as tugas_aktif_count' => fn (Builder $q) => $q->whereIn('status', ['ditugaskan', 'diterima', 'diproses'])])
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();

        $wargaKandidat = ! empty($rtIds)
            ? User::where('peran', 'warga')
                ->where('aktif', true)
                ->whereIn('wilayah_id', $rtIds)
                ->with('wilayah')
                ->orderBy('nama')
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.petugas', array_merge($profil, [
            'petugasList' => $petugasList,
            'wargaKandidat' => $wargaKandidat,
            'tabCounts' => $tabCounts,
            'activeStatus' => $activeStatus,
            'perPage' => $perPage,
            'search' => $search,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Tambah akun petugas lapangan baru oleh Admin RW.
     */
    public function storePetugas(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        abort_unless($rwId, 422, 'Wilayah RW belum terhubung.');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        User::create([
            'wilayah_id' => $rwId,
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'password' => Hash::make(! empty($validated['password']) ? $validated['password'] : Str::password(16)),
            'peran' => 'petugas',
            'aktif' => true,
            'notifikasi_aktif' => true,
        ]);

        return redirect()->route('admin-rw.petugas.index')->with('success', 'Akun petugas berhasil ditambahkan.');
    }

    /**
     * Angkat warga aktif di wilayah RW menjadi petugas lapangan.
     */
    public function promoteWargaToPetugas(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        $rtIds = $profil['rtIds'];
        abort_unless($rwId, 422, 'Wilayah RW belum terhubung.');

        $validated = $request->validate([
            'warga_id' => ['required', 'uuid'],
        ]);

        $warga = User::where('id', $validated['warga_id'])
            ->where('peran', 'warga')
            ->when(! empty($rtIds), fn (Builder $q) => $q->whereIn('wilayah_id', $rtIds))
            ->firstOrFail();

        $warga->update([
            'peran' => 'petugas',
            'wilayah_id' => $rwId,
            'aktif' => true,
        ]);

        return redirect()->route('admin-rw.petugas.index')->with('success', "{$warga->nama} berhasil dijadikan petugas lapangan.");
    }

    /**
     * Aktifkan atau nonaktifkan akun petugas.
     */
    public function togglePetugas(User $petugas): RedirectResponse
    {
        $user = $this->ensureAdminRw();
        $profil = $this->resolveProfilRw($user);
        $rwId = $profil['rwWilayah']?->id;
        $rtIds = $profil['rtIds'];

        $allowedWilayah = array_filter(array_merge([$rwId], $rtIds));
        abort_unless($petugas->peran === 'petugas' && in_array($petugas->wilayah_id, $allowedWilayah, true), 403);

        $petugas->update(['aktif' => ! $petugas->aktif]);

        return redirect()->route('admin-rw.petugas.index')->with(
            'success',
            $petugas->aktif ? 'Akun petugas diaktifkan kembali.' : 'Akun petugas dinonaktifkan.'
        );
    }
}
