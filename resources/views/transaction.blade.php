@extends('layout')
@section('title', $title)
@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-1.5 text-sm text-slate-500">
            {{ $isDailyProduction ? 'Catat hasil produksi roti/pia dalam satuan bal dan (opsional) langsung kirim ke area pengiriman.' : 'Isi sesuai kejadian fisik, periksa perubahan saldonya, lalu simpan.' }}
        </p>
    </div>
    <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3.5 py-1 text-xs font-semibold text-amber-900">Langkah 1 dari 2</span>
</div>

@php
    $eligibleItems = $items->filter(fn ($item) => ($item->is_active || $type === 'adjustment')
        && ($type !== 'receipt' || $item->type === 'RAW_MATERIAL')
        && ($type !== 'dispatch' || $item->type === 'BREAD'));
@endphp

@if($isDailyProduction && $recipes->isEmpty())
    <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-lg font-bold text-slate-900">Tambahkan resep dulu</h2>
        <p class="mt-2 max-w-xl text-sm text-slate-500">Pilih jenis roti/pia dan isi takaran bahannya di halaman Resep. Setelah itu, kembali ke sini untuk mencatat Produksi Harian.</p>
        <a href="{{ route('recipes') }}" class="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50">Buka Resep</a>
    </section>
@elseif(! $isDailyProduction && $eligibleItems->isEmpty())
    <section class="rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="text-lg font-bold text-slate-900">Belum ada barang yang bisa dipilih</h2>
        <p class="mt-2 max-w-xl text-sm text-slate-500">Daftarkan {{ $type === 'receipt' ? 'bahan baku' : 'barang' }} terlebih dahulu sebelum mencatat transaksi.</p>
        <a href="{{ route('masters') }}" class="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50">Buka Barang dan Satuan</a>
    </section>
