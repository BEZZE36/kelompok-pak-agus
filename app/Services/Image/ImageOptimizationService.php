<?php

namespace App\Services\Image;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * Centralized Image Optimization and WebP Conversion Service.
 *
 * All raster uploads (JPEG, JPG, PNG) are automatically corrected for EXIF orientation,
 * scaled to max bounds without upscaling, metadata stripped, and encoded to WebP.
 * Non-raster files (SVG, PDF) and animated GIFs are safely preserved.
 */
class ImageOptimizationService
{
    protected ImageManager $manager;

    public function __construct()
    {
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Determine if the file/data is an optimizable raster image (JPEG, PNG, WEBP, BMP).
     */
    public function isOptimizable(mixed $input): bool
    {
        $mime = $this->detectMime($input);

        return in_array($mime, [
            'image/jpeg',
            'image/jpg',
            'image/png',
            'image/webp',
            'image/bmp',
            'image/x-ms-bmp',
        ], true);
    }

    /**
     * Check if a GIF is animated.
     */
    public function isAnimatedGif(string $binaryData): bool
    {
        if (str_starts_with($binaryData, 'GIF87a') || str_starts_with($binaryData, 'GIF89a')) {
            return preg_match_all('#\x00\x21\xF9\x04.{4}\x00(\x2C|\x21)#s', $binaryData) > 1;
        }

        return false;
    }

    /**
     * Optimize an uploaded file or raw image binary data into WebP.
     *
     * @return array{
     *     data: string,
     *     mime: string,
     *     extension: string,
     *     width: int,
     *     height: int,
     *     size: int,
     *     is_converted: bool
     * }
     */
    public function optimize(mixed $input, ?int $maxWidth = null, ?int $maxHeight = null, ?int $quality = null): array
    {
        $rawBytes = $this->getBinaryData($input);
        $mime = $this->detectMimeFromBytes($rawBytes);

        $maxWidth = $maxWidth ?? (int) config('media.max_width', 1920);
        $maxHeight = $maxHeight ?? (int) config('media.max_height', 1920);
        $quality = $quality ?? (int) config('media.webp_quality', 82);

        // Preserve animated GIFs without converting to static WebP
        if ($mime === 'image/gif') {
            if ($this->isAnimatedGif($rawBytes)) {
                return [
                    'data' => $rawBytes,
                    'mime' => 'image/gif',
                    'extension' => 'gif',
                    'width' => 0,
                    'height' => 0,
                    'size' => strlen($rawBytes),
                    'is_converted' => false,
                ];
            }
        }

        // Preserve SVG / non-raster formats as-is
        if (in_array($mime, ['image/svg+xml', 'image/svg', 'application/pdf'], true)) {
            $ext = match ($mime) {
                'image/svg+xml', 'image/svg' => 'svg',
                'application/pdf' => 'pdf',
                default => 'bin',
            };

            return [
                'data' => $rawBytes,
                'mime' => $mime,
                'extension' => $ext,
                'width' => 0,
                'height' => 0,
                'size' => strlen($rawBytes),
                'is_converted' => false,
            ];
        }

        try {
            // Read image via Intervention Image v3
            $image = $this->manager->read($rawBytes);

            // Auto-correct EXIF orientation
            if (method_exists($image, 'autoOrientation')) {
                $image->autoOrientation();
            }

            // Scale down only if larger than maxWidth/maxHeight (no upscaling, maintain aspect ratio)
            $origWidth = $image->width();
            $origHeight = $image->height();

            if ($origWidth > $maxWidth || $origHeight > $maxHeight) {
                $image->scaleDown(width: $maxWidth, height: $maxHeight);
            }

            // Encode to WebP with configured quality (preserves PNG transparency automatically)
            $encoded = $image->toWebp(quality: $quality);
            $webpBytes = (string) $encoded;

            return [
                'data' => $webpBytes,
                'mime' => 'image/webp',
                'extension' => 'webp',
                'width' => $image->width(),
                'height' => $image->height(),
                'size' => strlen($webpBytes),
                'is_converted' => true,
            ];
        } catch (Throwable $e) {
            Log::warning('Image optimization fallback: ' . $e->getMessage());

            // If conversion fails, return original data safely
            return [
                'data' => $rawBytes,
                'mime' => $mime ?: 'application/octet-stream',
                'extension' => $this->extensionFromMime($mime),
                'width' => 0,
                'height' => 0,
                'size' => strlen($rawBytes),
                'is_converted' => false,
            ];
        }
    }

    /**
     * Generate responsive image variants (e.g. thumb: 360px, card: 720px, medium: 1200px).
     *
     * @return array<string, array{data: string, mime: string, extension: string, width: int, height: int, size: int}>
     */
    public function generateVariants(mixed $input, ?array $variantWidths = null, ?int $quality = null): array
    {
        $rawBytes = $this->getBinaryData($input);
        $variantWidths = $variantWidths ?? config('media.variants', [
            'thumb' => 360,
            'card' => 720,
            'medium' => 1200,
            'large' => 1920,
        ]);
        $quality = $quality ?? (int) config('media.webp_quality', 82);

        $results = [];

        try {
            $baseImage = $this->manager->read($rawBytes);
            if (method_exists($baseImage, 'autoOrientation')) {
                $baseImage->autoOrientation();
            }

            $origWidth = $baseImage->width();

            foreach ($variantWidths as $variantName => $targetWidth) {
                // Do not create variants larger than original width
                if ($targetWidth > $origWidth && $variantName !== 'thumb') {
                    continue;
                }

                $clone = clone $baseImage;
                $clone->scaleDown(width: $targetWidth);
                $encoded = $clone->toWebp(quality: $quality);
                $data = (string) $encoded;

                $results[$variantName] = [
                    'data' => $data,
                    'mime' => 'image/webp',
                    'extension' => 'webp',
                    'width' => $clone->width(),
                    'height' => $clone->height(),
                    'size' => strlen($data),
                ];
            }
        } catch (Throwable $e) {
            Log::warning('Variant generation failed: ' . $e->getMessage());
        }

        return $results;
    }

    /**
     * Optimize binary data directly.
     */
    public function optimizeFromData(string $imageData, ?int $maxWidth = null, ?int $maxHeight = null, ?int $quality = null): string
    {
        $result = $this->optimize($imageData, $maxWidth, $maxHeight, $quality);

        return $result['data'];
    }

    /**
     * Create a thumbnail binary.
     */
    public function createThumbnail(string $imageData, int $width = 360, int $height = 240, int $quality = 80): string
    {
        try {
            $image = $this->manager->read($imageData);
            $image->cover($width, $height);
            $encoded = $image->toWebp(quality: $quality);

            return (string) $encoded;
        } catch (Throwable $e) {
            Log::warning('Thumbnail generation failed: ' . $e->getMessage());

            return $imageData;
        }
    }

    /**
     * Extract raw binary data from various input types.
     */
    protected function getBinaryData(mixed $input): string
    {
        if ($input instanceof UploadedFile) {
            return (string) file_get_contents($input->getRealPath());
        }

        if (is_string($input)) {
            // Check if base64 data URL
            if (str_starts_with($input, 'data:image') && str_contains($input, ',')) {
                $base64 = substr($input, strpos($input, ',') + 1);
                $decoded = base64_decode($base64, true);
                if ($decoded !== false) {
                    return $decoded;
                }
            }

            return $input;
        }

        return '';
    }

    /**
     * Detect MIME type from input.
     */
    protected function detectMime(mixed $input): string
    {
        if ($input instanceof UploadedFile) {
            return $input->getMimeType() ?: $this->detectMimeFromBytes(file_get_contents($input->getRealPath()));
        }

        if (is_string($input)) {
            return $this->detectMimeFromBytes($this->getBinaryData($input));
        }

        return 'application/octet-stream';
    }

    /**
     * Detect MIME type from binary buffer.
     */
    protected function detectMimeFromBytes(string $bytes): string
    {
        if (empty($bytes)) {
            return 'application/octet-stream';
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->buffer($bytes);

        return $detected ?: 'application/octet-stream';
    }

    /**
     * Map MIME type to file extension.
     */
    protected function extensionFromMime(string $mime): string
    {
        return match ($mime) {
            'image/webp' => 'webp',
            'image/jpeg', 'image/jpg' => 'jpg',
            'image/png' => 'png',
            'image/gif' => 'gif',
            'image/svg+xml', 'image/svg' => 'svg',
            'application/pdf' => 'pdf',
            default => 'bin',
        };
    }
}
