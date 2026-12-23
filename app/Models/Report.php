<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class Report extends Model
{
    use HasFactory, HasUuids;

    /**
     * Titik pusat koordinat peta default (Area Kelurahan Sukamaju).
     */
    public const DEFAULT_CENTER_LAT = -6.95839;

    public const DEFAULT_CENTER_LNG = 107.61025;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'reports';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode',
        'pelapor_id',
        'wilayah_id',
        'kategori_id',
        'kasus_id',
        'judul',
        'uraian',
        'lokasi_detail',
        'blok',
        'latitude',
        'longitude',
        'dampak',
        'urgensi',
        'status_penerimaan',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
        ];
    }

    /**
     * Relasi ke Pelapor (User).
     */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pelapor_id');
    }

    /**
     * Relasi ke Wilayah (Tingkat RT).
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
     * Relasi ke Kasus Terkait.
     */
    public function kasus(): BelongsTo
    {
        return $this->belongsTo(Kasus::class, 'kasus_id');
    }

    /**
     * Relasi ke Lampiran Foto Laporan.
     */
    public function lampirans(): HasMany
    {
        return $this->hasMany(Lampiran::class, 'laporan_id');
    }

    /**
     * Relasi ke Riwayat Review / Verifikasi & Konfirmasi Warga.
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'laporan_id');
    }

    /**
     * Scope laporan milik pelapor tertentu.
     */
    public function scopeMilikPelapor(Builder $query, string $userId): Builder
    {
        return $query->where('pelapor_id', $userId);
    }

    /**
     * Scope filter status gabungan (status penerimaan laporan + status kasus) yang ramah bagi warga.
     */
    public function scopeFilterStatus(Builder $query, string $status): Builder
    {
        return match ($status) {
            'menunggu' => $query->where('status_penerimaan', 'baru'),
            'diproses' => $query->where('status_penerimaan', 'diverifikasi')
                ->where(function (Builder $q): void {
                    $q->whereDoesntHave('kasus')
                        ->orWhereHas('kasus', function (Builder $k): void {
                            $k->whereIn('status', ['menunggu', 'diproses', 'dibuka_kembali']);
                        });
                }),
            'konfirmasi' => $query->where('status_penerimaan', 'diverifikasi')
                ->whereHas('kasus', fn (Builder $k): Builder => $k->where('status', 'menunggu_konfirmasi')),
            'selesai' => $query->where('status_penerimaan', 'diverifikasi')
                ->whereHas('kasus', fn (Builder $k): Builder => $k->where('status', 'selesai')),
            'ditolak' => $query->where('status_penerimaan', 'ditolak'),
            default => $query,
        };
    }

    /**
     * Kecualikan laporan yang kasusnya sudah selesai.
     */
    public function scopeExcludeResolved(Builder $query): Builder
    {
        return $query->where(function (Builder $q): void {
            $q->whereDoesntHave('kasus')
                ->orWhereHas('kasus', fn (Builder $k): Builder => $k->where('status', '!=', 'selesai'));
        });
    }

    /**
     * Tahap progres linier (1..4) untuk visual progress stepper di daftar laporan.
     */
    public function getProgressStepAttribute(): int
    {
        if ($this->status_penerimaan === 'ditolak') {
            return 0;
        }

        if ($this->status_penerimaan === 'baru') {
            return 1;
        }

        if (! $this->kasus) {
            return 2;
        }

        return match ($this->kasus->status) {
            'menunggu' => 2,
            'diproses', 'dibuka_kembali' => 3,
            'menunggu_konfirmasi' => 4,
            'selesai' => 5,
            default => 2,
        };
    }

    /**
     * Helper status label untuk kebutuhan visual antarmuka.
     */
    public function getStatusLabelAttribute(): string
    {
        if ($this->status_penerimaan === 'baru') {
            return 'Menunggu Verifikasi';
        }

        if ($this->status_penerimaan === 'ditolak') {
            return 'Ditolak';
        }

        if ($this->kasus) {
            return match ($this->kasus->status) {
                'diproses' => 'Sedang Ditangani',
                'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
                'selesai' => 'Selesai',
                'dibuka_kembali' => 'Ditangani Kembali',
                default => 'Diverifikasi',
            };
        }

        return 'Diverifikasi';
    }

    /**
     * Helper status badge styling.
     *
     * @return array{bg: string, text: string, dot: string}
     */
    public function getStatusBadgeAttribute(): array
    {
        if ($this->status_penerimaan === 'baru') {
            return [
                'bg' => 'bg-[#FEF3C7]',
                'text' => 'text-[#B45309]',
                'dot' => 'bg-[#D97706]',
            ];
        }

        if ($this->status_penerimaan === 'ditolak') {
            return [
                'bg' => 'bg-[#FEE2E2]',
                'text' => 'text-[#B91C1C]',
                'dot' => 'bg-[#DC2626]',
            ];
        }

        if ($this->kasus) {
            return match ($this->kasus->status) {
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
                default => [
                    'bg' => 'bg-[#E0F2FE]',
                    'text' => 'text-[#075985]',
                    'dot' => 'bg-[#0284C7]',
                ],
            };
        }

        return [
            'bg' => 'bg-[#E0F2FE]',
            'text' => 'text-[#075985]',
            'dot' => 'bg-[#0284C7]',
        ];
    }

    /**
     * Resolusi koordinat peta dunia nyata dengan sebaran mikro deterministik bila GPS tidak tersedia.
     *
     * @return array{lat: float, lng: float, has_exact_gps: bool}
     */
    public function resolveRealWorldCoordinates(): array
    {
        if ($this->latitude !== null && $this->longitude !== null) {
            return [
                'lat' => (float) $this->latitude,
                'lng' => (float) $this->longitude,
                'has_exact_gps' => true,
            ];
        }

        // Sebaran mikro ~40-180m di sekitar pusat wilayah bila pelapor tidak menyematkan titik GPS spesifik
        $hash = abs(crc32($this->id.$this->kode));
        $offsetLat = ((($hash % 21) - 10) * 0.00014);
        $offsetLng = (((($hash >> 5) % 21) - 10) * 0.00016);

        return [
            'lat' => round(self::DEFAULT_CENTER_LAT + $offsetLat, 6),
            'lng' => round(self::DEFAULT_CENTER_LNG + $offsetLng, 6),
            'has_exact_gps' => false,
        ];
    }

    /**
     * Hitung titik tengah peta dunia nyata berdasarkan laporan berkoordinat GPS atau pusat wilayah default.
     *
     * @param  Collection<int, self>|EloquentCollection<int, self>  $reports
     * @return array{lat: float, lng: float}
     */
    public static function resolveMapCenter(Collection $reports): array
    {
        $withCoords = $reports->filter(fn (self $r): bool => $r->latitude !== null && $r->longitude !== null);
        if ($withCoords->isEmpty()) {
            return [
                'lat' => self::DEFAULT_CENTER_LAT,
                'lng' => self::DEFAULT_CENTER_LNG,
            ];
        }

        return [
            'lat' => round((float) $withCoords->avg('latitude'), 6),
            'lng' => round((float) $withCoords->avg('longitude'), 6),
        ];
    }

    /**
     * Susun payload lengkap detail laporan & linimasa penanganan kronologis untuk modal.
     *
     * @param  Collection<int, Kategori>  $kategoris
     * @return array<string, mixed>
     */
    public function buildDetailPayload(Collection $kategoris, bool $maskReporter = false): array
    {
        $kategoriMeta = $kategoris->firstWhere('id', $this->kategori_id);
        $dampakLabels = ['rendah' => 'Ringan', 'sedang' => 'Sedang', 'tinggi' => 'Berat'];
        $urgensiLabels = ['rendah' => 'Rendah', 'sedang' => 'Sedang', 'tinggi' => 'Tinggi', 'mendesak' => 'Darurat'];

        $photos = $this->lampirans->map(function (Lampiran $lampiran): array {
            return [
                'id' => $lampiran->id,
                'name' => $lampiran->nama_file,
                'url' => Storage::disk('public')->exists($lampiran->storage_key)
                    ? asset('storage/'.$lampiran->storage_key)
                    : null,
            ];
        })->filter(fn (array $p): bool => $p['url'] !== null)->values()->all();

        $pelaporLabel = $maskReporter ? 'Warga Setempat' : ($this->pelapor?->nama ?? 'Warga Pelapor');

        $timeline = [
            [
                'timestamp' => $this->created_at?->timestamp ?? 0,
                'time_label' => $this->created_at?->locale('id')->isoFormat('D MMM Y • HH:mm') ?? '-',
                'title' => 'Laporan Dikirim',
                'actor' => $pelaporLabel,
                'note' => 'Laporan masuk ke antrean verifikasi pengurus RT.',
                'tone' => 'emerald',
            ],
        ];

        foreach ($this->reviews as $review) {
            $keputusanText = match ($review->keputusan) {
                'diterima' => 'Laporan Diverifikasi & Diterima',
                'ditolak' => 'Laporan Ditolak',
                'perlu_perbaikan' => 'Perlu Perbaikan Data',
                'tuntas' => 'Warga Mengonfirmasi Tuntas',
                'belum_tuntas' => 'Warga Meminta Penanganan Ulang',
                default => 'Pemeriksaan Pengurus',
            };

            $timeline[] = [
                'timestamp' => $review->created_at?->timestamp ?? ($this->created_at?->timestamp ?? 0),
                'time_label' => $review->created_at?->locale('id')->isoFormat('D MMM Y • HH:mm') ?? '-',
                'title' => $keputusanText,
                'actor' => $review->pemeriksa?->nama ?? 'Pengurus Lingkungan',
                'note' => $review->catatan ?: 'Pemeriksaan selesai dicatat.',
                'tone' => $review->keputusan === 'ditolak' || $review->keputusan === 'belum_tuntas' ? 'amber' : 'blue',
            ];
        }

        if ($this->kasus) {
            $kasus = $this->kasus;

            $timeline[] = [
                'timestamp' => $kasus->created_at?->timestamp ?? 0,
                'time_label' => $kasus->created_at?->locale('id')->isoFormat('D MMM Y • HH:mm') ?? '-',
                'title' => "Ditindaklanjuti dalam Kasus {$kasus->kode}",
                'actor' => $kasus->koordinator?->nama ?? 'Koordinator Lingkungan',
                'note' => $kasus->judul,
                'tone' => 'blue',
            ];

            foreach ($kasus->penugasans as $penugasan) {
                $assignedAt = $penugasan->ditugaskan_at ?? $penugasan->created_at;
                $timeline[] = [
                    'timestamp' => $assignedAt?->timestamp ?? 0,
                    'time_label' => $assignedAt?->locale('id')->isoFormat('D MMM Y • HH:mm') ?? '-',
                    'title' => 'Petugas Lapangan Ditugaskan',
                    'actor' => $penugasan->petugas?->nama ?? 'Petugas Lapangan',
                    'note' => $penugasan->instruksi ?: 'Petugas ditugaskan menuju lokasi.',
                    'tone' => 'blue',
                ];

                foreach ($penugasan->progres as $prog) {
                    $progTitle = match ($prog->jenis) {
                        'penyelesaian' => 'Penyelesaian Lapangan Dicatat',
                        'kendala' => 'Kendala Lapangan Dilaporkan',
                        default => 'Pembaruan Progres Lapangan',
                    };
                    $timeline[] = [
                        'timestamp' => $prog->created_at?->timestamp ?? now()->timestamp,
                        'time_label' => $prog->created_at?->locale('id')->isoFormat('D MMM Y • HH:mm') ?? '-',
                        'title' => $progTitle,
                        'actor' => $prog->pencatat?->nama ?? 'Petugas',
                        'note' => $prog->catatan,
                        'tone' => $prog->jenis === 'kendala' ? 'amber' : 'emerald',
                    ];
                }
            }

            foreach ($kasus->reviews as $kasusReview) {
                if ($kasusReview->laporan_id === $this->id) {
                    continue;
                }
                $timeline[] = [
                    'timestamp' => $kasusReview->created_at?->timestamp ?? now()->timestamp,
                    'time_label' => $kasusReview->created_at?->locale('id')->isoFormat('D MMM Y • HH:mm') ?? '-',
                    'title' => $kasusReview->keputusan === 'tuntas' ? 'Konfirmasi Selesai' : 'Catatan Penanganan Kasus',
                    'actor' => $kasusReview->pemeriksa?->nama ?? 'Pengurus / Warga',
                    'note' => $kasusReview->catatan ?: '-',
                    'tone' => $kasusReview->keputusan === 'belum_tuntas' ? 'amber' : 'emerald',
                ];
            }
        }

        usort($timeline, fn (array $a, array $b): int => $a['timestamp'] <=> $b['timestamp']);

        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'judul' => $this->judul,
            'uraian' => $this->uraian,
            'pelapor' => $pelaporLabel,
            'rt_nomor' => $this->wilayah?->nomor ?? '01',
            'kategori' => $kategoriMeta?->short_name ?? ($this->kategori?->nama ?? 'Umum'),
            'kategori_full' => $this->kategori?->nama ?? 'Umum',
            'kategori_warna' => $this->kategori?->warna_peta ?? '#2D6A4F',
            'lokasi_detail' => $this->lokasi_detail,
            'blok' => $this->blok,
            'dampak' => $dampakLabels[$this->dampak] ?? ucfirst((string) $this->dampak),
            'urgensi' => $urgensiLabels[$this->urgensi] ?? ucfirst((string) $this->urgensi),
            'status_label' => $this->status_label,
            'status_badge' => $this->status_badge,
            'progress_step' => $this->progress_step,
            'tanggal' => $this->created_at?->locale('id')->isoFormat('dddd, D MMMM Y • HH:mm') ?? '-',
            'kasus_kode' => $this->kasus?->kode,
            'kasus_judul' => $this->kasus?->judul,
            'koordinator' => $this->kasus?->koordinator?->nama,
            'needs_confirmation' => $this->status_penerimaan === 'diverifikasi'
                && $this->kasus?->status === 'menunggu_konfirmasi',
            'confirm_url' => route('warga.laporan.confirm', $this),
            'photos' => $photos,
            'timeline' => $timeline,
        ];
    }

    /**
     * Susun data marker peta, peta detail laporan, dan pusat peta yang seragam untuk seluruh peran.
     *
     * @param  Collection<int, self>|EloquentCollection<int, self>  $reports
     * @param  Collection<int, Kategori>  $kategoris
     * @return array{
     *     mapMarkers: list<array<string, mixed>>,
     *     reportDetailMap: array<string, array<string, mixed>>,
     *     mapCenter: array{lat: float, lng: float}
     * }
     */
    public static function buildPetaData(
        Collection $reports,
        Collection $kategoris,
        ?User $viewer = null,
        ?string $fallbackRtNomor = null
    ): array {
        $mapMarkers = [];
        $reportDetailMap = [];

        foreach ($reports as $lap) {
            $coords = $lap->resolveRealWorldCoordinates();
            $katMeta = $kategoris->firstWhere('id', $lap->kategori_id);

            $mapMarkers[] = [
                'id' => $lap->id,
                'kode' => $lap->kode,
                'judul' => $lap->judul,
                'lokasi_detail' => $lap->lokasi_detail,
                'blok' => $lap->blok,
                'rt_nomor' => $lap->wilayah?->nomor ?? ($fallbackRtNomor ?? '01'),
                'kategori_id' => $lap->kategori_id,
                'kategori_nama' => $katMeta?->short_name ?? ($lap->kategori?->nama ?? 'Umum'),
                'warna' => $lap->kategori?->warna_peta ?? '#2D6A4F',
                'status_label' => $lap->status_label,
                'status_badge' => $lap->status_badge,
                'urgensi' => $lap->urgensi,
                'is_priority' => in_array($lap->urgensi, ['tinggi', 'mendesak'], true),
                'waktu' => $lap->created_at?->locale('id')->diffForHumans() ?? '',
                'lat' => $coords['lat'],
                'lng' => $coords['lng'],
                'has_exact_gps' => $coords['has_exact_gps'],
            ];

            $maskReporter = $viewer?->peran === 'warga' && $lap->pelapor_id !== $viewer->id;
            $reportDetailMap[$lap->id] = $lap->buildDetailPayload($kategoris, $maskReporter);
        }

        return [
            'mapMarkers' => $mapMarkers,
            'reportDetailMap' => $reportDetailMap,
            'mapCenter' => self::resolveMapCenter($reports),
        ];
    }
}
