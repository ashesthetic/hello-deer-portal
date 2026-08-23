<?php

declare(strict_types=1);

namespace Modules\Core\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Core\Http\Controllers\Controller;

final class LoginController extends Controller
{
    public function create(): View
    {
        return view('core::auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('core::core.auth_failed'),
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if ($user->isBlockedFromLogin()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => __('core::core.account_deactivated'),
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
