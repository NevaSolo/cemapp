@php($inputType = $inputType ?? 'text')
<div class="{{ $col ?? 'col-md-6' }}">
    <label for="{{ $name }}" class="form-label">{{ $label }} @if (!empty($req))<span class="req">*</span>@endif</label>
    <input type="{{ $inputType }}" name="{{ $name }}" id="{{ $name }}" value="{{ $valeur($name) }}"
           @if ($inputType === 'number') step="{{ $step ?? 'any' }}" min="0" @endif
           @isset($placeholder) placeholder="{{ $placeholder }}" @endisset
           @if (!empty($req)) required @endif
           class="form-control @error($name) is-invalid @enderror">
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
