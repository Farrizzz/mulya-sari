@extends('layout')
@section('title', 'Riwayat')
@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Riwayat pergerakan</h1>
    <p class="mt-1.5 text-sm text-slate-500">Setiap baris menjelaskan satu perubahan barang yang telah dikonfirmasi.</p>
</div>

<section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-gray-100 bg-slate-50">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-500">Tanggal / referensi</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-500">Barang</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-500">Jenis / status</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-500">Perubahan</th>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-500">Alasan / pencatat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @forelse($rows as $row)
                    <tr class="transition hover:bg-amber-50/40">
                        <td class="whitespace-nowrap px-6 py-4">
                            <span class="block font-medium text-slate-900 tabular-nums">{{ $row->occurred_at }}</span>
                            <a class="mt-0.5 block font-mono text-xs font-semibold text-slate-800 underline decoration-amber-400 decoration-2 underline-offset-2 hover:text-amber-800" href="{{ route('transaction.show', $row->transaction_id) }}">
                                {{ $row->reference }}
                            </a>
                            @if($row->original_id)
                                <a class="mt-0.5 block text-xs text-slate-500 underline underline-offset-2 hover:text-amber-800" href="{{ route('transaction.show', $row->original_id) }}">
                                    Lihat transaksi asal
                                </a>
                            @endif
                        </td>
                        <td class="px-4 py-4">
                            <span class="block font-semibold text-slate-900">{{ $row->name }}</span>
                            <small class="block text-xs text-slate-500">{{ $row->code }}</small>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4">
                            <span class="block font-medium text-slate-900">{{ __('movements.'.$row->type) }}</span>
                            <span class="mt-1 inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                {{ $row->status }}
                            </span>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-bold text-slate-900 tabular-nums">
                            {{ $row->quantity_delta }} <span class="font-normal text-slate-500">{{ $row->symbol }}</span>
                        </td>
                        <td class="px-6 py-4">
                            <span class="block text-slate-900">{{ $row->reason }}</span>
                            <small class="mt-0.5 block text-xs text-slate-500">{{ $row->recorder }} · {{ $row->recorded_at }}</small>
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
