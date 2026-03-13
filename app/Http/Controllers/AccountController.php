<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AvatarService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function __construct(private readonly AvatarService $avatarService)
    {
    }

    public function edit(Request $request)
    {
        $user = $request->user();
        $gravatarEmail = old('gravatar_email', $user->gravatar_email ?: $user->email);
        $gravatarCandidates = $this->avatarService->gravatarCandidates($gravatarEmail);
        $nameParts = $this->splitDisplayName((string) $user->display_name);

        return view('account.edit', [
            'user' => $user,
            'gravatarEmail' => $gravatarEmail,
            'gravatarCandidates' => $gravatarCandidates,
            'themeOptions' => $this->themeOptions(),
            'backgroundTextureOptions' => $this->backgroundTextureOptions(),
            'titleOptions' => $this->titleOptions(),
            'selectedTitle' => old('title', (string) ($user->title ?? '')),
            'firstName' => old('first_name', (string) ($user->first_name ?: $nameParts['first_name'])),
            'lastName' => old('last_name', (string) ($user->last_name ?: $nameParts['last_name'])),
            'currentEmail' => (string) $user->email,
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();
        $normalizedTitle = trim((string) $request->input('title'));
        $normalizedEmailInput = strtolower(trim((string) $request->input('email')));

        $request->merge([
            'title' => $normalizedTitle !== '' ? $normalizedTitle : null,
            'email' => $normalizedEmailInput,
        ]);

        $data = $request->validate([
            'title' => ['nullable', Rule::in($this->titleOptions())],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'theme_preference' => ['required', Rule::in($this->themeKeys())],
            'avatar_source' => ['required', Rule::in(['none', 'upload', 'gravatar'])],
            'avatar_upload' => ['nullable', 'file', 'image', 'max:8192'],
            'gravatar_email' => ['nullable', 'email', 'max:255'],
            'gravatar_url' => ['nullable', 'url', 'max:2048'],
            'background_source' => ['required', Rule::in(['none', 'image', 'texture'])],
            'background_image_upload' => ['nullable', 'file', 'image', 'max:16384'],
            'background_texture_slug' => ['nullable', Rule::in(array_keys($this->backgroundTextureOptions()))],
        ]);

        $normalizedEmail = (string) $data['email'];
        $emailChanged = strcasecmp((string) $user->email, $normalizedEmail) !== 0;
        $firstName = trim((string) $data['first_name']);
        $lastName = trim((string) $data['last_name']);
        $displayName = trim($firstName.' '.$lastName);
        if ($displayName === '') {
            $displayName = (string) $user->display_name;
        }

        $update = [
            'title' => $data['title'] ?: null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'display_name' => $displayName,
            'email' => $normalizedEmail,
            'theme_preference' => $data['theme_preference'],
        ];

        $avatarSource = $data['avatar_source'];
        if ($avatarSource === 'upload') {
            if (! $request->hasFile('avatar_upload') && ($user->avatar_source !== 'upload' || empty($user->avatar_path))) {
                return back()
                    ->withErrors(['avatar_upload' => 'Please upload an avatar image.'])
                    ->withInput();
            }

            if ($request->hasFile('avatar_upload')) {
                $this->deleteUploadedAvatar($user);
                $storedPath = $request->file('avatar_upload')->store('avatars', 'local');
                $update['avatar_path'] = $storedPath;
            } else {
                $update['avatar_path'] = $user->avatar_path;
            }

            $update['avatar_source'] = 'upload';
            $update['gravatar_email'] = null;
            $update['gravatar_url'] = null;
        } elseif ($avatarSource === 'gravatar') {
            $this->deleteUploadedAvatar($user);

            $gravatarEmail = $this->avatarService->normalizeEmail($data['gravatar_email'] ?? $user->email);
            if ($gravatarEmail === '') {
                return back()
                    ->withErrors(['gravatar_email' => 'A Gravatar email is required.'])
                    ->withInput();
            }

            $candidates = $this->avatarService->gravatarCandidates($gravatarEmail);
            if (count($candidates) === 0) {
                $candidates[] = [
                    'label' => 'Primary Gravatar',
                    'url' => $this->avatarService->gravatarDefaultUrl($gravatarEmail),
                ];
            }

            $candidateUrls = collect($candidates)->pluck('url')->all();
            $selectedUrl = (string) ($data['gravatar_url'] ?? '');
            if (! in_array($selectedUrl, $candidateUrls, true)) {
                $selectedUrl = $candidateUrls[0];
            }

            $update['avatar_source'] = 'gravatar';
            $update['avatar_path'] = null;
            $update['gravatar_email'] = $gravatarEmail;
            $update['gravatar_url'] = $selectedUrl;
        } else {
            $this->deleteUploadedAvatar($user);
            $update['avatar_source'] = 'none';
            $update['avatar_path'] = null;
            $update['gravatar_email'] = null;
            $update['gravatar_url'] = null;
        }

        $backgroundSource = $data['background_source'];
        if ($backgroundSource === 'image') {
            if (! $request->hasFile('background_image_upload') && empty($user->background_image_path)) {
                return back()
                    ->withErrors(['background_image_upload' => 'Please upload a background image.'])
                    ->withInput();
            }

            if ($request->hasFile('background_image_upload')) {
                $this->deleteUploadedBackgroundImage($user);
                $update['background_image_path'] = $request->file('background_image_upload')->store('backgrounds', 'local');
            } else {
                $update['background_image_path'] = $user->background_image_path;
            }

            $update['background_texture_slug'] = null;
        } elseif ($backgroundSource === 'texture') {
            $selectedTexture = (string) ($data['background_texture_slug'] ?? '');
            if ($selectedTexture === '') {
                return back()
                    ->withErrors(['background_texture_slug' => 'Please choose a background texture.'])
                    ->withInput();
            }

            $this->deleteUploadedBackgroundImage($user);
            $update['background_image_path'] = null;
            $update['background_texture_slug'] = $selectedTexture;
        } else {
            $this->deleteUploadedBackgroundImage($user);
            $update['background_image_path'] = null;
            $update['background_texture_slug'] = null;
        }

        $user->update($update);

        if ($emailChanged) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Email address updated. Please sign in with your new email.');
        }

        return redirect()->route('account.edit')->with('status', 'Account settings updated.');
    }

    public function updateTheme(Request $request)
    {
        $data = $request->validate([
            'theme_preference' => ['required', Rule::in($this->themeKeys())],
        ]);

        $request->user()->update([
            'theme_preference' => $data['theme_preference'],
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => true,
                'theme_preference' => $data['theme_preference'],
            ]);
        }

        return back()->with('status', 'Theme updated.');
    }

    private function themeOptions(): array
    {
        $themeOptions = config('themes.presets', []);

        if (count($themeOptions) > 0) {
            return $themeOptions;
        }

        return [
            'light' => [
                'label' => 'Light',
                'tokens' => [],
            ],
        ];
    }

    private function themeKeys(): array
    {
        return array_keys($this->themeOptions());
    }

    private function backgroundTextureOptions(): array
    {
        return config('backgrounds.textures', []);
    }

    private function titleOptions(): array
    {
        $options = [
            'Mr.',
            'Mrs.',
            'Ms.',
            'Dr.',
            'Admiral',
            'Airman',
            'Airman Basic',
            'Airman First Class',
            'Brigadier General',
            'Captain',
            'Chief Master Sergeant',
            'Chief Master Sergeant of the Air Force',
            'Chief Master Sergeant of the Space Force',
            'Chief Petty Officer',
            'Chief Warrant Officer 2',
            'Chief Warrant Officer 3',
            'Chief Warrant Officer 4',
            'Chief Warrant Officer 5',
            'Colonel',
            'Command Chief Master Sergeant',
            'Command Sergeant Major',
            'Command Master Chief Petty Officer',
            'Commander',
            'Corporal',
            'Ensign',
            'First Lieutenant',
            'First Sergeant',
            'Fleet Admiral',
            'General',
            'General of the Air Force',
            'General of the Army',
            'General of the Space Force',
            'Gunnery Sergeant',
            'Lance Corporal',
            'Lieutenant',
            'Lieutenant (Junior Grade)',
            'Lieutenant Colonel',
            'Lieutenant Commander',
            'Lieutenant General',
            'Major',
            'Major General',
            'Master Chief Petty Officer of the Coast Guard',
            'Master Chief Petty Officer of the Navy',
            'Master Chief Petty Officer',
            'Master Gunnery Sergeant',
            'Master Sergeant',
            'Petty Officer First Class',
            'Petty Officer Second Class',
            'Petty Officer Third Class',
            'Private',
            'Private Second Class',
            'Private First Class',
            'Rear Admiral (Lower Half)',
            'Rear Admiral (Upper Half)',
            'Seaman',
            'Seaman Apprentice',
            'Seaman Recruit',
            'Second Lieutenant',
            'Senior Airman',
            'Senior Master Sergeant',
            'Senior Chief Petty Officer',
            'Sergeant',
            'Sergeant First Class',
            'Sergeant Major',
            'Sergeant Major of the Army',
            'Sergeant Major of the Marine Corps',
            'Specialist',
            'Staff Sergeant',
            'Technical Sergeant',
            'Vice Admiral',
            'Warrant Officer',
            'Warrant Officer 1',
        ];

        $unique = array_values(array_unique($options));
        usort($unique, static fn (string $a, string $b): int => strcasecmp($a, $b));

        return $unique;
    }

    private function splitDisplayName(string $displayName): array
    {
        $normalized = trim(preg_replace('/\s+/', ' ', $displayName) ?? '');
        if ($normalized === '') {
            return ['first_name' => '', 'last_name' => ''];
        }

        $parts = explode(' ', $normalized, 2);

        return [
            'first_name' => $parts[0] ?? '',
            'last_name' => $parts[1] ?? '',
        ];
    }

    public function avatar(User $user)
    {
        if ($user->avatar_source !== 'upload' || empty($user->avatar_path)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($user->avatar_path)) {
            abort(404);
        }

        return response()->file($disk->path($user->avatar_path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function backgroundImage(Request $request)
    {
        $user = $request->user();

        if (! $user || empty($user->background_image_path)) {
            abort(404);
        }

        $disk = Storage::disk('local');
        if (! $disk->exists($user->background_image_path)) {
            abort(404);
        }

        return response()->file($disk->path($user->background_image_path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    private function deleteUploadedAvatar(User $user): void
    {
        if ($user->avatar_source !== 'upload' || empty($user->avatar_path)) {
            return;
        }

        Storage::disk('local')->delete($user->avatar_path);
    }

    private function deleteUploadedBackgroundImage(User $user): void
    {
        if (empty($user->background_image_path)) {
            return;
        }

        Storage::disk('local')->delete($user->background_image_path);
    }
}
