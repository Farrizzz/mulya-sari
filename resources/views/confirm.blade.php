@extends('layout')
@section('title', 'Periksa transaksi')
@section('content')
<div class="mb-6 flex flex-col gap-3 border-b border-stone-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Periksa perubahan saldo</h1>
        <p class="mt-1.5 text-sm text-slate-600 break-words">
            {{ \App\Services\StockService::LABELS[$data['type']] }} · <span class="tabular-nums">{{ $data['occurred_at'] }}</span> · {{ $data['reason'] }}
        </p>
    </div>
    <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-amber-100 px-3.5 py-1 text-xs font-semibold text-[#20345B]">Langkah 2 dari 2</span>
</div>

<section class="overflow-hidden rounded-2xl border border-stone-200/80 border-t-4 border-t-[#F6C453] bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-stone-200/80 bg-stone-50/90">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Barang</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Sebelum</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Perubahan</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Sesudah</th>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Satuan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 bg-white">
                @foreach($preview['lines'] as $line)
                    @php
                        $scale = ($line['item']->symbol ?? '') === 'buah' ? 0 : ($line['item']->scale ?? 3);
                        $cmp = bccomp((string) $line['delta'], '0', 3);
                        $deltaText = ($cmp > 0 ? '+' : '') . number_format((float) $line['delta'], $scale, ',', '.');
                    @endphp
                    <tr class="transition-colors hover:bg-amber-50/40">
                        <td class="px-6 py-4 font-semibold text-slate-900">{{ $line['item']->name }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right text-slate-500 tabular-nums">{{ number_format((float) $line['before'], $scale, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-semibold tabular-nums {{ $cmp > 0 ? 'text-emerald-700' : ($cmp < 0 ? 'text-amber-800' : 'text-slate-600') }}">{{ $deltaText }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right text-base font-bold text-[#20345B] tabular-nums">{{ number_format((float) $line['after'], $scale, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-6 py-4 text-slate-500">{{ $line['item']->symbol }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="space-y-5 border-t border-stone-100 bg-stone-50/70 p-6 sm:p-7">
        <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900 ring-1 ring-inset ring-amber-500/20">
            Saldo dapat berubah jika petugas lain bertransaksi. Sistem memeriksa ketersediaan lagi saat Anda mengonfirmasi.
        </div>

        <form method="post" action="{{ route('transaction.post') }}" class="flex flex-col-reverse sm:flex-row sm:flex-wrap items-stretch sm:items-center justify-end gap-2.5 sm:gap-3">
            @csrf
            <input type="hidden" name="confirmation" value="{{ $token }}">
            <a
                href="{{ route('transaction.form', $data['type']) }}"
                class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35"
            >
                Batal · kembali ke formulir
            </a>
            <button
                type="submit"
                class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2"
            >
                Konfirmasi {{ \App\Services\StockService::LABELS[$data['type']] }}
            </button>
        </form>
    </div>
</section>
@endsection
