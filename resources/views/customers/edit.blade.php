@extends('layouts.app')

@section('content')
<div class="hero"><div><h1 style="margin:0 0 8px;">Edit Customer</h1></div></div>

<div class="card">
    <form method="POST" action="{{ route('customers.update', $customer) }}" class="stack">
        @csrf
        @method('PUT')
        <div class="grid grid-2">
            <div><label>Nama</label><input type="text" name="name" value="{{ old('name', $customer->name) }}" required></div>
            <div><label>Email</label><input type="email" name="email" value="{{ old('email', $customer->email) }}"></div>
            <div><label>Telepon</label><input type="text" name="phone" value="{{ old('phone', $customer->phone) }}"></div>
        </div>
        <div><label>Alamat</label><textarea name="address">{{ old('address', $customer->address) }}</textarea></div>
        <div class="actions">
            <button type="submit" class="btn btn-primary">Update</button>
            <a class="btn btn-secondary" href="{{ route('customers.index') }}">Kembali</a>
        </div>
    </form>
</div>
@endsection