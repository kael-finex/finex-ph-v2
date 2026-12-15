<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandingAndHeadTest extends TestCase
{
    public function test_official_branding_and_favicon_assets_exist(): void
    {
        $expectedFiles = [
            public_path('images/branding/finex-logo-full.webp'),
            public_path('images/branding/finex-logo-icon.webp'),
            public_path('images/branding/finex-icon-192.png'),
            public_path('images/branding/finex-icon-512.png'),
            public_path('favicon.ico'),
            public_path('favicon-16x16.png'),
            public_path('favicon-32x32.png'),
            public_path('apple-touch-icon.png'),
            public_path('site.webmanifest'),
        ];

        foreach ($expectedFiles as $path) {
            $this->assertFileExists($path);
        }

        $this->assertFileDoesNotExist(public_path('favicon.svg'));
    }

    public function test_welcome_and_login_pages_declare_finex_title_and_official_favicons(): void
    {
        foreach (['/', '/login'] as $uri) {
            $response = $this->get($uri);
            $response->assertOk();
            $response->assertSee('FINEX.PH | Integrated Lending Management System', false);
            $response->assertSee('/favicon-32x32.png', false);
            $response->assertSee('/favicon-16x16.png', false);
            $response->assertSee('/apple-touch-icon.png', false);
            $response->assertSee('/site.webmanifest', false);
            $response->assertDontSee('/favicon.svg', false);
        }
    }
}
