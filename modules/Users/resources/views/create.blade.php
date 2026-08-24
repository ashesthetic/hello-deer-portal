<x-layouts.app title="Add user">
    <x-page-header title="Add user" />

    <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data" class="space-y-4">
        @csrf

        @include('users::partials.form', ['subject' => null, 'confidential' => null, 'teams' => $teams])

        <x-form.actions cancel-href="{{ route('users.index') }}" />
    </form>
</x-layouts.app>
