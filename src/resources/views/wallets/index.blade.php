@extends('layouts.app')

@section('title', 'Kelola Dompet')
@section('content')

<div class="page-head">
    <h1>Dompet / Akun Sumber Dana</h1>
</div>

{{-- Form tambah dompet --}}
<section class="panel">
    <h3>Tambah Dompet Baru</h3>
    <form method="POST" action="{{ route('wallets.store') }}" class="inline stack-row">
        @csrf
        <input type="text" name="name" placeholder="Nama (misal: Bank BRI, GoPay)" maxlength="100" required>
        <select name="type" required>
            <option value="cash">Tunai</option>
            <option value="bank">Bank</option>
            <option value="ewallet">E-Wallet</option>
            <option value="credit_card">Kartu Kredit</option>
        </select>
        <input type="number" name="initial_balance" step="0.01" min="0" placeholder="Saldo awal (Rp)" value="0">
        <input type="text" name="color" placeholder="Warna (misal: #22c55e)" maxlength="10">
        <button class="btn primary">Tambah</button>
    </form>
</section>

{{-- Daftar dompet --}}
<section class="panel">
    <h3>Daftar Dompet</h3>
    <table class="table">
        <thead>
            <tr>
                <th>Nama</th><th>Tipe</th><th class="right">Saldo Awal</th><th class="right">Saldo Saat Ini</th>
                <th class="right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($wallets as $w)
                <tr class="{{ $w->is_archived ? 'row-archived' : '' }}">
                    <td>
                        <span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:{{ $w->color ?: '#999' }}"></span>
                        {{ $w->name }}
                        @if ($w->is_archived)<span class="badge fee">Arsip</span>@endif
                    </td>
                    <td>{{ match ($w->type) { 'cash' => 'Tunai', 'bank' => 'Bank', 'ewallet' => 'E-Wallet', 'credit_card' => 'Kartu Kredit' } }}</td>
                    <td class="right">Rp {{ number_format(\App\Support\Money::toCents($w->initial_balance) / 100, 2, ',', '.') }}</td>
                    <td class="right"><b>Rp {{ number_format(\App\Support\Money::toCents($w->balance) / 100, 2, ',', '.') }}</b></td>
                    <td class="right">
                        <details class="inline-block">
                            <summary class="btn tiny">Edit</summary>
                            <form method="POST" action="{{ route('wallets.update', $w) }}" class="stack-row">
                                @csrf @method('PUT')
                                <input type="text" name="name" value="{{ $w->name }}" required>
                                <select name="type">
                                    @foreach (['cash' => 'Tunai', 'bank' => 'Bank', 'ewallet' => 'E-Wallet', 'credit_card' => 'Kartu Kredit'] as $k => $v)
                                        <option value="{{ $k }}" @selected($w->type === $k)>{{ $v }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="color" value="{{ $w->color }}" maxlength="10" placeholder="Warna">
                                <label class="checkbox">
                                    <input type="checkbox" name="is_archived" value="1" @checked($w->is_archived)> Arsip
                                </label>
                                <button class="btn tiny">Simpan</button>
                            </form>
                        </details>

                        <details class="inline-block">
                            <summary class="btn tiny">Sesuaikan Saldo</summary>
                            <form method="POST" action="{{ route('wallets.reconcile', $w) }}" class="stack-row">
                                @csrf
                                <input type="number" name="actual_balance" step="0.01"
                                       value="{{ number_format(\App\Support\Money::toCents($w->balance) / 100, 2, '.', '') }}" required>
                                <button class="btn tiny">Rekonsiliasi</button>
                            </form>
                            <small class="muted">Masukkan saldo aktual (mis. dari m-banking). Selisih dicatat otomatis.</small>
                        </details>

                        <form method="POST" action="{{ route('wallets.destroy', $w) }}" class="inline"
                              onsubmit="return confirm('Hapus dompet ini?')">
                            @csrf @method('DELETE')
                            <button class="btn tiny danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted center">Belum ada dompet.</td></tr>
            @endforelse
        </tbody>
    </table>
    <p class="muted"><small>Dompet dengan riwayat transaksi otomatis diarsipkan saat dihapus agar saldo tetap akurat.</small></p>
</section>

@endsection