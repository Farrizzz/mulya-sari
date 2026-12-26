<!doctype html>
<html lang="id" class="h-full bg-[#FAF8F4] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#FAF8F4">
    <title>@yield('title', 'Stok') · {{ config('app.name', 'Adoniq') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}">
</head>
<body class="min-h-full bg-[#FAF8F4] text-slate-900 font-sans">
<a class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-xl focus:bg-[#20345B] focus:px-4 focus:py-2.5 focus:text-sm focus:font-semibold focus:text-white focus:shadow-lg" href="#main-content">
    Langsung ke isi halaman
</a>

<div class="min-h-screen lg:flex">
    @auth
        @php
            $navIcons = [
                'stock' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7.5l-8-4.5-8 4.5m16 0l-8 4.5m8-4.5v9l-8 4.5m0-9L4 7.5m8 4.5v9M4 7.5v9l8 4.5"/>',
                'forecast' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8m0 0h-5m5 0v5"/>',
                'history' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>',
                'masters' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M3 11l8.586 8.586a2 2 0 002.828 0l6.172-6.172a2 2 0 000-2.828L12 2H5a2 2 0 00-2 2v7z"/>',
                'recipes' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>',
                'plan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>',
                'opening' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0 0l-4-4m4 4l4-4"/>',
                'receipt' => '<path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-4l-2 3h-4l-2-3H4"/>',
                'production' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m6.364-.364l-2.121 2.121M21 12h-3M18.364 18.364l-2.121-2.121M12 21v-3M7.757 16.243l-2.121 2.121M6 12H3m4.757-4.243L5.636 5.636"/>',
                'adjustment' => '<path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>',
                'debts' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5A2.5 2.5 0 015.5 5h13A2.5 2.5 0 0121 7.5v9a2.5 2.5 0 01-2.5 2.5h-13A2.5 2.5 0 013 16.5v-9zm0 3h18M7 15h3"/>',
            ];
        @endphp

        <aside id="app-sidebar" class="sticky top-0 z-30 bg-white text-slate-600 border-b border-stone-200/80 lg:border-b-0 lg:border-r lg:border-stone-200/80 lg:flex lg:h-screen lg:w-72 lg:shrink-0 lg:flex-col">
            <div class="flex items-center justify-between gap-3 bg-white px-4 py-3 sm:px-5 lg:border-b lg:border-stone-100 lg:px-6 lg:py-5">
                <a href="{{ route('stock') }}" class="group flex min-w-0 items-center gap-3 rounded-md no-underline hover:no-underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/40">
                    <x-brand-mark class="h-9 w-9 sm:h-10 sm:w-10 shrink-0" />
                    <span class="min-w-0">
                        <span translate="no" class="block font-display text-lg sm:text-xl font-bold leading-tight tracking-tight text-[#20345B]">{{ config('app.name', 'Adoniq') }}</span>
                        <span class="block truncate text-xs font-medium text-slate-500 lg:hidden">@yield('title', 'Stok')</span>
                        <span class="hidden truncate text-xs font-medium text-slate-500 lg:block">Sistem Produksi Roti &amp; Pia</span>
                    </span>
                </a>

                <button
                    type="button"
                    id="mobile-nav-toggle"
                    aria-controls="sidebar-nav-panel"
                    aria-expanded="false"
                    class="inline-flex min-h-[40px] items-center gap-2 rounded-xl border border-stone-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 shadow-sm transition-colors hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/40 lg:hidden"
                >
                    <svg id="icon-menu-open" class="h-4 w-4 text-slate-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg id="icon-menu-close" class="hidden h-4 w-4 text-slate-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    <span>Menu</span>
                </button>
            </div>

            <div id="sidebar-nav-panel" class="hidden max-h-[calc(100dvh-4rem)] overflow-y-auto overscroll-contain border-t border-stone-100 bg-white px-4 py-4 shadow-lg lg:flex lg:max-h-none lg:flex-1 lg:flex-col lg:justify-between lg:border-t-0 lg:py-5 lg:shadow-none">
                <nav aria-label="Navigasi utama" class="divide-y divide-stone-100">
                    @foreach([
                        'Persediaan' => ['stock' => 'Stok', 'forecast' => 'Prediksi Stok', 'history' => 'Riwayat'],
                        'Data produksi' => ['masters' => 'Barang dan Satuan', 'recipes' => 'Resep', 'plan' => 'Rencana Produksi'],
                    ] as $group => $pages)
                        <div class="{{ $loop->first ? 'pb-4' : 'py-4' }}">
                            <p class="mb-2 px-3 text-xs font-bold text-slate-800">{{ $group }}</p>
                            <div class="space-y-1 lg:space-y-0.5">
                                @foreach($pages as $page => $label)
                                    @continue($page === 'plan' && ! \App\Services\Access::allows(auth()->user(), 'plan'))
                                    @php
                                        $isActive = request()->routeIs($page) || ($page === 'history' && request()->routeIs('transaction.show'));
                                    @endphp
                                    <a
                                        href="{{ route($page) }}"
                                        @if($isActive) aria-current="page" @endif
                                        class="flex items-center gap-2.5 rounded-md px-3 py-2.5 lg:py-2 text-sm no-underline hover:no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35 {{ $isActive ? 'bg-amber-100 font-semibold text-[#20345B] shadow-[inset_3px_0_0_0_#F59E0B]' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                                    >
                                        <svg class="h-4 w-4 shrink-0 {{ $isActive ? 'text-amber-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                            {!! $navIcons[$page] !!}
                                        </svg>
                                        <span class="truncate">{{ $label }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    @if(\App\Services\Access::allows(auth()->user(), 'opening'))
                        <div class="py-4">
                            <p class="mb-2 px-3 text-xs font-bold text-slate-800">Catat kegiatan</p>
                            <div class="space-y-1 lg:space-y-0.5">
                                @foreach(\App\Services\StockService::LABELS as $kind => $label)
                                    @continue($kind === 'dispatch')
                                    @if(\App\Services\Access::allows(auth()->user(), $kind))
                                        @php
                                            $isKindActive = $kind === 'production'
                                                ? (in_array(request()->route('type'), ['production', 'dispatch'], true) || (request()->routeIs('transaction.preview') && in_array(request('type'), ['production', 'dispatch'], true)))
                                                : (request()->route('type') === $kind || (request()->routeIs('transaction.preview') && request('type') === $kind));
                                        @endphp
                                        <a
                                            href="{{ route('transaction.form', $kind) }}"
                                            @if($isKindActive) aria-current="page" @endif
                                            class="flex items-center gap-2.5 rounded-md px-3 py-2.5 lg:py-2 text-sm no-underline hover:no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35 {{ $isKindActive ? 'bg-amber-100 font-semibold text-[#20345B] shadow-[inset_3px_0_0_0_#F59E0B]' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                                        >
                                            <svg class="h-4 w-4 shrink-0 {{ $isKindActive ? 'text-amber-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                                {!! $navIcons[$kind] ?? '' !!}
                                            </svg>
                                            <span class="truncate">{{ $kind === 'production' ? 'Produksi Harian' : $label }}</span>
                                        </a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if(\App\Services\Access::allows(auth()->user(), 'debt'))
                        <div class="pt-4">
                            <p class="mb-2 px-3 text-xs font-bold text-slate-800">Keuangan</p>
                            @php
                                $isDebtActive = request()->routeIs('debts.*');
                            @endphp
                            <a
                                href="{{ route('debts.index') }}"
                                @if($isDebtActive) aria-current="page" @endif
                                class="flex items-center gap-2.5 rounded-md px-3 py-2.5 lg:py-2 text-sm no-underline hover:no-underline transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35 {{ $isDebtActive ? 'bg-amber-100 font-semibold text-[#20345B] shadow-[inset_3px_0_0_0_#F59E0B]' : 'font-medium text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                            >
                                <svg class="h-4 w-4 shrink-0 {{ $isDebtActive ? 'text-amber-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                                    {!! $navIcons['debts'] !!}
                                </svg>
                                <span class="truncate">Buku Keuangan</span>
                            </a>
                        </div>
                    @endif
                </nav>

                @php
                    $rawUserName = trim((string) auth()->user()->name);
                    $displayUserName = in_array(mb_strtolower($rawUserName), ['pemilik mulia sari', 'pemilik mulya sari', 'mulia sari', 'mulya sari'], true)
                        ? 'Pemilik Usaha'
                        : str_ireplace(['Mulia Sari', 'Mulya Sari'], 'Usaha', $rawUserName);
                    $roleLabel = auth()->user()->role === 'owner' ? 'Pemilik Usaha' : 'Staf Produksi';
                @endphp
                <div class="mt-5 border-t border-stone-200/80 pt-4">
                    <div class="flex items-center gap-3 px-3">
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 text-sm font-bold text-[#20345B]" aria-hidden="true">
                            {{ strtoupper(substr($displayUserName, 0, 1)) }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-semibold text-slate-800">{{ $displayUserName }}</p>
                            <p class="text-xs text-slate-600">{{ $roleLabel }}</p>
                        </div>
                    </div>
                    <form action="{{ route('logout') }}" method="post" class="mt-3 px-3">
                        @csrf
                        <button type="submit" class="min-h-[40px] w-full rounded-lg border border-stone-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-stone-50 hover:text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
                            Keluar akun
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <script>
            (() => {
                const sidebar = document.getElementById('app-sidebar');
                const toggleBtn = document.getElementById('mobile-nav-toggle');
                const navPanel = document.getElementById('sidebar-nav-panel');
                const openIcon = document.getElementById('icon-menu-open');
                const closeIcon = document.getElementById('icon-menu-close');
                if (!toggleBtn || !navPanel) return;

                const setOpen = (open) => {
                    navPanel.classList.toggle('hidden', !open);
                    toggleBtn.setAttribute('aria-expanded', String(open));
                    if (openIcon && closeIcon) {
                        openIcon.classList.toggle('hidden', open);
                        closeIcon.classList.toggle('hidden', !open);
                    }
                };

                toggleBtn.addEventListener('click', () => {
                    setOpen(navPanel.classList.contains('hidden'));
                });

                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && !navPanel.classList.contains('hidden')) {
                        setOpen(false);
                        toggleBtn.focus();
                    }
                });

                document.addEventListener('click', (e) => {
                    if (window.innerWidth < 1024 && !navPanel.classList.contains('hidden') && sidebar && !sidebar.contains(e.target)) {
                        setOpen(false);
                    }
                });
            })();
        </script>
    @endauth

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="hidden lg:block sticky top-0 z-20 border-b border-stone-200/70 bg-[#FAF8F4]/90 backdrop-blur">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 text-sm sm:px-6 lg:px-10">
                <div class="flex min-w-0 items-center gap-2">
                    <span translate="no" class="font-medium text-slate-500">{{ config('app.name', 'Adoniq') }}</span>
                    <span class="text-stone-300" aria-hidden="true">/</span>
                    <strong class="truncate font-semibold text-[#20345B]">@yield('title', 'Stok')</strong>
                </div>
                <span class="text-xs font-medium text-slate-500 tabular-nums">
                    {{ now()->translatedFormat('d M Y') }}
                </span>
            </div>
        </header>

        <main id="main-content" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-4 py-5 focus:outline-none sm:px-6 sm:py-8 lg:px-10">
            @if(session('success'))
                <div role="status" aria-live="polite" class="mb-5 sm:mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200/80 bg-emerald-50 px-4 py-3.5 sm:px-5 sm:py-4 text-sm font-medium text-emerald-900 shadow-sm">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd"/>
                    </svg>
                    <div class="min-w-0 break-words">{{ session('success') }}</div>
                </div>
            @endif

            @if($errors->any())
                <div role="alert" aria-live="polite" class="mb-5 sm:mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3.5 sm:px-5 sm:py-4 text-sm text-red-900 shadow-sm">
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
