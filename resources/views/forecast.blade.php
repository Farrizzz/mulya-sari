@extends('layout')
@section('title', 'Prediksi Stok')
@section('content')
<div class="page-heading">
    <div>
        <h1>Prediksi Stok</h1>
        <p>Perkirakan kebutuhan bahan untuk satu kali pembuatan roti berikutnya dan lihat bahan yang perlu ditambah.</p>
    </div>
</div>

@if($recipes->isEmpty())
    <section class="panel">
        <h2>Belum ada resep untuk dihitung</h2>
        <p>Tambahkan bahan dan jenis roti di Barang dan Satuan. Lalu buka Resep untuk mengisi takaran bahan dan jumlah roti yang dihasilkan.</p>
        <div class="actions">
            <a class="button secondary" href="{{ route('masters') }}">Barang dan Satuan</a>
            <a class="button secondary" href="{{ route('recipes') }}">Resep</a>
        </div>
    </section>
@else
    <section class="panel">
        <form method="get" action="{{ route('forecast') }}" class="inline-form">
            <div class="field">
                <label for="recipe_id">Produk dan versi resep</label>
                <select name="recipe_id" id="recipe_id" required>
                    @foreach($recipes as $recipe)
                        <option value="{{ $recipe->id }}" @selected(request('recipe_id') == $recipe->id)>
                            {{ $recipe->name }} · versi {{ $recipe->version }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="target">Target roti (buah, opsional)</label>
                <input type="number" id="target" name="target" min="1" max="999999999" step="1" value="{{ request('target') }}" aria-describedby="target-help">
                <small id="target-help">Kosongkan untuk memperkirakan jumlah roti secara otomatis.</small>
            </div>
            <button class="button">Hitung prediksi</button>
        </form>
    </section>
@endif

@if($result)
    @php($lines = collect($result['lines'])->sortByDesc(fn ($line) => $line['short'] > 0))
    @php($shortages = $lines->where('short', '>', 0)->count())
    <section class="panel result-panel">
        <div class="panel-heading">
            <div>
                <h2>{{ $result['product']->name }} · {{ number_format((int) $result['quantity'], 0, ',', '.') }} buah</h2>
                <p>Resep versi {{ $result['recipe']->version }} · {{ request()->filled('target') ? 'Target diisi petugas' : ($result['batch_count'] ? 'Rata-rata hasil batch, dibulatkan ke buah terdekat' : 'Hasil acuan resep') }}</p>
            </div>
        </div>
        <div class="notice {{ $shortages ? '' : 'success' }}">
            {{ $shortages ? $shortages.' bahan perlu ditambah agar target tercapai.' : 'Stok saat ini diperkirakan cukup untuk target ini.' }}
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Bahan</th><th class="numeric">Perlu ditambah</th><th>Satuan</th><th class="numeric">Stok saat ini</th><th class="numeric">Perkiraan kebutuhan</th><th class="numeric">Perkiraan sisa</th></tr></thead>
                <tbody>
                @foreach($lines as $line)
                    <tr>
                        <td>{{ $line['item']->name }}</td>
                        <td @class(['numeric', 'shortage' => $line['short'] > 0])>{{ str_replace('.', ',', bcadd((string) $line['short'], '0', $line['item']->scale)) }}</td>
                        <td>{{ $line['item']->symbol }}</td>
                        @foreach([$line['item']->balance, $line['need'], $line['remaining']] as $amount)
                            <td class="numeric">{{ str_replace('.', ',', bcadd((string) $amount, '0', $line['item']->scale)) }}</td>
                        @endforeach
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($result['batch_count'])
            <p>Dasar prediksi: {{ $result['batch_count'] }} batch terakhir versi ini. Pemakaian per buah dihitung dari total bahan terpakai dibagi total roti yang dihasilkan.</p>
        @else
            <p>Estimasi awal memakai takaran resep. Versi ini belum memiliki riwayat produksi aktual.</p>
        @endif
        <p class="footnote">Kebutuhan dibulatkan ke atas sesuai satuan. Perkiraan sisa memakai stok yang ada saat perhitungan. Stok baru berubah saat transaksi dikonfirmasi.</p>
    </section>
@endif
@endsection
