<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fauna;
use App\Models\FaunaImage;
use App\Services\Admin\FaunaService;
use App\Services\Notification\NotificationService;
use App\Services\Notification\PushNotificationService;
use Illuminate\Http\Request;
use App\Services\Storage\MediaStorageService;

class FaunaController extends Controller
{
    protected FaunaService $faunaService;
    protected NotificationService $notificationService;
    protected PushNotificationService $pushNotificationService;
    protected MediaStorageService $mediaStorage;

    public function __construct(
        FaunaService $faunaService,
        NotificationService $notificationService,
        PushNotificationService $pushNotificationService,
        MediaStorageService $mediaStorage
        )
    {
        $this->faunaService = $faunaService;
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
        }
        elseif ($period === '7days') {
            $startDate = now()->subDays(6)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '7 Hari Terakhir';
        }
        elseif ($period === '30days') {
            $startDate = now()->subDays(29)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '30 Hari Terakhir';
        }
        elseif ($period === 'this_month') {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfDay();
            $periodLabel = 'Bulan Ini';
        }
        elseif ($period === 'last_month') {
            $startDate = now()->subMonth()->startOfMonth();
            $endDate = now()->subMonth()->endOfMonth();
            $periodLabel = 'Bulan Lalu';
        }
        elseif ($reqStart && $reqEnd) {
            $startDate = \Carbon\Carbon::parse($reqStart)->startOfDay();
            $endDate = \Carbon\Carbon::parse($reqEnd)->endOfDay();
            $periodLabel = $startDate->translatedFormat('d M') . ' - ' . $endDate->translatedFormat('d M');
            if ($startDate->isSameDay($endDate)) {
                $periodLabel = $startDate->translatedFormat('d M Y');
            }
        }
        else {
            // Default to 30 days
            $startDate = now()->subDays(29)->startOfDay();
            $endDate = now()->endOfDay();
            $periodLabel = '30 Hari Terakhir';
        }

        $stats = [
            'total' => Fauna::count(),
            'published' => Fauna::where('is_active', true)->count(),
            'draft' => Fauna::where('is_active', false)->count(),
            'featured' => Fauna::where('is_featured', true)->count(),
            'endangered' => Fauna::where('category', 'langka')->count(),
            'endemic' => Fauna::where('category', 'endemik')->count(),
            'total_views' => Fauna::sum('view_count'),
            'total_comments' => \App\Models\FaunaComment::count(),
        ];

        // Generate chart data for the period
        $viewsChart = ['labels' => [], 'data' => []];
        $chartPeriod = \Carbon\CarbonPeriod::create($startDate, $endDate);
        foreach ($chartPeriod as $date) {
            $viewsChart['labels'][] = $date->format('d M');
            $viewsChart['data'][] = Fauna::whereDate('created_at', $date->toDateString())->sum('view_count');
        }

        $topFauna = Fauna::orderBy('view_count', 'desc')
            ->take(10)
            ->get()
            ->map(fn($f) => [
        'id' => $f->id,
        'name' => $f->name,
        'category' => $f->category,
        'views_count' => $f->view_count,
        ]);

