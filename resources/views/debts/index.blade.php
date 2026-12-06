@extends('layout')
@section('title', 'Buku Keuangan')
@section('content')
<div class="mb-6 flex flex-col gap-4 border-b border-stone-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Buku Keuangan</h1>
        <p class="mt-1.5 text-sm text-slate-600 text-pretty">Piutang pengepul dan hutang usaha, khusus pemilik Mulia Sari.</p>
    </div>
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

<div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
    <div class="rounded-2xl border border-stone-200/80 border-t-4 border-t-[#F6C453] bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Piutang belum lunas</p>
        <p class="mt-2.5 text-2xl font-bold tracking-tight text-[#20345B] tabular-nums">Rp&nbsp;{{ number_format((float) $unpaidReceivable, 2, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-500">Tagihan roti/pia ke pengepul</p>
    </div>
    <div class="rounded-2xl border border-stone-200/80 border-t-4 border-t-[#20345B] bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Hutang belum lunas</p>
        <p class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">Rp&nbsp;{{ number_format((float) $unpaidPayable, 2, ',', '.') }}</p>
        <p class="mt-1 text-xs text-slate-500">Kewajiban pembayaran tertunda</p>
    </div>
    <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm">
        <p class="text-xs font-semibold text-slate-500">Total catatan</p>
        <p class="mt-2.5 text-2xl font-bold tracking-tight text-slate-900 tabular-nums">{{ $debts->total() }}</p>
        <p class="mt-1 text-xs text-slate-500">Jatuh tempo terdekat tampil lebih dulu</p>
    </div>
</div>

<section aria-labelledby="debts-list-heading" class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm">
    <div class="flex items-center justify-between gap-3 px-6 py-5">
        <h2 id="debts-list-heading" class="font-display text-lg font-bold text-[#20345B]">Daftar hutang &amp; piutang</h2>
        <span class="inline-flex items-center rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums">{{ $debts->total() }}&nbsp;catatan</span>
    </div>

    <div class="overflow-x-auto">
        <table aria-labelledby="debts-list-heading" class="min-w-full text-left text-sm">
            <thead class="border-y border-stone-200/80 bg-stone-50/90">
                <tr>
                    <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Pengepul / Rekan</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Jenis</th>
                    <th scope="col" class="px-4 py-3.5 text-right text-xs font-semibold text-slate-700">Nominal (Rp)</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Jatuh tempo</th>
                    <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Status</th>
                    <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-slate-700">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse($debts as $debt)
                    <tr class="transition-colors hover:bg-amber-50/40">
                        <td class="min-w-[10rem] px-6 py-4 font-semibold text-slate-900 break-words">{{ $debt->partner_name }}</td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @if($debt->type === 'piutang')
                                <span class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-[#20345B]">Piutang</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-stone-100 px-2.5 py-1 text-xs font-semibold text-slate-700">Hutang</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-4 py-4 text-right font-bold text-[#20345B] tabular-nums">{{ number_format((float) $debt->amount, 2, ',', '.') }}</td>
                        <td class="whitespace-nowrap px-4 py-4 text-slate-500 tabular-nums">{{ $debt->due_date }}</td>
                        <td class="whitespace-nowrap px-4 py-4">
                            @if($debt->status === 'lunas')
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/15">Lunas</span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-900 ring-1 ring-inset ring-amber-500/20">Belum lunas</span>
                            @endif
                        </td>
                        <td class="whitespace-nowrap px-6 py-4 text-right">
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('debts.edit', $debt->id) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Ubah</a>
                                <form method="post" action="{{ route('debts.destroy', $debt->id) }}" onsubmit="return confirm('Hapus catatan keuangan ini?')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 shadow-sm transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500/35">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-14 text-center">
                            <p class="font-display text-base font-bold text-[#20345B]">Belum ada catatan hutang atau piutang</p>
                            <p class="mt-1 text-xs text-slate-500">Catat tagihan pengepul atau kewajiban bayar agar jatuh temponya terpantau.</p>
                            <a href="{{ route('debts.create') }}" class="mt-4 inline-flex items-center rounded-xl bg-[#20345B] px-4 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">Buat catatan pertama</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<div class="mt-5">{{ $debts->links() }}</div>

<p class="mt-4 text-xs text-slate-500">Halaman ini hanya dapat diakses akun Pemilik. Catatan belum lunas tampil lebih dulu berdasarkan jatuh tempo terdekat.</p>
@endsection
