@extends('layout')
@section('title', 'Gagal memuat data')
@section('content')
<section class="max-w-2xl rounded-2xl border border-stone-200/80 bg-white p-7 shadow-sm sm:p-10">
    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-[#20345B] tabular-nums">500</span>
    <h1 class="mt-3 font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl">Gagal memuat data</h1>
    <p class="mt-2 text-sm leading-relaxed text-slate-600 text-pretty">
        Data belum dapat dimuat. Coba lagi setelah koneksi pulih. Saldo tidak ditampilkan sebagai nol saat terjadi kegagalan. Jika konfirmasi terganggu, kirim ulang konfirmasi yang sama untuk mencegah pencatatan ganda.
    </p>
    <div class="mt-6">
        <a class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35" href="{{ route('stock') }}">
            Kembali ke Stok
        </a>
    </div>
</section>
@endsection
