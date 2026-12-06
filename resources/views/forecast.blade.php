@extends('layout')
@section('title', 'Prediksi Stok')
@section('content')
<div class="mb-6 border-b border-stone-200/80 pb-5">
    <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Prediksi Stok</h1>
    <p class="mt-1.5 text-sm text-slate-600 text-pretty">Perkirakan kebutuhan bahan untuk satu kali pembuatan roti/pia berikutnya dan lihat bahan yang perlu ditambah.</p>
</div>

@if($recipes->isEmpty())
    <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="font-display text-lg font-bold text-[#20345B]">Belum ada resep untuk dihitung</h2>
        <p class="mt-2 max-w-2xl text-sm text-slate-600 text-pretty">
            Tambahkan bahan dan jenis roti/pia di Barang dan Satuan. Lalu buka Resep untuk mengisi takaran bahan dan jumlah roti/pia yang dihasilkan.
        </p>
        <div class="mt-5 flex flex-wrap gap-2.5">
            <a href="{{ route('masters') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
                Barang dan Satuan
            </a>
            <a href="{{ route('recipes') }}" class="inline-flex items-center justify-center rounded-xl bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                Resep
            </a>
        </div>
    </section>
@else
    <section class="mb-6 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm">
        <form method="get" action="{{ route('forecast') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-12 sm:items-start">
            <div class="space-y-1.5 sm:col-span-5">
                <label for="recipe_id" class="block text-sm font-semibold text-slate-800">Produk dan versi resep</label>
                <select name="recipe_id" id="recipe_id" required class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 min-h-[44px] sm:min-h-0 text-base sm:text-sm text-slate-900 shadow-sm transition-colors focus-visible:border-[#20345B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F6C453]/45">
                    @foreach($recipes as $recipe)
                        <option value="{{ $recipe->id }}" @selected(request('recipe_id') == $recipe->id)>
                            {{ $recipe->name }} · versi {{ $recipe->version }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5 sm:col-span-5">
                <label for="target" class="block text-sm font-semibold text-slate-800">Target roti/pia (buah, opsional)</label>
                <input
                    type="number"
                    id="target"
                    name="target"
                    min="1"
                    max="999999999"
                    step="1"
                    autocomplete="off"
                    value="{{ request('target') }}"
                    aria-describedby="target-help"
                    placeholder="Otomatis dari rata-rata batch…"
                    class="block w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 min-h-[44px] sm:min-h-0 text-base sm:text-sm text-slate-900 shadow-sm placeholder:text-slate-400 transition-colors focus-visible:border-[#20345B] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#F6C453]/45"
                >
                <small id="target-help" class="block text-xs text-slate-500">Kosongkan untuk memperkirakan jumlah roti/pia secara otomatis.</small>
            </div>

            <div class="sm:col-span-2 sm:pt-[26px]">
                <button type="submit" class="inline-flex min-h-[44px] sm:min-h-0 w-full items-center justify-center rounded-xl bg-[#20345B] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                    Hitung prediksi
                </button>
            </div>
        </form>
    </section>
@endif

@if($result)
    @php($lines = collect($result['lines'])->sortByDesc(fn ($line) => $line['short'] > 0))
    @php($shortages = $lines->where('short', '>', 0)->count())
    <section class="overflow-hidden rounded-2xl border border-stone-200/80 border-t-4 border-t-[#20345B] bg-white shadow-sm">
        <div class="px-6 py-5">
            <h2 class="font-display text-xl font-bold text-[#20345B]">
                {{ $result['product']->name }} · {{ number_format((int) $result['quantity'], 0, ',', '.') }}&nbsp;buah
            </h2>
            <p class="mt-0.5 text-xs text-slate-500">
                Resep versi {{ $result['recipe']->version }} · {{ request()->filled('target') ? 'Target diisi petugas' : ($result['batch_count'] ? 'Rata-rata hasil batch, dibulatkan ke buah terdekat' : 'Hasil acuan resep') }}
            </p>
        </div>

        <div class="px-6 pb-4">
            <div class="rounded-xl px-4 py-3 text-sm font-semibold {{ $shortages ? 'bg-amber-50 text-amber-900 ring-1 ring-inset ring-amber-500/20' : 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/15' }}">
                {{ $shortages ? $shortages.' bahan perlu ditambah agar target tercapai.' : 'Stok saat ini diperkirakan cukup untuk target ini.' }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-y border-stone-200/80 bg-stone-50/90">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Bahan</th>
                        <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Perlu ditambah</th>
                        <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Satuan</th>
                        <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Stok saat ini</th>
                        <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Perkiraan kebutuhan</th>
                        <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-slate-700">Perkiraan sisa</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    @foreach($lines as $line)
                        @php($scale = $line['item']->scale ?? 3)
                        <tr class="transition-colors hover:bg-amber-50/40">
                            <td class="px-6 py-4 font-semibold text-slate-900">{{ $line['item']->name }}</td>
                            <td class="px-4 py-4 text-right tabular-nums {{ $line['short'] > 0 ? 'font-bold text-amber-800' : 'text-slate-400' }}">
                                {{ number_format((float) $line['short'], $scale, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 text-slate-500">{{ $line['item']->symbol }}</td>
                            @foreach([$line['item']->balance, $line['need'], $line['remaining']] as $amount)
                                <td class="px-4 py-4 text-right text-slate-700 tabular-nums last:px-6">
                                    {{ number_format((float) $amount, $scale, ',', '.') }}
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="space-y-1.5 border-t border-stone-100 bg-stone-50/60 px-6 py-4 text-xs text-slate-500">
            @if($result['batch_count'])
                <p class="font-medium text-slate-700">Dasar prediksi: {{ $result['batch_count'] }} batch terakhir versi ini. Pemakaian per buah dihitung dari total bahan terpakai dibagi total roti/pia yang dihasilkan.</p>
            @else
                <p class="font-medium text-slate-700">Estimasi awal memakai takaran resep. Versi ini belum memiliki riwayat produksi aktual.</p>
            @endif
            <p>Kebutuhan dibulatkan ke atas sesuai satuan. Perkiraan sisa memakai stok yang ada saat perhitungan. Stok baru berubah saat transaksi dikonfirmasi.</p>
        </div>
    </section>
@endif
@endsection
