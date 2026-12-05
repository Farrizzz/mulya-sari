@extends('layout')
@section('title', $debt ? 'Ubah Catatan Keuangan' : 'Tambah Catatan Keuangan')
@section('content')
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $debt ? 'Ubah catatan keuangan' : 'Tambah catatan keuangan' }}</h1>
        <p class="mt-1.5 text-sm text-slate-500">{{ $debt ? 'Perbarui nominal, jatuh tempo, atau status pelunasan.' : 'Catat hutang atau piutang baru bersama pengepul atau rekanan.' }}</p>
    </div>
    <a href="{{ route('debts.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
        Kembali ke Buku Keuangan
    </a>
</div>

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-8">
        <form method="post" action="{{ $debt ? route('debts.update', $debt->id) : route('debts.store') }}" class="divide-y divide-gray-100">
            @csrf
            @if($debt)
                @method('PUT')
            @endif

            <div class="space-y-5 p-6 sm:p-7">
                <x-field name="partner_name" label="Nama pengepul / rekan" :value="$debt->partner_name ?? ''" maxlength="255" placeholder="Contoh: Pengepul Pak Budi"/>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="type" class="block text-sm font-semibold text-slate-800">Jenis catatan <span class="text-amber-600" aria-hidden="true">*</span></label>
                        <select id="type" name="type" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30">
                            <option value="piutang" @selected(old('type', $debt->type ?? 'piutang') === 'piutang')>Piutang (tagihan ke pengepul)</option>
                            <option value="hutang" @selected(old('type', $debt->type ?? 'piutang') === 'hutang')>Hutang (kewajiban bayar)</option>
                        </select>
                        @error('type')
                            <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                        @enderror
                    </div>

                    <div class="space-y-1.5">
                        <label for="status" class="block text-sm font-semibold text-slate-800">Status pelunasan <span class="text-amber-600" aria-hidden="true">*</span></label>
                        <select id="status" name="status" required class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30">
                            <option value="belum_lunas" @selected(old('status', $debt->status ?? 'belum_lunas') === 'belum_lunas')>Belum lunas</option>
                            <option value="lunas" @selected(old('status', $debt->status ?? 'belum_lunas') === 'lunas')>Lunas</option>
                        </select>
                        @error('status')
                            <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                        @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-field name="amount" label="Nominal" type="number" unit="Rp" :value="$debt->amount ?? ''" min="0.01" step="0.01" inputmode="decimal" placeholder="Contoh: 250000"/>
                    <x-field name="due_date" label="Tanggal jatuh tempo" type="date" :value="$debt->due_date ?? now()->toDateString()"/>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 bg-slate-50/60 px-6 py-4 sm:px-7">
                <a href="{{ route('debts.index') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">Batal</a>
                <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-800 focus-visible:ring-offset-2">
                    {{ $debt ? 'Simpan perubahan' : 'Simpan catatan' }}
                </button>
            </div>
        </form>
    </section>

    <aside class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm lg:sticky lg:top-20 lg:col-span-4">
        <h2 class="text-base font-bold text-slate-900">Panduan pencatatan</h2>
        <ol class="space-y-3 text-sm text-slate-600">
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-white">1</span>
                <span>Pilih <strong class="font-semibold text-slate-900">Piutang</strong> untuk tagihan roti/pia yang belum dibayar pengepul, atau <strong class="font-semibold text-slate-900">Hutang</strong> untuk kewajiban bayar.</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-white">2</span>
                <span>Isi nominal tanpa titik ribuan, misalnya <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs font-semibold text-slate-800">250000</code>.</span>
            </li>
            <li class="flex gap-3">
                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-white">3</span>
                <span>Ubah status ke <strong class="font-semibold text-slate-900">Lunas</strong> setelah pembayaran selesai.</span>
            </li>
        </ol>
        <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">Buku Keuangan hanya dapat dilihat dan dikelola akun Pemilik.</div>
    </aside>
</div>
@endsection
