<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;

use App\Models\Skin;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SeoController extends Controller
{

    public function robots(): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Allow: /',
            '',
            'Sitemap: ' . url('/sitemap.xml'),
        ]);

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }


    public function sitemap(): Response
    {
        $urls = collect([
            [
                'loc' => route('home'),
                'lastmod' => null,
                'changefreq' => 'weekly',
                'priority' => '1.0',
            ],
            [
                'loc' => route('collection.index'),
                'lastmod' => null,
                'changefreq' => 'weekly',
                'priority' => '0.9',
            ],
        ]);

        $characters = Skin::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['slug', 'updated_at']);

        foreach ($characters as $character) {
            $urls->push([
                'loc' => route('characters.show', [
                    'skin' => $character->slug,
                ]),
                'lastmod' => $character->updated_at?->toAtomString(),
                'changefreq' => 'monthly',
                'priority' => '0.8',
            ]);
        }

        return response()
            ->view('seo.sitemap', [
                'urls' => $urls,
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
