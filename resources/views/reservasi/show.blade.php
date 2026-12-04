@extends('layouts.hotel')

@section('title', 'Detail Reservasi')

@section('content')

@php
    $user = auth()->user();
    $pembayaran = $reservasi->pembayaran;

    $sebagaiStaf = $user->can('kelola reservasi');          // resepsionis
    $sebagaiTamu = $user->can('upload', $reservasi);        // pemilik reservasi (tamu)
    // Admin tidak punya akses ke halaman ini (policy 'view').

    $statusTampil = $reservasi->statusTampil();
    $statusClass = [
        'menunggu_pembayaran' => 'warning',
        'menunggu_konfirmasi' => 'info',
        'dikonfirmasi' => 'success',
        'check_in' => 'info',
        'selesai' => 'secondary',
        'dibatalkan' => 'danger',
        'kedaluwarsa' => 'secondary',
        'pembayaran_ditolak' => 'danger',
    ];

    $rupiah = fn ($nilai) => 'Rp ' . number_format((float) $nilai, 0, ',', '.');
    $kamarsDitetapkan = $reservasi->daftarKamar();
    $bank = [
        'name' => \App\Models\Pengaturan::ambil('bank_nama'),
        'account' => \App\Models\Pengaturan::ambil('bank_rekening'),
        'holder' => \App\Models\Pengaturan::ambil('bank_pemilik'),
    ];
    $sisaDetik = $reservasi->sisaDetikBayar();

    $labelBayar = match (true) {
        ! $pembayaran => match ($reservasi->status) {
            'dibatalkan' => 'Dibatalkan',
            'kedaluwarsa' => 'Kedaluwarsa (tidak dibayar)',
            default => 'Belum ada pembayaran',
        },
        $pembayaran->status === 'menunggu' => 'Menunggu konfirmasi',
        $pembayaran->status === 'valid' => 'Lunas (terkonfirmasi)',
        $pembayaran->status === 'ditolak' => 'Ditolak',
        default => $pembayaran->status,
    };

    $offline = $reservasi->sumber_pemesanan === 'offline';
    $menungguBayar = $reservasi->status === 'menunggu_pembayaran';
    $sebelumCheckIn = in_array($reservasi->status, \App\Models\Reservasi::SEBELUM_CHECK_IN, true);
    $dalamPeriode = today()->gte($reservasi->tanggal_check_in) && today()->lt($reservasi->tanggal_check_out);
    $urlKembali = route('reservasi.index');
@endphp

