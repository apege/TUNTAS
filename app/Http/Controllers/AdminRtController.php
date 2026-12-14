<?php

namespace App\Http\Controllers;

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
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminRtController extends Controller
{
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
        if (! $rtWilayah || $rtWilayah->tingkat !== 'rt') {
            $rtWilayah = Wilayah::where('tingkat', 'rt')->first();
        }

        $rwWilayah = $rtWilayah?->parent ?? Wilayah::where('tingkat', 'rw')->first();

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
        $list = Notifikasi::where('penerima_id', $user->id)
            ->with(['laporan', 'kasus', 'pengumuman'])
            ->latest('created_at')
            ->take($limit)
            ->get();

        $unreadCount = $user->notifikasi_aktif
            ? Notifikasi::where('penerima_id', $user->id)
                ->whereNull('dibaca_at')
                ->count()
            : 0;

        return [
            'list' => $list,
            'unread_count' => $unreadCount,
        ];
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

        $laporans = $query->paginate(10)->withQueryString();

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
            'kasus_id' => ['nullable', 'uuid', 'exists:cases,id'],
            'catatan' => ['nullable', 'string', 'max:500'],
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
            ->paginate(8)
            ->withQueryString();

        $petugasList = User::where('peran', 'petugas')->where('aktif', true)->orderBy('nama')->get();
        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();

        $laporanSiapGabung = $rtId
            ? Report::where('wilayah_id', $rtId)
                ->whereNull('kasus_id')
                ->where('status_penerimaan', '!=', 'ditolak')
                ->latest('created_at')
                ->take(20)
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.kasus', array_merge($profil, [
            'kasusList' => $kasusList,
            'tabCounts' => $tabCounts,
            'activeStatus' => $activeStatus,
            'activePrioritas' => $activePrioritas,
            'search' => $search,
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
            'laporan_ids.*' => ['uuid', 'exists:reports,id'],
            'petugas_id' => ['nullable', 'uuid', 'exists:users,id'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ]);

        $kasus = DB::transaction(function () use ($validated, $user, $rwWilayah): Kasus {
            $hasPetugas = ! empty($validated['petugas_id']);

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
                Report::whereIn('id', $validated['laporan_ids'])->update([
                    'kasus_id' => $kasus->id,
                    'status_penerimaan' => 'diverifikasi',
                ]);
            }

            if ($hasPetugas) {
                Penugasan::create([
                    'kasus_id' => $kasus->id,
                    'petugas_id' => $validated['petugas_id'],
                    'pemberi_tugas_id' => $user->id,
                    'status' => 'ditugaskan',
                    'instruksi' => trim((string) ($validated['instruksi'] ?? '')) ?: 'Mohon segera ditindaklanjuti di lapangan.',
                    'ditugaskan_at' => now(),
                ]);

                Notifikasi::create([
                    'penerima_id' => $validated['petugas_id'],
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
            'petugas_id' => ['required', 'uuid', 'exists:users,id'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($validated, $kasus, $user, $profil): void {
            Penugasan::create([
                'kasus_id' => $kasus->id,
                'petugas_id' => $validated['petugas_id'],
                'pemberi_tugas_id' => $user->id,
                'status' => 'ditugaskan',
                'instruksi' => trim((string) ($validated['instruksi'] ?? '')) ?: 'Mohon segera ditindaklanjuti di lapangan.',
                'ditugaskan_at' => now(),
            ]);

            if ($kasus->status === 'menunggu') {
                $kasus->update(['status' => 'diproses']);
            }

            Notifikasi::create([
                'penerima_id' => $validated['petugas_id'],
                'kasus_id' => $kasus->id,
                'judul' => 'Penugasan Baru dari RT '.$profil['rtNomor'],
                'pesan' => "Anda ditugaskan pada kasus {$kasus->kode}: {$kasus->judul}.",
            ]);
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
        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();

        $reports = $rtId
            ? Report::where('wilayah_id', $rtId)
                ->where('status_penerimaan', '!=', 'ditolak')
                ->when($mode === 'titik_rawan', fn (Builder $q) => $q->where('created_at', '>=', Carbon::now()->subDays(60)))
                ->when($activeKategori !== 'semua' && Str::isUuid($activeKategori), fn (Builder $q) => $q->where('kategori_id', $activeKategori))
                ->when($activeStatus !== 'semua', fn (Builder $q) => $q->filterStatus($activeStatus))
                ->when($search !== '', function (Builder $q) use ($search): void {
                    $q->where(function (Builder $inner) use ($search): void {
                        $inner->where('judul', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%")
                            ->orWhere('lokasi_detail', 'like', "%{$search}%")
                            ->orWhere('blok', 'like', "%{$search}%");
                    });
                })
                ->with(['kategori', 'kasus', 'pelapor'])
                ->latest('created_at')
                ->take(40)
                ->get()
            : collect();

        $mapMarkers = $reports->map(function (Report $lap): array {
            $hasExactGps = $lap->latitude !== null && $lap->longitude !== null;
            $lat = $hasExactGps ? (float) $lap->latitude : self::DEFAULT_CENTER_LAT;
            $lng = $hasExactGps ? (float) $lap->longitude : self::DEFAULT_CENTER_LNG;

            return [
                'id' => $lap->id,
                'kode' => $lap->kode,
                'judul' => $lap->judul,
                'uraian' => $lap->uraian,
                'lokasi' => $lap->lokasi_detail,
                'blok' => $lap->blok,
                'pelapor' => $lap->pelapor?->nama ?? 'Warga',
                'kategori_id' => $lap->kategori_id,
                'kategori' => $lap->kategori?->nama ?? 'Umum',
                'warna' => $lap->kategori?->warna_peta ?? '#2D6A4F',
                'status' => $lap->status_label,
                'status_badge' => $lap->status_badge,
                'urgensi' => ucfirst($lap->urgensi),
                'dampak' => ucfirst($lap->dampak),
                'is_priority' => in_array($lap->urgensi, ['tinggi', 'mendesak'], true),
                'waktu' => $lap->created_at?->locale('id')->diffForHumans() ?? '',
                'tanggal' => $lap->created_at?->locale('id')->isoFormat('dddd, D MMMM Y HH:mm') ?? '',
                'lat' => $lat,
                'lng' => $lng,
                'has_exact_gps' => $hasExactGps,
            ];
        })->values()->all();

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.peta', array_merge($profil, [
            'mode' => $mode,
            'kategoris' => $kategoris,
            'activeKategori' => $activeKategori,
            'activeStatus' => $activeStatus,
            'search' => $search,
            'mapMarkers' => $mapMarkers,
            'defaultLat' => self::DEFAULT_CENTER_LAT,
            'defaultLng' => self::DEFAULT_CENTER_LNG,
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
                    $lap->kode,
                    $lap->judul,
                    $lap->kategori?->nama ?? 'Umum',
                    $lap->lokasi_detail,
                    $lap->pelapor?->nama ?? 'Warga',
                    ucfirst($lap->urgensi),
                    $lap->status_label,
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
            ->paginate(8)
            ->withQueryString();

        $notifikasiData = $this->getNotifikasiRt($user);

        return view('dashboard.admin-rt.pengumuman', array_merge($profil, [
            'pengumumans' => $pengumumans,
            'tabCounts' => $tabCounts,
            'activeJenis' => $activeJenis,
            'search' => $search,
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
            'notifikasi_aktif' => $request->boolean('notifikasi_aktif'),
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

        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin-rt.profil.index')->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}
