<?php

namespace App\Services\Image;

use App\Services\Storage\MediaStorageService;
use Illuminate\Http\UploadedFile;

/**
 * Image storage and processing coordinator.
 * Converts uploads to WebP via ImageOptimizationService before writing to B2 storage.
 */
class ImageService
{
    /**
     * Store an uploaded image or binary file in object storage (B2).
     *
     * The image is optimized in memory, auto-oriented, resized if needed,
     * and encoded to WebP before being persisted to Backblaze B2.
     *
     * @return array{path: string, mime: string, size: int, width: int, height: int, filename: string, variants: array}
     */
    public static function store(UploadedFile|string $file, string $directory = 'uploads', bool $withVariants = false): array
    {
        $optimizer = app(ImageOptimizationService::class);
        $optimized = $optimizer->optimize($file);

        $filename = $file instanceof UploadedFile ? $file->getClientOriginalName() : 'image.webp';
        $uniqueName = time() . '_' . bin2hex(random_bytes(8)) . '.' . $optimized['extension'];
        $path = trim($directory, '/') . '/' . $uniqueName;

        // Persist WebP / optimized file to B2
        app(MediaStorageService::class)->put($path, $optimized['data']);

        $variants = [];
        if ($withVariants && $optimized['is_converted']) {
            $generatedVariants = $optimizer->generateVariants($file);
            $basePathWithoutExt = trim($directory, '/') . '/' . pathinfo($uniqueName, PATHINFO_FILENAME);

            foreach ($generatedVariants as $variantName => $variantData) {
                $variantPath = "{$basePathWithoutExt}_{$variantName}.webp";
                app(MediaStorageService::class)->put($variantPath, $variantData['data']);
                $variants[$variantName] = $variantPath;
            }
        }

        return [
            'path' => $path,
            'mime' => $optimized['mime'],
            'size' => $optimized['size'],
            'width' => $optimized['width'],
            'height' => $optimized['height'],
            'filename' => $filename,
            'variants' => $variants,
        ];
    }

    /**
     * Store a base64-encoded image in object storage as WebP.
     *
     * @return array{path: string, mime: string, size: int, width: int, height: int, filename: string, variants: array}|null
     */
    public static function storeBase64(string $base64Data, string $directory = 'uploads', bool $withVariants = false): ?array
    {
        if (str_contains($base64Data, ',')) {
            $base64Data = substr($base64Data, strpos($base64Data, ',') + 1);
        }

        $decoded = base64_decode($base64Data, true);
        if ($decoded === false || $decoded === '') {
            return null;
        }

        return self::store($decoded, $directory, $withVariants);
    }

    /**
     * Generate hash for image data.
     */
    public static function generateHash(string $base64Data): string
    {
        return hash('sha256', $base64Data);
    }
}
