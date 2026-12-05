@extends('layout')
@section('title', 'Sesi kedaluwarsa')
@section('content')
<section class="max-w-2xl rounded-2xl border border-gray-100 bg-white p-7 shadow-sm sm:p-10">
    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">419</span>
    <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">Sesi kedaluwarsa</h1>
    <p class="mt-2 text-sm text-slate-500">Masuk kembali dan periksa riwayat sebelum membuat transaksi baru.</p>
    <div class="mt-5">
        <a class="inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700" href="{{ route('login') }}">Masuk kembali</a>
    </div>
</section>
@endsection
