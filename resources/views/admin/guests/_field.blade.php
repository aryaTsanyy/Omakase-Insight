{{--
    Satu field form di dialog admin (Figma: input krem bergaris espresso). old() dan pesan error hanya dipakai
    kalau form yang gagal validasi adalah dialog yang sama (old('_dialog') === $dialog).
    Variabel: $dialog, $name, $label, $value, opsional $type (text|email|textarea), $required, $maxlength, $placeholder, $inputmode.
--}}
@php
    $type ??= 'text';
    $id = 'field-'.$name.'-'.\Illuminate\Support\Str::random(4);
    $isFailedForm = old('_dialog') === $dialog;
    $current = $isFailedForm ? old($name, $value) : $value;
    $error = $isFailedForm ? $errors->first($name) : null;
    $classes = 'w-full rounded-xl border border-espresso/60 bg-sunken px-[14px] py-[10px] text-sm text-ink placeholder:text-ink-secondary focus:border-espresso focus:ring-espresso/30';
@endphp
<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-caption text-ink-secondary">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="4" @if ($maxlength ?? false) maxlength="{{ $maxlength }}" @endif @class([$classes, 'border-danger' => $error])>{{ $current }}</textarea>
    @else
        <input
            id="{{ $id }}"
            type="{{ $type }}"
            name="{{ $name }}"
            value="{{ $current }}"
            @if ($required ?? false) required @endif
            @if ($maxlength ?? false) maxlength="{{ $maxlength }}" @endif
            @if ($placeholder ?? false) placeholder="{{ $placeholder }}" @endif
            @if ($inputmode ?? false) inputmode="{{ $inputmode }}" @endif
            autocomplete="off"
            @class([$classes, 'border-danger' => $error])
        >
    @endif
    @if ($error)
        <p class="text-caption text-danger">{{ $error }}</p>
    @endif
</div>
