<?php

namespace App\Http\Controllers\Destination;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use App\Models\DestinationCategory;
use App\Models\DestinationPrice;
use App\Models\Feedback;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DestinationController extends Controller
{
    /**
     * Display a listing of destinations - API-first.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Destination::active()
            ->select([
                'id',
                'name',
                'slug',
                'city',
                'short_description',
                'rating',
                'review_count',
                'is_featured',
                'category_id',
            ])
            ->with([
                'primaryImage',
                'prices:id,destination_id,category,price,is_active',
                'category:id,name,slug',
            ]);

        if ($request->filled('category')) {
            $query->whereHas('category', function ($q) use ($request) {
                $q->where('slug', $request->category);
            });
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        if ($request->filled('min_price')) {
            $query->whereHas('prices', function ($q) use ($request) {
                $q->where('price', '>=', (int) $request->min_price);
            });
        }
        if ($request->filled('max_price')) {
            $query->whereHas('prices', function ($q) use ($request) {
                $q->where('price', '<=', (int) $request->max_price);
            });
        }

        if ($request->filled('facilities') && is_array($request->facilities)) {
            foreach ($request->facilities as $facility) {
                $query->whereJsonContains('facilities', $facility);
            }
        }

        $sort = $request->get('sort', 'popular');

        switch ($sort) {
            case 'newest':
                $query->latest('id');
                break;
            case 'rating':
                $query->orderByDesc('rating')->orderByDesc('id');
                break;
            case 'cheapest':
                $query->withMin('prices', 'price')->orderBy('prices_min_price', 'asc');
                break;
            case 'expensive':
                $query->withMax('prices', 'price')->orderBy('prices_max_price', 'desc');
                break;
            case 'popular':
            default:
                $query->orderByDesc('is_featured')->orderByDesc('rating')->orderByDesc('id');
                break;
        }

        $destinations = $query->paginate(12)->withQueryString();

        $destinations->getCollection()->transform(function ($d) {
            return [
                'id' => $d->id,
                'name' => $d->name,
                'slug' => $d->slug,
                'city' => $d->city,
                'short_description' => $d->short_description,
                'rating' => $d->rating ?? 0,
                'review_count' => $d->review_count ?? 0,
                'is_featured' => $d->is_featured,
                'primary_image_url' => $d->primary_image_url,
                'adult_price' => $d->adult_price ?? 0,
                'category' => $d->category ? [
                    'id' => $d->category->id,
                    'name' => $d->category->name,
                    'slug' => $d->category->slug,
                ] : null,
            ];
        });

        // Filter & metadata for page 1
        $page = $request->input('page', 1);

        if ((int) $page === 1) {
            $categories = Cache::remember('dest_cats_list', 600, function () {
                return DestinationCategory::withCount('destinations')->get();
            });

            $priceRange = Cache::remember('dest_price_range', 600, function () {
                return [
                    'min' => (int) (DestinationPrice::where('is_active', true)->min('price') ?? 0),
                    'max' => (int) (DestinationPrice::where('is_active', true)->max('price') ?? 1000000),
                ];
            });
            $minPrice = $priceRange['min'];
            $maxPrice = $priceRange['max'];

            $allFacilities = Cache::remember('dest_facilities_list', 600, function () {
                return Destination::active()
                    ->whereNotNull('facilities')
                    ->pluck('facilities')
                    ->flatten()
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            });

            $totalBookings = Cache::remember('total_bookings_count', 300, function () {
                return Booking::whereIn('status', ['confirmed', 'used'])->count();
            });

            $averageRating = Cache::remember('average_destination_rating', 300, function () {
                return round(Destination::active()->whereNotNull('rating')->avg('rating') ?? 4.8, 1);
            });
        } else {
            $categories = [];
            $minPrice = 0;
            $maxPrice = 0;
            $allFacilities = [];
            $totalBookings = null;
            $averageRating = null;
        }

        $filters = [
            'search' => $request->search,
            'category' => $request->category,
            'sort' => $request->sort ?? 'popular',
            'min_price' => $request->min_price,
            'max_price' => $request->max_price,
            'facilities' => $request->facilities,
        ];

        return response()->json(compact(
            'destinations',
            'categories',
            'minPrice',
            'maxPrice',
            'allFacilities',
            'filters',
            'totalBookings',
            'averageRating'
        ));
    }

    /**
     * Display the specified destination - API-first.
     */
    public function show(string $slug): JsonResponse
    {
        $destination = Destination::where('slug', $slug)
            ->active()
            ->with([
                'images',
                'prices',
                'category',
            ])
            ->firstOrFail();

        // Throttled / batched view counter (1 increment per session/IP per destination)
        $viewKey = 'viewed_dest:' . $destination->id . ':' . request()->ip();
        if (!Cache::has($viewKey)) {
            Cache::put($viewKey, true, 3600); // Throttle for 1 hour
            $destination->incrementEach([
                'visitor_count' => 1,
                'views_count' => 1,
            ]);
        }

        // Fast deterministic related destinations query (no ORDER BY RANDOM)
        $relatedDestinations = Destination::active()
            ->where('category_id', $destination->category_id)
            ->where('id', '!=', $destination->id)
            ->with(['primaryImage', 'category', 'prices'])
            ->orderByDesc('rating')
            ->orderByDesc('id')
            ->take(3)
            ->get();

        if ($relatedDestinations->count() < 3) {
            $more = Destination::active()
                ->where('id', '!=', $destination->id)
                ->whereNotIn('id', $relatedDestinations->pluck('id'))
                ->with(['primaryImage', 'category', 'prices'])
                ->orderByDesc('rating')
                ->take(3 - $relatedDestinations->count())
                ->get();
            $relatedDestinations = $relatedDestinations->merge($more);
        }

        return response()->json(compact('destination', 'relatedDestinations'));
    }

    /**
     * Store a newly created review - API-first.
     */
    public function storeReview(Request $request, string $slug): JsonResponse
    {
        $destination = Destination::where('slug', $slug)->active()->firstOrFail();

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|max:1000',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'images' => 'nullable|array|max:5',
        ]);

        $imagePaths = [];
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $image) {
                $path = app(MediaStorageService::class)->putFile('reviews', $image);
                $imagePaths[] = $path;
            }
        }

        $feedback = Feedback::create([
            'user_id' => auth()->id(),
            'destination_id' => $destination->id,
            'display_name' => auth()->user()->name,
            'subject' => 'Ulasan ' . $destination->name,
            'message' => $validated['message'],
            'rating' => $validated['rating'],
            'is_published' => true,
            'status' => 'read',
            'images' => !empty($imagePaths) ? $imagePaths : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ulasan berhasil dikirim!',
            'feedback' => $feedback,
        ], 201);
    }
}
