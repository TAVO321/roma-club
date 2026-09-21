<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $base = rtrim(config('app.url'), '/');

        $urls = [
            ['loc' => $base.'/', 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => $base.route('products.index', [], false), 'priority' => '0.9', 'changefreq' => 'daily'],
            ['loc' => $base.route('talles', [], false), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => $base.route('ayuda', [], false), 'priority' => '0.6', 'changefreq' => 'monthly'],
            ['loc' => $base.route('sold-out', [], false), 'priority' => '0.5', 'changefreq' => 'daily'],
            ['loc' => $base.route('offers', [], false), 'priority' => '0.7', 'changefreq' => 'daily'],
            ['loc' => $base.route('favorites', [], false), 'priority' => '0.4', 'changefreq' => 'monthly'],
        ];

        Product::active()->select(['slug', 'updated_at'])->chunk(100, function ($products) use (&$urls, $base) {
            foreach ($products as $product) {
                $urls[] = [
                    'loc' => $base.route('products.show', $product->slug, false),
                    'priority' => '0.8',
                    'changefreq' => 'weekly',
                    'lastmod' => $product->updated_at?->toDateString(),
                ];
            }
        });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $u) {
            $xml .= '<url>';
            $xml .= '<loc>'.htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8').'</loc>';
            $xml .= '<priority>'.$u['priority'].'</priority>';
            $xml .= '<changefreq>'.$u['changefreq'].'</changefreq>';
            if (! empty($u['lastmod'])) {
                $xml .= '<lastmod>'.$u['lastmod'].'</lastmod>';
            }
            $xml .= '</url>';
        }

        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
