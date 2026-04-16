@extends('layouts.app')

@section('content')
<div class="hero">
    <div>
        <h1 style="margin:0 0 8px;">Transaksi</h1>
        
    </div>
    <a class="btn btn-primary" href="{{ route('transactions.create') }}">Tambah Transaksi</a>
</div>

<div class="card">
    <table>
        <thead>
        <tr>
            <th>No. Invoice</th>
            <th>Customer</th>
            <th>Tanggal</th>
            <th>Total</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($sales as $sale)
            <tr>
                <td>{{ $sale->invoice_number }}</td>
                <td>{{ $sale->customer->name ?? '-' }}</td>
                <td>{{ $sale->sale_date->format('d/m/Y') }}</td>
                <td>{{ number_format($sale->total_amount, 2, ',', '.') }}</td>
                <td>{{ ucfirst($sale->payment_status) }}</td>
                <td class="actions">
                    <a class="btn btn-secondary" href="{{ route('transactions.show', $sale) }}">Detail</a>
                    <a class="btn btn-primary" href="{{ route('transactions.edit', $sale) }}">Edit</a>
                    <form method="POST" action="{{ route('transactions.destroy', $sale) }}" onsubmit="return confirm('Hapus transaksi ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada transaksi.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:16px;">{{ $sales->links() }}</div>
</div>
@endsection