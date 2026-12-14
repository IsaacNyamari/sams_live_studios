<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Services\Media\MediaLibrary;
use Database\Seeders\Concerns\ImportsSiteImages;
use Illuminate\Database\Seeder;

/**
 * Real CMS content for Sam's Live Studios: site settings and logo, the five
 * services, and the home/about pages. Taken from config/site.php, which holds
 * the content of samslivestudios.com. Safe to re-run.
 *
 * Testimonials, projects and blog posts are intentionally not seeded: the
 * existing website has none, and none should be invented.
 */
class SiteContentSeeder extends Seeder
{
    use ImportsSiteImages;

    public function run(MediaLibrary $library): void
    {
        $this->settings($library);
        $this->services($library);
        $this->pages($library);
    }

    private function settings(MediaLibrary $library): void
    {
        $settings = SiteSetting::current();
        $settings->update(['site_name' => config('site.name')]);

        $logo = $this->importImage($library, 'images/site/logo-mark.png', "Sam's Live Studios logo", "Sam's Live Studios logo");
        $settings->syncMedia('logo', [$logo->id]);
    }

    private function services(MediaLibrary $library): void
    {
        foreach (config('site.services') as $order => $data) {
            $service = Service::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => $data['title'],
                    'summary' => $data['summary'],
                    'body' => $data['body'],
                    'ideal_for' => $data['ideal_for'],
                    'is_published' => true,
                    'sort_order' => $order,
                ],
            );

            $image = $this->importImage($library, $data['image'], "{$data['title']} by Sam's Live Studios", $data['title']);
            $service->syncMedia('image', [$image->id]);

            $this->command?->info("Service: {$service->title}");
        }
    }

    private function pages(MediaLibrary $library): void
    {
        $home = Page::forKey('home');
        $home->update([
            'title' => config('site.tagline'),
            'body' => '<p>Broadcast-quality live streaming, photography, videography and studio services built for brands, churches, conferences, creators and unforgettable events.</p>',
        ]);
        $home->syncMedia('hero', [
            $this->importImage($library, 'images/site/live-production.webp', "A Sam's Live Studios engineer mixing a live concert from the production desk")->id,
        ]);

        $about = Page::forKey('about');
        $about->update([
            'title' => 'Elevating visual narrative.',
            'body' => implode("\n", [
                "<p>Sam's Live Studios was founded by Samson Mutunga, a broadcast engineer with more than five years of enterprise live-television experience. He set out to close the gap between traditional recording and premium broadcast execution.</p>",
                '<p>What started as a boutique recording environment has grown into a full multi-camera production agency. Today we supply the technology and crews that drive digital engagement for television networks, corporate clients, churches and large event venues across the region.</p>',
                '<h2>Our mission</h2>',
                '<p>To produce world-class live productions and dependable broadcast infrastructure that commands attention — serving corporate, creative and television partners with technical precision.</p>',
                '<h2>Our vision</h2>',
                "<p>To remain East Africa's benchmark for production quality, recognised for innovation, excellent technical systems and flawless execution.</p>",
            ]),
        ]);
        $about->syncMedia('hero', [
            $this->importImage($library, 'images/site/portfolio/1795540039_3_6b05c447ce3e4.webp', "Sam's Live Studios camera crew filming an event")->id,
        ]);
        $about->syncMedia('images', [
            $this->importImage($library, 'images/site/samson-mutunga.webp', "Samson Mutunga, founder and lead producer of Sam's Live Studios")->id,
        ]);
    }
}
