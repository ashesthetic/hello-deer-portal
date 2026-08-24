<x-layouts.app :title="'Edit '.$subject->displayName()">
    <x-page-header :title="'Edit '.$subject->displayName()" />

    <form method="POST" action="{{ route('users.update', $subject) }}" enctype="multipart/form-data" class="space-y-4">
        @csrf
        @method('PUT')

        @include('users::partials.form', ['subject' => $subject, 'confidential' => $confidential, 'teams' => $teams])

        <x-form.actions cancel-href="{{ route('users.show', $subject) }}" />
    </form>
</x-layouts.app>
