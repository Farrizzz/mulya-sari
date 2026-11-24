@extends('layout')
@section('title','Stok')
@section('content')
<div class="page-heading"><div><h1>Stok barang</h1><p>Lihat bahan yang tersedia dan jumlah roti yang siap dikirim.</p></div></div>
@if(\App\Services\Access::allows(auth()->user(), 'master'))
    @if($items->isEmpty())
        <section class="panel">
            <h2>Mulai dari barang yang ada</h2>
            <p>Daftarkan bahan dan jenis roti. Setelah itu, catat jumlah yang ada di tempat usaha lewat Stok awal.</p>
            <a class="button" href="{{ route('masters') }}">Tambah barang pertama</a>
        </section>
    @else
        <section class="panel">
            <h2>Apa yang ingin Anda catat?</h2>
            <div class="task-links">
                @foreach(['receipt', 'production', 'dispatch'] as $activity)
                    <a class="button secondary" href="{{ route('transaction.form', $activity) }}">{{ \App\Services\StockService::LABELS[$activity] }}</a>
                @endforeach
            </div>
            <p class="setup-links">Baru mulai? <a href="{{ route('masters') }}">Daftarkan barang</a>, <a href="{{ route('transaction.form', 'opening') }}">isi stok awal</a>, lalu <a href="{{ route('recipes') }}">buat resep</a>.</p>
        </section>
    @endif
@endif
<div class="info-strip">
    <span>Apakah bahan cukup untuk membuat roti?</span>
    <a href="{{ route('forecast') }}">Cek prediksi stok →</a>
</div>
@foreach(['RAW_MATERIAL'=>'Bahan baku','BREAD'=>'Roti jadi'] as $kind=>$label)<section class="panel stock-panel"><div class="panel-heading"><div><h2>{{ $label }}</h2><p>{{ $kind==='RAW_MATERIAL'?'Persediaan untuk kebutuhan produksi.':'Hasil produksi yang tersedia untuk dikeluarkan.' }}</p></div><span class="badge neutral">{{ $items->where('type',$kind)->count() }} barang</span></div><div class="table-wrap"><table><thead><tr><th>Barang</th><th>Kode</th><th>Status</th><th class="numeric">Stok tersedia</th><th>Satuan dasar</th></tr></thead><tbody>@forelse($items->where('type',$kind) as $item)<tr><td><strong>{{ $item->name }}</strong></td><td class="mono muted">{{ $item->code }}</td><td><span class="badge {{ $item->is_active?'positive':'neutral' }}">{{ $item->is_active?'Aktif':'Nonaktif' }}</span></td><td class="numeric balance">{{ number_format($item->balance,$item->scale,',','.') }}</td><td>{{ $item->symbol }}</td></tr>@empty<tr><td colspan="5" class="empty">Belum ada {{ strtolower($label) }}.</td></tr>@endforelse</tbody></table></div></section>@endforeach
<p class="footnote">Saldo mengikuti waktu konfirmasi. Barang nonaktif tetap ditampilkan agar riwayatnya dapat diperiksa.</p>
@endsection
