@extends('layout')
@section('title', 'Barang dan Satuan')
@section('content')
<div class="mb-6">
    <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Barang dan Satuan</h1>
    <p class="mt-1.5 text-sm text-slate-500">Satu kode unik dan satu satuan dasar untuk setiap bahan baku maupun roti/pia.</p>
</div>

<div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">
    <section class="{{ \App\Services\Access::allows(auth()->user(), 'master') ? 'lg:col-span-7' : 'lg:col-span-12' }} overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex items-center justify-between gap-3 px-6 py-5">
            <h2 class="text-xl font-bold text-slate-900">Daftar barang</h2>
            <span class="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600 tabular-nums">
                {{ $items->count() }} barang
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="border-y border-gray-100 bg-slate-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-xs font-semibold text-slate-500">Barang / kode</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold text-slate-500">Jenis</th>
                        <th scope="col" class="px-4 py-3 text-xs font-semibold text-slate-500">Satuan</th>
                        <th scope="col" class="px-6 py-3 text-xs font-semibold text-slate-500">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 bg-white">
                    @forelse($items as $item)
                        <tr class="transition hover:bg-amber-50/40">
                            <td class="px-6 py-4">
                                @if(\App\Services\Access::allows(auth()->user(), 'master'))
                                    <a href="{{ route('masters', ['edit' => $item->id]) }}" class="font-semibold text-slate-900 underline decoration-amber-400 decoration-2 underline-offset-2 hover:text-amber-800">
                                        {{ $item->name }}
                                    </a>
                                @else
                                    <span class="font-semibold text-slate-900">{{ $item->name }}</span>
                                @endif
                                <small class="block text-xs text-slate-500">{{ $item->code }}</small>
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-700">
                                {{ $item->type === 'BREAD' ? 'Roti/Pia' : 'Bahan' }}
                            </td>
                            <td class="whitespace-nowrap px-4 py-4 text-slate-500">{{ $item->symbol }}</td>
                            <td class="whitespace-nowrap px-6 py-4">
                                @if($item->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Aktif</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-500">Nonaktif</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada barang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <p class="border-t border-gray-100 bg-slate-50/60 px-6 py-3.5 text-xs text-slate-500">
            Catat berat dalam kg dan volume dalam liter hingga 3 desimal. Untuk satuan buah, gunakan bilangan bulat.
        </p>
    </section>

    @if(\App\Services\Access::allows(auth()->user(), 'master'))
        <section class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm lg:sticky lg:top-20 lg:col-span-5">
            <div class="border-b border-gray-100 px-6 py-5">
                <h2 class="text-xl font-bold text-slate-900">{{ $editing ? 'Ubah barang' : 'Tambah barang' }}</h2>
            </div>

            <form method="post" action="{{ route('masters') }}" class="space-y-4 p-6">
                @csrf
                <input type="hidden" name="id" value="{{ $editing->id ?? '' }}">

                <x-field name="code" label="Kode unik" :value="$editing->code ?? ''" placeholder="Contoh: TPG-001 / PIA-001"/>
                <x-field name="name" label="Nama barang" :value="$editing->name ?? ''" placeholder="Contoh: Tepung Terigu"/>

                <div class="space-y-1.5">
                    <label for="type" class="block text-sm font-semibold text-slate-800">
                        Jenis <span class="text-amber-600" aria-hidden="true">*</span>
                    </label>
                    <select id="type" name="type" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30">
                        @foreach(['RAW_MATERIAL' => 'Bahan baku', 'BREAD' => 'Roti / Pia'] as $v => $label)
                            <option value="{{ $v }}" @selected(old('type', $editing->type ?? '') === $v)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('type')
                        <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="unit_id" class="block text-sm font-semibold text-slate-800">
                        Satuan dasar <span class="text-amber-600" aria-hidden="true">*</span>
                    </label>
                    <select id="unit_id" name="unit_id" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30">
                        @foreach($units as $u)
                            <option value="{{ $u->id }}" @selected(old('unit_id', $editing->unit_id ?? '') == $u->id)>{{ $u->symbol }}</option>
                        @endforeach
                    </select>
                    @error('unit_id')
                        <small class="mt-1 block text-xs font-medium text-red-600">{{ $message }}</small>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <label for="is_active" class="block text-sm font-semibold text-slate-800">
                        Status <span class="text-amber-600" aria-hidden="true">*</span>
                    </label>
                    <select id="is_active" name="is_active" class="block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-sm transition focus:border-amber-500 focus:outline-none focus:ring-2 focus:ring-amber-400/30">
                        <option value="1" @selected(old('is_active', $editing->is_active ?? 1) == 1)>Aktif</option>
                        <option value="0" @selected(old('is_active', $editing->is_active ?? 1) == 0)>Nonaktif</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2">
                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-slate-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-800 focus-visible:ring-offset-2">
                        Simpan barang
                    </button>
                    <a href="{{ route('masters') }}" class="inline-flex items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">
                        Form baru
                    </a>
                </div>
            </form>
        </section>
    @endif
</div>
@endsection
