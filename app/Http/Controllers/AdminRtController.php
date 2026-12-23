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

class AdminRtController extends Controller
{
    use ParsesWargaSpreadsheet;

    /**
     * Titik pusat koordinat peta default (Area Kelurahan Sukamaju).
     */
    protected const DEFAULT_CENTER_LAT = -6.95839;

    protected const DEFAULT_CENTER_LNG = 107.61025;

    /**
     * Pastikan pengguna yang mengakses adalah Admin RT.
     */
    protected function ensureAdminRt(): User
    {
        /** @var User $user */
        $user = Auth::user();
        abort_unless($user && $user->peran === 'admin_rt', 403, 'Halaman ini khusus untuk peran Admin RT.');

        return $user->loadMissing(['wilayah.parent']);
    }

    /**
     * Resolusi profil Admin RT, wilayah RT, RW induk, dan hitungan badge sidebar.
     *
     * @return array<string, mixed>
     */
    protected function resolveProfilRt(User $user): array
    {
        $rtWilayah = $user->wilayah;
        abort_unless($rtWilayah && $rtWilayah->tingkat === 'rt', 403, 'Akun Admin RT tidak terhubung ke wilayah RT yang valid.');

        $rwWilayah = $rtWilayah->parent;

        $namaBersih = trim(preg_replace('/\s*\(.*?\)\s*/', '', $user->nama) ?? $user->nama);
        $namaPanggilan = explode(' ', $namaBersih)[0] ?: 'Admin';

        $words = preg_split('/\s+/', $namaBersih) ?: ['AR'];
        $initials = strtoupper(substr($words[0], 0, 1).(isset($words[1]) ? substr($words[1], 0, 1) : ''));

        $rtId = $rtWilayah?->id;
        $rwId = $rwWilayah?->id;

        $laporanBaruCount = $rtId
            ? Report::where('wilayah_id', $rtId)->where('status_penerimaan', 'baru')->count()
            : 0;

        $kasusAktifCount = $this->kasusRtQuery($rtId, $rwId, $user->id)
            ->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali'])
            ->count();

        return [
            'user' => $user,
            'namaPanggilan' => $namaPanggilan,
            'initials' => $initials,
            'rtWilayah' => $rtWilayah,
            'rwWilayah' => $rwWilayah,
            'rtNomor' => $rtWilayah?->nomor ?? '01',
            'rwNomor' => $rwWilayah?->nomor ?? '05',
            'kelurahan' => $rwWilayah?->kelurahan ?? $rtWilayah?->kelurahan ?? 'Sukamaju',
            'tanggalHariIni' => Carbon::now()->locale('id')->isoFormat('dddd, D MMMM Y'),
            'sidebarCounts' => [
                'laporan_baru' => $laporanBaruCount,
                'kasus_aktif' => $kasusAktifCount,
            ],
        ];
    }

    /**
     * Query dasar kasus yang berkaitan dengan wilayah RT ini
     * (memiliki laporan dari RT ini atau dikoordinasikan oleh Admin RT ini).
     */
    protected function kasusRtQuery(?string $rtId, ?string $rwId, string $userId): Builder
    {
        return Kasus::query()
            ->when($rwId, fn (Builder $q) => $q->where('wilayah_id', $rwId))
            ->where(function (Builder $q) use ($rtId, $userId): void {
                $q->where('koordinator_id', $userId);
                if ($rtId) {
                    $q->orWhereHas('reports', fn (Builder $r) => $r->where('wilayah_id', $rtId));
                }
            });
    }

    /**
     * Ambil daftar notifikasi dan jumlah yang belum dibaca untuk Admin RT.
     *
     * @return array{list: Collection<int, Notifikasi>, unread_count: int}
     */
    protected function getNotifikasiRt(User $user, int $limit = 8): array
    {
        return Notifikasi::forUser($user, $limit);
    }

