@extends('layout')
@section('title', 'Rencana Produksi')
@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Rencana Produksi</h1>
    <p class="mt-1.5 text-sm text-slate-500">Hitung kebutuhan bahan untuk jumlah roti/pia yang ingin dibuat. Stok tetap tersedia untuk transaksi.</p>
</div>

@if($recipes->isEmpty())
    <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-lg font-bold text-slate-900">Belum ada resep untuk direncanakan</h2>
        <p class="mt-2 max-w-xl text-sm text-slate-500">Isi takaran bahan dan hasil acuan agar kebutuhan produksi bisa dihitung.</p>
        <a href="{{ route('recipes') }}" class="mt-5 inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">
            Buka Resep
        </a>
    </section>
@else
    <section class="mb-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm">
        <form method="get" action="{{ route('plan') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-end">
            <div class="space-y-1.5 sm:col-span-6">
                <label for="recipe_id" class="block text-sm font-semibold text-slate-800">
                    Resep dan versi <span class="text-amber-600" aria-hidden="true">*</span>
                </label>
                <select name="recipe_id" id="recipe_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30">
                    @foreach($recipes as $recipe)
                        <option value="{{ $recipe->id }}" @selected(request('recipe_id') == $recipe->id)>
                            {{ $recipe->name }} · versi {{ $recipe->version }} · {{ $recipe->yield_qty }} buah
                        </option>
                    @endforeach
                </select>
                @error('recipe_id')
                    <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                @enderror
            </div>

            <div class="sm:col-span-4">
                <x-field name="planned_qty" label="Jumlah rencana" type="number" unit="buah" :value="request('planned_qty')" step="1" min="1"/>
            </div>

            <div class="sm:col-span-2">
                <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700">
                    Hitung kebutuhan
                </button>
            </div>
        </form>
    </section>
@endif

@if($result)
    <section class="overflow-hidden rounded-2xl border border-gray-100 border-t-4 border-t-slate-800 bg-white shadow-sm">
        <div class="px-6 py-5">
            <h2 class="text-xl font-bold text-slate-900">Kebutuhan untuk {{ $result['quantity'] }} buah</h2>
            <p class="mt-0.5 text-xs text-slate-500">Resep versi {{ $result['recipe']->version }} · hasil acuan {{ $result['recipe']->yield_qty }} buah</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-y border-gray-100 bg-slate-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-xs font-semibold text-slate-500">Bahan</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-500">Kebutuhan</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-500">Stok tersedia</th>
                        <th scope="col" class="px-4 py-3 text-right text-xs font-semibold text-slate-500">Kekurangan</th>
                        <th scope="col" class="px-6 py-3 text-xs font-semibold text-slate-500">Satuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @foreach($result['lines'] as $line)
                        <tr class="transition hover:bg-amber-50/40">
                            <td class="px-6 py-4 font-semibold text-slate-900">{{ $line['item']->name }}</td>
                            <td class="px-4 py-4 text-right font-medium text-slate-900 tabular-nums">{{ $line['need'] }}</td>
                            <td class="px-4 py-4 text-right text-slate-500 tabular-nums">{{ $line['item']->balance }}</td>
                            <td class="px-4 py-4 text-right tabular-nums {{ $line['short'] > 0 ? 'font-bold text-amber-800' : 'text-slate-400' }}">
                                {{ $line['short'] }}
                            </td>
                            <td class="px-6 py-4 text-slate-500">{{ $line['item']->symbol }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="border-t border-gray-100 bg-slate-50/60 px-6 py-3.5 text-xs text-slate-500">
            Jumlah rencana dibagi hasil acuan, lalu dikalikan takaran bahan. Kebutuhan dibulatkan ke atas sesuai satuan dasar.
        </p>
    </section>
@endif
@endsection
