<?php

namespace Database\Seeders;

use App\Models\AreaLingkungan;
use App\Models\Kasus;
use App\Models\Kategori;
use App\Models\Pengumuman;
use App\Models\Report;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ProductionScaleSeeder extends Seeder
{
    /**
     * Titik pusat koordinat Kelurahan Sukamaju.
     */
    private const CENTER_LAT = -6.95839;

    private const CENTER_LNG = 107.61025;

    /**
     * Seed data skala produksi (500+ laporan beserta kasus, review, penugasan, progres, pengumuman, dan notifikasi).
     */
    public function run(): void
    {
        if (Report::count() >= 500) {
            $this->command?->info('Database sudah memiliki >= 500 laporan. Seeding skala produksi dilewati agar tidak duplikat.');

            return;
        }

        $this->ensureBaseData();

        DB::transaction(function (): void {
            $rw05 = Wilayah::where('tingkat', 'rw')->where('nomor', '05')->firstOrFail();
            $rtMap = $this->seedExtendedWilayahAndAreas($rw05);
            $kategoris = Kategori::where('aktif', true)->get()->values();
            $actors = $this->seedExtendedUsers($rw05, $rtMap);

            $pengumumans = $this->seedPengumumans($rw05, $rtMap, $actors);
            $result = $this->seedCasesReportsAndWorkflow($rw05, $rtMap, $kategoris, $actors);
            $this->seedNotifikasis($actors, $result['reports'], $result['cases'], $pengumumans);
        });

        $this->command?->info('ProductionScaleSeeder selesai! Total reports: '.Report::count().', Total cases: '.Kasus::count().', Total users: '.User::count());
    }

    /**
     * Pastikan seeder dasar sudah tersedia.
     */
    private function ensureBaseData(): void
    {
        if (Wilayah::where('tingkat', 'rw')->where('nomor', '05')->doesntExist()) {
            $this->call(WilayahSeeder::class);
        }

        if (AreaLingkungan::count() === 0) {
            $this->call(AreaLingkunganSeeder::class);
        }

        if (Kategori::count() === 0) {
            $this->call(KategoriSeeder::class);
        }

        if (User::count() === 0) {
            $this->call(UserSeeder::class);
        }
    }

    /**
     * Lengkapi RT 04, RT 05, RT 06 di RW 05 beserta area lingkungannya.
     *
     * @return Collection<string, Wilayah>
     */
    private function seedExtendedWilayahAndAreas(Wilayah $rw05): Collection
    {
        $extraAreas = [
            '04' => [
                ['nama' => 'Jl. Anggrek Raya', 'jenis' => 'jalan'],
                ['nama' => 'Gang Anggrek 2', 'jenis' => 'gang'],
                ['nama' => 'Blok D-1', 'jenis' => 'blok'],
                ['nama' => 'Taman Baca Warga RT 04', 'jenis' => 'area'],
            ],
            '05' => [
                ['nama' => 'Jl. Dahlia Utama', 'jenis' => 'jalan'],
                ['nama' => 'Gang Dahlia Timur', 'jenis' => 'gang'],
                ['nama' => 'Blok E-4', 'jenis' => 'blok'],
                ['nama' => 'Area Sumur Resapan RT 05', 'jenis' => 'area'],
            ],
            '06' => [
                ['nama' => 'Jl. Flamboyan Barat', 'jenis' => 'jalan'],
                ['nama' => 'Gang Flamboyan 3', 'jenis' => 'gang'],
                ['nama' => 'Blok F-2', 'jenis' => 'blok'],
                ['nama' => 'Lapangan Voli RT 06', 'jenis' => 'area'],
            ],
        ];

        foreach ($extraAreas as $nomorRt => $areas) {
            $rt = Wilayah::firstOrCreate(
                [
                    'parent_id' => $rw05->id,
                    'tingkat' => 'rt',
                    'nomor' => $nomorRt,
                ],
                [
                    'id' => (string) Str::orderedUuid(),
                    'kelurahan' => null,
                ]
            );

            foreach ($areas as $area) {
                AreaLingkungan::firstOrCreate(
                    [
                        'wilayah_id' => $rt->id,
                        'nama' => $area['nama'],
                    ],
                    [
                        'id' => (string) Str::orderedUuid(),
                        'jenis' => $area['jenis'],
                        'aktif' => true,
                    ]
                );
            }
        }

        return Wilayah::where('parent_id', $rw05->id)
            ->where('tingkat', 'rt')
            ->orderBy('nomor')
            ->get()
            ->keyBy('nomor');
    }

    /**
     * Tambahkan akun Admin RT, Petugas, dan ~85 Warga lintas RT 01-RT 06.
     *
     * @param  Collection<string, Wilayah>  $rtMap
     * @return array{
     *     admin_rw: User,
     *     admins_rt: array<string, User>,
     *     petugas: list<User>,
     *     warga_by_rt: array<string, list<User>>,
     *     all_warga: list<User>,
     *     demo_warga: list<User>
     * }
     */
    private function seedExtendedUsers(Wilayah $rw05, Collection $rtMap): array
    {
        $passwordHash = Hash::make('password');
        $now = Carbon::now()->format('Y-m-d H:i:s');

        $adminRw = User::where('peran', 'admin_rw')->where('wilayah_id', $rw05->id)->first();
        if (! $adminRw) {
            $adminRw = User::create([
                'wilayah_id' => $rw05->id,
                'nama' => 'Hendro Prasetyo, S.Sos (Ketua RW 05)',
                'email' => 'admin.rw@tuntas.id',
                'password' => $passwordHash,
                'peran' => 'admin_rw',
                'telepon' => '081234567890',
                'alamat' => 'Jl. Bougenville No. 01, RW 05, Sukamaju',
                'notifikasi_aktif' => true,
                'aktif' => true,
            ]);
        }

        // Pastikan RT 04 & RT 05 memiliki Ketua RT; RT 06 dibiarkan kosong untuk fitur Direktori RW
        $extraAdmins = [
            '04' => ['email' => 'admin.rt04@tuntas.id', 'nama' => 'Heri Gunawan (Ketua RT 04)', 'alamat' => 'Jl. Anggrek Raya No. 04, RT 04 / RW 05'],
            '05' => ['email' => 'admin.rt05@tuntas.id', 'nama' => 'Slamet Riyadi (Ketua RT 05)', 'alamat' => 'Jl. Dahlia Utama No. 09, RT 05 / RW 05'],
        ];

        foreach ($extraAdmins as $rtNomor => $info) {
            $rt = $rtMap->get($rtNomor);
            if ($rt && User::where('peran', 'admin_rt')->where('wilayah_id', $rt->id)->doesntExist()) {
                User::firstOrCreate(
                    ['email' => $info['email']],
                    [
                        'id' => (string) Str::orderedUuid(),
                        'wilayah_id' => $rt->id,
                        'nama' => $info['nama'],
                        'password' => $passwordHash,
                        'peran' => 'admin_rt',
                        'telepon' => '0812900010'.$rtNomor,
                        'alamat' => $info['alamat'],
                        'notifikasi_aktif' => true,
                        'aktif' => true,
                    ]
                );
            }
        }

        // Tambah 3 Petugas lapangan baru (total 5 petugas)
        $extraPetugas = [
            ['email' => 'petugas3@tuntas.id', 'nama' => 'Fajar Nugroho (Petugas Kebersihan)', 'telepon' => '081377001003'],
            ['email' => 'petugas4@tuntas.id', 'nama' => 'Wahyu Pratama (Teknisi Drainase)', 'telepon' => '081377001004'],
            ['email' => 'petugas5@tuntas.id', 'nama' => 'Ilham Saputra (Teknisi PJU & Jalan)', 'telepon' => '081377001005'],
        ];

        foreach ($extraPetugas as $p) {
            User::firstOrCreate(
                ['email' => $p['email']],
                [
                    'id' => (string) Str::orderedUuid(),
                    'wilayah_id' => $rw05->id,
                    'nama' => $p['nama'],
                    'password' => $passwordHash,
                    'peran' => 'petugas',
                    'telepon' => $p['telepon'],
                    'alamat' => 'Posko Operasional RW 05, Sukamaju',
                    'notifikasi_aktif' => true,
                    'aktif' => true,
                ]
            );
        }

        // Generate 85 Warga tambahan lintas RT 01-RT 06 secara batch
        $firstNames = [
            'Andi', 'Bagus', 'Cahyo', 'Dian', 'Endah', 'Faisal', 'Gita', 'Hadi', 'Indra', 'Joko',
            'Kartika', 'Lestari', 'Mega', 'Nanda', 'Oki', 'Putri', 'Qori', 'Rama', 'Sari', 'Taufik',
            'Umar', 'Vina', 'Wawan', 'Yanto', 'Zainal', 'Arif', 'Bella', 'Citra', 'Dimas', 'Eva',
        ];
        $lastNames = [
            'Pratama', 'Wijaya', 'Saputra', 'Kusuma', 'Hidayat', 'Nugraha', 'Santoso', 'Wibowo',
            'Permana', 'Ramadhan', 'Suryani', 'Maharani', 'Utomo', 'Setiawan', 'Purnama', 'Hakim',
        ];
        $streetsByRt = [
            '01' => 'Jl. Mawar',
            '02' => 'Jl. Melati',
            '03' => 'Jl. Cempaka',
            '04' => 'Jl. Anggrek',
            '05' => 'Jl. Dahlia',
            '06' => 'Jl. Flamboyan',
        ];

        $existingEmails = User::pluck('email')->flip()->all();
        $rtKeys = $rtMap->keys()->values()->all();
        $newUsers = [];

        for ($i = 1; $i <= 85; $i++) {
            $email = sprintf('warga.prod%03d@tuntas.id', $i);
            if (isset($existingEmails[$email])) {
                continue;
            }

            $rtNomor = $rtKeys[($i - 1) % count($rtKeys)];
            $rt = $rtMap->get($rtNomor);
            if (! $rt) {
                continue;
            }

            $nama = $firstNames[($i * 3) % count($firstNames)].' '.$lastNames[($i * 5) % count($lastNames)];
            $street = $streetsByRt[$rtNomor] ?? 'Jl. Sukamaju';
            $createdAt = Carbon::now()->subDays(rand(15, 120))->format('Y-m-d H:i:s');

            $newUsers[] = [
                'id' => (string) Str::orderedUuid(),
                'wilayah_id' => $rt->id,
                'nama' => $nama,
                'email' => $email,
                'password' => $passwordHash,
                'peran' => 'warga',
                'telepon' => '081'.str_pad((string) (200000000 + $i * 731), 9, '0', STR_PAD_LEFT),
                'alamat' => "{$street} No. ".(($i % 45) + 1).", RT {$rtNomor} / RW 05, Sukamaju",
                'notifikasi_aktif' => ($i % 10 !== 0),
                'aktif' => ($i % 25 !== 0),
                'created_at' => $createdAt,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($newUsers, 50) as $chunk) {
            DB::table('users')->insert($chunk);
        }

        $adminsRt = User::where('peran', 'admin_rt')
            ->whereIn('wilayah_id', $rtMap->pluck('id'))
            ->get()
            ->keyBy('wilayah_id')
            ->all();

        $petugasList = User::where('peran', 'petugas')
            ->where('wilayah_id', $rw05->id)
            ->orderBy('email')
            ->get()
            ->all();

        $allWarga = User::where('peran', 'warga')
            ->whereIn('wilayah_id', $rtMap->pluck('id'))
            ->get();

        $wargaByRt = [];
        foreach ($allWarga as $warga) {
            $wargaByRt[$warga->wilayah_id][] = $warga;
        }

        $demoWarga = User::whereIn('email', ['warga@tuntas.id', 'warga2@tuntas.id', 'budi.rt03@tuntas.id'])
            ->get()
            ->all();

        return [
            'admin_rw' => $adminRw,
            'admins_rt' => $adminsRt,
            'petugas' => $petugasList,
            'warga_by_rt' => $wargaByRt,
            'all_warga' => $allWarga->all(),
            'demo_warga' => $demoWarga,
        ];
    }

    /**
     * Seed pengumuman realistis di tingkat RW dan RT.
     *
     * @param  Collection<string, Wilayah>  $rtMap
     * @param  array<string, mixed>  $actors
     * @return list<array<string, mixed>>
     */
    private function seedPengumumans(Wilayah $rw05, Collection $rtMap, array $actors): array
    {
        $adminRw = $actors['admin_rw'];
        $adminsRt = $actors['admins_rt'];

        $templates = [
            ['wilayah' => 'rw', 'jenis' => 'darurat', 'status' => 'diterbitkan', 'days' => 1, 'judul' => 'Siaga Genangan & Pembersihan Gorong-Gorong Menjelang Puncak Musim Hujan', 'isi' => 'Diimbau kepada seluruh pengurus RT dan warga RW 05 untuk memastikan saluran air di depan rumah bebas dari sampah plastik serta melaporkan titik sumbatan melalui TUNTAS.'],
            ['wilayah' => 'rw', 'jenis' => 'kegiatan', 'status' => 'diterbitkan', 'days' => 4, 'judul' => 'Gerakan Jumat Bersih & Bank Sampah RW 05 Kelurahan Sukamaju', 'isi' => 'Mari ikuti kegiatan rutin Jumat Bersih mulai pukul 07.00 WIB di area Balai RW dan penimbangan sampah terpilah di Bank Sampah Induk RW 05.'],
            ['wilayah' => 'rw', 'jenis' => 'imbauan', 'status' => 'diterbitkan', 'days' => 8, 'judul' => 'Larangan Pembakaran Sampah Terbuka di Area Pemukiman RW 05', 'isi' => 'Demi menjaga kualitas udara dan kesehatan pernapasan warga, pembakaran sampah di pekarangan maupun lahan kosong dilarang keras. Gunakan layanan pengangkutan terjadwal.'],
            ['wilayah' => 'rw', 'jenis' => 'informasi', 'status' => 'diterbitkan', 'days' => 14, 'judul' => 'Laporan Rekapitulasi Penanganan Fasilitas Umum Bulan Lalu', 'isi' => 'Sebanyak 92% laporan infrastruktur lingkungan dan PJU di wilayah RW 05 telah tuntas ditangani bersama tim petugas lapangan dan swadaya RT.'],
            ['wilayah' => 'rw', 'jenis' => 'kegiatan', 'status' => 'diterbitkan', 'days' => 25, 'judul' => 'Peremajaan Taman Bermain & Penghijauan Tepi Jalan RW 05', 'isi' => 'Penanaman 60 bibit pohon peneduh dan pengecatan ulang fasilitas taman warga akan dilaksanakan akhir pekan ini bersama Karang Taruna.'],
            ['wilayah' => 'rw', 'jenis' => 'informasi', 'status' => 'draft', 'days' => 0, 'judul' => 'Rencana Pengadaan Tempat Sampah Terpilah Tahap II RW 05', 'isi' => 'Draft usulan pengadaan 30 unit tempat sampah 3-pilah untuk ditempatkan di simpang gang strategis RT 01 sampai RT 06.'],
            ['wilayah' => '01', 'jenis' => 'imbauan', 'status' => 'diterbitkan', 'days' => 3, 'judul' => 'Penertiban Parkir Bahu Jalan Jl. Mawar Saat Jam Pengangkutan Sampah', 'isi' => 'Warga Jl. Mawar dimohon tidak memarkir kendaraan di bahu jalan antara pukul 06.00-08.30 WIB agar gerobak dan truk sampah dapat melintas lancar.'],
            ['wilayah' => '01', 'jenis' => 'kegiatan', 'status' => 'diterbitkan', 'days' => 19, 'judul' => 'Kerja Bakti Pengerukan Sendimen Saluran Gang 1 RT 01', 'isi' => 'Gotong royong warga RT 01 membersihkan endapan lumpur di saluran Gang 1 sekitar Musala pada hari Minggu pagi.'],
            ['wilayah' => '02', 'jenis' => 'informasi', 'status' => 'diterbitkan', 'days' => 6, 'judul' => 'Jadwal Pemeliharaan Rutin Titik TPS Area Lapangan RT 02', 'isi' => 'Penyemprotan disinfektan dan pengurasan bak TPS dilakukan setiap Rabu sore oleh petugas kebersihan RW.'],
            ['wilayah' => '02', 'jenis' => 'imbauan', 'status' => 'diterbitkan', 'days' => 29, 'judul' => 'Pengecekan Meteran & Lampu Teras Warga Blok B RT 02', 'isi' => 'Untuk menjaga keamanan lingkungan malam hari, warga diimbau menyalakan lampu teras mulai pukul 18.00 WIB.'],
            ['wilayah' => '03', 'jenis' => 'darurat', 'status' => 'diterbitkan', 'days' => 2, 'judul' => 'Waspada Kenaikan Debit Kali Kecil Pinggir Gang 1 RT 03', 'isi' => 'Curah hujan tinggi berpotensi menaikkan muka air kali di sisi timur RT 03. Warga di sekitar bantaran harap waspada dan melapor jika terjadi luapan.'],
            ['wilayah' => '03', 'jenis' => 'kegiatan', 'status' => 'diterbitkan', 'days' => 12, 'judul' => 'Perbaikan Pagar Pengaman Jembatan RT 03 Bersama Petugas RW', 'isi' => 'Akan dilakukan pengelasan ulang besi pengaman jembatan RT 03 pada hari Kamis pukul 09.00 WIB. Pengendara harap berhati-hati saat melintas.'],
            ['wilayah' => '04', 'jenis' => 'informasi', 'status' => 'diterbitkan', 'days' => 9, 'judul' => 'Pemasangan Cermin Cembung Tikungan Jl. Anggrek Raya RT 04', 'isi' => 'Cermin keselamatan jalan sudah terpasang di pertigaan Gang Anggrek 2 untuk mengurangi titik buta pengendara.'],
            ['wilayah' => '05', 'jenis' => 'imbauan', 'status' => 'diterbitkan', 'days' => 16, 'judul' => 'Pemeliharaan Sumur Resapan Biopori RT 05', 'isi' => 'Mohon warga tidak menutup lubang resapan air di area Blok E dengan pot atau material bangunan agar penyerapan air hujan tetap optimal.'],
            ['wilayah' => 'rw', 'jenis' => 'informasi', 'status' => 'diarsipkan', 'days' => 65, 'judul' => 'Sosialisasi Awal Peluncuran Sistem Pelaporan TUNTAS RW 05', 'isi' => 'Pengenalan aplikasi TUNTAS bagi seluruh warga RW 05 untuk pelaporan masalah lingkungan berbasis lokasi dan pantauan progres transparan.'],
        ];

        $existingJuduls = Pengumuman::pluck('judul')->flip()->all();
        $rows = [];

        foreach ($templates as $tpl) {
            if (isset($existingJuduls[$tpl['judul']])) {
                continue;
            }

            $wilayahId = $tpl['wilayah'] === 'rw'
                ? $rw05->id
                : ($rtMap->get($tpl['wilayah'])?->id ?? $rw05->id);

            $pembuatId = $tpl['wilayah'] === 'rw'
                ? $adminRw->id
                : ($adminsRt[$wilayahId]->id ?? $adminRw->id);

            $ts = Carbon::now()->subDays($tpl['days'])->subHours(rand(1, 10));

            $rows[] = [
                'id' => (string) Str::orderedUuid(),
                'pembuat_id' => $pembuatId,
                'wilayah_id' => $wilayahId,
                'judul' => $tpl['judul'],
                'isi' => $tpl['isi'],
                'jenis' => $tpl['jenis'],
                'status' => $tpl['status'],
                'terbit_at' => $tpl['status'] === 'diterbitkan' ? $ts->format('Y-m-d H:i:s') : null,
                'created_at' => $ts->format('Y-m-d H:i:s'),
                'updated_at' => $ts->format('Y-m-d H:i:s'),
            ];
        }

        if (! empty($rows)) {
            DB::table('pengumumans')->insert($rows);
        }

        return Pengumuman::where('status', 'diterbitkan')->latest('terbit_at')->get()->toArray();
    }

    /**
     * Seed 560 laporan, ~170 kasus, beserta review, penugasan, dan progres yang konsisten secara alur bisnis.
     *
     * @param  Collection<string, Wilayah>  $rtMap
     * @param  Collection<int, Kategori>  $kategoris
     * @param  array<string, mixed>  $actors
     * @return array{reports: list<array<string, mixed>>, cases: list<array<string, mixed>>}
     */
    private function seedCasesReportsAndWorkflow(Wilayah $rw05, Collection $rtMap, Collection $kategoris, array $actors): array
    {
        $catalog = $this->getKategoriIssueCatalog();
        $kategoriByKeyword = $this->mapKategorisByKeyword($kategoris);
        $rtSpots = $this->getRtGeographicSpots($rtMap);

        $existingReportCodes = Report::pluck('kode')->flip()->all();
        $existingCaseCodes = Kasus::pluck('kode')->flip()->all();

        $reportCounter = 100;
        $caseCounter = 100;

        $nextReportCode = function (Carbon $dt) use (&$reportCounter, &$existingReportCodes): string {
            do {
                $reportCounter++;
                $code = sprintf('LAP-%s-%04d', $dt->format('Ym'), $reportCounter);
            } while (isset($existingReportCodes[$code]));
            $existingReportCodes[$code] = true;

            return $code;
        };

        $nextCaseCode = function (Carbon $dt) use (&$caseCounter, &$existingCaseCodes): string {
            do {
                $caseCounter++;
                $code = sprintf('KAS-%s-%04d', $dt->format('Ym'), $caseCounter);
            } while (isset($existingCaseCodes[$code]));
            $existingCaseCodes[$code] = true;

            return $code;
        };

        $caseRows = [];
        $reportRows = [];
        $reviewRows = [];
        $penugasanRows = [];
        $progresRows = [];

        $adminRw = $actors['admin_rw'];
        $adminsRt = $actors['admins_rt'];
        $petugasList = $actors['petugas'];
        $wargaByRt = $actors['warga_by_rt'];
        $demoWarga = $actors['demo_warga'];

        $pickPelapor = function (string $rtId, int $index) use ($wargaByRt, $demoWarga, $actors): User {
            // Pastikan akun demo (Siti, Budi, warga RT 03) ikut punya porsi laporan realistis
            if ($index % 22 === 0 && ! empty($demoWarga)) {
                foreach ($demoWarga as $dw) {
                    if ($dw->wilayah_id === $rtId) {
                        return $dw;
                    }
                }
            }

            $list = $wargaByRt[$rtId] ?? $actors['all_warga'];

            return $list[$index % count($list)];
        };

        $pickKoordinator = function (string $rtId) use ($adminsRt, $adminRw): User {
            return $adminsRt[$rtId] ?? $adminRw;
        };

        $pickPetugas = function (int $index) use ($petugasList): User {
            return $petugasList[$index % count($petugasList)];
        };

        $rtList = $rtMap->values()->all();
        $katKeys = array_keys($kategoriByKeyword);

        // =========================================================================
        // BAGIAN A: 170 KASUS + ~395 LAPORAN TERHUBUNG (2-3 laporan per kasus)
        // Sebaran status: 30 menunggu, 45 diproses, 22 menunggu_konfirmasi, 63 selesai, 10 dibuka_kembali
        // =========================================================================
        $caseStatusPlan = array_merge(
            array_fill(0, 30, 'menunggu'),
            array_fill(0, 45, 'diproses'),
            array_fill(0, 22, 'menunggu_konfirmasi'),
            array_fill(0, 63, 'selesai'),
            array_fill(0, 10, 'dibuka_kembali')
        );
        shuffle($caseStatusPlan);

        foreach ($caseStatusPlan as $idx => $caseStatus) {
            /** @var Wilayah $rt */
            $rt = $rtList[$idx % count($rtList)];
            $katKey = $katKeys[$idx % count($katKeys)];
            /** @var Kategori $kategori */
            $kategori = $kategoriByKeyword[$katKey];
            $templates = $catalog[$katKey];
            $tpl = $templates[$idx % count($templates)];
            $spots = $rtSpots[$rt->nomor] ?? $rtSpots['01'];
            $spot = $spots[$idx % count($spots)];

            // Sebar waktu di 90 hari terakhir (lebih padat di 30 hari terakhir, dan pastikan kasus selesai tersebar di 3 bulan berbeda untuk fitur Pola Berulang)
            if ($caseStatus === 'selesai') {
                $daysAgo = match ($idx % 3) {
                    0 => rand(3, 20),
                    1 => rand(28, 52),
                    default => rand(58, 86),
                };
            } elseif ($caseStatus === 'menunggu') {
                $daysAgo = rand(1, 18);
            } else {
                $daysAgo = rand(2, 42);
            }

            $caseCreatedAt = Carbon::now()->subDays($daysAgo)->subHours(rand(1, 16));
            $caseId = (string) Str::orderedUuid();
            $koordinator = $pickKoordinator($rt->id);
            $prioritas = $tpl['urgensi'];
            if ($idx % 7 === 0) {
                $prioritas = 'mendesak';
            }

            $perluVerifRw = ($idx % 5 === 0) || ($prioritas === 'mendesak' && $idx % 2 === 0);
            $targetSelesai = $caseCreatedAt->copy()->addDays(match ($prioritas) {
                'mendesak' => 2,
                'tinggi' => 4,
                'sedang' => 7,
                default => 10,
            });
            $selesaiAt = $caseStatus === 'selesai'
                ? $caseCreatedAt->copy()->addDays(rand(1, 4))->min(Carbon::now()->subHours(2))
                : null;

            $caseKode = $nextCaseCode($caseCreatedAt);
            $caseJudul = $tpl['case_prefix'].' '.$spot['lokasi'].' (RT '.$rt->nomor.')';

            $caseRow = [
                'id' => $caseId,
                'kode' => $caseKode,
                'wilayah_id' => $rw05->id,
                'kategori_id' => $kategori->id,
                'koordinator_id' => $koordinator->id,
                'judul' => $caseJudul,
                'deskripsi' => $tpl['case_desc'].' Lokasi terdampak di sekitar '.$spot['lokasi'].' wilayah RT '.$rt->nomor.' / RW 05.',
                'prioritas' => $prioritas,
                'status' => $caseStatus,
                'perlu_verifikasi_rw' => $perluVerifRw,
                'target_selesai' => $targetSelesai->format('Y-m-d H:i:s'),
                'selesai_at' => $selesaiAt?->format('Y-m-d H:i:s'),
                'created_at' => $caseCreatedAt->format('Y-m-d H:i:s'),
                'updated_at' => ($selesaiAt ?? $caseCreatedAt->copy()->addHours(6))->format('Y-m-d H:i:s'),
            ];
            $caseRows[] = $caseRow;

            // Verifikasi RW pada sebagian kasus yang perlu_verifikasi_rw
            if ($perluVerifRw && $caseStatus !== 'menunggu') {
                $reviewRows[] = [
                    'id' => (string) Str::orderedUuid(),
                    'jenis' => 'verifikasi_rw',
                    'laporan_id' => null,
                    'kasus_id' => $caseId,
                    'pemeriksa_id' => $adminRw->id,
                    'keputusan' => ($caseStatus === 'dibuka_kembali') ? 'perlu_perbaikan' : 'diterima',
                    'catatan' => ($caseStatus === 'dibuka_kembali')
                        ? 'Perlu pengecekan ulang menyeluruh bersama petugas lintas RT.'
                        : 'Disetujui untuk penanganan prioritas di tingkat RW 05.',
                    'created_at' => $caseCreatedAt->copy()->addHours(3)->format('Y-m-d H:i:s'),
                ];
            }

            // Buat 2 atau 3 laporan terhubung untuk setiap kasus (~395 laporan)
            $reportCountInCase = ($idx % 3 === 0) ? 3 : 2;
            if ($idx >= 120) {
                $reportCountInCase = 2;
            }

            $caseFirstPelapor = null;
            for ($r = 0; $r < $reportCountInCase; $r++) {
                $lapCreated = $caseCreatedAt->copy()->subHours(rand(2, 36));
                $pelapor = $pickPelapor($rt->id, $idx * 3 + $r);
                $caseFirstPelapor ??= $pelapor;
                $lapId = (string) Str::orderedUuid();

                $latJitter = (rand(-45, 45) / 100000);
                $lngJitter = (rand(-45, 45) / 100000);

                $reportRow = [
                    'id' => $lapId,
                    'kode' => $nextReportCode($lapCreated),
                    'pelapor_id' => $pelapor->id,
                    'wilayah_id' => $rt->id,
                    'kategori_id' => $kategori->id,
                    'kasus_id' => $caseId,
                    'judul' => $r === 0 ? $tpl['title'] : $tpl['alt_title'],
                    'uraian' => $tpl['uraian'].' Dilaporkan dari sekitar '.$spot['lokasi'].'.',
                    'lokasi_detail' => $spot['lokasi'],
                    'blok' => $spot['blok'],
                    'latitude' => round($spot['lat'] + $latJitter, 8),
                    'longitude' => round($spot['lng'] + $lngJitter, 8),
                    'dampak' => $tpl['dampak'],
                    'urgensi' => $tpl['urgensi'],
                    'status_penerimaan' => 'diverifikasi',
                    'created_at' => $lapCreated->format('Y-m-d H:i:s'),
                    'updated_at' => $caseCreatedAt->format('Y-m-d H:i:s'),
                ];
                $reportRows[] = $reportRow;

                // Review verifikasi RT pada laporan yang diterima
                $reviewRows[] = [
                    'id' => (string) Str::orderedUuid(),
                    'jenis' => 'verifikasi_rt',
                    'laporan_id' => $lapId,
                    'kasus_id' => null,
                    'pemeriksa_id' => $koordinator->id,
                    'keputusan' => 'diterima',
                    'catatan' => 'Laporan tervalidasi di wilayah RT '.$rt->nomor.' dan digabungkan ke kasus '.$caseKode.'.',
                    'created_at' => $lapCreated->copy()->addHours(2)->format('Y-m-d H:i:s'),
                ];

                // Konfirmasi warga pada kasus selesai / dibuka_kembali (untuk laporan pertama)
                if ($r === 0 && in_array($caseStatus, ['selesai', 'dibuka_kembali'], true)) {
                    $isSelesai = $caseStatus === 'selesai';
                    $reviewRows[] = [
                        'id' => (string) Str::orderedUuid(),
                        'jenis' => 'konfirmasi_warga',
                        'laporan_id' => $lapId,
                        'kasus_id' => null,
                        'pemeriksa_id' => $pelapor->id,
                        'keputusan' => $isSelesai ? 'tuntas' : 'belum_tuntas',
                        'catatan' => $isSelesai
                            ? 'Kondisi di lapangan sudah bersih dan berfungsi normal kembali. Terima kasih.'
                            : 'Masalah masih muncul kembali setelah hujan deras kemarin, mohon ditindaklanjuti ulang.',
                        'created_at' => ($selesaiAt ?? Carbon::now()->subDays(1))->format('Y-m-d H:i:s'),
                    ];
                }
            }

            // Penugasan & Progres Petugas untuk kasus yang sudah berjalan
            if ($caseStatus !== 'menunggu') {
                $petugas = $pickPetugas($idx);
                $penugasanId = (string) Str::orderedUuid();
                $ditugaskanAt = $caseCreatedAt->copy()->addHours(4);

                $penugasanStatus = match ($caseStatus) {
                    'diproses' => match ($idx % 3) {
                        0 => 'ditugaskan',
                        1 => 'diterima',
                        default => 'dikerjakan',
                    },
                    'dibuka_kembali' => 'dikerjakan',
                    'menunggu_konfirmasi', 'selesai' => 'selesai',
                    default => 'ditugaskan',
                };

                $diterimaAt = in_array($penugasanStatus, ['diterima', 'dikerjakan', 'selesai'], true)
                    ? $ditugaskanAt->copy()->addHours(2)
                    : null;

                $penugasanSelesaiAt = $penugasanStatus === 'selesai'
                    ? ($selesaiAt ?? $ditugaskanAt->copy()->addHours(18))->copy()->subHours(2)
                    : null;

                $penugasanRows[] = [
                    'id' => $penugasanId,
                    'kasus_id' => $caseId,
                    'petugas_id' => $petugas->id,
                    'pemberi_tugas_id' => $perluVerifRw ? $adminRw->id : $koordinator->id,
                    'status' => $penugasanStatus,
                    'instruksi' => 'Segera lakukan peninjauan dan penanganan di '.$spot['lokasi'].' (RT '.$rt->nomor.'). Dokumentasikan progres pekerjaan.',
                    'ditugaskan_at' => $ditugaskanAt->format('Y-m-d H:i:s'),
                    'diterima_at' => $diterimaAt?->format('Y-m-d H:i:s'),
                    'selesai_at' => $penugasanSelesaiAt?->format('Y-m-d H:i:s'),
                    'created_at' => $ditugaskanAt->format('Y-m-d H:i:s'),
                    'updated_at' => ($penugasanSelesaiAt ?? $diterimaAt ?? $ditugaskanAt)->format('Y-m-d H:i:s'),
                ];

                if ($diterimaAt) {
                    $progresRows[] = [
                        'id' => (string) Str::orderedUuid(),
                        'penugasan_id' => $penugasanId,
                        'pencatat_id' => $petugas->id,
                        'catatan' => 'Tim petugas tiba di '.$spot['lokasi'].' dan melakukan pemeriksaan kondisi awal.',
                        'jenis' => 'pembaruan',
                        'created_at' => $diterimaAt->copy()->addHour()->format('Y-m-d H:i:s'),
                    ];
                }

                if (in_array($penugasanStatus, ['dikerjakan', 'selesai'], true) && $idx % 2 === 0) {
                    $progresRows[] = [
                        'id' => (string) Str::orderedUuid(),
                        'penugasan_id' => $penugasanId,
                        'pencatat_id' => $petugas->id,
                        'catatan' => $caseStatus === 'dibuka_kembali'
                            ? 'Ditemukan sumbatan tambahan di sisi hilir, membutuhkan peralatan ekstra.'
                            : 'Penanganan tahap pengerjaan berjalan lancar, material dan alat sudah digunakan di lokasi.',
                        'jenis' => $caseStatus === 'dibuka_kembali' ? 'kendala' : 'pembaruan',
                        'created_at' => ($diterimaAt ?? $ditugaskanAt)->copy()->addHours(5)->format('Y-m-d H:i:s'),
                    ];
                }

                if ($penugasanStatus === 'selesai' && $penugasanSelesaiAt) {
                    $progresRows[] = [
                        'id' => (string) Str::orderedUuid(),
                        'penugasan_id' => $penugasanId,
                        'pencatat_id' => $petugas->id,
                        'catatan' => 'Penanganan selesai 100%. Lokasi '.$spot['lokasi'].' sudah dibersihkan dan diperiksa kembali.',
                        'jenis' => 'penyelesaian',
                        'created_at' => $penugasanSelesaiAt->format('Y-m-d H:i:s'),
                    ];
                }
            }
        }

        // =========================================================================
        // BAGIAN B: ~170 LAPORAN MANDIRI (BELUM MASUK KASUS):
        // - 85 'baru' (termasuk klaster hotspot di RT 01-03 untuk fitur Rekomendasi)
        // - 45 'ditolak' (beserta Review penolakan)
        // - 40 'diverifikasi' (belum digabungkan ke kasus)
        // =========================================================================
        $standalonePlan = array_merge(
            array_fill(0, 85, 'baru'),
            array_fill(0, 45, 'ditolak'),
            array_fill(0, 40, 'diverifikasi')
        );

        foreach ($standalonePlan as $sIdx => $statusPenerimaan) {
            // Untuk 30 laporan pertama berstatus 'baru', buat klaster 3 laporan per hotspot RT 01/02/03 dalam 14 hari terakhir
            // agar halaman Rekomendasi Admin RT menampilkan kelompok laporan serupa yang siap digabungkan!
            if ($sIdx < 30 && $statusPenerimaan === 'baru') {
                $clusterIdx = intdiv($sIdx, 3);
                $rt = $rtList[$clusterIdx % 3]; // RT 01, 02, 03
                $katKey = $katKeys[$clusterIdx % count($katKeys)];
                $spots = $rtSpots[$rt->nomor] ?? $rtSpots['01'];
                $spot = $spots[$clusterIdx % count($spots)];
                $daysAgo = rand(0, 12);
            } else {
                $rt = $rtList[$sIdx % count($rtList)];
                $katKey = $katKeys[($sIdx * 2) % count($katKeys)];
                $spots = $rtSpots[$rt->nomor] ?? $rtSpots['01'];
                $spot = $spots[($sIdx * 3) % count($spots)];
                $daysAgo = ($statusPenerimaan === 'baru') ? rand(0, 14) : rand(5, 85);
            }

            /** @var Kategori $kategori */
            $kategori = $kategoriByKeyword[$katKey];
            $templates = $catalog[$katKey];
            $tpl = $templates[$sIdx % count($templates)];
            $pelapor = $pickPelapor($rt->id, $sIdx + 500);
            $koordinator = $pickKoordinator($rt->id);
            $createdAt = Carbon::now()->subDays($daysAgo)->subHours(rand(0, 18));
            $lapId = (string) Str::orderedUuid();

            $latJitter = (rand(-45, 45) / 100000);
            $lngJitter = (rand(-45, 45) / 100000);

            $reportRows[] = [
                'id' => $lapId,
                'kode' => $nextReportCode($createdAt),
                'pelapor_id' => $pelapor->id,
                'wilayah_id' => $rt->id,
                'kategori_id' => $kategori->id,
                'kasus_id' => null,
                'judul' => ($sIdx % 2 === 0) ? $tpl['title'] : $tpl['alt_title'],
                'uraian' => $tpl['uraian'].' Titik pengamatan berada di '.$spot['lokasi'].'.',
                'lokasi_detail' => $spot['lokasi'],
                'blok' => $spot['blok'],
                'latitude' => round($spot['lat'] + $latJitter, 8),
                'longitude' => round($spot['lng'] + $lngJitter, 8),
                'dampak' => $tpl['dampak'],
                'urgensi' => $tpl['urgensi'],
                'status_penerimaan' => $statusPenerimaan,
                'created_at' => $createdAt->format('Y-m-d H:i:s'),
                'updated_at' => $createdAt->copy()->addHours(2)->format('Y-m-d H:i:s'),
            ];

            if ($statusPenerimaan === 'ditolak') {
                $reviewRows[] = [
                    'id' => (string) Str::orderedUuid(),
                    'jenis' => 'verifikasi_rt',
                    'laporan_id' => $lapId,
                    'kasus_id' => null,
                    'pemeriksa_id' => $koordinator->id,
                    'keputusan' => 'ditolak',
                    'catatan' => 'Laporan tidak dapat diproses: lokasi berada di luar kewenangan RT atau merupakan laporan duplikat tanpa detail baru.',
                    'created_at' => $createdAt->copy()->addHours(4)->format('Y-m-d H:i:s'),
                ];
            } elseif ($statusPenerimaan === 'diverifikasi') {
                $reviewRows[] = [
                    'id' => (string) Str::orderedUuid(),
                    'jenis' => 'verifikasi_rt',
                    'laporan_id' => $lapId,
                    'kasus_id' => null,
                    'pemeriksa_id' => $koordinator->id,
                    'keputusan' => 'diterima',
                    'catatan' => 'Terverifikasi oleh pengurus RT, menunggu pengelompokan ke kasus penanganan.',
                    'created_at' => $createdAt->copy()->addHours(3)->format('Y-m-d H:i:s'),
                ];
            }
        }

        // =========================================================================
        // BAGIAN C: TAMBAHKAN LAPORAN KHUSUS UNTUK AKUN DEMO SITI AMINAH (warga@tuntas.id)
        // Supaya halaman Warga -> Laporan Saya menampilkan paginasi & seluruh tab status
        // =========================================================================
        $wargaSiti = User::where('email', 'warga@tuntas.id')->first();
        if ($wargaSiti) {
            $rtSiti = $rtMap->firstWhere('id', $wargaSiti->wilayah_id) ?? $rtMap->first();
            $sitiSpots = $rtSpots[$rtSiti->nomor] ?? $rtSpots['01'];
            $koordSiti = $pickKoordinator($rtSiti->id);

            $sampleCases = collect($caseRows);
            $sitiStatuses = [
                'baru', 'baru', 'baru', 'baru',
                'ditolak', 'ditolak',
                'diproses', 'diproses', 'diproses', 'diproses',
                'menunggu_konfirmasi', 'menunggu_konfirmasi', 'menunggu_konfirmasi',
                'selesai', 'selesai', 'selesai', 'selesai', 'selesai',
            ];

            foreach ($sitiStatuses as $kIdx => $st) {
                $katKey = $katKeys[$kIdx % count($katKeys)];
                /** @var Kategori $kategori */
                $kategori = $kategoriByKeyword[$katKey];
                $templates = $catalog[$katKey];
                $tpl = $templates[$kIdx % count($templates)];
                $spot = $sitiSpots[$kIdx % count($sitiSpots)];
                $createdAt = Carbon::now()->subDays(rand(1, 55))->subHours(rand(1, 12));
                $lapId = (string) Str::orderedUuid();

                $kasusId = null;
                $statusPenerimaan = 'baru';

                if ($st === 'ditolak') {
                    $statusPenerimaan = 'ditolak';
                } elseif (in_array($st, ['diproses', 'menunggu_konfirmasi', 'selesai'], true)) {
                    $statusPenerimaan = 'diverifikasi';
                    $matchedCase = $sampleCases->firstWhere('status', $st);
                    $kasusId = $matchedCase['id'] ?? null;
                }

                $reportRows[] = [
                    'id' => $lapId,
                    'kode' => $nextReportCode($createdAt),
                    'pelapor_id' => $wargaSiti->id,
                    'wilayah_id' => $rtSiti->id,
                    'kategori_id' => $kategori->id,
                    'kasus_id' => $kasusId,
                    'judul' => $tpl['title'].' (#'.($kIdx + 1).')',
                    'uraian' => $tpl['uraian'].' Laporan warga di sekitar '.$spot['lokasi'].'.',
                    'lokasi_detail' => $spot['lokasi'],
                    'blok' => $spot['blok'],
                    'latitude' => round($spot['lat'] + (rand(-35, 35) / 100000), 8),
                    'longitude' => round($spot['lng'] + (rand(-35, 35) / 100000), 8),
                    'dampak' => $tpl['dampak'],
                    'urgensi' => $tpl['urgensi'],
                    'status_penerimaan' => $statusPenerimaan,
                    'created_at' => $createdAt->format('Y-m-d H:i:s'),
                    'updated_at' => $createdAt->copy()->addHours(2)->format('Y-m-d H:i:s'),
                ];

                if ($statusPenerimaan !== 'baru') {
                    $reviewRows[] = [
                        'id' => (string) Str::orderedUuid(),
                        'jenis' => 'verifikasi_rt',
                        'laporan_id' => $lapId,
                        'kasus_id' => null,
                        'pemeriksa_id' => $koordSiti->id,
                        'keputusan' => $statusPenerimaan === 'ditolak' ? 'ditolak' : 'diterima',
                        'catatan' => $statusPenerimaan === 'ditolak'
                            ? 'Foto kurang jelas dan sudah ditangani pada laporan sebelumnya.'
                            : 'Sudah diverifikasi pengurus RT untuk penanganan.',
                        'created_at' => $createdAt->copy()->addHours(3)->format('Y-m-d H:i:s'),
                    ];
                }
            }
        }

        // Bulk insert berurutan sesuai relasi Foreign Key
        foreach (array_chunk($caseRows, 100) as $chunk) {
            DB::table('cases')->insert($chunk);
        }
        foreach (array_chunk($reportRows, 100) as $chunk) {
            DB::table('reports')->insert($chunk);
        }
        foreach (array_chunk($reviewRows, 150) as $chunk) {
            DB::table('reviews')->insert($chunk);
        }
        foreach (array_chunk($penugasanRows, 100) as $chunk) {
            DB::table('penugasans')->insert($chunk);
        }
        foreach (array_chunk($progresRows, 150) as $chunk) {
            DB::table('progres')->insert($chunk);
        }

        return [
            'reports' => $reportRows,
            'cases' => $caseRows,
        ];
    }

    /**
     * Seed notifikasi realistis untuk semua role agar lonceng notifikasi hidup di demo production.
     *
     * @param  array<string, mixed>  $actors
     * @param  list<array<string, mixed>>  $reports
     * @param  list<array<string, mixed>>  $cases
     * @param  list<array<string, mixed>>  $pengumumans
     */
    private function seedNotifikasis(array $actors, array $reports, array $cases, array $pengumumans): void
    {
        $notifRows = [];
        $targets = array_values(array_filter(array_merge(
            [$actors['admin_rw']],
            array_values($actors['admins_rt']),
            $actors['petugas'],
            $actors['demo_warga'],
            array_slice($actors['all_warga'], 0, 20)
        )));

        $reportSlice = array_slice($reports, 0, 120);
        $caseSlice = array_slice($cases, 0, 80);

        foreach ($targets as $idx => $user) {
            for ($n = 0; $n < 6; $n++) {
                $created = Carbon::now()->subHours(rand(1, 240));
                $isRead = $n >= 2;

                if ($user->peran === 'petugas' && ! empty($caseSlice)) {
                    $kasus = $caseSlice[($idx + $n) % count($caseSlice)];
                    $judul = 'Penugasan Lapangan Baru';
                    $pesan = "Anda ditugaskan menindaklanjuti kasus {$kasus['kode']}: {$kasus['judul']}.";
                    $lapId = null;
                    $kasId = $kasus['id'];
                    $pengId = null;
                } elseif (in_array($user->peran, ['admin_rt', 'admin_rw'], true) && ! empty($reportSlice)) {
                    $lap = $reportSlice[($idx * 3 + $n) % count($reportSlice)];
                    $judul = 'Laporan Warga Baru Masuk';
                    $pesan = "Laporan {$lap['kode']} ({$lap['judul']}) menunggu verifikasi pengurus.";
                    $lapId = $lap['id'];
                    $kasId = $lap['kasus_id'];
                    $pengId = null;
                } elseif ($n % 2 === 0 && ! empty($pengumumans)) {
                    $peng = $pengumumans[($idx + $n) % count($pengumumans)];
                    $judul = 'Pengumuman Wilayah Terbaru';
                    $pesan = "Pengumuman resmi diterbitkan: {$peng['judul']}.";
                    $lapId = null;
                    $kasId = null;
                    $pengId = $peng['id'];
                } else {
                    $lap = $reportSlice[($idx * 5 + $n) % count($reportSlice)];
                    $judul = 'Pembaruan Status Laporan';
                    $pesan = "Status penanganan untuk laporan {$lap['kode']} telah diperbarui.";
                    $lapId = $lap['id'];
                    $kasId = $lap['kasus_id'];
                    $pengId = null;
                }

                $notifRows[] = [
                    'id' => (string) Str::orderedUuid(),
                    'penerima_id' => $user->id,
                    'laporan_id' => $lapId,
                    'kasus_id' => $kasId,
                    'pengumuman_id' => $pengId,
                    'judul' => $judul,
                    'pesan' => $pesan,
                    'dibaca_at' => $isRead ? $created->copy()->addMinutes(30)->format('Y-m-d H:i:s') : null,
                    'created_at' => $created->format('Y-m-d H:i:s'),
                ];
            }
        }

        foreach (array_chunk($notifRows, 150) as $chunk) {
            DB::table('notifikasis')->insert($chunk);
        }
    }

    /**
     * Petakan kategori aktif ke kunci templat agar cocok dengan nama di database.
     *
     * @param  Collection<int, Kategori>  $kategoris
     * @return array<string, Kategori>
     */
    private function mapKategorisByKeyword(Collection $kategoris): array
    {
        $fallback = $kategoris->first();
        $map = [];

        foreach (['sampah', 'drainase', 'jalan', 'penerangan', 'fasilitas'] as $keyword) {
            $found = $kategoris->first(fn (Kategori $k): bool => str_contains(mb_strtolower($k->nama), $keyword));
            $map[$keyword] = $found ?? $fallback;
        }

        return $map;
    }

    /**
     * Titik lokasi & koordinat mikro per RT di sekitar -6.95839, 107.61025.
     *
     * @param  Collection<string, Wilayah>  $rtMap
     * @return array<string, list<array{lokasi: string, blok: string, lat: float, lng: float}>>
     */
    private function getRtGeographicSpots(Collection $rtMap): array
    {
        $baseSpots = [
            '01' => [
                ['lokasi' => 'Jl. Mawar (Jalan Utama)', 'blok' => 'Blok A-1', 'lat' => self::CENTER_LAT + 0.0012, 'lng' => self::CENTER_LNG - 0.0014],
                ['lokasi' => 'Gang 1 / Sekitar Musala', 'blok' => 'Blok A-3', 'lat' => self::CENTER_LAT + 0.0015, 'lng' => self::CENTER_LNG - 0.0008],
                ['lokasi' => 'Gang 2 / Sisi Timur', 'blok' => 'Blok A-5', 'lat' => self::CENTER_LAT + 0.0009, 'lng' => self::CENTER_LNG - 0.0005],
                ['lokasi' => 'Sekitar Pos Ronda RT 01', 'blok' => 'Blok A-2', 'lat' => self::CENTER_LAT + 0.0006, 'lng' => self::CENTER_LNG - 0.0016],
                ['lokasi' => 'Tikungan Mawar Barat', 'blok' => 'Blok A-4', 'lat' => self::CENTER_LAT + 0.0018, 'lng' => self::CENTER_LNG - 0.0019],
            ],
            '02' => [
                ['lokasi' => 'Jl. Melati (Jalan Utama)', 'blok' => 'Blok B-1', 'lat' => self::CENTER_LAT + 0.0002, 'lng' => self::CENTER_LNG + 0.0003],
                ['lokasi' => 'Gang Pos Ronda', 'blok' => 'Blok B-2', 'lat' => self::CENTER_LAT - 0.0003, 'lng' => self::CENTER_LNG + 0.0007],
                ['lokasi' => 'Area TPS / Lapangan', 'blok' => 'Blok B-3', 'lat' => self::CENTER_LAT + 0.0005, 'lng' => self::CENTER_LNG + 0.0011],
                ['lokasi' => 'Simpang Melati Tengah', 'blok' => 'Blok B-4', 'lat' => self::CENTER_LAT - 0.0006, 'lng' => self::CENTER_LNG + 0.0001],
            ],
            '03' => [
                ['lokasi' => 'Jl. Cempaka Utama', 'blok' => 'Blok C-1', 'lat' => self::CENTER_LAT - 0.0012, 'lng' => self::CENTER_LNG + 0.0009],
                ['lokasi' => 'Gang 1 / Pinggir Kali', 'blok' => 'Blok C-2', 'lat' => self::CENTER_LAT - 0.0016, 'lng' => self::CENTER_LNG + 0.0015],
                ['lokasi' => 'Area Jembatan RT 03', 'blok' => 'Blok C-3', 'lat' => self::CENTER_LAT - 0.0019, 'lng' => self::CENTER_LNG + 0.0005],
                ['lokasi' => 'Sekitar Balai Warga', 'blok' => 'Blok C-4', 'lat' => self::CENTER_LAT - 0.0009, 'lng' => self::CENTER_LNG + 0.0018],
            ],
            '04' => [
                ['lokasi' => 'Jl. Anggrek Raya', 'blok' => 'Blok D-1', 'lat' => self::CENTER_LAT + 0.0017, 'lng' => self::CENTER_LNG + 0.0014],
                ['lokasi' => 'Gang Anggrek 2', 'blok' => 'Blok D-2', 'lat' => self::CENTER_LAT + 0.0021, 'lng' => self::CENTER_LNG + 0.0009],
                ['lokasi' => 'Taman Baca Warga RT 04', 'blok' => 'Blok D-3', 'lat' => self::CENTER_LAT + 0.0013, 'lng' => self::CENTER_LNG + 0.0021],
            ],
            '05' => [
                ['lokasi' => 'Jl. Dahlia Utama', 'blok' => 'Blok E-1', 'lat' => self::CENTER_LAT - 0.0005, 'lng' => self::CENTER_LNG - 0.0017],
                ['lokasi' => 'Gang Dahlia Timur', 'blok' => 'Blok E-2', 'lat' => self::CENTER_LAT - 0.0011, 'lng' => self::CENTER_LNG - 0.0013],
                ['lokasi' => 'Area Sumur Resapan RT 05', 'blok' => 'Blok E-4', 'lat' => self::CENTER_LAT - 0.0014, 'lng' => self::CENTER_LNG - 0.0022],
            ],
            '06' => [
                ['lokasi' => 'Jl. Flamboyan Barat', 'blok' => 'Blok F-1', 'lat' => self::CENTER_LAT - 0.0021, 'lng' => self::CENTER_LNG - 0.0006],
                ['lokasi' => 'Gang Flamboyan 3', 'blok' => 'Blok F-2', 'lat' => self::CENTER_LAT - 0.0024, 'lng' => self::CENTER_LNG - 0.0012],
                ['lokasi' => 'Lapangan Voli RT 06', 'blok' => 'Blok F-3', 'lat' => self::CENTER_LAT - 0.0018, 'lng' => self::CENTER_LNG - 0.0001],
            ],
        ];

        $result = [];
        foreach ($rtMap as $nomor => $rt) {
            $result[$nomor] = $baseSpots[$nomor] ?? $baseSpots['01'];
        }

        return $result;
    }

    /**
     * Katalog templat masalah lingkungan per kategori.
     *
     * @return array<string, list<array{title: string, alt_title: string, case_prefix: string, uraian: string, case_desc: string, dampak: string, urgensi: string}>>
     */
    private function getKategoriIssueCatalog(): array
    {
        return [
            'sampah' => [
                [
                    'title' => 'Tumpukan Sampah Rumah Tangga Meluber ke Bahu Jalan',
                    'alt_title' => 'Sampah Menumpuk Belum Terangkut Sejak Kemarin',
                    'case_prefix' => 'Penanganan Penumpukan Sampah',
                    'uraian' => 'Kantong sampah warga menumpuk di pinggir jalan dan mulai mengeluarkan bau menyengat serta mengundang lalat.',
                    'case_desc' => 'Pengangkutan timbunan sampah, pembersihan area sekitar, dan penyemprotan penetral bau.',
                    'dampak' => 'tinggi',
                    'urgensi' => 'tinggi',
                ],
                [
                    'title' => 'Pembuangan Puing dan Sampah Liar di Sudut Lahan Kosong',
                    'alt_title' => 'Tumpukan Ranting dan Sampah Plastik Berserakan',
                    'case_prefix' => 'Pembersihan Titik Sampah Liar',
                    'uraian' => 'Terdapat buangan sampah campuran dan sisa potongan kayu di sudut gang yang mengganggu kebersihan lingkungan.',
                    'case_desc' => 'Pembersihan sampah liar dan pemasangan papan imbauan larangan membuang sampah sembarangan.',
                    'dampak' => 'sedang',
                    'urgensi' => 'sedang',
                ],
                [
                    'title' => 'Bak Sampah Terpilah Rusak dan Bocor Cairan Lindi',
                    'alt_title' => 'Kontainer Sampah Penuh & Tutupnya Patah',
                    'case_prefix' => 'Perbaikan & Pengurasan Bak Sampah',
                    'uraian' => 'Bak penampungan sampah penuh berlebih dan bagian bawahnya bocor sehingga mengotori aspal gang.',
                    'case_desc' => 'Pengosongan kontainer, pencucian bak, serta perbaikan engsel penutup tempat sampah.',
                    'dampak' => 'sedang',
                    'urgensi' => 'tinggi',
                ],
            ],
            'drainase' => [
                [
                    'title' => 'Saluran Air Tersumbat Endapan Lumpur & Sampah Plastik',
                    'alt_title' => 'Selokan Mampet Menyebabkan Genangan Saat Hujan',
                    'case_prefix' => 'Normalisasi & Pengerukan Drainase',
                    'uraian' => 'Aliran got berhenti total akibat tumpukan sedimen lumpur dan bungkus plastik, air meluap ke jalan saat hujan turun.',
                    'case_desc' => 'Pengerukan sedimen lumpur, pembersihan saringan saluran, dan pelancaran aliran air.',
                    'dampak' => 'tinggi',
                    'urgensi' => 'tinggi',
                ],
                [
                    'title' => 'Penutup Gorong-Gorong Beton Retak dan Ambles',
                    'alt_title' => 'Grill Besi Saluran Air Lepas Membahayakan Pengendara',
                    'case_prefix' => 'Perbaikan Penutup Gorong-Gorong',
                    'uraian' => 'Penutup beton saluran drainase di pinggir jalan patah dan bergeser sehingga roda motor rawan terperosok.',
                    'case_desc' => 'Penggantian atau pengecoran ulang penutup gorong-gorong serta pemasangan rambu sementara.',
                    'dampak' => 'tinggi',
                    'urgensi' => 'mendesak',
                ],
                [
                    'title' => 'Air Got Menggenang dan Menimbulkan Jentik Nyamuk',
                    'alt_title' => 'Genangan Air Keruh dan Berbau di Parit Gang',
                    'case_prefix' => 'Penanganan Genangan Parit',
                    'uraian' => 'Air di parit samping permukiman tidak mengalir lancar dan mulai keruh berbau, dikhawatirkan menjadi sarang nyamuk.',
                    'case_desc' => 'Pembongkaran sumbatan parit dan penaburan larvasida bersama tim kebersihan.',
                    'dampak' => 'sedang',
                    'urgensi' => 'sedang',
                ],
            ],
            'jalan' => [
                [
                    'title' => 'Jalan Paving Block Ambles dan Berlubang Cukup Dalam',
                    'alt_title' => 'Permukaan Aspal Gang Mengelupas dan Licin',
                    'case_prefix' => 'Perbaikan Jalan Lingkungan Berlubang',
                    'uraian' => 'Beberapa titik paving block turun cukup dalam akibat sering dilewati kendaraan berat dan tergenang air hujan.',
                    'case_desc' => 'Pembongkaran paving ambles, pemadatan pasir dasar, dan pemasangan ulang perkerasan jalan.',
                    'dampak' => 'sedang',
                    'urgensi' => 'tinggi',
                ],
                [
                    'title' => 'Trotoar Pejalan Kaki Retak dan Tertutup Rumput Liar',
                    'alt_title' => 'Bahu Jalan Rusak Tergerus Aliran Air Hujan',
                    'case_prefix' => 'Perapihan Trotoar & Bahu Jalan',
                    'uraian' => 'Jalur pejalan kaki di sisi jalan utama mengalami keretakan tepi dan ditumbuhi semak liar yang memakan badan jalan.',
                    'case_desc' => 'Pembersihan gulma, penambalan semen tepi trotoar, dan perapihan jalur pejalan kaki.',
                    'dampak' => 'rendah',
                    'urgensi' => 'sedang',
                ],
                [
                    'title' => 'Polisi Tidur Rusak dengan Baut Mencuat ke Permukaan',
                    'alt_title' => 'Marka & Pengaman Tikungan Jalan Memudar',
                    'case_prefix' => 'Perbaikan Perlengkapan Jalan Gang',
                    'uraian' => 'Karet pembatas kecepatan terlepas sebagian dan menyisakan baut besi yang membahayakan ban kendaraan warga.',
                    'case_desc' => 'Pencabutan baut berbahaya dan pemasangan ulang pembatas kecepatan sesuai standar.',
                    'dampak' => 'sedang',
                    'urgensi' => 'tinggi',
                ],
            ],
            'penerangan' => [
                [
                    'title' => 'Lampu Penerangan Jalan Umum (PJU) Padam Total',
                    'alt_title' => 'Tiang PJU Mati Membuat Ruas Gang Gelap Gulita',
                    'case_prefix' => 'Perbaikan PJU Padam',
                    'uraian' => 'Lampu jalan sudah 3 malam berturut-turut tidak menyala sehingga kondisi jalan sangat gelap dan rawan saat malam hari.',
                    'case_desc' => 'Pemeriksaan MCB tiang, penggantian modul lampu LED PJU, dan uji nyala sensor cahaya.',
                    'dampak' => 'sedang',
                    'urgensi' => 'tinggi',
                ],
                [
                    'title' => 'Lampu Jalan Berkedip-Kedip dan Kabel Tiang Kendor',
                    'alt_title' => 'Sensor Otomatis PJU Menyala di Siang Hari',
                    'case_prefix' => 'Pemeliharaan Instalasi Tiang PJU',
                    'uraian' => 'Lampu penerangan berkedip tidak stabil saat malam dan terlihat sambungan kabel di kotak panel sedikit longgar.',
                    'case_desc' => 'Pengencangan terminal kabel, pengecekan photocell, dan penggantian driver lampu.',
                    'dampak' => 'rendah',
                    'urgensi' => 'sedang',
                ],
                [
                    'title' => 'Pencahayaan Area Tikungan Terhalang Ranting Pohon Rimbun',
                    'alt_title' => 'Kap Lampu PJU Kotor & Miring Arah Sorotnya',
                    'case_prefix' => 'Pemangkasan Dahan & Penyetelan PJU',
                    'uraian' => 'Sinar lampu PJU terhalang dedaunan pohon yang terlalu rimbun sehingga sudut tikungan menjadi gelap.',
                    'case_desc' => 'Pemangkasan dahan penghalang dan penyetelan ulang sudut arm lampu PJU.',
                    'dampak' => 'rendah',
                    'urgensi' => 'rendah',
                ],
            ],
            'fasilitas' => [
                [
                    'title' => 'Bangku Taman & Pagar Pembatas Area Terbuka Rusak',
                    'alt_title' => 'Ayunan dan Fasilitas Bermain Anak Perlu Pengelasan',
                    'case_prefix' => 'Perbaikan Fasilitas Taman Warga',
                    'uraian' => 'Beberapa bilah kayu bangku taman patah dan sambungan besi pagar pembatas berkarat sehingga kurang aman bagi anak-anak.',
                    'case_desc' => 'Pengelasan ulang rangka besi, penggantian kayu lapuk, dan pengecatan anti-karat.',
                    'dampak' => 'sedang',
                    'urgensi' => 'sedang',
                ],
                [
                    'title' => 'Atap Pos Ronda Bocor dan Pintu Gudang Balai Warga Macet',
                    'alt_title' => 'Kran Air Bersih Area Fasum Patah & Terus Mengalir',
                    'case_prefix' => 'Perawatan Fasilitas Umum RW/RT',
                    'uraian' => 'Saat hujan deras air menetes ke dalam pos ronda dan instalasi kran air luar mengalami kebocoran.',
                    'case_desc' => 'Penambalan atap pos ronda dan penggantian kran serta pipa saluran air bersih.',
                    'dampak' => 'rendah',
                    'urgensi' => 'sedang',
                ],
                [
                    'title' => 'Papan Informasi Lingkungan & Rambu Gang Roboh',
                    'alt_title' => 'Cermin Tikungan Jalan Pecah Terkena Kendaraan',
                    'case_prefix' => 'Perbaikan Sarana Informasi & Rambu',
                    'uraian' => 'Tiang papan informasi warga miring hampir roboh setelah tertiup angin kencang tadi malam.',
                    'case_desc' => 'Penegakan pondasi tiang dan pemasangan ulang papan informasi lingkungan.',
                    'dampak' => 'rendah',
                    'urgensi' => 'rendah',
                ],
            ],
        ];
    }
}
