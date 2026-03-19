<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

class ImageService
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public function allowedExtensions(): array
    {
        return self::ALLOWED_EXTENSIONS;
    }

    public function isAllowedFile(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), self::ALLOWED_EXTENSIONS, true);
    }

    public function processUpload(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $uuid = (string) Str::uuid();
        $originalStored = $uuid.'.'.$extension;

        $binary = file_get_contents($file->getRealPath());
        if ($binary === false) {
            throw new RuntimeException('Unable to read uploaded file');
        }

        $info = getimagesizefromstring($binary);
        if (! $info || empty($info['mime'])) {
            throw new RuntimeException('Unsupported image type');
        }

        $source = $this->createSourceResourceFromBinary($binary, (string) $info['mime']);
        if (! $source) {
            throw new RuntimeException('Cannot decode image');
        }

        $origWidth = (int) $info[0];
        $origHeight = (int) $info[1];

        [$thumbBinary, $thumbWidth, $thumbHeight, $thumbMime, $thumbExtension] = $this->writeResizedVariant($source, $origWidth, $origHeight, 420, 420, (string) $info['mime'], 82);
        [$displayBinary, $displayWidth, $displayHeight, $displayMime, $displayExtension] = $this->writeResizedVariant($source, $origWidth, $origHeight, 2200, 2200, (string) $info['mime'], 90);

        imagedestroy($source);

        return [
            'stored_filename' => $originalStored,
            'mime_type' => $info['mime'],
            'original_blob' => $binary,
            'width' => $origWidth,
            'height' => $origHeight,
            'filesize_bytes' => strlen($binary),
            'checksum' => hash('sha256', $binary),
            'metadata_json' => $this->extractMetadata($file->getRealPath(), $info['mime']),
            'variants' => [
                'thumb' => [
                    'stored_filename' => $uuid.'_thumb.'.$thumbExtension,
                    'mime_type' => $thumbMime,
                    'width' => $thumbWidth,
                    'height' => $thumbHeight,
                    'filesize_bytes' => strlen($thumbBinary),
                    'binary_blob' => $thumbBinary,
                ],
                'display' => [
                    'stored_filename' => $uuid.'_display.'.$displayExtension,
                    'mime_type' => $displayMime,
                    'width' => $displayWidth,
                    'height' => $displayHeight,
                    'filesize_bytes' => strlen($displayBinary),
                    'binary_blob' => $displayBinary,
                ],
            ],
        ];
    }

    private function writeResizedVariant($source, int $srcWidth, int $srcHeight, int $maxW, int $maxH, string $sourceMime, int $quality): array
    {
        $ratio = min($maxW / max(1, $srcWidth), $maxH / max(1, $srcHeight), 1);
        $newW = max(1, (int) round($srcWidth * $ratio));
        $newH = max(1, (int) round($srcHeight * $ratio));

        $canvas = imagecreatetruecolor($newW, $newH);
        if ($this->preservesTransparency($sourceMime)) {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $newW, $newH, $transparent);
        } else {
            $background = imagecolorallocate($canvas, 255, 255, 255);
            imagefilledrectangle($canvas, 0, 0, $newW, $newH, $background);
        }

        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newW, $newH, $srcWidth, $srcHeight);

        ob_start();
        if ($this->preservesTransparency($sourceMime)) {
            imagepng($canvas);
            $mime = 'image/png';
            $extension = 'png';
        } else {
            imagejpeg($canvas, null, $quality);
            $mime = 'image/jpeg';
            $extension = 'jpg';
        }
        $binary = (string) ob_get_clean();
        imagedestroy($canvas);

        return [$binary, $newW, $newH, $mime, $extension];
    }

    private function createSourceResourceFromBinary(string $binary, string $mime)
    {
        return match ($mime) {
            'image/jpeg', 'image/png', 'image/gif' => @imagecreatefromstring($binary),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromstring($binary) : false,
            default => false,
        };
    }

    private function preservesTransparency(string $mime): bool
    {
        return in_array($mime, ['image/png', 'image/gif', 'image/webp'], true);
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
