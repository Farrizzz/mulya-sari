@props(['name', 'label', 'type' => 'text', 'value' => '', 'unit' => null, 'required' => true, 'step' => null])
<div class="field space-y-1.5">
    <label for="{{ $name }}" class="block text-sm font-semibold text-slate-800">
        {{ $label }}
        @if($required)
            <span class="required text-amber-700" aria-hidden="true">*</span>
        @endif
    </label>
    @if($unit)
        <div class="flex items-center border {{ $errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white' }} rounded-md overflow-hidden shadow-sm transition-colors focus-within:border-[#20345B] focus-within:ring-2 focus-within:ring-[#F6C453]/45">
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                type="{{ $type }}"
                value="{{ old($name, $value) }}"
                @required($required)
                @if($step) step="{{ $step }}" @endif
                {{ $attributes->merge([
                    'class' => 'flex-1 min-w-0 min-h-[42px] px-3.5 py-2 border-0 border-none rounded-none bg-transparent text-base sm:text-sm text-slate-900 placeholder:text-slate-400 focus:ring-0 focus:outline-none focus-visible:outline-none',
                ]) }}
            >
            <span class="self-stretch inline-flex items-center shrink-0 px-3 py-2 bg-gray-50 text-gray-500 text-sm border-l border-gray-300 select-none">{{ $unit }}</span>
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
                'class' => 'block w-full min-w-0 min-h-[42px] px-3.5 py-2.5 text-base sm:text-sm text-slate-900 rounded-md border placeholder:text-slate-400 shadow-sm transition-colors focus:border-[#20345B] focus:outline-none focus-visible:outline-none focus:ring-2 focus:ring-[#F6C453]/45 ' . ($errors->has($name) ? 'border-red-400 bg-red-50/40' : 'border-gray-300 bg-white'),
            ]) }}
        >
    @endif
    @error($name)
        <small class="field-error mt-1 block text-xs font-medium text-red-700">{{ $message }}</small>
    @enderror
</div>
