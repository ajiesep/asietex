@extends('layouts.app')

@section('content')
<div class="hero">
    <div>
        <h1 style="margin:0 0 8px;">Detail Transaksi</h1>
        <p class="muted" style="margin:0;">{{ $sale->invoice_number }}</p>
    </div>
    <a class="btn btn-secondary" href="{{ route('transactions.index') }}">Kembali</a>
</div>

<div class="grid grid-2">
    <div class="card">
        <div class="stack">
            <div><strong>Customer:</strong> {{ $sale->customer->name ?? '-' }}</div>
            <div><strong>Tanggal:</strong> {{ $sale->sale_date->format('d/m/Y') }}</div>
            <div><strong>Status:</strong> {{ ucfirst($sale->payment_status) }}</div>
            <div><strong>Total:</strong> {{ number_format($sale->total_amount, 2, ',', '.') }}</div>
            <div><strong>Catatan:</strong> {{ $sale->notes ?? '-' }}</div>
        </div>
    </div>

    <div class="card">
        <h3 style="margin-top:0;">Item</h3>
        <table>
            <thead>
            <tr>
                <th>Produk</th>
                <th>Qty</th>
                <th>Subtotal</th>
            </tr>
            </thead>
            <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td>{{ $item->product->name ?? '-' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format($item->subtotal, 2, ',', '.') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection