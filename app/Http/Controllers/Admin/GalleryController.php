<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Models\GalleryMedia;
use App\Models\Destination;
use App\Services\Admin\GalleryService;
use App\Services\Notification\NotificationService;
use App\Services\Notification\PushNotificationService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;

class GalleryController extends Controller
{
    protected GalleryService $galleryService;
    protected NotificationService $notificationService;
    protected PushNotificationService $pushNotificationService;
    protected MediaStorageService $mediaStorage;

    public function __construct(
        GalleryService $galleryService,
        NotificationService $notificationService,
        PushNotificationService $pushNotificationService,
        MediaStorageService $mediaStorage
    ) {
        $this->galleryService = $galleryService;
        $this->notificationService = $notificationService;
        $this->pushNotificationService = $pushNotificationService;
        $this->mediaStorage = $mediaStorage;
    }

    public function dashboard(Request $request)
    {
        // For browser navigation, return app shell
        if (!$request->wantsJson() && !$request->ajax()) {
            return view('app');
        }

        $period = $request->get('period');
        $reqStart = $request->get('start_date');
        $reqEnd = $request->get('end_date');

        // Handle preset periods and custom date ranges
        if ($period === 'today') {
            $startDate = now()->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = 'Hari Ini';
        } elseif ($period === '7days') {
            $startDate = now()->subDays(6)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '7 Hari Terakhir';
        } elseif ($period === '30days') {
            $startDate = now()->subDays(29)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '30 Hari Terakhir';
        } elseif ($period === 'this_month') {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfDay();
            $periodLabel = 'Bulan Ini';
        } elseif ($period === 'last_month') {
            $startDate = now()->subMonth()->startOfMonth();
            $endDate = now()->subMonth()->endOfMonth();
            $periodLabel = 'Bulan Lalu';
        } elseif ($reqStart && $reqEnd) {
            $startDate = \Carbon\Carbon::parse($reqStart)->startOfDay();
            $endDate = \Carbon\Carbon::parse($reqEnd)->endOfDay();
            $periodLabel = $startDate->translatedFormat('d M') . ' - ' . $endDate->translatedFormat('d M');
            if ($startDate->isSameDay($endDate)) {
                $periodLabel = $startDate->translatedFormat('d M Y');
            }
        } else {
            // Default to 30 days
            $startDate = now()->subDays(29)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '30 Hari Terakhir';
        }

        $stats = [
            'total' => Gallery::count(),
            'published' => Gallery::where('is_active', true)->count(),
            'draft' => Gallery::where('is_active', false)->count(),
            'featured' => Gallery::where('is_featured', true)->count(),
            'total_views' => Gallery::sum('view_count'),
            'total_likes' => \DB::table('gallery_likes')->count(),
            'total_images' => GalleryMedia::count(),
        ];

        // Generate chart data for the period
        $viewsChart = ['labels' => [], 'data' => []];
        $chartPeriod = \Carbon\CarbonPeriod::create($startDate, $endDate);
        foreach ($chartPeriod as $date) {
            $viewsChart['labels'][] = $date->format('d M');
            $viewsChart['data'][] = Gallery::whereDate('created_at', $date->toDateString())->sum('view_count');
        }

        $topAlbums = Gallery::orderBy('view_count', 'desc')
            ->take(10)
            ->get()
            ->map(fn($g) => [
                'id' => $g->id,
                'title' => $g->title,
                'views_count' => $g->view_count ?? 0,
            ]);

        $recentAlbums = Gallery::with('media')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($g) => [
                'id' => $g->id,
                'title' => $g->title,
                'cover_url' => $g->cover_url,
                'images_count' => $g->media->count(),
                'is_featured' => $g->is_featured,
            ]);

        return response()->json([
            'stats' => $stats,
            'viewsChart' => $viewsChart,
            'topAlbums' => $topAlbums,
            'recentAlbums' => $recentAlbums,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
        ]);
    }

    public function index(Request $request)
    {
        $query = Gallery::select([
            'id',
            'title',
            'slug',
            'location',
            'image_path',
            'type',
            'destination_id',
            'is_active',
            'is_featured',
            'sort_order',
            'created_at',
        ])->with([
            'destination:id,name',
            'media:id,gallery_id,type,image_path,video_url',
        ]);

        if ($request->filled('search')) {
            $query->where('title', 'ilike', '%' . $request->search . '%');
        }

        if ($request->filled('destination')) {
            $query->where('destination_id', $request->destination);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $galleries = $query->ordered()->paginate($perPage)->withQueryString();
        $galleries->getCollection()->transform(fn($g) => [
            'id' => $g->id,
            'title' => $g->title,
            'location' => $g->location,
            'cover_url' => $g->cover_url,
            'is_active' => $g->is_active,
            'is_featured' => $g->is_featured,
            'has_video' => $g->media->where('type', 'video')->count() > 0,
            'media_count' => $g->media->count(),
            'destination' => $g->destination ? ['id' => $g->destination->id, 'name' => $g->destination->name] : null,
        ]);

        $destinations = \Illuminate\Support\Facades\Cache::remember('admin_gallery_destinations', 300, function () {
            return Destination::active()->orderBy('name')->get(['id', 'name']);
        });

        return response()->json([
            'galleries' => $galleries,
            'destinations' => $destinations,
            'filters' => $request->only(['search', 'destination', 'status']),
        ]);
    }

    public function create()
    {
        $destinations = Destination::active()->orderBy('name')->get(['id', 'name']);
        $categories = \App\Models\GalleryCategory::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return response()->json([
            'destinations' => $destinations,
            'categories' => $categories,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'gallery_category_id' => 'nullable|exists:gallery_categories,id',
            'location' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'cover_image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'video_urls' => 'nullable|array',
            'video_urls.*' => 'nullable|url',
            'destination_id' => 'nullable|exists:destinations,id',
            'tags' => 'nullable|string',
            'capture_date' => 'nullable|date',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'meta_title' => 'nullable|string|max:70',
            'meta_description' => 'nullable|string|max:170',
            'meta_keywords' => 'nullable|string|max:255',
        ]);

        $gallery = $this->galleryService->createGallery($validated, $request);

        // Send notifications if active
        if ($gallery->is_active) {
            $url = route('gallery.show', $gallery->slug);
            $this->notificationService->notifyNewGallery(
                $gallery->title,
                $gallery->description ?? '',
                $url
            );
            $this->pushNotificationService->notifyNewGallery(
                $gallery->title,
                $gallery->description ?? '',
                $url
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Album galeri berhasil ditambahkan.',
            'gallery' => $gallery
        ], 201);
    }

    public function edit(Gallery $gallery)
    {
        $gallery->load('media');
        $destinations = Destination::active()->orderBy('name')->get(['id', 'name']);
        $categories = \App\Models\GalleryCategory::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $galleryData = [
            'id' => $gallery->id,
            'title' => $gallery->title,
            'gallery_category_id' => $gallery->gallery_category_id,
            'location' => $gallery->location,
            'description' => $gallery->description,
            'capture_date' => optional($gallery->capture_date)->format('Y-m-d'),
            'destination_id' => $gallery->destination_id,
            'tags' => $gallery->tags ?? [],
            'is_active' => $gallery->is_active,
            'is_featured' => $gallery->is_featured,
            'cover_url' => $gallery->cover_url,
            'video_urls' => $gallery->video_urls ?? [],
            'meta_title' => $gallery->meta_title,
            'meta_description' => $gallery->meta_description,
            'meta_keywords' => $gallery->meta_keywords,
            'media' => $gallery->media->map(fn($m) => [
                'id' => $m->id,
                'type' => $m->type,
                'file_url' => $m->url,
                'thumbnail_url' => $m->url,
            ])->toArray(),
        ];

        return response()->json([
            'gallery' => $galleryData,
            'destinations' => $destinations,
            'categories' => $categories,
        ]);
    }

    public function showData(Gallery $gallery)
    {
        $gallery->load(['media', 'category', 'destination']);

        $galleryData = [
            'id' => $gallery->id,
            'title' => $gallery->title,
            'slug' => $gallery->slug,
            'location' => $gallery->location,
            'description' => $gallery->description,
            'capture_date' => $gallery->capture_date,
            'is_active' => $gallery->is_active,
            'is_featured' => $gallery->is_featured,
            'view_count' => $gallery->view_count ?? 0,
            'cover_url' => $gallery->cover_url,
            'video_urls' => $gallery->video_urls ?? [],
            'tags' => $gallery->tags ?? [],
            'category' => $gallery->category ? ['id' => $gallery->category->id, 'name' => $gallery->category->name] : null,
            'destination' => $gallery->destination ? ['id' => $gallery->destination->id, 'name' => $gallery->destination->name] : null,
            'media_count' => $gallery->media->count(),
            'media' => $gallery->media->map(fn($m) => [
                'id' => $m->id,
                'type' => $m->type,
                'file_url' => $m->url,
                'thumbnail_url' => $m->url,
            ])->toArray(),
            'created_at' => $gallery->created_at,
            'updated_at' => $gallery->updated_at,
        ];

        return response()->json(['gallery' => $galleryData]);
    }

    public function update(Request $request, Gallery $gallery)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'gallery_category_id' => 'nullable|exists:gallery_categories,id',
            'location' => 'nullable|string|max:100',
            'description' => 'nullable|string',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'images' => 'nullable|array',
            'images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'video_urls' => 'nullable|array',
            'video_urls.*' => 'nullable|url',
            'destination_id' => 'nullable|exists:destinations,id',
            'tags' => 'nullable|string',
            'capture_date' => 'nullable|date',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'meta_title' => 'nullable|string|max:70',
            'meta_description' => 'nullable|string|max:170',
            'meta_keywords' => 'nullable|string|max:255',
        ]);

        $this->galleryService->updateGallery($gallery, $validated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Album galeri berhasil diperbarui.',
            'gallery' => $gallery->fresh()
        ]);
    }

    public function destroyMedia(GalleryMedia $media)
    {
        $this->mediaStorage->delete($media->image_path);
        $media->delete();

        return response()->json([
            'success' => true,
            'message' => 'Media berhasil dihapus.'
        ]);
    }

    public function bulkDeleteMedia(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:gallery_media,id',
        ]);

        $mediaItems = GalleryMedia::whereIn('id', $request->ids)->get();

        foreach ($mediaItems as $media) {
            $this->mediaStorage->delete($media->image_path);
            $media->delete();
        }

        $count = $mediaItems->count();

        return response()->json([
            'success' => true,
            'message' => "{$count} media berhasil dihapus.",
        ]);
    }

    public function destroy(Gallery $gallery)
    {
        foreach ($gallery->media as $media) {
            $this->mediaStorage->delete($media->image_path);
        }
        $this->mediaStorage->delete($gallery->image_path);

        $gallery->media()->delete();
        $gallery->delete();

        return response()->json([
            'success' => true,
            'message' => 'Album galeri berhasil dihapus.'
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:galleries,id',
        ]);

        $count = 0;
        foreach ($request->ids as $id) {
            $gallery = Gallery::find($id);
            if ($gallery) {
                foreach ($gallery->media as $media) {
                    $this->mediaStorage->delete($media->image_path);
                }
                $this->mediaStorage->delete($gallery->image_path);

                $gallery->media()->delete();
                $gallery->delete();
                $count++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "{$count} album berhasil dihapus.",
        ]);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*' => 'exists:galleries,id',
        ]);

        foreach ($request->order as $index => $id) {
            Gallery::where('id', $id)->update(['sort_order' => $index]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Urutan album berhasil diperbarui.',
        ]);
    }

    public function cropMedia(Request $request, GalleryMedia $media)
    {
        $request->validate(['image_data' => 'required|string']);

        $success = $this->galleryService->cropMedia($media, $request->image_data);

        if ($success) {
            return response()->json([
                'success' => true,
                'message' => 'Gambar berhasil di-crop dan disimpan.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Format gambar tidak valid.',
        ], 400);
    }

    public function toggleActive(Gallery $gallery)
    {
        $gallery->update(['is_active' => !$gallery->is_active]);

        return response()->json([
            'success' => true,
            'is_active' => $gallery->is_active,
            'message' => $gallery->is_active ? 'Album diaktifkan.' : 'Album dinonaktifkan.',
        ]);
    }

    public function toggleFeatured(Gallery $gallery)
    {
        $gallery->update(['is_featured' => !$gallery->is_featured]);

        return response()->json([
            'success' => true,
            'is_featured' => $gallery->is_featured,
            'message' => $gallery->is_featured ? 'Album dijadikan unggulan.' : 'Album dihapus dari unggulan.',
        ]);
    }

    public function duplicate(Gallery $gallery)
    {
        $newGallery = $this->galleryService->duplicateGallery($gallery);

        return response()->json([
            'success' => true,
            'message' => 'Album berhasil diduplikasi.',
            'redirect' => route('admin.gallery.edit', $newGallery),
        ]);
    }

    public function preview(Gallery $gallery)
    {
        $gallery->load(['destination', 'category', 'media']);

        $galleryData = [
            'id' => $gallery->id,
            'title' => $gallery->title,
            'slug' => $gallery->slug,
            'location' => $gallery->location,
            'description' => $gallery->description,
            'is_active' => $gallery->is_active,
            'is_featured' => $gallery->is_featured,
            'view_count' => $gallery->view_count ?? 0,
            'image_url' => $gallery->cover_url,
            'category' => $gallery->category ? ['id' => $gallery->category->id, 'name' => $gallery->category->name] : null,
            'destination' => $gallery->destination ? ['id' => $gallery->destination->id, 'name' => $gallery->destination->name] : null,
            'tags' => $gallery->tags ?? [],
            'meta_title' => $gallery->meta_title,
            'meta_description' => $gallery->meta_description,
            'meta_keywords' => $gallery->meta_keywords,
            'created_at' => $gallery->created_at,
            'updated_at' => $gallery->updated_at,
            'media' => $gallery->media->map(fn($m) => [
                'id' => $m->id,
                'type' => $m->type,
                'image_url' => $m->url,
                'alt_text' => $m->alt_text ?? $gallery->title,
            ])->toArray(),
        ];

        return response()->json(['gallery' => $galleryData]);
    }
}
