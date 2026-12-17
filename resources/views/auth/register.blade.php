@extends('layouts.supabase')

@section('title', 'Daftar Akun')
@section('page', 'register')

@section('content')
    <form id="registerForm" novalidate>
        <div id="formNotice" class="notice" role="alert" hidden></div>
        <div class="field">
            <label for="name">Nama Lengkap</label>
            <input id="name" name="name" autocomplete="name" maxlength="80" required placeholder="Masukkan nama lengkap kamu" aria-describedby="name-error">
            <p id="name-error" class="field-error"></p>
        </div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required placeholder="Masukkan email kamu" aria-describedby="email-error">
            <p id="email-error" class="field-error"></p>
        </div>
        <div class="field">
            <label for="password">Kata Sandi</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="6" required placeholder="Minimal 6 karakter" aria-describedby="password-error">
            <p id="password-error" class="field-error"></p>
        </div>
        <button type="submit" class="btn" data-busy="Sedang mendaftar...">Daftar sekarang</button>
        <p class="send-note">Kami akan mengirim tautan verifikasi ke email kamu.</p>
        <p class="alt-link">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
    </form>
@endsection
