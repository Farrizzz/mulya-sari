@extends('layout')
@section('title','Gagal memuat data')
@section('content')<section class="panel"><span class="status-code">500</span><h1>Gagal memuat data</h1><p>Data belum dapat dimuat. Coba lagi setelah koneksi pulih. Saldo tidak ditampilkan sebagai nol saat terjadi kegagalan. Jika konfirmasi terganggu, kirim ulang konfirmasi yang sama untuk mencegah pencatatan ganda.</p><a class="button" href="{{ route('stock') }}">Kembali ke Stok</a></section>@endsection
