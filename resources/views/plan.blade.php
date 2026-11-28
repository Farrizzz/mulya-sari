@extends('layout')
@section('title', 'Rencana Produksi')
@section('content')
<div class="page-heading">
    <div>
        <h1>Rencana Produksi</h1>
        <p>Hitung kebutuhan bahan untuk jumlah roti yang ingin dibuat. Stok tetap tersedia untuk transaksi.</p>
    </div>
</div>

@if($recipes->isEmpty())
    <section class="panel">
        <h2>Belum ada resep untuk direncanakan</h2>
        <p>Isi takaran bahan dan hasil acuan agar kebutuhan produksi bisa dihitung.</p>
        <a class="button" href="{{ route('recipes') }}">Buka Resep</a>
    </section>
@else
    <section class="panel">
        <form method="get" action="{{ route('plan') }}" class="inline-form">
            <div class="field">
                <label for="recipe_id">Resep dan versi *</label>
                <select name="recipe_id" id="recipe_id" required>
                    @foreach($recipes as $recipe)
                        <option value="{{ $recipe->id }}" @selected(request('recipe_id') == $recipe->id)>
                            {{ $recipe->name }} · versi {{ $recipe->version }} · {{ $recipe->yield_qty }} buah
                        </option>
                    @endforeach
                </select>
                @error('recipe_id')<small class="field-error">{{ $message }}</small>@enderror
            </div>
            <x-field name="planned_qty" label="Jumlah rencana" type="number" unit="buah" :value="request('planned_qty')" step="1" min="1"/>
            <button class="button">Hitung kebutuhan</button>
        </form>
    </section>
@endif

@if($result)
    <section class="panel result-panel">
        <h2>Kebutuhan untuk {{ $result['quantity'] }} buah</h2>
        <p>Resep versi {{ $result['recipe']->version }} · hasil acuan {{ $result['recipe']->yield_qty }} buah</p>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Bahan</th><th class="numeric">Kebutuhan</th><th class="numeric">Stok tersedia</th><th class="numeric">Kekurangan</th><th>Satuan</th></tr>
                </thead>
                <tbody>
                    @foreach($result['lines'] as $line)
                        <tr>
                            <td>{{ $line['item']->name }}</td>
                            <td class="numeric">{{ $line['need'] }}</td>
                            <td class="numeric">{{ $line['item']->balance }}</td>
                            <td @class(['numeric', 'shortage' => $line['short'] > 0])>{{ $line['short'] }}</td>
                            <td>{{ $line['item']->symbol }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="footnote">Jumlah rencana dibagi hasil acuan, lalu dikalikan takaran bahan. Kebutuhan dibulatkan ke atas sesuai satuan dasar.</p>
    </section>
@endif
@endsection
