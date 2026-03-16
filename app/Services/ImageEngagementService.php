<?php

namespace App\Services;

use App\Models\Image;
use App\Models\StarRating;
use Illuminate\Support\Facades\DB;

class ImageEngagementService
{
    public function incrementViewCount(Image $image): int
    {
        $payload = is_array($image->metadata_json) ? $image->metadata_json : [];
        $tracking = is_array($payload['_bluehour'] ?? null) ? $payload['_bluehour'] : [];
        $viewCount = max(0, (int) ($tracking['view_count'] ?? 0)) + 1;

        $tracking['view_count'] = $viewCount;
        $tracking['last_viewed_at'] = now()->toIso8601String();
        $payload['_bluehour'] = $tracking;

        DB::table('images')
            ->where('uuid_v7', $image->uuid_v7)
            ->update([
                'metadata_json' => json_encode($payload, JSON_THROW_ON_ERROR),
            ]);

        $image->metadata_json = $payload;

        return $viewCount;
    }

    /**
     * @return array{average:?float,count:int,stars:string}
     */
    public function ratingSummary(Image $image): array
    {
        $summary = StarRating::query()
            ->where('image_uuid_v7', $image->uuid_v7)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as count_rating')
            ->first();

        $count = (int) ($summary->count_rating ?? 0);
        $average = $count > 0 ? round((float) $summary->avg_rating, 2) : null;

        return [
            'average' => $average,
            'count' => $count,
            'stars' => $this->starGlyphs($average),
        ];
    }

    public function starGlyphs(?float $average): string
    {
        if ($average === null) {
            return 'No public rating yet';
        }

        $filledStars = max(0, min(5, (int) round($average)));

        return str_repeat('★', $filledStars).str_repeat('☆', 5 - $filledStars);
    }
}
