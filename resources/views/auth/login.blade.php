@extends('layouts.app')

@section('content')
<div class="card login-card">
    <div class="stack">
        <div>
            <h1 style="margin:0 0 8px;">Login Asietex Sinar Indopratama</h1>
            <p class="muted" style="margin:0;">Gunakan akun admin bawaan untuk masuk ke sistem.</p>
        </div>

        <form method="POST" action="{{ route('login.attempt') }}" class="stack">
            @csrf
            <div>
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div>
                <label>Password</label>
                <input type="password" name="password" required>
            </div>
            <label style="display:flex;gap:8px;align-items:center;">
                <input type="checkbox" name="remember" style="width:auto;">
                Ingat saya
            </label>
            <button type="submit" class="btn btn-primary">Masuk</button>
        </form>

        <div class="panel">
            <strong>Akun demo:</strong><br>
            test@example.com / password
        </div>
    </div>
</div>
@endsection