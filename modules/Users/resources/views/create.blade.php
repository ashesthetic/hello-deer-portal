<x-layouts.app title="Add user">
    <x-page-header title="Add user" />

    <form method="POST" action="{{ route('users.store') }}" enctype="multipart/form-data" class="space-y-4 pb-24">
        @csrf

        @include('users::partials.form', ['subject' => null, 'confidential' => null, 'teams' => $teams])

        {{-- Sits just above the mobile bottom nav (also fixed/bottom-0/z-10
             from <x-layouts.app>), not on top of it. --}}
        <div class="fixed inset-x-0 bottom-16 z-10 border-t border-gray-200 bg-white p-4 md:static md:border-0 md:bg-transparent md:p-0">
            <div class="flex justify-end gap-3">
                <x-button href="{{ route('users.index') }}" variant="secondary">Cancel</x-button>
                <x-button type="submit">Save</x-button>
            </div>
        </div>
    </form>
</x-layouts.app>
