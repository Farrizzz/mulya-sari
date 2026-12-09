<!doctype html>
<html lang="id" class="h-full bg-[#FAF8F4] antialiased">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="theme-color" content="#FAF8F4">
    <title>Masuk · Mulia Sari</title>
    <link rel="icon" type="image/webp" href="{{ asset('images/logo-mulia-sari.webp') }}">
    <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/tailwind.css') }}">
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}">
</head>
<body class="min-h-full bg-[#FAF8F4] text-slate-900 font-sans selection:bg-[#F6C453]/40 selection:text-[#20345B]">
    <main id="main-content" class="flex min-h-screen items-center justify-center px-4 py-6 sm:px-6 sm:py-10 lg:px-8">
        <div class="grid w-full max-w-[860px] grid-cols-1 overflow-hidden rounded-2xl border border-stone-200/90 bg-white shadow-[0_12px_36px_-16px_rgba(32,52,91,0.14)] lg:grid-cols-12">
            {{-- Sampul Buku Produksi (kiri di desktop, header di mobile) — tepat satu logo roti --}}
            <div class="relative flex flex-col justify-between border-b border-[#20345B]/15 bg-[#F6C453] bg-[radial-gradient(rgba(161,104,24,0.16)_0.75px,transparent_0.85px)] [background-size:6px_6px] px-6 py-5 text-[#20345B] sm:px-8 sm:py-7 lg:col-span-5 lg:border-b-0 lg:border-r lg:border-[#20345B]/15 lg:px-9 lg:py-10">
                <div class="hidden h-1.5 w-full border-y border-[#20345B]/25 lg:mb-7 lg:block" aria-hidden="true"></div>

                <div class="flex w-full items-center justify-between gap-4 lg:my-auto lg:flex-col lg:items-start lg:justify-start lg:gap-6">
                    <span
                        class="cover-stamp order-2 shrink-0 lg:order-1"
                        style="font-size: clamp(24px, 2.7vw, 40px);"
                        aria-hidden="true"
                    >
                        <span class="bread-mark"><i></i></span>
                    </span>

                    <div class="order-1 min-w-0 lg:order-2">
                        <p translate="no" class="font-display text-2xl font-bold leading-tight tracking-tight text-[#20345B] sm:text-[1.75rem]">
                            Mulia Sari
                        </p>
                        <p class="mt-0.5 text-xs font-semibold text-[#20345B]/90 sm:mt-1 sm:text-sm">
                            Sistem Produksi Roti &amp; Pia
                        </p>
                        <p class="mt-3.5 hidden text-sm leading-relaxed text-[#20345B]/80 text-pretty lg:block">
                            Catatan persediaan bahan baku, produksi harian dalam satuan bal, dan buku keuangan pengepul.
                        </p>
                    </div>
                </div>

                <div class="hidden w-full pt-7 lg:block">
                    <div class="border-t border-[#20345B]/15 pt-3.5 text-xs font-semibold text-[#20345B]/80">
                        Buku Persediaan &amp; Produksi Internal
                    </div>
                    <div class="mt-4 h-1.5 w-full border-y border-[#20345B]/25" aria-hidden="true"></div>
                </div>
            </div>

            {{-- Lembar Formulir Masuk --}}
            <section class="flex flex-col justify-center px-6 py-7 sm:px-10 sm:py-10 lg:col-span-7 lg:px-11 lg:py-11" aria-labelledby="login-title">
                <div class="w-full max-w-md mx-auto lg:mx-0">
                    <h1 id="login-title" class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">
                        Masuk
                    </h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-500 text-pretty">
                        Gunakan akun Mulia Sari untuk membuka catatan persediaan dan produksi.
                    </p>

                    @if(session('success'))
                        <p role="status" aria-live="polite" class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                            {{ session('success') }}
                        </p>
                    @endif

                    <form id="login-form" method="post" action="{{ route('login') }}" class="mt-6 space-y-4">
                        @csrf
                        <div class="[&>.field]:mb-0">
                            <x-field
                                name="email"
                                label="Email"
                                type="email"
                                autocomplete="username"
                                autocapitalize="none"
                                spellcheck="false"
                                placeholder="nama@muliasari.com…"
                                :aria-invalid="$errors->has('email') ? 'true' : 'false'"
                            />
                        </div>

                        <div class="space-y-1.5">
                            <label for="password" class="block text-sm font-semibold text-slate-800">
                                Kata sandi
                                <span class="required text-amber-700" aria-hidden="true">*</span>
                            </label>
                            <div class="flex items-center overflow-hidden rounded-md border {{ $errors->has('password') ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} shadow-sm transition-colors focus-within:border-[#20345B] focus-within:ring-2 focus-within:ring-[#F6C453]/45">
                                <input
                                    id="password"
                                    name="password"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                    class="min-h-[42px] min-w-0 flex-1 border-0 border-none bg-transparent px-3.5 py-2.5 text-base text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0 focus-visible:outline-none sm:text-sm"
                                >
                                <button
                                    type="button"
                                    id="toggle-password"
                                    aria-controls="password"
                                    aria-label="Tampilkan kata sandi"
                                    aria-pressed="false"
                                    class="inline-flex min-h-[42px] shrink-0 items-center justify-center border-l border-gray-200 bg-transparent px-3 text-slate-500 transition-colors hover:bg-stone-50 hover:text-[#20345B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-[#20345B]"
                                >
                                    <svg id="icon-eye-open" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg id="icon-eye-closed" class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587a2 2 0 002.828 2.83M9.88 5.09A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.542 7a10.025 10.025 0 01-4.132 5.411m-3.29 1.351A9.956 9.956 0 0112 19c-4.477 0-8.268-2.943-9.542-7a9.97 9.97 0 012.642-4.362"/>
                                    </svg>
                                </button>
                            </div>
                            @error('password')
                                <small role="alert" class="field-error mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                            @enderror
                        </div>

                        <div class="pt-1.5">
                            <button
                                type="submit"
                                id="login-submit"
                                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-md bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] active:bg-[#111c33] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-75"
                            >
                                <svg id="login-spinner" class="hidden h-4 w-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v3a5 5 0 00-5 5H4z"></path>
                                </svg>
                                <span id="login-submit-label">Masuk</span>
                            </button>
                        </div>
                    </form>

                    <p class="mt-5 text-xs leading-relaxed text-slate-400">
                        Lupa kata sandi atau belum memiliki akun? Hubungi pemilik Mulia Sari.
                    </p>
                </div>
            </section>
        </div>
    </main>

    <script>
        (() => {
            const invalidField = document.querySelector('#login-form [aria-invalid="true"]');
            if (invalidField instanceof HTMLElement) {
                invalidField.focus();
            }

            const passwordInput = document.getElementById('password');
            const toggleBtn = document.getElementById('toggle-password');
            const eyeOpen = document.getElementById('icon-eye-open');
            const eyeClosed = document.getElementById('icon-eye-closed');

            if (passwordInput instanceof HTMLInputElement && toggleBtn instanceof HTMLButtonElement) {
                toggleBtn.addEventListener('click', () => {
                    const showing = passwordInput.type === 'text';
                    passwordInput.type = showing ? 'password' : 'text';
                    toggleBtn.setAttribute('aria-pressed', showing ? 'false' : 'true');
                    toggleBtn.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
                    eyeOpen?.classList.toggle('hidden', !showing);
                    eyeClosed?.classList.toggle('hidden', showing);
                });
            }

            const form = document.getElementById('login-form');
            const submitBtn = document.getElementById('login-submit');
            const spinner = document.getElementById('login-spinner');
            const submitLabel = document.getElementById('login-submit-label');

            if (form instanceof HTMLFormElement && submitBtn instanceof HTMLButtonElement) {
                form.addEventListener('submit', () => {
                    submitBtn.disabled = true;
                    spinner?.classList.remove('hidden');
                    if (submitLabel) {
                        submitLabel.textContent = 'Memeriksa…';
                    }
                });
            }
        })();
    </script>
</body>
</html>
