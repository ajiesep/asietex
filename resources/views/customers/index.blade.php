@extends('layouts.app')

@section('content')
<div class="hero">
    <div>
        <h1 style="margin:0 0 8px;">Master Customer</h1>
        
    </div>
    <a class="btn btn-primary" href="{{ route('customers.create') }}">Tambah Customer</a>
</div>

<div class="card">
    <table>
        <thead>
        <tr>
            <th>Nama</th>
            <th>Email</th>
            <th>Telepon</th>
            <th>Aksi</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($customers as $customer)
            <tr>
                <td>{{ $customer->name }}</td>
                <td>{{ $customer->email ?? '-' }}</td>
                <td>{{ $customer->phone ?? '-' }}</td>
                <td class="actions">
                    <a class="btn btn-secondary" href="{{ route('customers.edit', $customer) }}">Edit</a>
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Hapus customer ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Hapus</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4">Belum ada data customer.</td></tr>
        @endforelse
        </tbody>
    </table>
    <div style="margin-top:16px;">{{ $customers->links() }}</div>
</div>
@endsection