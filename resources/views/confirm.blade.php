@extends('layout')
@section('title', 'Periksa transaksi')
@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Periksa perubahan saldo</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            {{ \App\Services\StockService::LABELS[$data['type']] }} · {{ $data['occurred_at'] }} · {{ $data['reason'] }}
        </p>
    </div>
    <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3.5 py-1 text-xs font-semibold text-amber-900">Langkah 2 dari 2</span>
</div>

<section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm">
            <thead class="border-b border-gray-100 bg-slate-50">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-500">Barang</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-500">Sebelum</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-500">Perubahan</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-500">Sesudah</th>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-500">Satuan</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                @foreach($preview['lines'] as $line)
                    <tr class="transition hover:bg-amber-50/40">
                        <td class="px-6 py-4 font-semibold text-slate-900">{{ $line['item']->name }}</td>
                        <td class="px-4 py-4 text-right text-slate-500 tabular-nums">{{ $line['before'] }}</td>
                        <td class="px-4 py-4 text-right font-semibold text-amber-800 tabular-nums">{{ $line['delta'] }}</td>
                        <td class="px-4 py-4 text-right text-base font-bold text-slate-900 tabular-nums">{{ $line['after'] }}</td>
                        <td class="px-6 py-4 text-slate-500">{{ $line['item']->symbol }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="space-y-5 border-t border-gray-100 bg-slate-50/60 p-6 sm:p-7">
        <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
            Saldo dapat berubah jika petugas lain bertransaksi. Sistem memeriksa ketersediaan lagi saat Anda mengonfirmasi.
        </div>

        <form method="post" action="{{ route('transaction.post') }}" class="flex flex-wrap items-center justify-end gap-3">
            @csrf
            <input type="hidden" name="confirmation" value="{{ $token }}">
            <a
                href="{{ route('transaction.form', $data['type']) }}"
                class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50"
            >
                Batal · kembali ke formulir
            </a>
            <button
                type="submit"
                class="inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-800 focus-visible:ring-offset-2"
            >
                Konfirmasi {{ \App\Services\StockService::LABELS[$data['type']] }}
            </button>
        </form>
    </div>
</section>
@endsection
