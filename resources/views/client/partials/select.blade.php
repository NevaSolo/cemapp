<div class="{{ $col ?? 'col-md-6' }}">
    <label for="{{ $name }}" class="form-label">{{ $label }} @if (!empty($req))<span class="req">*</span>@endif</label>
    <select name="{{ $name }}" id="{{ $name }}" class="form-select @error($name) is-invalid @enderror" @if (!empty($req)) required @endif>
        @if (empty($req))<option value="">—</option>@endif
        @foreach ($options as $v => $l)
            <option value="{{ $v }}" @selected((string) $valeur($name) === (string) $v)>{{ $l }}</option>
        @endforeach
    </select>
    @error($name)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
