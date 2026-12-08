@extends('layout')
@section('title', $title)
@section('content')
<div class="mb-6 flex flex-col gap-3 border-b border-stone-200/80 pb-5 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">{{ $title }}</h1>
        <p class="mt-1.5 text-sm text-slate-600 text-pretty">
            {{ $isDailyProduction ? 'Catat hasil produksi roti/pia dalam satuan bal dan (opsional) langsung kirim ke area pengiriman.' : 'Isi sesuai kejadian fisik, periksa perubahan saldonya, lalu simpan.' }}
        </p>
    </div>
    <span class="inline-flex w-fit items-center rounded-full bg-amber-100 px-3.5 py-1 text-xs font-semibold text-[#20345B]">Langkah 1 dari 2</span>
</div>

@php
    $eligibleItems = $items->filter(fn ($item) => ($item->is_active || $type === 'adjustment')
        && ($type !== 'receipt' || $item->type === 'RAW_MATERIAL')
        && ($type !== 'dispatch' || $item->type === 'BREAD'));
@endphp

@if($isDailyProduction && $recipes->isEmpty())
    <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="font-display text-lg font-bold text-[#20345B]">Tambahkan resep dulu</h2>
        <p class="mt-2 max-w-xl text-sm text-slate-600 text-pretty">Pilih jenis roti/pia dan isi takaran bahannya di halaman Resep. Setelah itu, kembali ke sini untuk mencatat Produksi Harian.</p>
        <a href="{{ route('recipes') }}" class="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Buka Resep</a>
    </section>
@elseif(! $isDailyProduction && $eligibleItems->isEmpty())
    <section class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm sm:p-8">
        <h2 class="font-display text-lg font-bold text-[#20345B]">Belum ada barang yang bisa dipilih</h2>
        <p class="mt-2 max-w-xl text-sm text-slate-600 text-pretty">Daftarkan {{ $type === 'receipt' ? 'bahan baku' : 'barang' }} terlebih dahulu sebelum mencatat transaksi.</p>
        <a href="{{ route('masters') }}" class="mt-5 inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Buka Barang dan Satuan</a>
    </section>
