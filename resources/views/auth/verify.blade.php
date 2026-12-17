@extends('layouts.supabase')

@section('title', 'Verifikasi Email')
@section('page', 'verify')

@section('content')
    <div class="section">
        <p class="verify-icon" aria-hidden="true">✉</p>
        <p class="verify-text">Pendaftaran berhasil! Kami sudah mengirim tautan verifikasi ke <strong id="verifyEmail">email kamu</strong>. Buka tautan itu untuk mengaktifkan akun, lalu masuk.</p>
        <a href="{{ route('login') }}" class="btn">Ke halaman masuk</a>
        <p class="send-note">Tidak menemukan emailnya? Periksa folder spam.</p>
    </div>
@endsection
