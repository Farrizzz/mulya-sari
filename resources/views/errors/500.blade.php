@extends('layout')
@section('title', 'Gagal memuat data')
@section('content')
<section class="max-w-2xl rounded-2xl border border-gray-100 bg-white p-7 shadow-sm sm:p-10">
    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">500</span>
    <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900">Gagal memuat data</h1>
    <p class="mt-2 text-sm leading-relaxed text-slate-500">Data belum dapat dimuat. Coba lagi setelah koneksi pulih. Saldo tidak ditampilkan sebagai nol saat terjadi kegagalan. Jika konfirmasi terganggu, kirim ulang konfirmasi yang sama untuk mencegah pencatatan ganda.</p>
    <div class="mt-5">
        <a class="inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700" href="{{ route('stock') }}">Kembali ke Stok</a>
    </div>
</section>
@endsection
