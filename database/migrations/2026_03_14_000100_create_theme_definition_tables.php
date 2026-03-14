<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('theme_background_assets', function (Blueprint $table): void {
            $table->id();
            $table->string('asset_key')->unique();
            $table->string('label');
            $table->foreignId('image_id')->nullable()->constrained('images')->nullOnDelete();
            $table->string('fit')->default('cover');
            $table->decimal('scale_percent', 6, 2)->nullable();
            $table->decimal('position_x_percent', 6, 2)->default(50);
            $table->decimal('position_y_percent', 6, 2)->default(50);
            $table->decimal('opacity', 4, 3)->default(1);
            $table->string('blend_mode')->default('normal');
            $table->string('repeat_mode')->default('no-repeat');
            $table->boolean('header_enabled')->default(true);
            $table->boolean('content_enabled')->default(true);
            $table->decimal('header_opacity', 4, 3)->nullable();
            $table->decimal('content_opacity', 4, 3)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('theme_definitions', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('label');
            $table->string('background_texture')->nullable();
            $table->foreignId('theme_background_asset_id')->nullable()->constrained('theme_background_assets')->nullOnDelete();
            $table->json('tokens');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $now = now();

        DB::table('theme_definitions')->insert([
            [
                'key' => 'bluehour-atlas',
                'label' => 'Bluehour Atlas',
                'background_texture' => null,
                'theme_background_asset_id' => null,
                'tokens' => json_encode([
                    'bg' => '#0a061e',
                    'page-bg' => '#130d30',
                    'card' => '#221857',
                    'ink' => '#f4edff',
                    'muted' => '#cbbfe8',
                    'accent' => '#f0b496',
                    'border' => '#62509c',
                    'header-bg' => '#130d30',
                    'bg-glow' => '#31255f',
                    'button-ink' => '#1a1138',
                    'link' => '#ddd3ff',
                    'link-visited' => '#f3ccaf',
                    'header-line-top' => '#e1d8ff',
                    'header-line-mid' => '#7b63b4',
                    'header-line-bottom' => '#1d143c',
                    'shadow-rgb' => '7 4 18',
                    'overlay-rgb' => '10 8 31',
                    'overlay-ink' => '#f3f0ff',
                    'lightbox-rgb' => '8 7 24',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 10,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'the-federation',
                'label' => 'Federation Slate',
                'background_texture' => null,
                'theme_background_asset_id' => null,
                'tokens' => json_encode([
                    'bg' => '#d5dce4',
                    'page-bg' => '#b2bcc9',
                    'card' => '#f1f4f7',
                    'ink' => '#1e2833',
                    'muted' => '#566677',
                    'accent' => '#57514f',
                    'border' => '#8e9aac',
                    'header-bg' => '#d0d8e2',
                    'bg-glow' => '#e4eaf0',
                    'button-ink' => '#f6f8fb',
                    'link' => '#3a5e8d',
                    'link-visited' => '#6b768c',
                    'header-line-top' => '#eef3f8',
                    'header-line-mid' => '#8fa6c0',
                    'header-line-bottom' => '#38485c',
                    'shadow-rgb' => '36 49 64',
                    'overlay-rgb' => '34 48 62',
                    'overlay-ink' => '#f1f6fb',
                    'lightbox-rgb' => '29 39 53',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 20,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'the-federation-blue',
                'label' => 'The Final Frontier',
                'background_texture' => 'ion-mesh',
                'theme_background_asset_id' => null,
                'tokens' => json_encode([
                    'bg' => '#233141',
                    'page-bg' => '#1a2435',
                    'card' => '#10192c',
                    'ink' => '#d7e6ff',
                    'muted' => '#8aa1c8',
                    'accent' => '#4e72f2',
                    'border' => '#385176',
                    'header-bg' => '#253349',
                    'bg-glow' => '#1e3158',
                    'button-ink' => '#f4f8ff',
                    'link' => '#82a8ff',
                    'link-visited' => '#9ab7ff',
                    'header-line-top' => '#8ab3ff',
                    'header-line-mid' => '#4a70d5',
                    'header-line-bottom' => '#182744',
                    'shadow-rgb' => '10 18 38',
                    'overlay-rgb' => '9 18 37',
                    'overlay-ink' => '#eef5ff',
                    'lightbox-rgb' => '8 15 31',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 30,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'enterprise-d',
                'label' => 'Enterprise-D',
                'background_texture' => null,
                'theme_background_asset_id' => null,
                'tokens' => json_encode([
                    'bg' => '#d7ccba',
                    'page-bg' => '#b7a895',
                    'card' => '#ebe2d4',
                    'ink' => '#2b241f',
                    'muted' => '#65574b',
                    'accent' => '#b77752',
                    'border' => '#8c7a66',
                    'header-bg' => '#d0c1ae',
                    'bg-glow' => '#f0e5d8',
                    'button-ink' => '#fff7ef',
                    'link' => '#8c625a',
                    'link-visited' => '#6d688a',
                    'header-line-top' => '#f2e7d6',
                    'header-line-mid' => '#b99878',
                    'header-line-bottom' => '#4b4038',
                    'shadow-rgb' => '46 38 32',
                    'overlay-rgb' => '44 34 29',
                    'overlay-ink' => '#f7ede4',
                    'lightbox-rgb' => '40 32 28',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 40,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'light',
                'label' => 'Light',
                'background_texture' => null,
                'theme_background_asset_id' => null,
                'tokens' => json_encode([
                    'bg' => '#f1f2ef',
                    'page-bg' => '#f1f2ef',
                    'card' => '#ffffff',
                    'ink' => '#192522',
                    'muted' => '#4f625e',
                    'accent' => '#13684f',
                    'border' => '#ced8d4',
                    'header-bg' => '#fcfcfc',
                    'bg-glow' => '#e7efeb',
                    'button-ink' => '#ffffff',
                    'link' => '#1a4aa8',
                    'link-visited' => '#9b5ea8',
                    'header-line-top' => '#ffffff',
                    'header-line-mid' => '#ced5d2',
                    'header-line-bottom' => '#84938e',
                    'shadow-rgb' => '55 69 73',
                    'overlay-rgb' => '18 28 34',
                    'overlay-ink' => '#f7f9fb',
                    'lightbox-rgb' => '24 36 42',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 50,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'dark',
                'label' => 'Dark',
                'background_texture' => null,
                'theme_background_asset_id' => null,
                'tokens' => json_encode([
                    'bg' => '#101614',
                    'page-bg' => '#101614',
                    'card' => '#16201d',
                    'ink' => '#e8f3ef',
                    'muted' => '#a8c1ba',
                    'accent' => '#4fc4a0',
                    'border' => '#2b413b',
                    'header-bg' => '#121a18',
                    'bg-glow' => '#1b2b27',
                    'button-ink' => '#07100d',
                    'link' => '#8ddbc3',
                    'link-visited' => '#c8dd9f',
                    'header-line-top' => '#cfe7dd',
                    'header-line-mid' => '#5b8578',
                    'header-line-bottom' => '#15231f',
                    'shadow-rgb' => '3 8 7',
                    'overlay-rgb' => '7 10 12',
                    'overlay-ink' => '#eef6f2',
                    'lightbox-rgb' => '6 10 11',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 60,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'key' => 'qonos',
                'label' => "Qo'noS",
                'background_texture' => 'matte-carbon',
                'theme_background_asset_id' => null,
                'tokens' => json_encode([
                    'bg' => '#13090c',
                    'page-bg' => '#221416',
                    'card' => '#2f1c1f',
                    'ink' => '#f4e5dc',
                    'muted' => '#bb9a90',
                    'accent' => '#d89a33',
                    'border' => '#7b4146',
                    'header-bg' => '#1a0d10',
                    'bg-glow' => '#4a161c',
                    'button-ink' => '#fff3e7',
                    'link' => '#efb85a',
                    'link-visited' => '#d69479',
                    'header-line-top' => '#ffcf8f',
                    'header-line-mid' => '#ab2430',
                    'header-line-bottom' => '#260d10',
                    'shadow-rgb' => '16 5 6',
                    'overlay-rgb' => '20 8 9',
                    'overlay-ink' => '#fff1e8',
                    'lightbox-rgb' => '15 5 6',
                ], JSON_THROW_ON_ERROR),
                'sort_order' => 70,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('theme_definitions');
        Schema::dropIfExists('theme_background_assets');
    }
};
