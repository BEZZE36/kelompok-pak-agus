<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    #[DataProvider('spaPagesProvider')]
    public function test_spa_pages_return_app_shell(string $uri): void
    {
        $this->get($uri)
            ->assertStatus(200)
            ->assertViewIs('app');
    }

    public static function spaPagesProvider(): array
    {
        return [
            ['/'],
            ['/login'],
            ['/register'],
            ['/forgot-password'],
            ['/destinations'],
            ['/explore/map'],
            ['/about'],
            ['/offline'],
        ];
    }

    /**
     * Unknown routes fall through to the SPA catch-all.
     */
    public function test_unknown_page_still_renders_spa_shell(): void
    {
        $this->get('/rute-tidak-dikenal')
            ->assertStatus(200)
            ->assertViewIs('app');
    }
}
