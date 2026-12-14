<?php

namespace Tests\Feature;

use App\Models\Kategori;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class UploadSecurityAndMultiRoleFotoTest extends TestCase
{
    use RefreshDatabase;

    private function createWilayahTree(): array
    {
        $rw = Wilayah::create([
            'id' => (string) Str::uuid(),
            'tingkat' => 'rw',
            'nomor' => '05',
            'nama' => 'RW 05',
            'kelurahan' => 'Sukamaju',
        ]);

        $rt = Wilayah::create([
            'id' => (string) Str::uuid(),
            'parent_id' => $rw->id,
            'tingkat' => 'rt',
            'nomor' => '01',
            'nama' => 'RT 01',
            'kelurahan' => 'Sukamaju',
        ]);

        return [$rw, $rt];
    }

    private function makeUser(string $peran, string $wilayahId): User
    {
        return User::create([
            'id' => (string) Str::uuid(),
            'nama' => 'Pengguna '.ucfirst($peran),
            'email' => $peran.'-'.Str::random(6).'@tuntas.test',
            'password' => Hash::make('password123'),
            'peran' => $peran,
            'wilayah_id' => $wilayahId,
            'status' => 'aktif',
        ]);
    }

    public function test_warga_profile_photo_rejects_pdf_php_svg_double_extension_and_oversized_file(): void
    {
        Storage::fake('public');
        [, $rt] = $this->createWilayahTree();

        $warga = $this->makeUser('warga', $rt->id);

        $badFiles = [
            UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('shell.php', 10, 'application/x-httpd-php'),
            UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml'),
            UploadedFile::fake()->create('shell.jpg.php', 10, 'image/jpeg'),
            UploadedFile::fake()->image('besar.jpg')->size(2049),
        ];

        foreach ($badFiles as $badFile) {
            $response = $this->actingAs($warga)
                ->from(route('warga.profil.index'))
                ->put(route('warga.profil.update'), [
                    'nama' => $warga->nama,
                    'email' => $warga->email,
                    'foto_profil' => $badFile,
                ]);

            $response->assertSessionHasErrors('foto_profil');
        }

        $this->assertNull($warga->fresh()->foto_profil);
    }

    public function test_warga_report_photo_rejects_pdf_php_svg_and_oversized_file(): void
    {
        Storage::fake('public');
        [, $rt] = $this->createWilayahTree();

        $warga = $this->makeUser('warga', $rt->id);

        $kategori = Kategori::create([
            'id' => (string) Str::uuid(),
            'kode' => 'SAMP',
            'nama' => 'Sampah',
        ]);

        $badFiles = [
            UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            UploadedFile::fake()->create('script.php', 10, 'text/x-php'),
            UploadedFile::fake()->create('xss.svg', 10, 'image/svg+xml'),
            UploadedFile::fake()->image('terlalu_besar.png')->size(5121),
        ];

        foreach ($badFiles as $badFile) {
            $response = $this->actingAs($warga)
                ->from(route('warga.laporan.create'))
                ->post(route('warga.laporan.store'), [
                    'kategori_id' => $kategori->id,
                    'judul' => 'Tumpukan sampah di sudut jalan',
                    'lokasi_detail' => 'Depan pos ronda RT 01',
                    'dampak' => 'sedang',
                    'urgensi' => 'sedang',
                    'uraian' => 'Tumpukan sampah sudah menumpuk selama tiga hari dan menimbulkan bau tidak sedap.',
                    'foto' => $badFile,
                ]);

            $response->assertSessionHasErrors('foto');
        }
    }

    public function test_admin_rt_can_upload_and_delete_profile_photo(): void
    {
        Storage::fake('public');
        [, $rt] = $this->createWilayahTree();

        $adminRt = $this->makeUser('admin_rt', $rt->id);

        $file = UploadedFile::fake()->image('foto-rt.png', 300, 300)->size(500);

        $this->actingAs($adminRt)
            ->put(route('admin-rt.profil.update'), [
                'nama' => $adminRt->nama,
                'email' => $adminRt->email,
                'foto_profil' => $file,
            ])
            ->assertRedirect(route('admin-rt.profil.index'));

        $path = $adminRt->fresh()->foto_profil;
        $this->assertNotNull($path);
        $this->assertStringNotContainsString('foto-rt.png', $path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($adminRt)
            ->put(route('admin-rt.profil.update'), [
                'nama' => $adminRt->nama,
                'email' => $adminRt->email,
                'hapus_foto_profil' => '1',
            ])
            ->assertRedirect(route('admin-rt.profil.index'));

        $this->assertNull($adminRt->fresh()->foto_profil);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_admin_rw_can_upload_and_delete_profile_photo(): void
    {
        Storage::fake('public');
        [$rw] = $this->createWilayahTree();

        $adminRw = $this->makeUser('admin_rw', $rw->id);

        $file = UploadedFile::fake()->image('foto-rw.jpg', 300, 300)->size(600);

        $this->actingAs($adminRw)
            ->from(route('admin-rw.profil.index'))
            ->put(route('admin-rw.profil.foto'), [
                'foto_profil' => $file,
            ])
            ->assertRedirect(route('admin-rw.profil.index'));

        $path = $adminRw->fresh()->foto_profil;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($adminRw)
            ->from(route('admin-rw.profil.index'))
            ->put(route('admin-rw.profil.foto'), [
                'hapus_foto_profil' => '1',
            ])
            ->assertRedirect(route('admin-rw.profil.index'));

        $this->assertNull($adminRw->fresh()->foto_profil);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_petugas_can_upload_and_delete_profile_photo_and_rejects_bad_file(): void
    {
        Storage::fake('public');
        [$rw] = $this->createWilayahTree();

        $petugas = $this->makeUser('petugas', $rw->id);

        $badFile = UploadedFile::fake()->create('exploit.php', 10, 'application/x-httpd-php');
        $this->actingAs($petugas)
            ->from(route('petugas.dashboard'))
            ->put(route('petugas.profil.foto'), [
                'foto_profil' => $badFile,
            ])
            ->assertSessionHasErrors('foto_profil');

        $goodFile = UploadedFile::fake()->image('foto-petugas.jpg', 250, 250)->size(400);
        $this->actingAs($petugas)
            ->from(route('petugas.dashboard'))
            ->put(route('petugas.profil.foto'), [
                'foto_profil' => $goodFile,
            ])
            ->assertRedirect(route('petugas.dashboard'));

        $path = $petugas->fresh()->foto_profil;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);

        $this->actingAs($petugas)
            ->from(route('petugas.dashboard'))
            ->put(route('petugas.profil.foto'), [
                'hapus_foto_profil' => '1',
            ])
            ->assertRedirect(route('petugas.dashboard'));

        $this->assertNull($petugas->fresh()->foto_profil);
        Storage::disk('public')->assertMissing($path);
    }
}
