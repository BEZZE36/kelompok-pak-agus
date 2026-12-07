<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\GalleryCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeApiRegressionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Regression: the home gallery query must not reference a
     * non-existent "category_id" column on the galleries table.
     *
     * Production logs showed 10x: column "category_id" does not exist
     * (SQLSTATE 42703) from the /api/home galleries query — the query
     * must select via the category relation (gallery_category_id).
     */
    public function test_home_api_galleries_query_with_categories(): void
    {
        $category = GalleryCategory::create([
            'name' => 'Landscape',
            'slug' => 'landscape',
        ]);

        Gallery::create([
            'title' => 'Sunrise Nokilalaki',
            'slug' => 'sunrise-nokilalaki',
            'description' => 'Indah',
            'category' => 'Landscape',
            'location' => 'Sigi',
            'image_path' => 'galleries/sunrise.jpg',
            'is_active' => true,
            'gallery_category_id' => $category->id,
        ]);

        $response = $this->getJson('/api/home');

        $response->assertStatus(200);

        // The gallery appears with its category name, no SQL error.
        $galleries = $response->json('galleries');

        $this->assertNotEmpty($galleries);
        $this->assertEquals('Sunrise Nokilalaki', $galleries[0]['title']);
        $this->assertEquals('Landscape', $galleries[0]['category']);
    }

    /**
     * Home API works with empty galleries table (no categories seeded).
     */
    public function test_home_api_with_empty_galleries(): void
    {
        $this->getJson('/api/home')
            ->assertStatus(200)
            ->assertJsonPath('galleries', []);
    }
}
