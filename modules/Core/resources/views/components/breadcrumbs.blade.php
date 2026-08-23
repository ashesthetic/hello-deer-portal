@props([])
@php
    $role = auth()->user()?->role;
    $crumbs = $role ? \Modules\Core\Support\MenuRegistry::breadcrumbs(request()->route()?->getName(), $role) : [];
@endphp
@if (count($crumbs) > 1)
    <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-1.5 text-sm text-gray-500">
        @foreach ($crumbs as $i => $crumb)
            @if ($i > 0)
                <x-heroicon-o-chevron-right class="h-3.5 w-3.5 shrink-0 text-gray-300" />
            @endif
            @if ($crumb['route'] && $i < count($crumbs) - 1)
                <a href="{{ route($crumb['route']) }}" class="inline-flex min-h-11 items-center py-1 hover:text-gray-700">{{ $crumb['label'] }}</a>
            @else
                <span class="font-medium text-gray-900">{{ $crumb['label'] }}</span>
            @endif
        @endforeach
    </nav>
@endif
