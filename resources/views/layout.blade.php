<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Stok') · Mulya Sari</title>
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}">
</head>
<body>
<a class="skip-link" href="#main-content">Langsung ke isi halaman</a>
<div class="shell">
    @auth
        <aside class="sidebar">
            <a class="brand" href="{{ route('stock') }}">
                <span class="bread-mark" aria-hidden="true"><i></i></span>
                <span>Mulya Sari<small>Buku produksi</small></span>
            </a>
            <details class="book-index" open>
                <summary>Daftar isi</summary>
                <nav aria-label="Navigasi utama">
                    @foreach(['Persediaan' => ['stock' => 'Stok', 'forecast' => 'Prediksi Stok', 'history' => 'Riwayat'], 'Data produksi' => ['masters' => 'Barang dan Satuan', 'recipes' => 'Resep', 'plan' => 'Rencana Produksi']] as $group => $pages)
                        <div class="nav-group">
                            <p class="nav-heading">{{ $group }}</p>
                            @foreach($pages as $page => $label)
                                @continue($page === 'plan' && ! \App\Services\Access::allows(auth()->user(), 'plan'))
                                <a class="nav-link" href="{{ route($page) }}" @if(request()->routeIs($page) || ($page === 'history' && request()->routeIs('transaction.show'))) aria-current="page" @endif>{{ $label }}</a>
                            @endforeach
                        </div>
                    @endforeach
                    @if(\App\Services\Access::allows(auth()->user(), 'opening'))
                        <div class="nav-group">
                            <p class="nav-heading">Catat kegiatan</p>
                            @foreach(\App\Services\StockService::LABELS as $kind => $label)
                                @if(\App\Services\Access::allows(auth()->user(), $kind))
                                    <a class="nav-link" href="{{ route('transaction.form', $kind) }}" @if(request()->route('type') === $kind || (request()->routeIs('transaction.preview') && request('type') === $kind)) aria-current="page" @endif>{{ $label }}</a>
                                @endif
                            @endforeach
                        </div>
                    @endif
                </nav>
                <div class="sidebar-footer">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->role === 'owner' ? 'Pemilik · hanya baca' : 'Petugas Mulya Sari' }}</small>
                    <form action="{{ route('logout') }}" method="post">
                        @csrf
                        <button class="logout">Keluar akun</button>
                    </form>
                </div>
            </details>
        </aside>
        <script>
            const bookIndex = document.querySelector('.book-index');
            const narrowScreen = window.matchMedia('(max-width: 760px)');
            const fitIndex = () => { bookIndex.open = !narrowScreen.matches; };
            fitIndex();
            narrowScreen.addEventListener('change', fitIndex);
        </script>
    @endauth
    <div class="main-area">
        <header class="topbar">
            <span>Mulya Sari</span><span aria-hidden="true">/</span>
            <strong>@yield('title', 'Stok')</strong>
        </header>
        <main id="main-content" tabindex="-1">
            @if(session('success'))
                <div class="notice success" role="status">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="notice error" role="alert">
                    <strong>Periksa kembali isian berikut.</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
