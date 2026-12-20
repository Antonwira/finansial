@extends('layouts.app')

@section('title', 'Edit Transaksi')
@section('content')

<div class="page-head">
    <a href="{{ route('month.show', [
        'year' => $transaction->transaction_date->year,
        'month' => $transaction->transaction_date->month,
    ]) }}" class="btn">← Kembali</a>
    <h1>Edit Transaksi #{{ $transaction->id }}</h1>
</div>

<div class="panel">
    @include('partials.transaction-form', [
        'action' => route('transactions.update', $transaction),
        'tx' => $transaction,
        'submit' => 'Simpan Perubahan',
    ])
</div>

@endsection