@extends('layouts.app')

@section('content')
<div class="hero">
    <div>
        <h1 style="margin:0 0 8px;">Tambah Produk</h1>
    </div>
</div>

<div class="card">
    <form method="POST" action="{{ route('products.store') }}" class="stack">
        @csrf
        <div class="grid grid-2">
            <div><label>Nama</label><input type="text" name="name" value="{{ old('name') }}" required></div>
            <div><label>SKU</label><input type="text" name="sku" value="{{ old('sku') }}" required></div>
            <div><label>Harga</label><input type="number" step="0.01" name="price" value="{{ old('price', 0) }}" required></div>
            <div><label>Stok</label><input type="number" name="stock" value="{{ old('stock', 0) }}" required></div>
        </div>
        <div><label>Deskripsi</label><textarea name="description">{{ old('description') }}</textarea></div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a class="btn btn-secondary" href="{{ route('products.index') }}">Batal</a>
        </div>
    </form>
</div>
@endsection