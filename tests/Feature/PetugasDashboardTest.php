<?php

namespace Tests\Feature;

use App\Models\Kasus;
use App\Models\Kategori;
use App\Models\Pengumuman;
use App\Models\Penugasan;
use App\Models\Report;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PetugasDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $rw;

    protected Wilayah $rt01;

    protected User $adminRw;

    protected User $warga;

    protected User $petugas;

    protected User $otherPetugas;

    protected Kategori $kategori;

    protected Kasus $kasus;

    protected Penugasan $penugasan;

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
            'nama' => 'Ketua RW 05',
            'email' => 'admin.rw05@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'admin_rw',
            'aktif' => true,
        ]);

        $this->warga = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rt01->id,
            'nama' => 'Siti Aminah',
            'email' => 'siti@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'warga',
            'aktif' => true,
        ]);

        $this->petugas = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw->id,
            'nama' => 'Dedi Petugas',
            'email' => 'petugas@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'petugas',
            'aktif' => true,
        ]);

        $this->otherPetugas = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw->id,
            'nama' => 'Rudi Petugas',
            'email' => 'petugas2@tuntas.id',
            'password' => Hash::make('password'),
            'peran' => 'petugas',
            'aktif' => true,
        ]);

        $this->kategori = Kategori::create([
            'id' => (string) Str::uuid(),
            'nama' => 'Sampah & Kebersihan',
            'ikon' => 'trash',
            'warna_peta' => '#2D6A4F',
            'aktif' => true,
        ]);

        $this->kasus = Kasus::create([
            'id' => (string) Str::uuid(),
            'kode' => 'KAS-202612-PTG1',
            'wilayah_id' => $this->rw->id,
            'kategori_id' => $this->kategori->id,
            'koordinator_id' => $this->adminRw->id,
            'judul' => 'Bak sampah meluap di Gang Melati',
            'deskripsi' => 'Sampah menumpuk sejak pagi hari.',
            'prioritas' => 'tinggi',
            'status' => 'diproses',
        ]);

        Report::create([
            'id' => (string) Str::uuid(),
            'kode' => 'LAP-202612-PTG1',
            'pelapor_id' => $this->warga->id,
            'wilayah_id' => $this->rt01->id,
            'kategori_id' => $this->kategori->id,
            'kasus_id' => $this->kasus->id,
            'judul' => 'Bak sampah penuh',
            'uraian' => 'Mohon segera diangkut oleh petugas.',
            'lokasi_detail' => 'Gang Melati No. 5',
            'latitude' => -6.95850,
            'longitude' => 107.61040,
            'dampak' => 'sedang',
            'urgensi' => 'tinggi',
            'status_penerimaan' => 'diverifikasi',
        ]);

        $this->penugasan = Penugasan::create([
            'id' => (string) Str::uuid(),
            'kasus_id' => $this->kasus->id,
            'petugas_id' => $this->petugas->id,
            'pemberi_tugas_id' => $this->adminRw->id,
            'status' => 'ditugaskan',
            'instruksi' => 'Segera angkut sampah di Gang Melati.',
            'ditugaskan_at' => now(),
        ]);
    }

    public function test_petugas_can_access_dashboard_tugas_riwayat_and_pengumuman(): void
    {
        Pengumuman::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw->id,
            'pembuat_id' => $this->adminRw->id,
            'judul' => 'Kerja Bakti Minggu Pagi',
            'isi' => 'Seluruh warga dan petugas diharap hadir pukul 07.00 WIB.',
            'jenis' => 'kegiatan',
            'status' => 'diterbitkan',
            'terbit_at' => now(),
        ]);

        $this->actingAs($this->petugas)
            ->get(route('petugas.dashboard'))
            ->assertOk()
            ->assertSee('Bak sampah meluap di Gang Melati')
            ->assertSee('petugas-task-modal');

        $this->actingAs($this->petugas)
            ->get(route('petugas.tugas'))
            ->assertOk()
            ->assertSee('Bak sampah meluap di Gang Melati');

        $this->actingAs($this->petugas)
            ->get(route('petugas.riwayat'))
            ->assertOk();

        $this->actingAs($this->petugas)
            ->get(route('petugas.pengumuman.index'))
            ->assertOk()
            ->assertSee('Kerja Bakti Minggu Pagi');
    }

    public function test_petugas_can_accept_start_and_complete_assigned_task_with_progres(): void
    {
        $this->actingAs($this->petugas)
            ->patch(route('petugas.tugas.status', $this->penugasan), [
                'status' => 'diterima',
            ])
            ->assertRedirect();

        $this->penugasan->refresh();
        $this->assertSame('diterima', $this->penugasan->status);
        $this->assertNotNull($this->penugasan->diterima_at);

        $this->actingAs($this->petugas)
            ->patch(route('petugas.tugas.status', $this->penugasan), [
                'status' => 'dikerjakan',
            ])
            ->assertRedirect();

        $this->penugasan->refresh();
        $this->assertSame('dikerjakan', $this->penugasan->status);

        Storage::fake('public');

        // Penyelesaian tanpa foto bukti harus ditolak
        $this->actingAs($this->petugas)
            ->post(route('petugas.tugas.progres', $this->penugasan), [
                'jenis' => 'penyelesaian',
                'catatan' => 'Sampah sudah diangkut bersih dan area sudah disemprot.',
            ])
            ->assertSessionHasErrors('foto');

        $this->actingAs($this->petugas)
            ->post(route('petugas.tugas.progres', $this->penugasan), [
                'jenis' => 'penyelesaian',
                'catatan' => 'Sampah sudah diangkut bersih dan area sudah disemprot.',
                'foto' => UploadedFile::fake()->image('bukti-selesai.jpg'),
            ])
            ->assertRedirect();

        $this->penugasan->refresh();
        $this->kasus->refresh();
        $this->assertSame('selesai', $this->penugasan->status);
        $this->assertNotNull($this->penugasan->selesai_at);
        $this->assertSame('menunggu_konfirmasi', $this->kasus->status);
        $this->assertDatabaseHas('progres', [
            'penugasan_id' => $this->penugasan->id,
            'pencatat_id' => $this->petugas->id,
            'jenis' => 'penyelesaian',
        ]);
    }

    public function test_petugas_cannot_update_other_petugas_task(): void
    {
        $this->actingAs($this->otherPetugas)
            ->patch(route('petugas.tugas.status', $this->penugasan), [
                'status' => 'diterima',
            ])
            ->assertForbidden();

        $this->actingAs($this->otherPetugas)
            ->post(route('petugas.tugas.progres', $this->penugasan), [
                'jenis' => 'pembaruan',
                'catatan' => 'Mencoba ubah tugas petugas lain.',
            ])
            ->assertForbidden();
    }
}