@else
    @if($isDailyProduction)
        <form method="get" class="mb-6 flex flex-col gap-3 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
            <label for="recipe-picker" class="shrink-0 text-sm font-semibold text-slate-800">Resep produksi</label>
            <select
                name="recipe_id"
                id="recipe-picker"
                class="block w-full flex-1 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-medium text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30"
            >
                @foreach($recipes as $recipe)
                    <option value="{{ $recipe->id }}" @selected($selected === $recipe->id)>
                        {{ $recipe->name }} · v{{ $recipe->version }} · hasil acuan {{ $recipe->yield_qty }} buah
                    </option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50">
                Gunakan resep
            </button>
        </form>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-8">
            <form method="post" action="{{ route('transaction.preview') }}" class="divide-y divide-gray-100">
                @csrf
                <input type="hidden" name="type" value="{{ $isDailyProduction ? 'production' : $type }}">
                <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $key) }}">
                @if($isDailyProduction)
                    <input type="hidden" name="dispatch_idempotency_key" value="{{ old('dispatch_idempotency_key', $dispatchKey) }}">
                @endif

                @if($isDailyProduction)
                    <input type="hidden" name="recipe_id" value="{{ $selected }}">

                    <div class="space-y-5 p-6 sm:p-7">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Hasil produksi</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Kode batch dan jumlah roti/pia yang selesai dibuat hari ini.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-field name="occurred_at" label="Tanggal kejadian" type="date" :value="now()->toDateString()" :max="now()->toDateString()"/>
                            <x-field name="batch_reference" label="Kode produksi" maxlength="80" placeholder="Contoh: ROTI-001 / PIA-001"/>
                        </div>
                        <div>
                            <x-field name="output_bal" label="Jumlah (Bal)" type="number" unit="bal" min="1" step="1" placeholder="Masukkan jumlah bal"/>
                            <p class="mt-2 inline-flex rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-900">
                                1 Bal = {{ $buahPerBal }} Buah, dikonversi otomatis saat disimpan.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4 p-6 sm:p-7">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Pemakaian bahan baku</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Takaran bahan yang benar-benar terpakai pada batch ini.</p>
                        </div>

                        @error('materials')
                            <small class="block rounded-lg bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</small>
                        @enderror

                        <div class="space-y-3">
                            @forelse($items->whereIn('id', $materialIds) as $item)
                                <div class="rounded-xl border border-gray-100 bg-[#faf9f5] p-4">
                                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                        <label for="actual-{{ $item->id }}" class="text-sm font-semibold text-slate-800">
                                            {{ $item->name }} <span class="font-normal text-slate-500">({{ $item->symbol }})</span>
                                            <span class="text-amber-600" aria-hidden="true">*</span>
                                        </label>
                                        <span class="rounded-md bg-white px-2.5 py-0.5 text-xs font-medium text-slate-500 shadow-sm tabular-nums">
                                            Tersedia {{ $item->balance }} {{ $item->symbol }}
                                        </span>
                                    </div>
                                    <div class="flex items-stretch rounded-xl shadow-sm">
                                        <input
                                            id="actual-{{ $item->id }}"
                                            name="materials[{{ $item->id }}]"
                                            value="{{ old('materials.'.$item->id) }}"
                                            inputmode="decimal"
                                            required
                                            placeholder="0"
                                            class="block w-full min-w-0 rounded-l-xl border border-r-0 border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 tabular-nums placeholder:text-slate-400 transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30"
                                        >
                                        <span class="inline-flex items-center rounded-r-xl border border-slate-300 bg-slate-50 px-3.5 text-xs font-semibold text-slate-500 select-none">{{ $item->symbol }}</span>
                                    </div>
                                    @error('materials.'.$item->id)
                                        <small class="mt-1.5 block text-xs font-medium text-red-600">{{ $message }}</small>
                                    @enderror
                                </div>
                            @empty
                                <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">Belum ada resep yang dapat dipakai. Lengkapi Resep terlebih dahulu.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="p-6 sm:p-7">
                        <div class="space-y-3 rounded-xl border border-dashed border-amber-300 bg-amber-50/50 p-5">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-slate-900">Kirim langsung ke area</h3>
                                <span class="rounded-md bg-white px-2 py-0.5 text-xs font-semibold text-slate-500 shadow-sm">Opsional</span>
                            </div>
                            <x-field name="dispatch_area" label="Area pengiriman" :required="false" maxlength="450" placeholder="Kosongkan jika roti/pia belum dikirim (contoh: Pasar Baru / Pengepul A)"/>
                            <p class="text-xs leading-relaxed text-slate-500">Jika diisi, produksi disimpan lebih dulu, lalu pengiriman roti/pia sebesar jumlah bal di atas langsung dicatat.</p>
                        </div>
                    </div>
                @else
                    <div class="space-y-5 p-6 sm:p-7">
                        <x-field name="occurred_at" label="Tanggal kejadian" type="date" :value="now()->toDateString()" :max="now()->toDateString()"/>

                        <div class="space-y-1.5">
                            <label for="item_id" class="block text-sm font-semibold text-slate-800">
                                Barang dan satuan <span class="text-amber-600" aria-hidden="true">*</span>
                            </label>
                            <select
                                name="item_id"
                                id="item_id"
                                required
                                class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30"
                            >
                                <option value="">Pilih barang</option>
                                @foreach($eligibleItems as $item)
                                    <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>{{ $item->name }} · {{ $item->symbol }} · stok {{ $item->balance }}</option>
                                @endforeach
                            </select>
                            @error('item_id')
                                <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                            @enderror
                        </div>

                        <div>
                            <x-field name="quantity" :label="$type === 'adjustment' ? 'Perubahan jumlah (+ / −) dalam satuan barang' : 'Jumlah dalam satuan barang'" inputmode="decimal"/>
                            <p class="mt-1.5 text-xs text-slate-500">Roti/pia dalam buah harus bulat; bahan maksimal 3 desimal. Contoh: 9,5 kg.</p>
                        </div>

                        @if($type === 'adjustment')
                            <div class="space-y-1.5">
                                <label for="original_id" class="block text-sm font-semibold text-slate-800">Transaksi asal (pilih jika mengoreksi transaksi)</label>
                                <select
                                    id="original_id"
                                    name="original_id"
                                    class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30"
                                >
                                    <option value="">Selisih stok fisik · tanpa transaksi asal</option>
                                    @foreach($originals as $original)
                                        <option value="{{ $original->id }}" @selected(old('original_id', request('original_id')) == $original->id)>{{ $original->reference }} · {{ $original->occurred_at }}</option>
                                    @endforeach
                                </select>
                                @error('original_id')
                                    <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                                @enderror
                            </div>
                        @endif
                    </div>
                @endif

                <div class="space-y-5 bg-slate-50/60 p-6 sm:p-7">
                    <x-field name="reason" :label="$isDailyProduction ? 'Catatan produksi' : match($type){'receipt'=>'Sumber penerimaan','adjustment'=>'Alasan penyesuaian',default=>'Catatan transaksi'}" maxlength="500" placeholder="Tulis keterangan singkat"/>
                    <div class="flex items-center justify-end gap-3">
                        <a href="{{ route('stock') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition hover:bg-slate-50">Batal</a>
                        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-800 focus-visible:ring-offset-2">
                            Periksa perubahan saldo
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <aside class="space-y-4 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm lg:sticky lg:top-20 lg:col-span-4">
            <h2 class="text-base font-bold text-slate-900">Sebelum menyimpan</h2>
            <ol class="space-y-3 text-sm text-slate-600">
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-white">1</span>
                    <span>Cocokkan {{ $isDailyProduction ? 'resep, jumlah bal, dan tanggal produksi.' : 'barang, satuan, dan tanggal kejadian.' }}</span>
                </li>
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-white">2</span>
                    <span>Isi jumlah yang benar-benar terjadi di dapur atau gudang.</span>
                </li>
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-800 text-xs font-bold text-white">3</span>
                    <span>Tinjau saldo sebelum dan sesudah di langkah berikutnya.</span>
                </li>
            </ol>
            <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900">
                Formulir ini belum mengubah stok. Saldo diperiksa ulang saat konfirmasi.
            </div>
            @if($isDailyProduction)
                <p class="text-xs leading-relaxed text-slate-500">Area pengiriman yang diisi akan mencatat produksi lalu pengeluaran roti/pia secara berurutan.</p>
            @endif
            @if($type === 'adjustment')
                <p class="text-xs leading-relaxed text-slate-500">Koreksi tidak menghapus catatan asal. Pilih referensi asal untuk menautkan perubahan.</p>
            @endif
        </aside>
    </div>
@endif
@endsection
