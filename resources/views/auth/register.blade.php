@extends('layouts.hotel')
@section('title', 'Daftar')
@section('content')
<div class="narrow panel auth-panel">
    <span class="eyebrow">{{ config('hotel.nama') }}</span>
    <h1>Daftar sebagai tamu</h1>
    <form class="stack" method="POST" action="{{ route('register') }}">
        @csrf
        <x-field name="name" label="Nama lengkap" required autocomplete="name" />

        <fieldset class="stack" style="border:0;padding:0;margin:0">
            <legend class="hint" style="padding:0">Kontak: isi email atau nomor HP </legend>
            <x-field name="email" label="Email (opsional jika nomor HP diisi)" type="email" autocomplete="email" />
            <x-field name="no_hp" label="Nomor HP (opsional jika email diisi)" type="tel" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx" />
        </fieldset>

        <div class="form-grid">
            <x-field name="no_identitas" label="Nomor identitas (NIK 16 digit)" required maxlength="16" inputmode="numeric" />
            <x-field name="status_pernikahan" label="Status pernikahan" type="select" required>
                <option value="">Pilih status</option>
                @foreach (\App\Support\Kontak::STATUS_PERNIKAHAN as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(old('status_pernikahan') === $nilai)>{{ $label }}</option>
                @endforeach
            </x-field>
        </div>

        <x-field name="password" label="Kata sandi (minimal 8 karakter, huruf kapital, simbol, dan angka)" type="password" required minlength="8" autocomplete="new-password" />
        <x-field name="password_confirmation" label="Ulangi kata sandi" type="password" required autocomplete="new-password" />
        <button class="button button-gold">Buat akun</button>
    </form>
    <p>Sudah punya akun? <a class="text-link" href="{{ route('login') }}">Masuk</a></p>
</div>
@endsection