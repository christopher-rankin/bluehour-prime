<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    protected $fillable = [
        'display_name',
        'title',
        'first_name',
        'last_name',
        'email',
        'password',
        'role',
        'is_active',
        'last_login_at',
        'avatar_source',
        'avatar_path',
        'gravatar_email',
        'gravatar_url',
        'theme_preference',
        'homepage_widget_layout',
        'background_image_id',
        'background_image_path',
        'background_texture_slug',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'homepage_widget_layout' => 'array',
        ];
    }

    public function galleries()
    {
        return $this->hasMany(Gallery::class, 'owner_user_id');
    }

    public function uploadedImages()
    {
        return $this->hasMany(Image::class, 'owner_user_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function starRatings()
    {
        return $this->hasMany(StarRating::class);
    }

    public function homeWidgetPreferences()
    {
        return $this->hasMany(HomeWidgetPreference::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function avatarUrl(int $size = 80): string
    {
        if ($this->avatar_source === 'upload' && ! empty($this->avatar_path)) {
            return route('users.avatar', ['user' => $this]);
        }

        if ($this->avatar_source === 'gravatar' && ! empty($this->gravatar_url)) {
            return $this->gravatar_url;
        }

        $email = Str::lower(trim((string) ($this->gravatar_email ?: $this->email)));
        $hash = md5($email);

        return "https://www.gravatar.com/avatar/{$hash}?s={$size}&d=mp";
    }

    public function preferredTheme(): string
    {
        $defaultTheme = (string) config('themes.default', 'light');
        $allowedThemes = array_keys(config('themes.presets', []));
        $themePreference = $this->theme_preference;

        // Preserve legacy preference values after the Bluehour rename.
        if ($themePreference === 'bluehour-archive') {
            $themePreference = 'bluehour-atlas';
        }

        if (count($allowedThemes) === 0) {
            $allowedThemes = [$defaultTheme];
        }

        return in_array($themePreference, $allowedThemes, true)
            ? $themePreference
            : $defaultTheme;
    }

    public function backgroundImage()
    {
        return $this->belongsTo(Image::class, 'background_image_id');
    }

    public function hasSelectedBackgroundImage(): bool
    {
        return filled($this->background_image_id);
    }

    public function hasUploadedBackgroundImage(): bool
    {
        return filled($this->background_image_path);
    }

    public function hasPreferredBackgroundImage(): bool
    {
        return $this->hasSelectedBackgroundImage() || $this->hasUploadedBackgroundImage();
    }

    public function preferredBackgroundTexture(): ?string
    {
        $texture = $this->background_texture_slug;
        $allowedTextures = array_keys(config('backgrounds.textures', []));

        return in_array($texture, $allowedTextures, true)
            ? $texture
            : null;
    }
}
