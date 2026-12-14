@extends('layout')
@section('title', 'Rencana Produksi')
@section('content')
<div class="mb-6 border-b border-stone-200/80 pb-5">
    <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Rencana Produksi</h1>
    <p class="mt-1.5 text-sm text-slate-600 text-pretty">Hitung kebutuhan bahan untuk jumlah roti/pia yang ingin dibuat. Stok tetap tersedia untuk transaksi.</p>
</div>

@if($recipes->isEmpty())
    <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="font-display text-lg font-bold text-[#20345B]">Belum ada resep untuk direncanakan</h2>
        <p class="mt-2 max-w-xl text-sm text-slate-600 text-pretty">Isi takaran bahan dan hasil acuan agar kebutuhan produksi bisa dihitung.</p>
        <a href="{{ route('recipes') }}" class="mt-5 inline-flex h-11 items-center justify-center rounded-md border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-800 no-underline hover:no-underline shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
            Buka Resep
        </a>
    </section>
@else
    <section class="mb-6 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm">
        <form method="get" action="{{ route('plan') }}" class="grid grid-cols-1 gap-4 md:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)_auto] md:items-start">
            <div class="space-y-1.5">
                <label for="recipe_id" class="block text-sm leading-5 font-semibold text-slate-800">
                    Resep dan versi <span class="text-amber-700" aria-hidden="true">*</span>
                </label>
                <select
                    name="recipe_id"
                    id="recipe_id"
                    required
                    aria-invalid="{{ $errors->has('recipe_id') ? 'true' : 'false' }}"
                    class="block h-11 w-full cursor-pointer rounded-md border {{ $errors->has('recipe_id') ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm"
                >
                    @foreach($recipes as $recipe)
                        <option value="{{ $recipe->id }}" @selected(request('recipe_id') == $recipe->id)>
                            {{ $recipe->name }} · versi {{ $recipe->version }} · {{ number_format((int) $recipe->yield_qty, 0, ',', '.') }} buah
                        </option>
                    @endforeach
                </select>
                @error('recipe_id')
                    <small role="alert" class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                @enderror
            </div>

            <div>
                <x-field
                    name="planned_qty"
                    label="Jumlah rencana"
                    type="number"
                    unit="buah"
                    :value="request('planned_qty')"
                    step="1"
                    min="1"
                    inputmode="numeric"
                    autocomplete="off"
                    placeholder="Contoh: 200…"
                    :aria-invalid="$errors->has('planned_qty') ? 'true' : 'false'"
                />
            </div>

            <div class="md:pt-[26px]">
                <button
                    type="submit"
                    class="inline-flex h-11 w-full md:w-auto shrink-0 whitespace-nowrap items-center justify-center rounded-md bg-[#20345B] px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] active:bg-[#111c33] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2"
                >
                    Hitung kebutuhan
                </button>
            </div>
        </form>
    </section>
@endif

@if($result)
    @php
        $shortages = collect($result['lines'])->where('short', '>', 0)->count();
    @endphp
    <section class="overflow-hidden rounded-2xl border border-stone-200/80 border-t-4 border-t-[#20345B] bg-white shadow-sm">
        <div class="flex flex-col gap-3 px-6 py-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="font-display text-xl font-bold text-[#20345B]">Kebutuhan untuk {{ number_format((int) $result['quantity'], 0, ',', '.') }}&nbsp;buah</h2>
                <p class="mt-0.5 text-xs text-slate-500">Resep versi {{ $result['recipe']->version }} · hasil acuan {{ number_format((int) $result['recipe']->yield_qty, 0, ',', '.') }}&nbsp;buah</p>
            </div>
            <span class="inline-flex w-fit items-center rounded-full px-3 py-1 text-xs font-semibold {{ $shortages ? 'bg-amber-50 text-amber-900 ring-1 ring-inset ring-amber-500/25' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15' }}">
                {{ $shortages ? $shortages.' bahan perlu ditambah' : 'Stok saat ini mencukupi' }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-y border-stone-200/80 bg-stone-50/90">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Bahan</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Kebutuhan</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Stok tersedia</th>
                        <th scope="col" class="whitespace-nowrap px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Kekurangan</th>
                        <th scope="col" class="whitespace-nowrap px-6 py-3.5 text-xs font-semibold text-slate-700">Satuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    @foreach($result['lines'] as $line)
                        @php($scale = $line['item']->scale ?? 3)
                        <tr class="transition-colors hover:bg-amber-50/40">
                            <td class="px-6 py-4 font-semibold text-slate-900">{{ $line['item']->name }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right font-medium text-slate-900 tabular-nums">{{ number_format((float) $line['need'], $scale, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right text-slate-600 tabular-nums">{{ number_format((float) $line['item']->balance, $scale, ',', '.') }}</td>
                            <td class="whitespace-nowrap px-4 py-4 text-right tabular-nums {{ $line['short'] > 0 ? 'font-bold text-amber-800' : 'text-slate-400' }}">
                                {{ number_format((float) $line['short'], $scale, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap px-6 py-4 text-slate-500">{{ $line['item']->symbol }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <p class="border-t border-stone-100 bg-stone-50/60 px-6 py-3.5 text-xs text-slate-500">
            Jumlah rencana dibagi hasil acuan, lalu dikalikan takaran bahan. Kebutuhan dibulatkan ke atas sesuai satuan dasar.
        </p>
    </section>
@endif
@endsection
