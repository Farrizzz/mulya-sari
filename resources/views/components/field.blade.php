@props(['name', 'label', 'type' => 'text', 'value' => '', 'unit' => null, 'required' => true, 'step' => null])
<div class="field space-y-1.5">
    <label for="{{ $name }}" class="block text-sm font-semibold text-slate-800">
        {{ $label }}
        @if($required)
            <span class="required text-amber-700" aria-hidden="true">*</span>
        @endif
    </label>
    <div class="input-unit relative flex items-stretch rounded-xl shadow-sm focus-within:ring-2 focus-within:ring-[#F6C453]/45">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @required($required)
            @if($step) step="{{ $step }}" @endif
            {{ $attributes->merge([
                'class' => 'block w-full min-w-0 min-h-[44px] sm:min-h-0 px-3.5 py-2.5 text-base sm:text-sm text-slate-900 bg-white border border-stone-300 placeholder:text-slate-400 transition-colors focus-visible:border-[#20345B] focus-visible:outline-none ' . ($unit ? 'rounded-l-xl rounded-r-none border-r-0' : 'rounded-xl') . ($errors->has($name) ? ' border-red-400 bg-red-50/40' : ''),
            ]) }}
        >
        @if($unit)
            <span class="inline-flex items-center rounded-r-xl border border-stone-300 bg-stone-50 px-3.5 text-xs font-semibold text-slate-600 select-none">
                {{ $unit }}
            </span>
        @endif
    </div>
    @error($name)
        <small class="field-error mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
    @enderror
</div>
