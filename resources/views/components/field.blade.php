@props(['name', 'label', 'value' => null, 'hint' => null, 'bag' => 'default', 'id' => null])
@php
    $id ??= $name;
    $error = $errors->getBag($bag)->first($name);
    $describedBy = implode(' ', array_filter([$hint ? $id.'-hint' : null, $error ? $id.'-error' : null]));
    $password = $attributes->get('type') === 'password';
@endphp
<div class="form-field">
    <label for="{{ $id }}">
        <span>{{ $label }} @if ($attributes->get('required'))<span class="required-mark" aria-hidden="true">*</span>@endif</span>
    </label>
    <div @class(['password-wrap' => $password])>
        <input name="{{ $name }}" id="{{ $id }}"
            @if ($value !== null) value="{{ $value }}" @endif
            @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes }}>
        @if ($password)
            <button type="button" class="password-toggle" aria-pressed="false" aria-label="Tampilkan {{ mb_strtolower($label) }}"
                title="Tampilkan atau sembunyikan {{ mb_strtolower($label) }}" aria-controls="{{ $id }}" data-toggle-password hidden>
                <x-icon name="eye" size="19" class="password-icon-show" />
                <x-icon name="eye-off" size="19" class="password-icon-hide" />
            </button>
        @endif
    </div>
    @if ($hint)<small class="field-hint" id="{{ $id }}-hint">{{ $hint }}</small>@endif
    @if ($error)<small class="field-error" id="{{ $id }}-error">{{ $error }}</small>@endif
</div>
