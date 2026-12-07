<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\Storage\MediaStorageService;
use Illuminate\Http\Request;

class SiteInfoController extends Controller
{
    // Privacy Policy
    public function privacy()
    {
        $content = Setting::getSetting('privacy_policy', '');
        return response()->json(['content' => $content]);
    }

    public function updatePrivacy(Request $request)
    {
        $request->validate(['content' => 'required|string']);
        Setting::setSetting('privacy_policy', $request->input('content'), 'html');

        return response()->json([
            'success' => true,
            'message' => 'Kebijakan Privasi berhasil diperbarui!'
        ]);
    }

    // Terms & Conditions
    public function terms()
    {
        $content = Setting::getSetting('terms_conditions', '');
        return response()->json(['content' => $content]);
    }

    public function updateTerms(Request $request)
    {
        $request->validate(['content' => 'required|string']);
        Setting::setSetting('terms_conditions', $request->input('content'), 'html');

        return response()->json([
            'success' => true,
            'message' => 'Syarat & Ketentuan berhasil diperbarui!'
        ]);
    }

    // About Us
    public function about()
    {
        $content = Setting::getSetting('about_us', '');
        return response()->json(['content' => $content]);
    }

    public function updateAbout(Request $request)
    {
        $request->validate(['content' => 'required|string']);
        Setting::setSetting('about_us', $request->input('content'), 'html');

        return response()->json([
            'success' => true,
            'message' => 'Tentang Kami berhasil diperbarui!'
        ]);
    }

    // Contact Info
    public function contact()
    {
        $contact = [
            'address' => Setting::getSetting('contact_address', ''),
            'phone' => Setting::getSetting('contact_phone', ''),
            'whatsapp' => Setting::getSetting('contact_whatsapp', ''),
            'email' => Setting::getSetting('contact_email', ''),
            'maps_embed' => Setting::getSetting('google_maps_embed', ''),
            'operational_hours' => Setting::getSetting('operational_hours', ''),
        ];
        return response()->json(['contact' => $contact]);
    }

    public function updateContact(Request $request)
    {
        $request->validate([
            'address' => 'nullable|string',
            'phone' => 'nullable|string',
            'whatsapp' => 'nullable|string',
            'email' => 'nullable|email',
            'maps_embed' => 'nullable|string',
            'operational_hours' => 'nullable|string',
        ]);

        Setting::setSetting('contact_address', $request->address);
        Setting::setSetting('contact_phone', $request->phone);
        Setting::setSetting('contact_whatsapp', $request->whatsapp);
        Setting::setSetting('contact_email', $request->email);
        Setting::setSetting('google_maps_embed', $request->maps_embed);
        Setting::setSetting('operational_hours', $request->operational_hours);

        return response()->json([
            'success' => true,
            'message' => 'Informasi Kontak berhasil diperbarui!'
        ]);
    }

    // FAQ
    public function faq()
    {
        $faqItems = Setting::getSetting('faq_items', []);
        if (is_string($faqItems)) {
            $faqItems = json_decode($faqItems, true) ?? [];
        }
        return response()->json(['faqItems' => $faqItems]);
    }

    public function updateFaq(Request $request)
    {
        $request->validate([
            'questions' => 'array',
            'questions.*' => 'required|string',
            'answers' => 'array',
            'answers.*' => 'required|string',
            'categories' => 'array',
            'categories.*' => 'required|string',
        ]);

        $faqItems = [];
        if ($request->questions) {
            foreach ($request->questions as $index => $question) {
                $faqItems[] = [
                    'question' => $question,
                    'answer' => $request->answers[$index] ?? '',
                    'category' => $request->categories[$index] ?? 'Umum',
                ];
            }
        }

        Setting::setSetting('faq_items', json_encode($faqItems), 'json');

        return response()->json([
            'success' => true,
            'message' => 'FAQ berhasil diperbarui!'
        ]);
    }

    // Social Media
    public function social()
    {
        $social = [
            'facebook' => Setting::getSetting('facebook_url', ''),
            'instagram' => Setting::getSetting('instagram_url', ''),
            'twitter' => Setting::getSetting('twitter_url', ''),
            'youtube' => Setting::getSetting('youtube_url', ''),
            'tiktok' => Setting::getSetting('tiktok_url', ''),
        ];
        return response()->json(['social' => $social]);
    }

    public function updateSocial(Request $request)
    {
        $request->validate([
            'facebook' => 'nullable|url',
            'instagram' => 'nullable|url',
            'twitter' => 'nullable|url',
            'youtube' => 'nullable|url',
            'tiktok' => 'nullable|url',
        ]);

        Setting::setSetting('facebook_url', $request->facebook);
        Setting::setSetting('instagram_url', $request->instagram);
        Setting::setSetting('twitter_url', $request->twitter);
        Setting::setSetting('youtube_url', $request->youtube);
        Setting::setSetting('tiktok_url', $request->tiktok);

        return response()->json([
            'success' => true,
            'message' => 'Sosial Media berhasil diperbarui!'
        ]);
    }

