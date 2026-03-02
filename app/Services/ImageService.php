<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageService
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function isAllowedFile(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), self::ALLOWED_EXTENSIONS, true);
    }

    public function processUpload(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $uuid = (string) Str::uuid();
        $originalStored = $uuid.'.'.$extension;

        $disk = Storage::disk('local');
        foreach (['original', 'thumb', 'display'] as $folder) {
            if (! $disk->exists($folder)) {
                $disk->makeDirectory($folder);
            }
        }

        $binary = file_get_contents($file->getRealPath());
        if ($binary === false) {
            throw new RuntimeException('Unable to read uploaded file');
        }

        $disk->put('original/'.$originalStored, $binary);
        $originalPath = $disk->path('original/'.$originalStored);

        $info = getimagesize($originalPath);
        if (! $info || empty($info['mime'])) {
            $disk->delete('original/'.$originalStored);
            throw new RuntimeException('Unsupported image type');
        }

        $source = $this->createSourceResource($originalPath, $info['mime']);
        if (! $source) {
            $disk->delete('original/'.$originalStored);
            throw new RuntimeException('Cannot decode image');
        }

        $origWidth = (int) $info[0];
        $origHeight = (int) $info[1];

        $thumbPath = $disk->path('thumb/'.$uuid.'_thumb.jpg');
        [$thumbWidth, $thumbHeight] = $this->writeResizedJpeg($source, $origWidth, $origHeight, 420, 420, $thumbPath, 82);

        $displayPath = $disk->path('display/'.$uuid.'_display.jpg');
        [$displayWidth, $displayHeight] = $this->writeResizedJpeg($source, $origWidth, $origHeight, 2200, 2200, $displayPath, 90);

        imagedestroy($source);

        return [
            'stored_filename' => $originalStored,
            'mime_type' => $info['mime'],
            'width' => $origWidth,
            'height' => $origHeight,
            'filesize_bytes' => filesize($originalPath) ?: 0,
            'checksum' => hash_file('sha256', $originalPath) ?: '',
            'metadata_json' => $this->extractMetadata($originalPath, $info['mime']),
            'variants' => [
                'thumb' => [
                    'stored_filename' => $uuid.'_thumb.jpg',
                    'width' => $thumbWidth,
                    'height' => $thumbHeight,
                    'filesize_bytes' => filesize($thumbPath) ?: 0,
                ],
                'display' => [
                    'stored_filename' => $uuid.'_display.jpg',
                    'width' => $displayWidth,
                    'height' => $displayHeight,
                    'filesize_bytes' => filesize($displayPath) ?: 0,
                ],
            ],
        ];
    }

    private function writeResizedJpeg($source, int $srcWidth, int $srcHeight, int $maxW, int $maxH, string $outputPath, int $quality): array
    {
        $ratio = min($maxW / max(1, $srcWidth), $maxH / max(1, $srcHeight), 1);
        $newW = max(1, (int) round($srcWidth * $ratio));
        $newH = max(1, (int) round($srcHeight * $ratio));

        $canvas = imagecreatetruecolor($newW, $newH);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $srcWidth, $srcHeight);
        imagejpeg($canvas, $outputPath, $quality);
        imagedestroy($canvas);

        return [$newW, $newH];
    }

    private function createSourceResource(string $path, string $mime)
    {
        return match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/gif' => @imagecreatefromgif($path),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            default => false,
        };
    }

    private function extractMetadata(string $path, string $mime): array
    {
        $metadata = [];

        $useExifTool = filter_var(env('ENABLE_EXIFTOOL', false), FILTER_VALIDATE_BOOL);
        if ($useExifTool && function_exists('shell_exec')) {
            $cmd = 'exiftool -j '.escapeshellarg($path).' 2>/dev/null';
            $output = shell_exec($cmd);
            if ($output) {
                $decoded = json_decode($output, true);
                if (is_array($decoded) && isset($decoded[0]) && is_array($decoded[0])) {
                    unset($decoded[0]['SourceFile']);
                    foreach ($decoded[0] as $key => $value) {
                        $metadata[(string) $key] = $this->scalarizeValue($value);
                    }

                    return $metadata;
                }
            }
        }

        if (function_exists('exif_read_data') && in_array($mime, ['image/jpeg', 'image/tiff'], true)) {
            $raw = @exif_read_data($path, null, true, false);
            if (is_array($raw)) {
                foreach ($raw as $section => $values) {
                    if (! is_array($values)) {
                        continue;
                    }

                    foreach ($values as $key => $value) {
                        $metadata[(string) $key] = $this->scalarizeValue($value);
                    }
                }
            }
        }

        $info = getimagesize($path);
        if ($info) {
            $metadata['ImageWidth'] = (int) $info[0];
            $metadata['ImageHeight'] = (int) $info[1];
        }

        return $metadata;
    }

    private function scalarizeValue(mixed $value): string|int|float|bool|null
    {
        if (is_scalar($value) || $value === null) {
            return $value;
        }

        if (is_array($value)) {
            return json_encode($value, JSON_UNESCAPED_SLASHES) ?: '';
        }

        return (string) $value;
    }
}
