<?php

namespace Tests\Feature;

use App\Models\Kasus;
use App\Models\Kategori;
use App\Models\Report;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected Wilayah $rw05;

    protected Wilayah $rw06;

    protected Wilayah $rt01;

    protected Wilayah $rt02OtherRw;

    protected User $adminRt01;

    protected User $adminRw05;

    protected User $wargaRt01;

    protected User $petugasRw05;

    protected Kategori $kategori;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rw05 = Wilayah::create([
            'id' => (string) Str::uuid(),
            'tingkat' => 'rw',
            'nomor' => '05',
            'kelurahan' => 'Sukamaju',
        ]);

        $this->rw06 = Wilayah::create([
            'id' => (string) Str::uuid(),
            'tingkat' => 'rw',
            'nomor' => '06',
            'kelurahan' => 'Sukamaju',
        ]);

        $this->rt01 = Wilayah::create([
            'id' => (string) Str::uuid(),
            'parent_id' => $this->rw05->id,
            'tingkat' => 'rt',
            'nomor' => '01',
            'kelurahan' => 'Sukamaju',
        ]);

        $this->rt02OtherRw = Wilayah::create([
            'id' => (string) Str::uuid(),
            'parent_id' => $this->rw06->id,
            'tingkat' => 'rt',
            'nomor' => '02',
            'kelurahan' => 'Sukamaju',
        ]);

        $this->adminRt01 = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rt01->id,
            'nama' => 'Admin RT 01',
            'email' => 'admin.rt01@tuntas.test',
            'password' => Hash::make('Password#123'),
            'peran' => 'admin_rt',
            'aktif' => true,
        ]);

        $this->adminRw05 = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw05->id,
            'nama' => 'Admin RW 05',
            'email' => 'admin.rw05@tuntas.test',
            'password' => Hash::make('Password#123'),
            'peran' => 'admin_rw',
            'aktif' => true,
        ]);

        $this->wargaRt01 = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rt01->id,
            'nama' => 'Warga Satu',
            'email' => 'warga1@tuntas.test',
            'password' => Hash::make('Password#123'),
            'peran' => 'warga',
            'aktif' => true,
        ]);

        $this->petugasRw05 = User::create([
            'id' => (string) Str::uuid(),
            'wilayah_id' => $this->rw05->id,
            'nama' => 'Petugas Lapangan',
            'email' => 'petugas@tuntas.test',
            'password' => Hash::make('Password#123'),
            'peran' => 'petugas',
            'aktif' => true,
        ]);

        $this->kategori = Kategori::create([
            'id' => (string) Str::uuid(),
            'nama' => 'Drainase',
            'warna_peta' => '#3B82F6',
            'aktif' => true,
        ]);
    }

    public function test_role_middleware_blocks_cross_role_and_inactive_access(): void
    {
        $this->actingAs($this->adminRt01)
            ->get(route('warga.laporan.create'))
            ->assertForbidden();

        $this->actingAs($this->wargaRt01)
            ->get(route('admin-rt.dashboard'))
            ->assertForbidden();

        $this->actingAs($this->wargaRt01)
            ->get(route('admin-rw.dashboard'))
            ->assertForbidden();

        $this->wargaRt01->update(['aktif' => false]);

        $this->actingAs($this->wargaRt01)
            ->get(route('warga.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_rt_and_rw_cannot_assign_non_petugas_or_cross_tenant_cases(): void
    {
        $otherKasus = Kasus::create([
            'id' => (string) Str::uuid(),
            'kode' => 'KAS-202612-OTHER',
            'wilayah_id' => $this->rw06->id,
            'kategori_id' => $this->kategori->id,
            'koordinator_id' => $this->adminRt01->id,
            'judul' => 'Kasus RW Lain',
            'deskripsi' => 'Deskripsi kasus di wilayah RW lain.',
            'prioritas' => 'sedang',
            'status' => 'menunggu',
        ]);

        $reportRt01 = Report::create([
            'id' => (string) Str::uuid(),
            'kode' => 'LAP-202612-0001',
            'pelapor_id' => $this->wargaRt01->id,
            'wilayah_id' => $this->rt01->id,
            'kategori_id' => $this->kategori->id,
            'judul' => 'Saluran mampet',
            'uraian' => 'Saluran air mampet di depan rumah warga.',
            'lokasi_detail' => 'Jl. Mawar No. 1',
            'dampak' => 'sedang',
            'urgensi' => 'tinggi',
            'status_penerimaan' => 'baru',
        ]);

        // Tidak boleh menggabungkan laporan ke kasus milik RW lain
        $this->actingAs($this->adminRt01)
            ->post(route('admin-rt.laporan.verifikasi', $reportRt01), [
                'aksi' => 'terima',
                'tindakan_kasus' => 'gabung_kasus',
                'kasus_id' => $otherKasus->id,
            ])
            ->assertSessionHasErrors('kasus_id');

        $kasusRw05 = Kasus::create([
            'id' => (string) Str::uuid(),
            'kode' => 'KAS-202612-RW05',
            'wilayah_id' => $this->rw05->id,
            'kategori_id' => $this->kategori->id,
            'koordinator_id' => $this->adminRt01->id,
            'judul' => 'Kasus RW 05',
            'deskripsi' => 'Deskripsi kasus di wilayah RW 05.',
            'prioritas' => 'tinggi',
            'status' => 'menunggu',
        ]);

        // Tidak boleh menugaskan akun warga sebagai petugas
        $this->actingAs($this->adminRt01)
            ->post(route('admin-rt.kasus.tugaskan', $kasusRw05), [
                'petugas_id' => $this->wargaRt01->id,
            ])
            ->assertSessionHasErrors('petugas_id');

        $this->actingAs($this->adminRw05)
            ->post(route('admin-rw.kasus.tugaskan', $kasusRw05), [
                'petugas_id' => $this->wargaRt01->id,
            ])
            ->assertSessionHasErrors('petugas_id');
    }

    public function test_csv_export_sanitizes_formula_injection_payloads(): void
    {
        Report::create([
            'id' => (string) Str::uuid(),
            'kode' => 'LAP-202612-CSV1',
            'pelapor_id' => $this->wargaRt01->id,
            'wilayah_id' => $this->rt01->id,
            'kategori_id' => $this->kategori->id,
            'judul' => '=cmd|"/C calc"!A0',
            'uraian' => 'Uraian laporan untuk pengujian sanitasi CSV.',
            'lokasi_detail' => '+SUM(A1:A2)',
            'dampak' => 'sedang',
            'urgensi' => 'sedang',
            'status_penerimaan' => 'baru',
        ]);

        $responseRt = $this->actingAs($this->adminRt01)
            ->get(route('admin-rt.analitik.export'));

        $responseRt->assertOk();
        $csvRt = $responseRt->streamedContent();
        $this->assertStringContainsString("'=cmd|", $csvRt);
        $this->assertStringContainsString("'+SUM(A1:A2)", $csvRt);

        $responseRw = $this->actingAs($this->adminRw05)
            ->get(route('admin-rw.analitik.index', ['export' => 'csv']));

        $responseRw->assertOk();
        $csvRw = $responseRw->streamedContent();
        $this->assertStringContainsString("'=cmd|", $csvRw);
    }

    public function test_import_warga_blank_password_does_not_use_weak_default_password(): void
    {
        $csv = "nama,email,telepon,alamat,password\n"
            ."Budi Aman,budi.aman@tuntas.test,08123456789,Jl. Melati,\n";

        $file = UploadedFile::fake()->createWithContent('warga.csv', $csv);

        $this->actingAs($this->adminRt01)
            ->post(route('admin-rt.warga.import'), ['file' => $file])
            ->assertRedirect(route('admin-rt.warga.index'));

        $importedUser = User::where('email', 'budi.aman@tuntas.test')->firstOrFail();
        $this->assertFalse(Hash::check('password', $importedUser->password));
    }

    public function test_http_security_headers_are_present(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
