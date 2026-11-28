@extends('layout')
@section('title', 'Stok')
@section('content')
<div class="page-heading cover-heading">
    <div>
        <h1>Stok barang</h1>
        <p>Persediaan bahan baku dan roti yang siap dikirim.</p>
    </div>
    <span class="cover-stamp" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
</div>

@if(\App\Services\Access::allows(auth()->user(), 'master'))
    @if($items->isEmpty())
        <section class="panel">
            <h2>Mulai dari barang yang ada</h2>
            <p>Daftarkan bahan dan jenis roti, lalu catat jumlah yang tersedia lewat Stok awal.</p>
            <a class="button" href="{{ route('masters') }}">Tambah barang pertama</a>
        </section>
    @else
        <nav class="stock-actions" aria-label="Catat kegiatan harian">
            <div class="task-links">
                @foreach(['receipt', 'production', 'dispatch'] as $activity)
                    <a class="button secondary" href="{{ route('transaction.form', $activity) }}">{{ \App\Services\StockService::LABELS[$activity] }}</a>
                @endforeach
            </div>
        </nav>
    @endif
@endif

@foreach(['RAW_MATERIAL' => 'Bahan baku', 'BREAD' => 'Roti jadi'] as $kind => $label)
    @php($stockItems = $items->where('type', $kind))
    <section class="panel stock-panel" aria-labelledby="stock-{{ $kind }}">
        <div class="panel-heading">
            <h2 id="stock-{{ $kind }}">{{ $label }}</h2>
            <span class="badge neutral">{{ $stockItems->count() }} barang</span>
        </div>
        <div class="table-wrap">
            <table aria-labelledby="stock-{{ $kind }}">
                <thead>
                    <tr><th>Barang</th><th>Status</th><th class="numeric">Stok tersedia</th><th>Satuan</th></tr>
                </thead>
                <tbody>
                    @forelse($stockItems as $item)
                        <tr>
                            <td><strong>{{ $item->name }}</strong><small class="cell-sub">{{ $item->code }}</small></td>
                            <td><span class="badge {{ $item->is_active ? 'positive' : 'neutral' }}">{{ $item->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="numeric balance">{{ number_format($item->balance, $item->scale, ',', '.') }}</td>
                            <td>{{ $item->symbol }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada {{ strtolower($label) }}.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endforeach
<div class="info-strip">
    <span>Apakah bahan cukup untuk produksi berikutnya?</span>
    <a href="{{ route('forecast') }}">Cek prediksi stok</a>
</div>
@if($items->isNotEmpty() && \App\Services\Access::allows(auth()->user(), 'master'))
    <p class="setup-links">Untuk menyiapkan persediaan, <a href="{{ route('masters') }}">daftarkan barang</a>, <a href="{{ route('transaction.form', 'opening') }}">isi stok awal</a>, lalu <a href="{{ route('recipes') }}">buat resep</a>.</p>
@endif
<p class="footnote">Saldo mengikuti waktu konfirmasi. Barang nonaktif tetap ditampilkan agar riwayatnya dapat diperiksa.</p>
@endsection
