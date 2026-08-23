@props(['record'])

@if ($record->trashed())
    <span {{ $attributes->class(['inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200 line-through']) }}>
        Deleted
    </span>
@endif
