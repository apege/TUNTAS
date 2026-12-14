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

class AdminRwController extends Controller
{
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
        if (! $rwWilayah || $rwWilayah->tingkat !== 'rw') {
            $rwWilayah = Wilayah::where('tingkat', 'rw')->first();
        }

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
        $list = Notifikasi::where('penerima_id', $user->id)
            ->with(['laporan', 'kasus', 'pengumuman'])
            ->latest('created_at')
            ->take($limit)
            ->get();

        $unreadCount = Notifikasi::where('penerima_id', $user->id)
            ->whereNull('dibaca_at')
            ->count();

        return [
            'list' => $list,
            'unread_count' => $unreadCount,
        ];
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
            ->paginate(10)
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
            'kasus_id' => ['nullable', 'uuid', 'exists:cases,id'],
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
            ->paginate(8)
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
                ->with('wilayah')
                ->latest('created_at')
                ->take(20)
                ->get()
            : collect();

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.kasus', array_merge($profil, [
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
            'laporan_ids.*' => ['uuid', 'exists:reports,id'],
            'petugas_id' => ['nullable', 'uuid', 'exists:users,id'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ], [
            'judul.required' => 'Judul kasus wajib diisi.',
            'deskripsi.required' => 'Deskripsi penanganan kasus wajib diisi.',
            'kategori_id.required' => 'Kategori masalah wajib dipilih.',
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
            'petugas_id' => ['required', 'uuid', 'exists:users,id'],
            'instruksi' => ['nullable', 'string', 'max:1000'],
        ], [
            'petugas_id.required' => 'Pilih petugas lapangan terlebih dahulu.',
        ]);

        DB::transaction(function () use ($validated, $kasus, $user): void {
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
                'judul' => 'Penugasan Baru dari Admin RW',
                'pesan' => "Anda ditugaskan pada kasus {$kasus->kode}: {$kasus->judul}.",
            ]);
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
                    'ketua_nama' => $ketuaNama,
                    'ketua_initials' => $initials,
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
                        $lap->kode,
                        $lap->judul,
                        $lap->wilayah ? 'RT '.$lap->wilayah->nomor : '-',
                        $lap->kategori?->nama ?? '-',
                        $lap->created_at?->format('Y-m-d H:i') ?? '-',
                        $lap->kasus?->status ?? $lap->status_penerimaan,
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
        $search = trim((string) $request->query('q', ''));

        $kategoris = Kategori::where('aktif', true)->orderBy('nama')->get();

        $reports = ! empty($rtIds)
            ? Report::whereIn('wilayah_id', $rtIds)
                ->where('status_penerimaan', '!=', 'ditolak')
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->when($activeRt !== 'semua' && Str::isUuid($activeRt), fn (Builder $q) => $q->where('wilayah_id', $activeRt))
                ->when($activeKategori !== 'semua' && Str::isUuid($activeKategori), fn (Builder $q) => $q->where('kategori_id', $activeKategori))
                ->when($activeStatus !== 'semua', fn (Builder $q) => $q->filterStatus($activeStatus))
                ->when($search !== '', function (Builder $q) use ($search): void {
                    $q->where(function (Builder $inner) use ($search): void {
                        $inner->where('judul', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%")
                            ->orWhere('lokasi_detail', 'like', "%{$search}%");
                    });
                })
                ->with(['kategori', 'wilayah', 'kasus'])
                ->latest('created_at')
                ->get()
            : collect();

        $mapMarkers = $reports->map(fn (Report $lap): array => [
            'id' => $lap->id,
            'kode' => $lap->kode,
            'judul' => $lap->judul,
            'lokasi' => $lap->lokasi_detail,
            'rt' => 'RT '.($lap->wilayah?->nomor ?? '01'),
            'kategori' => $lap->kategori?->nama ?? 'Umum',
            'warna' => $lap->kategori?->warna_peta ?? '#2D6A4F',
            'status' => $lap->status_label,
            'urgensi' => ucfirst($lap->urgensi),
            'lat' => (float) $lap->latitude,
            'lng' => (float) $lap->longitude,
            'waktu' => $lap->created_at?->locale('id')->diffForHumans() ?? '',
        ])->values()->all();

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.peta', array_merge($profil, [
            'kategoris' => $kategoris,
            'activeRt' => $activeRt,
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
            ->paginate(8)
            ->withQueryString();

        $notifikasiData = $this->getNotifikasiRw($user);

        return view('dashboard.admin-rw.pengumuman', array_merge($profil, [
            'pengumumans' => $pengumumans,
            'tabCounts' => $tabCounts,
            'activeJenis' => $activeJenis,
            'search' => $search,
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
            'notifikasi_aktif' => $request->boolean('notifikasi_aktif'),
        ]);

        return redirect()->route('admin-rw.profil.index')->with('success', 'Profil Admin RW berhasil diperbarui.');
    }

    /**
     * Perbarui kata sandi Admin RW.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $this->ensureAdminRw();

        $validated = $request->validateWithBag('passwordUpdate', [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin-rw.profil.index')->with('success', 'Kata sandi akun berhasil diperbarui.');
    }
}
