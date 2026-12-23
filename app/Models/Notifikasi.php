<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class Notifikasi extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'notifikasis';

    public const UPDATED_AT = null;

    protected $fillable = [
        'penerima_id',
        'laporan_id',
        'kasus_id',
        'pengumuman_id',
        'judul',
        'pesan',
        'dibaca_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dibaca_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke penerima notifikasi (User).
     */
    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'penerima_id');
    }

    /**
     * Relasi ke Laporan terkait (jika ada).
     */
    public function laporan(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'laporan_id');
    }

    /**
     * Relasi ke Kasus terkait (jika ada).
     */
    public function kasus(): BelongsTo
    {
        return $this->belongsTo(Kasus::class, 'kasus_id');
    }

    /**
     * Relasi ke Pengumuman terkait (jika ada).
     */
    public function pengumuman(): BelongsTo
    {
        return $this->belongsTo(Pengumuman::class, 'pengumuman_id');
    }

    /**
     * Cek apakah notifikasi belum dibaca.
     */
    public function isUnread(): bool
    {
        return $this->dibaca_at === null;
    }

    /**
     * Tandai notifikasi sebagai telah dibaca.
     */
    public function markAsRead(): bool
    {
        if ($this->dibaca_at === null) {
            $this->dibaca_at = now();

            return $this->save();
        }

        return true;
    }

    /**
     * Ambil daftar notifikasi terbaru (belum dibaca lebih dulu) dan jumlah belum dibaca milik pengguna.
     *
     * @return array{list: Collection<int, self>, unread_count: int}
     */
    public static function forUser(?User $user, int $limit = 8): array
    {
        if (! $user) {
            return [
                'list' => new Collection,
                'unread_count' => 0,
            ];
        }

        $list = self::where('penerima_id', $user->id)
            ->with(['laporan:id,kode', 'kasus:id,kode', 'pengumuman:id'])
            ->orderByRaw('CASE WHEN dibaca_at IS NULL THEN 0 ELSE 1 END')
            ->latest('created_at')
            ->take($limit)
            ->get();

        $unreadCount = $user->notifikasi_aktif
            ? self::where('penerima_id', $user->id)->whereNull('dibaca_at')->count()
            : 0;

        return [
            'list' => $list,
            'unread_count' => $unreadCount,
        ];
    }

    /**
     * Tentukan URL tujuan saat notifikasi diklik sesuai peran penerima.
     */
    public function resolveTargetUrl(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        return match ($user->peran) {
            'warga' => $this->pengumuman_id
                ? route('warga.pengumuman.index')
                : ($this->laporan_id ? route('warga.laporan.index', array_filter(['q' => $this->laporan?->kode])) : null),
            'petugas' => $this->kasus_id
                ? route('petugas.tugas', array_filter(['q' => $this->kasus?->kode]))
                : null,
            'admin_rt' => $this->laporan_id
                ? route('admin-rt.laporan.index', array_filter(['q' => $this->laporan?->kode]))
                : ($this->kasus_id
                    ? route('admin-rt.kasus.index', array_filter(['q' => $this->kasus?->kode]))
                    : ($this->pengumuman_id ? route('admin-rt.pengumuman.index') : null)),
            'admin_rw' => $this->laporan_id
                ? route('admin-rw.laporan.index', array_filter(['q' => $this->laporan?->kode]))
                : ($this->kasus_id
                    ? route('admin-rw.kasus.index', array_filter(['q' => $this->kasus?->kode]))
                    : ($this->pengumuman_id ? route('admin-rw.pengumuman.index') : null)),
            default => null,
        };
    }
}
