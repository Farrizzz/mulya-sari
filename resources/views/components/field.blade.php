@props(['name', 'label', 'type' => 'text', 'value' => '', 'unit' => null, 'required' => true, 'step' => null])
<div class="field space-y-1.5">
    <label for="{{ $name }}" class="block text-sm leading-5 font-semibold text-slate-800">
        {{ $label }}
        @if($required)
            <span class="required text-amber-700" aria-hidden="true">*</span>
        @endif
    </label>
    @if($unit)
        <div class="flex h-11 items-center overflow-hidden rounded-md border {{ $errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} shadow-sm transition-colors focus-within:border-[#20345B] focus-within:ring-2 focus-within:ring-[#F6C453]/45">
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                type="{{ $type }}"
                value="{{ old($name, $value) }}"
                @required($required)
                @if($step) step="{{ $step }}" @endif
                {{ $attributes->merge([
                    'class' => 'h-full min-w-0 flex-1 border-0 border-none rounded-none bg-transparent px-3.5 text-base text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-0 focus-visible:outline-none sm:text-sm',
                ]) }}
            >
            <span class="inline-flex h-full shrink-0 select-none items-center border-l border-gray-300 bg-stone-50 px-3.5 text-sm font-medium text-slate-600">{{ $unit }}</span>
        </div>
    @else
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            value="{{ old($name, $value) }}"
            @required($required)
            @if($step) step="{{ $step }}" @endif
            {{ $attributes->merge([
                'class' => 'block h-11 w-full min-w-0 rounded-md border px-3.5 text-base text-slate-900 shadow-sm placeholder:text-slate-400 transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 sm:text-sm ' . ($errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white'),
            ]) }}
        >
    @endif
    @error($name)
        <small role="alert" class="field-error mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
    @enderror
</div>
