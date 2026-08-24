<x-layouts.guest title="Log in">
    <x-card>
        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <x-form.input label="Email" name="email" type="email" inputmode="email" autofocus required autocomplete="username" />

            <x-form.input label="Password" name="password" type="password" required autocomplete="current-password" />

            <x-form.checkbox label="Remember me" name="remember" :with-hidden-false="false" />

            <x-button type="submit" class="w-full">Log in</x-button>
        </form>
    </x-card>
</x-layouts.guest>
