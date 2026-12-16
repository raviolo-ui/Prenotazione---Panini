<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

class AuthController extends Controller
{
    public function show(): View
    {
        return view('auth.login', [
            'domain' => config('panini.domain'),
            'devLogin' => $this->devLoginEnabled(),
            'googleReady' => filled(config('services.google.client_id')),
        ]);
    }

    public function redirect(): RedirectResponse
    {
        if (blank(config('services.google.client_id'))) {
            return redirect()->route('login')
                ->with('error', "L'accesso con Google non è ancora configurato. Imposta GOOGLE_CLIENT_ID e GOOGLE_CLIENT_SECRET nel file .env.");
        }

        return Socialite::driver('google')
            ->with(['hd' => config('panini.domain'), 'prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            Log::warning('Accesso Google non riuscito', ['error' => $e->getMessage()]);

            return redirect()->route('login')->with('error', 'Accesso non riuscito, riprova.');
        }

        $email = Str::lower((string) $google->getEmail());

        if (! $this->isSchoolEmail($email)) {
            $request->session()->put('wrong_account', [
                'email' => $email,
                'name' => $google->getName(),
            ]);

            return redirect()->route('login.wrong');
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->fill([
            'name' => $google->getName() ?: Str::before($email, '@'),
            'google_id' => $google->getId(),
            'avatar_url' => $google->getAvatar(),
            'role' => $this->roleFor($email, $user),
        ])->save();

        return $this->loginAndRedirect($request, $user);
    }

    public function wrongAccount(Request $request): View|RedirectResponse
    {
        $attempt = $request->session()->get('wrong_account');

        if (! $attempt) {
            return redirect()->route('login');
        }

        return view('auth.wrong-account', [
            'attempt' => $attempt,
            'domain' => config('panini.domain'),
        ]);
    }

    /** Accesso di prova senza Google, solo in locale. */
    public function devLogin(Request $request): RedirectResponse
    {
        abort_unless($this->devLoginEnabled(), 404);

        $role = $request->validate(['role' => 'required|in:student,bar'])['role'];
        $domain = config('panini.domain');

        $user = $role === User::ROLE_BAR
            ? User::firstOrCreate(['email' => "bar@{$domain}"], ['name' => 'Luigina', 'role' => User::ROLE_BAR])
            : User::firstOrCreate(['email' => "m.rossi@{$domain}"], ['name' => 'Mario Rossi', 'role' => User::ROLE_STUDENT]);

        return $this->loginAndRedirect($request, $user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function loginAndRedirect(Request $request, User $user): RedirectResponse
    {
        $request->session()->forget('wrong_account');
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended($user->isBar() ? route('bar.dashboard') : route('menu'));
    }

    private function isSchoolEmail(string $email): bool
    {
        return Str::endsWith($email, '@'.Str::lower(config('panini.domain')));
    }

    private function roleFor(string $email, User $user): string
    {
        if (in_array($email, config('panini.bar_emails'), true)) {
            return User::ROLE_BAR;
        }

        return $user->role ?: User::ROLE_STUDENT;
    }

    private function devLoginEnabled(): bool
    {
        return app()->isLocal() && config('panini.dev_login');
    }
}
