@php
    $pengguna = auth()->user();
    $sebagaiAdmin = $pengguna && $pengguna->can('lihat laporan') && ! $pengguna->can('kelola reservasi');
    $sebagaiResepsionis = $pengguna && $pengguna->can('kelola reservasi');
    $sebagaiTamu = $pengguna && $pengguna->can('lihat reservasi sendiri');
    $kelasPeran = $sebagaiAdmin
        ? 'role-admin'
        : ($sebagaiResepsionis ? 'role-receptionist' : ($sebagaiTamu ? 'role-guest' : 'role-visitor'));
    $namaHotel = config('hotel.nama');
    // Penanda menu yang sedang dibuka (dipakai semua peran, termasuk tamu yang belum login).
    $aktif = fn (string ...$rute) => request()->routeIs(...$rute) ? 'aria-current="page"' : '';
    $di = request()->routeIs('home');
@endphp
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') · {{ $namaHotel }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@400;500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="{{ $kelasPeran }}">
    <header class="site-header {{ $sebagaiAdmin ? 'site-header-admin' : '' }}">
        <div class="container header-inner {{ $sebagaiAdmin ? 'header-inner-admin' : '' }}">
            <a class="brand" href="{{ $sebagaiAdmin ? route('admin.dashboard') : route('home') }}">{{ $namaHotel }}</a>
            <button type="button" class="nav-toggle" data-nav-toggle aria-expanded="false" aria-controls="menu-utama">Menu</button>
            <nav id="menu-utama" class="{{ $sebagaiAdmin ? 'admin-main-navigation' : '' }}" aria-label="Navigasi utama">
                @unless ($sebagaiAdmin)
                    <a href="{{ route('home') }}#katalog" @if($di) data-nav-hash="katalog" @endif {!! $aktif('home', 'katalog.show') !!}>Kamar &amp; Suite</a>
                    <a href="{{ route('home') }}#kalender" @if($di) data-nav-hash="kalender" @endif>Kalender</a>
                    <a href="{{ route('katalog.tersedia') }}" {!! $aktif('katalog.tersedia', 'reservasi.ringkasan', 'reservasi.masuk') !!}>Cari Kamar</a>
                @endunless
                @guest
                    <a href="{{ route('login') }}" {!! $aktif('login') !!}>Masuk</a>
                    <a class="button button-small" href="{{ route('register') }}">Daftar</a>
                @else
                    @if ($sebagaiAdmin)
                        <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
                        <a href="{{ route('admin.tipe.index') }}" @if(request()->routeIs('admin.tipe.*')) aria-current="page" @endif>Tipe &amp; Tarif</a>
                        <a href="{{ route('admin.kamar.index') }}" @if(request()->routeIs('admin.kamar.*')) aria-current="page" @endif>Inventaris Kamar</a>
                        <a href="{{ route('admin.staf.index') }}" @if(request()->routeIs('admin.staf.*')) aria-current="page" @endif>Akun Staf</a>
                        <a href="{{ route('admin.pengaturan') }}" @if(request()->routeIs('admin.pengaturan*')) aria-current="page" @endif>Pengaturan Hotel</a>
                        <a href="{{ route('admin.laporan') }}" @if(request()->routeIs('admin.laporan*')) aria-current="page" @endif>Laporan</a>
                    @else
                        @can('lihat reservasi sendiri')
                            <a href="{{ route('tamu.dashboard') }}" {!! $aktif('tamu.dashboard') !!}>Dashboard</a>
                        @endcan
                        @can('kelola reservasi')
                            <a href="{{ route('resepsionis.dashboard') }}" {!! $aktif('resepsionis.*') !!}>Dashboard</a>
                        @endcan
                        @role('tamu|resepsionis')
                            <a href="{{ route('reservasi.index') }}" {!! $aktif('reservasi.index', 'reservasi.show', 'reservasi.konfirmasi', 'reservasi.kamar.*', 'reservasi.bukti*', 'reservasi.verifikasi', 'reservasi.check-*') !!}>Reservasi</a>
                        @endrole
                        @can('ubah status kamar')
                            <a href="{{ route('operasional.kamar') }}" {!! $aktif('operasional.*') !!}>Status Kamar</a>
                        @endcan
                    @endif
                    <a href="{{ route('profil.edit') }}" {!! $aktif('profil.*') !!}>Profil</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="button button-small button-outline">Keluar</button>
                    </form>
                @endguest
            </nav>
        </div>
    </header>
    <main class="container main @yield('main-class') {{ request()->routeIs('admin.*') ? 'main-admin' : '' }}">
        @if (session('success'))
            <p class="notice" role="status" data-auto-dismiss>{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @yield('content')
    </main>
    @unless (request()->routeIs('admin.*'))
    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a class="brand" href="{{ route('home') }}">{{ $namaHotel }}</a>
                <p class="footer-desc">{{ config('hotel.tagline') }} Penginapan nyaman dengan layanan resepsionis dan reservasi online yang transparan.</p>
                <p class="footer-hours">Check-in {{ \App\Models\Pengaturan::ambil('jam_check_in') }} WIB · Check-out {{ \App\Models\Pengaturan::ambil('jam_check_out') }} WIB</p>
            </div>
            <div class="footer-col">
                <h3>Hubungi Kami</h3>
                <ul class="footer-list">
                    <li>
                        WhatsApp:
                        <a href="https://wa.me/{{ config('hotel.kontak.whatsapp') }}" target="_blank" rel="noopener noreferrer">{{ config('hotel.kontak.whatsapp_tampil') }}</a>
                    </li>
                    <li>Telepon: {{ config('hotel.kontak.telepon') }}</li>
                    <li>Email: <a href="mailto:{{ config('hotel.kontak.email') }}">{{ config('hotel.kontak.email') }}</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h3>Lokasi &amp; Informasi</h3>
                <ul class="footer-list">
                    <li>{{ config('hotel.kontak.alamat') }}</li>
                    <li>Resepsionis buka 24 jam</li>
                    @unless ($sebagaiAdmin)
                        <li>
                            <a href="{{ route('home') }}#katalog">Kamar &amp; Suite</a>
                            · <a href="{{ route('katalog.tersedia') }}">Cek Ketersediaan</a>
                        </li>
                    @endunless
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $namaHotel }}. Seluruh hak cipta dilindungi.</span>
            <span>Penginapan nyaman · Jakarta</span>
        </div>
    </footer>
    @endunless
</body>
</html>