    /**
     * Halaman 1: Ringkasan Dashboard Admin RT.
     *
     * Alur logika (mudah dipresentasikan):
     * 1. Identifikasi wilayah RT milik Admin RT dan RW induknya.
     * 2. Hitung 4 indikator utama: Laporan Baru, Kasus Aktif, Menunggu Verifikasi, Kasus Selesai.
     * 3. Ambil daftar Kasus Prioritas & Laporan Masuk Terbaru di wilayah RT ini.
     * 4. Hitung ringkasan masalah per kategori (30 hari terakhir) & aktivitas terbaru.
     */
    public function dashboard(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id;
        $search = trim((string) $request->query('q', ''));

        // 2. Hitung 4 Statistik Utama
        $kasusBase = $this->kasusRtQuery($rtId, $rwId, $user->id);

        $stats = [
            'laporan_baru' => $profil['sidebarCounts']['laporan_baru'],
            'kasus_aktif' => (clone $kasusBase)->whereIn('status', ['menunggu', 'diproses', 'dibuka_kembali'])->count(),
            'menunggu_verifikasi' => $profil['sidebarCounts']['laporan_baru']
                + (clone $kasusBase)->where('status', 'menunggu_konfirmasi')->count(),
            'kasus_selesai' => (clone $kasusBase)->where('status', 'selesai')->count(),
        ];

        // 3a. Kasus Prioritas
        $kasusPrioritas = (clone $kasusBase)
            ->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali'])
            ->with(['kategori', 'penugasans.petugas'])
            ->withCount('reports')
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%");
                });
            })
            ->orderByRaw("CASE prioritas WHEN 'mendesak' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")
            ->latest('created_at')
            ->take(8)
            ->get();

        // 3b. Laporan Masuk Terbaru di RT ini
        $laporanTerbaru = $rtId
            ? Report::where('wilayah_id', $rtId)
                ->with(['kategori', 'pelapor', 'kasus'])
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

        // 4a. Ringkasan Masalah 30 Hari Terakhir
        $batasTanggal = Carbon::now()->subDays(30);
        $total30Hari = $rtId
            ? Report::where('wilayah_id', $rtId)->where('created_at', '>=', $batasTanggal)->count()
            : 0;

        $ringkasanKategori = Kategori::where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->map(function (Kategori $kat) use ($rtId, $batasTanggal, $total30Hari): array {
                $jumlah = $rtId
                    ? Report::where('wilayah_id', $rtId)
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

        // 4b. Aktivitas Terkini (Pengumuman & Review terbaru di RT)
        $aktivitasTerkini = $rtId
            ? Review::whereHas('laporan', fn (Builder $q) => $q->where('wilayah_id', $rtId))
                ->with(['laporan', 'pemeriksa'])
                ->latest('created_at')
                ->take(5)
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt', array_merge($profil, [
            'search' => $search,
            'stats' => $stats,
            'kasusPrioritas' => $kasusPrioritas,
            'laporanTerbaru' => $laporanTerbaru,
            'ringkasanKategori' => $ringkasanKategori,
            'total30Hari' => $total30Hari,
            'aktivitasTerkini' => $aktivitasTerkini,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Halaman 2: Daftar Laporan Masuk Warga RT.
     */
    public function laporan(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id;

        $activeStatus = (string) $request->query('status', 'semua');
        if (! in_array($activeStatus, ['semua', 'baru', 'diverifikasi', 'ditangani', 'selesai', 'ditolak'], true)) {
            $activeStatus = 'semua';
        }

        $activeKategori = (string) $request->query('kategori', 'semua');
        $sort = (string) $request->query('sort', 'terbaru');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Report::query()->when($rtId, fn (Builder $q) => $q->where('wilayah_id', $rtId), fn (Builder $q) => $q->whereRaw('1 = 0'));

        // 4 Indikator Statistik Halaman Laporan Masuk
        $stats = [
            'total' => (clone $baseQuery)->count(),
            'perlu_verifikasi' => (clone $baseQuery)->where('status_penerimaan', 'baru')->count(),
            'sedang_ditangani' => (clone $baseQuery)->filterStatus('diproses')->count()
                + (clone $baseQuery)->filterStatus('konfirmasi')->count(),
            'selesai' => (clone $baseQuery)->filterStatus('selesai')->count(),
        ];

        $query = (clone $baseQuery)
            ->with(['kategori', 'pelapor', 'kasus', 'lampirans'])
            ->when($activeStatus !== 'semua', function (Builder $q) use ($activeStatus): void {
                match ($activeStatus) {
                    'baru' => $q->where('status_penerimaan', 'baru'),
                    'diverifikasi' => $q->where('status_penerimaan', 'diverifikasi'),
                    'ditangani' => $q->where('status_penerimaan', 'diverifikasi')
                        ->where(function (Builder $inner): void {
                            $inner->whereDoesntHave('kasus')
                                ->orWhereHas('kasus', fn (Builder $k) => $k->whereIn('status', ['menunggu', 'diproses', 'menunggu_konfirmasi', 'dibuka_kembali']));
                        }),
                    'selesai' => $q->filterStatus('selesai'),
                    'ditolak' => $q->where('status_penerimaan', 'ditolak'),
                    default => null,
                };
            })
            ->when($activeKategori !== 'semua' && Str::isUuid($activeKategori), fn (Builder $q) => $q->where('kategori_id', $activeKategori))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhere('lokasi_detail', 'like', "%{$search}%")
                        ->orWhere('uraian', 'like', "%{$search}%");
                });
            });

        if ($sort === 'terlama') {
            $query->oldest('created_at');
        } elseif ($sort === 'urgensi') {
            $query->orderByRaw("CASE urgensi WHEN 'mendesak' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")
                ->latest('created_at');
        } else {
            $query->latest('created_at');
        }

        $perPage = in_array((int) $request->query('per_page', 10), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page', 10)
            : 10;

        $laporans = $query->paginate($perPage)->withQueryString();

        $kasusAktifList = $this->kasusRtQuery($rtId, $rwId, $user->id)
            ->whereIn('status', ['menunggu', 'diproses', 'dibuka_kembali'])
            ->latest('created_at')
            ->get();

        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();
        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.laporan', array_merge($profil, [
            'laporans' => $laporans,
            'stats' => $stats,
            'activeStatus' => $activeStatus,
            'activeKategori' => $activeKategori,
            'sort' => $sort,
            'search' => $search,
            'perPage' => $perPage,
            'kategoris' => $kategoris,
            'kasusAktifList' => $kasusAktifList,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Proses verifikasi atau penolakan laporan warga oleh Admin RT.
     */
    public function verifikasiLaporan(Request $request, Report $report): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        abort_unless($profil['rtWilayah'] && $report->wilayah_id === $profil['rtWilayah']->id, 403);

        $validated = $request->validate([
            'aksi' => ['required', Rule::in(['terima', 'tolak'])],
            'tindakan_kasus' => ['nullable', Rule::in(['tanpa_kasus', 'gabung_kasus', 'buat_kasus'])],
            'kasus_id' => ['nullable', 'uuid', Rule::exists('cases', 'id')->where('wilayah_id', $profil['rwWilayah']?->id)],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        if (($validated['tindakan_kasus'] ?? null) === 'gabung_kasus' && ! empty($validated['kasus_id'])) {
            $kasusMilikRt = $this->kasusRtQuery($profil['rtWilayah']->id, $profil['rwWilayah']?->id, $user->id)
                ->where('id', $validated['kasus_id'])
                ->exists();
            abort_unless($kasusMilikRt, 403, 'Kasus tujuan tidak berada di wilayah RT Anda.');
        }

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
                    'jenis' => 'verifikasi_rt',
                    'laporan_id' => $report->id,
                    'kasus_id' => $kasusId,
                    'pemeriksa_id' => $user->id,
                    'keputusan' => 'diterima',
                    'catatan' => $catatan !== '' ? $catatan : 'Laporan diverifikasi oleh Admin RT.',
                ]);

                Notifikasi::create([
                    'penerima_id' => $report->pelapor_id,
                    'laporan_id' => $report->id,
                    'kasus_id' => $kasusId,
                    'judul' => 'Laporan Diverifikasi Admin RT',
                    'pesan' => "Laporan {$report->kode} ({$report->judul}) telah diverifikasi oleh Ketua RT {$profil['rtNomor']}.",
                ]);
            } else {
                $report->update([
                    'status_penerimaan' => 'ditolak',
                ]);

                Review::create([
                    'jenis' => 'verifikasi_rt',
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

        return redirect()->route('admin-rt.laporan.index')->with('success', $pesanSukses);
    }

    /**
     * Halaman 3: Kelola Kasus & Penugasan Petugas di wilayah RT.
     */
    public function kasus(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id;

        $activeStatus = (string) $request->query('status', 'semua');
        if (! in_array($activeStatus, ['semua', 'menunggu', 'diproses', 'menunggu_konfirmasi', 'selesai', 'dibuka_kembali'], true)) {
            $activeStatus = 'semua';
        }

        $activePrioritas = (string) $request->query('prioritas', 'semua');
        if (! in_array($activePrioritas, ['semua', 'mendesak', 'tinggi', 'sedang', 'rendah'], true)) {
            $activePrioritas = 'semua';
        }

        $search = trim((string) $request->query('q', ''));
        $baseQuery = $this->kasusRtQuery($rtId, $rwId, $user->id);

        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'menunggu' => (clone $baseQuery)->where('status', 'menunggu')->count(),
            'diproses' => (clone $baseQuery)->whereIn('status', ['diproses', 'dibuka_kembali'])->count(),
            'menunggu_konfirmasi' => (clone $baseQuery)->where('status', 'menunggu_konfirmasi')->count(),
            'selesai' => (clone $baseQuery)->where('status', 'selesai')->count(),
        ];

        $kasusList = (clone $baseQuery)
            ->with(['kategori', 'koordinator', 'reports', 'penugasans.petugas'])
            ->when($activeStatus !== 'semua', fn (Builder $q) => $q->where('status', $activeStatus))
            ->when($activePrioritas !== 'semua', fn (Builder $q) => $q->where('prioritas', $activePrioritas))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('judul', 'like', "%{$search}%")
                        ->orWhere('kode', 'like', "%{$search}%")
                        ->orWhere('deskripsi', 'like', "%{$search}%");
                });
            })
            ->latest('created_at')
            ->paginate($perPage = $this->resolvePerPage($request))
            ->withQueryString();

        $petugasList = User::where('peran', 'petugas')->where('aktif', true)->orderBy('nama')->get();
        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();

        $laporanSiapGabung = $rtId
            ? Report::where('wilayah_id', $rtId)
                ->whereNull('kasus_id')
                ->where('status_penerimaan', '!=', 'ditolak')
                ->with('kategori')
                ->latest('created_at')
                ->take(100)
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.kasus', array_merge($profil, [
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
     * Buat kasus baru dari wilayah RT dan opsional langsung gabungkan laporan / tugaskan petugas.
     */
    public function storeKasus(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rwWilayah = $profil['rwWilayah'];
        abort_unless($rwWilayah, 422, 'Wilayah RW induk belum terdaftar.');

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:4', 'max:200'],
            'deskripsi' => ['required', 'string', 'min:10', 'max:2000'],
            'kategori_id' => ['required', 'uuid', 'exists:kategoris,id'],
            'prioritas' => ['required', Rule::in(['rendah', 'sedang', 'tinggi', 'mendesak'])],
            'target_selesai' => ['nullable', 'date'],
            'laporan_ids' => ['nullable', 'array'],
            'laporan_ids.*' => ['uuid', Rule::exists('reports', 'id')->where('wilayah_id', $profil['rtWilayah']->id)],
            'petugas_id' => ['nullable', 'uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'petugas_ids' => ['nullable', 'array'],
            'petugas_ids.*' => ['uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'instruksi' => ['nullable', 'string', 'max:1000'],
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
                    ->where('wilayah_id', $profil['rtWilayah']->id)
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
                    'judul' => 'Penugasan Baru dari Admin RT',
                    'pesan' => "Anda ditugaskan menangani kasus {$kasus->kode}: {$kasus->judul}.",
                ]);
            }

            return $kasus;
        });

        return redirect()->route('admin-rt.kasus.index')->with('success', "Kasus {$kasus->kode} berhasil dibuat.");
    }

    /**
     * Perbarui status atau eskalasi RW pada kasus.
     */
    public function updateKasus(Request $request, Kasus $kasus): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        abort_unless($profil['rwWilayah'] && $kasus->wilayah_id === $profil['rwWilayah']->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['menunggu', 'diproses', 'menunggu_konfirmasi', 'selesai', 'dibuka_kembali'])],
            'prioritas' => ['required', Rule::in(['rendah', 'sedang', 'tinggi', 'mendesak'])],
            'perlu_verifikasi_rw' => ['nullable', 'boolean'],
        ]);

        $kasus->update([
            'status' => $validated['status'],
            'prioritas' => $validated['prioritas'],
            'perlu_verifikasi_rw' => $request->boolean('perlu_verifikasi_rw'),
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

        return redirect()->route('admin-rt.kasus.index')->with('success', "Status kasus {$kasus->kode} berhasil diperbarui.");
    }

    /**
     * Tugaskan petugas lapangan ke sebuah kasus.
     */
    public function tugaskanPetugas(Request $request, Kasus $kasus): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        abort_unless($profil['rwWilayah'] && $kasus->wilayah_id === $profil['rwWilayah']->id, 403);

        $validated = $request->validate([
            'petugas_id' => ['required_without:petugas_ids', 'nullable', 'uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'petugas_ids' => ['required_without:petugas_id', 'nullable', 'array', 'min:1'],
            'petugas_ids.*' => ['uuid', Rule::exists('users', 'id')->where('peran', 'petugas')->where('aktif', true)],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ], [
            'petugas_ids.required_without' => 'Pilih minimal satu petugas lapangan.',
        ]);

        $petugasIds = array_values(array_unique(array_filter(array_merge(
            $validated['petugas_ids'] ?? [],
            [$validated['petugas_id'] ?? null]
        ))));

        DB::transaction(function () use ($request, $validated, $petugasIds, $kasus, $user, $profil): void {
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
                    'judul' => 'Penugasan Baru dari RT '.$profil['rtNomor'],
                    'pesan' => "Anda ditugaskan pada kasus {$kasus->kode}: {$kasus->judul}.",
                ]);
            }

            if ($kasus->status === 'menunggu') {
                $kasus->update(['status' => 'diproses']);
            }
        });

        return redirect()->route('admin-rt.kasus.index')->with('success', "Petugas berhasil ditugaskan untuk kasus {$kasus->kode}.");
    }

    /**
     * Halaman 3b: Rekomendasi Pengelompokan Laporan Serupa, Titik Rawan & Pola Berulang.
     *
     * Menggunakan aturan transparan (tanpa black-box):
     * 1. Kategori masalah & RT sama, belum masuk kasus, dalam 30 hari terakhir.
     * 2. Normalisasi nama lokasi/blok yang sama -> Kelompok Serupa.
     * 3. Lokasi dengan >= 2 laporan dalam 60 hari -> Titik Rawan.
     * 4. Lokasi yang pernah punya kasus selesai lalu muncul laporan baru -> Pola Berulang.
     */
    public function rekomendasi(): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        $kelompokSerupa = collect();
        $titikRawan = collect();
        $polaBerulangCount = 0;

        if ($rtId) {
            $batas30Hari = Carbon::now()->subDays(30);
            $batas60Hari = Carbon::now()->subDays(60);

            // 1. Ambil laporan belum masuk kasus (30 hari terakhir) untuk deteksi kelompok serupa
            $kandidatLaporan = Report::where('wilayah_id', $rtId)
                ->whereNull('kasus_id')
                ->where('status_penerimaan', '!=', 'ditolak')
                ->where('created_at', '>=', $batas30Hari)
                ->with(['kategori', 'pelapor'])
                ->latest('created_at')
                ->get();

            $normalizeLokasi = static function (Report $lap): string {
                $raw = strtolower(trim($lap->blok ?: $lap->lokasi_detail));
                $clean = preg_replace('/\bno\.?\s*\d+/i', '', $raw) ?? $raw;
                $clean = preg_replace('/[^a-z0-9\s]/', ' ', $clean) ?? $clean;

                return trim(preg_replace('/\s+/', ' ', $clean) ?? $clean);
            };

            $kelompokSerupa = $kandidatLaporan
                ->groupBy(fn (Report $lap): string => $lap->kategori_id.'|'.$normalizeLokasi($lap))
                ->filter(fn ($group): bool => $group->count() >= 2)
                ->map(function ($group): array {
                    /** @var Report $first */
                    $first = $group->first();

                    return [
                        'key' => md5($first->kategori_id.'|'.$first->lokasi_detail),
                        'kategori' => $first->kategori,
                        'lokasi_label' => $first->blok ?: $first->lokasi_detail,
                        'reports' => $group->values(),
                    ];
                })
                ->values();

            // 2. Titik Rawan (2+ laporan di lokasi sama dalam 60 hari)
            $laporan60Hari = Report::where('wilayah_id', $rtId)
                ->where('status_penerimaan', '!=', 'ditolak')
                ->where('created_at', '>=', $batas60Hari)
                ->with('kategori')
                ->get();

            $titikRawan = $laporan60Hari
                ->groupBy($normalizeLokasi)
                ->filter(fn ($group, $key): bool => $key !== '' && $group->count() >= 2)
                ->map(fn ($group): array => [
                    'lokasi' => $group->first()->blok ?: $group->first()->lokasi_detail,
                    'jumlah' => $group->count(),
                    'kategori' => $group->first()->kategori?->nama ?? 'Umum',
                ])
                ->values();

            // 3. Pola Berulang (lokasi pernah punya kasus selesai, lalu muncul laporan baru)
            $lokasiSelesai = Report::where('wilayah_id', $rtId)
                ->whereHas('kasus', fn (Builder $q) => $q->where('status', 'selesai'))
                ->get()
                ->map($normalizeLokasi)
                ->filter()
                ->unique()
                ->all();

            if (! empty($lokasiSelesai)) {
                $polaBerulangCount = $kandidatLaporan
                    ->filter(fn (Report $lap): bool => in_array($normalizeLokasi($lap), $lokasiSelesai, true))
                    ->count();
            }
        }

        $stats = [
            'kelompok_serupa' => $kelompokSerupa->count(),
            'laporan_terkait' => $kelompokSerupa->sum(fn (array $g): int => $g['reports']->count()),
            'titik_rawan' => $titikRawan->count(),
            'pola_berulang' => $polaBerulangCount,
        ];

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.rekomendasi', array_merge($profil, [
            'stats' => $stats,
            'kelompokSerupa' => $kelompokSerupa,
            'titikRawan' => $titikRawan,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Gabungkan satu kelompok laporan serupa menjadi satu Kasus baru.
     */
    public function gabungRekomendasi(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rwWilayah = $profil['rwWilayah'];
        abort_unless($rwWilayah && $profil['rtWilayah'], 422, 'Wilayah RT/RW belum terdaftar.');

        $validated = $request->validate([
            'laporan_ids' => ['required', 'array', 'min:2'],
            'laporan_ids.*' => ['uuid', 'exists:reports,id'],
            'judul' => ['required', 'string', 'min:4', 'max:200'],
        ]);

        $kasus = DB::transaction(function () use ($validated, $user, $rwWilayah, $profil): Kasus {
            $reports = Report::whereIn('id', $validated['laporan_ids'])
                ->where('wilayah_id', $profil['rtWilayah']->id)
                ->get();

            /** @var Report $first */
            $first = $reports->firstOrFail();

            $kasus = Kasus::create([
                'kode' => 'KAS-'.now()->format('Ym').'-'.strtoupper(Str::random(4)),
                'wilayah_id' => $rwWilayah->id,
                'kategori_id' => $first->kategori_id,
                'koordinator_id' => $user->id,
                'judul' => trim($validated['judul']),
                'deskripsi' => 'Kasus gabungan dari '.$reports->count().' laporan warga serupa di '.$first->lokasi_detail.'.',
                'prioritas' => $first->urgensi,
                'status' => 'menunggu',
                'perlu_verifikasi_rw' => false,
            ]);

            Report::whereIn('id', $reports->pluck('id'))->update([
                'kasus_id' => $kasus->id,
                'status_penerimaan' => 'diverifikasi',
            ]);

            return $kasus;
        });

        return redirect()
            ->route('admin-rt.kasus.index')
            ->with('success', "Laporan serupa berhasil digabungkan menjadi kasus {$kasus->kode}.");
    }

    /**
     * Halaman 4: Peta Lingkungan RT (Lokasi Laporan & Analisis Titik Rawan 60 Hari).
     */
    public function peta(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        $mode = (string) $request->query('mode', 'lokasi');
        if (! in_array($mode, ['lokasi', 'titik_rawan'], true)) {
            $mode = 'lokasi';
        }

        $activeKategori = (string) $request->query('kategori', 'semua');
        $activeStatus = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 10;
        }
        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();

        $reports = $rtId
            ? Report::where('wilayah_id', $rtId)
                ->where('status_penerimaan', '!=', 'ditolak')
                ->when($mode === 'titik_rawan', fn (Builder $q) => $q->where('created_at', '>=', Carbon::now()->subDays(60)))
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
                ->take(150)
                ->get()
            : collect();

        $petaData = Report::buildPetaData($reports, $kategoris, $user, $profil['rtNomor']);

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.peta', array_merge($profil, [
            'mode' => $mode,
            'kategoris' => $kategoris,
            'activeKategori' => $activeKategori,
            'activeStatus' => $activeStatus,
            'search' => $search,
            'mapMarkers' => $petaData['mapMarkers'],
            'reportDetailMap' => $petaData['reportDetailMap'],
            'mapCenter' => $petaData['mapCenter'],
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Halaman 4b: Analitik Lingkungan RT (Statistik, Tren 4 Periode, Sebaran Kategori & Ekspor CSV).
     */
    public function analitik(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        $periode = (string) $request->query('periode', '30');
        if (! in_array($periode, ['7', '30', '90', 'semua'], true)) {
            $periode = '30';
        }

        $periodLabels = [
            '7' => '7 hari terakhir',
            '30' => '30 hari terakhir',
            '90' => '90 hari terakhir',
            'semua' => 'Semua waktu',
        ];
        $periodLabel = $periodLabels[$periode];
        $batasTanggal = $periode === 'semua' ? null : Carbon::now()->subDays((int) $periode);

        $baseQuery = Report::query()
            ->when($rtId, fn (Builder $q) => $q->where('wilayah_id', $rtId), fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->when($batasTanggal, fn (Builder $q) => $q->where('created_at', '>=', $batasTanggal));

        $diterima = (clone $baseQuery)->count();
        $selesai = (clone $baseQuery)->filterStatus('selesai')->count();
        $belumSelesai = max($diterima - $selesai, 0);
        $tingkatPenyelesaian = $diterima > 0 ? (int) round(($selesai / $diterima) * 100) : 0;

        $stats = [
            'diterima' => $diterima,
            'selesai' => $selesai,
            'belum_selesai' => $belumSelesai,
            'tingkat_penyelesaian' => $tingkatPenyelesaian,
        ];

        // Tren Laporan Masuk dibagi menjadi 4 interval waktu yang rata
        $daysSpan = $periode === 'semua' ? 30 : (int) $periode;
        $stepDays = max((int) ceil($daysSpan / 4), 1);
        $tren = [];
        for ($i = 3; $i >= 0; $i--) {
            $end = Carbon::now()->subDays($i * $stepDays)->endOfDay();
            $start = Carbon::now()->subDays(($i + 1) * $stepDays - 1)->startOfDay();
            $jumlah = $rtId
                ? Report::where('wilayah_id', $rtId)
                    ->whereBetween('created_at', [$start, $end])
                    ->count()
                : 0;

            $tren[] = [
                'label' => $start->locale('id')->isoFormat('D MMM').' - '.$end->locale('id')->isoFormat('D MMM'),
                'jumlah' => $jumlah,
            ];
        }
        $maxTren = max(collect($tren)->max('jumlah') ?? 0, 1);

        // Sebaran Kategori
        $sebaranKategori = Kategori::where('aktif', true)
            ->orderBy('nama')
            ->get()
            ->map(function (Kategori $kat) use ($baseQuery, $diterima): array {
                $jumlah = (clone $baseQuery)->where('kategori_id', $kat->id)->count();

                return [
                    'nama' => $kat->nama,
                    'warna' => $kat->warna_peta ?? '#2D6A4F',
                    'jumlah' => $jumlah,
                    'persen' => $diterima > 0 ? (int) round(($jumlah / $diterima) * 100) : 0,
                ];
            });

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.analitik', array_merge($profil, [
            'periode' => $periode,
            'periodLabel' => $periodLabel,
            'stats' => $stats,
            'tren' => $tren,
            'maxTren' => $maxTren,
            'sebaranKategori' => $sebaranKategori,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Ekspor data analitik laporan RT ke file CSV.
     */
    public function exportAnalitikCsv(Request $request): StreamedResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        $periode = (string) $request->query('periode', '30');
        $batasTanggal = in_array($periode, ['7', '30', '90'], true)
            ? Carbon::now()->subDays((int) $periode)
            : null;

        $reports = $rtId
            ? Report::where('wilayah_id', $rtId)
                ->when($batasTanggal, fn (Builder $q) => $q->where('created_at', '>=', $batasTanggal))
                ->with(['kategori', 'pelapor', 'kasus'])
                ->latest('created_at')
                ->get()
            : collect();

        $filename = 'analitik-rt-'.$profil['rtNomor'].'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($reports): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, ['Kode', 'Judul', 'Kategori', 'Lokasi', 'Pelapor', 'Urgensi', 'Status', 'Tanggal Masuk']);
            foreach ($reports as $lap) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($lap->kode),
                    $this->sanitizeCsvCell($lap->judul),
                    $this->sanitizeCsvCell($lap->kategori?->nama ?? 'Umum'),
                    $this->sanitizeCsvCell($lap->lokasi_detail),
                    $this->sanitizeCsvCell($lap->pelapor?->nama ?? 'Warga'),
                    $this->sanitizeCsvCell(ucfirst($lap->urgensi)),
                    $this->sanitizeCsvCell($lap->status_label),
                    $lap->created_at?->format('Y-m-d H:i:s') ?? '',
                ]);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Halaman 5: Pengumuman RT & RW.
     */
    public function pengumuman(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id;
        $wilayahIds = array_values(array_filter([$rtId, $rwId]));

        $activeJenis = (string) $request->query('jenis', 'semua');
        if (! in_array($activeJenis, ['semua', 'darurat', 'informasi', 'kegiatan', 'imbauan'], true)) {
            $activeJenis = 'semua';
        }
        $search = trim((string) $request->query('q', ''));

        $baseQuery = Pengumuman::query()->when(! empty($wilayahIds), fn (Builder $q) => $q->whereIn('wilayah_id', $wilayahIds));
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

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.pengumuman', array_merge($profil, [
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
     * Terbitkan pengumuman resmi tingkat RT.
     */
    public function storePengumuman(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtWilayah = $profil['rtWilayah'];
        abort_unless($rtWilayah, 422, 'Wilayah RT belum terdaftar.');

        $validated = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:200'],
            'jenis' => ['required', Rule::in(['darurat', 'informasi', 'kegiatan', 'imbauan'])],
            'isi' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        DB::transaction(function () use ($validated, $user, $rtWilayah): void {
            $pengumuman = Pengumuman::create([
                'pembuat_id' => $user->id,
                'wilayah_id' => $rtWilayah->id,
                'judul' => trim($validated['judul']),
                'isi' => trim($validated['isi']),
                'jenis' => $validated['jenis'],
                'status' => 'diterbitkan',
                'terbit_at' => now(),
            ]);

            $targetUserIds = User::where('aktif', true)
                ->where('notifikasi_aktif', true)
                ->where('wilayah_id', $rtWilayah->id)
                ->where('id', '!=', $user->id)
                ->pluck('id');

            foreach ($targetUserIds as $penerimaId) {
                Notifikasi::create([
                    'penerima_id' => $penerimaId,
                    'pengumuman_id' => $pengumuman->id,
                    'judul' => 'Pengumuman Baru RT '.$rtWilayah->nomor,
                    'pesan' => $pengumuman->judul,
                ]);
            }
        });

        return redirect()->route('admin-rt.pengumuman.index')->with('success', 'Pengumuman resmi RT berhasil diterbitkan.');
    }

    /**
     * Perbarui pengumuman milik RT ini.
     */
    public function updatePengumuman(Request $request, Pengumuman $pengumuman): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        abort_unless($profil['rtWilayah'] && $pengumuman->wilayah_id === $profil['rtWilayah']->id, 403);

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

        return redirect()->route('admin-rt.pengumuman.index')->with('success', 'Pengumuman RT berhasil diperbarui.');
    }

    /**
     * Hapus pengumuman milik RT ini.
     */
    public function destroyPengumuman(Pengumuman $pengumuman): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        abort_unless($profil['rtWilayah'] && $pengumuman->wilayah_id === $profil['rtWilayah']->id, 403);

        $pengumuman->delete();

        return redirect()->route('admin-rt.pengumuman.index')->with('success', 'Pengumuman berhasil dihapus.');
    }

    /**
     * Halaman Kelola Akun Warga di RT.
     */
    public function warga(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        $activeStatus = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));
        $perPage = (int) $request->query('per_page', 10);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 10;
        }

        $baseQuery = User::where('peran', 'warga')
            ->when($rtId, fn (Builder $q) => $q->where('wilayah_id', $rtId));

        $tabCounts = [
            'semua' => (clone $baseQuery)->count(),
            'aktif' => (clone $baseQuery)->where('aktif', true)->count(),
            'nonaktif' => (clone $baseQuery)->where('aktif', false)->count(),
        ];

        $wargaList = (clone $baseQuery)
            ->when($activeStatus === 'aktif', fn (Builder $q) => $q->where('aktif', true))
            ->when($activeStatus === 'nonaktif', fn (Builder $q) => $q->where('aktif', false))
            ->when($search !== '', function (Builder $q) use ($search): void {
                $q->where(function (Builder $inner) use ($search): void {
                    $inner->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('telepon', 'like', "%{$search}%");
                });
            })
            ->orderBy('nama')
            ->paginate($perPage)
            ->withQueryString();

        return view('dashboard.admin-rt.warga', array_merge($profil, [
            'wargaList' => $wargaList,
            'tabCounts' => $tabCounts,
            'activeStatus' => $activeStatus,
            'perPage' => $perPage,
            'search' => $search,
        ]));
    }

    /**
     * Simpan akun warga baru oleh Admin RT.
     */
    public function storeWarga(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        abort_unless($rtId, 422, 'Wilayah RT belum terhubung.');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        User::create([
            'wilayah_id' => $rtId,
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'password' => Hash::make($validated['password']),
            'peran' => 'warga',
            'aktif' => true,
            'notifikasi_aktif' => true,
        ]);

        return redirect()->route('admin-rt.warga.index')->with('success', 'Akun warga berhasil ditambahkan.');
    }

    /**
     * Perbarui data akun warga oleh Admin RT.
     */
    public function updateWarga(Request $request, User $warga): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        abort_unless($warga->peran === 'warga' && $warga->wilayah_id === $rtId, 403);

        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($warga->id)],
            'telepon' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        $updates = [
            'nama' => $validated['nama'],
            'email' => $validated['email'],
            'telepon' => $validated['telepon'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $updates['password'] = Hash::make($validated['password']);
        }

        $warga->update($updates);

        return redirect()->route('admin-rt.warga.index')->with('success', 'Data warga berhasil diperbarui.');
    }

    /**
     * Aktifkan atau nonaktifkan akun warga di RT.
     */
    public function toggleWarga(User $warga): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        abort_unless($warga->peran === 'warga' && $warga->wilayah_id === $rtId, 403);

        $warga->update(['aktif' => ! $warga->aktif]);

        return redirect()->route('admin-rt.warga.index')->with(
            'success',
            $warga->aktif ? 'Akun warga diaktifkan kembali.' : 'Akun warga dinonaktifkan.'
        );
    }

    /**
     * Angkat warga RT menjadi petugas lapangan tingkat RW.
     */
    public function promoteWargaToPetugas(User $warga): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rtWilayah']?->parent_id ?? $rtId;

        abort_unless($warga->peran === 'warga' && $warga->wilayah_id === $rtId, 403);

        $warga->update([
            'peran' => 'petugas',
            'wilayah_id' => $rwId,
            'aktif' => true,
        ]);

        return redirect()->route('admin-rt.warga.index')->with(
            'success',
            "{$warga->nama} berhasil dijadikan petugas lapangan dan siap ditugaskan."
        );
    }

    /**
     * Halaman Kelola Petugas untuk Admin RT.
     */
    public function petugas(Request $request): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id;
        $allowedWilayah = array_values(array_filter([$rtId, $rwId]));

        $activeStatus = (string) $request->query('status', 'semua');
        $search = trim((string) $request->query('q', ''));
        $perPage = $this->resolvePerPage($request);

        $baseQuery = User::where('peran', 'petugas')
            ->when(! empty($allowedWilayah), fn (Builder $q) => $q->whereIn('wilayah_id', $allowedWilayah));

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

        $wargaKandidat = $rtId
            ? User::where('peran', 'warga')
                ->where('aktif', true)
                ->where('wilayah_id', $rtId)
                ->with('wilayah')
                ->orderBy('nama')
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.petugas', array_merge($profil, [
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
     * Tambah akun petugas lapangan baru oleh Admin RT.
     */
    public function storePetugas(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id ?? $rtId;
        abort_unless($rwId, 422, 'Wilayah RT belum terhubung.');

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

        return redirect()->route('admin-rt.petugas.index')->with('success', 'Akun petugas berhasil ditambahkan.');
    }

    /**
     * Angkat warga aktif di RT menjadi petugas lapangan dari halaman Kelola Petugas.
     */
    public function promoteWargaFromPetugasPage(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id ?? $rtId;
        abort_unless($rtId && $rwId, 422, 'Wilayah RT belum terhubung.');

        $validated = $request->validate([
            'warga_id' => ['required', 'uuid'],
        ]);

        $warga = User::where('id', $validated['warga_id'])
            ->where('peran', 'warga')
            ->where('wilayah_id', $rtId)
            ->firstOrFail();

        $warga->update([
            'peran' => 'petugas',
            'wilayah_id' => $rwId,
            'aktif' => true,
        ]);

        return redirect()->route('admin-rt.petugas.index')->with('success', "{$warga->nama} berhasil dijadikan petugas lapangan.");
    }

    /**
     * Aktifkan atau nonaktifkan akun petugas oleh Admin RT.
     */
    public function togglePetugas(User $petugas): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;
        $rwId = $profil['rwWilayah']?->id;
        $allowedWilayah = array_values(array_filter([$rtId, $rwId]));

        abort_unless($petugas->peran === 'petugas' && in_array($petugas->wilayah_id, $allowedWilayah, true), 403);

        $petugas->update(['aktif' => ! $petugas->aktif]);

        return redirect()->route('admin-rt.petugas.index')->with(
            'success',
            $petugas->aktif ? 'Akun petugas diaktifkan kembali.' : 'Akun petugas dinonaktifkan.'
        );
    }

    /**
     * Halaman 6: Pengaturan Profil & Kata Sandi Admin RT.
     */
    public function profil(): View
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtId = $profil['rtWilayah']?->id;

        $totalLaporanWilayah = $rtId ? Report::where('wilayah_id', $rtId)->count() : 0;
        $kasusSelesai = $this->kasusRtQuery($rtId, $profil['rwWilayah']?->id, $user->id)
            ->where('status', 'selesai')
            ->count();
        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.profil', array_merge($profil, [
            'totalLaporanWilayah' => $totalLaporanWilayah,
            'kasusSelesai' => $kasusSelesai,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Perbarui profil Admin RT.
     */
    public function updateProfil(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();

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

        return redirect()->route('admin-rt.profil.index')->with('success', 'Profil Admin RT berhasil diperbarui.');
    }

    /**
     * Perbarui preferensi notifikasi Admin RT secara langsung.
     */
    public function updateNotifikasi(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();

        $aktif = $request->boolean('notifikasi_aktif');
        $user->update(['notifikasi_aktif' => $aktif]);

        $pesan = $aktif
            ? 'Notifikasi header berhasil diaktifkan.'
            : 'Notifikasi header berhasil dinonaktifkan.';

        return redirect()->route('admin-rt.profil.index')->with('success', $pesan);
    }

    /**
     * Perbarui kata sandi Admin RT.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();

        $validated = $request->validateWithBag(
            'passwordUpdate',
            ProfileController::strongPasswordRules(),
            ProfileController::strongPasswordMessages()
        );

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin-rt.profil.index')->with('success', 'Kata sandi akun berhasil diperbarui.');
    }

    /**
     * Unduh template Excel (.xls) yang sudah rapi & terformat untuk import akun warga massal.
     */
    public function downloadTemplateWarga(): StreamedResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtNomor = $profil['rtNomor'];
        $filename = 'template-import-warga-rt-'.$rtNomor.'.xls';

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
    <Worksheet ss:Name="Data Warga RT {$rtNomor}">
        <Table>
            <Column ss:Width="170"/>
            <Column ss:Width="200"/>
            <Column ss:Width="130"/>
            <Column ss:Width="220"/>
            <Column ss:Width="110"/>
            <Row ss:Height="26">
                <Cell ss:StyleID="Header"><Data ss:Type="String">nama</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">email</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">telepon</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">alamat</Data></Cell>
                <Cell ss:StyleID="Header"><Data ss:Type="String">password</Data></Cell>
            </Row>
            <Row ss:Height="22">
                <Cell ss:StyleID="Cell"><Data ss:Type="String">Budi Santoso</Data></Cell>
                <Cell ss:StyleID="Cell"><Data ss:Type="String">budi.rt{$rtNomor}@tuntas.id</Data></Cell>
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
     * Import akun warga secara massal dari file CSV/Excel.
     */
    public function importWarga(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRt();
        $profil = $this->resolveProfilRt($user);
        $rtWilayah = $profil['rtWilayah'];
        abort_unless($rtWilayah, 422, 'Wilayah RT belum terdaftar.');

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
            return redirect()->route('admin-rt.warga.index')->withErrors([
                'file' => 'Format file harus berupa .csv, .xls, atau .xlsx.',
            ]);
        }

        $path = $uploadedFile->getRealPath();
        if (! $path) {
            return redirect()->route('admin-rt.warga.index')->withErrors(['file' => 'Gagal membaca file yang diunggah.']);
        }

        $rows = $this->parseWargaSpreadsheet($path, $ext);
        if (count($rows) < 2) {
            return redirect()->route('admin-rt.warga.index')->withErrors(['file' => 'File kosong atau tidak memiliki baris data.']);
        }

        // 1. Baca & validasi baris header agar tahan terhadap kolom tertukar
        $headerRow = array_shift($rows);
        $columnMap = [];
        foreach ($headerRow as $idx => $colName) {
            $normalized = strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $colName)));
            if ($normalized !== '') {
                $columnMap[$normalized] = $idx;
            }
        }

        if (! isset($columnMap['nama'], $columnMap['email'])) {
            return redirect()->route('admin-rt.warga.index')->withErrors([
                'file' => "Format kolom tidak sesuai. Pastikan baris pertama memiliki kolom 'nama' dan 'email'.",
            ]);
        }

        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($rows, $columnMap, $rtWilayah, &$imported, &$skipped): void {
            foreach ($rows as $row) {
                $nama = trim((string) ($row[$columnMap['nama']] ?? ''));
                $email = strtolower(trim((string) ($row[$columnMap['email']] ?? '')));
                $telepon = isset($columnMap['telepon']) ? trim((string) ($row[$columnMap['telepon']] ?? ''), " \t\n\r\0\x0B=\"'") : '';
                $alamat = isset($columnMap['alamat']) ? trim((string) ($row[$columnMap['alamat']] ?? '')) : '';
                $password = isset($columnMap['password']) ? trim((string) ($row[$columnMap['password']] ?? '')) : '';

                if ($nama === '' || $email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $skipped++;

                    continue;
                }

                if (User::where('email', $email)->exists()) {
                    $skipped++;

                    continue;
                }

                User::create([
                    'wilayah_id' => $rtWilayah->id,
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
            $message .= " ({$skipped} baris dilewati karena email duplikat/tidak valid).";
        }

        return redirect()->route('admin-rt.warga.index')->with('success', $message);
    }

    /**
     * Ekstrak baris data dari file .csv, .xls (SpreadsheetML), atau .xlsx secara native.
     *
     * @return list<list<string>>
     */
    protected function parseWargaSpreadsheet(string $path, string $ext): array
    {
        if ($ext === 'xlsx' && class_exists(\ZipArchive::class)) {
            $zip = new \ZipArchive;
            if ($zip->open($path) === true) {
                $maxUncompressedBytes = 10 * 1024 * 1024;
                $ssStat = $zip->statName('xl/sharedStrings.xml');
                $sheetStat = $zip->statName('xl/worksheets/sheet1.xml');
                if (($ssStat && ($ssStat['size'] ?? 0) > $maxUncompressedBytes)
                    || ($sheetStat && ($sheetStat['size'] ?? 0) > $maxUncompressedBytes)) {
                    $zip->close();

                    return [];
                }

                $sharedStrings = [];
                $ssXml = $zip->getFromName('xl/sharedStrings.xml');
                if ($ssXml !== false && ($ss = @simplexml_load_string($ssXml)) !== false) {
                    foreach ($ss->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $r) {
                                $text .= (string) $r->t;
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }

                $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
                $zip->close();

                if ($sheetXml !== false && ($sheet = @simplexml_load_string($sheetXml)) !== false) {
                    $rows = [];
                    foreach ($sheet->sheetData->row as $rowNode) {
                        $rowValues = [];
                        foreach ($rowNode->c as $cell) {
                            $ref = (string) $cell['r'];
                            $colLetters = preg_replace('/\d+/', '', $ref) ?: 'A';
                            $colIdx = 0;
                            for ($i = 0; $i < strlen($colLetters); $i++) {
                                $colIdx = $colIdx * 26 + (ord(strtoupper($colLetters[$i])) - 64);
                            }
                            $colIdx = max($colIdx - 1, 0);

                            $type = (string) $cell['t'];
                            $val = '';
                            if ($type === 's') {
                                $val = $sharedStrings[(int) $cell->v] ?? '';
                            } elseif ($type === 'inlineStr') {
                                $val = (string) $cell->is->t;
                            } else {
                                $val = (string) $cell->v;
                            }
                            $rowValues[$colIdx] = $val;
                        }
                        if (! empty($rowValues)) {
                            ksort($rowValues);
                            $maxKey = (int) array_key_last($rowValues);
                            $normalizedRow = [];
                            for ($i = 0; $i <= $maxKey; $i++) {
                                $normalizedRow[] = $rowValues[$i] ?? '';
                            }
                            $rows[] = $normalizedRow;
                        }
                    }

                    return $rows;
                }
            }
        }

        if ($ext === 'xls') {
            $content = file_get_contents($path);
            if ($content !== false && ($xml = @simplexml_load_string($content)) !== false) {
                $rows = [];
                foreach ($xml->Worksheet->Table->Row ?? [] as $rowNode) {
                    $rowValues = [];
                    foreach ($rowNode->Cell as $cell) {
                        $rowValues[] = (string) $cell->Data;
                    }
                    if (! empty($rowValues)) {
                        $rows[] = $rowValues;
                    }
                }

                return $rows;
            }
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            return [];
        }
        $firstLine = fgets($handle) ?: '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map(fn ($v): string => (string) $v, $row);
        }
        fclose($handle);

        return $rows;
    }
}
