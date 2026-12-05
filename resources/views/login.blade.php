<!doctype html>
<html lang="id" class="h-full bg-[#faf9f5] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Masuk ke Mulia Sari</title>
    <link rel="icon" href="{{ asset('logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}">
</head>
<body class="min-h-full bg-[#faf9f5] text-slate-900 font-['Plus_Jakarta_Sans',ui-sans-serif,system-ui,sans-serif]">
    <main class="flex min-h-screen items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
        <div class="grid w-full max-w-4xl grid-cols-1 overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm lg:grid-cols-12">
            <div class="flex flex-col justify-between gap-8 bg-[#F6C453] p-8 text-[#20345b] sm:p-10 lg:col-span-5">
                <div>
                    <span class="cover-stamp" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
                    <h2 class="mt-6 text-3xl font-extrabold tracking-tight text-[#20345b]">Mulia Sari</h2>
                    <p class="mt-1 text-sm font-semibold text-[#20345b]/90">Sistem Produksi Roti &amp; Pia</p>
                    <p class="mt-3 text-sm leading-relaxed text-[#20345b]/80">
                        Catatan persediaan bahan baku, produksi harian dalam satuan bal, dan buku keuangan pengepul.
                    </p>
                </div>
                <div class="border-t border-[#20345b]/15 pt-4 text-xs font-medium text-[#20345b]/80">
                    Buku Persediaan &amp; Produksi Internal
                </div>
            </div>

            <section class="flex flex-col justify-center p-7 sm:p-10 lg:col-span-7" aria-labelledby="login-title">
                <h1 id="login-title" class="text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Masuk</h1>
                <p class="mt-1.5 text-sm text-slate-500">
                    Gunakan akun Mulia Sari untuk membuka catatan persediaan dan produksi.
                </p>

                @if(session('success'))
                    <p role="status" class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                        {{ session('success') }}
                    </p>
                @endif

                <form method="post" action="{{ route('login') }}" class="mt-6 space-y-5">
                    @csrf
                    <x-field name="email" label="Email" type="email" autocomplete="username"
                        autocapitalize="none" spellcheck="false"
                        :aria-invalid="$errors->has('email') ? 'true' : 'false'"/>
                    <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password"
                        :aria-invalid="$errors->has('password') ? 'true' : 'false'"/>
                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center rounded-xl bg-slate-800 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-800 focus-visible:ring-offset-2"
                    >
                        Masuk
                    </button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
