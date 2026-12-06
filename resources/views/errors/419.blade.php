@extends('layout')
@section('title', 'Sesi kedaluwarsa')
@section('content')
<section class="max-w-2xl rounded-2xl border border-stone-200/80 bg-white p-7 shadow-sm sm:p-10">
    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-[#20345B] tabular-nums">419</span>
    <h1 class="mt-3 font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl">Sesi kedaluwarsa</h1>
    <p class="mt-2 text-sm leading-relaxed text-slate-600 text-pretty">
        Masuk kembali dan periksa riwayat sebelum membuat transaksi baru.
    </p>
    <div class="mt-6">
        <a class="inline-flex items-center justify-center rounded-xl bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2" href="{{ route('login') }}">
            Masuk kembali
        </a>
    </div>
</section>
@endsection
