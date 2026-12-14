<?php

namespace Tests\Feature;

use App\Models\Kasus;
use App\Models\Kategori;
use App\Models\Pengumuman;
use App\Models\Report;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
                'password' => 'passwordbaru123',
                'password_confirmation' => 'passwordbaru123',
            ])
            ->assertRedirect(route('admin-rt.profil.index'));

        $this->adminRt->refresh();
        $this->assertTrue(Hash::check('passwordbaru123', $this->adminRt->password));
    }
}
