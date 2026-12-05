@extends('layout')
@section('title', 'Stok')
@section('content')
<div class="mb-6 flex items-center justify-between gap-6 rounded-2xl bg-[#F6C453] px-6 py-7 shadow-sm sm:px-10 sm:py-9">
    <div class="min-w-0">
        <h1 class="text-3xl font-extrabold tracking-tight text-[#20345b] sm:text-5xl">Stok barang</h1>
        <p class="mt-2 text-sm font-medium text-[#20345b]/90 sm:text-base">
            Persediaan bahan baku serta roti dan pia yang siap dikirim.
        </p>
    </div>
    <span class="cover-stamp shrink-0" aria-hidden="true"><span class="bread-mark"><i></i></span></span>
</div>

@if(\App\Services\Access::allows(auth()->user(), 'master'))
    @if($items->isEmpty())
        <section class="mb-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
            <h2 class="text-lg font-bold text-slate-900">Mulai dari barang yang ada</h2>
            <p class="mt-1.5 max-w-2xl text-sm text-slate-500">
                Daftarkan bahan dan jenis roti/pia, lalu catat jumlah yang tersedia lewat Stok awal.
            </p>
            <a
                href="{{ route('masters') }}"
                class="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400"
            >
                Tambah barang pertama
            </a>
        </section>
    @else
        <nav class="mb-6 flex flex-wrap items-center gap-2.5" aria-label="Catat kegiatan harian">
            @foreach(['receipt', 'production', 'dispatch'] as $activity)
                <a
                    href="{{ route('transaction.form', $activity) }}"
                    class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50"
                >
                    {{ $activity === 'production' ? 'Produksi Harian' : \App\Services\StockService::LABELS[$activity] }}
                </a>
            @endforeach
        </nav>
    @endif
@endif

<div class="space-y-6">
    @foreach(['RAW_MATERIAL' => 'Bahan baku', 'BREAD' => 'Roti & Pia jadi'] as $kind => $label)
        @php($stockItems = $items->where('type', $kind))
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm" aria-labelledby="stock-{{ $kind }}">
            <div class="flex items-center justify-between gap-3 px-6 py-5">
                <h2 id="stock-{{ $kind }}" class="text-xl font-bold text-slate-900">{{ $label }}</h2>
                <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums">
                    {{ $stockItems->count() }} barang
                </span>
            </div>
            <div class="overflow-x-auto">
                <table aria-labelledby="stock-{{ $kind }}" class="min-w-full text-left text-sm">
                    <thead class="border-y border-gray-100 bg-slate-50">
                        <tr>
                            <th scope="col" class="w-2/5 px-6 py-3.5 text-xs font-semibold text-slate-700">Barang</th>
                            <th scope="col" class="w-1/5 px-4 py-3.5 text-xs font-semibold text-slate-700">Status</th>
                            <th scope="col" class="w-1/4 px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Stok tersedia</th>
                            <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Satuan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse($stockItems as $item)
                            <tr class="transition hover:bg-amber-50/40">
                                <td class="px-6 py-4">
                                    <strong class="block font-semibold text-slate-900">{{ $item->name }}</strong>
                                    <small class="block text-xs text-slate-500">{{ $item->code }}</small>
                                </td>
                                <td class="whitespace-nowrap px-4 py-4">
                                    @if($item->is_active)
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">Nonaktif</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-base font-bold text-slate-900 tabular-nums">
                                    {{ number_format($item->balance, $item->scale, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-slate-500">{{ $item->symbol }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada {{ strtolower($label) }}.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>

<div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-gray-100 bg-white px-6 py-4 text-sm shadow-sm">
    <span class="text-slate-700">Apakah bahan cukup untuk produksi berikutnya?</span>
    <a href="{{ route('forecast') }}" class="font-semibold text-slate-900 underline decoration-amber-400 decoration-2 underline-offset-4 hover:text-amber-800">Cek prediksi stok</a>
</div>

@if($items->isNotEmpty() && \App\Services\Access::allows(auth()->user(), 'master'))
    <p class="mt-4 text-xs text-slate-500">
        Untuk menyiapkan persediaan,
        <a href="{{ route('masters') }}" class="font-medium text-slate-700 underline underline-offset-2 hover:text-amber-800">daftarkan barang</a>,
        <a href="{{ route('transaction.form', 'opening') }}" class="font-medium text-slate-700 underline underline-offset-2 hover:text-amber-800">isi stok awal</a>,
        lalu <a href="{{ route('recipes') }}" class="font-medium text-slate-700 underline underline-offset-2 hover:text-amber-800">buat resep</a>.
    </p>
@endif

<p class="mt-2 text-xs text-slate-500">Saldo mengikuti waktu konfirmasi. Barang nonaktif tetap ditampilkan agar riwayatnya dapat diperiksa.</p>
@endsection
