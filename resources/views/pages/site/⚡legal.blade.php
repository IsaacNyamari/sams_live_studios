<?php

use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/*
 * Privacy policy, terms of service and booking policy share one page component.
 * The document key comes from the route defaults in routes/site.php.
 */
new #[Layout('layouts::site')] class extends Component
{
    /** @var array<string, array{title: string, intro: string, updated: string, sections: list<string>}> */
    private const array DOCUMENTS = [
        'privacy' => [
            'title' => 'Privacy Policy',
            'intro' => 'How we collect, use and protect your information when you visit our website, use our services or visit the studio.',
            'updated' => '14 December 2026',
            'sections' => ['Introduction', 'Information we collect', 'How we use your information', 'Information sharing', 'Data security', 'Data retention', 'Your rights', 'Cookies', 'Third-party links', "Children's privacy", 'Updates to this policy', 'Contact us'],
        ],
        'terms' => [
            'title' => 'Terms of Service',
            'intro' => 'The terms that apply when you use our website, services and facilities.',
            'updated' => '14 December 2026',
            'sections' => ['Acceptance of terms', 'Services', 'Booking and payment', 'Cancellation and rescheduling', 'Studio usage', 'Intellectual property', 'Confidentiality', 'Liability', 'Indemnification', 'Force majeure', 'Changes to services and terms', 'Governing law', 'Contact us'],
        ],
        'booking' => [
            'title' => 'Booking Policy',
            'intro' => 'Everything you need to know about booking our studio facilities and production crews.',
            'updated' => '14 December 2026',
            'sections' => ['How to book', 'Deposits', 'Cancellations', 'Rescheduling', 'Session duration and overtime', 'Technical requirements', 'Studio amenities', 'What to bring', 'Late arrival and no-shows', 'Booking enquiries'],
        ],
    ];

    #[Locked]
    public string $document = 'privacy';

    public function mount(string $document): void
    {
        abort_unless(array_key_exists($document, self::DOCUMENTS), 404);

        $this->document = $document;
    }

    /** @return array<string, mixed> */
    public function with(): array
    {
        return [
            'doc' => self::DOCUMENTS[$this->document],
            'others' => collect(['privacy' => 'legal.privacy', 'terms' => 'legal.terms', 'booking' => 'legal.booking'])
                ->except($this->document)
                ->map(fn (string $route, string $key) => ['title' => self::DOCUMENTS[$key]['title'], 'url' => route($route)]),
        ];
    }
};
?>

<div>
    <x-site.page-header eyebrow="Legal" :title="$doc['title']" :intro="$doc['intro']">
        <p class="mt-6 text-sm text-night-400">Last updated {{ $doc['updated'] }}</p>
    </x-site.page-header>

    <section class="bg-paper py-16 sm:py-20">
        <div class="site-container grid gap-12 lg:grid-cols-12">
            <aside class="lg:col-span-3">
                <nav aria-label="On this page" class="lg:sticky lg:top-32">
                    <p class="eyebrow-dark">On this page</p>
                    <ol class="mt-4 space-y-2 border-l border-night-950/10 text-sm">
                        @foreach ($doc['sections'] as $section)
                            <li><a href="#{{ Str::slug($section) }}" class="-ml-px block border-l border-transparent pl-4 text-night-600 hover:border-brand-600 hover:text-night-950">{{ $section }}</a></li>
                        @endforeach
                    </ol>
                    <p class="eyebrow-dark mt-10">Related</p>
                    <ul class="mt-4 space-y-2 text-sm">
                        @foreach ($others as $other)
                            <li><a href="{{ $other['url'] }}" wire:navigate class="font-medium text-night-950 hover:text-brand-700">{{ $other['title'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            </aside>

            <article class="prose-site lg:col-span-8 lg:col-start-5">
                @include('legal.'.$document)
            </article>
        </div>
    </section>
</div>