        $recentFauna = Fauna::latest()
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
            'topFauna' => $topFauna,
            'recentFauna' => $recentFauna,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
        ]);
    }

    public function index(Request $request)
    {
        $query = Fauna::query();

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

        if ($request->filled('conservation')) {
            $query->where('conservation_status', $request->conservation);
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $perPage = min(max((int)$request->get('per_page', 10), 1), 100);
        $fauna = $query->select([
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
        ])->with('images:id,fauna_id,image_path,is_primary,sort_order')
          ->withCount('images')
          ->ordered()
          ->paginate($perPage)
          ->withQueryString();

        $page = $request->input('page', 1);
        if ($page == 1) {
            $totalFauna = Fauna::count();
            $activeFauna = Fauna::where('is_active', true)->count();
            $featuredFauna = Fauna::where('is_featured', true)->count();
            $inactiveFauna = Fauna::where('is_active', false)->count();
        } else {
            $totalFauna = null;
            $activeFauna = null;
            $featuredFauna = null;
            $inactiveFauna = null;
        }

        $filters = ['search' => request()->search, 'category' => request()->category, 'status' => request()->status];
        $categories = Fauna::CATEGORIES;

        return response()->json(compact('fauna', 'totalFauna', 'activeFauna', 'featuredFauna', 'inactiveFauna', 'filters', 'categories'));
    }

    public function create()
    {
        $categories = Fauna::CATEGORIES;
        $conservationStatuses = Fauna::CONSERVATION_STATUSES;

        return response()->json(compact('categories', 'conservationStatuses'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:fauna,slug',
            'local_name' => 'nullable|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
            'habitat' => 'nullable|string|max:255',
            'conservation_status' => 'nullable|in:LC,NT,VU,EN,CR',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'category' => 'required|in:umum,langka,endemik',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'gallery' => 'nullable|array',
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $fauna = $this->faunaService->createFauna($validated, $request);

        if ($fauna->is_active) {
            $url = '#';
            $this->notificationService->notifyNewFauna(
                $fauna->name,
                $fauna->description ?? '',
                $url
            );
            $this->pushNotificationService->notifyNewFauna(
                $fauna->name,
                $fauna->description ?? '',
                $url
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Fauna berhasil ditambahkan.',
            'fauna' => $fauna
        ], 201);
    }

    public function showData(Fauna $fauna)
    {
        $fauna->load('images');
        return response()->json(['fauna' => $fauna]);
    }

    public function edit(Fauna $fauna)
    {
        $fauna->load('images');
        $categories = Fauna::CATEGORIES;
        $conservationStatuses = Fauna::CONSERVATION_STATUSES;

        return response()->json(compact('fauna', 'categories', 'conservationStatuses'));
    }

    public function update(Request $request, Fauna $fauna)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:fauna,slug,' . $fauna->id,
            'local_name' => 'nullable|string|max:255',
            'scientific_name' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'habitat' => 'nullable|string|max:255',
            'conservation_status' => 'nullable|in:LC,NT,VU,EN,CR',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'category' => 'required|in:umum,langka,endemik',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'gallery' => 'nullable|array',
            'gallery.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        $this->faunaService->updateFauna($fauna, $validated, $request);

        return response()->json([
            'success' => true,
            'message' => 'Fauna berhasil diperbarui.',
            'fauna' => $fauna->fresh()
        ]);
    }

    public function destroy(Fauna $fauna)
    {
        foreach ($fauna->images as $image) {
            $this->mediaStorage->delete($image->image_path);
        }
        $this->mediaStorage->delete($fauna->image_path);
        $fauna->images()->delete();
        $fauna->delete();

        return response()->json([
            'success' => true,
            'message' => 'Fauna berhasil dihapus.'
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:fauna,id',
        ]);

        $count = 0;
        foreach ($request->ids as $id) {
            $fauna = Fauna::find($id);
            if ($fauna) {
                foreach ($fauna->images as $image) {
                    $this->mediaStorage->delete($image->image_path);
                }
                $this->mediaStorage->delete($fauna->image_path);
                $fauna->images()->delete();
                $fauna->delete();
                $count++;
            }
        }

        return response()->json([
            'success' => true,
            'message' => "{$count} fauna berhasil dihapus.",
        ]);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*' => 'exists:fauna,id',
        ]);

        foreach ($request->order as $index => $id) {
            Fauna::where('id', $id)->update(['sort_order' => $index]);
        }

        return response()->json(['success' => true]);
    }

    public function toggleActive(Fauna $fauna)
    {
        $fauna->update(['is_active' => !$fauna->is_active]);

        return response()->json([
            'success' => true,
            'message' => 'Status fauna berhasil diperbarui.',
            'is_active' => $fauna->is_active
        ]);
    }

    public function toggleFeatured(Fauna $fauna)
    {
        $fauna->update(['is_featured' => !$fauna->is_featured]);

        return response()->json([
            'success' => true,
            'message' => 'Status unggulan berhasil diperbarui.',
            'is_featured' => $fauna->is_featured
        ]);
    }

    public function deleteImage(FaunaImage $image)
    {
        $this->mediaStorage->delete($image->image_path);
        $image->delete();

        return response()->json(['success' => true, 'message' => 'Gambar berhasil dihapus']);
    }

    public function deleteCoverImage($id)
    {
        $fauna = Fauna::findOrFail($id);
        $this->mediaStorage->delete($fauna->image_path);
        $fauna->update([
            'image_path' => null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Gambar sampul berhasil dihapus.'
        ]);
    }

    public function bulkDeleteMedia(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:fauna_images,id',
        ]);

        $images = FaunaImage::whereIn('id', $request->ids)->get(['id', 'image_path']);
        foreach ($images as $image) {
            $this->mediaStorage->delete($image->image_path);
        }

        $count = FaunaImage::whereIn('id', $request->ids)->delete();

        return response()->json([
            'success' => true,
            'message' => "{$count} gambar berhasil dihapus.",
        ]);
    }

    public function duplicate(Fauna $fauna)
    {
        $newFauna = $this->faunaService->duplicateFauna($fauna);

        return response()->json([
            'success' => true,
            'message' => 'Fauna berhasil diduplikasi.',
            'redirect' => route('admin.fauna.edit', $newFauna),
        ]);
    }
    public function setPrimaryImage(FaunaImage $image)
    {
        $image->fauna->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Gambar utama berhasil diubah.',
            'image_url' => $image->image_url
        ]);
    }
}
