@props([
    'value' => null,
    'format' => 'dateTimeMedium',
    'titleFormat' => 'dateTimeFull',
])
@php
    $display = \Modules\Core\Support\AppDate::format($value, $format);
    $title = $value !== null ? \Modules\Core\Support\AppDate::format($value, $titleFormat) : null;
@endphp
@if ($value !== null)
    <time title="{{ $title }}" {{ $attributes }}>{{ $display }}</time>
@else
    <span {{ $attributes }}>{{ $display }}</span>
@endif
