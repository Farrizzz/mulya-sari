@extends('layout')
@section('title', 'Detail transaksi')
@section('content')
<div class="mb-6 flex flex-col gap-3 border-b border-stone-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 translate="no" class="font-mono text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl">{{ $tx->reference }}</h1>
        <p class="mt-1.5 text-sm text-slate-600">
            {{ \App\Services\StockService::LABELS[$tx->type] }} · <span class="tabular-nums">{{ $tx->occurred_at }}</span>
        </p>
    </div>
    <span class="inline-flex w-fit items-center rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/15">
        {{ $tx->status }}
    </span>
</div>

<section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm">
    <div class="grid grid-cols-1 gap-4 border-b border-stone-100 p-6 text-sm sm:grid-cols-2">
        <div class="min-w-0">
            <p class="text-xs font-semibold text-slate-500">Catatan</p>
            <p class="mt-1 font-medium text-slate-900 break-words">{{ $tx->reason }}</p>
        </div>
        <div class="min-w-0">
            <p class="text-xs font-semibold text-slate-500">Pencatat &amp; Waktu</p>
            <p class="mt-1 font-medium text-slate-900">{{ $tx->recorder }} · <span class="font-normal text-slate-500 tabular-nums">{{ $tx->created_at }}</span></p>
        </div>
        @if($tx->original_id)
            <div>
                <p class="text-xs font-semibold text-slate-500">Referensi Koreksi</p>
                <p class="mt-1">
                    Koreksi atas <a href="{{ route('transaction.show', $tx->original_id) }}" class="font-semibold text-[#20345B] underline decoration-[#F6C453] decoration-2 underline-offset-4 transition-colors hover:text-amber-800">transaksi asal</a>
                </p>
            </div>
        @endif
        @if($batch)
            <div>
                <p class="text-xs font-semibold text-slate-500">Informasi Batch Produksi</p>
                <p class="mt-1 font-medium text-slate-900 tabular-nums">
                    <span translate="no">{{ $batch->batch_reference }}</span> · Resep #{{ $batch->recipe_id }} · Hasil {{ number_format((int) $batch->actual_output, 0, ',', '.') }}&nbsp;buah
                </p>
            </div>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-stone-200/80 bg-stone-50/90">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Barang</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Perubahan</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Saldo setelah transaksi</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Saldo terkini</th>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Satuan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 bg-white">
                @foreach($lines as $line)
                    @php
                        $item = $items[$line->item_id];
                        $scale = $item->symbol === 'buah' ? 0 : ($item->scale ?? 3);
                        $cmp = bccomp((string) $line->quantity_delta, '0', 3);
                        $deltaText = ($cmp > 0 ? '+' : '') . number_format((float) $line->quantity_delta, $scale, ',', '.');
                    @endphp
                    <tr class="transition-colors hover:bg-amber-50/40">
                        <td class="px-6 py-4 font-semibold text-slate-900">{{ $item->name }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums {{ $cmp > 0 ? 'text-emerald-700' : ($cmp < 0 ? 'text-amber-800' : 'text-slate-600') }}">{{ $deltaText }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right text-slate-600 tabular-nums">{{ number_format((float) $line->balance_after, $scale, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right text-base font-bold text-[#20345B] tabular-nums">{{ number_format((float) $item->balance, $scale, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-slate-500">{{ $item->symbol }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-stone-100 bg-stone-50/70 px-6 py-4">
        <a href="{{ route('stock') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
            Kembali ke Stok
        </a>
        @if(\App\Services\Access::allows(auth()->user(), 'adjustment'))
            <a href="{{ route('transaction.form', ['type' => 'adjustment', 'original_id' => $tx->id]) }}" class="inline-flex items-center justify-center rounded-xl bg-[#20345B] px-4 py-2 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                Koreksi transaksi ini
            </a>
        @endif
    </div>
</section>
@endsection
