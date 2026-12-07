<?php

namespace App\Http\Controllers\Content;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\DestinationCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ExploreController extends Controller
{
    /**
     * Display the interactive map - API-first.
     * Lightweight payload with bounding-box support and caching.
     */
    public function index(Request $request): JsonResponse
    {
        $hasBoundingBox = $request->filled(['north', 'south', 'east', 'west']);

        // Base query
        $query = Destination::active()
            ->select([
                'id',
                'name',
                'slug',
                'city',
                'short_description',
                'latitude',
                'longitude',
                'rating',
                'category_id',
                'google_maps_embed',
            ])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->with([
                'category:id,name,icon',
                'primaryImage',
            ]);

        // Viewport bounding box filter if provided by map viewport
        if ($hasBoundingBox) {
            $north = (float) $request->input('north');
            $south = (float) $request->input('south');
            $east = (float) $request->input('east');
            $west = (float) $request->input('west');

            $query->whereBetween('latitude', [min($south, $north), max($south, $north)])
                  ->whereBetween('longitude', [min($west, $east), max($west, $east)]);

            $destinations = $query->get()->map(fn($d) => $this->formatMarker($d));
        } else {
            // Cache full markers dataset
            $destinations = Cache::remember('explore_map_destinations', 600, function () use ($query) {
                return $query->get()->map(fn($d) => $this->formatMarker($d))->all();
            });
        }

        $categories = Cache::remember('explore_map_categories', 600, function () {
            return DestinationCategory::whereHas('destinations', function ($q) {
                $q->active()->whereNotNull('latitude')->whereNotNull('longitude');
            })->get(['id', 'name', 'icon']);
        });

        return response()->json(compact('destinations', 'categories'));
    }

    /**
     * Format minimal destination marker payload for map.
     */
    private function formatMarker(Destination $d): array
    {
        return [
            'id' => $d->id,
            'name' => $d->name,
            'slug' => $d->slug,
            'city' => $d->city,
            'short_description' => $d->short_description,
            'lat' => (float) $d->latitude,
            'lng' => (float) $d->longitude,
            'image' => $d->primary_image_url,
            'rating' => $d->rating ?? 0,
            'category' => $d->category?->name ?? 'Umum',
            'category_id' => $d->category_id,
            'icon' => $d->category?->icon ?? '📍',
            'google_maps_embed' => $d->google_maps_embed,
        ];
    }
}
