<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function csrfToken(Request $request)
    {
        $request->session()->regenerateToken();

        return response()->json([
            'csrf_token' => $request->session()->token(),
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, private');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = strtolower($credentials['email']);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! $user->is_active) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Invalid credentials.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->session()->put('auth.last_activity_at', now()->timestamp);
        $request->session()->put('auth.inactivity_timeout_minutes', $user->inactivityTimeoutMinutes());
        $user->last_login_at = now();
        $user->save();

        return redirect()->to($this->resolvedPostLoginRedirect($request));
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $normalizedDisplayName = trim(preg_replace('/\s+/', ' ', (string) $data['display_name']) ?? '');
        $nameParts = explode(' ', $normalizedDisplayName, 2);
        $firstName = $nameParts[0] ?? '';
        $lastName = $nameParts[1] ?? '';

        $user = User::create([
            'display_name' => $normalizedDisplayName,
            'first_name' => $firstName !== '' ? $firstName : null,
            'last_name' => $lastName !== '' ? $lastName : null,
            'title' => null,
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'role' => 'user',
            'is_active' => true,
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('auth.last_activity_at', now()->timestamp);
        $request->session()->put('auth.inactivity_timeout_minutes', $user->inactivityTimeoutMinutes());

        return redirect()->route('home')->with('status', 'Account created.');
    }

    public function sessionActivity(Request $request): JsonResponse
    {
        $timeoutMinutes = $request->user()?->inactivityTimeoutMinutes() ?? (int) config('session.lifetime', 120);
        $timestamp = now()->timestamp;

        $request->session()->put('auth.last_activity_at', $timestamp);
        $request->session()->put('auth.inactivity_timeout_minutes', $timeoutMinutes);

        return response()->json([
            'ok' => true,
            'timeout_minutes' => $timeoutMinutes,
            'last_activity_at' => $timestamp,
        ]);
    }

    public function sessionExpired(Request $request)
    {
        if (Auth::check()) {
            Auth::logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->expectsJson()) {
            return response()->json([
                'expired' => true,
                'message' => 'Signed out after inactivity.',
                'redirect_url' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('status', 'Signed out after inactivity.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Signed out.');
    }

    private function resolvedPostLoginRedirect(Request $request): string
    {
        $fallback = route('home');
        $intended = (string) $request->session()->pull('url.intended', '');

        if ($intended === '' || $this->isUnsafeIntendedRedirect($request, $intended)) {
            return $fallback;
        }

        return $intended;
    }

    private function isUnsafeIntendedRedirect(Request $request, string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (is_string($host) && $host !== '' && ! Str::is($request->getHost(), $host)) {
            return true;
        }

        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        $blockedPaths = [
            parse_url(route('login'), PHP_URL_PATH) ?: '/login',
            parse_url(route('register'), PHP_URL_PATH) ?: '/register',
            parse_url(route('session.expired'), PHP_URL_PATH) ?: '/session/expired',
            parse_url(route('csrf.token'), PHP_URL_PATH) ?: '/csrf-token',
        ];

        return in_array($path, $blockedPaths, true);
    }
}
