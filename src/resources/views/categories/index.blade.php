@extends('layouts.app')

@section('title', 'Kelola Kategori')
@section('content')

<div class="page-head">
    <h1>Kategori</h1>
</div>

<section class="panel">
    <h3>Tambah Kategori</h3>
    <form method="POST" action="{{ route('categories.store') }}" class="inline stack-row">
        @csrf
        <input type="text" name="name" placeholder="Nama kategori" maxlength="100" required>
        <select name="type">
            <option value="expense">Pengeluaran</option>
            <option value="income">Pemasukan</option>
        </select>
        <input type="text" name="color" placeholder="Warna (misal: #ef4444)" maxlength="10">
        <button class="btn primary">Tambah</button>
    </form>
</section>

@foreach (['expense' => 'Kategori Pengeluaran', 'income' => 'Kategori Pemasukan'] as $group => $judul)
    <section class="panel">
        <h3>{{ $judul }}</h3>
        <table class="table">
            <thead>
                <tr><th>Nama</th><th>Status</th><th class="right">Aksi</th></tr>
            </thead>
            <tbody>
                @foreach ($categories->where('type', $group) as $c)
                    <tr>
                        <td>
                            @if ($c->color)
                                <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $c->color }}"></span>
                            @endif
                            {{ $c->name }}
                            @if ($c->is_system)<span class="badge">Bawaan</span>@endif
                        </td>
                        <td>{{ $c->isProtected() ? 'Sistem — tidak bisa dihapus' : 'Kustom' }}</td>
                        <td class="right">
                            <details class="inline-block">
                                <summary class="btn tiny">Edit</summary>
                                <form method="POST" action="{{ route('categories.update', $c) }}" class="stack-row">
                                    @csrf @method('PUT')
                                    <input type="text" name="name" value="{{ $c->name }}" required>
                                    <select name="type">
                                        <option value="expense" @selected($c->type === 'expense')>Pengeluaran</option>
                                        <option value="income" @selected($c->type === 'income')>Pemasukan</option>
                                    </select>
                                    <input type="text" name="color" value="{{ $c->color }}" maxlength="10">
                                    <button class="btn tiny">Simpan</button>
                                </form>
                            </details>
                            @unless ($c->isProtected())
                                <form method="POST" action="{{ route('categories.destroy', $c) }}" class="inline"
                                      onsubmit="return confirm('Hapus kategori ini?')">
                                    @csrf @method('DELETE')
                                    <button class="btn tiny danger">Hapus</button>
                                </form>
                            @endunless
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endforeach

@endsection