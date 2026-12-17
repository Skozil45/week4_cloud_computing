@extends('layouts.supabase')

@section('title', 'Kontak Penerima')
@section('page', 'contacts')
@section('card-class', 'wide')

@push('scripts')
    {{-- Browser subscribes to Supabase Realtime directly; the key is the publishable one. --}}
    <script src="https://cdn.jsdelivr.net/npm/@supabase/supabase-js@2.83.0/dist/umd/supabase.js" defer></script>
@endpush

@section('content')
    <div class="toolbar">
        <div class="account">
            <span class="account-name" id="user">Memuat akun…</span>
            <span class="live" id="liveStatus" data-state="off">Menghubungkan pembaruan langsung</span>
        </div>
        <div class="toolbar-actions">
            <a href="{{ route('home') }}" class="btn btn-small btn-ghost">Kirim kartu</a>
            <button id="logoutBtn" type="button" class="btn btn-small btn-ghost">Keluar</button>
        </div>
    </div>

    <section class="section" aria-labelledby="form-title">
        <h2 class="section-title" id="form-title">Tambah kontak</h2>
        <form id="contactForm" novalidate>
            <div id="formNotice" class="notice" role="status" hidden></div>
            <input type="hidden" id="contactId">
            <div class="field-row">
                <div class="field">
                    <label for="name">Nama</label>
                    <input id="name" name="name" autocomplete="off" maxlength="80" required placeholder="Nama penerima" aria-describedby="name-error">
                    <p id="name-error" class="field-error"></p>
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="off" maxlength="254" required placeholder="email@contoh.com" aria-describedby="email-error">
                    <p id="email-error" class="field-error"></p>
                </div>
            </div>
            <div class="field">
                <label for="note">Catatan <span class="optional">(opsional)</span></label>
                <input id="note" name="note" maxlength="255" placeholder="Contoh: teman kampus, ulang tahun 12 Mei" aria-describedby="note-error">
                <p id="note-error" class="field-error"></p>
            </div>
            <div class="form-actions">
                <button id="submitBtn" type="submit" class="btn" data-busy="Menyimpan...">Simpan kontak</button>
                <button id="cancelBtn" type="button" class="btn btn-ghost" hidden>Batal</button>
            </div>
        </form>
    </section>

    <section class="section" aria-labelledby="list-title">
        <h2 class="section-title" id="list-title">Daftar kontak <span class="count" id="contactCount"></span></h2>
        <ul class="contact-list" id="contactList">
            <li class="empty">Memuat kontak…</li>
        </ul>
    </section>
@endsection
