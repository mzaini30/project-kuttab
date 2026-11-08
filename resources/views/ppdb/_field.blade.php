{{-- Satu isian teks formulir PPDB. Param: name, label, fieldType (default text), required, placeholder, extra, autocomplete --}}
<div>
    <label for="{{ $name }}">{{ $label }}@if ($required ?? false) <span class="req-star" aria-hidden="true">*</span>@endif</label>
    <input type="{{ $fieldType ?? 'text' }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}"
           @if ($required ?? false) required @endif
           @if (! empty($placeholder)) placeholder="{{ $placeholder }}" @endif
           @if (! empty($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
           @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
           {!! $extra ?? '' !!}>
    @error($name) <div class="error-text" id="{{ $name }}-error" role="alert">{{ $message }}</div> @enderror
</div>