@else
    @if($isDailyProduction)
        <form method="get" class="mb-6 flex flex-col gap-3 rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm sm:flex-row sm:items-center">
            <label for="recipe-picker" class="shrink-0 text-sm font-semibold text-slate-800">Resep produksi</label>
            <select
                name="recipe_id"
                id="recipe-picker"
                class="block w-full flex-1 cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 py-2.5 min-h-[44px] sm:min-h-0 text-base sm:text-sm font-medium text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45"
            >
                @foreach($recipes as $recipe)
                    <option value="{{ $recipe->id }}" @selected($selected === $recipe->id)>
                        {{ $recipe->name }} · v{{ $recipe->version }} · hasil acuan {{ number_format((int) $recipe->yield_qty, 0, ',', '.') }} buah
                    </option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex min-h-[44px] sm:min-h-0 w-full sm:w-auto shrink-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
                Gunakan resep
            </button>
        </form>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:col-span-8">
            <form method="post" action="{{ route('transaction.preview') }}" class="divide-y divide-stone-100">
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
                            <h2 class="font-display text-lg font-bold text-[#20345B]">Hasil produksi</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Kode batch dan jumlah roti/pia yang selesai dibuat hari ini.</p>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <x-field name="occurred_at" label="Tanggal kejadian" type="date" :value="now()->toDateString()" :max="now()->toDateString()"/>
                            <x-field name="batch_reference" label="Kode produksi" maxlength="80" autocomplete="off" spellcheck="false" placeholder="Contoh: ROTI-001 / PIA-001…"/>
                        </div>
                        <div>
                            <x-field name="output_bal" label="Jumlah (Bal)" type="number" unit="bal" min="1" step="1" autocomplete="off" placeholder="Masukkan jumlah bal…"/>
                            <p class="mt-2 inline-flex rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-900 ring-1 ring-inset ring-amber-500/20 tabular-nums">
                                1&nbsp;Bal = {{ $buahPerBal }}&nbsp;Buah, dikonversi otomatis saat disimpan.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4 p-6 sm:p-7">
                        <div>
                            <h3 class="font-display text-lg font-bold text-[#20345B]">Pemakaian bahan baku</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Takaran bahan yang benar-benar terpakai pada batch ini.</p>
                        </div>

                        @error('materials')
                            <small class="block rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</small>
                        @enderror

                        <div class="space-y-3">
                            @forelse($items->whereIn('id', $materialIds) as $item)
                                @php
                                    $matScale = $item->symbol === 'buah' ? 0 : ($item->scale ?? 3);
                                @endphp
                                <div class="rounded-xl border border-stone-200/80 bg-[#FAF8F4] p-4">
                                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                        <label for="actual-{{ $item->id }}" class="text-sm font-semibold text-slate-800">
                                            {{ $item->name }} <span class="font-normal text-slate-500">({{ $item->symbol }})</span>
                                            <span class="text-amber-700" aria-hidden="true">*</span>
                                        </label>
                                        <span class="rounded-md bg-white px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-stone-200/80 tabular-nums">
                                            Tersedia {{ number_format((float) $item->balance, $matScale, ',', '.') }}&nbsp;{{ $item->symbol }}
                                        </span>
                                    </div>
                                    <div class="flex items-center border border-gray-300 rounded-md overflow-hidden bg-white shadow-sm transition-colors focus-within:border-[#20345B] focus-within:ring-2 focus-within:ring-[#F6C453]/45">
                                        <input
                                            id="actual-{{ $item->id }}"
                                            name="materials[{{ $item->id }}]"
                                            value="{{ old('materials.'.$item->id) }}"
                                            inputmode="decimal"
                                            autocomplete="off"
                                            required
                                            placeholder="0…"
                                            class="flex-1 min-w-0 min-h-[42px] px-3.5 py-2 border-0 border-none rounded-none bg-transparent text-base sm:text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:ring-0 focus:outline-none focus-visible:outline-none"
                                        >
                                        <span class="self-stretch inline-flex items-center shrink-0 px-3 py-2 bg-gray-50 text-gray-500 text-sm border-l border-gray-300 select-none">{{ $item->symbol }}</span>
                                    </div>
                                    @error('materials.'.$item->id)
                                        <small class="mt-1.5 block text-xs font-medium text-red-700">{{ $message }}</small>
                                    @enderror
                                </div>
                            @empty
                                <div class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-inset ring-amber-500/20">Belum ada resep yang dapat dipakai. Lengkapi Resep terlebih dahulu.</div>
                            @endforelse
                        </div>
                    </div>

                    <div class="p-6 sm:p-7">
                        <div class="space-y-3 rounded-xl border border-dashed border-amber-300 bg-amber-50/40 p-5">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-bold text-[#20345B]">Kirim langsung ke area</h3>
                                <span class="rounded-md bg-white px-2 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-inset ring-stone-200/80">Opsional</span>
                            </div>
                            <x-field name="dispatch_area" label="Area pengiriman" :required="false" maxlength="450" autocomplete="off" placeholder="Contoh: Pasar Baru / Pengepul A…"/>
                            <p class="text-xs leading-relaxed text-slate-500">Jika diisi, produksi disimpan lebih dulu, lalu pengiriman roti/pia sebesar jumlah bal di atas langsung dicatat.</p>
                        </div>
                    </div>
                @else
                    <div class="space-y-5 p-6 sm:p-7">
                        <x-field name="occurred_at" label="Tanggal kejadian" type="date" :value="now()->toDateString()" :max="now()->toDateString()"/>

                        <div class="space-y-1.5">
                            <label for="item_id" class="block text-sm font-semibold text-slate-800">
                                Barang dan satuan <span class="text-amber-700" aria-hidden="true">*</span>
                            </label>
                            <select
                                name="item_id"
                                id="item_id"
                                required
                                class="block w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 py-2.5 min-h-[44px] sm:min-h-0 text-base sm:text-sm text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45"
                            >
                                <option value="">Pilih barang</option>
                                @foreach($eligibleItems as $item)
                                    @php
                                        $optScale = $item->symbol === 'buah' ? 0 : ($item->scale ?? 3);
                                    @endphp
                                    <option value="{{ $item->id }}" @selected(old('item_id') == $item->id)>
                                        {{ $item->name }} · {{ $item->symbol }} · stok {{ number_format((float) $item->balance, $optScale, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('item_id')
                                <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                            @enderror
                        </div>

                        <div>
                            <x-field name="quantity" :label="$type === 'adjustment' ? 'Perubahan jumlah (+ / −) dalam satuan barang' : 'Jumlah dalam satuan barang'" inputmode="decimal" autocomplete="off" placeholder="Contoh: 9,5…"/>
                            <p class="mt-1.5 text-xs text-slate-500">Roti/pia dalam buah harus bulat; bahan maksimal 3 desimal. Contoh: 9,5&nbsp;kg.</p>
                        </div>

                        @if($type === 'adjustment')
                            <div class="space-y-1.5">
                                <label for="original_id" class="block text-sm font-semibold text-slate-800">Transaksi asal (pilih jika mengoreksi transaksi)</label>
                                <select
                                    id="original_id"
                                    name="original_id"
                                    class="block w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 py-2.5 min-h-[44px] sm:min-h-0 text-base sm:text-sm text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45"
                                >
                                    <option value="">Selisih stok fisik · tanpa transaksi asal</option>
                                    @foreach($originals as $original)
                                        <option value="{{ $original->id }}" @selected(old('original_id', request('original_id')) == $original->id)>{{ $original->reference }} · {{ $original->occurred_at }}</option>
                                    @endforeach
                                </select>
                                @error('original_id')
                                    <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                                @enderror
                            </div>
                        @endif
                    </div>
                @endif

                <div class="space-y-5 bg-stone-50/70 p-6 sm:p-7">
                    <x-field name="reason" :label="$isDailyProduction ? 'Catatan produksi' : match($type){'receipt'=>'Sumber penerimaan','adjustment'=>'Alasan penyesuaian',default=>'Catatan transaksi'}" maxlength="500" autocomplete="off" placeholder="Tulis keterangan singkat…"/>
                    <div class="flex flex-col-reverse sm:flex-row sm:flex-wrap items-stretch sm:items-center justify-end gap-2.5 sm:gap-3">
                        <a href="{{ route('stock') }}" class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Batal</a>
                        <button type="submit" class="inline-flex min-h-[44px] sm:min-h-0 items-center justify-center rounded-xl bg-[#20345B] px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                            Periksa perubahan saldo
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <aside class="space-y-4 rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm lg:sticky lg:top-20 lg:col-span-4">
            <h2 class="font-display text-lg font-bold text-[#20345B]">Sebelum menyimpan</h2>
            <ol class="space-y-3 text-sm text-slate-600">
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-[#20345B] tabular-nums">1</span>
                    <span>Cocokkan {{ $isDailyProduction ? 'resep, jumlah bal, dan tanggal produksi.' : 'barang, satuan, dan tanggal kejadian.' }}</span>
                </li>
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-[#20345B] tabular-nums">2</span>
                    <span>Isi jumlah yang benar-benar terjadi di dapur atau gudang.</span>
                </li>
                <li class="flex gap-3">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-amber-100 text-xs font-bold text-[#20345B] tabular-nums">3</span>
                    <span>Tinjau saldo sebelum dan sesudah di langkah berikutnya.</span>
                </li>
            </ol>
            <div class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-900 ring-1 ring-inset ring-amber-500/20">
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
