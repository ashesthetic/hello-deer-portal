@props(['src' => null, 'name' => '', 'size' => 'md'])
@php
    $sizeClasses = match ($size) {
        'sm' => 'h-8 w-8 text-xs',
        'lg' => 'h-16 w-16 text-xl',
        default => 'h-10 w-10 text-sm',
    };

    $initials = collect(explode(' ', trim($name)))
        ->filter()
        ->map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->take(2)
        ->implode('');
@endphp
<span {{ $attributes->class(["inline-flex shrink-0 items-center justify-center overflow-hidden rounded-full bg-gray-200 font-medium text-gray-600", $sizeClasses]) }}>
    @if ($src)
        <img src="{{ $src }}" alt="{{ $name }}" class="h-full w-full object-cover">
    @else
        {{ $initials !== '' ? $initials : '?' }}
    @endif
</span>
