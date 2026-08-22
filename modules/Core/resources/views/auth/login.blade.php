<x-layouts.guest title="Log in">
    <x-card>
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <x-input label="Email" name="email" type="email" inputmode="email" autofocus required autocomplete="username" />

            <x-input label="Password" name="password" type="password" required autocomplete="current-password" />

            <label class="flex min-h-11 items-center gap-2 text-sm text-gray-600">
                <input type="checkbox" name="remember" class="h-4 w-4 rounded border-gray-300">
                Remember me
            </label>

            <x-button type="submit" class="w-full">Log in</x-button>
        </form>
    </x-card>
</x-layouts.guest>
