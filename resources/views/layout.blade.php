<!doctype html>
<html lang="id" class="h-full bg-[#faf9f5] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>@yield('title', 'Stok') · Mulia Sari</title>
    <link rel="icon" href="{{ asset('logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}">
</head>
<body class="min-h-full bg-[#faf9f5] text-slate-900 font-['Plus_Jakarta_Sans',ui-sans-serif,system-ui,sans-serif]">
<a class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-slate-900 focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg" href="#main-content">
    Langsung ke isi halaman
</a>

<div class="min-h-screen lg:flex">
    @auth
        <aside class="bg-white text-slate-600 border-b border-gray-200 lg:border-b-0 lg:border-r lg:border-gray-200 lg:sticky lg:top-0 lg:flex lg:h-screen lg:w-72 lg:shrink-0 lg:flex-col">
            <div class="flex items-center justify-between gap-3 border-b border-gray-100 bg-white px-5 py-4 lg:px-6 lg:py-5">
                <a href="{{ route('stock') }}" class="group flex min-w-0 items-center gap-3.5 rounded-xl focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400">
                    <img
                        src="{{ asset('logo.png') }}"
                        onerror="this.onerror=null;this.src='{{ asset('images/logo-mulia-sari.webp') }}';"
                        alt="Logo Mulia Sari"
                        class="h-11 w-12 shrink-0 bg-transparent object-contain mix-blend-multiply"
                    >
                    <span class="min-w-0">
                        <span class="block text-xl font-extrabold leading-tight tracking-tight text-slate-900">Mulia Sari</span>
                        <span class="block truncate text-xs font-medium text-slate-500">Sistem Produksi Roti &amp; Pia</span>
                    </span>
                </a>

                <button
                    type="button"
                    id="mobile-nav-toggle"
                    aria-controls="sidebar-nav-panel"
                    aria-expanded="false"
                    class="inline-flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400 lg:hidden"
                >
                    <svg class="h-4 w-4 text-slate-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span>Menu</span>
                </button>
            </div>

            <div id="sidebar-nav-panel" class="hidden px-4 py-5 lg:flex lg:flex-1 lg:flex-col lg:justify-between lg:overflow-y-auto">
                <nav aria-label="Navigasi utama" class="divide-y divide-gray-100">
                    @foreach([
                        'Persediaan' => ['stock' => 'Stok', 'forecast' => 'Prediksi Stok', 'history' => 'Riwayat'],
                        'Data produksi' => ['masters' => 'Barang dan Satuan', 'recipes' => 'Resep', 'plan' => 'Rencana Produksi'],
                    ] as $group => $pages)
                        <div class="{{ $loop->first ? 'pb-4' : 'py-4' }}">
                            <p class="mb-2 px-3 text-xs font-bold text-slate-800">{{ $group }}</p>
                            <div class="space-y-0.5">
                                @foreach($pages as $page => $label)
                                    @continue($page === 'plan' && ! \App\Services\Access::allows(auth()->user(), 'plan'))
                                    @php($isActive = request()->routeIs($page) || ($page === 'history' && request()->routeIs('transaction.show')))
                                    <a
                                        href="{{ route($page) }}"
                                        @if($isActive) aria-current="page" @endif
                                        class="block rounded-lg px-3 py-2 text-sm transition {{ $isActive ? 'bg-amber-100 font-semibold text-amber-900 shadow-[inset_3px_0_0_0_#f59e0b]' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                                    >{{ $label }}</a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @if(\App\Services\Access::allows(auth()->user(), 'opening'))
                        <div class="py-4">
                            <p class="mb-2 px-3 text-xs font-bold text-slate-800">Catat kegiatan</p>
                            <div class="space-y-0.5">
                                @foreach(\App\Services\StockService::LABELS as $kind => $label)
                                    @if(\App\Services\Access::allows(auth()->user(), $kind))
                                        @php($isKindActive = request()->route('type') === $kind || (request()->routeIs('transaction.preview') && request('type') === $kind))
                                        <a
                                            href="{{ route('transaction.form', $kind) }}"
                                            @if($isKindActive) aria-current="page" @endif
                                            class="block rounded-lg px-3 py-2 text-sm transition {{ $isKindActive ? 'bg-amber-100 font-semibold text-amber-900 shadow-[inset_3px_0_0_0_#f59e0b]' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                                        >{{ $kind === 'production' ? 'Produksi Harian' : $label }}</a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(\App\Services\Access::allows(auth()->user(), 'debt'))
                        <div class="pt-4">
                            <p class="mb-2 px-3 text-xs font-bold text-slate-800">Keuangan</p>
                            @php($isDebtActive = request()->routeIs('debts.*'))
                            <a
                                href="{{ route('debts.index') }}"
                                @if($isDebtActive) aria-current="page" @endif
                                class="block rounded-lg px-3 py-2 text-sm transition {{ $isDebtActive ? 'bg-amber-100 font-semibold text-amber-900 shadow-[inset_3px_0_0_0_#f59e0b]' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >Buku Keuangan</a>
                        </div>
                    @endif
                </nav>

                <div class="mt-6 border-t border-gray-200 pt-4">
                    <div class="flex items-center gap-3 px-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-sm font-bold text-amber-900">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ str_ireplace('Mulya Sari', 'Mulia Sari', auth()->user()->name) }}</p>
                            <p class="text-xs text-slate-600">{{ auth()->user()->role === 'owner' ? 'Pemilik Mulia Sari' : 'Petugas Mulia Sari' }}</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="post" class="mt-3 px-3">
                        @csrf
                        <button type="submit" class="w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 hover:text-slate-900">
                            Keluar akun
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <script>
            (() => {
                const toggleBtn = document.getElementById('mobile-nav-toggle');
                const navPanel = document.getElementById('sidebar-nav-panel');
                if (!toggleBtn || !navPanel) return;
                toggleBtn.addEventListener('click', () => {
                    const isHidden = navPanel.classList.toggle('hidden');
                    toggleBtn.setAttribute('aria-expanded', String(!isHidden));
                });
            })();
        </script>
    @endauth

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sticky top-0 z-20 border-b border-gray-100 bg-[#faf9f5]/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center gap-2 px-4 py-3.5 text-sm sm:px-6 lg:px-10">
                <span class="font-medium text-slate-500">Mulia Sari</span>
                <span class="text-slate-300" aria-hidden="true">/</span>
                <strong class="truncate font-semibold text-slate-900">@yield('title', 'Stok')</strong>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-10">
            @if(session('success'))
                <div role="status" class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-100 bg-emerald-50 px-5 py-4 text-sm font-medium text-emerald-800 shadow-sm">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/>
                    </svg>
                    <div>{{ session('success') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div role="alert" class="mb-6 rounded-2xl border border-red-100 bg-red-50 px-5 py-4 text-sm text-red-800 shadow-sm">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-2 list-disc space-y-1 pl-5">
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
