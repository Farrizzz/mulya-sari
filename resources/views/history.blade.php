@extends('layout')
@section('title', 'Riwayat')
@section('content')
<div class="mb-6 border-b border-stone-200/80 pb-5">
    <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Riwayat pergerakan</h1>
    <p class="mt-1.5 text-sm text-slate-600 text-pretty">Setiap baris menjelaskan satu perubahan barang yang telah dikonfirmasi.</p>
</div>

<section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-stone-200/80 bg-stone-50/90">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Tanggal / referensi</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Barang</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Jenis / status</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Perubahan</th>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Alasan / pencatat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100 bg-white">
                @forelse($rows as $row)
                    @php
                        $scale = $row->symbol === 'buah' ? 0 : 3;
                        $cmp = bccomp((string) $row->quantity_delta, '0', 3);
                        $deltaText = ($cmp > 0 ? '+' : '') . number_format((float) $row->quantity_delta, $scale, ',', '.');
                    @endphp
                    <tr class="transition-colors hover:bg-amber-50/40">
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="block font-medium text-slate-900 tabular-nums">{{ $row->occurred_at }}</span>
                            <a translate="no" class="mt-0.5 block font-mono text-xs font-semibold text-[#20345B] underline decoration-[#F6C453] decoration-2 underline-offset-2 transition-colors hover:text-amber-800" href="{{ route('transaction.show', $row->transaction_id) }}">
                                {{ $row->reference }}
                            </a>
                            @if($row->original_id)
                                <a class="mt-0.5 block text-xs text-slate-500 underline underline-offset-2 transition-colors hover:text-[#20345B]" href="{{ route('transaction.show', $row->original_id) }}">
                                    Lihat transaksi asal
                                </a>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <span class="block font-semibold text-slate-900">{{ $row->name }}</span>
                            <small translate="no" class="block text-xs text-slate-500">{{ $row->code }}</small>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <span class="block font-medium text-slate-900">{{ __('movements.'.$row->type) }}</span>
                            <span class="mt-1 inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/15">
                                {{ $row->status }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-bold tabular-nums {{ $cmp > 0 ? 'text-emerald-700' : ($cmp < 0 ? 'text-amber-800' : 'text-slate-900') }}">
                            {{ $deltaText }}&nbsp;<span class="font-normal text-slate-500">{{ $row->symbol }}</span>
                        </td>
                        <td class="min-w-[14rem] px-6 py-4">
                            <span class="block text-slate-900 break-words">{{ $row->reason }}</span>
                            <small class="mt-0.5 block text-xs text-slate-500 tabular-nums">{{ $row->recorder }} · {{ $row->recorded_at }}</small>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">
                            Belum ada transaksi terkonfirmasi.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="mt-5">{{ $rows->links() }}</div>
@endsection
