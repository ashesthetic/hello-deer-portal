@if (app(\Modules\Core\Support\DeletedRecordsVisibility::class)->isActive())
    <div class="w-full bg-amber-100 dark:bg-amber-950 border-b border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-100 px-4 py-3 flex items-center justify-between gap-4 text-sm font-medium">
        <span>Viewing deleted records — restore is the only action available on them.</span>
        <a href="{{ request()->fullUrlWithoutQuery('with_deleted') }}"
           class="inline-flex items-center min-h-11 px-3 rounded-md bg-amber-200 dark:bg-amber-800 hover:bg-amber-300 dark:hover:bg-amber-700 whitespace-nowrap">
            Exit
        </a>
    </div>
@endif
