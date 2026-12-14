@extends('layout')
@section('title', 'Resep')
@section('content')
<div class="mb-6 border-b border-stone-200/80 pb-5">
    <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Resep</h1>
    <p class="mt-1.5 text-sm text-slate-600 text-pretty">Perubahan takaran disimpan sebagai versi baru. Produksi sebelumnya tetap memakai versi asalnya.</p>
</div>

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <div class="{{ \App\Services\Access::allows(auth()->user(), 'recipe') ? 'lg:col-span-7' : 'lg:col-span-12' }} space-y-4">
        @forelse($recipes as $recipe)
            <section class="rounded-2xl border border-stone-200/80 border-t-4 border-t-[#F6C453] bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-bold text-[#20345B]">{{ $recipe->name }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Hasil acuan <strong class="font-semibold text-slate-800 tabular-nums">{{ number_format((int) $recipe->yield_qty, 0, ',', '.') }}&nbsp;buah</strong>
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-[#20345B]">
                        Versi {{ $recipe->version }}
                    </span>
                </div>

                <div class="mt-4 divide-y divide-stone-100 border-t border-stone-100 pt-1 text-sm">
                    @foreach($recipe->lines as $line)
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <span class="text-slate-700">{{ $line->name }}</span>
                            <strong class="font-semibold text-slate-900 tabular-nums">
                                {{ $line->symbol === 'buah' ? number_format((float) $line->quantity, 0, ',', '.') : rtrim(rtrim(number_format((float) $line->quantity, 3, ',', '.'), '0'), ',') }}
                                <span class="font-normal text-slate-500">{{ $line->symbol }}</span>
                            </strong>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-stone-200/80 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
                Belum ada resep. Tambahkan produk dan bahan terlebih dahulu.
            </div>
        @endforelse
    </div>

    @if(\App\Services\Access::allows(auth()->user(), 'recipe'))
        <section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:sticky lg:top-20 lg:col-span-5">
            <div class="border-b border-stone-100 px-6 py-5">
                <h2 class="font-display text-lg font-bold text-[#20345B]">Buat versi resep</h2>
            </div>

            <form method="post" action="{{ route('recipes') }}" class="space-y-4 p-6">
                @csrf
                <div class="space-y-1.5">
                    <label for="product_id" class="block text-sm font-semibold text-slate-800">
                        Produk roti/pia <span class="text-amber-700" aria-hidden="true">*</span>
                    </label>
                    <select name="product_id" id="product_id" required class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">
                        <option value="" disabled @selected(! old('product_id'))>Pilih produk roti/pia</option>
                        @foreach($items->where('type', 'BREAD')->where('is_active', true) as $item)
                            <option value="{{ $item->id }}" @selected(old('product_id') == $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror
                </div>

                <div class="field space-y-1.5">
                    <label for="yield_qty" class="block text-sm font-semibold text-slate-800">
                        Hasil acuan <span class="required text-amber-700" aria-hidden="true">*</span>
                    </label>
                    <div class="flex h-11 items-center border {{ $errors->has('yield_qty') ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} rounded-md overflow-hidden shadow-sm transition-colors focus-within:border-[#20345B] focus-within:ring-2 focus-within:ring-[#F6C453]/45">
                        <input
                            id="yield_qty"
                            name="yield_qty"
                            type="number"
                            value="{{ old('yield_qty') }}"
                            required
                            min="1"
                            step="1"
                            inputmode="numeric"
                            autocomplete="off"
                            placeholder="Contoh: 100…"
                            class="h-full flex-1 min-w-0 px-3.5 border-0 border-none rounded-none bg-transparent text-base sm:text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:ring-0 focus:outline-none focus-visible:outline-none"
                        >
                        <span class="inline-flex h-full items-center shrink-0 px-3.5 bg-stone-50 text-slate-600 text-sm font-medium border-l border-gray-300 select-none">buah</span>
                    </div>
                    @error('yield_qty')
                        <small class="field-error mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror
                </div>

                <div class="space-y-3 border-t border-stone-100 pt-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Takaran bahan acuan</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Kosongkan bahan yang tidak digunakan.</p>
                    </div>

                    @error('materials')
                        <small class="block rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror

                    @php
                        $recipeUnits = ['gram', 'kg', 'ml', 'liter', 'bal', 'buah'];
                    @endphp

                    @foreach($items->where('type', 'RAW_MATERIAL')->where('is_active', true) as $item)
                        @php
                            $defaultUnit = ($item->symbol ?? '') !== 'bal' && in_array($item->symbol ?? '', $recipeUnits, true)
                                ? $item->symbol
                                : 'gram';
                            $oldMaterial = old('materials.'.$item->id);
                            $oldQuantity = is_array($oldMaterial) ? ($oldMaterial['quantity'] ?? '') : $oldMaterial;
                            $selectedUnit = is_array($oldMaterial) && isset($oldMaterial['unit'])
                                ? $oldMaterial['unit']
                                : $defaultUnit;
                            $hasMaterialError = $errors->has('materials.'.$item->id)
                                || $errors->has('materials.'.$item->id.'.quantity')
                                || $errors->has('materials.'.$item->id.'.unit');
                        @endphp
                        <div class="space-y-1">
                            <label for="material-{{ $item->id }}" class="block text-xs font-semibold text-slate-700">
                                {{ $item->name }}
                            </label>
                            <div class="flex items-center border {{ $hasMaterialError ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} rounded-md overflow-hidden shadow-sm transition-colors focus-within:border-[#20345B] focus-within:ring-2 focus-within:ring-[#F6C453]/45">
                                <input
                                    id="material-{{ $item->id }}"
                                    name="materials[{{ $item->id }}][quantity]"
                                    type="number"
                                    step="any"
                                    min="0"
                                    value="{{ $oldQuantity }}"
                                    inputmode="decimal"
                                    autocomplete="off"
                                    placeholder="0..."
                                    class="flex-1 min-w-0 min-h-[42px] px-3.5 py-2 border-0 border-none rounded-none bg-transparent text-base sm:text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:ring-0 focus:outline-none focus-visible:outline-none"
                                >
                                <select
                                    name="materials[{{ $item->id }}][unit]"
                                    aria-label="Satuan {{ $item->name }}"
                                    class="self-stretch w-auto shrink-0 cursor-pointer bg-gray-50 border-0 border-l border-gray-300 rounded-none text-gray-700 py-2 px-3 text-sm font-medium focus:ring-0 focus:outline-none focus-visible:outline-none"
                                >
                                    @foreach($recipeUnits as $unitOption)
                                        <option value="{{ $unitOption }}" @selected($selectedUnit === $unitOption)>{{ $unitOption }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @error('materials.'.$item->id.'.quantity')
                                <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                            @enderror
                            @error('materials.'.$item->id.'.unit')
                                <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                            @enderror
                            @error('materials.'.$item->id)
                                <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div class="pt-2">
                    <button type="submit" class="inline-flex min-h-[44px] sm:min-h-0 w-full items-center justify-center rounded-md bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                        Simpan versi baru
                    </button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
