<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AvatarService;
use Illuminate\Http\Request;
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

        return view('account.edit', [
            'user' => $user,
            'gravatarEmail' => $gravatarEmail,
            'gravatarCandidates' => $gravatarCandidates,
            'themeOptions' => $this->themeOptions(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'theme_preference' => ['required', Rule::in($this->themeKeys())],
            'avatar_source' => ['required', Rule::in(['none', 'upload', 'gravatar'])],
            'avatar_upload' => ['nullable', 'file', 'image', 'max:8192'],
            'gravatar_email' => ['nullable', 'email', 'max:255'],
            'gravatar_url' => ['nullable', 'url', 'max:2048'],
        ]);

        $update = [
            'display_name' => $data['display_name'],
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

        $user->update($update);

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

    private function deleteUploadedAvatar(User $user): void
    {
        if ($user->avatar_source !== 'upload' || empty($user->avatar_path)) {
            return;
        }

        Storage::disk('local')->delete($user->avatar_path);
    }
}
