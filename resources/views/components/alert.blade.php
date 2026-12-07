@props([
    'type' => 'success',
    'title' => null,
    'dismissible' => true,
])

@php
    $styles = [
        'success' => ['class' => 'alert-success', 'icon' => 'bi-check-circle'],
        'danger'  => ['class' => 'alert-danger',  'icon' => 'bi-exclamation-triangle'],
        'warning' => ['class' => 'alert-warning', 'icon' => 'bi-info-circle'],
        'info'    => ['class' => 'alert-secondary', 'icon' => 'bi-info-circle'],
    ];
    $cfg = $styles[$type] ?? $styles['info'];
@endphp

<div {{ $attributes->merge(['class' => "alert {$cfg['class']} d-flex align-items-start gap-2 rounded-3 border-0 shadow-sm " . ($dismissible ? 'alert-dismissible fade show' : '')]) }} role="alert">
    <i class="bi {{ $cfg['icon'] }} mt-1"></i>
    <div class="flex-grow-1 small">
        @if($title)
            <div class="fw-semibold mb-1">{{ $title }}</div>
        @endif
        {{ $slot }}
    </div>
    @if($dismissible)
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
    @endif
</div>
