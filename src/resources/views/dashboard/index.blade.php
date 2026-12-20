@extends('layouts.app')

@section('title', 'Ringkasan Tahun '.$year)
@section('content')

<div class="page-head">
    <h1>Ringkasan Tahun {{ $year }}</h1>

    {{-- Year Selector --}}
    <form method="GET" action="{{ route('dashboard') }}" class="inline">
        <label>Tahun
            <select name="year" onchange="this.form.submit()">
                @foreach ($years as $y)
                    <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                @endforeach
            </select>
        </label>
    </form>
</div>

{{-- Kartu ringkasan tahun --}}
<div class="cards">
    <div class="card stat">
        <span class="label">Total Aset</span>
        <span class="money">Rp {{ number_format($totalBalance / 100, 2, ',', '.') }}</span>
    </div>
    <div class="card stat">
        <span class="label">Total Pemasukan</span>
        <span class="money income">Rp {{ number_format($totalIncome / 100, 2, ',', '.') }}</span>
    </div>
    <div class="card stat">
        <span class="label">Total Pengeluaran</span>
        <span class="money expense">Rp {{ number_format($totalExpense / 100, 2, ',', '.') }}</span>
    </div>
    <div class="card stat">
        <span class="label">Net Cashflow</span>
        <span class="money {{ $totalIncome - $totalExpense >= 0 ? 'income' : 'expense' }}">
            {{ ($totalIncome - $totalExpense >= 0 ? '+' : '-') }}Rp {{ number_format(abs($totalIncome - $totalExpense) / 100, 2, ',', '.') }}
        </span>
    </div>
</div>

{{-- Grid 12 kartu bulan (Januari–Desember) --}}
<div class="month-grid">
    @foreach ($months as $m)
        @php
            $namaBulan = \Carbon\Carbon::create()->month($m['month'])->translatedFormat('F');
            $kelas = ! $m['has_data'] ? 'empty'
                    : ($m['net'] >= 0 ? 'good' : 'warn');
        @endphp
        <a href="{{ route('month.show', ['year' => $year, 'month' => $m['month']]) }}"
           class="month-card {{ $kelas }}">
            <div class="month-name">{{ $namaBulan }}</div>

            @if ($m['has_data'])
                <div class="row"><span>Masuk</span><b>Rp {{ number_format($m['income'] / 100, 2, ',', '.') }}</b></div>
                <div class="row"><span>Keluar</span><b>Rp {{ number_format($m['expense'] / 100, 2, ',', '.') }}</b></div>
                <div class="row total {{ $m['net'] >= 0 ? 'income' : 'expense' }}">
                    <span>Selisih</span>
                    <b>{{ $m['net'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($m['net']) / 100, 2, ',', '.') }}</b>
                </div>
            @else
                <div class="no-data">Belum ada transaksi</div>
            @endif
        </a>
    @endforeach
</div>

@endsection