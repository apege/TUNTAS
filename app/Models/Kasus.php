<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kasus extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'cases';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'wilayah_id',
        'kategori_id',
        'koordinator_id',
        'judul',
        'deskripsi',
        'prioritas',
        'status',
        'perlu_verifikasi_rw',
        'target_selesai',
        'selesai_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'perlu_verifikasi_rw' => 'boolean',
            'target_selesai' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    /**
     * Relasi ke Wilayah (Tingkat RW).
     */
    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'wilayah_id');
    }

    /**
     * Relasi ke Kategori.
     */
    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    /**
     * Relasi ke Koordinator (Admin penanggung jawab).
     */
    public function koordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'koordinator_id');
    }

    /**
     * Relasi ke Laporan-laporan warga yang digabungkan ke kasus ini.
     */
    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'kasus_id');
    }

    /**
     * Relasi ke Penugasan petugas lapangan untuk kasus ini.
     */
    public function penugasans(): HasMany
    {
        return $this->hasMany(Penugasan::class, 'kasus_id');
    }

    /**
     * Relasi ke Riwayat Review & Konfirmasi kasus ini.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'kasus_id');
    }

    /**
     * Label status kasus yang ramah pengguna.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'menunggu' => 'Menunggu Penanganan',
            'diproses' => 'Sedang Diproses',
            'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
            'selesai' => 'Selesai',
            'dibuka_kembali' => 'Dibuka Kembali',
            default => 'Menunggu',
        };
    }

    /**
     * Styling badge status kasus.
     *
     * @return array{bg: string, text: string, dot: string}
     */
    public function getStatusBadgeAttribute(): array
    {
        return match ($this->status) {
            'diproses' => [
                'bg' => 'bg-[#E0E7FF]',
                'text' => 'text-[#3730A3]',
                'dot' => 'bg-[#4F46E5]',
            ],
            'menunggu_konfirmasi' => [
                'bg' => 'bg-[#EDE9FE]',
                'text' => 'text-[#5B21B6]',
                'dot' => 'bg-[#7C3AED]',
            ],
            'selesai' => [
                'bg' => 'bg-[#DCFCE7]',
                'text' => 'text-[#166534]',
                'dot' => 'bg-[#16A34A]',
            ],
            'dibuka_kembali' => [
                'bg' => 'bg-[#FEE2E2]',
                'text' => 'text-[#B91C1C]',
                'dot' => 'bg-[#DC2626]',
            ],
            default => [
                'bg' => 'bg-[#FEF3C7]',
                'text' => 'text-[#B45309]',
                'dot' => 'bg-[#D97706]',
            ],
        };
    }

    /**
     * Label prioritas kasus.
     */
    public function getPrioritasLabelAttribute(): string
    {
        return match ($this->prioritas) {
            'mendesak' => 'Mendesak',
            'tinggi' => 'Tinggi',
            'sedang' => 'Sedang',
            default => 'Rendah',
        };
    }

    /**
     * Styling badge prioritas kasus.
     *
     * @return array{bg: string, text: string}
     */
    public function getPrioritasBadgeAttribute(): array
    {
        return match ($this->prioritas) {
            'mendesak' => ['bg' => 'bg-[#FEE2E2]', 'text' => 'text-[#B91C1C]'],
            'tinggi' => ['bg' => 'bg-[#FFEDD5]', 'text' => 'text-[#C2410C]'],
            'sedang' => ['bg' => 'bg-[#FEF3C7]', 'text' => 'text-[#B45309]'],
            default => ['bg' => 'bg-[#E8F1EC]', 'text' => 'text-[#245640]'],
        };
    }
}
