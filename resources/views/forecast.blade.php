@extends('layout')
@section('title', 'Prediksi Stok')
@section('content')
<div class="mb-6 border-b border-stone-200/80 pb-5">
    <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Prediksi Stok</h1>
    <p class="mt-1.5 text-sm text-slate-600 text-pretty">Prediksi kebutuhan bahan baku utama berbasis Machine Learning (XGBoost) serta simulasi kebutuhan per resep.</p>
</div>

<section aria-labelledby="ai-forecast-heading" class="mb-6 overflow-hidden rounded-2xl border border-stone-200/80 border-t-4 border-t-[#F6C453] bg-white shadow-sm">
    <div class="p-6 sm:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="inline-flex items-center gap-2 rounded-full bg-amber-100/80 px-3 py-1 text-xs font-semibold text-[#20345B]">
                <svg class="h-3.5 w-3.5 text-amber-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l6-6 4 4 8-8m0 0h-5m5 0v5"/>
                </svg>
                <span>Prediksi AI · XGBoost Engine ({{ $aiForecast['summary']['total_configured'] ?? 6 }} Bahan Utama)</span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if(! empty($aiForecast['hari_label']))
                    <span class="inline-flex items-center gap-1.5 rounded-full {{ ! empty($aiForecast['is_weekend']) ? 'bg-amber-50 text-amber-900 ring-1 ring-inset ring-amber-500/25' : 'bg-stone-100 text-slate-600' }} px-3 py-1 text-xs font-semibold">
                        <span>Hari {{ $aiForecast['hari_label'] }}</span>
                        @if(! empty($aiForecast['is_weekend']))
                            <span>· Pola Ramai Akhir Pekan</span>
                        @endif
                    </span>
                @endif

                @if(($aiForecast['summary']['total_predicted'] ?? 0) > 0)
                    @if(($aiForecast['summary']['shortage_count'] ?? 0) > 0)
                        <span class="inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-500/25">
                            {{ $aiForecast['summary']['shortage_count'] }} bahan perlu ditambah
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-600/15">
                            Stok {{ $aiForecast['summary']['total_predicted'] }} bahan utama mencukupi
                        </span>
                    @endif
                @endif
            </div>
        </div>

        <div class="mt-4">
            <h2 id="ai-forecast-heading" class="font-display text-lg font-bold text-[#20345B] sm:text-xl">
                Estimasi Kebutuhan Harian Bahan Baku Utama
            </h2>
            <p class="mt-1 text-xs text-slate-500">
                Dihitung dari pola hari ke-{{ $aiForecast['hari_dalam_minggu'] ?? (now()->dayOfWeekIso - 1) }} ({{ $aiForecast['hari_label'] ?? '-' }}), pemakaian kemarin (H-1), dan hari yang sama minggu lalu (H-7).
            </p>
        </div>

        @if(in_array($aiForecast['status'] ?? 'offline', ['offline', 'missing_items'], true))
            <div class="mt-4 rounded-xl border border-amber-200/80 bg-amber-50/70 px-4 py-3.5 text-sm text-amber-900">
                <p class="font-semibold">Prediksi AI belum dapat ditampilkan saat ini</p>
                <p class="mt-1 text-xs leading-relaxed text-amber-800">
                    {{ $aiForecast['error'] ?? 'Pastikan layanan FastAPI Machine Learning berjalan di http://127.0.0.1:8001.' }}
                </p>
            </div>
        @endif

        <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($aiForecast['materials'] ?? [] as $mat)
                @php
                    $decimals = $mat['decimals'] ?? 2;
                    $unit = $mat['unit'] ?? 'kg';
                @endphp
                <article class="flex flex-col justify-between rounded-xl border {{ ! empty($mat['is_short']) ? 'border-amber-300/90 bg-amber-50/25' : 'border-stone-200/80 bg-[#FAF8F4]/55' }} p-4 transition-colors hover:border-stone-300">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="truncate font-display text-base font-bold text-[#20345B]">{{ $mat['name'] }}</h3>
                                <p class="mt-0.5 text-xs font-medium text-slate-500">{{ $mat['code'] }} · {{ $mat['category'] }}</p>
                            </div>

                            @if($mat['status'] === 'ok')
                                @if(! empty($mat['is_short']))
                                    <span class="shrink-0 rounded-full bg-amber-100/90 px-2.5 py-1 text-xs font-semibold text-amber-900 tabular-nums">
                                        Perlu +{{ number_format((float) $mat['kekurangan'], $decimals, ',', '.') }} {{ $unit }}
                                    </span>
                                @else
                                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 ring-1 ring-inset ring-emerald-600/15">
                                        Stok cukup
                                    </span>
                                @endif
                            @elseif($mat['status'] === 'missing_item')
                                <span class="shrink-0 rounded-full bg-stone-200/70 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    Belum terdaftar
                                </span>
                            @elseif($mat['status'] === 'untrained')
                                <span class="shrink-0 rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-inset ring-amber-500/20">
                                    Model belum dilatih
                                </span>
                            @else
                                <span class="shrink-0 rounded-full bg-stone-200/70 px-2.5 py-1 text-xs font-semibold text-slate-600">
                                    AI offline
                                </span>
                            @endif
                        </div>

                        <div class="mt-4">
                            @if($mat['prediksi'] !== null)
                                <span class="block text-xs font-medium text-slate-500">Prediksi kebutuhan hari ini</span>
                                <p class="mt-1 font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl tabular-nums">
                                    {{ number_format((float) $mat['prediksi'], $decimals, ',', '.') }}
                                    <span class="text-sm font-semibold text-slate-500">{{ $unit }}</span>
                                </p>
                            @elseif(! $mat['item_exists'])
                                <p class="py-2 text-xs leading-relaxed text-slate-500">
                                    Daftarkan kode <strong>{{ $mat['code'] }}</strong> di Barang dan Satuan untuk mengaktifkan prediksi bahan ini.
                                </p>
                            @elseif($mat['status'] === 'untrained')
                                <p class="py-2 text-xs leading-relaxed text-slate-500">
                                    Model XGBoost untuk bahan ini belum tersedia. Ekspor data dan jalankan pelatihan model.
                                </p>
                            @else
                                <p class="py-2 text-xs leading-relaxed text-slate-500">
                                    Menunggu layanan FastAPI menyala untuk menampilkan angka prediksi.
                                </p>
                            @endif
                        </div>
                    </div>

                    @if($mat['item_exists'])
                        <dl class="mt-4 grid grid-cols-3 gap-2 border-t border-stone-200/70 pt-3 text-xs">
                            <div>
                                <dt class="text-slate-500">Stok Gudang</dt>
                                <dd class="mt-0.5 font-bold text-slate-800 tabular-nums">
                                    {{ number_format((float) ($mat['stok_tersedia'] ?? 0), $decimals, ',', '.') }} {{ $unit }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">H-1</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700 tabular-nums">
                                    {{ number_format((float) ($mat['lag_1_hari'] ?? 0), $decimals, ',', '.') }} {{ $unit }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-slate-500">H-7</dt>
                                <dd class="mt-0.5 font-semibold text-slate-700 tabular-nums">
                                    {{ number_format((float) ($mat['lag_7_hari'] ?? 0), $decimals, ',', '.') }} {{ $unit }}
                                </dd>
                            </div>
                        </dl>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</section>

@if($recipes->isEmpty())
    <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="font-display text-lg font-bold text-[#20345B]">Belum ada resep untuk rincian bahan pendamping</h2>
        <p class="mt-2 max-w-2xl text-sm text-slate-600 text-pretty">
            Tambahkan bahan dan jenis roti/pia di Barang dan Satuan. Lalu buka Resep untuk mengisi takaran bahan dan jumlah roti/pia yang dihasilkan.
        </p>
        <div class="mt-5 flex flex-wrap gap-2.5">
            <a href="{{ route('masters') }}" class="inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 no-underline hover:no-underline shadow-sm transition-colors hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
                Barang dan Satuan
            </a>
            <a href="{{ route('recipes') }}" class="inline-flex items-center justify-center rounded-md bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white no-underline hover:no-underline shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                Resep
            </a>
        </div>
    </section>
@else
    <section class="mb-6 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm">
        <div class="mb-4">
            <h2 class="font-display text-base font-bold text-[#20345B]">Rincian Kebutuhan Bahan per Resep</h2>
            <p class="mt-0.5 text-xs text-slate-500">Pilih produk dan versi resep untuk melihat kecukupan seluruh bahan pendamping berdasarkan target produksi.</p>
        </div>
        <form method="get" action="{{ route('forecast') }}" class="grid grid-cols-1 gap-4 md:grid-cols-[minmax(0,1.2fr)_minmax(0,1.1fr)_auto] md:items-start">
            <div class="space-y-1.5">
                <label for="recipe_id" class="block text-sm leading-5 font-semibold text-slate-800">Produk dan versi resep</label>
                <select name="recipe_id" id="recipe_id" required class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">
                    @foreach($recipes as $recipe)
                        <option value="{{ $recipe->id }}" @selected(request('recipe_id') == $recipe->id)>
                            {{ $recipe->name }} · versi {{ $recipe->version }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="space-y-1.5">
                <label for="target" class="block text-sm leading-5 font-semibold text-slate-800">Target roti/pia (buah, opsional)</label>
                <input
                    type="number"
                    id="target"
                    name="target"
                    min="1"
                    max="999999999"
                    step="1"
                    inputmode="numeric"
                    autocomplete="off"
                    value="{{ request('target') }}"
                    aria-describedby="target-help"
                    placeholder="Otomatis dari rata-rata batch…"
                    class="block h-11 w-full rounded-md border border-gray-300 bg-white px-3.5 text-base text-slate-900 shadow-sm placeholder:text-slate-400 transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm"
                >
                <small id="target-help" class="block text-xs text-slate-500">Kosongkan untuk memperkirakan jumlah roti/pia secara otomatis.</small>
            </div>

            <div class="md:pt-[26px]">
                <button type="submit" class="inline-flex h-11 w-full md:w-auto shrink-0 whitespace-nowrap items-center justify-center rounded-md bg-[#20345B] px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] active:bg-[#111c33] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                    Hitung rincian
                </button>
            </div>
        </form>
    </section>
@endif

@if($result)
    @php
        $lines = collect($result['lines'])->sortByDesc(fn ($line) => $line['short'] > 0);
        $shortages = $lines->where('short', '>', 0)->count();
    @endphp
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
                        @php
                            $scale = $line['item']->scale ?? 3;
                        @endphp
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
