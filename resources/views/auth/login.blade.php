@extends('layouts.supabase')

@section('title', 'Masuk Akun')
@section('page', 'login')

@section('content')
    <form id="loginForm" novalidate>
        <div id="formNotice" class="notice" role="alert" hidden></div>
        <div class="field">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required placeholder="Masukkan email kamu" aria-describedby="email-error">
            <p id="email-error" class="field-error"></p>
        </div>
        <div class="field">
            <label for="password">Kata Sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi" aria-describedby="password-error">
            <p id="password-error" class="field-error"></p>
        </div>
        <button type="submit" class="btn" data-busy="Sedang masuk...">Masuk</button>
        <p class="alt-link">Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a></p>
    </form>
@endsection
