<?php

test('every public page renders with its own title and description', function (string $route, string $title) {
    $this->get(route($route))
        ->assertOk()
        ->assertSee("<title>{$title}", false)
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.route($route).'">', false)
        ->assertSee('wire:navigate', false);
})->with([
    ['home', 'Sam&#039;s Live Studios — Live Production'],
    ['about', 'About Us | '],
    ['services', 'Services &amp; Packages | '],
    ['portfolio', 'Portfolio | '],
    ['live', 'Live Broadcast | '],
    ['contact', 'Contact Us | '],
    ['donate', 'Support the Studio Fund | '],
    ['faqs', 'Frequently Asked Questions | '],
    ['legal.privacy', 'Privacy Policy | '],
    ['legal.terms', 'Terms of Service | '],
    ['legal.booking', 'Booking Policy | '],
]);

test('the home page shows the studio contact details and booking link', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('We turn moments into')
        ->assertSee('+254 743 750 986')
        ->assertSee('info@samslivestudios.com')
        ->assertSee(config('site.booking_url'), false)
        ->assertSee('"@type":"LocalBusiness"', false);
});

test('the donate page lists the real giving channels', function () {
    $this->get(route('donate', ['method' => 'paypal']))
        ->assertOk()
        ->assertSee('samsonmutunga67@gmail.com')
        ->assertSee('https://www.paypal.com/ncp/payment/7SC6SKN9ZSP6U', false)
        ->assertSee('Payments are not processed on this website');
});

test('the portfolio can be filtered and an album opened from the url', function () {
    $this->get(route('portfolio', ['category' => 'Weddings', 'album' => 'wedding-photography']))
        ->assertOk()
        ->assertSee('Wedding pictorials of Mr. and Mrs. Jeremy.')
        ->assertSee('role="dialog"', false)
        ->assertDontSee('Behind the scenes</span>', false);
});

test('unknown portfolio filters fall back to all albums', function () {
    $this->get(route('portfolio', ['category' => 'Nope', 'album' => 'missing']))
        ->assertOk()
        ->assertSee('Behind the scenes')
        ->assertDontSee('role="dialog"', false);
});

test('faq search narrows the questions', function () {
    Livewire\Livewire::test('pages::site.faqs')
        ->set('search', 'overtime')
        ->assertSee('How is overtime charged?')
        ->assertDontSee('Which platforms can you stream to?');
});

test('services tabs only switch to known solutions', function () {
    Livewire\Livewire::test('pages::site.services')
        ->call('show', 'studio')
        ->assertSet('solution', 'studio')
        ->assertSee('Broadcast Studio Recording Sessions')
        ->call('show', 'not-a-solution')
        ->assertSet('solution', 'studio');
});

test('the sitemap lists the public pages', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('<loc>'.route('services').'</loc>', false)
        ->assertSee('<loc>'.route('gallery.index').'</loc>', false)
        ->assertSee('<loc>'.route('legal.booking').'</loc>', false);
});

test('robots.txt blocks crawling outside production', function () {
    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Disallow: /');
});

test('robots.txt points crawlers at the sitemap in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('/robots.txt')
        ->assertOk()
        ->assertSee('Sitemap: '.route('sitemap'))
        ->assertSee('Disallow: /admin');
});

test('booking buttons use the external booking form until the in-app form exists', function () {
    $this->get(route('services'))
        ->assertOk()
        ->assertSee('href="'.config('site.booking_url').'"', false);
});

test('booking buttons switch to the in-app booking form when it is available', function () {
    Route::get('book-test', fn () => 'book')->name('bookings.create');
    Route::getRoutes()->refreshNameLookups();

    $this->get(route('services'))
        ->assertOk()
        ->assertSee('href="'.route('bookings.create').'"', false)
        ->assertDontSee(config('site.booking_url'), false);
});
