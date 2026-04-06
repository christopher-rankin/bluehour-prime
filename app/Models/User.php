<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7Text;
use App\Models\Concerns\HasBinaryUuidV7PrimaryKey;
use App\Models\Concerns\ResolvesRouteBindingByUuidV7;
use App\Models\Concerns\UsesUuidV7AsRouteKey;
use App\Models\ThemeDefinition;
use App\Services\ThemeService;
use App\Support\UuidV7;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory;
    use HasBinaryUuidV7PrimaryKey;
    use HasUuidV7Text;
    use Notifiable;
    use ResolvesRouteBindingByUuidV7;
    use UsesUuidV7AsRouteKey;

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
        'inactivity_timeout_minutes',
        'theme_preference',
        'theme_preference_uuid_v7',
        'homepage_widget_layout',
        'background_image_id',
        'background_image_uuid_v7',
        'background_image_path',
        'background_texture_slug',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'uuid_v7',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'inactivity_timeout_minutes' => 'integer',
            'homepage_widget_layout' => 'array',
        ];
    }

    public function inactivityTimeoutMinutes(): int
    {
        $configured = (int) config('session.lifetime', 120);
        $value = (int) ($this->inactivity_timeout_minutes ?: $configured);

        return max(1, min(1440, $value));
    }

    public function getAuthIdentifierName(): string
    {
        // Keep session auth keyed by the legacy bigint identifier. Raw binary UUIDs
        // are fine for database relations, but they are a poor fit for session payloads.
        return 'id';
    }

    public function getAuthIdentifier(): mixed
    {
        return $this->getAttribute($this->getAuthIdentifierName());
    }

    public function galleries()
    {
        return $this->hasMany(Gallery::class, 'owner_user_uuid_v7', 'uuid_v7');
    }

    public function favoriteGalleries()
    {
        return $this->belongsToMany(
            Gallery::class,
            'gallery_favorites',
            'user_uuid_v7',
            'gallery_uuid_v7',
            'uuid_v7',
            'uuid_v7'
        )->withTimestamps();
    }

    public function uploadedImages()
    {
        return $this->hasMany(Image::class, 'owner_user_uuid_v7', 'uuid_v7');
    }

    public function favoriteImages()
    {
        return $this->belongsToMany(
            Image::class,
            'image_favorites',
            'user_uuid_v7',
            'image_uuid_v7',
            'uuid_v7',
            'uuid_v7'
        )->withTimestamps();
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'user_uuid_v7', 'uuid_v7');
    }

    public function starRatings()
    {
        return $this->hasMany(StarRating::class, 'user_uuid_v7', 'uuid_v7');
    }

    public function homeWidgetPreferences()
    {
        return $this->hasMany(HomeWidgetPreference::class, 'user_uuid_v7', 'uuid_v7');
    }

    public function dashboardLayouts()
    {
        return $this->hasMany(DashboardLayout::class, 'user_uuid_v7', 'uuid_v7');
    }

    public function dashboardWorkspaces()
    {
        return $this->hasMany(DashboardWorkspace::class, 'user_uuid_v7', 'uuid_v7');
    }

    public function tags()
    {
        return $this->hasMany(Tag::class, 'user_uuid_v7', 'uuid_v7');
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
        return app(ThemeService::class)->keyForIdentifier(
            $this->preferredThemeUuid() ?: (string) $this->theme_preference
        );
    }

    public function preferredThemeIdentifier(): string
    {
        return app(ThemeService::class)->normalizeThemePreferenceIdentifier(
            $this->preferredThemeUuid() ?: (string) $this->theme_preference
        );
    }

    public function preferredThemeUuid(): ?string
    {
        return UuidV7::binaryToString($this->theme_preference_uuid_v7)
            ?: app(ThemeService::class)->uuidForKey((string) $this->theme_preference);
    }

    public function setThemePreferenceUuidV7Attribute(mixed $value): void
    {
        if (! is_string($value)) {
            $this->attributes['theme_preference_uuid_v7'] = $value;

            return;
        }

        $normalized = trim($value);
        if ($normalized === '') {
            $this->attributes['theme_preference_uuid_v7'] = null;

            return;
        }

        $this->attributes['theme_preference_uuid_v7'] = strlen($normalized) === 16
            ? $normalized
            : UuidV7::stringToBinary($normalized);
    }

    public function themePreferenceTheme()
    {
        return $this->belongsTo(ThemeDefinition::class, 'theme_preference_uuid_v7', 'uuid_v7');
    }

    public function backgroundImage()
    {
        return $this->belongsTo(Image::class, 'background_image_uuid_v7', 'uuid_v7');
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
