<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Masuk ke Mulya Sari</title>
    <link rel="stylesheet" href="{{ asset('css/interface.css') }}">
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main class="login-page">
        <div class="login-book">
            <div class="book-cover">
                <span class="cover-brand">Mulya Sari</span>
                <span class="cover-stamp" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
                <p>Buku produksi</p>
            </div>
            <section class="login-sheet" aria-labelledby="login-title">
                <h1 id="login-title">Masuk</h1>
                <p class="muted">Gunakan akun Mulya Sari untuk membuka catatan persediaan dan produksi.</p>
                @if(session('success'))
                    <p role="status" class="notice success">{{ session('success') }}</p>
                @endif
                <form method="post" action="{{ route('login') }}">
                    @csrf
                    <x-field name="email" label="Email" type="email" autocomplete="username"
                        autocapitalize="none" spellcheck="false"
                        :aria-invalid="$errors->has('email') ? 'true' : 'false'"/>
                    <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password"
                        :aria-invalid="$errors->has('password') ? 'true' : 'false'"/>
                    <button class="button" type="submit">Masuk</button>
                </form>
            </section>
        </div>
    </main>
</body>
</html>
