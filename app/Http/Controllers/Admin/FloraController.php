<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Flora;
use App\Models\FloraImage;
use App\Services\Admin\FloraService;
use App\Services\Notification\NotificationService;
use App\Services\Notification\PushNotificationService;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;

class FloraController extends Controller
{
    protected FloraService $floraService;
    protected NotificationService $notificationService;
    protected PushNotificationService $pushNotificationService;

    public function __construct(
        FloraService $floraService,
        NotificationService $notificationService,
        PushNotificationService $pushNotificationService
    ) {
        $this->floraService = $floraService;
        $this->notificationService = $notificationService;
        $this->pushNotificationService = $pushNotificationService;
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
            'total' => Flora::count(),
            'published' => Flora::where('is_active', true)->count(),
            'draft' => Flora::where('is_active', false)->count(),
            'featured' => Flora::where('is_featured', true)->count(),
            'endangered' => Flora::where('category', 'langka')->count(),
            'endemic' => Flora::where('category', 'endemik')->count(),
            'total_views' => Flora::sum('view_count'),
            'total_comments' => \App\Models\FloraComment::count(),
        ];

        // Generate chart data for the period
        $viewsChart = ['labels' => [], 'data' => []];
        $chartPeriod = \Carbon\CarbonPeriod::create($startDate, $endDate);
        foreach ($chartPeriod as $date) {
            $viewsChart['labels'][] = $date->format('d M');
            $viewsChart['data'][] = Flora::whereDate('created_at', $date->toDateString())->sum('view_count');
        }

        $topFlora = Flora::orderBy('view_count', 'desc')
            ->take(10)
            ->get()
            ->map(fn($f) => [
                'id' => $f->id,
                'name' => $f->name,
                'category' => $f->category,
                'views_count' => $f->view_count,
            ]);

        $recentFlora = Flora::latest()
            ->take(8)
            ->get()
            ->map(fn($f) => [
                'id' => $f->id,
                'name' => $f->name,
                'scientific_name' => $f->scientific_name,
                'category' => $f->category,
                'image_url' => $f->image_url,
                'is_featured' => $f->is_featured,
            ]);

