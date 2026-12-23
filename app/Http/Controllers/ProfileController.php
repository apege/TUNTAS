<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Aturan validasi ketat untuk unggahan foto profil di seluruh peran.
     *
     * @return array<int, string>
     */
    public static function fotoProfilRules(): array
    {
        return [
            'nullable',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp',
            'extensions:jpg,jpeg,png,webp',
            'max:2048',
        ];
    }

    /**
     * Pesan error validasi foto profil dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public static function fotoProfilMessages(): array
    {
        return [
            'foto_profil.file' => 'Foto profil tidak valid.',
            'foto_profil.image' => 'Foto profil harus berupa file gambar.',
            'foto_profil.mimes' => 'Foto profil harus berformat JPG, PNG, atau WebP.',
            'foto_profil.mimetypes' => 'Tipe file foto profil tidak valid. Hanya JPG, PNG, atau WebP yang diizinkan.',
            'foto_profil.extensions' => 'Ekstensi file foto profil harus .jpg, .jpeg, .png, atau .webp.',
            'foto_profil.max' => 'Ukuran foto profil maksimal 2 MB.',
        ];
    }

    /**
     * Simpan atau hapus foto profil pengguna dengan aman.
     */
    public static function syncFotoProfil(Request $request, User $user): ?string
    {
        $fotoProfilPath = $user->foto_profil;

        if ($request->hasFile('foto_profil')) {
            if (! empty($fotoProfilPath) && Storage::disk('public')->exists($fotoProfilPath)) {
                Storage::disk('public')->delete($fotoProfilPath);
            }

            return $request->file('foto_profil')->store('profil-pengguna', 'public');
        }

        if ($request->boolean('hapus_foto_profil')) {
            if (! empty($fotoProfilPath) && Storage::disk('public')->exists($fotoProfilPath)) {
                Storage::disk('public')->delete($fotoProfilPath);
            }

            return null;
        }

        return $fotoProfilPath;
    }

    /**
     * Tampilkan halaman Profil Saya untuk Warga atau Petugas.
     */
    public function index(): View
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && in_array($user->peran, ['warga', 'petugas'], true), 403, 'Halaman ini khusus untuk peran Warga atau Petugas.');
        $user->loadMissing(['wilayah.parent']);

        $profil = $this->resolveProfilWarga($user);
        $totalLaporanSaya = Report::where('pelapor_id', $user->id)->count();
        $laporanSelesaiCount = Report::where('pelapor_id', $user->id)
            ->whereHas('kasus', fn ($query) => $query->where('status', 'selesai'))
            ->count();

        $notifikasiData = $this->getNotifikasiWarga($user, limit: 8);

        return view('dashboard.profil_saya', array_merge($profil, [
            'user' => $user,
            'totalLaporanSaya' => $totalLaporanSaya,
            'laporanSelesaiCount' => $laporanSelesaiCount,
            'notifikasis' => $notifikasiData['list'],
            'unreadNotifikasiCount' => $notifikasiData['unread_count'],
        ]));
    }

    /**
     * Perbarui informasi profil, kontak, dan preferensi pemberitahuan warga.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && in_array($user->peran, ['warga', 'petugas'], true), 403, 'Halaman ini khusus untuk peran Warga atau Petugas.');

        $validated = $request->validate([
            'nama' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'telepon' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]*$/'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'notifikasi_aktif' => ['nullable', 'boolean'],
            'foto_profil' => self::fotoProfilRules(),
            'hapus_foto_profil' => ['nullable', 'boolean'],
        ], array_merge([
            'nama.required' => 'Nama lengkap wajib diisi.',
            'nama.min' => 'Nama lengkap minimal terdiri dari 2 karakter.',
            'email.required' => 'Email akun wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'telepon.max' => 'Nomor telepon maksimal 20 karakter.',
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda +, -, atau tanda kurung.',
            'alamat.max' => 'Alamat maksimal 500 karakter.',
        ], self::fotoProfilMessages()));

        $fotoProfilPath = self::syncFotoProfil($request, $user);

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

        $profilRoute = $user->peran === 'petugas' ? 'petugas.profil.index' : 'warga.profil.index';

        return redirect()
            ->route($profilRoute)
            ->with('success', 'Informasi profil dan preferensi pemberitahuan berhasil disimpan.');
    }

    /**
     * Perbarui atau hapus foto profil saja (digunakan pada peran Petugas).
     */
    public function updateFoto(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'foto_profil' => self::fotoProfilRules(),
            'hapus_foto_profil' => ['nullable', 'boolean'],
        ], self::fotoProfilMessages());

        $fotoProfilPath = self::syncFotoProfil($request, $user);

        $user->update([
            'foto_profil' => $fotoProfilPath,
        ]);

        $pesan = $request->boolean('hapus_foto_profil') && ! $request->hasFile('foto_profil')
            ? 'Foto profil berhasil dihapus.'
            : 'Foto profil berhasil diperbarui.';

        return back()->with('success', $pesan);
    }

    /**
     * Perbarui preferensi notifikasi header untuk Warga atau Petugas.
     */
    public function updateNotifikasi(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && in_array($user->peran, ['warga', 'petugas'], true), 403, 'Halaman ini khusus untuk peran Warga atau Petugas.');

        $aktif = $request->boolean('notifikasi_aktif');
        $user->update(['notifikasi_aktif' => $aktif]);

        $pesan = $aktif
            ? 'Notifikasi header berhasil diaktifkan.'
            : 'Notifikasi header berhasil dinonaktifkan.';

        $profilRoute = $user->peran === 'petugas' ? 'petugas.profil.index' : 'warga.profil.index';

        return redirect()->route($profilRoute)->with('success', $pesan);
    }

    /**
     * Aturan validasi kata sandi kuat untuk seluruh peran.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function strongPasswordRules(): array
    {
        return [
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers()->symbols(), 'confirmed'],
        ];
    }

    /**
     * Pesan error validasi kata sandi kuat dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public static function strongPasswordMessages(): array
    {
        return [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.mixed' => 'Kata sandi baru harus mengandung huruf besar dan huruf kecil.',
            'password.numbers' => 'Kata sandi baru harus mengandung minimal satu angka.',
            'password.symbols' => 'Kata sandi baru harus mengandung minimal satu simbol (misal: !@#$%).',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ];
    }

    /**
     * Perbarui kata sandi akun warga dengan verifikasi kata sandi lama.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        abort_unless($user && in_array($user->peran, ['warga', 'petugas'], true), 403, 'Halaman ini khusus untuk peran Warga atau Petugas.');

        $validated = $request->validateWithBag(
            'passwordUpdate',
            self::strongPasswordRules(),
            self::strongPasswordMessages()
        );

        $user->update([
            'password' => $validated['password'],
        ]);

        $profilRoute = $user->peran === 'petugas' ? 'petugas.profil.index' : 'warga.profil.index';

        return redirect()
            ->route($profilRoute)
            ->with('success', 'Kata sandi akun berhasil diperbarui.');
    }

    /**
     * Resolusi identitas warga, inisial avatar, dan hierarki wilayah (RT/RW).
     *
     * @return array{
     *     namaPanggilan: string,
     *     initials: string,
     *     rtNomor: string,
     *     rwNomor: string,
     *     kelurahan: string,
     *     tanggalHariIni: string
     * }
     */
    protected function resolveProfilWarga(User $user): array
    {
        $rtNomor = '02';
        $rwNomor = '05';
        $kelurahan = 'Sukamaju';

        if ($user->wilayah) {
            if ($user->wilayah->tingkat === 'rt') {
                $rtNomor = $user->wilayah->nomor ?? '02';
                $rwNomor = $user->wilayah->parent?->nomor ?? '05';
                $kelurahan = $user->wilayah->parent?->kelurahan ?? $user->wilayah->kelurahan ?? 'Sukamaju';
            } else {
                $rwNomor = $user->wilayah->nomor ?? '05';
                $kelurahan = $user->wilayah->kelurahan ?? 'Sukamaju';
            }
        }

        $namaLengkap = $user->nama ?: 'Warga TUNTAS';
        $parts = preg_split('/\s+/', trim($namaLengkap)) ?: [];
        $namaPanggilan = $parts[0] ?? 'Warga';

        $initials = count($parts) >= 2
            ? strtoupper(substr($parts[0], 0, 1).substr($parts[1], 0, 1))
            : strtoupper(substr($namaLengkap, 0, 2));

        return [
            'namaPanggilan' => $namaPanggilan,
            'initials' => $initials,
            'rtNomor' => $rtNomor,
            'rwNomor' => $rwNomor,
            'kelurahan' => $kelurahan,
            'tanggalHariIni' => now()->locale('id')->isoFormat('dddd, D MMMM Y'),
        ];
    }

    /**
     * Pengambilan notifikasi untuk dropdown topbar.
     *
     * @return array{list: Collection<int, Notifikasi>, unread_count: int}
     */
    protected function getNotifikasiWarga(User $user, int $limit = 8): array
    {
        return Notifikasi::forUser($user, $limit);
    }
}
