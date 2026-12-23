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

class AdminRwDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $rw;

    protected Wilayah $rt01;

    protected User $adminRw;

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

        $this->adminRw = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw->id,
            'nama' => 'Hendro Prasetyo',
            'email' => 'admin.rw@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'admin_rw',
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
            'nama' => 'Kebersihan & Sampah',
            'warna_peta' => '#EF4444',
            'aktif' => true,
        ]);
    }

    public function test_guest_cannot_access_admin_rw_dashboard(): void
    {
        $this->get(route('admin-rw.dashboard'))->assertRedirect(route('login'));
    }

    public function test_non_admin_rw_cannot_access_admin_rw_pages(): void
    {
        $this->actingAs($this->warga)
            ->get(route('admin-rw.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_rw_can_view_all_pages(): void
    {
        $this->actingAs($this->adminRw)->get(route('admin-rw.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard RW')
            ->assertSee('Selamat datang, Hendro');

        $this->actingAs($this->adminRw)->get(route('admin-rw.laporan.index'))
            ->assertOk()
            ->assertSee('Laporan Masuk');

        $this->actingAs($this->adminRw)->get(route('admin-rw.kasus.index'))
            ->assertOk()
            ->assertSee('Kelola Kasus');

        $this->actingAs($this->adminRw)->get(route('admin-rw.peta.index'))
            ->assertOk()
            ->assertSee('Peta Lingkungan');

        $this->actingAs($this->adminRw)->get(route('admin-rw.pengumuman.index'))
            ->assertOk()
            ->assertSee('Pengumuman');

        $this->actingAs($this->adminRw)->get(route('admin-rw.profil.index'))
            ->assertOk()
            ->assertSee('Profil Saya');
    }

    public function test_admin_rw_can_verify_report_and_create_kasus(): void
    {
        $report = Report::create([
            'id' => (string) Str::uuid(),
            'kode' => 'LAP-RW-001',
            'pelapor_id' => $this->warga->id,
            'wilayah_id' => $this->rt01->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Tumpukan Sampah di Ujung Gang',
            'uraian' => 'Sampah menumpuk sejak 2 hari lalu dan perlu diangkut segera.',
            'lokasi_detail' => 'Jl. Mawar Ujung',
            'dampak' => 'sedang',
            'urgensi' => 'tinggi',
            'status_penerimaan' => 'baru',
        ]);

        $response = $this->actingAs($this->adminRw)
            ->post(route('admin-rw.laporan.verifikasi', $report), [
                'aksi' => 'terima',
                'tindakan_kasus' => 'buat_kasus',
                'catatan' => 'Segera ditindaklanjuti bersama petugas.',
            ]);

        $response->assertRedirect(route('admin-rw.laporan.index'));
        $report->refresh();
        $this->assertSame('diverifikasi', $report->status_penerimaan);
        $this->assertNotNull($report->kasus_id);
    }

    public function test_admin_rw_can_create_kasus_and_assign_petugas(): void
    {
        $this->actingAs($this->adminRw)->post(route('admin-rw.kasus.store'), [
            'judul' => 'Normalisasi Drainase Lintas RT',
            'deskripsi' => 'Pembersihan saluran air utama antara RT 01 dan RT 02.',
            'kategori_id' => $this->kategori->id,
            'prioritas' => 'tinggi',
            'petugas_id' => $this->petugas->id,
            'instruksi' => 'Bawa peralatan keruk saluran.',
        ])->assertRedirect(route('admin-rw.kasus.index'));

        $kasus = Kasus::where('judul', 'Normalisasi Drainase Lintas RT')->first();
        $this->assertNotNull($kasus);
        $this->assertSame('diproses', $kasus->status);
        $this->assertDatabaseHas('penugasans', [
            'kasus_id' => $kasus->id,
            'petugas_id' => $this->petugas->id,
        ]);
    }

    public function test_admin_rw_can_publish_and_delete_pengumuman(): void
    {
        $this->actingAs($this->adminRw)->post(route('admin-rw.pengumuman.store'), [
            'judul' => 'Kerja Bakti Serentak RW 05',
            'jenis' => 'kegiatan',
            'isi' => 'Dimohon kehadiran seluruh warga pada hari Minggu pukul 07.00 WIB.',
        ])->assertRedirect(route('admin-rw.pengumuman.index'));

        $pengumuman = Pengumuman::where('judul', 'Kerja Bakti Serentak RW 05')->first();
        $this->assertNotNull($pengumuman);

        $this->actingAs($this->adminRw)->put(route('admin-rw.pengumuman.update', $pengumuman), [
            'judul' => 'Kerja Bakti Serentak RW 05 (Revisi)',
            'jenis' => 'darurat',
            'isi' => 'Wajib membawa alat kebersihan masing-masing.',
        ])->assertRedirect(route('admin-rw.pengumuman.index'));

        $this->assertDatabaseHas('pengumumans', [
            'id' => $pengumuman->id,
            'judul' => 'Kerja Bakti Serentak RW 05 (Revisi)',
            'jenis' => 'darurat',
        ]);

        $this->actingAs($this->adminRw)
            ->delete(route('admin-rw.pengumuman.destroy', $pengumuman))
            ->assertRedirect(route('admin-rw.pengumuman.index'));

        $this->assertDatabaseMissing('pengumumans', ['id' => $pengumuman->id]);
    }

    public function test_admin_rw_can_manage_and_promote_petugas(): void
    {
        $this->actingAs($this->adminRw)
            ->get(route('admin-rw.petugas.index'))
            ->assertOk()
            ->assertSee($this->petugas->nama);

        // Tambah petugas baru
        $this->actingAs($this->adminRw)->post(route('admin-rw.petugas.store'), [
            'nama' => 'Petugas Baru RW',
            'email' => 'petugas.baru@tuntas.id',
            'telepon' => '081234560000',
        ])->assertRedirect(route('admin-rw.petugas.index'));

        $petugasBaru = User::where('email', 'petugas.baru@tuntas.id')->first();
        $this->assertNotNull($petugasBaru);
        $this->assertSame('petugas', $petugasBaru->peran);
        $this->assertSame($this->adminRw->wilayah_id, $petugasBaru->wilayah_id);

        // Angkat warga menjadi petugas
        $this->actingAs($this->adminRw)->post(route('admin-rw.petugas.promote'), [
            'warga_id' => $this->warga->id,
        ])->assertRedirect(route('admin-rw.petugas.index'));

        $this->warga->refresh();
        $this->assertSame('petugas', $this->warga->peran);
        $this->assertSame($this->adminRw->wilayah_id, $this->warga->wilayah_id);

        // Nonaktifkan petugas
        $this->actingAs($this->adminRw)
            ->patch(route('admin-rw.petugas.toggle', $petugasBaru))
            ->assertRedirect(route('admin-rw.petugas.index'));

        $petugasBaru->refresh();
        $this->assertFalse((bool) $petugasBaru->aktif);
    }

    public function test_admin_rw_can_promote_warga_from_warga_page(): void
    {
        $this->actingAs($this->adminRw)
            ->patch(route('admin-rw.warga.promote-petugas', $this->warga))
            ->assertRedirect(route('admin-rw.warga.index'));

        $this->warga->refresh();
        $this->assertSame('petugas', $this->warga->peran);
        $this->assertSame($this->adminRw->wilayah_id, $this->warga->wilayah_id);
        $this->assertTrue((bool) $this->warga->aktif);
    }
}