<div class="reservation-detail-page">

    <div class="detail-heading">
        <div>
            <span class="eyebrow">{{ config('hotel.nama') }}</span>
            <h1>Detail Reservasi</h1>
            <p>
                @if ($sebagaiStaf) Periksa pembayaran, tetapkan kamar, lalu proses check-in dan check-out.
                @else Informasi lengkap pemesanan dan pembayaran kamar Anda. @endif
            </p>
        </div>

        <a href="{{ $urlKembali }}" class="button button-outline">← Kembali</a>
    </div>

    <section class="reservation-hero-card">
        <div>
            <span class="reservation-code-label">KODE RESERVASI</span>
            <h2>{{ $reservasi->kode_reservasi }}</h2>
            <p>Dibuat pada {{ $reservasi->created_at?->format('d F Y, H:i') }}</p>
        </div>

        <span class="reservation-status status-{{ $statusClass[$statusTampil] ?? 'secondary' }}">
            {{ $reservasi->labelStatus() }}
        </span>
    </section>

    <div class="detail-content-grid">

        <div class="detail-main-column">

            <section class="detail-panel">
                <div class="detail-panel-heading">
                    <span class="detail-icon">♙</span>
                    <div><h3>Informasi Tamu</h3><p>Data identitas pemesan.</p></div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item"><span>Nama Lengkap</span><strong>{{ $reservasi->tamu->nama ?? '-' }}</strong></div>
                    <div class="detail-item"><span>Email</span><strong>{{ $reservasi->tamu->email ?? '-' }}</strong></div>
                    <div class="detail-item"><span>Nomor HP</span><strong>{{ $reservasi->tamu->no_hp ?? '-' }}</strong></div>
                    <div class="detail-item"><span>Nomor Identitas</span><strong>{{ $reservasi->tamu->no_identitas ?? '-' }}</strong></div>
                    <div class="detail-item"><span>Status Pernikahan</span><strong>{{ $reservasi->tamu?->labelStatusPernikahan() ?? '-' }}</strong></div>
                    <div class="detail-item"><span>Sumber Pemesanan</span><strong>{{ ucfirst($reservasi->sumber_pemesanan ?? '-') }}</strong></div>
                </div>
            </section>

            <section class="detail-panel">
                <div class="detail-panel-heading">
                    <span class="detail-icon">▤</span>
                    <div><h3>Informasi Kamar</h3><p>Detail tipe dan kamar yang dipesan.</p></div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item"><span>Tipe Kamar</span><strong>{{ $reservasi->tipeKamar->nama_tipe ?? '-' }}</strong></div>
                    <div class="detail-item"><span>Jumlah Kamar</span><strong>{{ $reservasi->jumlah_kamar }} kamar</strong></div>
                    <div class="detail-item"><span>Jumlah Tamu</span><strong>{{ $reservasi->jumlah_tamu }} orang</strong></div>
                </div>

                <div class="assigned-room-box">
                    <span>Nomor Kamar yang Ditetapkan</span>

                    @if ($kamarsDitetapkan->isNotEmpty())
                        <div class="assigned-room-list">
                            @foreach ($kamarsDitetapkan as $kamar)
                                <div class="assigned-room">
                                    <strong>{{ $kamar->nomor_kamar }}</strong>
                                    <span>Lantai {{ $kamar->lantai }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="room-pending">Nomor kamar belum ditetapkan oleh pihak hotel.</p>
                    @endif
                </div>
            </section>

            <section class="detail-panel">
                <div class="detail-panel-heading">
                    <span class="detail-icon">▦</span>
                    <div><h3>Jadwal Menginap</h3><p>Periode reservasi kamar hotel.</p></div>
                </div>

                <div class="stay-date-grid">
                    <div class="stay-date">
                        <span>CHECK-IN</span>
                        <strong>{{ $reservasi->tanggal_check_in->format('d') }}</strong>
                        <b>{{ $reservasi->tanggal_check_in->format('F Y') }}</b>
                    </div>
                    <div class="stay-duration"><span>{{ $reservasi->jumlahMalam() }} malam</span><div></div></div>
                    <div class="stay-date">
                        <span>CHECK-OUT</span>
                        <strong>{{ $reservasi->tanggal_check_out->format('d') }}</strong>
                        <b>{{ $reservasi->tanggal_check_out->format('F Y') }}</b>
                    </div>
                </div>

                @if ($reservasi->waktu_check_in || $reservasi->waktu_check_out)
                    <div class="detail-grid">
                        <div class="detail-item"><span>Check-in tercatat</span><strong>{{ $reservasi->waktu_check_in?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                        <div class="detail-item"><span>Check-out tercatat</span><strong>{{ $reservasi->waktu_check_out?->format('d/m/Y H:i') ?? '-' }}</strong></div>
                    </div>
                @endif
            </section>

            <section class="detail-panel">
                <div class="detail-panel-heading">
                    <span class="detail-icon">✧</span>
                    <div><h3>Fasilitas dan Permintaan</h3><p>Fasilitas tambahan selama menginap.</p></div>
                </div>

                <div class="detail-grid">
                    <div class="detail-item"><span>Sarapan</span><strong>{{ $reservasi->sarapan ? 'Termasuk' : 'Tidak termasuk' }}</strong></div>
                    <div class="detail-item"><span>Preferensi Merokok</span><strong>{{ $reservasi->merokok ? 'Ya' : 'Tidak' }}</strong></div>
                    <div class="detail-item"><span>Pemandangan</span><strong>Termasuk</strong></div>
                </div>

                <div class="special-request-box">
                    <span>Permintaan Khusus</span>
                    <p>{{ $reservasi->permintaan_khusus ?: 'Tidak ada permintaan khusus.' }}</p>
                </div>
            </section>

            {{-- PENETAPAN KAMAR: hanya resepsionis, hanya kamar kosong (bukan yang dibersihkan/perawatan) --}}
            @if ($sebagaiStaf && $sebelumCheckIn)
                <section class="detail-panel">
                    <div class="detail-panel-heading">
                        <span class="detail-icon">⌂</span>
                        <div>
                            <h3>Penetapan Kamar</h3>
                            <p>Pilih tepat {{ $reservasi->jumlah_kamar }} kamar. Kamar yang dipilih langsung berstatus terisi.</p>
                        </div>
                    </div>

                    @if ($kamarPilihan->isEmpty())
                        <p class="room-pending">Tidak ada kamar kosong yang cocok pada tanggal ini.</p>
                    @else
                        <form action="{{ route('reservasi.kamar.tetapkan', $reservasi) }}" method="POST" data-jumlah="{{ $reservasi->jumlah_kamar }}">
                            @csrf

                            <p class="muted">Dipilih <strong data-hitung>0</strong> dari {{ $reservasi->jumlah_kamar }} kamar.</p>

                            <div class="room-selection-grid">
                                @foreach ($kamarPilihan as $kamar)
                                    <label class="room-selection">
                                        <input type="checkbox" name="kamar_ids[]" value="{{ $kamar->id }}"
                                            @checked($kamarsDitetapkan->contains('id', $kamar->id))>
                                        <span>
                                            <strong>{{ $kamar->nomor_kamar }}</strong>
                                            <small>Lantai {{ $kamar->lantai }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>

                            <button type="submit" class="button">Simpan Penetapan Kamar</button>
                        </form>

                        <script>
                            (() => {
                                const form = document.currentScript.previousElementSibling;
                                const batas = parseInt(form.dataset.jumlah, 10);
                                const kotak = [...form.querySelectorAll('input[type=checkbox]')];
                                const hitung = form.querySelector('[data-hitung]');

                                const perbarui = () => {
                                    const dipilih = kotak.filter((k) => k.checked).length;
                                    hitung.textContent = dipilih;
                                    kotak.forEach((k) => { k.disabled = !k.checked && dipilih >= batas; });
                                };

                                kotak.forEach((k) => k.addEventListener('change', perbarui));
                                perbarui();
                            })();
                        </script>
                    @endif
                </section>
            @endif

            {{-- CHECK-IN / CHECK-OUT: hanya resepsionis --}}
            @if ($sebagaiStaf && in_array($reservasi->status, ['menunggu_pembayaran', 'dikonfirmasi', 'check_in'], true))
                <section class="detail-panel">
                    <div class="detail-panel-heading">
                        <span class="detail-icon">✓</span>
                        <div><h3>Check-in &amp; Check-out</h3><p>Proses kedatangan dan kepulangan tamu.</p></div>
                    </div>

                    @if ($reservasi->status === 'menunggu_pembayaran')
                        <p class="muted">Check-in dapat dilakukan setelah pembayaran dikonfirmasi.</p>
                    @elseif ($reservasi->status === 'dikonfirmasi')
                        @if (! $reservasi->kamarLengkap())
                            <p class="muted">Tetapkan seluruh nomor kamar terlebih dahulu sebelum check-in.</p>
                        @elseif (! $dalamPeriode)
                            <p class="muted">
                                Check-in hanya bisa dilakukan pada periode menginap
                                ({{ $reservasi->tanggal_check_in->format('d M Y') }} – {{ $reservasi->tanggal_check_out->format('d M Y') }}).
                            </p>
                        @else
                            <form method="POST" action="{{ route('reservasi.check-in', $reservasi) }}" data-confirm="Catat check-in tamu ini?">
                                @csrf
                                <button type="submit" class="button">Check-in tamu</button>
                            </form>
                        @endif
                    @else
                        <form method="POST" action="{{ route('reservasi.check-out', $reservasi) }}" data-confirm="Catat check-out tamu ini?">
                            @csrf
                            <button type="submit" class="button">Check-out tamu</button>
                        </form>
                    @endif
                </section>
            @endif

        </div>

        <aside class="detail-sidebar">

            @if ($menungguBayar && $sisaDetik !== null && $pembayaran?->status !== 'menunggu')
                <div class="countdown" data-countdown="{{ $sisaDetik }}" style="margin-bottom:16px">
                    <small>Batas waktu pembayaran</small>
                    <div class="countdown-time" data-countdown-time>{{ gmdate('H:i:s', $sisaDetik) }}</div>
                    <p data-countdown-note>
                        Selesaikan pembayaran sebelum {{ $reservasi->batas_pembayaran->format('d M Y, H:i') }} WIB.
                        Jika waktu habis, reservasi kedaluwarsa dan kamar dilepas.
                    </p>
                </div>
            @endif

            @if ($reservasi->status === 'kedaluwarsa')
                <div class="alert-tolak" style="margin-bottom:16px">
                    <strong>Reservasi kedaluwarsa</strong>
                    Batas waktu pembayaran habis pada {{ $reservasi->dikedaluwarsakan_pada?->format('d M Y, H:i') ?? '-' }} WIB. Kamar sudah dilepas.
                    @if ($sebagaiTamu)
                        <a class="text-link" href="{{ route('katalog.tersedia') }}">Buat reservasi baru</a>
                    @endif
                </div>
            @endif

            <section class="payment-card">
                <span class="eyebrow">{{ config('hotel.nama') }}</span>
                <h3>Rincian Pembayaran</h3>

                <div class="payment-line"><span>Biaya Kamar</span><strong>{{ $rupiah($reservasi->biayaKamar()) }}</strong></div>
                <div class="payment-line"><span>Biaya Sarapan</span><strong>{{ $rupiah($reservasi->biaya_sarapan) }}</strong></div>
                @if ((float) $reservasi->biaya_view > 0)
                    <div class="payment-line"><span>Biaya View (reservasi lama)</span><strong>{{ $rupiah($reservasi->biaya_view) }}</strong></div>
                @endif

                <div class="payment-total">
                    <span>Total Harga</span>
                    <strong>{{ $rupiah($reservasi->total_harga) }}</strong>
                </div>

                <div class="payment-status-box payment-status-box--detail">
                    <span>Status Pembayaran</span>
                    <strong>{{ $labelBayar }}</strong>

                    @if ($pembayaran && $pembayaran->status === 'valid')
                        <div class="payment-extra">
                            <p>Nominal: {{ $rupiah($pembayaran->nominal) }}</p>
                            <p>Tanggal: {{ $pembayaran->tanggal_bayar?->format('d-m-Y H:i') ?? '-' }}</p>
                            {{-- Metode hanya ditampilkan ke tamu dan untuk reservasi offline di kasir --}}
                            @if ($sebagaiTamu || ($sebagaiStaf && $offline))
                                <p>Metode: {{ $pembayaran->metode === 'tunai' ? 'Bayar di tempat' : 'Transfer' }}</p>
                            @endif
                        </div>
                    @endif

                    {{-- BUKTI PEMBAYARAN (tampil untuk resepsionis dan tamu bila ada) --}}
                    @if ($pembayaran?->bukti_bayar)
                        @php
                            $urlBukti = route('reservasi.bukti', $reservasi);
                            $ekstensi = strtolower(pathinfo($pembayaran->bukti_bayar, PATHINFO_EXTENSION));
                        @endphp
                        <div class="payment-extra">
                            <p><strong>Bukti pembayaran</strong></p>
                            @if ($ekstensi === 'pdf')
                                <a class="button button-small button-outline" href="{{ $urlBukti }}" target="_blank" rel="noopener">Buka bukti (PDF)</a>
                            @else
                                <a href="{{ $urlBukti }}" target="_blank" rel="noopener">
                                    <img src="{{ $urlBukti }}" alt="Bukti pembayaran {{ $reservasi->kode_reservasi }}"
                                        style="max-width:100%;border:1px solid var(--line);border-radius:8px">
                                </a>
                            @endif
                        </div>
                    @endif

                    {{-- ===== TAMU: metode pembayaran + unggah bukti ===== --}}
                    @if ($reservasi->status === 'dibatalkan' && $pembayaran?->status === 'ditolak')
                        <div class="alert-tolak">
                            <strong>Reservasi dibatalkan karena bukti pembayaran ditolak</strong>
                            Alasan resepsionis: {{ $pembayaran->catatan_verifikasi ?: '-' }}<br>
                            @if ($sebagaiTamu)
                                Kamu bisa memesan lagi dari halaman <a href="{{ route('katalog.tersedia') }}">Cari Kamar</a>.
                                Butuh bantuan? Hubungi {{ config('hotel.kontak.telepon') }} atau WhatsApp {{ config('hotel.kontak.whatsapp_tampil') }}.
                            @endif
                        </div>
                    @endif

                    @if ($sebagaiTamu && $reservasi->bisaDibayar())
                        <div class="upload-transfer-section">
                            <h4>Metode Pembayaran: Transfer Bank</h4>
                            <p>Transfer sesuai total pembayaran ke rekening berikut, lalu unggah bukti transfer.</p>

                            <div class="payment-extra">
                                <p>Bank: <strong>{{ $bank['name'] ?: 'Belum dikonfigurasi' }}</strong></p>
                                <p>No. rekening: <strong>{{ $bank['account'] ?: 'Belum dikonfigurasi' }}</strong></p>
                                <p>Atas nama: <strong>{{ $bank['holder'] ?: 'Belum dikonfigurasi' }}</strong></p>
                            </div>

                            @if ($pembayaran && $pembayaran->status === 'menunggu')
                                <div class="upload-pending">
                                    Bukti transfer sudah dikirim. Status: menunggu konfirmasi resepsionis.
                                    Anda masih dapat mengganti bukti jika salah.
                                </div>
                            @endif

                            <form action="{{ route('reservasi.bukti.upload', $reservasi) }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <label for="bukti_bayar">Pilih Bukti Transfer</label>
                                <input type="file" id="bukti_bayar" name="bukti_bayar" accept=".jpg,.jpeg,.png,.pdf" required>
                                <small>Format JPG, JPEG, PNG, atau PDF. Maksimal 5 MB.</small>
                                @error('bukti_bayar')<span class="field-error">{{ $message }}</span>@enderror
                                <button type="submit" class="upload-transfer-button">
                                    {{ $pembayaran ? 'Ganti Bukti Transfer →' : 'Kirim Bukti Transfer →' }}
                                </button>
                            </form>
                        </div>
                    @endif


                    {{-- ===== RESEPSIONIS: konfirmasi pembayaran ===== --}}
                    @if ($sebagaiStaf && $menungguBayar)
                        @if ($offline)
                            {{-- Reservasi offline: tanpa unggah bukti --}}
                            <div class="payment-review-actions payment-review-actions--offline">
                                <h4>Pembayaran Tamu Offline</h4>
                                <form method="POST" action="{{ route('reservasi.verifikasi', $reservasi) }}" class="payment-review-form" data-confirm="Konfirmasi pembayaran ini sudah diterima?">
                                    @csrf
                                    <label><input type="radio" name="keputusan" value="tunai" checked> Bayar di tempat (tunai)</label>
                                    <label><input type="radio" name="keputusan" value="transfer"> Transfer (tanpa unggah bukti)</label>
                                    <button type="submit" class="button">Konfirmasi pembayaran diterima</button>
                                </form>
                            </div>
                        @elseif ($pembayaran && $pembayaran->status === 'menunggu' && $pembayaran->bukti_bayar)
                            {{-- Reservasi online: cek bukti lalu konfirmasi / tolak --}}
                            <div class="payment-review-actions">
                                <h4>Periksa Bukti Pembayaran</h4>
                                <p class="muted">Cocokkan bukti di atas dengan total {{ $rupiah($reservasi->total_harga) }}.</p>

                                <form method="POST" action="{{ route('reservasi.verifikasi', $reservasi) }}" data-confirm="Pembayaran sesuai? Reservasi akan dikonfirmasi.">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="valid">
                                    <input type="hidden" name="pembayaran_id" value="{{ $pembayaran->id }}">
                                    <input type="hidden" name="bukti_versi" value="{{ hash('sha256', $pembayaran->bukti_bayar) }}">
                                    <button type="submit" class="button">Konfirmasi pembayaran</button>
                                </form>

                                <form method="POST" action="{{ route('reservasi.verifikasi', $reservasi) }}" class="stack" data-confirm="Tolak pembayaran? Reservasi akan dibatalkan dan kamar tersedia kembali.">
                                    @csrf
                                    <input type="hidden" name="keputusan" value="ditolak">
                                    <input type="hidden" name="pembayaran_id" value="{{ $pembayaran->id }}">
                                    <input type="hidden" name="bukti_versi" value="{{ hash('sha256', $pembayaran->bukti_bayar) }}">
                                    <label class="field">
                                        <span>Alasan penolakan (dibaca tamu)</span>
                                        <textarea name="alasan" rows="2" minlength="5" maxlength="500" required placeholder="Contoh: nominal transfer kurang Rp 50.000 / bukti tidak terbaca"></textarea>
                                    </label>
                                    <p class="hint">Reservasi langsung dibatalkan dan kamarnya tersedia kembali. Alasan di atas akan dibaca tamu.</p>
                                    <button type="submit" class="button button-danger">Tolak &amp; batalkan reservasi</button>
                                </form>
                            </div>
                        @elseif ($pembayaran?->status === 'ditolak')
                            <p class="muted">Bukti ditolak: {{ $pembayaran->catatan_verifikasi }}. Menunggu tamu mengunggah bukti baru sebelum {{ $reservasi->batas_pembayaran?->format('d M Y, H:i') }}.</p>
                        @else
                            <p class="muted">Menunggu tamu mengunggah bukti transfer.</p>
                        @endif
                    @endif
                </div>
            </section>

        </aside>

    </div>

</div>

@endsection