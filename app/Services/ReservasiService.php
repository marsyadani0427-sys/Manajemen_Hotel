<?php

namespace App\Services;

use App\Models\Kamar;
use App\Models\Pengaturan;
use App\Models\Reservasi;
use App\Models\Tamu;
use App\Models\TipeKamar;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReservasiService
{
    public function __construct(
        private KetersediaanService $ketersediaan
    ) {}

    public function hitungBiaya(
        TipeKamar $tipe,
        int $malam,
        bool $sarapan,
        bool $view,
        int $jumlahKamar = 1
    ): array {
        $kamar = round((float) $tipe->harga_per_malam * 100)
            * $malam * $jumlahKamar / 100;

        $biayaSarapan = $sarapan
            ? (float) Pengaturan::angka('sarapan_per_malam') * $malam * $jumlahKamar
            : 0.0;

        // Pemandangan sudah termasuk dalam harga kamar. Parameter $view
        // dipertahankan agar pemanggil lama tetap kompatibel.
        $biayaView = 0.0;

        return [
            'kamar' => number_format($kamar, 2, '.', ''),
            'sarapan' => number_format($biayaSarapan, 2, '.', ''),
            'view' => number_format($biayaView, 2, '.', ''),
            'total' => number_format(
                $kamar + $biayaSarapan + $biayaView,
                2,
                '.',
                ''
            ),
        ];
    }

    public function simpan(
        User $user,
        array $data,
        ?Reservasi $reservasi = null
    ): Reservasi {
        return DB::transaction(function () use ($user, $data, $reservasi) {
            $reservasi = $reservasi
                ? Reservasi::lockForUpdate()->findOrFail($reservasi->id)
                : new Reservasi;

            if ($reservasi->exists) {
                $this->pastikan($reservasi, Reservasi::SEBELUM_CHECK_IN);
            }

            $jumlahKamar = (int) ($data['jumlah_kamar']
                ?? $reservasi->jumlah_kamar
                ?? 1);

            if ($jumlahKamar < 1 || $jumlahKamar > 100) {
                throw ValidationException::withMessages([
                    'jumlah_kamar' => 'Jumlah kamar harus antara 1 sampai 100.',
                ]);
            }

            $tipeKamar = TipeKamar::lockForUpdate()->findOrFail(
                $reservasi->exists
                    ? $reservasi->tipe_kamar_id
                    : $data['tipe_kamar_id']
            );

            $masuk = $data['tanggal_check_in'];
            $keluar = $data['tanggal_check_out'];

            $sarapan = $this->ya($data['sarapan'] ?? false);
            $merokok = $this->ya($data['merokok'] ?? false);
            $view = true;

            $malam = (int) Carbon::parse($masuk)
                ->diffInDays(Carbon::parse($keluar));

            if ($malam > Pengaturan::angka('maks_malam')) {
                throw ValidationException::withMessages([
                    'tanggal_check_out' => 'Lama menginap maksimal '
                        . Pengaturan::angka('maks_malam')
                        . ' malam.',
                ]);
            }

            // Kapasitas tamu dihitung dari seluruh kamar yang dipesan.
            $kapasitasMaksimal = $tipeKamar->kapasitas * $jumlahKamar;

            if ((int) $data['jumlah_tamu'] > $kapasitasMaksimal) {
                throw ValidationException::withMessages([
                    'jumlah_tamu' => 'Jumlah tamu melebihi kapasitas '
                        . 'maksimal seluruh kamar, yaitu '
                        . $kapasitasMaksimal . ' orang.',
                ]);
            }

            $sisa = $this->ketersediaan->sisa(
                $tipeKamar,
                $masuk,
                $keluar,
                $merokok,
                $view,
                $reservasi->exists ? $reservasi->id : null
            );

            if ($sisa < $jumlahKamar) {
                throw ValidationException::withMessages([
                    'jumlah_kamar' => 'Kamar tidak mencukupi. '
                        . 'Jumlah kamar tersedia: ' . $sisa . '.',
                ]);
            }

            $biaya = $this->hitungBiaya(
                $tipeKamar,
                $malam,
                $sarapan,
                $view,
                $jumlahKamar
            );

            if ((float) $biaya['total'] > 9999999999.99) {
                throw ValidationException::withMessages([
                    'tanggal_check_out' => 'Total biaya di luar batas pencatatan.',
                ]);
            }

            if (
                $reservasi->exists
                && $reservasi->total_harga !== $biaya['total']
                && $reservasi->pembayaran
                && in_array(
                    $reservasi->pembayaran->status,
                    ['menunggu', 'valid'],
                    true
                )
            ) {
                throw ValidationException::withMessages([
                    'total_harga' => 'Total biaya terikat pada pembayaran '
                        . 'yang sudah diajukan atau diverifikasi.',
                ]);
            }

            if (! $reservasi->exists) {
                $dataTamu = array_merge(
                    ['no_hp' => null, 'email' => null, 'status_pernikahan' => null],
                    Arr::only(
                        $data,
                        ['nama', 'no_identitas', 'status_pernikahan', 'no_hp', 'email']
                    )
                );

                if ($user->can('kelola reservasi')) {
                    // Reservasi offline dibuat oleh resepsionis.
                    $tamu = Tamu::create($dataTamu);
                } else {
                    // Reservasi online terhubung dengan akun pengguna.
                    $tamu = $user->tamu()->updateOrCreate(
                        [],
                        $dataTamu
                    );
                }

                if (! $tamu) {
                    throw ValidationException::withMessages([
                        'tamu' => 'Data tamu belum lengkap.',
                    ]);
                }

                $reservasi->fill([
                    'kode_reservasi' => $this->buatKodeReservasi(),
                    'sumber_pemesanan' => $user->can('kelola reservasi')
                        ? 'offline'
                        : 'online',
                    'tamu_id' => $tamu->id,
                    'tipe_kamar_id' => $tipeKamar->id,
                    'status' => 'menunggu_pembayaran',
                    'batas_pembayaran' => now()->addMinutes(
                        max(1, Pengaturan::angka('batas_bayar_menit'))
                    ),
                ]);
            }

            $reservasi->fill([
                'jumlah_kamar' => $jumlahKamar,
                'tanggal_check_in' => $masuk,
                'tanggal_check_out' => $keluar,
                'jumlah_tamu' => $data['jumlah_tamu'],
                'permintaan_khusus' => $data['permintaan_khusus'] ?? null,
                'sarapan' => $sarapan,
                'merokok' => $merokok,
                'pakai_view' => $view,
                'biaya_sarapan' => $biaya['sarapan'],
                'biaya_view' => $biaya['view'],
                'total_harga' => $biaya['total'],
            ]);

            $reservasi->save();

            // Lepaskan penetapan kamar jika jumlah atau pilihannya berubah.
            if (! $this->kamarMasihCocok($reservasi)) {
                $this->lepasKamar($reservasi);
            }

            // Kamar langsung ditetapkan otomatis, sehingga statusnya
            // langsung "terisi". Resepsionis tetap bisa menggantinya.
            $this->tetapkanOtomatis($reservasi);

            return $reservasi->fresh(['kamars', 'tamu', 'tipeKamar']);
        }, attempts: 5);
    }

    /**
     * Menetapkan beberapa kamar sekaligus.
     */
    public function tetapkanKamars(
        Reservasi $reservasi,
        array $kamarIds
    ): Reservasi {
        return DB::transaction(function () use ($reservasi, $kamarIds) {
            $reservasi = Reservasi::lockForUpdate()
                ->findOrFail($reservasi->id);

            $this->pastikan($reservasi, Reservasi::SEBELUM_CHECK_IN);

            $kamarIds = array_values(array_unique(
                array_map('intval', $kamarIds)
            ));

            if (count($kamarIds) !== (int) $reservasi->jumlah_kamar) {
                throw ValidationException::withMessages([
                    'kamar_ids' => 'Pilih tepat '
                        . $reservasi->jumlah_kamar
                        . ' kamar untuk reservasi ini.',
                ]);
            }

            $kamars = Kamar::whereIn('id', $kamarIds)
                ->lockForUpdate()
                ->get();

            if ($kamars->count() !== count($kamarIds)) {
                throw ValidationException::withMessages([
                    'kamar_ids' => 'Ada kamar yang tidak ditemukan.',
                ]);
            }

            foreach ($kamars as $kamar) {
                if ($kamar->status === 'dibersihkan') {
                    throw ValidationException::withMessages([
                        'kamar_ids' => 'Kamar '
                            . $kamar->nomor_kamar
                            . ' masih dibersihkan.',
                    ]);
                }

                if (
                    ! Kamar::whereKey($kamar->id)
                        ->bisaDitetapkan($reservasi)
                        ->exists()
                ) {
                    throw ValidationException::withMessages([
                        'kamar_ids' => 'Kamar '
                            . $kamar->nomor_kamar
                            . ' tidak cocok atau sudah digunakan '
                            . 'pada tanggal tersebut.',
                    ]);
                }
            }

            $kamarLama = $reservasi->kamars()->pluck('kamars.id')->all();

            $reservasi->kamars()->sync($kamarIds);

            // Kolom lama tetap diisi dengan kamar pertama.
            $reservasi->update([
                'kamar_id' => $kamarIds[0],
            ]);

            // Kamar baru langsung terisi, kamar yang dilepas kembali tersedia.
            $this->sinkronKamar(array_merge($kamarLama, $kamarIds));

            return $reservasi->fresh(['kamars']);
        }, attempts: 5);
    }

    /**
     * Kompatibilitas sementara dengan pemanggilan lama.
     */
    public function tetapkanKamar(
        Reservasi $reservasi,
        int $kamarId
    ): Reservasi {
        return $this->tetapkanKamars($reservasi, [$kamarId]);
    }

    public function batalkan(Reservasi $reservasi): void
    {
        DB::transaction(function () use ($reservasi) {
            $reservasi = Reservasi::lockForUpdate()
                ->findOrFail($reservasi->id);

            $this->pastikan($reservasi, Reservasi::SEBELUM_CHECK_IN);

            $reservasi->update(['status' => 'dibatalkan']);

            // Kamar yang dipesan otomatis tersedia kembali.
            $this->lepasKamar($reservasi);
        }, attempts: 5);
    }

    /**
     * Pembayaran offline (walk-in): bayar di tempat atau transfer
     * tanpa unggah bukti. Resepsionis langsung mengonfirmasi.
     */
    public function bayarOffline(Reservasi $reservasi, string $metode, ?User $petugas = null): void
    {
        DB::transaction(function () use ($reservasi, $metode, $petugas) {
            $reservasi = Reservasi::lockForUpdate()
                ->findOrFail($reservasi->id);

            $this->pastikan($reservasi, ['menunggu_pembayaran']);

            if ($reservasi->sumber_pemesanan !== 'offline') {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Pembayaran tanpa bukti hanya untuk '
                        . 'reservasi offline. Tamu online harus '
                        . 'mengunggah bukti transfer.',
                ]);
            }

            $reservasi->pembayaran()->updateOrCreate([], [
                'nominal' => $reservasi->total_harga,
                'metode' => $metode,
                'bukti_bayar' => null,
                'status' => 'valid',
                'tanggal_bayar' => now(),
                'catatan_verifikasi' => null,
                'diverifikasi_oleh' => $petugas?->id,
                'diverifikasi_pada' => now(),
            ]);

            $reservasi->update([
                'status' => 'dikonfirmasi',
                'batas_pembayaran' => null,
            ]);

            $this->tetapkanOtomatis($reservasi);
        }, attempts: 5);
    }

    /**
     * Verifikasi bukti transfer oleh resepsionis: pembayaran valid,
     * reservasi dikonfirmasi dan batas bayar dihapus.
     */
    public function verifikasiValid(Reservasi $reservasi, User $petugas, int $pembayaranId, string $versiBukti): void
    {
        DB::transaction(function () use ($reservasi, $petugas, $pembayaranId, $versiBukti) {
            $reservasi = Reservasi::lockForUpdate()->findOrFail($reservasi->id);
            $this->pastikan($reservasi, ['menunggu_pembayaran']);
            $pembayaran = $this->pembayaranYangDiperiksa($reservasi, $pembayaranId, $versiBukti);

            $pembayaran->update([
                'status' => 'valid',
                'tanggal_bayar' => now(),
                'catatan_verifikasi' => null,
                'diverifikasi_oleh' => $petugas->id,
                'diverifikasi_pada' => now(),
            ]);

            $reservasi->update([
                'status' => 'dikonfirmasi',
                'batas_pembayaran' => null,
            ]);

            $this->tetapkanOtomatis($reservasi);
        }, attempts: 5);
    }

    /**
     * Penolakan bukti transfer. Reservasi TIDAK dibatalkan: pembayaran
     * ditandai ditolak beserta alasannya, lalu tamu diberi batas waktu baru
     * untuk mengunggah bukti yang benar. Bila batas baru habis tanpa bukti
     * baru, reservasi kedaluwarsa dan kamar tersedia kembali.
     */
    public function tolakPembayaran(
        Reservasi $reservasi,
        User $petugas,
        int $pembayaranId,
        string $versiBukti,
        string $alasan
    ): void {
        DB::transaction(function () use ($reservasi, $petugas, $pembayaranId, $versiBukti, $alasan) {
            $reservasi = Reservasi::lockForUpdate()->findOrFail($reservasi->id);
            $this->pastikan($reservasi, ['menunggu_pembayaran']);
            $pembayaran = $this->pembayaranYangDiperiksa($reservasi, $pembayaranId, $versiBukti);

            $pembayaran->update([
                'status' => 'ditolak',
                'tanggal_bayar' => null,
                'catatan_verifikasi' => $alasan,
                'diverifikasi_oleh' => $petugas->id,
                'diverifikasi_pada' => now(),
            ]);

            // Bukti ditolak: reservasi langsung dibatalkan dan kamarnya
            // tersedia kembali. Alasan tetap tersimpan di data pembayaran.
            $reservasi->update(['status' => 'dibatalkan']);
            $this->lepasKamar($reservasi);
        }, attempts: 5);
    }

    private function pembayaranYangDiperiksa(Reservasi $reservasi, int $pembayaranId, string $versiBukti)
    {
        $pembayaran = $reservasi->pembayaran;

        if (
            ! $pembayaran
            || $pembayaran->status !== 'menunggu'
            || ! $pembayaran->bukti_bayar
            || $pembayaranId !== $pembayaran->id
            || ! hash_equals(hash('sha256', $pembayaran->bukti_bayar), $versiBukti)
        ) {
            throw ValidationException::withMessages([
                'pembayaran' => 'Bukti pembayaran berubah atau sudah diperiksa. Muat ulang detail reservasi.',
            ]);
        }

        return $pembayaran;
    }

    /**
     * Memproses reservasi yang melewati tenggat:
     * - menunggu_pembayaran tanpa bukti yang menunggu: menjadi kedaluwarsa;
     * - dikonfirmasi tetapi belum check-in sampai batasnya: menjadi hangus.
     *
     * Dijalankan terjadwal setiap menit melalui command
     * hotel:kedaluwarsakan-reservasi. Check-in dan reservasi selesai
     * tidak diubah oleh proses ini.
     */
    public function kedaluwarsakanSemua(): int
    {
        $jumlah = 0;

        // 1. Reservasi yang belum dibayar sampai batas waktunya.
        Reservasi::lewatBatasBayar()
            ->orderBy('id')
            ->pluck('id')
            ->each(function (int $id) use (&$jumlah) {
                if ($this->kedaluwarsakanJikaLewat($id)) {
                    $jumlah++;
                }
            });

        // 2. Reservasi yang sudah dikonfirmasi tetapi tamu tidak check-in
        // sampai batas waktu check-in yang ditentukan.
        Reservasi::query()
            ->where('status', 'dikonfirmasi')
            ->orderBy('id')
            ->pluck('id')
            ->each(function (int $id) use (&$jumlah) {
                if ($this->hanguskanJikaNoShow($id)) {
                    $jumlah++;
                }
            });

        return $jumlah;
    }

    /**
     * Kedaluwarsakan satu reservasi bila syaratnya masih terpenuhi saat baris
     * dikunci (menghindari balapan dengan upload bukti atau verifikasi).
     */
    public function kedaluwarsakanJikaLewat(Reservasi|int $reservasi): bool
    {
        $id = $reservasi instanceof Reservasi ? $reservasi->id : $reservasi;

        return (bool) DB::transaction(function () use ($id) {
            $baris = Reservasi::lockForUpdate()->find($id);

            if (! $baris || ! $baris->sudahLewatBatasBayar()) {
                return false;
            }

            $baris->update([
                'status' => 'kedaluwarsa',
                'dikedaluwarsakan_pada' => now(),
            ]);

            // Kamar yang ditahan kembali tersedia.
            $this->lepasKamar($baris);

            return true;
        }, attempts: 5);
    }

    /**
     * Menandai reservasi sebagai hangus apabila pembayaran sudah valid,
     * status masih dikonfirmasi, tetapi tamu tidak check-in sampai batasnya.
     *
     * Baris reservasi dikunci agar proses ini tidak berbenturan dengan
     * tindakan check-in resepsionis. Kamar dilepas setelah status menjadi
     * hangus sehingga tidak lagi menahan ketersediaan kamar.
     */
    public function hanguskanJikaNoShow(Reservasi|int $reservasi): bool
    {
        $id = $reservasi instanceof Reservasi ? $reservasi->id : $reservasi;

        return (bool) DB::transaction(function () use ($id) {
            $baris = Reservasi::lockForUpdate()->find($id);

            if (! $baris || ! $baris->sudahLewatBatasCheckIn()) {
                return false;
            }

            $baris->update([
                'status' => 'hangus',
            ]);

            // Status hangus tidak lagi memblokir kamar.
            $this->lepasKamar($baris);

            return true;
        }, attempts: 5);
    }

    /**
     * Menetapkan kamar secara otomatis (kamar pertama yang cocok dan kosong)
     * bila reservasi belum memiliki seluruh kamarnya. Jika kamar tidak
     * cukup, penetapan dibiarkan kosong untuk dilakukan resepsionis.
     */
    public function tetapkanOtomatis(Reservasi $reservasi): void
    {
        $jumlah = (int) $reservasi->jumlah_kamar;

        if ($reservasi->kamars()->count() >= $jumlah) {
            return;
        }

        $ids = Kamar::bisaDitetapkan($reservasi)
            ->orderBy('nomor_kamar')
            ->limit($jumlah)
            ->lockForUpdate()
            ->pluck('id')
            ->all();

        if (count($ids) !== $jumlah) {
            return;
        }

        $reservasi->kamars()->sync($ids);
        $reservasi->update(['kamar_id' => $ids[0]]);

        $this->sinkronKamar($ids);
    }

    /**
     * Melepas semua kamar dari reservasi dan mengembalikan statusnya.
     */
    public function lepasKamar(Reservasi $reservasi): void
    {
        $ids = $reservasi->kamars()->pluck('kamars.id')->all();

        if ($reservasi->kamar_id) {
            $ids[] = $reservasi->kamar_id;
        }

        $reservasi->kamars()->detach();
        $reservasi->update(['kamar_id' => null]);

        $this->sinkronKamar($ids);
    }

    private function sinkronKamar(array $ids): void
    {
        Kamar::whereIn('id', array_unique($ids))
            ->get()
            ->each(fn (Kamar $kamar) => $kamar->sinkronStatus());
    }

    public function checkIn(Reservasi $reservasi): void
    {
        DB::transaction(function () use ($reservasi) {
            $reservasi = Reservasi::lockForUpdate()
                ->findOrFail($reservasi->id);

            $this->pastikan($reservasi, ['dikonfirmasi']);

            if ($reservasi->batasCheckIn()->lt(now())) {
                throw ValidationException::withMessages([
                    'status' => 'Batas check-in telah berakhir pada pukul 23:59 tanggal check-in. Reservasi harus diproses sebagai hangus (no-show).',
                ]);
            }

            $kamars = $reservasi->kamars()
                ->lockForUpdate()
                ->get();

            if ($kamars->isEmpty() && $reservasi->kamar_id) {
                $kamars = collect([
                    Kamar::lockForUpdate()->findOrFail($reservasi->kamar_id),
                ]);
            }

            if ($kamars->count() !== (int) $reservasi->jumlah_kamar) {
                throw ValidationException::withMessages([
                    'status' => 'Tetapkan seluruh nomor kamar terlebih dahulu.',
                ]);
            }

            if (
                today()->lt($reservasi->tanggal_check_in)
                || today()->gte($reservasi->tanggal_check_out)
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Check-in hanya dapat dilakukan '
                        . 'dalam periode menginap.',
                ]);
            }

            foreach ($kamars as $kamar) {
                if (in_array($kamar->status, ['dibersihkan', 'perawatan'], true)) {
                    throw ValidationException::withMessages([
                        'status' => 'Kamar '
                            . $kamar->nomor_kamar
                            . ' belum siap (sedang dibersihkan atau perawatan).',
                    ]);
                }
            }

            $reservasi->update([
                'status' => 'check_in',
                'waktu_check_in' => now(),
            ]);

            foreach ($kamars as $kamar) {
                $kamar->update(['status' => 'terisi']);
            }
        }, attempts: 5);
    }

    public function checkOut(Reservasi $reservasi): void
    {
        DB::transaction(function () use ($reservasi) {
            $reservasi = Reservasi::lockForUpdate()
                ->findOrFail($reservasi->id);

            $this->pastikan($reservasi, ['check_in']);

            $kamars = $reservasi->kamars()
                ->lockForUpdate()
                ->get();

            if ($kamars->isEmpty() && $reservasi->kamar_id) {
                $kamars = collect([
                    Kamar::lockForUpdate()->findOrFail($reservasi->kamar_id),
                ]);
            }

            $reservasi->update([
                'status' => 'selesai',
                'waktu_check_out' => now(),
            ]);

            foreach ($kamars as $kamar) {
                $kamar->update(['status' => 'dibersihkan']);
            }
        }, attempts: 5);
    }

    public function pastikan(Reservasi $reservasi, array $status): void
    {
        if (! in_array($reservasi->status, $status, true)) {
            throw ValidationException::withMessages([
                'status' => 'Tindakan ini tidak dapat dilakukan '
                    . 'pada status reservasi saat ini.',
            ]);
        }
    }

    private function kamarMasihCocok(Reservasi $reservasi): bool
    {
        $kamars = $reservasi->kamars()->get();

        if ($kamars->count() !== (int) $reservasi->jumlah_kamar) {
            return false;
        }

        foreach ($kamars as $kamar) {
            if (
                ! Kamar::whereKey($kamar->id)
                    ->bisaDitetapkan($reservasi)
                    ->exists()
            ) {
                return false;
            }
        }

        return true;
    }

    private function ya(mixed $nilai): bool
    {
        return filter_var($nilai, FILTER_VALIDATE_BOOLEAN);
    }

    /** Kode unik: ArunaStay- diikuti 10 digit acak. */
    private function buatKodeReservasi(): string
    {
        do {
            $kode = 'ArunaStay-'
                . str_pad((string) random_int(0, 9999999999), 10, '0', STR_PAD_LEFT);
        } while (Reservasi::where('kode_reservasi', $kode)->exists());

        return $kode;
    }
}