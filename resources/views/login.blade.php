<!doctype html>
<html lang="id" class="h-full bg-[#FAF8F4] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#FAF8F4">
    <title>Masuk ke Mulia Sari</title>
    <link rel="icon" href="{{ asset('logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}">
</head>
<body class="min-h-full bg-[#FAF8F4] text-slate-900 font-sans">
    <main class="flex min-h-screen items-center justify-center px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
        <div class="grid w-full max-w-4xl grid-cols-1 overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:grid-cols-12">
            <div class="flex flex-row items-center justify-between gap-4 bg-[#F6C453] px-6 py-5 text-[#20345B] sm:px-8 sm:py-7 lg:col-span-5 lg:flex-col lg:items-start lg:p-10">
                <div class="min-w-0">
                    <span class="hidden lg:grid cover-stamp" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
                    <h2 translate="no" class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-[#20345B] lg:mt-6">Mulia Sari</h2>
                    <p class="mt-0.5 sm:mt-1 text-xs sm:text-sm font-semibold text-[#20345B]/90">Sistem Produksi Roti &amp; Pia</p>
                    <p class="mt-3 hidden text-sm leading-relaxed text-[#20345B]/80 text-pretty lg:block">
                        Catatan persediaan bahan baku, produksi harian dalam satuan bal, dan buku keuangan pengepul.
                    </p>
                </div>
                <span class="cover-stamp shrink-0 lg:hidden" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
                <div class="hidden w-full border-t border-[#20345B]/15 pt-4 text-xs font-medium text-[#20345B]/80 lg:block">
                    Buku Persediaan &amp; Produksi Internal
                </div>
            </div>

            <section class="flex flex-col justify-center p-6 sm:p-10 lg:col-span-7" aria-labelledby="login-title">
                <h1 id="login-title" class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl">Masuk</h1>
                <p class="mt-1 text-sm text-slate-500 text-pretty">
                    Gunakan akun Mulia Sari untuk membuka catatan persediaan dan produksi.
                </p>

                @if(session('success'))
                    <p role="status" aria-live="polite" class="mt-4 rounded-xl border border-emerald-200/80 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        {{ session('success') }}
                    </p>
                @endif

                <form method="post" action="{{ route('login') }}" class="mt-5 sm:mt-6 space-y-4 sm:space-y-5">
                    @csrf
                    <x-field name="email" label="Email" type="email" autocomplete="username"
                        autocapitalize="none" spellcheck="false" placeholder="nama@muliasari.test…"
                        :aria-invalid="$errors->has('email') ? 'true' : 'false'"/>
                    <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password"
                        :aria-invalid="$errors->has('password') ? 'true' : 'false'"/>
                    <button
                        type="submit"
                        class="inline-flex min-h-[46px] w-full items-center justify-center rounded-xl bg-[#20345B] px-5 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2"
                    >
                        Masuk
                    </button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
