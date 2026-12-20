@php
    $tx = $tx ?? null;
    $type = $tx?->type ?? $preset ?? 'expense';
    $dateVal = $tx?->transaction_date?->format('Y-m-d') ?? $defaultDate ?? now()->toDateString();
@endphp

<form method="POST" action="{{ $action }}" class="stack" id="tx-form">
    @csrf
    @if ($tx)
        @method('PUT')
    @endif

    <div class="form-grid">
        <label>Jenis Transaksi
            <select name="type" id="f-type" class="tx-toggle">
                <option value="income" @selected($type === 'income')>Pemasukan</option>
                <option value="expense" @selected($type === 'expense')>Pengeluaran</option>
                <option value="transfer" @selected($type === 'transfer')>Transfer antar akun</option>
            </select>
        </label>

        <label>Dompet / Akun (Sumber Dana)
            <select name="wallet_id" required>
                @foreach ($wallets as $w)
                    <option value="{{ $w->id }}" @selected($tx?->wallet_id == $w->id)>{{ $w->name }}</option>
                @endforeach
            </select>
        </label>

        <label id="wrap-to-wallet">
            Tujuan Transfer
            <select name="to_wallet_id">
                <option value="">— pilih dompet tujuan —</option>
                @foreach ($wallets as $w)
                    <option value="{{ $w->id }}" @selected($tx?->to_wallet_id == $w->id)>{{ $w->name }}</option>
                @endforeach
            </select>
        </label>

        <label id="wrap-cat-income">
            Kategori Pemasukan
            <select name="category_id">
                <option value="">— pilih kategori —</option>
                @foreach ($incomeCategories as $c)
                    <option value="{{ $c->id }}" @selected($tx?->category_id == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </label>

        <label id="wrap-cat-expense">
            Kategori Pengeluaran
            <select name="category_id">
                <option value="">— pilih kategori —</option>
                @foreach ($expenseCategories as $c)
                    <option value="{{ $c->id }}" @selected($tx?->category_id == $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </label>

        <label>Nominal (Rp)
            <input type="number" name="amount" step="0.01" min="0"
                   value="{{ old('amount', $tx?->amount ?? '') }}" required>
        </label>

        <label>Biaya Admin (Rp)
            <small>opsional — memotong saldo dompet terkait</small>
            <input type="number" name="admin_fee" step="0.01" min="0"
                   value="{{ old('admin_fee', $tx?->admin_fee ?? '0') }}">
        </label>

        <label id="wrap-fee-wallet">
            Potongan Biaya Diambil Dari
            <select name="fee_wallet_id">
                <option value="">— dompet utama (default) —</option>
                @foreach ($wallets as $w)
                    <option value="{{ $w->id }}" @selected($tx?->fee_wallet_id == $w->id)>{{ $w->name }}</option>
                @endforeach
            </select>
        </label>

        <label>Tanggal
            <input type="date" name="transaction_date"
                   value="{{ old('transaction_date', $dateVal) }}" required>
        </label>

        <label class="span-2">Catatan
            <input type="text" name="note" maxlength="255"
                   value="{{ old('note', $tx?->note ?? '') }}" placeholder="opsional">
        </label>
    </div>

    <button type="submit" class="btn primary">{{ $submit ?? 'Simpan Transaksi' }}</button>
</form>

@push('scripts')
<script>
(function () {
    var form = document.getElementById('tx-form');
    if (!form) return;

    var toggle = function () {
        var t = form.querySelector('#f-type').value;
        var map = {
            'wrap-to-wallet': t === 'transfer',
            'wrap-cat-income': t === 'income',
            'wrap-cat-expense': t === 'expense',
            'wrap-fee-wallet': t !== 'adjustment'
        };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            el.style.display = map[id] ? '' : 'none';
            el.querySelectorAll('select, input').forEach(function (i) {
                i.disabled = !map[id];
            });
        });
    };

    form.querySelector('#f-type').addEventListener('change', toggle);
    toggle();
})();
</script>
@endpush