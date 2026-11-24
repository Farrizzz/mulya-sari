<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Masuk ke Mulya Sari</title>
    <link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
    <main class="login-page">
        <section class="login-card" aria-labelledby="login-title">
            <header class="login-header">
                <p class="wordmark">Mulya <i>Sari</i></p>
                <h1 id="login-title">Selamat datang</h1>
                <p class="intro">Masuk untuk mencatat persediaan dan produksi.</p>
            </header>

            @if(session('success'))
                <p role="status" class="message">{{ session('success') }}</p>
            @endif

            <form method="post" action="{{ route('login') }}">
                @csrf
                <x-field name="email" label="Email" type="email" autocomplete="username"
                    autocapitalize="none" spellcheck="false"
                    :aria-invalid="$errors->has('email') ? 'true' : 'false'"/>
                <x-field name="password" label="Kata sandi" type="password" autocomplete="current-password"
                    :aria-invalid="$errors->has('password') ? 'true' : 'false'"/>
                <button type="submit">Masuk</button>
            </form>
        </section>
    </main>
</body>
</html>
