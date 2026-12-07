<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleView;
use App\Models\ArticleComment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ArticleDashboardController extends Controller
{
    public function index(Request $request)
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
            'total' => Article::where('category', '!=', 'berita')->count(),
            'published' => Article::where('category', '!=', 'berita')->published()->count(),
            'draft' => Article::where('category', '!=', 'berita')->draft()->count(),
            'archived' => Article::where('category', '!=', 'berita')->archived()->count(),
            'scheduled' => Article::where('category', '!=', 'berita')->scheduled()->count(),
            'featured' => Article::where('category', '!=', 'berita')->featured()->count(),
            'pinned' => Article::where('category', '!=', 'berita')->pinned()->count(),
            'total_views' => Article::where('category', '!=', 'berita')->sum('views_count'),
            'total_likes' => Article::where('category', '!=', 'berita')->sum('likes_count'),
            'total_comments' => ArticleComment::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))->count(),
        ];

        $viewsChart = $this->getViewsChartData($startDate, $endDate);

        $topArticles = Article::where('category', '!=', 'berita')
            ->published()
            ->orderBy('views_count', 'desc')
            ->take(10)
            ->get(['id', 'title', 'slug', 'views_count', 'likes_count', 'published_at', 'category']);

        $recentArticles = Article::where('category', '!=', 'berita')
            ->latest()
            ->take(8)
            ->get(['id', 'title', 'is_published', 'is_featured', 'created_at', 'updated_at', 'featured_image', 'category'])
            ->map(fn($a) => [
                'id' => $a->id,
                'title' => $a->title,
                'is_featured' => $a->is_featured,
                'category' => $a->category,
                'image_url' => $a->image_url,
                'reading_time' => $a->reading_time ?? 5,
            ]);

        $topReferrers = $this->getTopReferrers($period);
        $peakHours = $this->getPeakHours($period);
        $deviceBreakdown = $this->getDeviceBreakdown($period);
        $avgReadTime = $this->getAverageReadTime($period);
        $bounceRate = $this->getBounceRate($period);

        return response()->json([
            'stats' => $stats,
            'viewsChart' => $viewsChart,
            'topArticles' => $topArticles,
            'recentArticles' => $recentArticles,
            'topReferrers' => $topReferrers,
            'peakHours' => $peakHours,
            'deviceBreakdown' => $deviceBreakdown,
            'avgReadTime' => $avgReadTime,
            'bounceRate' => $bounceRate,
            'period' => $period,
            'periodLabel' => $periodLabel,
        ]);
    }

    private function getViewsChartData($startDate, $endDate): array
    {
        $views = ArticleView::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(DB::raw('created_at::date as date'), DB::raw('COUNT(*) as count'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        $data = [];
        $labels = [];
        $period = \Carbon\CarbonPeriod::create($startDate, $endDate);
        foreach ($period as $date) {
            $dateStr = $date->format('Y-m-d');
            $labels[] = $date->format('d M');
            $data[] = $views->firstWhere('date', $dateStr)?->count ?? 0;
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    private function getTopReferrers($period): array
    {
        $days = is_numeric($period) ? (int) $period : 30;
        $startDate = Carbon::now()->subDays($days);

        $referers = ArticleView::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))
            ->where('created_at', '>=', $startDate)
            ->whereNotNull('referer')
            ->where('referer', '!=', '')
            ->pluck('referer');

        // Domain extraction is done in PHP (database-safe, no MySQL functions).
        $domains = [];
        foreach ($referers as $referer) {
            $host = parse_url($referer, PHP_URL_HOST);

            if ($host) {
                $domains[$host] = ($domains[$host] ?? 0) + 1;
            }
        }

        arsort($domains);

        return collect(array_slice($domains, 0, 10, true))
            ->map(fn (int $count, string $domain) => ['domain' => $domain, 'count' => $count])
            ->values()
            ->toArray();
    }

    private function getPeakHours($period): array
    {
        $days = is_numeric($period) ? (int) $period : 30;
        $startDate = Carbon::now()->subDays($days);

        $hours = ArticleView::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))
            ->where('created_at', '>=', $startDate)
            ->select(DB::raw('EXTRACT(HOUR FROM created_at)::int as hour'), DB::raw('COUNT(*) as count'))
            ->groupBy('hour')
            ->orderBy('hour')
            ->get();

        $data = array_fill(0, 24, 0);
        foreach ($hours as $hour) {
            $data[$hour->hour] = $hour->count;
        }

        return [
            'labels' => array_map(fn($h) => sprintf('%02d:00', $h), range(0, 23)),
            'data' => $data,
        ];
    }

    private function getDeviceBreakdown($period): array
    {
        $days = is_numeric($period) ? (int) $period : 30;
        $startDate = Carbon::now()->subDays($days);

        return ArticleView::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))
            ->where('created_at', '>=', $startDate)
            ->whereNotNull('device_type')
            ->select('device_type', DB::raw('COUNT(*) as count'))
            ->groupBy('device_type')
            ->get()
            ->pluck('count', 'device_type')
            ->toArray();
    }

    private function getAverageReadTime($period): float
    {
        $days = is_numeric($period) ? (int) $period : 30;
        $startDate = Carbon::now()->subDays($days);

        $avg = ArticleView::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))
            ->where('created_at', '>=', $startDate)
            ->where('time_spent', '>', 0)
            ->avg('time_spent');

        return round($avg ?? 0, 1);
    }

    private function getBounceRate($period): float
    {
        $days = is_numeric($period) ? (int) $period : 30;
        $startDate = Carbon::now()->subDays($days);

        $total = ArticleView::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))
            ->where('created_at', '>=', $startDate)
            ->count();

        if ($total === 0)
            return 0;

        $bounced = ArticleView::whereHas('article', fn($q) => $q->where('category', '!=', 'berita'))
            ->where('created_at', '>=', $startDate)
            ->where('time_spent', '<', 10)
            ->count();

        return round(($bounced / $total) * 100, 1);
    }
}
