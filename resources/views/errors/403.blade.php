@extends('layout')
@section('title','Akses ditolak')
@section('content')<section class="panel"><span class="status-code">403</span><h1>Akses ditolak</h1><p>Tindakan ini di luar izin akun Anda. Hubungi pengelola akun jika tugas Anda membutuhkan akses ini.</p><a class="button" href="{{ route('stock') }}">Kembali ke Stok</a></section>@endsection
