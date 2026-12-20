@extends('layouts.app')

@section('title', 'Masuk — FinansialKu')
@section('content')
<div class="auth-card">
    <h2>Masuk</h2>
    <p class="muted">Personal Finance & Budgeting</p>

    <form method="POST" action="{{ route('login') }}" class="stack">
        @csrf
        <label>Username
            <input type="text" name="username" value="{{ old('username') }}" required autofocus>
        </label>
        <label>Password
            <input type="password" name="password" required>
        </label>
        <label class="checkbox">
            <input type="checkbox" name="remember"> Ingat saya
        </label>
        <button type="submit" class="btn primary">Masuk</button>
    </form>

    <p class="muted center">
        Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a>
    </p>
</div>
@endsection