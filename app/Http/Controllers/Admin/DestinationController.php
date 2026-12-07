<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use App\Models\DestinationImage;
use App\Models\DestinationCategory;
use App\Services\Admin\DestinationService;
use App\Services\Notification\NotificationService;
use App\Services\Notification\PushNotificationService;
use App\Traits\LogsActivity;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DestinationController extends Controller
{
    use LogsActivity;

    protected DestinationService $destinationService;
    protected NotificationService $notificationService;
    protected PushNotificationService $pushNotificationService;

    public function __construct(
        DestinationService $destinationService,
        NotificationService $notificationService,
        PushNotificationService $pushNotificationService
    ) {
        $this->destinationService = $destinationService;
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
            $startDate = Carbon::parse($reqStart)->startOfDay();
            $endDate = Carbon::parse($reqEnd)->endOfDay();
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
            'total' => Destination::count(),
            'published' => Destination::where('is_active', true)->count(),
            'draft' => Destination::where('is_active', false)->count(),
            'featured' => Destination::where('is_featured', true)->count(),
            'total_views' => Destination::sum('views_count'),
        ];

        $bookingStats = [
            'total_bookings' => \App\Models\Booking::whereBetween('created_at', [$startDate, $endDate])->count(),
            'total_visitors' => \App\Models\Booking::whereIn('status', ['paid', 'confirmed', 'used'])
                ->whereBetween('created_at', [$startDate, $endDate])->sum('total_visitors'),
            'revenue' => \App\Models\Booking::whereIn('status', ['paid', 'confirmed', 'used'])
                ->whereBetween('created_at', [$startDate, $endDate])->sum('total_amount'),
        ];

        // Generate chart data for the period
        $viewsChart = ['labels' => [], 'data' => []];
        $chartPeriod = \Carbon\CarbonPeriod::create($startDate, $endDate);
        foreach ($chartPeriod as $date) {
            $viewsChart['labels'][] = $date->format('d M');
            $viewsChart['data'][] = \App\Models\Booking::whereIn('status', ['paid', 'confirmed', 'used'])
                ->whereDate('created_at', $date->toDateString())
                ->sum('total_visitors');
        }

        $topDestinations = Destination::orderBy('views_count', 'desc')
            ->take(10)
            ->get()
            ->map(fn($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'city' => $d->city,
                'views_count' => $d->views_count,
            ]);

        $recentDestinations = Destination::with('images')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($d) => [
                'id' => $d->id,
                'name' => $d->name,
                'city' => $d->city,
                'cover_url' => $d->cover_url,
                'is_featured' => $d->is_featured,
            ]);

        return response()->json([
            'stats' => $stats,
            'bookingStats' => $bookingStats,
            'viewsChart' => $viewsChart,
            'topDestinations' => $topDestinations,
            'recentDestinations' => $recentDestinations,
            'period' => $period,
            'periodLabel' => $periodLabel,
            'startDate' => $startDate->format('Y-m-d'),
            'endDate' => $endDate->format('Y-m-d'),
        ]);
    }

    public function index(Request $request)
    {
        // For browser navigation, return app shell (Vue Router handles rendering)
        if (!$request->wantsJson() && !$request->ajax()) {
            return view('app');
        }

        // For API/AJAX requests, return JSON data
        $query = Destination::select([
            'id',
            'name',
            'slug',
            'city',
            'rating',
            'review_count',
            'is_featured',
            'is_active',
            'category_id',
            'created_at',
        ])->with([
            'images:id,destination_id,image_path,is_primary,sort_order',
            'prices:id,destination_id,category,price,is_active',
            'category:id,name,slug',
        ]);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'ilike', '%' . $request->search . '%')
                    ->orWhere('city', 'ilike', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        if ($request->filled('featured')) {
            $query->where('is_featured', $request->featured === 'yes');
        }

        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        // Handle sorting
        if ($request->filled('sort_price')) {
            $direction = $request->sort_price === 'high' ? 'desc' : 'asc';
            $query->withMin('prices', 'price')->orderBy('prices_min_price', $direction);
        } elseif ($request->filled('sort_date')) {
            $direction = $request->sort_date === 'oldest' ? 'asc' : 'desc';
            $query->orderBy('created_at', $direction);
        } elseif ($request->filled('sort_rating')) {
            $direction = $request->sort_rating === 'high' ? 'desc' : 'asc';
            $query->orderBy('rating', $direction);
        } else {
            $query->orderBy('is_featured', 'desc')->orderBy('created_at', 'desc');
        }

        // Support custom per_page value (1-100)
        $perPage = min(max((int) $request->get('per_page', 10), 1), 100);
        $destinations = $query->paginate($perPage)->withQueryString();
        
        $categories = \Illuminate\Support\Facades\Cache::remember('admin_dest_categories', 300, function () {
            return DestinationCategory::orderBy('name')->get();
        });

        $filters = [
            'search' => $request->search,
            'status' => $request->status,
            'sort_price' => $request->sort_price,
            'featured' => $request->featured,
            'category' => $request->category,
            'sort_date' => $request->sort_date,
            'sort_rating' => $request->sort_rating,
        ];

        return response()->json(compact('destinations', 'filters', 'categories'));
    }

    public function show(Destination $destination)
    {
        return view('app');
    }

    public function showData(Destination $destination)
    {
        $destination->load(['images', 'prices', 'category', 'bookings']);

        return response()->json(compact('destination'));
    }

    public function create(Request $request)
    {
        // For browser navigation, return app shell
        if (!$request->wantsJson() && !$request->ajax()) {
            return view('app');
        }

        $categories = DestinationCategory::all();

        return response()->json(compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->validationRules());

        $destination = $this->destinationService->createDestination($validated, $request);

        $this->logCreate($destination, 'Destinasi', $destination->name);

        if ($destination->is_active) {
            $url = route('destinations.show', $destination->slug);
            $this->notificationService->notifyNewDestination(
                $destination->name,
                $destination->short_description ?? $destination->description ?? '',
                $url
            );
            $this->pushNotificationService->notifyNewDestination(
                $destination->name,
                $destination->short_description ?? $destination->description ?? '',
                $url
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil ditambahkan.',
            'destination' => $destination
        ], 201);
    }

    public function edit(Request $request, Destination $destination)
    {
        return view('app');
    }

    public function editData(Destination $destination)
    {
        $destination->load(['images', 'prices']);
        $categories = DestinationCategory::all();

        return response()->json(compact('destination', 'categories'));
    }

    public function update(Request $request, Destination $destination)
    {
        $validated = $request->validate($this->validationRules());

        $oldValues = $destination->only(['name', 'description', 'address', 'is_active', 'is_featured']);

        $this->destinationService->updateDestination($destination, $validated, $request);

        $destination->refresh();
        $newValues = $destination->only(['name', 'description', 'address', 'is_active', 'is_featured']);

        $this->logUpdate($destination, 'Destinasi', $oldValues, $newValues, $destination->name);

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil diperbarui.',
            'destination' => $destination
        ]);
    }

    public function destroy(Destination $destination)
    {
        $name = $destination->name;
        $this->logDelete($destination, 'Destinasi', $name);

        // Force delete (permanent removal from database)
        $destination->forceDelete();

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil dihapus secara permanen.'
        ]);
    }

    public function deleteImage(DestinationImage $image)
    {
        $image->delete();

        return response()->json([
            'success' => true,
            'message' => 'Gambar berhasil dihapus.'
        ]);
    }

    public function setPrimaryImage(DestinationImage $image)
    {
        $image->destination->images()->update(['is_primary' => false]);
        $image->update(['is_primary' => true]);

        return response()->json([
            'success' => true,
            'message' => 'Gambar utama berhasil diubah.',
            'image_url' => $image->image_url // Return URL for frontend update
        ]);
    }

    public function toggleActive(Destination $destination)
    {
        $oldStatus = $destination->is_active;
        $destination->update(['is_active' => !$destination->is_active]);

        $this->logToggle($destination, 'Destinasi', 'is_active', $destination->is_active, $destination->name);

        return response()->json([
            'success' => true,
            'is_active' => $destination->is_active,
            'message' => $destination->is_active ? 'Destinasi diaktifkan' : 'Destinasi dinonaktifkan'
        ]);
    }

    public function toggleFeatured(Destination $destination)
    {
        $destination->update(['is_featured' => !$destination->is_featured]);

        $this->logToggle($destination, 'Destinasi (Unggulan)', 'is_featured', $destination->is_featured, $destination->name);

        return response()->json([
            'success' => true,
            'is_featured' => $destination->is_featured,
            'message' => $destination->is_featured ? 'Destinasi dijadikan unggulan' : 'Destinasi bukan unggulan'
        ]);
    }

    public function duplicate(Destination $destination)
    {
        $newDestination = $this->destinationService->duplicateDestination($destination);

        $this->logCreate($newDestination, 'Destinasi (Duplikat)', $newDestination->name);

        return response()->json([
            'success' => true,
            'message' => 'Destinasi berhasil diduplikasi',
            'redirect' => route('admin.destinations.edit', $newDestination)
        ]);
    }

    public function bulkDelete(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:destinations,id'
        ]);

        $count = count($request->ids);
        Destination::whereIn('id', $request->ids)->delete();

        $this->logBulk('delete', 'Destinasi', $count);

        return response()->json([
            'success' => true,
            'message' => $count . ' destinasi berhasil dihapus'
        ]);
    }

    public function reorder(Request $request)
    {
        $request->validate([
            'order' => 'required|array',
            'order.*' => 'exists:destinations,id'
        ]);

        foreach ($request->order as $index => $id) {
            Destination::where('id', $id)->update(['sort_order' => $index]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Urutan berhasil diperbarui'
        ]);
    }



    protected function validationRules(): array
    {
        return [
            'category_id' => 'nullable|exists:destination_categories,id',
            'name' => 'required|string|min:3|max:255',
            'short_description' => 'required|string|max:255',
            'description' => 'nullable|string',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'operating_hours' => 'nullable', // Accept JSON string or old format string
            'contact_phone' => 'required|string|max:25',
            'contact_email' => 'nullable|email|max:255',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'google_maps_embed' => 'required|string',
            'facilities' => 'nullable|array',
            'facilities.*' => 'string|max:255',
            'rules' => 'nullable|array',
            'rules.*' => 'string|max:255',
            'is_active' => 'nullable', // Accept any value - will be cast to boolean
            'is_featured' => 'nullable', // Accept any value - will be cast to boolean
            'rating' => 'nullable|numeric|min:0|max:5',
            'cover_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:2048',
            'gallery_images.*' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'prices' => 'nullable', // Accept JSON string or array
            'parking_fees' => 'nullable', // Accept JSON string or array
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'keywords' => 'nullable|string|max:255',
        ];
    }
}
