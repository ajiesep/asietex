<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'AsieTex') }}</title>
    <style>
        :root {
            --bg: #f5efe6;
            --panel: #fffaf4;
            --text: #2b221a;
            --muted: #7b6b5e;
            --accent: #8a4f2a;
            --accent-strong: #5f3217;
            --border: #e7d9c8;
            --success: #0f766e;
            --danger: #b42318;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            color: var(--text);
            background: radial-gradient(circle at top, #fff8ee 0%, var(--bg) 45%, #efe3d4 100%);
        }
        a { color: var(--accent-strong); text-decoration: none; }
        .shell { min-height: 100vh; }
        .topbar {
            background: rgba(255, 250, 244, 0.9);
            backdrop-filter: blur(8px);
            border-bottom: 1px solid var(--border);
            padding: 16px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 5;
        }
        .brand { font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; }
        .nav { display: flex; gap: 14px; flex-wrap: wrap; }
        .container { max-width: 1200px; margin: 0 auto; padding: 24px; }
        .card {
            background: rgba(255, 250, 244, 0.96);
            border: 1px solid var(--border);
            border-radius: 18px;
            box-shadow: 0 18px 50px rgba(43, 34, 26, 0.08);
            padding: 20px;
        }
        .grid { display: grid; gap: 16px; }
        .grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .muted { color: var(--muted); }
        .btn, button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 700;
            cursor: pointer;
        }
        .btn-primary { background: var(--accent); color: #fff; }
        .btn-secondary { background: #eee0d2; color: var(--accent-strong); }
        .btn-danger { background: #fee4e2; color: var(--danger); }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid var(--border); padding: 12px 10px; text-align: left; vertical-align: top; }
        th { color: var(--muted); font-size: 0.92rem; }
        input, select, textarea {
            width: 100%;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 12px 14px;
            background: #fff;
            color: var(--text);
        }
        textarea { min-height: 120px; resize: vertical; }
        .alert {
            border-radius: 14px;
            padding: 12px 14px;
            margin-bottom: 16px;
        }
        .alert-success { background: #d1fae5; color: #0f766e; }
        .alert-error { background: #fee2e2; color: #b42318; }
        .hero {
            display: flex;
            justify-content: space-between;
            align-items: end;
            gap: 20px;
            margin-bottom: 20px;
        }
        .panel {
            border: 1px solid var(--border);
            border-radius: 16px;
            background: rgba(255,255,255,0.7);
            padding: 16px;
        }
        .stack { display: grid; gap: 14px; }
        .actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .login-wrap {
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
        }
        .login-card { width: min(480px, 100%); }
        @media (max-width: 720px) {
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
            .hero { flex-direction: column; align-items: start; }
            .topbar { flex-direction: column; align-items: start; gap: 12px; }
        }
    </style>
</head>
<body>
<div class="shell">
    @auth
        <header class="topbar">
            <div>
                <div class="brand">AsieTex</div>
            </div>
            <nav class="nav">
                <a href="{{ route('dashboard') }}">Dashboard</a>
                <a href="{{ route('products.index') }}">Master Produk</a>
                <a href="{{ route('customers.index') }}">Master Customer</a>
                <a href="{{ route('transactions.index') }}">Transaksi</a>
                <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                    @csrf
                    <button type="submit" class="btn btn-secondary">Logout</button>
                </form>
            </nav>
        </header>
    @endauth

    <main class="{{ auth()->check() ? 'container' : 'login-wrap' }}">
        @if ($message = session('success'))
            <div class="alert alert-success">{{ $message }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-error">
                <strong>Terjadi kesalahan:</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</div>
</body>
</html>