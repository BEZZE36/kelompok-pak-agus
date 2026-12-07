<?php

namespace Tests\Feature;

use App\Models\Destination;
use App\Models\DestinationCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    /**
     * Home API returns homepage content sections.
     */
    public function test_home_api_returns_site_info(): void
    {
        $response = $this->getJson('/api/home');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'destinations',
                'galleries',
                'articles',
                'avgRating',
                'totalReviews',
            ]);
    }

    /**
     * Site info API returns configured site settings.
     */
    public function test_site_info_api_returns_settings(): void
    {
        $response = $this->getJson('/api/site-info');

        $response->assertStatus(200);

        $this->assertEquals(
            'TNLL Explore',
            $response->json('site_name'),
        );
    }

    /**
     * Destinations index returns a paginated list.
     */
    public function test_destinations_index_returns_list(): void
    {
        Destination::create([
            'name' => 'Pantai Tanjung Karang',
            'slug' => 'pantai-tanjung-karang',
            'description' => 'Pantai pasir putih',
            'address' => 'Jl. Pantai No. 1',
            'city' => 'Palu',
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/destinations');

        $response->assertStatus(200);
        $this->assertNotEmpty($response->json('destinations.data'));
    }

    /**
     * Destination detail is reachable via slug.
     */
    public function test_destination_detail_returns_by_slug(): void
    {
        $destination = Destination::create([
            'name' => 'Air Terjun Salena',
            'slug' => 'air-terjun-salena',
            'description' => 'Air terjun indah',
            'address' => 'Jl. Air Terjun No. 2',
            'city' => 'Palu',
            'is_active' => true,
        ]);

        $response = $this->getJson("/api/destinations/{$destination->slug}");

        $response->assertStatus(200)
            ->assertJsonPath('destination.name', 'Air Terjun Salena');
    }

    /**
     * Explore map API returns map markers payload.
     */
    public function test_explore_map_api_returns_markers(): void
    {
        Destination::create([
            'name' => 'Danau Lindu',
            'slug' => 'danau-lindu',
            'description' => 'Danau pegunungan',
            'address' => 'Jl. Danau No. 3',
            'city' => 'Sigi',
            'latitude' => -1.25,
            'longitude' => 119.85,
            'is_active' => true,
        ]);

        $response = $this->getJson('/api/explore/map');

        $response->assertStatus(200);
    }

    /**
     * Public bootstrap returns layout state without session middleware.
     */
    public function test_public_bootstrap_returns_layout_state(): void
    {
        $response = $this->getJson('/api/public/bootstrap');

        $response->assertStatus(200);
    }

    /**
     * Announcements API returns public announcements payload.
     */
    public function test_public_announcements_returns_payload(): void
    {
        $response = $this->getJson('/api/announcements/public');

        $response->assertStatus(200);
    }
}
