<?php

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class GenerateRssFeed extends Command
{
    protected $signature = 'feed:generate';
    protected $description = 'Generate RSS feed XML files for blog and news';

    public function handle()
    {
        $this->info('Generating RSS feeds...');
        $baseUrl = rtrim(config('app.url'), '/');
        $siteName = 'TNLL Explore';

        $blogArticles = Article::published()
            ->where('category', 'blog')
            ->latest('published_at')
            ->take(20)
            ->get();

        $this->generateFeed($blogArticles, "{$siteName} - Blog", 'Artikel terbaru tentang Taman Nasional Lore Lindu', "{$baseUrl}/blog", '/blog/', 'feed-blog.xml');

        $newsArticles = Article::published()
            ->where('category', 'berita')
            ->latest('published_at')
            ->take(20)
            ->get();

        $this->generateFeed($newsArticles, "{$siteName} - Berita", 'Berita terbaru dari Taman Nasional Lore Lindu', "{$baseUrl}/news", '/news/', 'feed-news.xml');

        $this->info('RSS feeds generated successfully.');
        return Command::SUCCESS;
    }

    private function generateFeed($items, string $title, string $description, string $link, string $prefix, string $filename): void
    {
        $baseUrl = rtrim(config('app.url'), '/');

        $xml = '';
        $xml .= '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' . PHP_EOL;
        $xml .= '<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">' . PHP_EOL;
        $xml .= '<channel>' . PHP_EOL;
        $xml .= '  <title>' . htmlspecialchars($title) . '</title>' . PHP_EOL;
        $xml .= '  <link>' . htmlspecialchars($link) . '</link>' . PHP_EOL;
        $xml .= '  <description>' . htmlspecialchars($description) . '</description>' . PHP_EOL;
        $xml .= '  <language>id</language>' . PHP_EOL;
        $xml .= '  <atom:link href="' . htmlspecialchars("{$baseUrl}/{$filename}") . '" rel="self" type="application/rss+xml"/>' . PHP_EOL;
        $xml .= '  <lastBuildDate>' . now()->toRfc2822String() . '</lastBuildDate>' . PHP_EOL;

        foreach ($items as $item) {
            $itemUrl = $baseUrl . $prefix . $item->slug;
            $pubDate = ($item->published_at ?? $item->created_at)->toRfc2822String();
            $rawExcerpt = $item->excerpt ?? Str::limit(strip_tags($item->content ?? ''), 200);
            $excerpt = htmlspecialchars(strip_tags($rawExcerpt));

            $xml .= '  <item>' . PHP_EOL;
            $xml .= '    <title>' . htmlspecialchars($item->title) . '</title>' . PHP_EOL;
            $xml .= '    <link>' . htmlspecialchars($itemUrl) . '</link>' . PHP_EOL;
            $xml .= '    <guid isPermaLink="true">' . htmlspecialchars($itemUrl) . '</guid>' . PHP_EOL;
            $xml .= '    <pubDate>' . $pubDate . '</pubDate>' . PHP_EOL;
            $xml .= '    <description>' . $excerpt . '</description>' . PHP_EOL;
            $xml .= '  </item>' . PHP_EOL;
        }

        $xml .= '</channel>' . PHP_EOL;
        $xml .= '</rss>' . PHP_EOL;

        File::put(public_path($filename), $xml);
    }
}
