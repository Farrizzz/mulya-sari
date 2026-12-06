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
    <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid w-full max-w-4xl grid-cols-1 overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:grid-cols-12">
            <div class="flex flex-col justify-between gap-8 bg-[#F6C453] p-8 text-[#20345B] sm:p-10 lg:col-span-5">
                <div>
                    <span class="cover-stamp" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
                    <h2 translate="no" class="mt-6 font-display text-3xl font-bold tracking-tight text-[#20345B]">Mulia Sari</h2>
                    <p class="mt-1 text-sm font-semibold text-[#20345B]/90">Sistem Produksi Roti &amp; Pia</p>
                    <p class="mt-3 text-sm leading-relaxed text-[#20345B]/80 text-pretty">
                        Catatan persediaan bahan baku, produksi harian dalam satuan bal, dan buku keuangan pengepul.
                    </p>
                </div>
                <div class="border-t border-[#20345B]/15 pt-4 text-xs font-medium text-[#20345B]/80">
                    Buku Persediaan &amp; Produksi Internal
                </div>
            </div>

            <section class="flex flex-col justify-center p-7 sm:p-10 lg:col-span-7" aria-labelledby="login-title">
                <h1 id="login-title" class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl">Masuk</h1>
                <p class="mt-1.5 text-sm text-slate-500 text-pretty">
                    Gunakan akun Mulia Sari untuk membuka catatan persediaan dan produksi.
                </p>

                @if(session('success'))
                    <p role="status" aria-live="polite" class="mt-4 rounded-xl border border-emerald-200/80 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        {{ session('success') }}
                    </p>
                @endif

                <form method="post" action="{{ route('login') }}" class="mt-6 space-y-5">
                    @csrf
                    <x-field name="email" label="Email" type="email" autocomplete="username"
                        autocapitalize="none" spellcheck="false" placeholder="nama@muliasari.test…"
                        :aria-invalid="$errors->has('email') ? 'true' : 'false'"/>
                    <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password"
                        :aria-invalid="$errors->has('password') ? 'true' : 'false'"/>
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-[#20345B] px-5 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2"
                    >
                        Masuk
                    </button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
