@extends('layouts.app')

@section('title', \Carbon\Carbon::create()->month($month)->translatedFormat('F').' '.$year)
@section('content')

@php $namaBulan = \Carbon\Carbon::create()->month($month)->translatedFormat('F'); @endphp

<div class="page-head">
    <a href="{{ route('dashboard', ['year' => $year]) }}" class="btn">← Kembali ke Ringkasan Tahun</a>
    <h1>{{ $namaBulan }} {{ $year }}</h1>
</div>

{{-- Ringkasan bulan berjalan --}}
<div class="cards compact">
    <div class="card stat">
        <span class="label">Pemasukan</span>
        <span class="money income">Rp {{ number_format($totals['income'] / 100, 2, ',', '.') }}</span>
    </div>
    <div class="card stat">
        <span class="label">Pengeluaran</span>
        <span class="money expense">Rp {{ number_format($totals['expense'] / 100, 2, ',', '.') }}</span>
    </div>
    <div class="card stat">
        <span class="label">Selisih</span>
        <span class="money {{ $totals['net'] >= 0 ? 'income' : 'expense' }}">
            {{ $totals['net'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($totals['net']) / 100, 2, ',', '.') }}
        </span>
    </div>
</div>

{{-- Tombol tambah transaksi --}}
<button type="button" class="btn secondary" id="btn-tambah" onclick="document.getElementById('add-tx').hidden = !document.getElementById('add-tx').hidden">
    + Tambah Transaksi
</button>

<div id="add-tx" hidden class="panel">
    <h3>Tambah Transaksi Baru</h3>
    @include('partials.transaction-form', [
        'action' => route('transactions.store'),
        'preset' => 'expense',
        'submit' => 'Simpan Transaksi',
    ])
</div>

{{-- Progress anggaran bulan ini --}}
<section class="panel">
    <h3>Progress Anggaran (Budgeting)</h3>

    @forelse ($budgets as $b)
        <div class="budget-item">
            <div class="budget-head">
                <span class="budget-name">{{ $b['category']?->name }}</span>
                <span class="budget-amount">
                    Rp {{ number_format($b['spent'] / 100, 2, ',', '.') }} /
                    Rp {{ number_format($b['limit'] / 100, 2, ',', '.') }}
                    ({{ number_format($b['percent'], 1) }}%)
                </span>
            </div>
            <div class="progress"><div class="bar {{ $b['percent'] > 100 ? 'over' : ($b['percent'] > 75 ? 'warn' : 'ok') }}" style="width: {{ min($b['percent'], 100) }}%"></div></div>

            <form method="POST" action="{{ route('budgets.store') }}" class="inline">
                @csrf
                <input type="hidden" name="category_id" value="{{ $b['category']->id }}">
                <input type="hidden" name="period" value="{{ $period }}">
                <input type="number" name="limit_amount" step="0.01" min="0" value="{{ $b['limit'] / 100 }}">
                <button class="btn small">Update</button>
            </form>
            <form method="POST" action="{{ route('budgets.destroy', $b['budget']) }}" class="inline" onsubmit="return confirm('Hapus anggaran ini?')">
                @csrf @method('DELETE')
                <button class="btn small danger">Hapus</button>
            </form>
        </div>
    @empty
        <p class="muted">Belum ada anggaran untuk bulan ini.</p>
    @endforelse

    <details class="add-budget">
        <summary>Tambah / Ubah anggaran</summary>
        <form method="POST" action="{{ route('budgets.store') }}" class="inline stack-row">
            @csrf
            <input type="hidden" name="period" value="{{ $period }}">
            <select name="category_id" required>
                <option value="">— pilih kategori pengeluaran —</option>
                @foreach ($expenseCategories as $c)
                    <option value="{{ $c->id }}">{{ $c->name }}</option>
                @endforeach
            </select>
            <input type="number" name="limit_amount" step="0.01" min="0" placeholder="Batas (Rp)" required>
            <button class="btn primary small">Simpan Anggaran</button>
        </form>
    </details>
</section>

