@extends('layouts.app')

@section('content')
<div class="hero">
    <div>
        <h1 style="margin:0 0 8px;">Edit Produk</h1>
    </div>
</div>

<div class="card">
    <form method="POST" action="{{ route('products.update', $product) }}" class="stack">
        @csrf
        @method('PUT')
        <div class="grid grid-2">
            <div><label>Nama</label><input type="text" name="name" value="{{ old('name', $product->name) }}" required></div>
            <div><label>SKU</label><input type="text" name="sku" value="{{ old('sku', $product->sku) }}" required></div>
            <div><label>Harga</label><input type="number" step="0.01" name="price" value="{{ old('price', $product->price) }}" required></div>
            <div><label>Stok</label><input type="number" name="stock" value="{{ old('stock', $product->stock) }}" required></div>
        </div>
        <div><label>Deskripsi</label><textarea name="description">{{ old('description', $product->description) }}</textarea></div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Update</button>
            <a class="btn btn-secondary" href="{{ route('products.index') }}">Kembali</a>
        </div>
    </form>
</div>
@endsection