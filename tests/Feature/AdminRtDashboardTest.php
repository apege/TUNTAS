<?php

namespace Tests\Feature;

use App\Models\Kasus;
use App\Models\Kategori;
use App\Models\Pengumuman;
use App\Models\Report;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminRtDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $rw;

    protected Wilayah $rt01;

    protected User $adminRt;

    protected User $warga;

    protected User $petugas;

    protected Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rw = Wilayah::create([
            'id' => (string) Str::uuid(),
            'tingkat' => 'rw',
            'nomor' => '05',
            'kelurahan' => 'Sukamaju',
        ]);

        $this->rt01 = Wilayah::create([
            'id' => (string) Str::uuid(),
            'parent_id' => $this->rw->id,
            'tingkat' => 'rt',
            'nomor' => '01',
        ]);

        $this->adminRt = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rt01->id,
            'nama' => 'Bambang Sudarsono',
            'email' => 'admin.rt01@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'admin_rt',
            'aktif' => true,
        ]);

        $this->warga = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rt01->id,
            'nama' => 'Siti Aminah',
            'email' => 'warga@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'warga',
            'aktif' => true,
        ]);

        $this->petugas = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw->id,
            'nama' => 'Dedi Iskandar',
            'email' => 'petugas@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'petugas',
            'aktif' => true,
        ]);

        $this->kategori = Kategori::create([
            'id' => (string) Str::uuid(),
            'nama' => 'Sampah',
            'warna_peta' => '#EF4444',
            'aktif' => true,
        ]);
    }

    public function test_guest_cannot_access_admin_rt_dashboard(): void
    {
        $this->get(route('admin-rt.dashboard'))->assertRedirect(route('login'));
    }

    public function test_non_admin_rt_cannot_access_admin_rt_pages(): void
    {
        $this->actingAs($this->warga)
            ->get(route('admin-rt.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_rt_can_view_all_pages(): void
    {
        $this->actingAs($this->adminRt)->get(route('admin-rt.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard RT')
            ->assertSee('Selamat datang, Bambang');

        $this->actingAs($this->adminRt)->get(route('admin-rt.laporan.index'))
            ->assertOk()
            ->assertSee('Laporan Masuk');

        $this->actingAs($this->adminRt)->get(route('admin-rt.kasus.index'))
            ->assertOk()
            ->assertSee('Kelola Kasus');

        $this->actingAs($this->adminRt)->get(route('admin-rt.rekomendasi.index'))
            ->assertOk()
            ->assertSee('Rekomendasi');

        $this->actingAs($this->adminRt)->get(route('admin-rt.peta.index'))
            ->assertOk()
            ->assertSee('Peta Lingkungan');

        $this->actingAs($this->adminRt)->get(route('admin-rt.analitik.index'))
            ->assertOk()
            ->assertSee('Analitik Lingkungan');

        $this->actingAs($this->adminRt)->get(route('admin-rt.analitik.export'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($this->adminRt)->get(route('admin-rt.pengumuman.index'))
            ->assertOk()
            ->assertSee('Pengumuman');

        $this->actingAs($this->adminRt)->get(route('admin-rt.profil.index'))
            ->assertOk()
            ->assertSee('Pengaturan RT');
    }

    public function test_admin_rt_can_verify_report_and_create_kasus(): void
    {
        $report = Report::create([
            'id' => (string) Str::uuid(),
            'kode' => 'LAP-RT-001',
            'pelapor_id' => $this->warga->id,
            'wilayah_id' => $this->rt01->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Sampah Menumpuk di Pos Ronda',
            'uraian' => 'Sampah belum diangkut selama tiga hari.',
            'lokasi_detail' => 'Jl. Mawar No. 10',
            'dampak' => 'sedang',
            'urgensi' => 'tinggi',
            'status_penerimaan' => 'baru',
        ]);

        $this->actingAs($this->adminRt)
            ->post(route('admin-rt.laporan.verifikasi', $report), [
                'aksi' => 'terima',
                'tindakan_kasus' => 'buat_kasus',
                'catatan' => 'Segera diangkut.',
            ])
            ->assertRedirect(route('admin-rt.laporan.index'));

        $report->refresh();
        $this->assertSame('diverifikasi', $report->status_penerimaan);
        $this->assertNotNull($report->kasus_id);
        $this->assertDatabaseHas('reviews', [
            'laporan_id' => $report->id,
            'jenis' => 'verifikasi_rt',
            'keputusan' => 'diterima',
        ]);
    }

    public function test_admin_rt_can_create_kasus_and_assign_petugas(): void
    {
        $this->actingAs($this->adminRt)->post(route('admin-rt.kasus.store'), [
            'judul' => 'Pembersihan Selokan Gang Mawar',
            'deskripsi' => 'Pembersihan endapan lumpur di selokan RT 01.',
            'kategori_id' => $this->kategori->id,
            'prioritas' => 'tinggi',
            'petugas_id' => $this->petugas->id,
            'instruksi' => 'Bawa alat pengeruk.',
        ])->assertRedirect(route('admin-rt.kasus.index'));

        $kasus = Kasus::where('judul', 'Pembersihan Selokan Gang Mawar')->first();
        $this->assertNotNull($kasus);
        $this->assertSame('diproses', $kasus->status);
        $this->assertDatabaseHas('penugasans', [
            'kasus_id' => $kasus->id,
            'petugas_id' => $this->petugas->id,
        ]);
    }

    public function test_admin_rt_can_publish_and_delete_pengumuman(): void
    {
        $this->actingAs($this->adminRt)->post(route('admin-rt.pengumuman.store'), [
            'judul' => 'Kerja Bakti RT 01',
            'jenis' => 'kegiatan',
            'isi' => 'Dimohon kehadiran seluruh warga RT 01 pada Minggu pagi.',
        ])->assertRedirect(route('admin-rt.pengumuman.index'));

        $pengumuman = Pengumuman::where('judul', 'Kerja Bakti RT 01')->first();
        $this->assertNotNull($pengumuman);

        $this->actingAs($this->adminRt)->put(route('admin-rt.pengumuman.update', $pengumuman), [
            'judul' => 'Kerja Bakti RT 01 (Diperbarui)',
            'jenis' => 'imbauan',
            'isi' => 'Jadwal kerja bakti dimajukan menjadi pukul 06.30 WIB.',
        ])->assertRedirect(route('admin-rt.pengumuman.index'));

        $this->assertDatabaseHas('pengumumans', [
            'id' => $pengumuman->id,
            'judul' => 'Kerja Bakti RT 01 (Diperbarui)',
            'jenis' => 'imbauan',
        ]);

        $this->actingAs($this->adminRt)
            ->delete(route('admin-rt.pengumuman.destroy', $pengumuman))
            ->assertRedirect(route('admin-rt.pengumuman.index'));

        $this->assertDatabaseMissing('pengumumans', ['id' => $pengumuman->id]);
    }

    public function test_admin_rt_can_merge_similar_reports_from_rekomendasi(): void
    {
        $lap1 = Report::create([
            'id' => (string) Str::uuid(),
            'kode' => 'LAP-REC-001',
            'pelapor_id' => $this->warga->id,
            'wilayah_id' => $this->rt01->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Sampah di Gang Melati 1',
            'uraian' => 'Tumpukan sampah belum diangkut.',
            'lokasi_detail' => 'Gang Melati',
            'blok' => 'Gang Melati',
            'dampak' => 'sedang',
            'urgensi' => 'tinggi',
            'status_penerimaan' => 'baru',
        ]);

        $lap2 = Report::create([
            'id' => (string) Str::uuid(),
            'kode' => 'LAP-REC-002',
            'pelapor_id' => $this->warga->id,
            'wilayah_id' => $this->rt01->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Sampah di Gang Melati 2',
            'uraian' => 'Bau tidak sedap dari tumpukan sampah.',
            'lokasi_detail' => 'Gang Melati',
            'blok' => 'Gang Melati',
            'dampak' => 'sedang',
            'urgensi' => 'tinggi',
            'status_penerimaan' => 'baru',
        ]);

        $this->actingAs($this->adminRt)
            ->get(route('admin-rt.rekomendasi.index'))
            ->assertOk()
            ->assertSee('LAP-REC-001')
            ->assertSee('LAP-REC-002');

        $this->actingAs($this->adminRt)
            ->post(route('admin-rt.rekomendasi.gabung'), [
                'judul' => 'Penanganan Sampah - Gang Melati',
                'laporan_ids' => [$lap1->id, $lap2->id],
            ])
            ->assertRedirect(route('admin-rt.kasus.index'));

        $lap1->refresh();
        $lap2->refresh();
        $this->assertNotNull($lap1->kasus_id);
        $this->assertSame($lap1->kasus_id, $lap2->kasus_id);
    }

    public function test_admin_rt_can_update_notifications_and_password(): void
    {
        $this->actingAs($this->adminRt)
            ->put(route('admin-rt.profil.notifikasi'), [
                'notifikasi_aktif' => '0',
            ])
            ->assertRedirect(route('admin-rt.profil.index'));

        $this->adminRt->refresh();
        $this->assertFalse($this->adminRt->notifikasi_aktif);

        $this->actingAs($this->adminRt)
            ->put(route('admin-rt.profil.password'), [
                'current_password' => 'password',
                'password' => 'PasswordBaru#123',
                'password_confirmation' => 'PasswordBaru#123',
            ])
            ->assertRedirect(route('admin-rt.profil.index'));

        $this->adminRt->refresh();
        $this->assertTrue(Hash::check('PasswordBaru#123', $this->adminRt->password));
    }

    public function test_admin_rt_can_download_template_and_import_warga_csv(): void
    {
        $this->actingAs($this->adminRt)
            ->get(route('admin-rt.warga.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel; charset=UTF-8');

        $csv = "nama,email,telepon,alamat,password\n"
            ."Andi Wijaya,andi.warga@tuntas.id,08123450001,Jl. Mawar 1,rahasia123\n"
            ."Rina Sari,rina.warga@tuntas.id,08123450002,Jl. Mawar 2,\n";

        $file = UploadedFile::fake()->createWithContent('warga.csv', $csv);

        $this->actingAs($this->adminRt)
            ->post(route('admin-rt.warga.import'), ['file' => $file])
            ->assertRedirect(route('admin-rt.warga.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'andi.warga@tuntas.id',
            'peran' => 'warga',
            'wilayah_id' => $this->rt01->id,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'rina.warga@tuntas.id',
            'peran' => 'warga',
            'wilayah_id' => $this->rt01->id,
        ]);

        // Uji kolom tertukar (email di depan nama) tetap terbaca benar
        $swappedCsv = "email;nama;telepon\n"
            ."tukar.warga@tuntas.id;Tukar Kolom;081299988877\n";
        $swappedFile = UploadedFile::fake()->createWithContent('swapped.csv', $swappedCsv);

        $this->actingAs($this->adminRt)
            ->post(route('admin-rt.warga.import'), ['file' => $swappedFile])
            ->assertRedirect(route('admin-rt.warga.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'tukar.warga@tuntas.id',
            'nama' => 'Tukar Kolom',
        ]);
    }

    public function test_admin_rt_can_promote_warga_to_petugas(): void
    {
        $this->actingAs($this->adminRt)
            ->patch(route('admin-rt.warga.promote-petugas', $this->warga))
            ->assertRedirect(route('admin-rt.warga.index'));

        $this->warga->refresh();
        $this->assertSame('petugas', $this->warga->peran);
        $this->assertSame($this->rt01->parent_id, $this->warga->wilayah_id);
        $this->assertTrue((bool) $this->warga->aktif);
    }

    public function test_admin_rt_can_manage_and_promote_petugas(): void
    {
        $this->actingAs($this->adminRt)
            ->get(route('admin-rt.petugas.index'))
            ->assertOk()
            ->assertSee('Kelola Petugas')
            ->assertSee($this->petugas->nama);

        // Tambah petugas baru lewat halaman Kelola Petugas
        $this->actingAs($this->adminRt)->post(route('admin-rt.petugas.store'), [
            'nama' => 'Petugas Baru RT',
            'email' => 'petugas.rt.baru@tuntas.id',
            'telepon' => '081234500099',
        ])->assertRedirect(route('admin-rt.petugas.index'));

        $petugasBaru = User::where('email', 'petugas.rt.baru@tuntas.id')->first();
        $this->assertNotNull($petugasBaru);
        $this->assertSame('petugas', $petugasBaru->peran);
        $this->assertSame($this->rw->id, $petugasBaru->wilayah_id);

        // Angkat warga RT menjadi petugas dari modal halaman Kelola Petugas
        $this->actingAs($this->adminRt)->post(route('admin-rt.petugas.promote'), [
            'warga_id' => $this->warga->id,
        ])->assertRedirect(route('admin-rt.petugas.index'));

        $this->warga->refresh();
        $this->assertSame('petugas', $this->warga->peran);
        $this->assertSame($this->rw->id, $this->warga->wilayah_id);

        // Nonaktifkan petugas
        $this->actingAs($this->adminRt)
            ->patch(route('admin-rt.petugas.toggle', $petugasBaru))
            ->assertRedirect(route('admin-rt.petugas.index'));

        $petugasBaru->refresh();
        $this->assertFalse((bool) $petugasBaru->aktif);
    }

    public function test_admin_rt_cannot_manage_cross_tenant_petugas_or_other_rt_warga(): void
    {
        $otherRw = Wilayah::create([
            'id' => (string) Str::uuid(),
            'tingkat' => 'rw',
            'nomor' => '09',
            'kelurahan' => 'Sukamaju',
        ]);
        $otherRt = Wilayah::create([
            'id' => (string) Str::uuid(),
            'parent_id' => $this->rw->id,
            'tingkat' => 'rt',
            'nomor' => '02',
        ]);

        $foreignPetugas = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $otherRw->id,
            'nama' => 'Petugas RW Sebelah',
            'email' => 'petugas.rw09@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'petugas',
            'aktif' => true,
        ]);
        $otherRtWarga = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $otherRt->id,
            'nama' => 'Warga RT 02',
            'email' => 'warga.rt02@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'warga',
            'aktif' => true,
        ]);

        $this->actingAs($this->adminRt)
            ->patch(route('admin-rt.petugas.toggle', $foreignPetugas))
            ->assertForbidden();

        $this->actingAs($this->adminRt)
            ->post(route('admin-rt.petugas.promote'), [
                'warga_id' => $otherRtWarga->id,
            ])
            ->assertNotFound();
    }

    public function test_admin_rt_can_assign_multiple_petugas_and_sync_assignments(): void
    {
        $petugas2 = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw->id,
            'nama' => 'Petugas Lapangan 2',
            'email' => 'petugas2.rt01@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'petugas',
            'aktif' => true,
        ]);

        $petugas3 = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw->id,
            'nama' => 'Petugas Lapangan 3',
            'email' => 'petugas3.rt01@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'petugas',
            'aktif' => true,
        ]);

        $this->actingAs($this->adminRt)->post(route('admin-rt.kasus.store'), [
            'judul' => 'Pembersihan Drainase Tim Gabungan',
            'deskripsi' => 'Penanganan saluran tersumbat butuh lebih dari satu petugas.',
            'kategori_id' => $this->kategori->id,
            'prioritas' => 'tinggi',
            'petugas_ids' => [$this->petugas->id, $petugas2->id],
            'instruksi' => 'Koordinasi tim di lapangan.',
        ])->assertRedirect(route('admin-rt.kasus.index'));

        $kasus = Kasus::where('judul', 'Pembersihan Drainase Tim Gabungan')->first();
        $this->assertNotNull($kasus);

        $this->assertDatabaseHas('penugasans', [
            'kasus_id' => $kasus->id,
            'petugas_id' => $this->petugas->id,
            'status' => 'ditugaskan',
        ]);
        $this->assertDatabaseHas('penugasans', [
            'kasus_id' => $kasus->id,
            'petugas_id' => $petugas2->id,
            'status' => 'ditugaskan',
        ]);

        $this->actingAs($this->adminRt)->post(route('admin-rt.kasus.tugaskan', $kasus), [
            'petugas_ids' => [$petugas2->id, $petugas3->id],
            'instruksi' => 'Update tim lapangan.',
        ])->assertRedirect();

        $this->assertDatabaseHas('penugasans', [
            'kasus_id' => $kasus->id,
            'petugas_id' => $this->petugas->id,
            'status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('penugasans', [
            'kasus_id' => $kasus->id,
            'petugas_id' => $petugas2->id,
            'status' => 'ditugaskan',
            'instruksi' => 'Update tim lapangan.',
        ]);
        $this->assertDatabaseHas('penugasans', [
            'kasus_id' => $kasus->id,
            'petugas_id' => $petugas3->id,
            'status' => 'ditugaskan',
            'instruksi' => 'Update tim lapangan.',
        ]);
    }

    public function test_admin_rt_can_edit_warga(): void
    {
        $this->actingAs($this->adminRt)->put(route('admin-rt.warga.update', $this->warga), [
            'nama' => 'Siti Aminah (Diperbarui)',
            'email' => $this->warga->email,
            'telepon' => '081299998888',
            'alamat' => 'Jl. Melati No. 99',
        ])->assertRedirect(route('admin-rt.warga.index'));

        $this->warga->refresh();
        $this->assertSame('Siti Aminah (Diperbarui)', $this->warga->nama);
        $this->assertSame('081299998888', $this->warga->telepon);
        $this->assertSame('Jl. Melati No. 99', $this->warga->alamat);
    }
}
