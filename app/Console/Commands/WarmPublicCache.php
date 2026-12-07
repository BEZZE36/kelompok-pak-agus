<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Destination;
use App\Models\DestinationCategory;
use App\Models\DestinationPrice;
use App\Models\Fauna;
use App\Models\Feedback;
use App\Models\Flora;
use App\Models\Setting;
use App\Models\VisitorLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class WarmPublicCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:warm-public-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Pre-warms public API and database query caches to eliminate cold-start latency';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $this->info('Warming public caches for TNLL Explore...');

        // 1. Site Info Cache
        $this->line('-> Warming site info cache...');
        Cache::remember('public_bootstrap_site_info', 600, fn() => [
            'contact_phone' => Setting::getSetting('contact_phone', ''),
            'contact_whatsapp' => Setting::getSetting('contact_whatsapp', ''),
            'contact_email' => Setting::getSetting('contact_email', 'info@tnll.id'),
            'contact_address' => Setting::getSetting('contact_address', 'Sulawesi Tengah, Indonesia'),
            'contact_latitude' => Setting::getSetting('contact_latitude', '-0.8924096'),
            'contact_longitude' => Setting::getSetting('contact_longitude', '119.8295628'),
            'facebook_url' => Setting::getSetting('facebook_url', ''),
            'instagram_url' => Setting::getSetting('instagram_url', ''),
            'youtube_url' => Setting::getSetting('youtube_url', ''),
            'tiktok_url' => Setting::getSetting('tiktok_url', ''),
            'google_maps_embed' => Setting::getSetting('google_maps_embed', ''),
            'site_name' => 'TNLL Explore',
        ]);

        Cache::remember('site_info_api', 600, fn() => [
            'contact_phone' => Setting::getSetting('contact_phone', ''),
            'contact_whatsapp' => Setting::getSetting('contact_whatsapp', ''),
            'contact_email' => Setting::getSetting('contact_email', 'info@tnll.id'),
            'contact_address' => Setting::getSetting('contact_address', 'Sulawesi Tengah, Indonesia'),
            'contact_latitude' => Setting::getSetting('contact_latitude', '-0.8924096'),
            'contact_longitude' => Setting::getSetting('contact_longitude', '119.8295628'),
            'facebook_url' => Setting::getSetting('facebook_url', ''),
            'instagram_url' => Setting::getSetting('instagram_url', ''),
            'youtube_url' => Setting::getSetting('youtube_url', ''),
            'tiktok_url' => Setting::getSetting('tiktok_url', ''),
            'google_maps_embed' => Setting::getSetting('google_maps_embed', ''),
            'site_name' => 'TNLL Explore',
        ]);

        // 2. Home Page Stats Cache
        $this->line('-> Warming home stats cache...');
        Cache::remember('home_stats', 3600, function () {
            return [
                'destinations' => Destination::where('is_active', true)->count(),
                'flora' => Flora::count(),
                'fauna' => Fauna::count(),
                'visitors' => VisitorLog::count(),
            ];
        });

        // 3. Destinations Filters & Metadata Cache
        $this->line('-> Warming destinations metadata cache...');
        Cache::remember('dest_cats_list', 600, function () {
            return DestinationCategory::withCount('destinations')->get();
        });

        Cache::remember('dest_price_range', 600, function () {
            return [
                'min' => (int) (DestinationPrice::where('is_active', true)->min('price') ?? 0),
                'max' => (int) (DestinationPrice::where('is_active', true)->max('price') ?? 1000000),
            ];
        });

        Cache::remember('dest_facilities_list', 600, function () {
            return Destination::active()
                ->whereNotNull('facilities')
                ->pluck('facilities')
                ->flatten()
                ->filter()
                ->unique()
                ->values()
                ->all();
        });

        Cache::remember('total_bookings_count', 300, function () {
            return Booking::whereIn('status', ['confirmed', 'used'])->count();
        });

        Cache::remember('average_destination_rating', 300, function () {
            return round(Destination::active()->whereNotNull('rating')->avg('rating') ?? 4.8, 1);
        });

        Cache::remember('home_avg_rating', 600, fn() => round(Feedback::where('is_published', true)->avg('rating') ?? 4.8, 1));
        Cache::remember('home_total_reviews', 600, fn() => Feedback::where('is_published', true)->count());

        // 4. Explore Map Data Cache
        $this->line('-> Warming explore map cache...');
        Cache::remember('explore_map_destinations', 600, function () {
            return Destination::active()
                ->select([
                    'id', 'name', 'slug', 'city', 'short_description',
                    'latitude', 'longitude', 'rating', 'category_id', 'google_maps_embed',
                ])
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->with(['category:id,name,icon', 'primaryImage'])
                ->get()
                ->map(function ($d) {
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
                })
                ->all();
        });

        Cache::remember('explore_map_categories', 600, function () {
            return DestinationCategory::whereHas('destinations', function ($q) {
                $q->active()->whereNotNull('latitude')->whereNotNull('longitude');
            })->get(['id', 'name', 'icon']);
        });

        $this->info('Public cache warming completed successfully!');
        return 0;
    }
}
