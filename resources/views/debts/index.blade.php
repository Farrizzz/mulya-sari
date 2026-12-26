@extends('layout')
@section('title', 'Buku Keuangan')
@section('content')
<div class="mb-6 flex flex-col gap-4 border-b border-stone-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Buku Keuangan</h1>
        <p class="mt-1.5 text-sm text-slate-600 text-pretty">Ringkasan piutang dan hutang per pengepul/rekan. Pilih nama untuk melihat riwayatnya.</p>
    </div>
    <div class="flex flex-col gap-2.5 sm:flex-row">
        <a
            href="{{ route('debts.partners.create') }}"
            class="inline-flex min-h-[44px] sm:min-h-0 w-full sm:w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35"
        >
            Tambah pengepul
        </a>
        <a
            href="{{ route('debts.create') }}"
            class="inline-flex min-h-[44px] sm:min-h-0 w-full sm:w-fit items-center justify-center gap-2 rounded-xl bg-[#20345B] px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2"
        >
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path d="M10.75 4.75a.75.75 0 00-1.5 0v4.5h-4.5a.75.75 0 000 1.5h4.5v4.5a.75.75 0 001.5 0v-4.5h4.5a.75.75 0 000-1.5h-4.5v-4.5z"/>
            </svg>
            <span>Tambah catatan</span>
        </a>
    </div>
</div>

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-stone-200/80 border-t-4 border-t-[#F6C453] bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Total piutang belum lunas</p>
        <p class="mt-2.5 text-2xl font-bold tracking-tight text-[#20345B] tabular-nums">Rp&nbsp;{{ number_format((float) $unpaidReceivable, 2, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-500">Tagihan roti/pia dari semua pengepul</p>
    </div>
    <div class="rounded-2xl border border-stone-200/80 border-t-4 border-t-[#20345B] bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Total hutang belum lunas</p>
        <p class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">Rp&nbsp;{{ number_format((float) $unpaidPayable, 2, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-500">Kewajiban bayar ke rekan</p>
    </div>
    <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Pengepul / rekan</p>
        <p class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $partners->count() }}</p>
        <p class="mt-1 text-xs {{ $overdueCount > 0 ? 'font-semibold text-red-600' : 'text-slate-500' }}">
            {{ $overdueCount > 0 ? $overdueCount.' rekan punya tagihan lewat jatuh tempo' : 'Tidak ada tagihan yang lewat jatuh tempo' }}
        </p>
    </div>
</div>

<section aria-labelledby="partners-heading" class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm">
    <div class="flex items-center justify-between gap-3 px-6 py-5">
        <h2 id="partners-heading" class="font-display text-lg font-bold text-[#20345B]">Daftar pengepul &amp; rekan</h2>
        <span class="inline-flex items-center rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums">{{ $partners->count() }}&nbsp;rekan</span>
    </div>

    <div class="overflow-x-auto">
        <table aria-labelledby="partners-heading" class="min-w-full text-left text-sm">
            <thead class="border-y border-stone-200/80 bg-stone-50/90">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Pengepul / Rekan</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Sisa piutang (Rp)</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Sisa hutang (Rp)</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Jatuh tempo terdekat</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Status</th>
                    <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-slate-700">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($partners as $partner)
                    <tr class="transition-colors hover:bg-amber-50/40">
                        <td class="min-w-[10rem] px-6 py-4">
                            <a href="{{ route('debts.partners.show', $partner->id) }}" class="font-semibold text-slate-900 break-words hover:text-[#20345B] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35 rounded">{{ $partner->name }}</a>
                            <p class="mt-0.5 text-xs text-slate-500 tabular-nums">{{ $partner->entries }}&nbsp;catatan{{ $partner->phone ? ' · '.$partner->phone : '' }}</p>
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-bold text-[#20345B] tabular-nums">{{ number_format((float) $partner->receivable, 2, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-slate-700 tabular-nums">{{ number_format((float) $partner->payable, 2, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-4 tabular-nums {{ $partner->overdue ? 'font-semibold text-red-600' : 'text-slate-500' }}">{{ $partner->next_due ?? '—' }}</td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @if($partner->overdue)
                                <span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-700 ring-1 ring-inset ring-red-600/15">Lewat jatuh tempo</span>
                            @elseif($partner->open_entries > 0)
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-500/20">{{ $partner->open_entries }}&nbsp;belum lunas</span>
                            @elseif($partner->entries > 0)
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/15">Lunas semua</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-slate-700">Belum ada catatan</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <a href="{{ route('debts.partners.show', $partner->id) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Lihat riwayat</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-14 text-center">
                            <p class="font-display text-base font-bold text-[#20345B]">Belum ada pengepul atau rekan</p>
                            <p class="mt-1 text-xs text-slate-500">Daftarkan pengepul dulu, lalu catat tagihan roti/pia atau hutang untuk rekan tersebut.</p>
                            <a href="{{ route('debts.partners.create') }}" class="mt-4 inline-flex items-center rounded-xl bg-[#20345B] px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">Tambah pengepul pertama</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<p class="mt-4 text-xs text-slate-500">Halaman ini hanya dapat diakses akun Pemilik Usaha. Rekan yang masih punya tagihan tampil lebih dulu berdasarkan jatuh tempo terdekat.</p>
@endsection
