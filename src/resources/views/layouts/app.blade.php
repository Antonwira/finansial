<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'FinansialKu')</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('styles')
</head>
<body>
<header class="topbar">
    <div class="brand">💰 FinansialKu</div>
    <nav>
        @auth
            <a href="{{ route('dashboard') }}">Ringkasan Tahun</a>
            <a href="{{ route('wallets.index') }}">Dompet</a>
            <a href="{{ route('categories.index') }}">Kategori</a>
            <span class="user">{{ Auth::user()->username }}</span>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="btn-link">Keluar</button>
            </form>
        @endauth
    </nav>
</header>

<main class="container">
    @if (session('status'))
        <div class="flash success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="flash error">
            <ul>
                @foreach ($errors->all() as $e)
                    <li>{{ $e }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>

@stack('scripts')
</body>
</html>