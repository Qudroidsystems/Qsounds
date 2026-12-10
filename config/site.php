<?php

/*
 * The Qsounds website: brand, contact, where to get the apps, plans and release notes.
 * Store links stay empty until the apps are published; the pages then show "Coming soon".
 */
return [
    'name'      => 'QsoundsXpro',
    'developer' => env('SITE_DEVELOPER', 'Qudroid Systems'),

    'support_email' => env('SITE_SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS')),
    'whatsapp'      => env('SITE_WHATSAPP_URL'),
    'youtube'       => env('SITE_YOUTUBE_URL'),
    'instagram'     => env('SITE_INSTAGRAM_URL'),

    // Where each app is downloaded. Empty means "Coming soon".
    'stores' => [
        'ios'     => ['name' => 'iPhone & iPad', 'store' => 'App Store',          'req' => 'iOS 13 or later',            'url' => env('STORE_IOS_URL')],
        'android' => ['name' => 'Android',       'store' => 'Google Play',        'req' => 'Android 7 or later',         'url' => env('STORE_ANDROID_URL')],
        'macos'   => ['name' => 'Mac',           'store' => 'Download for macOS', 'req' => 'macOS 11 or later',          'url' => env('STORE_MAC_URL')],
        'windows' => ['name' => 'Windows',       'store' => 'Download for Windows', 'req' => 'Windows 10 and 11 · 64-bit', 'url' => env('STORE_WINDOWS_URL')],
    ],

    'currency' => env('SITE_CURRENCY', '₦'),

    // Plans shown on the pricing page. Prices come from .env so they can change without a deploy.
    'plans' => [
        'free' => [
            'name'  => 'Free',
            'price' => 0,
            'per'   => 'forever',
            'what'  => 'Everything a drummer needs to practise, on the device, without an account.',
            'items' => ['Metronome, tempo trainer and gap training', 'Step sequencer with 12 pattern slots', 'Starter groove library (Afrobeat, highlife, amapiano, gospel 12/8…)', 'Looper and A–B practice loops', 'Recorder with editing and timing report', 'Works fully offline'],
        ],
        'pro' => [
            'name'     => 'Pro',
            'price'    => (int) env('PLAN_PRO_MONTHLY', 2500),
            'per'      => 'month',
            'yearly'   => (int) env('PLAN_PRO_YEARLY', 25000),
            'featured' => true,
            'what'     => 'Pull any song apart and practise with the band, on every device.',
            'items'    => ['Everything in Free', 'Stem separation: drums, bass, vocals, other', 'Drumless and click-along versions of any song', 'Tempo and key detection', 'AI groove generator and timing coach', 'Sync patterns across phone, tablet and computer', 'The full groove library as it grows'],
        ],
        'team' => [
            'name'   => 'Band & school',
            'price'  => null,
            'per'    => null,
            'what'   => 'For music schools, church bands and teachers with several players.',
            'items'  => ['Everything in Pro for each member', 'Shared grooves and set lists', 'Teacher view of practice time', 'Invoice billing'],
        ],
    ],

    // Release notes, newest first: [version, date, title, [lines…]].
    'releases' => [
        ['1.0.0', '2026-12-10', 'The first QsoundsXpro', [
            'Step sequencer with velocity, repeats, chance and pitch per step, 12 pattern slots and an AI groove generator',
            'Groove library with Afrobeat, highlife, jùjú, fuji, amapiano, gospel 12/8, reggae, jazz and more',
            'Stem separation: drums, bass, vocals and other from any song, with mute, solo and A–B loops',
            'Arranger and mixer to chain patterns into a full song',
            'Recorder with cut, trim, fades, normalise, noise gate and a timing report against the click',
            'Sample library with kits built from your own sounds',
            'Ten looks, including Apple light and dark, with smooth motion you can turn down',
            'Sign in with Google, Apple or e-mail; everything else works offline',
        ]],
    ],
];
