@extends('layouts.app')

@section('content')
<div class="hero">
    <div>
        <h1 style="margin:0 0 8px;">Master Produk</h1>
        
    </div>
    <a class="btn btn-primary" href="{{ route('products.create') }}">Tambah Produk</a>
</div>

<div class="card">
    <table>
        <thead>
        <tr>
            <th>Nama</th>
            <th>SKU</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Aksi</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($products as $product)
            <tr>
                <td>{{ $product->name }}</td>
                <td>{{ $product->sku }}</td>
                <td>{{ number_format($product->price, 2, ',', '.') }}</td>
                <td>{{ $product->stock }}</td>
                <td class="actions">
                    <a class="btn btn-secondary" href="{{ route('products.edit', $product) }}">Edit</a>
                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Hapus produk ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada data produk.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:16px;">{{ $products->links() }}</div>
</div>
@endsection