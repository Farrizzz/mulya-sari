@extends('layout')
@section('title', 'Akses ditolak')
@section('content')
<section class="max-w-2xl rounded-2xl border border-gray-100 bg-white p-7 shadow-sm sm:p-10">
    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">403</span>
    <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">Akses ditolak</h1>
    <p class="mt-2 text-sm text-slate-500">Tindakan ini di luar izin akun Anda. Hubungi pengelola akun jika tugas Anda membutuhkan akses ini.</p>
    <div class="mt-5">
        <a class="inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700" href="{{ route('stock') }}">Kembali ke Stok</a>
    </div>
</section>
@endsection