        return response()->json([
            'stats' => $stats,
            'viewsChart' => $viewsChart,
            'topFlora' => $topFlora,
            'recentFlora' => $recentFlora,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
        ]);
    }

    public function index(Request $request)
    {
        $query = Flora::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'ilike', '%' . $request->search . '%')
                    ->orWhere('local_name', 'ilike', '%' . $request->search . '%')
                    ->orWhere('scientific_name', 'ilike', '%' . $request->search . '%');
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $flora = $query->select([
            'id',
            'name',
            'slug',
            'scientific_name',
            'local_name',
            'category',
            'conservation_status',
            'is_featured',
            'is_active',
            'image_path',
            'sort_order',
            'created_at',
        ])->with('images:id,flora_id,image_path,is_primary,sort_order')
          ->ordered()
          ->paginate($perPage)
          ->withQueryString();

        $filters = ['search' => request()->search, 'category' => request()->category, 'status' => request()->status];
        $categories = Flora::CATEGORIES;

        // Only load stats on first page (skip on pagination for performance)
        $page = $request->input('page', 1);
        if ($page == 1) {
            $totalFlora = Flora::count();
            $activeFlora = Flora::where('is_active', true)->count();
            $featuredFlora = Flora::where('is_featured', true)->count();
            $inactiveFlora = Flora::where('is_active', false)->count();
        } else {
            $totalFlora = null;
            $activeFlora = null;
            $featuredFlora = null;
            $inactiveFlora = null;
        }

        return response()->json(compact('flora', 'totalFlora', 'activeFlora', 'featuredFlora', 'inactiveFlora', 'filters', 'categories'));
    }

    public function create()
    {
        $categories = Flora::CATEGORIES;
        $conservationStatuses = Flora::CONSERVATION_STATUSES;

        return response()->json(compact('categories', 'conservationStatuses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:flora,slug',
            'local_name' => 'nullable|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'category' => 'required|in:umum,langka,endemik',
            'conservation_status' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'is_featured' => 'nullable',
            'is_active' => 'nullable',
            'gallery' => 'nullable|array',
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $flora = $this->floraService->createFlora($validated, $request);

        if ($flora->is_active) {
            $url = route('flora.show', $flora->slug);
            $this->notificationService->notifyNewFlora(
                $flora->name,
                $flora->description ?? '',
                $url
            );
            $this->pushNotificationService->notifyNewFlora(
                $flora->name,
                $flora->description ?? '',
                $url
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Flora berhasil ditambahkan.',
            'flora' => $flora
        ], 201);
    }

    public function editData(Flora $flora)
    {
        $flora->load('images');
        $categories = Flora::CATEGORIES;
        $conservationStatuses = Flora::CONSERVATION_STATUSES;

        return response()->json(compact('flora', 'categories', 'conservationStatuses'));
    }

    public function showData(Flora $flora)
    {
        $flora->load('images');
        // Ensure accessors are appended if they are not by default, though image_url usually is if in $appends
        return response()->json(['flora' => $flora]);
    }

    public function update(Request $request, Flora $flora)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:flora,slug,' . $flora->id,
            'local_name' => 'nullable|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'category' => 'required|in:umum,langka,endemik',
            'conservation_status' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'gallery' => 'nullable|array',
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $this->floraService->updateFlora($flora, $validated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Flora berhasil diperbarui.',
            'flora' => $flora->fresh()
        ]);
    }

    public function destroy(Flora $flora)
    {
        app(MediaStorageService::class)->delete($flora->image_path);
        $flora->images()->delete();
        $flora->delete();

        return response()->json([
            'success' => true,
            'message' => 'Flora berhasil dihapus.'
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:flora,id',
        ]);

        $count = 0;
        foreach ($request->ids as $id) {
            $flora = Flora::find($id);
            if ($flora) {
                app(MediaStorageService::class)->delete($flora->image_path);
                $flora->images()->delete();
                $flora->delete();
                $count++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "{$count} flora berhasil dihapus.",
        ]);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*' => 'exists:flora,id',
        ]);

        foreach ($request->order as $index => $id) {
            Flora::where('id', $id)->update(['sort_order' => $index]);
        }

        return response()->json(['success' => true]);
    }

    public function toggleActive(Flora $flora)
    {
        $flora->update(['is_active' => !$flora->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Status flora berhasil diperbarui.',
            'is_active' => $flora->is_active
        ]);
    }

    public function toggleFeatured(Flora $flora)
    {
        $flora->update(['is_featured' => !$flora->is_featured]);

        return response()->json([
            'success' => true,
            'message' => 'Status unggulan berhasil diperbarui.',
            'is_featured' => $flora->is_featured
        ]);
    }

    public function deleteImage(FloraImage $image)
    {
        $image->delete();

        return response()->json(['success' => true, 'message' => 'Gambar berhasil dihapus']);
    }

    public function bulkDeleteMedia(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:flora_images,id',
        ]);

        $count = FloraImage::whereIn('id', $request->ids)->delete();

        return response()->json([
            'success' => true,
            'message' => "{$count} gambar berhasil dihapus.",
        ]);
    }

    public function duplicate(Flora $flora)
    {
        $newFlora = $this->floraService->duplicateFlora($flora);

        return response()->json([
            'success' => true,
            'message' => 'Flora berhasil diduplikasi.',
            'redirect' => route('admin.flora.edit', $newFlora),
        ]);
    }
    public function setPrimaryImage(FloraImage $image)
    {
        $image->flora->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        // Also update the main image path of the flora to this image's link if needed, 
        // but typically the cover image is stored separately in 'image_path'.
        // However, if the intention is to USE this gallery image as cover, we might need to copy it or just use it.
        // For now, just setting the flag. The frontend might use this flag to show which one is primary.
        // If the user wants to REPLACE the cover image with this one, that's a different logic.
        // Based on DestinationController implementation, it just sets the flag. 
        // But Destination Edit.vue logic updates the cover preview when this is clicked. 

        return response()->json([
            'success' => true,
            'message' => 'Gambar utama berhasil diubah.',
            'image_url' => $image->image_url
        ]);
    }
}
