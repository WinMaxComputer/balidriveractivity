<?php

namespace Tests\Feature;

use App\Http\Controllers\SitemapPageController;
use RuntimeException;
use Tests\TestCase;

class SitemapPageTest extends TestCase
{
    public function test_localized_sitemap_displays_the_public_xml_urls_and_footer_link(): void
    {
        $groups = SitemapPageController::readSitemap(public_path('sitemap.xml'));
        $response = $this->get('/id/sitemap')->assertOk()
            ->assertSee('Temukan perjalanan Anda')
            ->assertSee('Bahasa Indonesia')
            ->assertSee('English')
            ->assertSee(route('sitemap.page', ['locale' => 'id']))
            ->assertSee(route('sitemap.page', ['locale' => 'en']));

        foreach ($groups as $sections) {
            foreach ($sections as $links) {
                foreach ($links as $link) {
                    $response->assertSee('href="'.e($link['url']).'"', false);
                }
            }
        }

        $this->get('/en/sitemap')->assertOk()->assertSee('Find your way around');
    }

    public function test_sitemap_reader_groups_urls_and_handles_an_empty_sitemap(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sitemap');
        try {
            file_put_contents($path, '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
                .'<url><loc>https://example.com/en</loc></url>'
                .'<url><loc>https://example.com/id/destinations/pantai-bali</loc></url>'
                .'<url><loc>https://example.com/contact</loc></url></urlset>');
            $groups = SitemapPageController::readSitemap($path);
            $this->assertSame('Home', $groups['en']['pages'][0]['label']);
            $this->assertSame('Pantai Bali', $groups['id']['destinations'][0]['label']);
            $this->assertSame('https://example.com/contact', $groups['other']['pages'][0]['url']);

            file_put_contents($path, '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>');
            $this->assertSame([], SitemapPageController::readSitemap($path));
        } finally {
            unlink($path);
        }
    }

    public function test_sitemap_reader_reports_invalid_xml(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sitemap');
        try {
            file_put_contents($path, '<urlset>');
            $this->expectException(RuntimeException::class);
            SitemapPageController::readSitemap($path);
        } finally {
            unlink($path);
        }
    }
}
