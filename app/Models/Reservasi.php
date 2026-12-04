<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;

class Reservasi extends Model
{
    use HasFactory;

    protected $table = 'reservasis';

    protected $fillable = [
        'kode_reservasi',
        'sumber_pemesanan',
        'tamu_id',
        'tipe_kamar_id',
        'kamar_id',
        'jumlah_kamar',
        'tanggal_check_in',
        'tanggal_check_out',
        'jumlah_tamu',
        'sarapan',
        'merokok',
        'pakai_view',
        'biaya_sarapan',
        'biaya_view',
        'total_harga',
        'permintaan_khusus',
        'status',
        'waktu_check_in',
        'waktu_check_out',
        'batas_pembayaran',
        'dikedaluwarsakan_pada',
    ];

    public const STATUS = [
        'menunggu_pembayaran',
        'dikonfirmasi',
        'check_in',
        'selesai',
        'dibatalkan',
        'kedaluwarsa',
        'hangus',
    ];

    public const SEBELUM_CHECK_IN = [
        'menunggu_pembayaran',
        'dikonfirmasi',
    ];

    public const LABEL_STATUS = [
        'menunggu_pembayaran' => 'Menunggu pembayaran',
        'menunggu_konfirmasi' => 'Menunggu konfirmasi',
        'pembayaran_ditolak' => 'Pembayaran ditolak',
        'dikonfirmasi' => 'Dikonfirmasi',
        'check_in' => 'Sedang menginap',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
        'kedaluwarsa' => 'Kedaluwarsa',
        'hangus' => 'Hangus',
    ];

    /**
     * Reservasi yang masih menahan kamar: menunggu pembayaran, dikonfirmasi,
     * atau sedang check-in. Reservasi dibatalkan/kedaluwarsa tidak dihitung,
     * begitu pula reservasi yang batas bayarnya sudah lewat tanpa bukti bayar
     * (walau proses otomatis belum sempat menandainya kedaluwarsa).
     */
    public function scopeMemblokirKamar(Builder $query): Builder
    {
        return $query
            ->whereIn('reservasis.status', [...self::SEBELUM_CHECK_IN, 'check_in'])
            ->where(function (Builder $q) {
                $q->where('reservasis.status', '!=', 'menunggu_pembayaran')
                    ->orWhereNull('reservasis.batas_pembayaran')
                    ->orWhere('reservasis.batas_pembayaran', '>', now())
                    ->orWhereHas('pembayaran', fn (Builder $p) => $p->where('status', 'menunggu'));
            });
    }

    /**
     * Reservasi yang batas waktu pembayarannya sudah habis dan belum
     * ada bukti bayar yang menunggu pemeriksaan resepsionis.
     */
    public function scopeLewatBatasBayar(Builder $query): Builder
    {
        return $query
            ->where('reservasis.status', 'menunggu_pembayaran')
            ->whereNotNull('reservasis.batas_pembayaran')
            ->where('reservasis.batas_pembayaran', '<=', now())
            ->whereDoesntHave('pembayaran', fn (Builder $p) => $p->where('status', 'menunggu'));
    }

    public function scopeBentrok(
        Builder $query,
        string $masuk,
        string $keluar
    ): Builder {
        return $query
            ->memblokirKamar()
            ->whereDate('reservasis.tanggal_check_in', '<', $keluar)
            ->whereDate('reservasis.tanggal_check_out', '>', $masuk);
    }

    /**
     * Status untuk ditampilkan. Setelah tamu mengunggah bukti transfer,
     * reservasi tampil sebagai "menunggu_konfirmasi" (bukan lagi
     * "menunggu_pembayaran"), padahal status di database tidak berubah.
     */
    public function statusTampil(): string
    {
        if ($this->status === 'menunggu_pembayaran') {
            return match ($this->pembayaran?->status) {
                'menunggu' => 'menunggu_konfirmasi',
                'ditolak' => 'pembayaran_ditolak',
                default => 'menunggu_pembayaran',
            };
        }

        return $this->status;
    }

