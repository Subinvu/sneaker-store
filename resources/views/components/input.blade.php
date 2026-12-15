@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => '',
    'required' => false,
    'help' => null,
])

@php
    $isPassword = $type === 'password';
    $inputId = $attributes->get('id', $name);
@endphp

<div class="mb-3">
    @if($label)
        <label for="{{ $inputId }}" class="form-label fw-medium small text-dark mb-1">
            {{ $label }} @if($required)<span class="text-danger">*</span>@endif
        </label>
    @endif

    @if($isPassword)
        <div class="input-group">
            <input
                id="{{ $inputId }}"
                type="password"
                name="{{ $name }}"
                value="{{ old($name, $value) }}"
                {{ $attributes->except('id')->merge(['class' => 'form-control ' . ($errors->has($name) ? 'is-invalid' : '')]) }}
                @required($required)
            >
            <button type="button"
                    class="btn btn-outline-secondary"
                    data-toggle-password="{{ $inputId }}"
                    aria-label="Hiện hoặc ẩn mật khẩu"
                    title="Hiện / Ẩn mật khẩu">
                <i class="bi bi-eye"></i>
            </button>
        </div>
    @else
        <input
            id="{{ $inputId }}"
            type="{{ $type }}"
            name="{{ $name }}"
            value="{{ old($name, $value) }}"
            {{ $attributes->except('id')->merge(['class' => 'form-control ' . ($errors->has($name) ? 'is-invalid' : '')]) }}
            @required($required)
        >
    @endif

    @if($help)
        <div class="form-text">{{ $help }}</div>
    @endif

    @error($name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
