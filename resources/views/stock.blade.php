@extends('layout')
@section('title', 'Stok')
@section('content')
<div class="mb-5 sm:mb-6 flex items-center justify-between gap-4 sm:gap-6 rounded-2xl bg-[#F6C453] px-5 py-5 shadow-sm sm:px-10 sm:py-9">
    <div class="min-w-0">
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-5xl text-balance">Stok barang</h1>
        <p class="mt-1.5 sm:mt-2 text-xs font-medium text-[#20345B]/90 sm:text-base text-pretty">
            Persediaan bahan baku serta roti dan pia yang siap dikirim.
        </p>
    </div>
    <span class="cover-stamp shrink-0" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
</div>

@if(\App\Services\Access::allows(auth()->user(), 'master'))
    @if($items->isEmpty())
        <section class="mb-6 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="font-display text-xl font-bold text-[#20345B]">Mulai dari barang yang ada</h2>
            <p class="mt-1.5 max-w-2xl text-sm text-slate-600 text-pretty">
                Daftarkan bahan dan jenis roti/pia, lalu catat jumlah yang tersedia lewat Stok awal.
            </p>
            <a
                href="{{ route('masters') }}"
                class="mt-5 inline-flex items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 no-underline hover:no-underline shadow-sm transition-colors hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35"
            >
                Tambah barang pertama
            </a>
        </section>
    @else
        <nav class="mb-5 sm:mb-6 grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap sm:items-stretch sm:gap-3" aria-label="Catat kegiatan harian">
            <a
                href="{{ route('transaction.form', 'receipt') }}"
                class="inline-flex min-h-[44px] items-center justify-center sm:justify-start gap-2 rounded-md border border-slate-300 bg-white px-3.5 py-2.5 sm:px-4 text-sm font-semibold text-slate-800 no-underline hover:no-underline shadow-sm transition-colors hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35"
            >
                <svg class="h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-4l-2 3h-4l-2-3H4"/>
                </svg>
                <span class="truncate">{{ \App\Services\StockService::LABELS['receipt'] }}</span>
            </a>

            <a
                href="{{ route('transaction.form', 'production') }}"
                class="inline-flex min-h-[44px] items-center justify-center sm:justify-start gap-2 rounded-md border border-slate-300 bg-white px-3.5 py-2.5 sm:px-4 text-sm font-semibold text-slate-800 no-underline hover:no-underline shadow-sm transition-colors hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35"
            >
                <svg class="h-4 w-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v3m6.364-.364l-2.121 2.121M21 12h-3M18.364 18.364l-2.121-2.121M12 21v-3M7.757 16.243l-2.121 2.121M6 12H3m4.757-4.243L5.636 5.636"/>
                </svg>
                <span class="truncate">
                    Produksi Harian
                    <small class="hidden sm:inline ml-1 font-normal text-slate-500">({{ \App\Services\StockService::LABELS['production'] }} · {{ \App\Services\StockService::LABELS['dispatch'] }})</small>
                </span>
            </a>
        </nav>
    @endif
@endif

@php
    $canManageMasters = \App\Services\Access::allows(auth()->user(), 'master');
@endphp

<div class="space-y-6">
    @foreach(['RAW_MATERIAL' => 'Bahan baku', 'BREAD' => 'Roti & Pia jadi'] as $kind => $label)
        @php
            $stockItems = $items->where('type', $kind);
            $presentedRows = [];
            $sectionTotalRupiah = '0';
            foreach ($stockItems as $stockItem) {
                $presented = \App\Services\StockValuation::presentItem($stockItem);
                $sectionTotalRupiah = bcadd($sectionTotalRupiah, $presented['total_rupiah'], 0);
                $presentedRows[] = ['item' => $stockItem, 'view' => $presented];
            }
            $hasSectionValue = bccomp($sectionTotalRupiah, '0', 0) > 0;
        @endphp
        <section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm" aria-labelledby="stock-{{ $kind }}">
            <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-4 sm:px-6 sm:py-5">
                <h2 id="stock-{{ $kind }}" class="font-display text-lg sm:text-xl font-bold text-[#20345B]">{{ $label }}</h2>
                <div class="flex flex-wrap items-center gap-2">
                    @if($hasSectionValue)
                        <span class="inline-flex items-center rounded-full bg-amber-100/85 px-3 py-1 text-xs font-bold text-[#20345B] tabular-nums">
                            {{ \App\Services\StockValuation::formatRupiah($sectionTotalRupiah) }}
                        </span>
                    @endif
                    <span class="inline-flex items-center rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums">
                        {{ $stockItems->count() }}&nbsp;barang
                    </span>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table aria-labelledby="stock-{{ $kind }}" class="min-w-full text-left text-sm">
                    <thead class="border-y border-stone-200/80 bg-stone-50/90">
                        <tr>
                            <th scope="col" class="min-w-[11rem] whitespace-nowrap px-4 py-3 sm:px-6 sm:py-3.5 text-xs font-semibold text-slate-700">Barang</th>
                            <th scope="col" class="whitespace-nowrap px-3 py-3 sm:px-4 sm:py-3.5 text-right text-xs font-semibold text-slate-700">Banyaknya stok</th>
                            <th scope="col" class="whitespace-nowrap px-3 py-3 sm:px-4 sm:py-3.5 text-right text-xs font-semibold text-slate-700">Harga satuan</th>
                            <th scope="col" class="whitespace-nowrap px-4 py-3 sm:px-6 sm:py-3.5 text-right text-xs font-semibold text-slate-700">Total nilai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($presentedRows as $row)
                            @php
                                $item = $row['item'];
                                $p = $row['view'];
                            @endphp
                            <tr class="transition-colors hover:bg-amber-50/40">
                                <td class="min-w-[11rem] px-4 py-3.5 break-normal sm:px-6 sm:py-4">
                                    @if($canManageMasters)
                                        <a href="{{ route('masters', ['edit' => $item->id]) }}" class="inline-block font-semibold leading-snug text-[#20345B] underline decoration-[#F6C453] decoration-2 underline-offset-2 transition-colors hover:text-amber-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35 rounded">
                                            {{ $item->name }}
                                        </a>
                                    @else
                                        <strong class="block font-semibold leading-snug text-slate-900">{{ $item->name }}</strong>
                                    @endif
                                    <small translate="no" class="mt-0.5 block whitespace-nowrap text-xs text-slate-500">{{ $item->code }}</small>
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 sm:px-4 sm:py-4 text-right tabular-nums">
                                    <div>
                                        <span class="text-sm sm:text-base font-bold text-[#20345B]">{{ $p['display_qty'] }}</span>
                                        <span class="ml-1 text-xs sm:text-sm font-semibold text-slate-600">{{ $p['display_unit'] }}</span>
                                    </div>
                                    @if($p['base_equivalent_label'])
                                        <small class="mt-0.5 block text-xs text-slate-500">{{ $p['base_equivalent_label'] }}</small>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 sm:px-4 sm:py-4 text-right tabular-nums">
                                    @if($p['has_price'])
                                        <span class="font-semibold text-slate-800">{{ $p['unit_price_formatted'] }}</span>
                                        <small class="block text-xs text-slate-500">/ {{ $p['display_unit'] }}</small>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5 sm:px-6 sm:py-4 text-right tabular-nums">
                                    @if($p['has_price'])
                                        <span class="text-sm sm:text-base font-bold text-[#20345B]">{{ $p['total_formatted'] }}</span>
                                    @else
                                        <span class="text-slate-400">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada {{ strtolower($label) }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if($hasSectionValue)
                        <tfoot class="border-t-2 border-stone-200/90 bg-[#FAF8F4]">
                            <tr>
                                <th scope="row" colspan="3" class="px-4 py-3.5 sm:px-6 sm:py-4 text-right text-xs sm:text-sm font-bold text-slate-700">
                                    Total nilai persediaan {{ strtolower($label) }}
                                </th>
                                <td class="whitespace-nowrap px-4 py-3.5 sm:px-6 sm:py-4 text-right font-display text-base sm:text-lg font-bold text-[#20345B] tabular-nums">
                                    {{ \App\Services\StockValuation::formatRupiah($sectionTotalRupiah) }}
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </section>
    @endforeach
</div>

<div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-stone-200/80 bg-white px-6 py-4 text-sm shadow-sm">
    <span class="text-slate-700">Apakah bahan cukup untuk produksi berikutnya?</span>
    <a href="{{ route('forecast') }}" class="font-semibold text-[#20345B] underline decoration-[#F6C453] decoration-2 underline-offset-4 transition-colors hover:text-amber-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35 rounded">
        Cek prediksi stok
    </a>
</div>

@if($items->isNotEmpty() && \App\Services\Access::allows(auth()->user(), 'master'))
    <p class="mt-4 text-xs text-slate-500">
        Untuk menyiapkan persediaan,
        <a href="{{ route('masters') }}" class="font-medium text-slate-700 underline underline-offset-2 hover:text-[#20345B]">daftarkan barang</a>,
        <a href="{{ route('transaction.form', 'opening') }}" class="font-medium text-slate-700 underline underline-offset-2 hover:text-[#20345B]">isi stok awal</a>,
        lalu <a href="{{ route('recipes') }}" class="font-medium text-slate-700 underline underline-offset-2 hover:text-[#20345B]">buat resep</a>.
    </p>
@endif

<p class="mt-2 text-xs text-slate-500">Saldo mengikuti waktu konfirmasi transaksi.</p>
@endsection