    /**
     * Batas akhir check-in adalah pukul 23:59:59 pada tanggal check-in.
     * Setelah melewati waktu tersebut, reservasi yang masih dikonfirmasi
     * dan belum check-in akan diproses sebagai no-show (hangus).
     */
    public function batasCheckIn(): \Carbon\CarbonInterface
    {
        return $this->tanggal_check_in->copy()->endOfDay();
    }

    /** True bila sudah dibayar/dikonfirmasi tetapi tamu tidak check-in sampai batasnya. */
    public function sudahLewatBatasCheckIn(): bool
    {
        return $this->status === 'dikonfirmasi'
            && $this->batasCheckIn()->lte(now());
    }

    /** Masih menunggu pembayaran dan belum melewati batas waktu. */
    public function bisaDibayar(): bool
    {
        return $this->status === 'menunggu_pembayaran'
            && ! $this->sudahLewatBatasBayar();
    }

    /** True bila batas bayar habis dan tidak ada bukti bayar yang menunggu pemeriksaan. */
    public function sudahLewatBatasBayar(): bool
    {
        return $this->status === 'menunggu_pembayaran'
            && $this->batas_pembayaran !== null
            && $this->batas_pembayaran->lte(now())
            && $this->pembayaran?->status !== 'menunggu';
    }

    /** Sisa detik sebelum batas pembayaran (null bila tidak berlaku). */
    public function sisaDetikBayar(): ?int
    {
        if ($this->status !== 'menunggu_pembayaran' || ! $this->batas_pembayaran) {
            return null;
        }

        return max(0, (int) now()->diffInSeconds($this->batas_pembayaran, false));
    }

    public function labelStatus(): string
    {
        return self::LABEL_STATUS[$this->statusTampil()] ?? $this->status;
    }

    /**
     * Kamar yang sudah ditetapkan (pivot baru, atau kolom kamar_id lama).
     */
    public function daftarKamar(): Collection
    {
        if ($this->kamars->isNotEmpty()) {
            return $this->kamars;
        }

        return $this->kamar ? collect([$this->kamar]) : collect();
    }

    public function kamarLengkap(): bool
    {
        return $this->daftarKamar()->count() >= (int) $this->jumlah_kamar;
    }

    public function jumlahMalam(): int
    {
        return (int) $this->tanggal_check_in
            ->diffInDays($this->tanggal_check_out);
    }

    public function biayaKamar(): string
    {
        return number_format(
            (float) $this->total_harga
                - (float) $this->biaya_sarapan
                - (float) $this->biaya_view,
            2,
            '.',
            ''
        );
    }

    protected function casts(): array
    {
        return [
            'jumlah_kamar' => 'integer',
            'tanggal_check_in' => 'date',
            'tanggal_check_out' => 'date',
            'sarapan' => 'boolean',
            'merokok' => 'boolean',
            'pakai_view' => 'boolean',
            'biaya_sarapan' => 'decimal:2',
            'biaya_view' => 'decimal:2',
            'total_harga' => 'decimal:2',
            'waktu_check_in' => 'datetime',
            'waktu_check_out' => 'datetime',
            'batas_pembayaran' => 'datetime',
            'dikedaluwarsakan_pada' => 'datetime',
        ];
    }

    public function tamu(): BelongsTo
    {
        return $this->belongsTo(Tamu::class);
    }

    public function tipeKamar(): BelongsTo
    {
        return $this->belongsTo(TipeKamar::class);
    }

    // Relasi kamar lama, dipertahankan untuk kompatibilitas.
    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class);
    }

    // Relasi baru: satu reservasi dapat memiliki beberapa kamar.
    public function kamars(): BelongsToMany
    {
        return $this->belongsToMany(
            Kamar::class,
            'reservasi_kamar',
            'reservasi_id',
            'kamar_id'
        )->withTimestamps();
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class);
    }
}