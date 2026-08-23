<x-layouts.app :title="'Edit '.$subject->displayName()">
    <x-page-header :title="'Edit '.$subject->displayName()" />

    <form method="POST" action="{{ route('users.update', $subject) }}" enctype="multipart/form-data" class="space-y-4 pb-24">
        @csrf
        @method('PUT')

        @include('users::partials.form', ['subject' => $subject, 'confidential' => $confidential, 'teams' => $teams])

        <div class="fixed inset-x-0 bottom-16 z-10 border-t border-gray-200 bg-white p-4 md:static md:border-0 md:bg-transparent md:p-0">
            <div class="flex justify-end gap-3">
                <x-button href="{{ route('users.show', $subject) }}" variant="secondary">Cancel</x-button>
                <x-button type="submit">Save</x-button>
            </div>
        </div>
    </form>
</x-layouts.app>
