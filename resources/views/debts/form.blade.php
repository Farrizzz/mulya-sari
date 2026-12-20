@extends('layout')
@section('title', $debt ? 'Ubah Catatan Keuangan' : 'Tambah Catatan Keuangan')
@section('content')
@php($backUrl = $selectedPartner ? route('debts.partners.show', $selectedPartner) : route('debts.index'))
<div class="mb-6 flex flex-col gap-4 border-b border-stone-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">{{ $debt ? 'Ubah catatan keuangan' : 'Tambah catatan keuangan' }}</h1>
        <p class="mt-1.5 text-sm text-slate-600 text-pretty">{{ $debt ? 'Perbarui nominal, jatuh tempo, atau status pelunasan.' : 'Catat hutang atau piutang baru untuk pengepul atau rekan.' }}</p>
    </div>
    <a href="{{ $backUrl }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
        Kembali
    </a>
</div>

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:col-span-8">
        <form method="post" action="{{ $debt ? route('debts.update', $debt->id) : route('debts.store') }}" class="divide-y divide-stone-100">
            @csrf
            @if($debt)
                @method('PUT')
            @endif

            <div class="space-y-5 p-6 sm:p-7">
                @if($partners->isEmpty())
                    <div role="status" class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-500/20">
                        Belum ada pengepul/rekan terdaftar. <a href="{{ route('debts.partners.create') }}" class="font-semibold underline">Tambahkan pengepul dulu</a>, lalu kembali ke halaman ini.
                    </div>
                @endif
                <div class="space-y-1.5">
                    <label for="partner_id" class="block text-sm font-semibold text-slate-800">Pengepul / rekan <span class="text-amber-700" aria-hidden="true">*</span></label>
                    <select id="partner_id" name="partner_id" required class="block h-11 w-full cursor-pointer rounded-md border {{ $errors->has('partner_id') ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">
                        <option value="" disabled @selected(! old('partner_id', $selectedPartner))>Pilih pengepul / rekan…</option>
                        @foreach($partners as $option)
                            <option value="{{ $option->id }}" @selected((int) old('partner_id', $selectedPartner) === (int) $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                    @error('partner_id')
                        <small role="alert" class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror
                    <p class="text-xs text-slate-500">Rekan belum terdaftar? <a href="{{ route('debts.partners.create') }}" class="font-semibold text-[#20345B] hover:underline">Tambah pengepul / rekan baru</a></p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="type" class="block text-sm font-semibold text-slate-800">Jenis catatan <span class="text-amber-700" aria-hidden="true">*</span></label>
                        <select id="type" name="type" required class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">
                            <option value="piutang" @selected(old('type', $debt->type ?? 'piutang') === 'piutang')>Piutang (tagihan ke pengepul)</option>
                            <option value="hutang" @selected(old('type', $debt->type ?? 'piutang') === 'hutang')>Hutang (kewajiban bayar)</option>
                        </select>
                        @error('type')
                            <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="status" class="block text-sm font-semibold text-slate-800">Status pelunasan <span class="text-amber-700" aria-hidden="true">*</span></label>
                        <select id="status" name="status" required class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">
                            <option value="belum_lunas" @selected(old('status', $debt->status ?? 'belum_lunas') === 'belum_lunas')>Belum lunas</option>
                            <option value="lunas" @selected(old('status', $debt->status ?? 'belum_lunas') === 'lunas')>Lunas</option>
                        </select>
                        @error('status')
                            <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-field name="amount" label="Nominal" type="number" unit="Rp" :value="$debt->amount ?? ''" min="0.01" step="0.01" inputmode="decimal" autocomplete="off" placeholder="Contoh: 250000…"/>
                    <x-field name="due_date" label="Tanggal jatuh tempo" type="date" :value="$debt->due_date ?? now()->toDateString()"/>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:flex-wrap items-stretch sm:items-center justify-end gap-2.5 sm:gap-3 bg-stone-50/70 px-6 py-4 sm:px-7">
                <a href="{{ $backUrl }}" class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Batal</a>
                <button type="submit" class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                    {{ $debt ? 'Simpan perubahan' : 'Simpan catatan' }}
                </button>
            </div>
        </form>
    </section>

    <aside class="space-y-4 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm lg:sticky lg:top-20 lg:col-span-4">
        <h2 class="font-display text-lg font-bold text-[#20345B]">Panduan pencatatan</h2>
        <ol class="space-y-3 text-sm text-slate-600">
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-[#20345B] tabular-nums">1</span>
                <span>Pilih <strong class="font-semibold text-slate-900">Piutang</strong> untuk tagihan roti/pia yang belum dibayar pengepul, atau <strong class="font-semibold text-slate-900">Hutang</strong> untuk kewajiban bayar.</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-[#20345B] tabular-nums">2</span>
                <span>Isi nominal tanpa titik ribuan, misalnya <code class="rounded bg-stone-100 px-1.5 py-0.5 text-xs font-semibold text-slate-800 tabular-nums">250000</code>.</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-[#20345B] tabular-nums">3</span>
                <span>Ubah status ke <strong class="font-semibold text-slate-900">Lunas</strong> setelah pembayaran selesai.</span>
            </li>
        </ol>
        <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900 ring-1 ring-inset ring-amber-500/20">Buku Keuangan hanya dapat dilihat dan dikelola akun Pemilik.</div>
    </aside>
</div>
@endsection
