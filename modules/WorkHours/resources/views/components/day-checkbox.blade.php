{{--
    Selects every selectable cell in one day column. No checkbox at all
    for a future date — "the day header for a future date shows no
    select-all" (Phase 3 brief).
--}}
@props(['date'])
@php
    $dateString = $date instanceof \Illuminate\Support\Carbon || $date instanceof \Carbon\CarbonImmutable ? $date->toDateString() : (string) $date;
    $isFuture = $dateString > \Modules\Core\Support\AppDate::today()->toDateString();
@endphp
@unless ($isFuture)
    {{-- check-conventions-ignore: a client-side select-all-in-column checkbox, state read via Alpine — not a submitted <form> field. --}}
    <input
        type="checkbox"
        @click="toggleDay('{{ $dateString }}')"
        class="h-3.5 w-3.5 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
        aria-label="Select all shifts on {{ $dateString }}"
    >
@endunless
