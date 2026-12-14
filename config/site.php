<?php

/*
|--------------------------------------------------------------------------
| Sam's Live Studios — public website content
|--------------------------------------------------------------------------
|
| Every fact on the public site (contact details, services, packages,
| donation channels, portfolio albums) lives here so it can be updated in
| one place. Content was taken from the organisation's existing website.
|
*/

return [

    'name' => "Sam's Live Studios",
    'tagline' => 'We turn moments into experiences.',
    'description' => "Sam's Live Studios — professional live production, livestreaming, photography, videography, podcast and studio services in Nairobi, Kenya.",

    'contact' => [
        'phones' => ['+254 743 750 986', '+254 792 386 767'],
        'emails' => [
            'general' => 'info@samslivestudios.com',
            'booking' => 'booking@samslivestudios.com',
        ],
        'address' => 'Utawala, Nairobi, Kenya',
        'locality' => 'Utawala',
        'region' => 'Nairobi',
        'country' => 'KE',
        'hours' => [
            ['days' => 'Monday – Friday', 'time' => '08:00 AM – 06:00 PM'],
            ['days' => 'Saturday', 'time' => '09:00 AM – 04:00 PM'],
            ['days' => 'Sunday', 'time' => 'Exclusive sessions only'],
        ],
        // Where contact-form submissions are emailed.
        'inbox' => env('SITE_CONTACT_INBOX', 'info@samslivestudios.com'),
    ],

    // First administrator created by `php artisan db:seed` (see DatabaseSeeder).
    'seed_admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Administrator'),
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
    ],

    // External booking form used by every "Book Session" call to action.
    'booking_url' => 'https://docs.google.com/forms/d/e/1FAIpQLSf2Z5p6wXmFFerpIpVRryuFSnGTRpsDuVUbGNE5_KXPiCz9oQ/viewform',

    'social' => [
        'youtube' => ['label' => 'YouTube', 'url' => 'https://youtube.com/@min.samsonmutunga'],
        'facebook' => ['label' => 'Facebook', 'url' => 'https://www.facebook.com/share/1Apqy3Uhwi/'],
        'instagram' => ['label' => 'Instagram', 'url' => 'https://www.instagram.com/sam_son677/'],
        'tiktok' => ['label' => 'TikTok', 'url' => 'https://www.tiktok.com/@samsonmutunga7'],
    ],

    // Featured production reel shown on the home and live pages.
    'reel' => [
        'youtube_id' => 'MZ-Qc1pu0dA',
        'title' => 'Multi-camera studio session',
        'poster' => 'images/site/service-live-streaming.webp',
    ],

    'capabilities' => [
        ['value' => '4K', 'label' => 'Multi-camera production'],
        ['value' => '48-Ch', 'label' => 'Audio mixing capability'],
        ['value' => '24/7', 'label' => 'Streaming-ready workflow'],
        ['value' => '360°', 'label' => 'Creative event coverage'],
    ],

    /*
    | Core services, in the order they appear on the original site.
    */
    'services' => [
        [
            'slug' => 'live-event-production',
            'title' => 'Live Event Production',
            'summary' => 'Complete multi-camera coverage for concerts, events and gatherings.',
            'body' => 'Multi-camera event coverage, vision switching, on-screen graphics, direction and broadcast-ready delivery — from the first camera setup to the final programme feed.',
            'image' => 'images/site/service-live-event.webp',
            'image_position' => 'object-left',
            'ideal_for' => 'Concerts, church services and large gatherings',
        ],
        [
            'slug' => 'live-streaming',
            'title' => 'Live Streaming Services',
            'summary' => 'Stream to Facebook, YouTube and custom platforms with reliability.',
            'body' => 'Reliable multi-platform streaming designed to connect your audience wherever they are, with a backup encoding path so your broadcast stays on air.',
            'image' => 'images/site/service-live-streaming.webp',
            'ideal_for' => 'Concerts, conferences and AGMs',
        ],
        [
            'slug' => 'studio-recording',
            'title' => 'Studio Recording Sessions',
            'summary' => 'Professional studio space for shows, podcasts and recordings.',
            'body' => 'An acoustically treated studio set up for clean audio and polished multi-camera video, with editing and mastering to finish your recording.',
            'image' => 'images/site/service-studio-recording.webp',
            'ideal_for' => 'Podcasts, talk shows and digital series',
        ],
        [
            'slug' => 'corporate-hybrid-events',
            'title' => 'Corporate & Hybrid Events',
            'summary' => 'Seamless in-person and virtual event solutions for businesses.',
            'body' => 'Connect the audience in the room with viewers joining remotely through low-latency streams, remote-speaker integration and professional graphics.',
            'image' => 'images/site/service-corporate-hybrid.webp',
            'ideal_for' => 'Keynotes, launches and large conferences',
        ],
        [
            'slug' => 'photography-videography',
            'title' => 'Photography & Videography',
            'summary' => 'Professional visual storytelling for weddings, conferences, brands, churches and events.',
            'body' => 'Photo and video coverage that tells the story of your day — weddings, ordinations, anniversaries, conferences and brand shoots.',
            'image' => 'images/site/photography-videography.webp',
            'ideal_for' => 'Weddings, ceremonies, conferences and brands',
        ],
    ],

    /*
    | Detailed solutions from the original Services page.
    */
    'solutions' => [
        [
            'key' => 'streaming',
            'label' => 'Live Streaming',
            'title' => 'Premium Live Streaming Solutions',
            'intro' => 'Deliver your message to audiences anywhere with a streaming setup built to handle heavy traffic without dropped frames or unexpected lag.',
            'features' => [
                '4K Ultra-HD multi-camera coverage with synchronised vision switching',
                'Redundant primary and fallback stream bonding',
                'Simultaneous multi-casting to custom dashboards and web platforms',
            ],
            'engineered_for' => 'Concerts & global AGM events',
            'image' => 'images/site/livestreaming.webp',
        ],
        [
            'key' => 'studio',
            'label' => 'Studio Recording',
            'title' => 'Broadcast Studio Recording Sessions',
            'intro' => 'A studio laid out for pristine audio, premium acoustics and clean, well-lit multi-camera video.',
            'features' => [
                'Studio spaces built around specialised acoustic treatment',
                'Multi-track consoles with professional cardioid microphones',
                'Real-time track bouncing, colour grading and multi-camera editing',
            ],
            'engineered_for' => 'Premium podcasts & digital shows',
            'image' => 'images/site/studio-interior.webp',
        ],
        [
            'key' => 'hybrid',
            'label' => 'Corporate & Hybrid',
            'title' => 'Corporate & Hybrid Venue Management',
            'intro' => 'Bridge the gap between the audience in the room and viewers joining from anywhere, using unified low-latency streams.',
            'features' => [
                'High-speed transmission links connecting room systems to remote panels',
                'Active speaker tracking with multi-destination graphics routing',
                'Master monitoring desks overseeing end-to-end signal safety',
            ],
            'engineered_for' => 'Keynotes & large conferences',
            'image' => 'images/site/live-production.webp',
        ],
    ],

    'packages' => [
        [
            'key' => 'essential',
            'name' => 'Essential',
            'description' => 'Ideal for intimate sessions, simple events and creators getting started.',
            'features' => ['1–2 professional cameras', 'Standard production lighting', 'Clean audio recording', 'Professional delivery'],
        ],
        [
            'key' => 'professional',
            'name' => 'Professional',
            'description' => 'Our balanced option for brands, conferences, churches and major events.',
            'features' => ['3–4 camera multi-camera production', 'Professional audio mixing', 'Live streaming support', 'Premium post-production editing'],
            'featured' => true,
        ],
        [
            'key' => 'signature',
            'name' => 'Signature',
            'description' => 'End-to-end production for clients who want the complete premium experience.',
            'features' => ['Full production crew', 'Advanced multi-camera setup', 'Multi-platform broadcast', 'Premium post-production'],
        ],
    ],

    // Options offered by the contact form ("Required production level").
    'enquiry_types' => [
        'live-production' => 'Live Production / Switching',
        'podcast' => 'Podcast Recording',
        'music' => 'Music Recording & Post',
        'streaming' => 'Streaming Services',
        'package-essential' => 'Essential package',
        'package-professional' => 'Professional package',
        'package-signature' => 'Signature package',
        'other' => 'Other Production Needs',
    ],

    'donate' => [
        'methods' => [
            [
                'key' => 'mpesa',
                'title' => 'M-Pesa',
                'subtitle' => 'Mobile money',
                'note' => 'Pay instantly from your phone using the M-Pesa Paybill menu.',
                'fields' => [
                    ['label' => 'Paybill number', 'value' => '400200', 'copy' => true],
                    ['label' => 'Account number', 'value' => '01116917455200', 'copy' => true],
                    ['label' => 'Account name', 'value' => 'Samson Mutunga Muinde'],
                ],
            ],
            [
                'key' => 'pesalink',
                'title' => 'PesaLink',
                'subtitle' => 'Instant bank-to-account',
                'note' => 'Send instantly from any Kenyan banking app using PesaLink.',
                'fields' => [
                    ['label' => 'Bank', 'value' => 'Co-operative Bank of Kenya'],
                    ['label' => 'Account number', 'value' => '01116917455200', 'copy' => true],
                    ['label' => 'Account holder', 'value' => 'Samson Mutunga Muinde'],
                ],
            ],
            [
                'key' => 'bank',
                'title' => 'Bank transfer',
                'subtitle' => 'Corporate & international',
                'note' => 'Best for corporate partnerships and international hardware transfers.',
                'fields' => [
                    ['label' => 'Bank', 'value' => 'Co-operative Bank of Kenya'],
                    ['label' => 'Account number', 'value' => '01116917455200', 'copy' => true],
                    ['label' => 'Account holder', 'value' => 'Samson Mutunga Muinde'],
                ],
            ],
            [
                'key' => 'paypal',
                'title' => 'PayPal',
                'subtitle' => 'From outside Kenya',
                'note' => 'Accepts USD, EUR, GBP, CAD and more. You will complete the payment on PayPal.',
                'fields' => [
                    ['label' => 'PayPal email', 'value' => 'samsonmutunga67@gmail.com', 'copy' => true],
                ],
                'link' => ['label' => 'Donate via PayPal', 'url' => 'https://www.paypal.com/ncp/payment/7SC6SKN9ZSP6U'],
            ],
        ],
    ],

    /*
    | Portfolio albums (images in public/images/site/portfolio).
    */
    'albums' => [
        [
            'slug' => 'behind-the-scenes',
            'title' => 'Behind the scenes',
            'description' => 'A glimpse of what happens during production.',
            'category' => 'Production',
            'photos' => ['1795540041_8_6b05c449ece02', '1795540041_7_6b05c4498990e', '1795540041_6_6b05c449197b8', '1795540040_5_6b05c448c8e5b', '1795540040_4_6b05c448548a4', '1795540039_3_6b05c447ce3e4', '1795540039_2_6b05c4474b5b3', '1795540038_1_6b05c446c4624', '1795540038_0_6b05c4465b55c'],
        ],
        [
            'slug' => 'conference-nairobi',
            'title' => 'Photography – Nairobi',
            'description' => 'Seminar and conference shoot.',
            'category' => 'Conferences',
            'photos' => ['1795192428_0_6b00766c8c3fd', '1795192428_1_6b00766c8e578', '1795189189_6_6b0069c5d7fc8', '1795189189_5_6b0069c5a23b4', '1795189189_4_6b0069c568939', '1795189189_3_6b0069c51ace2', '1795189188_2_6b0069c4d30cd', '1795189188_1_6b0069c48cf92', '1795189188_0_6b0069c451357'],
        ],
        [
            'slug' => 'wedding-photography',
            'title' => 'Wedding photography',
            'description' => 'Wedding pictorials of Mr. and Mrs. Jeremy.',
            'category' => 'Weddings',
            'photos' => ['1795066583_0_6afe8ad73bcfc', '1795066488_7_6afe8a78e53f0', '1795066488_9_6afe8a78e683f', '1795066488_8_6afe8a78e626d', '1795066488_6_6afe8a78e3554', '1795066488_5_6afe8a78e27ce', '1795066488_4_6afe8a78e2087', '1795066488_3_6afe8a78e178e', '1795066488_2_6afe8a78dfe94', '1795066488_1_6afe8a78dcb17', '1795066488_0_6afe8a78d6a6b'],
        ],
        [
            'slug' => 'anniversary-shoot',
            'title' => 'Anniversary shoot',
            'description' => 'Seven Seals Church of Christ and Reconciliation Ministry.',
            'category' => 'Church',
            'photos' => ['1795065747_6_6afe8793b6c8f', '1795065746_3_6afe8792b6aed', '1795065747_4_6afe87930b0b4', '1795065747_5_6afe87935cdd6', '1795065746_2_6afe87926a259', '1795065745_1_6afe8791e9fb0', '1795065745_0_6afe87917db79'],
        ],
        [
            'slug' => 'ordination',
            'title' => 'Event photography',
            'description' => 'The ordination of Bishop Fred Cheptei & Bishop Samuelu Elia.',
            'category' => 'Church',
            'photos' => ['1795064487_7_6afe82a712c31', '1795064486_6_6afe82a683509', '1795064486_5_6afe82a63292c', '1795064485_4_6afe82a5ea4aa', '1795064485_3_6afe82a598a1e', '1795064485_2_6afe82a52658f', '1795064484_1_6afe82a4c5671', '1795064484_0_6afe82a4c0861'],
        ],
    ],

    /*
    | Per-route SEO metadata, read by the site layout.
    */
    'seo' => [
        'home' => ['title' => 'Live Production, Streaming & Studio Services in Nairobi', 'description' => "Sam's Live Studios delivers broadcast-quality live streaming, multi-camera production, photography, videography and studio recording for brands, churches, conferences and events across East Africa."],
        'about' => ['title' => 'About Us', 'description' => "Founded by broadcast engineer Samson Mutunga, Sam's Live Studios is a Nairobi production agency combining creative storytelling with reliable broadcast technology."],
        'services' => ['title' => 'Services & Packages', 'description' => 'Live event production, multi-platform live streaming, studio recording sessions, corporate and hybrid events, photography and videography — plus flexible production packages.'],
        'portfolio' => ['title' => 'Portfolio', 'description' => "Selected work from Sam's Live Studios: behind-the-scenes production, conferences, weddings, church anniversaries and ordinations."],
        'live' => ['title' => 'Live Broadcast', 'description' => "Watch Sam's Live Studios productions and follow our live broadcasts on YouTube."],
        'contact' => ['title' => 'Contact Us', 'description' => "Get in touch with Sam's Live Studios in Utawala, Nairobi. Call +254 743 750 986 or send us a message about your production."],
        'donate' => ['title' => 'Support the Studio Fund', 'description' => "Support Sam's Live Studios' mission to advance media infrastructure in East Africa via M-Pesa, PesaLink, bank transfer or PayPal."],
        'faqs' => ['title' => 'Frequently Asked Questions', 'description' => "Answers to common questions about booking Sam's Live Studios: deposits, cancellations, session length, streaming and what to bring."],
        'legal.privacy' => ['title' => 'Privacy Policy', 'description' => "How Sam's Live Studios collects, uses and protects your personal information."],
        'legal.terms' => ['title' => 'Terms of Service', 'description' => "The terms that apply to Sam's Live Studios' website, services and facilities."],
        'legal.booking' => ['title' => 'Booking Policy', 'description' => "Everything you need to know about booking Sam's Live Studios: deposits, cancellations, rescheduling and session times."],
    ],
];
