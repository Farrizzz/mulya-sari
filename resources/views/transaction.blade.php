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
                onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()"
                class="block h-11 w-full flex-1 cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base font-medium text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm"
            >
                @foreach($recipes as $recipe)
                    <option value="{{ $recipe->id }}" @selected($selected === $recipe->id)>
                        {{ $recipe->name }} · v{{ $recipe->version }} · hasil acuan {{ number_format((int) $recipe->yield_qty, 0, ',', '.') }} buah
                    </option>
                @endforeach
            </select>
            <button type="submit" class="inline-flex h-11 w-full sm:w-auto shrink-0 whitespace-nowrap items-center justify-center rounded-md border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
                Gunakan resep
            </button>
        </form>
    @endif

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
        <section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:col-span-8">
            <form
                method="post"
                action="{{ route('transaction.preview') }}"
                @if($isDailyProduction)
                    id="daily-production-form"
                    data-yield-qty="{{ (int) ($selectedRecipe->yield_qty ?? 0) }}"
                    data-buah-per-bal="{{ $buahPerBal }}"
                @endif
                class="divide-y divide-stone-100"
            >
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
                            <p id="bal-conversion-hint" class="mt-2 inline-flex rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-medium text-amber-900 ring-1 ring-inset ring-amber-500/20 tabular-nums">
                                1&nbsp;Bal = {{ $buahPerBal }}&nbsp;Buah, pemakaian bahan baku di bawah terisi otomatis sesuai resep.
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4 p-6 sm:p-7">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h3 class="font-display text-lg font-bold text-[#20345B]">Pemakaian bahan baku</h3>
                                <p class="mt-0.5 text-xs text-slate-500">Terisi otomatis dari jumlah bal dan tetap dapat disesuaikan bila pemakaian fisik di dapur berbeda.</p>
                            </div>
                            @if(! empty($materialIds))
                                <button
                                    type="button"
                                    id="reset-recipe-materials"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200 bg-stone-50 px-3 py-1.5 text-xs font-semibold text-[#20345B] shadow-sm transition-colors hover:border-stone-300 hover:bg-amber-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35"
                                >
                                    <svg class="h-3.5 w-3.5 text-amber-700" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.5 10a6.5 6.5 0 111.9 4.6M3.5 14.5V10h4.5"/>
                                    </svg>
                                    <span>Isi ulang sesuai resep</span>
                                </button>
                            @endif
                        </div>

                        @error('materials')
                            <small class="block rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700">{{ $message }}</small>
                        @enderror

                        <div class="space-y-3">
                            @forelse($items->whereIn('id', $materialIds) as $item)
                                @php
                                    $matScale = $item->symbol === 'buah' ? 0 : ($item->scale ?? 3);
                                    $matMeta = $recipeMaterials[$item->id] ?? null;
                                    $rawScale = ($matMeta['raw_unit'] ?? '') === 'buah' ? 0 : 3;
                                    $rawClean = $matMeta ? \App\Services\StockValuation::formatCleanQuantity($matMeta['raw_quantity'], $rawScale) : null;
                                    $baseClean = $matMeta ? \App\Services\StockValuation::formatCleanQuantity($matMeta['base_quantity'], $matScale) : null;
                                    $unitDiffers = $matMeta && mb_strtolower($matMeta['raw_unit']) !== mb_strtolower($item->symbol);
                                    $oldMatVal = old('materials.'.$item->id);
                                    $hasOldMatVal = $oldMatVal !== null && trim((string) $oldMatVal) !== '';
                                @endphp
                                <div class="rounded-xl border border-stone-200/80 bg-[#FAF8F4] p-4 transition-colors" data-material-card="{{ $item->id }}">
                                    <div class="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                                        <label for="actual-{{ $item->id }}" class="text-sm font-semibold text-slate-800">
                                            {{ $item->name }} <span class="font-normal text-slate-500">({{ $item->symbol }})</span>
                                            <span class="text-amber-700" aria-hidden="true">*</span>
                                        </label>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span
                                                data-manual-badge="{{ $item->id }}"
                                                class="{{ $hasOldMatVal ? '' : 'hidden' }} rounded-md bg-amber-100 px-2 py-0.5 text-xs font-semibold text-[#20345B]"
                                            >
                                                Disesuaikan
                                            </span>
                                            <span class="rounded-md bg-white px-2.5 py-0.5 text-xs font-medium text-slate-600 ring-1 ring-inset ring-stone-200/80 tabular-nums">
                                                Tersedia {{ number_format((float) $item->balance, $matScale, ',', '.') }}&nbsp;{{ $item->symbol }}
                                            </span>
                                        </div>
                                    </div>
                                    @if($matMeta && $selectedRecipe)
                                        <p class="mb-2 text-xs text-slate-500 tabular-nums">
                                            Acuan resep: <span class="font-medium text-slate-700">{{ $rawClean }} {{ $matMeta['raw_unit'] }}</span>@if($unitDiffers) <span>(setara {{ $baseClean }} {{ $item->symbol }})</span>@endif
                                            per {{ number_format((int) $selectedRecipe->yield_qty, 0, ',', '.') }} buah
                                        </p>
                                    @endif
                                    <div class="flex h-11 items-center border border-gray-300 rounded-md overflow-hidden bg-white shadow-sm transition-colors focus-within:border-[#20345B] focus-within:ring-2 focus-within:ring-[#F6C453]/45">
                                        <input
                                            id="actual-{{ $item->id }}"
                                            name="materials[{{ $item->id }}]"
                                            value="{{ $oldMatVal }}"
                                            data-material-input="{{ $item->id }}"
                                            data-base-qty="{{ $matMeta['base_quantity'] ?? '0.000' }}"
                                            data-base-qty-exact="{{ $matMeta['base_quantity_exact'] ?? '0.000000' }}"
                                            data-scale="{{ $matScale }}"
                                            data-available="{{ (string) $item->balance }}"
                                            data-unit="{{ $item->symbol }}"
                                            data-manual="{{ $hasOldMatVal ? 'true' : 'false' }}"
                                            inputmode="decimal"
                                            autocomplete="off"
                                            required
                                            placeholder="0…"
                                            class="h-full flex-1 min-w-0 px-3.5 border-0 border-none rounded-none bg-transparent text-base sm:text-sm text-slate-900 tabular-nums placeholder:text-slate-400 focus:ring-0 focus:outline-none focus-visible:outline-none"
                                        >
                                        <span class="inline-flex h-full items-center shrink-0 px-3.5 bg-stone-50 text-slate-600 text-sm font-medium border-l border-gray-300 select-none">{{ $item->symbol }}</span>
                                    </div>
                                    <small data-shortage-hint="{{ $item->id }}" class="mt-1.5 hidden block text-xs font-medium text-amber-800 tabular-nums"></small>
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
                                class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base sm:text-sm text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45"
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
                                    class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base sm:text-sm text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45"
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

    @if($isDailyProduction)
        <script>
            (() => {
                const form = document.getElementById('daily-production-form');
                const balInput = document.getElementById('output_bal');
                const hintEl = document.getElementById('bal-conversion-hint');
                const resetBtn = document.getElementById('reset-recipe-materials');
                if (!form || !balInput) return;

                const yieldQty = Number(form.dataset.yieldQty || 0);
                const buahPerBal = Number(form.dataset.buahPerBal || 20);
                const materialInputs = Array.from(form.querySelectorAll('[data-material-input]'));
                const idFormatter = new Intl.NumberFormat('id-ID');

                const formatForInput = (value, scale) => {
                    const factor = Math.pow(10, scale);
                    const minPositive = scale === 0 ? 1 : 1 / factor;
                    let rounded = Math.round((value + Number.EPSILON) * factor) / factor;
                    if (rounded < minPositive) {
                        rounded = minPositive;
                    }
                    if (scale === 0) {
                        return String(Math.round(rounded));
                    }
                    const fixed = rounded.toFixed(scale);
                    const [intPart, fracPart = ''] = fixed.split('.');
                    const trimmedFrac = fracPart.replace(/0+$/, '');
                    return trimmedFrac ? `${intPart},${trimmedFrac}` : intPart;
                };

                const parseLocalizedNumber = (raw) => {
                    if (!raw) return NaN;
                    const normalized = String(raw).trim().replace(',', '.');
                    return Number(normalized);
                };

                const updateShortageState = (input) => {
                    const itemId = input.dataset.materialInput;
                    const hint = form.querySelector(`[data-shortage-hint="${itemId}"]`);
                    const card = form.querySelector(`[data-material-card="${itemId}"]`);
                    if (!hint) return;

                    const current = parseLocalizedNumber(input.value);
                    const available = Number(input.dataset.available || 0);
                    const scale = Number(input.dataset.scale || 3);
                    const unit = input.dataset.unit || '';

                    if (!Number.isNaN(current) && current > available + 1e-9) {
                        const diff = formatForInput(current - available, scale);
                        hint.textContent = `Melebihi stok gudang sekitar ${diff} ${unit}.`;
                        hint.classList.remove('hidden');
                        card?.classList.add('border-amber-300', 'bg-amber-50/40');
                        card?.classList.remove('border-stone-200/80', 'bg-[#FAF8F4]');
                    } else {
                        hint.textContent = '';
                        hint.classList.add('hidden');
                        card?.classList.remove('border-amber-300', 'bg-amber-50/40');
                        card?.classList.add('border-stone-200/80', 'bg-[#FAF8F4]');
                    }
                };

                const setManualState = (input, isManual) => {
                    input.dataset.manual = isManual ? 'true' : 'false';
                    const badge = form.querySelector(`[data-manual-badge="${input.dataset.materialInput}"]`);
                    badge?.classList.toggle('hidden', !isManual);
                };

                const recalculateMaterials = (forceAll = false) => {
                    const rawBal = String(balInput.value || '').trim();
                    const bal = Number(rawBal);
                    const validBal = rawBal !== '' && Number.isInteger(bal) && bal >= 1;

                    if (!validBal || yieldQty <= 0) {
                        if (hintEl) {
                            hintEl.textContent = `1 Bal = ${buahPerBal} Buah, pemakaian bahan baku di bawah terisi otomatis sesuai resep.`;
                        }
                        if (rawBal === '') {
                            materialInputs.forEach((input) => {
                                if (forceAll || input.dataset.manual !== 'true') {
                                    input.value = '';
                                    if (forceAll) setManualState(input, false);
                                    updateShortageState(input);
                                }
                            });
                        }
                        return;
                    }

                    const totalBuah = bal * buahPerBal;
                    const ratio = totalBuah / yieldQty;
                    const ratioLabel = (Math.round(ratio * 100) / 100).toString().replace('.', ',');
                    if (hintEl) {
                        hintEl.textContent = `${idFormatter.format(bal)} Bal = ${idFormatter.format(totalBuah)} Buah (${ratioLabel}× hasil acuan ${idFormatter.format(yieldQty)} buah) · takaran terisi otomatis.`;
                    }

                    materialInputs.forEach((input) => {
                        if (!forceAll && input.dataset.manual === 'true') {
                            updateShortageState(input);
                            return;
                        }
                        const baseExact = Number(input.dataset.baseQtyExact || input.dataset.baseQty || 0);
                        const scale = Number(input.dataset.scale || 3);
                        if (baseExact > 0) {
                            input.value = formatForInput(baseExact * ratio, scale);
                        }
                        if (forceAll) {
                            setManualState(input, false);
                        }
                        updateShortageState(input);
                    });
                };

                balInput.addEventListener('input', () => recalculateMaterials(false));
                balInput.addEventListener('change', () => recalculateMaterials(false));

                materialInputs.forEach((input) => {
                    input.addEventListener('input', () => {
                        const hasText = String(input.value || '').trim() !== '';
                        setManualState(input, hasText);
                        updateShortageState(input);
                    });
                    updateShortageState(input);
                });

                resetBtn?.addEventListener('click', () => {
                    if (String(balInput.value || '').trim() === '') {
                        materialInputs.forEach((input) => {
                            input.value = '';
                            setManualState(input, false);
                            updateShortageState(input);
                        });
                        balInput.focus();
                        return;
                    }
                    recalculateMaterials(true);
                });

                if (String(balInput.value || '').trim() !== '') {
                    recalculateMaterials(false);
                }
            })();
        </script>
    @endif
@endif
@endsection
