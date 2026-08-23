@props(['columns' => [], 'rows' => [], 'actions' => null, 'empty' => 'No records yet.'])
@php $rows = collect($rows); @endphp

@if ($rows->isEmpty())
    <x-empty-state>{{ $empty }}</x-empty-state>
@else
    {{-- Desktop: a real table --}}
    <div class="hidden overflow-x-auto rounded-xl border border-gray-200 md:block">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr>
                    @foreach ($columns as $column)
                        <th class="px-4 py-3 text-left font-medium text-gray-500">{{ $column['label'] }}</th>
                    @endforeach
                    @if ($actions)
                        <th class="px-4 py-3"><span class="sr-only">Actions</span></th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($columns as $column)
                            <td class="px-4 py-3 text-gray-900">
                                @if ($column['raw'] ?? false)
                                    {!! data_get($row, $column['key']) !!}
                                @else
                                    {{ data_get($row, $column['key']) }}
                                @endif
                            </td>
                        @endforeach
                        @if ($actions)
                            <td class="px-4 py-3 text-right">{!! $actions($row) !!}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Mobile: stacked cards, one per row --}}
    <div class="space-y-3 md:hidden">
        @foreach ($rows as $row)
            <x-card>
                <dl class="space-y-1.5">
                    @foreach ($columns as $column)
                        <div class="flex items-baseline justify-between gap-3">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $column['label'] }}</dt>
                            <dd class="text-right text-sm font-medium text-gray-900">
                                @if ($column['raw'] ?? false)
                                    {!! data_get($row, $column['key']) !!}
                                @else
                                    {{ data_get($row, $column['key']) }}
                                @endif
                            </dd>
                        </div>
                    @endforeach
                </dl>
                @if ($actions)
                    <div class="mt-3 flex justify-end gap-4 border-t border-gray-100 pt-3">{!! $actions($row) !!}</div>
                @endif
            </x-card>
        @endforeach
    </div>
@endif
