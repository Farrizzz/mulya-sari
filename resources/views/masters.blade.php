@extends('layout')
@section('title', 'Barang dan Satuan')
@section('content')
<div class="mb-6 border-b border-stone-200/80 pb-5">
    <h1 class="font-display text-2xl font-bold tracking-tight text-[#20345B] sm:text-3xl text-balance">Barang dan Satuan</h1>
    <p class="mt-1.5 text-sm text-slate-600 text-pretty">Satu kode unik dan satu satuan dasar untuk setiap bahan baku maupun roti/pia.</p>
</div>

@php
    $canManageMasters = \App\Services\Access::allows(auth()->user(), 'master');
@endphp

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <section class="{{ $canManageMasters ? 'lg:col-span-7' : 'lg:col-span-12' }} overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 px-6 py-5">
            <h2 class="font-display text-lg font-bold text-[#20345B]">Daftar barang</h2>
            <span class="inline-flex items-center rounded-full bg-stone-100 px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums">
                {{ $items->count() }}&nbsp;barang
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-y border-stone-200/80 bg-stone-50/90">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 text-xs font-semibold text-slate-700">Barang / kode</th>
                        <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Jenis</th>
                        <th scope="col" class="px-4 py-3.5 text-xs font-semibold text-slate-700">Satuan</th>
                        @if($canManageMasters)
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-slate-700">Aksi</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100 bg-white">
                    @forelse($items as $item)
                        <tr class="transition-colors hover:bg-amber-50/40">
                            <td class="px-6 py-4">
                                @if($canManageMasters)
                                    <a href="{{ route('masters', ['edit' => $item->id]) }}" class="font-semibold text-[#20345B] underline decoration-[#F6C453] decoration-2 underline-offset-2 transition-colors hover:text-amber-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35 rounded">
                                        {{ $item->name }}
                                    </a>
                                @else
                                    <span class="font-semibold text-slate-900">{{ $item->name }}</span>
                                @endif
                                <small translate="no" class="block text-xs text-slate-500">{{ $item->code }}</small>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">
                                {{ $item->type === 'BREAD' ? 'Roti/Pia' : 'Bahan' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-500">{{ $item->symbol }}</td>
                            @if($canManageMasters)
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('masters', ['edit' => $item->id]) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 no-underline hover:no-underline shadow-sm transition-colors hover:border-slate-400 hover:bg-stone-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">Ubah</a>
                                        <form method="post" action="{{ route('masters.destroy', $item->id) }}" onsubmit="return confirm('Hapus barang ini secara permanen?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 shadow-sm transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-500/35">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManageMasters ? 4 : 3 }}" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada barang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="border-t border-stone-100 bg-stone-50/60 px-6 py-3.5 text-xs text-slate-500">
            Catat berat dalam kg dan volume dalam liter hingga 3 desimal. Untuk satuan buah, gunakan bilangan bulat.
        </p>
    </section>

    @if($canManageMasters)
        <section class="overflow-hidden rounded-2xl border border-stone-200/80 bg-white shadow-sm lg:sticky lg:top-20 lg:col-span-5">
            <div class="border-b border-stone-100 px-6 py-5">
                <h2 class="font-display text-lg font-bold text-[#20345B]">{{ $editing ? 'Ubah barang' : 'Tambah barang' }}</h2>
            </div>

            <form method="post" action="{{ route('masters') }}" class="space-y-4 p-6">
                @csrf
                <input type="hidden" name="id" value="{{ $editing->id ?? '' }}">

                <x-field name="code" label="Kode unik" :value="$editing->code ?? ''" autocomplete="off" spellcheck="false" autocapitalize="characters" placeholder="Contoh: TPG-001 / PIA-001…"/>
                <x-field name="name" label="Nama barang" :value="$editing->name ?? ''" autocomplete="off" placeholder="Contoh: Tepung Terigu…"/>

                @php
                    $defaultUnits = ['buah', 'gram', 'kg', 'liter', 'bal'];
                    $unitList = collect($units ?? []);
                    $existingSymbols = $unitList->pluck('symbol')->all();
                @endphp

                <div class="space-y-1.5">
                    <label for="type" class="block text-sm leading-5 font-semibold text-slate-800">
                        Jenis <span class="text-amber-700" aria-hidden="true">*</span>
                    </label>
                    <select id="type" name="type" class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">
                        @foreach(['RAW_MATERIAL' => 'Bahan baku', 'BREAD' => 'Roti / Pia'] as $v => $label)
                            <option value="{{ $v }}" @selected(old('type', $editing->type ?? '') === $v)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')
                        <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="unit_id" class="block text-sm leading-5 font-semibold text-slate-800">
                        Satuan dasar <span class="text-amber-700" aria-hidden="true">*</span>
                    </label>
                    <select id="unit_id" name="unit_id" required class="block h-11 w-full cursor-pointer rounded-md border border-gray-300 bg-white px-3.5 text-base text-slate-900 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm">
                        <option value="" disabled @selected(old('unit_id', $editing->unit_id ?? '') === '')>Pilih satuan dasar</option>
                        @foreach($unitList as $u)
                            <option value="{{ $u->id }}" @selected((string) old('unit_id', $editing->unit_id ?? '') === (string) $u->id)>{{ $u->symbol }}</option>
                        @endforeach
                        @foreach($defaultUnits as $fallbackUnit)
                            @if(! in_array($fallbackUnit, $existingSymbols, true))
                                <option value="{{ $fallbackUnit }}" @selected((string) old('unit_id') === $fallbackUnit)>{{ $fallbackUnit }}</option>
                            @endif
                        @endforeach
                    </select>
                    @if($editing && ($editingLocked ?? false))
                        <small class="block text-xs text-slate-500">Jenis dan satuan terkunci karena barang sudah memiliki riwayat stok atau resep.</small>
                    @elseif($editing)
                        <small class="block text-xs text-slate-500">Jenis dan satuan masih dapat diubah selama barang belum dipakai di stok maupun resep.</small>
                    @endif
                    @error('unit_id')
                        <small class="mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2">
                    <button type="submit" class="inline-flex h-11 flex-1 sm:flex-none items-center justify-center rounded-md bg-[#20345B] px-5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-[#162440] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B] focus-visible:ring-offset-2">
                        Simpan barang
                    </button>
                    <a href="{{ route('masters') }}" class="inline-flex h-11 items-center justify-center rounded-md border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-800 no-underline hover:no-underline shadow-sm transition-colors hover:border-slate-400 hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#20345B]/35">
                        Form baru
                    </a>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
