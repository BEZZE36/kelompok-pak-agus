<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\Destination;
use App\Models\Event;
use App\Models\Fauna;
use App\Models\Flora;
use App\Models\Gallery;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateSitemap extends Command
{
    protected $signature = 'sitemap:generate';
    protected $description = 'Generate sitemap.xml for SEO';

    public function handle()
    {
        $this->info('Generating sitemap.xml...');

        $baseUrl = rtrim(config('app.url'), '/');
        $urls = [];

        // ── Static Pages ──
        $staticPages = [
            ['loc' => '/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => '/about', 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => '/contact', 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => '/faq', 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => '/destinations', 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => '/flora', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/fauna', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/gallery', 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => '/blog', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/news', 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => '/events', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => '/testimonials', 'priority' => '0.5', 'changefreq' => 'weekly'],
            ['loc' => '/privacy', 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => '/terms', 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        foreach ($staticPages as $page) {
            $urls[] = $page;
        }

        // ── Destinations ──
        $destinations = Destination::where('is_active', true)
            ->select('slug', 'updated_at')
            ->get();

        foreach ($destinations as $item) {
            $urls[] = [
                'loc' => '/destinations/' . $item->slug,
                'lastmod' => $item->updated_at->toW3cString(),
                'priority' => '0.8',
                'changefreq' => 'weekly',
            ];
        }

        // ── Flora ──
        $this->addModelUrls($urls, Flora::class , '/flora/', 'slug');

        // ── Fauna ──
        $this->addModelUrls($urls, Fauna::class , '/fauna/', 'slug');

        // ── Blog Articles ──
        $articles = Article::published()
            ->select('slug', 'updated_at')
            ->get();

        foreach ($articles as $item) {
            $urls[] = [
                'loc' => '/blog/' . $item->slug,
                'lastmod' => $item->updated_at->toW3cString(),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        // ── Events ──
        $events = Event::published()
            ->select('slug', 'updated_at')
            ->get();

        foreach ($events as $item) {
            $urls[] = [
                'loc' => '/events/' . $item->slug,
                'lastmod' => $item->updated_at->toW3cString(),
                'priority' => '0.7',
                'changefreq' => 'weekly',
            ];
        }

        // ── Gallery ──
        $galleries = Gallery::select('slug', 'updated_at')->get();

        foreach ($galleries as $item) {
            if (!$item->slug)
                continue;
            $urls[] = [
                'loc' => '/gallery?item=' . rawurlencode($item->slug),
                'lastmod' => $item->updated_at->toW3cString(),
                'priority' => '0.6',
                'changefreq' => 'monthly',
            ];
        }

        // ── Build XML ──
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . PHP_EOL;

        foreach ($urls as $url) {
            $xml .= '  <url>' . PHP_EOL;
            $xml .= '    <loc>' . htmlspecialchars($baseUrl . $url['loc']) . '</loc>' . PHP_EOL;
            if (isset($url['lastmod'])) {
                $xml .= '    <lastmod>' . $url['lastmod'] . '</lastmod>' . PHP_EOL;
            }
            $xml .= '    <changefreq>' . $url['changefreq'] . '</changefreq>' . PHP_EOL;
            $xml .= '    <priority>' . $url['priority'] . '</priority>' . PHP_EOL;
            $xml .= '  </url>' . PHP_EOL;
        }

        $xml .= '</urlset>' . PHP_EOL;

        File::put(public_path('sitemap.xml'), $xml);

        $this->info("✅ Sitemap generated with " . count($urls) . " URLs → public/sitemap.xml");

        return Command::SUCCESS;
    }

    /**
     * Add model URLs for models with a simple slug + updated_at pattern.
     */
    private function addModelUrls(array &$urls, string $model, string $prefix, string $slugField = 'slug')
    {
        $items = $model::select($slugField, 'updated_at')->get();

        foreach ($items as $item) {
            $urls[] = [
                'loc' => $prefix . $item->{ $slugField},
                'lastmod' => $item->updated_at->toW3cString(),
                'priority' => '0.6',
                'changefreq' => 'weekly',
            ];
        }
    }
}