    // General Settings
    public function general()
    {
        $allSettings = Setting::all();
        $groups = Setting::GROUPS;

        $settings = [];
        foreach ($groups as $groupKey => $groupLabel) {
            $settings[$groupKey] = $allSettings->where('group', $groupKey)->map(fn($s) => [
                'id' => $s->id,
                'key' => $s->key,
                'label' => $s->label,
                'value' => $s->value,
                'type' => $s->type,
                'description' => $s->description,
            ])->values()->toArray();
        }

        return response()->json(compact('settings', 'groups'));
    }

    public function updateGeneral(Request $request)
    {
        $data = $request->except(['_token', '_method']);

        foreach ($data as $key => $value) {
            $setting = Setting::where('key', $key)->first();

            if ($setting) {
                // Handle file uploads
                if ($request->hasFile($key)) {
                    app(MediaStorageService::class)->delete($setting->value);
                    $value = app(MediaStorageService::class)->putFile('site', $request->file($key));
                }

                $setting->update(['value' => $value]);
            }
        }

        Setting::clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan berhasil disimpan.'
        ]);
    }

    public function createSetting()
    {
        $groups = Setting::GROUPS;

        $types = [
            'text' => 'Text',
            'textarea' => 'Textarea',
            'number' => 'Number',
            'email' => 'Email',
            'url' => 'URL',
            'boolean' => 'Yes/No',
            'image' => 'Image',
            'color' => 'Color',
        ];

        return response()->json(compact('groups', 'types'));
    }

    public function storeSetting(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|unique:settings,key',
            'label' => 'required|string|max:255',
            'value' => 'nullable',
            'type' => 'required|string',
            'group' => 'required|string',
            'description' => 'nullable|string',
            'is_public' => 'boolean',
        ]);

        $validated['is_public'] = $request->boolean('is_public');

        $setting = Setting::create($validated);
        Setting::clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan baru berhasil ditambahkan.',
            'setting' => $setting
        ], 201);
    }

    public function destroySetting(Setting $setting)
    {
        if ($setting->type === 'image') {
            app(MediaStorageService::class)->delete($setting->value);
        }

        $setting->delete();
        Setting::clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan berhasil dihapus.'
        ]);
    }

    public function clearCache()
    {
        Setting::clearCache();

        return response()->json([
            'success' => true,
            'message' => 'Cache pengaturan berhasil dibersihkan.'
        ]);
    }

    // Detail Web - Combined settings page
    public function detailWeb()
    {
        $operationalHoursData = Setting::getSetting('operational_hours', '{}');
        if (is_array($operationalHoursData)) {
            $operationalHours = $operationalHoursData;
        } else {
            $operationalHours = json_decode($operationalHoursData, true) ?: [];
        }

        $defaultHours = [
            'senin' => ['is_open' => true, 'open_time' => '08:00', 'close_time' => '16:00'],
            'selasa' => ['is_open' => true, 'open_time' => '08:00', 'close_time' => '16:00'],
            'rabu' => ['is_open' => true, 'open_time' => '08:00', 'close_time' => '16:00'],
            'kamis' => ['is_open' => true, 'open_time' => '08:00', 'close_time' => '16:00'],
            'jumat' => ['is_open' => true, 'open_time' => '08:00', 'close_time' => '16:00'],
            'sabtu' => ['is_open' => true, 'open_time' => '08:00', 'close_time' => '12:00'],
            'minggu' => ['is_open' => false, 'open_time' => '08:00', 'close_time' => '12:00'],
        ];

        $operationalHours = array_merge($defaultHours, $operationalHours);

        $data = [
            'contact_phone' => Setting::getSetting('contact_phone', ''),
            'contact_whatsapp' => Setting::getSetting('contact_whatsapp', ''),
            'contact_email' => Setting::getSetting('contact_email', ''),
            'contact_latitude' => Setting::getSetting('contact_latitude', '-0.8924096'),
            'contact_longitude' => Setting::getSetting('contact_longitude', '119.8295628'),
            'contact_address' => Setting::getSetting('contact_address', ''),
            'operational_hours' => $operationalHours,
            'google_maps_embed' => Setting::getSetting('google_maps_embed', ''),
            'facebook_url' => Setting::getSetting('facebook_url', ''),
            'instagram_url' => Setting::getSetting('instagram_url', ''),
            'youtube_url' => Setting::getSetting('youtube_url', ''),
            'tiktok_url' => Setting::getSetting('tiktok_url', ''),
        ];

        return response()->json(compact('data'));
    }

    public function updateDetailWeb(Request $request)
    {
        $request->validate([
            'contact_phone' => 'nullable|string|max:50',
            'contact_whatsapp' => 'nullable|string|max:50',
            'contact_email' => 'nullable|email|max:255',
            'contact_latitude' => 'nullable|string|max:50',
            'contact_longitude' => 'nullable|string|max:50',
            'contact_address' => 'nullable|string',
            'google_maps_embed' => 'nullable|string',
            'facebook_url' => 'nullable|url|max:500',
            'instagram_url' => 'nullable|url|max:500',
            'youtube_url' => 'nullable|url|max:500',
            'tiktok_url' => 'nullable|url|max:500',
        ]);

        Setting::setSetting('contact_phone', $request->contact_phone);
        Setting::setSetting('contact_whatsapp', $request->contact_whatsapp);
        Setting::setSetting('contact_email', $request->contact_email);
        Setting::setSetting('contact_latitude', $request->contact_latitude);
        Setting::setSetting('contact_longitude', $request->contact_longitude);
        Setting::setSetting('contact_address', $request->contact_address);
        Setting::setSetting('google_maps_embed', $request->google_maps_embed);
        Setting::setSetting('facebook_url', $request->facebook_url);
        Setting::setSetting('instagram_url', $request->instagram_url);
        Setting::setSetting('youtube_url', $request->youtube_url);
        Setting::setSetting('tiktok_url', $request->tiktok_url);

        $operationalHours = [];
        $days = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
        foreach ($days as $day) {
            $operationalHours[$day] = [
                'is_open' => $request->input("hours_{$day}_open", false) ? true : false,
                'open_time' => $request->input("hours_{$day}_start", '08:00'),
                'close_time' => $request->input("hours_{$day}_end", '16:00'),
            ];
        }
        Setting::setSetting('operational_hours', json_encode($operationalHours), 'json');

        Setting::clearCache();
        \Illuminate\Support\Facades\Cache::forget('site_info_shared');

        return response()->json([
            'success' => true,
            'message' => 'Detail Website berhasil diperbarui!'
        ]);
    }

    public function reverseGeocode(Request $request)
    {
        $request->validate([
            'lat' => 'required|numeric',
            'lon' => 'required|numeric',
        ]);

        try {
            $lat = $request->lat;
            $lon = $request->lon;

            $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lon}&zoom=18&addressdetails=1";

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_USERAGENT, 'TNLL Website/1.0');
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode === 200 && $response) {
                $data = json_decode($response, true);
                if (isset($data['display_name'])) {
                    return response()->json([
                        'success' => true,
                        'address' => $data['display_name'],
                        'details' => $data['address'] ?? null,
                    ]);
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menemukan alamat untuk koordinat tersebut.',
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function aiSettings()
    {
        $apiKey = Setting::getSetting('ai_api_key', '');
        $liveApiKey = Setting::getSetting('ai_live_api_key', '');

        $data = [
            'ai_provider' => Setting::getSetting('ai_provider', 'google_gemini'),
            'ai_base_url' => Setting::getSetting('ai_base_url', 'https://generativelanguage.googleapis.com/v1beta/openai/'),
            'ai_api_key' => $apiKey,
            'has_api_key' => !empty($apiKey) || !empty(config('openrouter.api_key')),
            'ai_fallback_keys' => Setting::getSetting('ai_fallback_keys', ''),
            'ai_model' => Setting::getSetting('ai_model', 'gemini-3.5-flash-lite'),
            'ai_live_model' => Setting::getSetting('ai_live_model', 'gemini-3.1-flash-live-preview'),
            'ai_live_api_key' => $liveApiKey,
            'has_live_api_key' => !empty($liveApiKey),
            'ai_live_voice' => Setting::getSetting('ai_live_voice', 'id-female'),
            'ai_fallback_provider' => Setting::getSetting('ai_fallback_provider', 'openrouter'),
            'ai_fallback_model' => Setting::getSetting('ai_fallback_model', 'gemini-3.5-flash'),
            'ai_system_prompt' => Setting::getSetting('ai_system_prompt', ''),
        ];

        return response()->json(['data' => $data]);
    }

    public function updateAiSettings(Request $request)
    {
        $request->validate([
            'ai_provider' => 'required|string|in:google_gemini,openrouter,openai_custom,anthropic',
            'ai_base_url' => 'nullable|string|max:500',
            'ai_api_key' => 'nullable|string|max:500',
            'ai_fallback_keys' => 'nullable|string|max:5000',
            'ai_model' => 'required|string|max:100',
            'ai_live_model' => 'nullable|string|max:100',
            'ai_live_api_key' => 'nullable|string|max:500',
            'ai_live_voice' => 'nullable|string|max:50',
            'ai_fallback_provider' => 'nullable|string|max:100',
            'ai_fallback_model' => 'nullable|string|max:100',
            'ai_system_prompt' => 'nullable|string|max:10000',
        ]);

        Setting::setSetting('ai_provider', $request->input('ai_provider', 'google_gemini'));
        Setting::setSetting('ai_base_url', $request->input('ai_base_url', ''));
        
        if ($request->filled('ai_api_key')) {
            Setting::setSetting('ai_api_key', $request->input('ai_api_key'));
        }

        Setting::setSetting('ai_fallback_keys', $request->input('ai_fallback_keys', ''));
        Setting::setSetting('ai_model', $request->input('ai_model', 'gemini-3.5-flash-lite'));
        Setting::setSetting('ai_live_model', $request->input('ai_live_model', 'gemini-3.1-flash-live-preview'));

        if ($request->filled('ai_live_api_key')) {
            Setting::setSetting('ai_live_api_key', $request->input('ai_live_api_key'));
        }

        Setting::setSetting('ai_live_voice', $request->input('ai_live_voice', 'id-female'));
        Setting::setSetting('ai_fallback_provider', $request->input('ai_fallback_provider', 'openrouter'));
        Setting::setSetting('ai_fallback_model', $request->input('ai_fallback_model', 'gemini-3.5-flash'));
        Setting::setSetting('ai_system_prompt', $request->input('ai_system_prompt', ''));

        Setting::clearCache();
        \Illuminate\Support\Facades\Cache::forget('tnll_ai_live_knowledge');

        return response()->json([
            'success' => true,
            'message' => 'Konfigurasi AI Chatbot & Live Agent berhasil diperbarui!'
        ]);
    }

    public function testAiConnection(Request $request)
    {
        $request->validate([
            'provider' => 'required|string',
            'base_url' => 'nullable|string',
            'api_key' => 'nullable|string',
            'model' => 'required|string',
        ]);

        $provider = $request->input('provider');
        $baseUrl = $request->input('base_url');
        $apiKey = $request->input('api_key');
        $model = $request->input('model');

        // Fallback to stored API key if not provided in form
        if (empty($apiKey)) {
            $apiKey = Setting::getSetting('ai_api_key', config('openrouter.api_key', ''));
        }

        if (empty($apiKey)) {
            return response()->json([
                'success' => false,
                'message' => 'API Key wajib diisi untuk menguji koneksi.'
            ], 422);
        }

        if (empty($baseUrl)) {
            if ($provider === 'google_gemini') {
                $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/openai/';
            } elseif ($provider === 'openrouter') {
                $baseUrl = 'https://openrouter.ai/api/v1';
            } else {
                $baseUrl = 'https://generativelanguage.googleapis.com/v1beta/openai/';
            }
        }

        $endpoint = rtrim($baseUrl, '/');
        if (!str_ends_with($endpoint, '/chat/completions')) {
            $endpoint .= '/chat/completions';
        }

        $startTime = microtime(true);

        try {
            $headers = [
                'Authorization' => 'Bearer ' . $apiKey,
                'Content-Type' => 'application/json',
                'HTTP-Referer' => config('openrouter.site_url', config('app.url', 'http://localhost')),
                'X-Title' => 'TNLL Connection Test',
            ];

            if ($provider === 'google_gemini' || str_contains($endpoint, 'googleapis.com')) {
                $headers['x-goog-api-key'] = $apiKey;
            }

            $response = \Illuminate\Support\Facades\Http::timeout(20)
                ->withoutVerifying()
                ->withHeaders($headers)
                ->post($endpoint, [
                    'model' => $model,
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => 'Halo AI! Apakah koneksi berhasil? Jawab singkat dalam 5 kata.'
                        ]
                    ],
                    'max_tokens' => 50,
                    'temperature' => 0.2,
                ]);

            $latencyMs = round((microtime(true) - $startTime) * 1000);

            if ($response->successful()) {
                $data = $response->json();
                $reply = $data['choices'][0]['message']['content'] ?? 'Koneksi Sukses';

                return response()->json([
                    'success' => true,
                    'latency_ms' => $latencyMs,
                    'reply' => trim($reply),
                    'model' => $model,
                    'message' => "Koneksi berhasil! Respons diterima dalam {$latencyMs} ms."
                ]);
            }

            $status = $response->status();
            $body = $response->body();

            return response()->json([
                'success' => false,
                'status_code' => $status,
                'message' => "Gagal terhubung ke API (Status {$status}): " . substr(strip_tags($body), 0, 200)
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan jaringan/koneksi: ' . $e->getMessage()
            ], 500);
        }
    }
}

