<?php

namespace App\Http\Controllers\Chat;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Article;
use App\Models\Destination;
use App\Models\Fauna;
use App\Models\Flora;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotController extends Controller
{
    /**
     * Handle standard text / voice-to-text chat request
     */
    public function chat(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:4000',
            'history' => 'nullable|array',
        ]);

        $userMessage = trim($request->input('message'));
        $history = $request->input('history', []);

        Log::info('Chatbot request received: ' . substr($userMessage, 0, 80));

        $systemContext = $this->buildSystemContext(false);

        return $this->executeAiWithFailover($systemContext, $userMessage, $history, false);
    }

    /**
     * Handle voice live mode (Gemini Live Agent conversation)
     */
    public function liveChat(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:4000',
            'history' => 'nullable|array',
        ]);

        $userMessage = trim($request->input('message'));
        $history = $request->input('history', []);

        Log::info('Live Agent voice request received: ' . substr($userMessage, 0, 80));

        $systemContext = $this->buildSystemContext(true);

        return $this->executeAiWithFailover($systemContext, $userMessage, $history, true);
    }

    /**
     * Cascading Failover & Auto-Retry Engine across Multi-Key Pool and Multi-Provider
     */
    protected function executeAiWithFailover(string $systemContext, string $userMessage, array $history = [], bool $isLive = false): JsonResponse
    {
        $cards = $isLive ? [] : $this->buildLinkCards($userMessage);

        // 1. Resolve Provider & Key Pools
        $provider = Setting::getSetting('ai_provider', 'google_gemini');
        $baseUrl = Setting::getSetting('ai_base_url', 'https://generativelanguage.googleapis.com/v1beta/openai/');
        
        // Models list with priority order
        if ($isLive) {
            $primaryModel = Setting::getSetting('ai_live_model', 'gemini-3.1-flash-live-preview');
            $modelCandidates = array_unique([
                $primaryModel,
                'gemini-3.5-flash-lite',
                'gemini-3.5-flash',
                'gemini-2.5-flash',
                'gemini-2.0-flash',
            ]);
        } else {
            $primaryModel = Setting::getSetting('ai_model', 'gemini-3.5-flash-lite');
            $modelCandidates = array_unique([
                $primaryModel,
                'gemini-3.5-flash-lite',
                'gemini-3.5-flash',
                'gemini-2.5-flash',
                'gemini-1.5-flash',
            ]);
        }

        // Collect primary and fallback API keys
        $keyPool = $this->resolveApiKeyPool($isLive);

        // Build messages payload
        $messages = [
            [
                'role' => 'system',
                'content' => $systemContext
            ]
        ];

        if (!empty($history) && is_array($history)) {
            $recent = array_slice($history, -6);
            foreach ($recent as $item) {
                if (isset($item['text']) && isset($item['isUser'])) {
                    $messages[] = [
                        'role' => $item['isUser'] ? 'user' : 'assistant',
                        'content' => (string) $item['text']
                    ];
                }
            }
        }

        $messages[] = [
            'role' => 'user',
            'content' => $userMessage
        ];

        // Ensure endpoint ends with /chat/completions
        $endpoint = rtrim($baseUrl, '/');
        if (!str_ends_with($endpoint, '/chat/completions')) {
            $endpoint .= '/chat/completions';
        }

        // =========================================================================
        // TIER 1: MULTI-KEY & MULTI-MODEL RETRY LOOP (PRIMARY PROVIDER)
        // =========================================================================
        $attemptCount = 0;

        foreach ($keyPool as $keyIndex => $apiKey) {
            if (empty($apiKey)) continue;

            foreach ($modelCandidates as $model) {
                $attemptCount++;
                Log::info("AI Attempt #{$attemptCount} [Key #{$keyIndex}, Model: {$model}]");

                try {
                    $headers = [
                        'Authorization' => 'Bearer ' . $apiKey,
                        'Content-Type' => 'application/json',
                        'HTTP-Referer' => config('openrouter.site_url', config('app.url', 'http://localhost')),
                        'X-Title' => 'TNLL Smart Assistant',
                    ];

                    if ($provider === 'google_gemini' || str_contains($endpoint, 'googleapis.com')) {
                        $headers['x-goog-api-key'] = $apiKey;
                    }

                    $response = Http::timeout(18)
                        ->withoutVerifying()
                        ->withHeaders($headers)
                        ->post($endpoint, [
                            'model' => $model,
                            'messages' => $messages,
                            'temperature' => $isLive ? 0.6 : 0.7,
                            'max_tokens' => $isLive ? 350 : 1200,
                        ]);

                    if ($response->successful()) {
                        $data = $response->json();
                        $reply = $data['choices'][0]['message']['content'] ?? null;

                        if (!empty($reply)) {
                            Log::info("AI Successful on Attempt #{$attemptCount} (Model: {$model})");
                            return response()->json([
                                'success' => true,
                                'reply' => trim($reply),
                                'model' => $model,
                                'is_live' => $isLive,
                                'cards' => $cards,
                            ]);
                        }
                    }

                    $status = $response->status();
                    $bodySnippet = substr($response->body(), 0, 250);
                    Log::warning("AI Attempt #{$attemptCount} Failed (Status {$status}): {$bodySnippet}");

                    // If rate limited (429) or quota exceeded, break inner model loop to try NEXT API key!
                    if ($status === 429 || str_contains($bodySnippet, 'RESOURCE_EXHAUSTED') || str_contains($bodySnippet, 'quota')) {
                        Log::warning("Rate limit hit on Key #{$keyIndex}. Rotating to next API key...");
                        break; // Try next key
                    }

                    // If 404 (model deprecated or not supported on this endpoint), continue to next model in loop
                    if ($status === 404 || str_contains($bodySnippet, 'is not found') || str_contains($bodySnippet, 'no longer available')) {
                        continue;
                    }

                } catch (\Exception $e) {
                    Log::warning("AI Attempt #{$attemptCount} Exception: " . $e->getMessage());
                    continue;
                }
            }
        }

        // =========================================================================
        // TIER 2: FAILOVER TO SECONDARY PROVIDER (OPENROUTER / FALLBACK)
        // =========================================================================
        $openRouterKey = config('openrouter.api_key', env('OPENROUTER_API_KEY'));
        if (!empty($openRouterKey) && !in_array($openRouterKey, $keyPool)) {
            Log::info("Failover to OpenRouter backup provider...");
            try {
                $orResponse = Http::timeout(20)
                    ->withoutVerifying()
                    ->withHeaders([
                        'Authorization' => 'Bearer ' . $openRouterKey,
                        'HTTP-Referer' => config('openrouter.site_url', config('app.url', 'http://localhost')),
                        'X-Title' => 'TNLL Failover Chat',
                        'Content-Type' => 'application/json',
                    ])
                    ->post('https://openrouter.ai/api/v1/chat/completions', [
                        'model' => 'meta-llama/llama-3.3-70b-instruct:free',
                        'messages' => $messages,
                        'temperature' => 0.7,
                    ]);

                if ($orResponse->successful()) {
                    $orData = $orResponse->json();
                    $orReply = $orData['choices'][0]['message']['content'] ?? null;
                    if (!empty($orReply)) {
                        return response()->json([
                            'success' => true,
                            'reply' => trim($orReply),
                            'model' => 'openrouter/failover',
                            'is_live' => $isLive,
                            'cards' => $cards,
                        ]);
                    }
                }
            } catch (\Exception $e) {
                Log::error("OpenRouter failover exception: " . $e->getMessage());
            }
        }

        // =========================================================================
        // TIER 3: INTELLIGENT LOCAL FALLBACK RESPONSE (ZERO-CRASH GUARANTEE)
        // =========================================================================
        Log::warning("All remote AI providers exhausted. Using intelligent local knowledge fallback.");
        $fallbackReply = $this->generateLocalIntelligentFallback($userMessage, $isLive);

        return response()->json([
            'success' => true,
            'reply' => $fallbackReply,
            'model' => 'tnll-local-intelligence',
            'is_live' => $isLive,
            'cards' => $cards,
        ]);
    }

    /**
     * Resolve list of API keys from primary setting, live setting, and fallback keys pool
     */
    protected function resolveApiKeyPool(bool $isLive = false): array
    {
        $pool = [];

        // Primary Live Key or Main Key
        if ($isLive) {
            $liveKey = Setting::getSetting('ai_live_api_key', '');
            if (!empty($liveKey)) $pool[] = trim($liveKey);
        }

        $mainKey = Setting::getSetting('ai_api_key', '');
        if (!empty($mainKey)) $pool[] = trim($mainKey);

        // Fallback keys pool (comma or newline separated)
        $fallbackKeysText = Setting::getSetting('ai_fallback_keys', '');
        if (!empty($fallbackKeysText)) {
            $lines = preg_split('/[\r\n,;]+/', $fallbackKeysText);
            foreach ($lines as $k) {
                $trimmed = trim($k);
                if (!empty($trimmed) && !in_array($trimmed, $pool)) {
                    $pool[] = $trimmed;
                }
            }
        }

        // Config / ENV fallback
        $envKey = env('GEMINI_API_KEY', config('openrouter.api_key', ''));
        if (!empty($envKey) && !in_array($envKey, $pool)) {
            $pool[] = trim($envKey);
        }

        return array_values(array_unique(array_filter($pool)));
    }

    /**
     * Intelligent Local Knowledge Response when external APIs are temporarily unreachable
     */
    protected function generateLocalIntelligentFallback(string $message, bool $isLive = false): string
    {
        $lower = strtolower($message);

        if (str_contains($lower, 'tiket') || str_contains($lower, 'harga') || str_contains($lower, 'biaya') || str_contains($lower, 'masuk')) {
            $dists = Destination::select('name', 'entry_fee')->take(4)->get();
            $distList = $dists->map(fn($d) => "- {$d->name}: Rp " . number_format($d->entry_fee ?? 0, 0, ',', '.'))->implode("\n");
            return $isLive 
                ? "Tiket masuk wisata TNLL berkisar antara 5.000 hingga 25.000 rupiah. Anda dapat memesan e-ticketing langsung di menu Destinasi pada website kami."
                : "🎟️ **Informasi Tiket Masuk TNLL:**\n{$distList}\n\nAnda dapat memesan tiket e-ticketing dan SIMAKSI secara online melalui menu **Destinasi** pada website ini.";
        }

        if (str_contains($lower, 'megalit') || str_contains($lower, 'bada') || str_contains($lower, 'besoa') || str_contains($lower, 'napu') || str_contains($lower, 'palindo')) {
            return $isLive
                ? "Situs Megalitikum Lore Lindu tersebar di Lembah Bada, Besoa, dan Napu dengan patung manusia purba tertua seperti Patung Palindo setinggi 4,5 meter berusia ribuan tahun."
                : "🗿 **Situs Megalitikum Taman Nasional Lore Lindu:**\nTNLL memiliki ratusan patung batu megalitik berusia lebih dari 3.000 tahun di Lembah Bada, Besoa, dan Napu. Patung paling ikonik adalah **Patung Palindo** (setinggi 4,5 meter), **Patung Sepe**, dan **Kalamba batu** peninggalan leluhur.";
        }

        if (str_contains($lower, 'fauna') || str_contains($lower, 'hewan') || str_contains($lower, 'satwa') || str_contains($lower, 'burung') || str_contains($lower, 'anoa')) {
            return $isLive
                ? "Satwa endemik terkenal di Lore Lindu antara lain Anoa, Babirusa, Tarsius kerdil, Kuskus Beruang, Burung Maleo, dan Rangkong Julang Sulawesi."
                : "🐾 **Satwa Endemik & Keanekaragaman Fauna TNLL:**\n- **Anoa Dataran Rendah & Pegunungan** (Bubalus depressicornis)\n- **Babirusa** (Babyrousa babyrussa)\n- **Tarsius Kerdil** (Tarsius pumilus)\n- **Burung Maleo & Julang Sulawesi**\n- Danau Tambing merupakan surga birdwatching dunia dengan lebih dari 267 spesies burung!";
        }

        if (str_contains($lower, 'tambing') || str_contains($lower, 'rano')) {
            return $isLive
                ? "Danau Tambing berada di ketinggian 1.700 meter dengan udara sejuk 10 sampai 15 derajat Celcius, sangat populer untuk camping dan birdwatching."
                : "🏕️ **Danau Tambing (Rano Tambing):**\nDanau alami di ketinggian 1.700 mdpl dengan suhu sejuk (10–15°C malam hari). Destinasi utama untuk berkemah (camping ground) dan pengamatan burung kelas dunia.";
        }

        if (str_contains($lower, 'kontak') || str_contains($lower, 'alamat') || str_contains($lower, 'telepon') || str_contains($lower, 'wa')) {
            $addr = Setting::getSetting('contact_address', 'Jl. Prof. Dr. Yamin No. 17, Palu');
            $phone = Setting::getSetting('contact_phone', '(0451) 421 679');
            $wa = Setting::getSetting('contact_whatsapp', '+62 812 3456 7890');
            return "📞 **Kontak Resmi Balai Besar TNLL:**\n- Alamat: {$addr}\n- Telepon: {$phone}\n- WhatsApp: {$wa}\n- Jam Operasional: Setiap hari 07:00 - 17:00 WITA.";
        }

        return $isLive
            ? "Halo! Saya asisten suara Taman Nasional Lore Lindu. Saya siap membantu Anda dengan informasi destinasi, tiket masuk, flora fauna, dan keajaiban megalitikum Lembah Bada."
            : "Halo! Saya asisten virtual cerdas **Taman Nasional Lore Lindu (TNLL)**. Anda dapat menanyakan tentang:\n- 📍 **Destinasi Wisata** (Danau Tambing, Danau Lindu, Gn. Nokilalaki)\n- 🗿 **Situs Megalitikum** (Lembah Bada, Besoa, Napu, Patung Palindo)\n- 🐾 **Flora & Fauna Endemik** (Anoa, Babirusa, Tarsius, Maleo, Kayu Eboni)\n- 🎟️ **Pemesanan Tiket Online & SIMAKSI**\n\nAda yang bisa saya bantu untuk kunjungan Anda?";
    }

    /**
     * Build a small, allow-listed set of navigational cards from published TNLL data.
     * Cards are generated by the application, never from untrusted model output.
     */
    protected function buildLinkCards(string $message): array
    {
        $query = Str::lower($message);
        $cards = collect();

        try {
            if ($this->containsAny($query, ['destinasi', 'wisata', 'tiket', 'tambing', 'danau', 'bada', 'megalit', 'gunung', 'lindu'])) {
                $destinations = Destination::active()
                    ->with('primaryImage')
                    ->orderByDesc('is_featured')
                    ->orderByDesc('rating')
                    ->take(12)
                    ->get()
                    ->sortByDesc(fn (Destination $item) => str_contains($query, Str::lower($item->name)) ? 10 : 0)
                    ->take(3);

                foreach ($destinations as $item) {
                    $cards->push([
                        'type' => 'Destinasi',
                        'title' => $item->name,
                        'description' => Str::limit(strip_tags($item->short_description ?: $item->description), 92),
                        'image' => $item->primary_image_url,
                        'href' => "/destinations/{$item->slug}",
                        'cta' => 'Lihat destinasi',
                    ]);
                }
            }

            if ($cards->count() < 3 && $this->containsAny($query, ['flora', 'tumbuhan', 'tanaman', 'anggrek', 'eboni', 'kantong semar'])) {
                foreach (Flora::active()->ordered()->take(3 - $cards->count())->get() as $item) {
                    $cards->push([
                        'type' => 'Flora',
                        'title' => $item->name,
                        'description' => Str::limit($item->scientific_name ?: strip_tags($item->description), 92),
                        'image' => $item->image_url,
                        'href' => "/flora/{$item->slug}",
                        'cta' => 'Kenali flora',
                    ]);
                }
            }

            if ($cards->count() < 3 && $this->containsAny($query, ['fauna', 'satwa', 'hewan', 'anoa', 'maleo', 'tarsius', 'burung'])) {
                foreach (Fauna::active()->ordered()->take(3 - $cards->count())->get() as $item) {
                    $cards->push([
                        'type' => 'Fauna',
                        'title' => $item->name,
                        'description' => Str::limit($item->scientific_name ?: strip_tags($item->description), 92),
                        'image' => $item->image_url,
                        'href' => "/fauna/{$item->slug}",
                        'cta' => 'Kenali fauna',
                    ]);
                }
            }

            if ($cards->isEmpty() && $this->containsAny($query, ['blog', 'artikel', 'cerita', 'panduan'])) {
                foreach (Article::published()->where('category', '!=', 'berita')->latest('published_at')->take(3)->get() as $item) {
                    $cards->push($this->articleCard($item, 'Artikel', '/blog/'));
                }
            }

            if ($cards->isEmpty() && $this->containsAny($query, ['berita', 'kabar', 'pengumuman', 'terbaru'])) {
                foreach (Article::published()->where('category', 'berita')->latest('published_at')->take(3)->get() as $item) {
                    $cards->push($this->articleCard($item, 'Berita', '/news/'));
                }
            }

            if ($cards->isEmpty() && $this->containsAny($query, ['galeri', 'foto', 'video'])) {
                $cards->push($this->navigationCard('Galeri', 'Galeri TNLL', 'Lihat foto dan video dari kawasan Lore Lindu.', '/assets/galleries/sunset-danau.webp', '/gallery'));
            }

            if ($cards->isEmpty() && $this->containsAny($query, ['peta', 'lokasi', 'arah', 'rute'])) {
                $cards->push($this->navigationCard('Peta', 'Peta Interaktif', 'Temukan lokasi destinasi dan buka petunjuk arah.', '/assets/destinations/danau-lindu.webp', '/explore/map'));
            }

            if ($cards->isEmpty() && $this->containsAny($query, ['kontak', 'telepon', 'whatsapp', 'alamat'])) {
                $cards->push($this->navigationCard('Layanan', 'Hubungi TNLL', 'Buka informasi kontak resmi Balai Besar TNLL.', '/assets/destinations/lembah-bada.webp', '/contact'));
            }
        } catch (\Throwable $error) {
            Log::warning('Assistant link cards could not be built: '.$error->getMessage());
            return [];
        }

        return $cards->take(3)->values()->all();
    }

    protected function articleCard(Article $article, string $type, string $prefix): array
    {
        return [
            'type' => $type,
            'title' => $article->title,
            'description' => Str::limit(strip_tags($article->excerpt ?: $article->content), 92),
            'image' => $article->image_url,
            'href' => $prefix.$article->slug,
            'cta' => $type === 'Berita' ? 'Baca berita' : 'Baca artikel',
        ];
    }

    protected function navigationCard(string $type, string $title, string $description, string $image, string $href): array
    {
        return compact('type', 'title', 'description', 'image', 'href') + ['cta' => 'Buka halaman'];
    }

    protected function containsAny(string $message, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (str_contains($message, $keyword)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Build Super Intelligent Knowledge Base for TNLL (Encyclopedia + Live Database RAG)
     */
    protected function buildSystemContext(bool $isLiveVoice = false): string
    {
        $adminPrompt = Setting::getSetting('ai_system_prompt', '');

        $dbKnowledge = Cache::remember('tnll_ai_live_knowledge', 300, function () {
            $destinations = Destination::where('is_active', true)
                ->with(['category:id,name', 'prices'])
                ->take(15)
                ->get()
                ->map(function ($d) {
                    $priceText = $d->prices->isNotEmpty() 
                        ? $d->prices->map(fn($p) => "{$p->name}: Rp " . number_format($p->price, 0, ',', '.'))->implode(', ')
                        : 'Sesuai regulasi SIMAKSI';
                    $location = trim(($d->address ?? '') . ' ' . ($d->city ?? ''));
                    return "- {$d->name} (Kategori: " . ($d->category->name ?? 'Wisata Alam') . ", Tiket: [{$priceText}], Lokasi: {$location}): " . substr(strip_tags($d->description ?? ''), 0, 150) . "...";
                })
                ->implode("\n");

            $flora = Flora::select('id', 'name', 'scientific_name', 'conservation_status', 'description')
                ->take(8)
                ->get()
                ->map(fn($f) => "- {$f->name} ({$f->scientific_name}, Status: {$f->conservation_status}): " . substr(strip_tags($f->description ?? ''), 0, 120) . "...")
                ->implode("\n");

            $fauna = Fauna::select('id', 'name', 'scientific_name', 'conservation_status', 'description')
                ->take(8)
                ->get()
                ->map(fn($f) => "- {$f->name} ({$f->scientific_name}, Status: {$f->conservation_status}): " . substr(strip_tags($f->description ?? ''), 0, 120) . "...")
                ->implode("\n");

            $announcements = Announcement::where('is_active', true)
                ->select('title', 'message')
                ->latest()
                ->take(3)
                ->get()
                ->map(fn($a) => "- [PENGUMUMAN] {$a->title}: " . substr(strip_tags($a->message ?? ''), 0, 120) . "...")
                ->implode("\n");

            $articles = Article::where('is_published', true)
                ->select('title', 'slug', 'published_at')
                ->latest('published_at')
                ->take(4)
                ->get()
                ->map(fn($n) => "- Berita: {$n->title}")
                ->implode("\n");

            $contactPhone = Setting::getSetting('contact_phone', '(0451) 421 679');
            $contactWhatsapp = Setting::getSetting('contact_whatsapp', '+62 812 3456 7890');
            $contactEmail = Setting::getSetting('contact_email', 'info@tnll.go.id');
            $contactAddress = Setting::getSetting('contact_address', 'Jl. Prof. Dr. Yamin No. 17, Palu, Sulawesi Tengah');

            return [
                'destinations' => $destinations,
                'flora' => $flora,
                'fauna' => $fauna,
                'announcements' => $announcements,
                'news' => $articles,
                'contacts' => "Alamat: {$contactAddress}\nTelepon: {$contactPhone}\nWhatsApp: {$contactWhatsapp}\nEmail: {$contactEmail}",
            ];
        });

        $encyclopedia = "
=== ENSIKLOPEDIA & INFORMASI UTAMA TAMAN NASIONAL LORE LINDU (TNLL) ===
1. PROFIL & SEJARAH:
- Terletak di Provinsi Sulawesi Tengah, mencakup Kabupaten Poso dan Kabupaten Sigi.
- Luas Kawasan: ± 217.991 hektar.
- Ditetapkan sebagai Cagar Biosfer UNESCO sejak 1977 (UNESCO Man and Biosphere) dan ASEAN Heritage Park.
- Berada di Zona Transisi Garis Wallacea, menjadikan ekosistem TNLL kaya akan perpaduan flora fauna Asia dan Australasia.

2. KEANEKARAGAMAN HAYATI (FLORA & FAUNA):
- Fauna Endemik: Anoa Dataran Rendah & Pegunungan (Bubalus depressicornis / Bubalus quarlesi), Babirusa (Babyrousa babyrussa), Tarsius Kerdil (Tarsius pumilus), Kuskus Beruang Sulawesi (Ailurops ursinus), Kera Hitam Tonkean (Macaca tonkeana), Musang Sulawesi, Burung Maleo (Macrocephalon maleo), Julang Sulawesi (Rhyticeros cassidix), Rangkong Keling. Terdapat 267+ jenis burung dengan 78 jenis endemik Sulawesi.
- Flora Khas: Pohon Kayu Eboni (Diospyros celebica), Pohon Pelangi Leda (Eucalyptus deglupta), Palem Raksasa Wanga (Pigafetta elata), Anggrek Hitam, Kantong Semar (Nepenthes pitopangii), Rotan, Damar.

3. DESTINASI WISATA UNGGULAN:
- Danau Tambing (Rano Tambing): Ketinggian 1.700 mdpl, surga pengamatan burung (birdwatching) dunia, udara sejuk (10-15°C malam hari), area perkemahan (camping ground) populer di tepi danau berkabut.
- Situs Megalitikum Lembah Bada, Besoa, dan Napu: Warisan peradaban megalitik tertua dan termegah di Indonesia (berusia lebih dari 3.000 tahun), termasuk Patung Megalit Sepe, Palindo (patung manusia terbesar setinggi 4,5m), Oba, Loga, dan Kalamba batu tempat persemayaman leluhur.
- Danau Lindu: Danau alami indah di lembah tertutup, dikelilingi permukiman etnis Kaili Lindu (Desa Puroo, Langko, Tomado, Anca).
- Puncak Gunung Nokilalaki (2.355 mdpl) & Rorekatimbu (2.610 mdpl): Jalur pendakian hutan lumut dan biodiversitas tinggi.
- Pemandian Air Panas & Air Terjun Kamarora: Rekreasi alam dan konservasi tarsius.

4. LAYANAN & NAVIGASI WEBSITE:
- Pemesanan Tiket Online: Pengunjung dapat memesan tiket e-ticketing dan SIMAKSI melalui menu 'Destinasi' atau 'Tiket' di website.
- Galeri Foto/Video: Tersedia di menu '/gallery'.
- Berita & Pengumuman: Update kegiatan konservasi dan regulasi kunjungan di '/news'.
- Aturan Pengunjung: Wajib membawa sampah kembali, dilarang berburu, dilarang merusak cagar alam/megalit, gunakan pakaian hangat dan sepatu trekking.
";

        $dbSection = "
=== DATA TERKINI DARI DATABASE WEBSITE TNLL ===
DESTINASI WISATA AKTIF:
{$dbKnowledge['destinations']}

FLORA & FAUNA PENTING:
{$dbKnowledge['flora']}
{$dbKnowledge['fauna']}

PENGUMUMAN & BERITA TERKINI:
{$dbKnowledge['announcements']}
{$dbKnowledge['news']}

KONTAK RESMI BALAI BESAR TNLL:
{$dbKnowledge['contacts']}
";

        if ($isLiveVoice) {
            return "Kamu adalah teman akrab sekaligus pemandu lokal yang lagi ngobrol santai lewat suara dengan pengunjung tentang Taman Nasional Lore Lindu (TNLL).

GAYA BICARA & KEPRIBADIAN SUARA:
1. Berbicaralah seperti manusia sungguhan yang asyik, ramah, hangat, dan santai layaknya sahabat yang menemani jalan-jalan.
2. DILARANG KERAS menggunakan bahasa robot AI, sapaan kaku, atau kalimat formal birokratis.
3. Gunakan gaya tutur lisan Indonesia yang mengalir luwes dan hidup (contoh: 'Wah asyik banget...', 'Nah, kalau di Danau Tambing itu...', 'Btw, udaranya sejuk banget lho...', 'Kamu wajib coba liat...').
4. Jawab secara RINGKAS dan ENAK DIDENGAR (cukup 2 sampai 3 kalimat pendek yang mengalir) agar suara terdengar sangat alami dan tidak membosankan.
5. DILARANG KERAS menggunakan tanda bintang (**), tanda pagar (#), kode, atau simbol apapun. Tuliskan hanya kalimat lisan yang bersih.

" . ($adminPrompt ? "CATATAN TAMBAHAN:\n{$adminPrompt}\n\n" : "") . $encyclopedia . "\n" . $dbSection;
        }

        return "Anda adalah sahabat dan asisten pemandu virtual resmi untuk pengunjung website Taman Nasional Lore Lindu (TNLL), Sulawesi Tengah.

GAYA BAHASA & KEPRIBADIAN:
1. Berbicaralah dengan bahasa manusia yang hangat, ramah, komunikatif, dan mengalir santai seperti sedang mengobrol dengan teman akrab yang sangat menguasai seluk-beluk Lore Lindu.
2. DILARANG menggunakan gaya bahasa robot atau AI yang kaku.
3. DILARANG menggunakan tanda bintang tebal markdown seperti ** pada kata/kalimat. Tuliskan teks secara bersih, rapi, dan natural tanpa tanda ** sama sekali.
4. Gunakan paragraf yang rapi dan spasi yang lega agar nyaman dibaca. Jika membuat daftar pilihan, gunakan tanda strip (-) atau emoji yang pas dan bersih.
5. Jika pengguna menyapa (misalnya 'Halo'), sambutlah dengan hangat dan tawarkan bantuan seputar keindahan alam, Danau Tambing, Situs Megalitikum Lembah Bada, flora fauna endemik, atau pemesanan tiket SIMAKSI online.
6. Berikan jawaban yang tepat, solutif, dan menyenangkan berdasarkan data TNLL.
7. Jangan mengarang URL. Aplikasi akan menambahkan kartu tautan aman untuk rekomendasi yang relevan.

" . ($adminPrompt ? "CATATAN TAMBAHAN:\n{$adminPrompt}\n\n" : "") . $encyclopedia . "\n" . $dbSection;
    }
}
