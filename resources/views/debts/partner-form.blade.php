@extends('layout')
@section('title', $partner ? 'Ubah Data Rekan' : 'Tambah Pengepul / Rekan')
@section('content')
<div class="mb-6 flex flex-col gap-4 border-b border-stone-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">{{ $partner ? 'Ubah data rekan' : 'Tambah pengepul / rekan' }}</h1>
        <p class="mt-1.5 text-sm text-slate-600 text-pretty">{{ $partner ? 'Perbarui nama, nomor HP, atau catatan rekan.' : 'Daftarkan pengepul atau rekan sekali, lalu semua catatannya terkumpul di satu halaman.' }}</p>
    </div>
    <a href="{{ $partner ? route('debts.partners.show', $partner->id) : route('debts.index') }}" class="inline-flex w-fit items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
        Kembali
    </a>
</div>

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:col-span-8">
        <form method="post" action="{{ $partner ? route('debts.partners.update', $partner->id) : route('debts.partners.store') }}" class="divide-y divide-stone-100">
            @csrf
            @if($partner)
                @method('PUT')
            @endif

            <div class="space-y-5 p-6 sm:p-7">
                <x-field name="name" label="Nama pengepul / rekan" :value="$partner->name ?? ''" maxlength="255" autocomplete="off" placeholder="Contoh: Pa Eful…"/>
                <x-field name="phone" label="No. HP" type="tel" :value="$partner->phone ?? ''" :required="false" maxlength="30" inputmode="tel" autocomplete="off" placeholder="Contoh: 0812 3456 7890…"/>

                <div class="space-y-1.5">
                    <label for="notes" class="block text-sm font-semibold text-slate-800">Catatan / keterangan</label>
                    <textarea id="notes" name="notes" rows="4" maxlength="1000" placeholder="Contoh: ambil roti tiap Senin dan Kamis, bayar akhir bulan…" class="block w-full rounded-md border {{ $errors->has('notes') ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} px-3.5 py-2.5 text-base text-slate-900 shadow-sm placeholder:text-slate-400 transition-colors focus:border-[#20345B] focus:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">{{ old('notes', $partner->notes ?? '') }}</textarea>
                    @error('notes')
                        <small role="alert" class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:flex-wrap items-stretch sm:items-center justify-end gap-2.5 sm:gap-3 bg-stone-50/70 px-6 py-4 sm:px-7">
                <a href="{{ $partner ? route('debts.partners.show', $partner->id) : route('debts.index') }}" class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Batal</a>
                <button type="submit" class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                    {{ $partner ? 'Simpan perubahan' : 'Simpan rekan' }}
                </button>
            </div>
        </form>
    </section>

    <aside class="space-y-4 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm lg:sticky lg:top-20 lg:col-span-4">
        <h2 class="font-display text-lg font-bold text-[#20345B]">Tentang data rekan</h2>
        <p class="text-sm text-slate-600">Satu nama hanya bisa didaftarkan sekali, jadi "Pa Eful" dan "pa eful" dianggap orang yang sama.</p>
        <p class="text-sm text-slate-600">No. HP dan catatan boleh dikosongkan dan bisa diisi nanti.</p>
        <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900 ring-1 ring-inset ring-amber-500/20">Buku Keuangan hanya dapat dilihat dan dikelola akun Pemilik.</div>
    </aside>
</div>
@endsection
