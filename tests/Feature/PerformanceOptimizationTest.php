<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Services\Image\ImageOptimizationService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test ImageOptimizationService converts raster image to WebP.
     */
    public function test_image_optimization_converts_to_webp(): void
    {
        $optimizer = app(ImageOptimizationService::class);

        // Create a 200x200 truecolor PNG with alpha transparency
        $im = imagecreatetruecolor(200, 200);
        imagesavealpha($im, true);
        $transColor = imagecolorallocatealpha($im, 0, 0, 0, 127);
        imagefill($im, 0, 0, $transColor);
        $red = imagecolorallocate($im, 255, 0, 0);
        imagefilledrectangle($im, 20, 20, 180, 180, $red);

        ob_start();
        imagepng($im);
        $pngData = ob_get_clean();
        imagedestroy($im);

        $result = $optimizer->optimize($pngData);

        $this->assertTrue($result['is_converted']);
        $this->assertEquals('image/webp', $result['mime']);
        $this->assertEquals('webp', $result['extension']);
        $this->assertGreaterThan(0, $result['size']);
        $this->assertEquals(200, $result['width']);
        $this->assertEquals(200, $result['height']);

        // Verify WebP magic bytes (RIFF .... WEBP)
        $this->assertStringStartsWith('RIFF', $result['data']);
        $this->assertEquals('WEBP', substr($result['data'], 8, 4));
    }

    /**
     * Test responsive variants generation.
     */
    public function test_image_variants_generation(): void
    {
        $optimizer = app(ImageOptimizationService::class);

        $im = imagecreatetruecolor(1000, 800);
        $blue = imagecolorallocate($im, 0, 120, 220);
        imagefill($im, 0, 0, $blue);

        ob_start();
        imagejpeg($im, null, 90);
        $jpegData = ob_get_clean();
        imagedestroy($im);

        $variants = $optimizer->generateVariants($jpegData, [
            'thumb' => 200,
            'card' => 500,
        ]);

        $this->assertArrayHasKey('thumb', $variants);
        $this->assertArrayHasKey('card', $variants);
        $this->assertEquals(200, $variants['thumb']['width']);
        $this->assertEquals(500, $variants['card']['width']);
        $this->assertEquals('image/webp', $variants['thumb']['mime']);
    }

    /**
     * Test OptimizedQueries versioned cache invalidation.
     */
    public function test_optimized_queries_versioning(): void
    {
        $v1 = Destination::getModelVersion();
        $key1 = Destination::getOptimizedCacheKey('test_key');

        $this->assertStringContainsString("destination:v{$v1}:test_key", $key1);

        $v2 = Destination::incrementModelVersion();
        $key2 = Destination::getOptimizedCacheKey('test_key');

        $this->assertEquals($v1 + 1, $v2);
        $this->assertStringContainsString("destination:v{$v2}:test_key", $key2);
        $this->assertNotEquals($key1, $key2);
    }

    /**
     * Test public API endpoints response.
     */
    public function test_api_public_endpoints_performance(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->travelBack();

        $r1 = $this->getJson('/api/public/bootstrap');
        $r1->assertStatus(200);

        $r2 = $this->getJson('/api/home');
        $r2->assertStatus(200);

        $r3 = $this->getJson('/api/destinations');
        $r3->assertStatus(200);

        $r4 = $this->getJson('/api/explore/map');
        $r4->assertStatus(200);
    }
}
