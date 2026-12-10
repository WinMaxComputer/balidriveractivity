<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;
use RuntimeException;

class SitemapPageController extends Controller
{
    public function index()
    {
        return view('pages.sitemap', ['groups' => self::readSitemap(public_path('sitemap.xml'))]);
    }

    public static function readSitemap(string $path): array
    {
        $contents = \Illuminate\Support\Facades\File::get($path);
        $previous = libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string($contents, \SimpleXMLElement::class, LIBXML_NONET);
            if ($xml === false || $xml->getName() !== 'urlset'
                || !in_array('http://www.sitemaps.org/schemas/sitemap/0.9', $xml->getNamespaces(), true)) {
                throw new RuntimeException('The public sitemap is not a valid sitemap URL set.');
            }

            $groups = [];
            foreach ($xml->children('http://www.sitemaps.org/schemas/sitemap/0.9')->url as $entry) {
                $url = trim((string) $entry->loc);
                $parts = parse_url($url);
                if (!filter_var($url, FILTER_VALIDATE_URL) || !is_array($parts)
                    || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
                    throw new RuntimeException('The public sitemap contains an invalid URL.');
                }

                $segments = array_values(array_filter(explode('/', trim($parts['path'] ?? '', '/')), 'strlen'));
                $language = in_array($segments[0] ?? '', ['en', 'id'], true) ? array_shift($segments) : 'other';
                $section = count($segments) > 1 ? $segments[0] : 'pages';
                $label = $segments ? Str::headline(rawurldecode(end($segments))) : ($language === 'id' ? 'Beranda' : 'Home');
                $groups[$language][$section][] = ['url' => $url, 'label' => $label];
            }

            return $groups;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
