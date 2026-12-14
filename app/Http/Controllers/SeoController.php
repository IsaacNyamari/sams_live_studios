<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SeoController extends Controller
{
    /**
     * Public routes listed in the XML sitemap, with their change frequency and priority.
     *
     * @var array<string, array{0: string, 1: string}>
     */
    private const array PAGES = [
        'home' => ['weekly', '1.0'],
        'services' => ['monthly', '0.9'],
        'about' => ['monthly', '0.8'],
        'portfolio' => ['weekly', '0.8'],
        'gallery.index' => ['weekly', '0.7'],
        'contact' => ['yearly', '0.8'],
        'donate' => ['monthly', '0.6'],
        'live' => ['weekly', '0.6'],
        'faqs' => ['monthly', '0.5'],
        'legal.booking' => ['yearly', '0.4'],
        'legal.privacy' => ['yearly', '0.2'],
        'legal.terms' => ['yearly', '0.2'],
    ];

    public function sitemap(): Response
    {
        $xml = view('seo.sitemap', ['pages' => self::PAGES])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = app()->isProduction()
            ? ['User-agent: *', 'Disallow: /admin', 'Disallow: /dashboard', 'Disallow: /settings', '', 'Sitemap: '.route('sitemap')]
            : ['User-agent: *', 'Disallow: /'];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
