<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class AvatarService
{
    public function normalizeEmail(?string $email): string
    {
        return Str::lower(trim((string) $email));
    }

    public function gravatarDefaultUrl(string $email, int $size = 240): string
    {
        $hash = md5($this->normalizeEmail($email));

        return "https://www.gravatar.com/avatar/{$hash}?s={$size}&d=mp";
    }

    public function gravatarCandidates(string $email): array
    {
        $email = $this->normalizeEmail($email);
        if ($email === '') {
            return [];
        }

        $hash = md5($email);
        $candidates = [
            [
                'label' => 'Primary Gravatar',
                'url' => $this->gravatarDefaultUrl($email),
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->timeout(3)
                ->get("https://www.gravatar.com/{$hash}.json");

            if ($response->ok()) {
                $entry = data_get($response->json(), 'entry.0', []);
                if (is_array($entry)) {
                    $thumbnail = data_get($entry, 'thumbnailUrl');
                    if (is_string($thumbnail) && $thumbnail !== '') {
                        $candidates[] = ['label' => 'Profile Thumbnail', 'url' => $thumbnail];
                    }

                    $photos = data_get($entry, 'photos', []);
                    if (is_array($photos)) {
                        foreach ($photos as $index => $photo) {
                            $url = is_array($photo) ? (string) ($photo['value'] ?? '') : '';
                            if ($url === '') {
                                continue;
                            }

                            $type = is_array($photo) ? (string) ($photo['type'] ?? '') : '';
                            $label = $type !== ''
                                ? 'Profile Photo ('.$type.')'
                                : 'Profile Photo #'.($index + 1);
                            $candidates[] = ['label' => $label, 'url' => $url];
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // Gravatar profile fetch is optional and should not block account settings.
        }

        $deduped = [];
        foreach ($candidates as $candidate) {
            $url = trim((string) ($candidate['url'] ?? ''));
            if ($url === '' || isset($deduped[$url])) {
                continue;
            }

            $deduped[$url] = [
                'label' => (string) ($candidate['label'] ?? 'Gravatar'),
                'url' => $url,
            ];
        }

        return array_values($deduped);
    }
}
