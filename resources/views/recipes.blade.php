@extends('layout')
@section('title', 'Resep')
@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Resep</h1>
    <p class="mt-1.5 text-sm text-slate-500">Perubahan takaran disimpan sebagai versi baru. Produksi sebelumnya tetap memakai versi asalnya.</p>
</div>

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <div class="{{ \App\Services\Access::allows(auth()->user(), 'recipe') ? 'lg:col-span-7' : 'lg:col-span-12' }} space-y-4">
        @forelse($recipes as $recipe)
            <section class="rounded-2xl border border-gray-100 border-t-4 border-t-amber-400 bg-white p-6 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $recipe->name }}</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Hasil acuan <strong class="font-semibold text-slate-900 tabular-nums">{{ $recipe->yield_qty }} buah</strong>
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                        Versi {{ $recipe->version }}
                    </span>
                </div>

                <div class="mt-4 divide-y divide-gray-100 border-t border-gray-100 pt-1 text-sm">
                    @foreach($recipe->lines as $line)
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <span class="text-slate-700">{{ $line->name }}</span>
                            <strong class="font-semibold text-slate-900 tabular-nums">{{ $line->quantity }} <span class="font-normal text-slate-500">{{ $line->symbol }}</span></strong>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-gray-100 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">
                Belum ada resep. Tambahkan produk dan bahan terlebih dahulu.
            </div>
        @endforelse
    </div>

    @if(\App\Services\Access::allows(auth()->user(), 'recipe'))
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm lg:sticky lg:top-20 lg:col-span-5">
            <div class="border-b border-gray-100 px-6 py-5">
                <h2 class="text-xl font-bold text-slate-900">Buat versi resep</h2>
            </div>

            <form method="post" action="{{ route('recipes') }}" class="space-y-4 p-6">
                @csrf
                <div class="space-y-1.5">
                    <label for="product_id" class="block text-sm font-semibold text-slate-800">
                        Produk roti/pia <span class="text-amber-600" aria-hidden="true">*</span>
                    </label>
                    <select name="product_id" id="product_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30">
                        @foreach($items->where('type', 'BREAD')->where('is_active', true) as $item)
                            <option value="{{ $item->id }}" @selected(old('product_id') == $item->id)>{{ $item->name }}</option>
                        @endforeach
                    </select>
                    @error('product_id')
                        <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                    @enderror
                </div>

                <x-field name="yield_qty" label="Hasil acuan" type="number" unit="buah" min="1" step="1"/>

                <div class="space-y-3 border-t border-gray-100 pt-4">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900">Takaran bahan acuan</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Kosongkan bahan yang tidak digunakan.</p>
                    </div>

                    @error('materials')
                        <small class="block rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror

                    @foreach($items->where('type', 'RAW_MATERIAL')->where('is_active', true) as $item)
                        <div class="space-y-1">
                            <label for="material-{{ $item->id }}" class="block text-xs font-semibold text-slate-700">
                                {{ $item->name }} <span class="font-normal text-slate-400">({{ $item->symbol }})</span>
                            </label>
                            <div class="flex items-stretch rounded-xl shadow-sm">
                                <input
                                    id="material-{{ $item->id }}"
                                    name="materials[{{ $item->id }}]"
                                    value="{{ old('materials.'.$item->id) }}"
                                    inputmode="decimal"
                                    placeholder="0"
                                    class="block w-full min-w-0 rounded-l-xl border border-r-0 border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30"
                                >
                                <span class="inline-flex items-center rounded-r-xl border border-slate-300 bg-slate-50 px-3 text-xs font-semibold text-slate-500 select-none">
                                    {{ $item->symbol }}
                                </span>
                            </div>
                            @error('materials.'.$item->id)
                                <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                            @enderror
                        </div>
                    @endforeach
                </div>

                <div class="pt-2">
                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-800 focus-visible:ring-offset-2">
                        Simpan versi baru
                    </button>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
