@extends('layouts.app')

@section('title', 'Daftar — FinansialKu')
@section('content')
<div class="auth-card">
    <h2>Buat Akun Baru</h2>

    <form method="POST" action="{{ route('register') }}" class="stack">
        @csrf
        <label>Username
            <input type="text" name="username" value="{{ old('username') }}" minlength="3" maxlength="50" required>
        </label>
        <label>Password
            <input type="password" name="password" minlength="6" required>
        </label>
        <label>Konfirmasi Password
            <input type="password" name="password_confirmation" required>
        </label>
        <button type="submit" class="btn primary">Daftar</button>
    </form>

    <p class="muted center">
        Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
    </p>
</div>
@endsection