{{-- Filter --}}
<section class="panel">
    <h3>Daftar Transaksi ({{ $transactions->total() }})</h3>
    <form method="GET" action="{{ route('month.show', ['year' => $year, 'month' => $month]) }}" class="inline stack-row">
        <select name="wallet_id">
            <option value="">Semua dompet</option>
            @foreach ($wallets as $w)
                <option value="{{ $w->id }}" @selected(request('wallet_id') == $w->id)>{{ $w->name }}</option>
            @endforeach
        </select>
        <select name="category_id">
            <option value="">Semua kategori</option>
            @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>
            @endforeach
        </select>
        <button class="btn small">Filter</button>
        <a href="{{ route('month.show', ['year' => $year, 'month' => $month]) }}" class="btn small">Reset</a>
    </form>

    <table class="table">
        <thead>
            <tr>
                <th>Tanggal</th><th>Tipe</th><th>Keterangan</th><th>Dompet</th>
                <th class="right">Nominal</th><th class="right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transactions as $t)
                @php
                    $wilayah = $t->wallet?->name
                        . ($t->type === 'transfer' && $t->toWallet ? ' → '.$t->toWallet->name : '');
                @endphp
                <tr>
                    <td>{{ $t->transaction_date->format('d M Y') }}</td>
                    <td>
                        @if ($t->isFeeRow())
                            <span class="badge fee">Biaya Admin</span>
                        @else
                            <span class="badge {{ $t->type }}">
                                {{ match ($t->type) {
                                    'income' => 'Pemasukan',
                                    'expense' => 'Pengeluaran',
                                    'transfer' => 'Transfer',
                                    'adjustment' => ($t->amountCents() >= 0 ? 'Penyesuaian +' : 'Penyesuaian −'),
                                    default => $t->type,
                                } }}
                            </span>
                        @endif
                    </td>
                    <td>
                        {{ $t->note ?: ($t->category?->name ?? '—') }}
                        @if ($t->parent)
                            <small class="muted">(dari #{{ $t->parent_id }})</small>
                        @elseif ($t->feeChildren()->count())
                            <small class="muted">+ biaya admin Rp {{ number_format($t->admin_fee, 2, ',', '.') }}</small>
                        @endif
                    </td>
                    <td>{{ $wilayah }}</td>
                    <td class="right {{ $t->type === 'expense' || ($t->type === 'adjustment' && $t->amountCents() < 0) ? 'expense' : 'income' }}">
                        {{ ($t->type === 'income' || $t->type === 'transfer' || ($t->type === 'adjustment' && $t->amountCents() >= 0) ? '+' : '−') }}
                        Rp {{ number_format(abs($t->amountCents()) / 100, 2, ',', '.') }}
                    </td>
                    <td class="right actions">
                        @auth
                            <a href="{{ route('transactions.edit', $t) }}" class="btn tiny">Edit</a>
                            <form method="POST" action="{{ route('transactions.destroy', $t) }}" class="inline" onsubmit="return confirm('Hapus transaksi? Saldo akan dikembalikan otomatis.')">
                                @csrf @method('DELETE')
                                <button class="btn tiny danger">Hapus</button>
                            </form>
                        @endauth
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted center">Belum ada transaksi pada bulan ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    {{ $transactions->links() }}
</section>

{{-- Transaksi terhapus (soft delete) --}}
@php
    $trashed = App\Models\Transaction::withTrashed()
        ->where('user_id', auth()->id())
        ->whereBetween('transaction_date', [$start, $end])
        ->whereNotNull('deleted_at')
        ->orderByDesc('transaction_date')->limit(20)->get();
@endphp
@if ($trashed->count())
    <section class="panel">
        <h3>Transaksi Terhapus (dapat dipulihkan)</h3>
        <table class="table">
        @foreach ($trashed as $t)
            <tr>
                <td>{{ $t->transaction_date->format('d M Y') }}</td>
                <td>{{ $t->type }} — {{ $t->note ?: $t->category?->name }}</td>
                <td class="right">
                    <form method="POST" action="{{ route('transactions.restore', $t) }}" class="inline">
                        @csrf
                        <button class="btn tiny">Pulihkan</button>
                    </form>
                </td>
            </tr>
        @endforeach
        </table>
    </section>
@endif

@endsection