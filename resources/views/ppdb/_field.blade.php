{{-- Satu isian teks formulir PPDB. Param: name, label, type (default text), required, placeholder, extra --}}
<div>
    <label for="{{ $name }}">{{ $label }}@if ($required ?? false) *@endif</label>
    <input type="{{ $type ?? 'text' }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}"
           @if ($required ?? false) required @endif
           @if (! empty($placeholder)) placeholder="{{ $placeholder }}" @endif
           {!! $extra ?? '' !!}>
    @error($name) <div class="error-text">{{ $message }}</div> @enderror
</div>
