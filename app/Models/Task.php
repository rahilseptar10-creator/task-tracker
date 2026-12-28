<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Task extends Model
{
    use HasFactory;

    // Konstanta status tugas yang valid
    public const STATUS_BELUM = 'belum';

    public const STATUS_DIKERJAKAN = 'dikerjakan';

    public const STATUS_SELESAI = 'selesai';

    // Daftar status beserta label tampilannya dalam bahasa Indonesia
    public const LABEL_STATUS = [
        self::STATUS_BELUM => 'Belum',
        self::STATUS_DIKERJAKAN => 'Dikerjakan',
        self::STATUS_SELESAI => 'Selesai',
    ];

    /**
     * Kolom yang boleh diisi secara massal (mass assignment).
     *
     * @var list<string>
     */
    protected $fillable = [
        'judul',
        'mata_kuliah',
        'deadline',
        'status',
        'catatan',
    ];

    /**
     * Konversi tipe data atribut otomatis.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deadline' => 'date',
        ];
    }

    /**
     * Mengembalikan label status yang rapi untuk ditampilkan di Blade.
     */
    public function getLabelStatusAttribute(): string
    {
        return self::LABEL_STATUS[$this->status] ?? self::LABEL_STATUS[self::STATUS_BELUM];
    }

    /**
     * Menghitung selisih hari dari hari ini (waktu lokal aplikasi) ke tanggal deadline.
     * Negatif = sudah lewat, 0 = hari ini, positif = sisa hari.
     */
    public function getSelisihHariAttribute(): int
    {
        $hariIni = Carbon::today(config('app.timezone'));
        $tanggalDeadline = $this->deadline->copy()->setTimezone(config('app.timezone'))->startOfDay();

        return (int) round($hariIni->diffInDays($tanggalDeadline, false));
    }

    /**
     * Mengembalikan informasi peringatan deadline untuk tugas yang belum selesai.
     * Bernilai null jika tugas sudah selesai atau deadline masih > 2 hari.
     *
     * @return array{tingkat: string, kelasKartu: string, kelasBadge: string, label: string}|null
     */
    public function getInfoPeringatanAttribute(): ?array
    {
        if ($this->status === self::STATUS_SELESAI || ! $this->deadline) {
            return null;
        }

        $selisih = $this->selisih_hari;

        if ($selisih < 0) {
            return [
                'tingkat' => 'terlambat',
                'kelasKartu' => 'tingkat-terlambat',
                'kelasBadge' => 'badge-terlambat',
                'label' => 'Terlambat '.abs($selisih).' hari',
            ];
        }

        if ($selisih === 0) {
            return [
                'tingkat' => 'hari-ini',
                'kelasKartu' => 'tingkat-hari-ini',
                'kelasBadge' => 'badge-hari-ini',
                'label' => 'Deadline hari ini!',
            ];
        }

        if ($selisih <= 2) {
            return [
                'tingkat' => 'mendesak',
                'kelasKartu' => 'tingkat-mendesak',
                'kelasBadge' => 'badge-mendesak',
                'label' => "Tinggal {$selisih} hari lagi",
            ];
        }

        return null;
    }

    /**
     * Memformat tanggal deadline ke format singkat bahasa Indonesia (mis. "Rab, 30 Des 2026").
     */
    public function getDeadlineIndoAttribute(): string
    {
        if (! $this->deadline) {
            return '';
        }

        return $this->deadline->copy()->locale('id')->isoFormat('ddd, D MMM YYYY');
    }
}
