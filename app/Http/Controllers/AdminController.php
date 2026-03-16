<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use App\Models\GalleryMetadataConfig;
use App\Models\Image;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminController extends Controller
{
    private const DEFAULT_METADATA_FIELDS = [
        'DateTimeOriginal' => 'Captured',
        'CreateDate' => 'Created',
        'Model' => 'Camera',
        'LensModel' => 'Lens',
        'FNumber' => 'Aperture',
        'ExposureTime' => 'Shutter',
        'ISO' => 'ISO',
        'FocalLength' => 'Focal Length',
        'ImageWidth' => 'Width',
        'ImageHeight' => 'Height',
    ];

    public function dashboard()
    {
        return view('admin.dashboard');
    }

    public function users()
    {
        return view('admin.users.index', [
            'users' => User::latest()->get(),
        ]);
    }

    public function createUser()
    {
        return view('admin.users.form', ['user' => null]);
    }

    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:user,admin'],
        ]);

        User::create([
            'display_name' => $data['display_name'],
            'email' => strtolower($data['email']),
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => true,
        ]);

        return redirect()->route('admin.users')->with('status', 'User created.');
    }

    public function editUser(User $user)
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'password' => ['nullable', 'string', 'min:8'],
            'role' => ['required', 'in:user,admin'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $update = [
            'display_name' => $data['display_name'],
            'email' => strtolower($data['email']),
            'role' => $data['role'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];

        if (! empty($data['password'])) {
            $update['password'] = $data['password'];
        }

        $user->update($update);

        return redirect()->route('admin.users')->with('status', 'User updated.');
    }

    public function deactivateUser(Request $request, User $user)
    {
        if ($request->user()->uuid_v7 === $user->uuid_v7) {
            return redirect()->route('admin.users')->with('status', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => false]);

        return redirect()->route('admin.users')->with('status', 'User deactivated.');
    }

    public function destroyUser(Request $request, User $user)
    {
        if ($request->user()->uuid_v7 === $user->uuid_v7) {
            return redirect()->route('admin.users')->with('status', 'You cannot delete your own account.');
        }

        if ($user->avatar_source === 'upload' && ! empty($user->avatar_path)) {
            Storage::disk('local')->delete($user->avatar_path);
        }

        $name = $user->display_name;
        $user->delete();

        return redirect()->route('admin.users')->with('status', "User '{$name}' deleted.");
    }

    public function galleries()
    {
        return view('admin.galleries.index', [
            'galleries' => Gallery::with('owner')->orderBy('title')->get(),
        ]);
    }

    public function editGalleryMetadata(Gallery $gallery)
    {
        $existing = $gallery->metadataConfigs()->get()->keyBy('field_key');

        return view('admin.galleries.metadata', [
            'gallery' => $gallery,
            'fieldChoices' => $this->metadataFieldChoices($gallery),
            'existingByKey' => $existing,
        ]);
    }

    public function updateGalleryMetadata(Request $request, Gallery $gallery)
    {
        $fieldKeys = $request->input('field_keys', []);
        $labels = $request->input('labels', []);
        $sorts = $request->input('sorts', []);
        $enabled = $request->input('enabled', []);

        DB::transaction(function () use ($request, $gallery, $fieldKeys, $labels, $sorts, $enabled): void {
            foreach ($fieldKeys as $fieldKey) {
                $fieldKey = (string) $fieldKey;
                if ($fieldKey === '') {
                    continue;
                }

                GalleryMetadataConfig::updateOrCreate(
                    [
                        'gallery_id' => $gallery->id,
                        'field_key' => $fieldKey,
                    ],
                    [
                        'display_label' => (string) ($labels[$fieldKey] ?? $fieldKey),
                        'sort_order' => (int) ($sorts[$fieldKey] ?? 0),
                        'is_enabled' => isset($enabled[$fieldKey]),
                    ]
                );
            }

            $newFieldKey = trim((string) $request->input('new_field_key', ''));
            $newFieldLabel = trim((string) $request->input('new_field_label', $newFieldKey));

            if ($newFieldKey !== '') {
                GalleryMetadataConfig::updateOrCreate(
                    [
                        'gallery_id' => $gallery->id,
                        'field_key' => $newFieldKey,
                    ],
                    [
                        'display_label' => $newFieldLabel ?: $newFieldKey,
                        'sort_order' => 999,
                        'is_enabled' => true,
                    ]
                );
            }
        });

        return redirect()->route('admin.galleries.metadata.edit', $gallery)->with('status', 'Metadata settings saved.');
    }

    private function metadataFieldChoices(Gallery $gallery): array
    {
        $labels = self::DEFAULT_METADATA_FIELDS;

        $images = Image::query()
            ->whereHas('galleryImages', fn ($query) => $query->where('gallery_uuid_v7', $gallery->uuid_v7))
            ->get(['metadata_json']);

        foreach ($images as $image) {
            $payload = is_array($image->metadata_json) ? $image->metadata_json : [];
            foreach (array_keys($payload) as $key) {
                $labels[$key] = $labels[$key] ?? $key;
            }
        }

        foreach ($gallery->metadataConfigs as $row) {
            $labels[$row->field_key] = $row->display_label ?: $row->field_key;
        }

        ksort($labels);

        return $labels;
    }
}
