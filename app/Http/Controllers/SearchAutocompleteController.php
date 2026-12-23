<?php

namespace App\Http\Controllers;

use App\Models\Kasus;
use App\Models\Pengumuman;
use App\Models\Penugasan;
use App\Models\Report;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SearchAutocompleteController extends Controller
{
    /**
     * Kembalikan saran autocomplete pencarian sesuai peran pengguna yang login.
     */
    public function index(Request $request): JsonResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return response()->json(['items' => []], 401);
        }

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 1) {
            return response()->json(['items' => []]);
        }

        $items = match ($user->peran) {
            'warga' => $this->suggestionsWarga($user, $q),
            'petugas' => $this->suggestionsPetugas($user, $q),
            'admin_rt' => $this->suggestionsAdminRt($user, $q),
            'admin_rw' => $this->suggestionsAdminRw($user, $q),
            default => [],
        };

        return response()->json([
            'items' => array_slice($items, 0, 8),
        ]);
    }

    /**
     * Saran pencarian untuk Warga: laporan pribadi dan pengumuman wilayah.
     *
     * @return list<array{type: string, badge: string, title: string, subtitle: string, url: string, query: string}>
     */
    protected function suggestionsWarga(User $user, string $q): array
    {
        $items = [];

        $reports = Report::where('pelapor_id', $user->id)
            ->where(function ($query) use ($q): void {
                $query->where('judul', 'like', "%{$q}%")
                    ->orWhere('kode', 'like', "%{$q}%")
                    ->orWhere('lokasi_detail', 'like', "%{$q}%");
            })
            ->latest()
            ->limit(5)
            ->get();

        foreach ($reports as $lap) {
            $items[] = [
                'type' => 'laporan',
                'badge' => 'Laporan',
                'title' => $lap->judul,
                'subtitle' => $lap->kode.' • '.($lap->lokasi_detail ?: 'Lokasi tidak dicantumkan'),
                'url' => route('warga.laporan.index', ['q' => $lap->kode]),
                'query' => $lap->kode,
            ];
        }

        $wilayahIds = $this->resolveWargaWilayahIds($user);
        $pengumumans = Pengumuman::diterbitkan()
            ->when(! empty($wilayahIds), fn ($query) => $query->untukWilayah($wilayahIds))
            ->where(function ($query) use ($q): void {
                $query->where('judul', 'like', "%{$q}%")
                    ->orWhere('isi', 'like', "%{$q}%");
            })
            ->latest('terbit_at')
            ->limit(3)
            ->get();

        foreach ($pengumumans as $p) {
            $items[] = [
                'type' => 'pengumuman',
                'badge' => 'Pengumuman',
                'title' => $p->judul,
                'subtitle' => $p->jenis_badge['label'] ?? 'Info',
                'url' => route('warga.pengumuman.index', ['q' => $p->judul]),
                'query' => $p->judul,
            ];
        }

        return $items;
    }

    /**
     * Saran pencarian untuk Petugas: tugas aktif dan riwayat pekerjaan.
     *
     * @return list<array{type: string, badge: string, title: string, subtitle: string, url: string, query: string}>
     */
    protected function suggestionsPetugas(User $user, string $q): array
    {
        $items = [];

        $penugasans = Penugasan::where('petugas_id', $user->id)
            ->with(['kasus.wilayah'])
            ->where(function ($query) use ($q): void {
                $query->where('instruksi', 'like', "%{$q}%")
                    ->orWhereHas('kasus', function ($kasusQ) use ($q): void {
                        $kasusQ->where('judul', 'like', "%{$q}%")
                            ->orWhere('kode', 'like', "%{$q}%")
                            ->orWhere('deskripsi', 'like', "%{$q}%");
                    });
            })
            ->latest('ditugaskan_at')
            ->limit(6)
            ->get();

        foreach ($penugasans as $tugas) {
            $kasus = $tugas->kasus;
            $isSelesai = $tugas->status === 'selesai';
            $kode = $kasus?->kode ?? $q;

            $items[] = [
                'type' => $isSelesai ? 'riwayat' : 'tugas',
                'badge' => $isSelesai ? 'Riwayat' : 'Tugas',
                'title' => $kasus?->judul ?? 'Penugasan Lapangan',
                'subtitle' => $kode.' • '.ucfirst(str_replace('_', ' ', $tugas->status)),
                'url' => route($isSelesai ? 'petugas.riwayat' : 'petugas.tugas', ['q' => $kode]),
                'query' => $kode,
            ];
        }

        return $items;
    }

    /**
     * Saran pencarian untuk Admin RT: laporan RT, kasus RT, dan data warga RT.
     *
     * @return list<array{type: string, badge: string, title: string, subtitle: string, url: string, query: string}>
     */
    protected function suggestionsAdminRt(User $user, string $q): array
    {
        $items = [];
        $rtWilayah = $user->wilayah;
        if (! $rtWilayah || $rtWilayah->tingkat !== 'rt') {
            $rtWilayah = Wilayah::where('tingkat', 'rt')->first();
        }
        $rtId = $rtWilayah?->id;
        $rwId = $rtWilayah?->parent_id;

        if ($rtId) {
            $reports = Report::where('wilayah_id', $rtId)
                ->where(function ($query) use ($q): void {
                    $query->where('judul', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%")
                        ->orWhere('lokasi_detail', 'like', "%{$q}%");
                })
                ->latest()
                ->limit(4)
                ->get();

            foreach ($reports as $lap) {
                $items[] = [
                    'type' => 'laporan',
                    'badge' => 'Laporan',
                    'title' => $lap->judul,
                    'subtitle' => $lap->kode.' • '.($lap->lokasi_detail ?: 'RT '.$rtWilayah?->nomor),
                    'url' => route('admin-rt.laporan.index', ['q' => $lap->kode]),
                    'query' => $lap->kode,
                ];
            }

            $kasusList = Kasus::where(function ($query) use ($rtId, $user): void {
                $query->whereHas('reports', fn ($r) => $r->where('wilayah_id', $rtId))
                    ->orWhere('koordinator_id', $user->id);
            })
                ->where(function ($query) use ($q): void {
                    $query->where('judul', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%");
                })
                ->latest()
                ->limit(3)
                ->get();

            foreach ($kasusList as $kasus) {
                $items[] = [
                    'type' => 'kasus',
                    'badge' => 'Kasus',
                    'title' => $kasus->judul,
                    'subtitle' => $kasus->kode.' • '.ucfirst(str_replace('_', ' ', $kasus->status)),
                    'url' => route('admin-rt.kasus.index', ['q' => $kasus->kode]),
                    'query' => $kasus->kode,
                ];
            }

            $wargaList = User::where('peran', 'warga')
                ->where('wilayah_id', $rtId)
                ->where(function ($query) use ($q): void {
                    $query->where('nama', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                })
                ->orderBy('nama')
                ->limit(3)
                ->get();

            foreach ($wargaList as $warga) {
                $items[] = [
                    'type' => 'warga',
                    'badge' => 'Warga',
                    'title' => $warga->nama,
                    'subtitle' => $warga->email,
                    'url' => route('admin-rt.warga.index', ['q' => $warga->nama]),
                    'query' => $warga->nama,
                ];
            }

            $allowedWilayah = array_values(array_filter([$rtId, $rwId]));
            $petugasList = User::where('peran', 'petugas')
                ->whereIn('wilayah_id', $allowedWilayah)
                ->where(function ($query) use ($q): void {
                    $query->where('nama', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                })
                ->orderBy('nama')
                ->limit(3)
                ->get();

            foreach ($petugasList as $petugas) {
                $items[] = [
                    'type' => 'petugas',
                    'badge' => 'Petugas',
                    'title' => $petugas->nama,
                    'subtitle' => $petugas->email,
                    'url' => route('admin-rt.petugas.index', ['q' => $petugas->nama]),
                    'query' => $petugas->nama,
                ];
            }
        }

        return $items;
    }

    /**
     * Saran pencarian untuk Admin RW: laporan RW, kasus RW, dan petugas RW.
     *
     * @return list<array{type: string, badge: string, title: string, subtitle: string, url: string, query: string}>
     */
    protected function suggestionsAdminRw(User $user, string $q): array
    {
        $items = [];
        $rwWilayah = $user->wilayah;
        if (! $rwWilayah || $rwWilayah->tingkat !== 'rw') {
            $rwWilayah = Wilayah::where('tingkat', 'rw')->first();
        }
        $rwId = $rwWilayah?->id;
        $rtIds = $rwId
            ? Wilayah::where('parent_id', $rwId)->where('tingkat', 'rt')->pluck('id')->all()
            : [];

        if (! empty($rtIds)) {
            $reports = Report::whereIn('wilayah_id', $rtIds)
                ->where(function ($query) use ($q): void {
                    $query->where('judul', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%")
                        ->orWhere('lokasi_detail', 'like', "%{$q}%");
                })
                ->latest()
                ->limit(4)
                ->get();

            foreach ($reports as $lap) {
                $items[] = [
                    'type' => 'laporan',
                    'badge' => 'Laporan',
                    'title' => $lap->judul,
                    'subtitle' => $lap->kode.' • '.($lap->lokasi_detail ?: 'Wilayah RW'),
                    'url' => route('admin-rw.laporan.index', ['q' => $lap->kode]),
                    'query' => $lap->kode,
                ];
            }
        }

        if ($rwId) {
            $kasusList = Kasus::where('wilayah_id', $rwId)
                ->where(function ($query) use ($q): void {
                    $query->where('judul', 'like', "%{$q}%")
                        ->orWhere('kode', 'like', "%{$q}%");
                })
                ->latest()
                ->limit(3)
                ->get();

            foreach ($kasusList as $kasus) {
                $items[] = [
                    'type' => 'kasus',
                    'badge' => 'Kasus',
                    'title' => $kasus->judul,
                    'subtitle' => $kasus->kode.' • '.ucfirst(str_replace('_', ' ', $kasus->status)),
                    'url' => route('admin-rw.kasus.index', ['q' => $kasus->kode]),
                    'query' => $kasus->kode,
                ];
            }

            $petugasList = User::where('peran', 'petugas')
                ->where(function ($query) use ($rwId, $rtIds): void {
                    $query->where('wilayah_id', $rwId);
                    if (! empty($rtIds)) {
                        $query->orWhereIn('wilayah_id', $rtIds);
                    }
                })
                ->where(function ($query) use ($q): void {
                    $query->where('nama', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                })
                ->orderBy('nama')
                ->limit(3)
                ->get();

            foreach ($petugasList as $petugas) {
                $items[] = [
                    'type' => 'petugas',
                    'badge' => 'Petugas',
                    'title' => $petugas->nama,
                    'subtitle' => $petugas->email,
                    'url' => route('admin-rw.petugas.index', ['q' => $petugas->nama]),
                    'query' => $petugas->nama,
                ];
            }
        }

        return $items;
    }

    /**
     * Resolusi daftar ID wilayah RT dan RW induk milik warga.
     *
     * @return list<string>
     */
    protected function resolveWargaWilayahIds(User $user): array
    {
        $ids = [];
        $wilayah = $user->wilayah;

        if ($wilayah) {
            $ids[] = $wilayah->id;
            if ($wilayah->parent_id) {
                $ids[] = $wilayah->parent_id;
            }
        }

        return array_values(array_unique($ids));
    }
}
