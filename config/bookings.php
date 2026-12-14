<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Studio timezone
    |--------------------------------------------------------------------------
    |
    | Booking times are stored in UTC and shown and entered in this timezone.
    | Google Calendar events are written with it as well.
    |
    */

    'timezone' => env('BOOKINGS_TIMEZONE', 'Africa/Nairobi'),

    // Customers must book at least this many hours ahead…
    'min_notice_hours' => (int) env('BOOKINGS_MIN_NOTICE_HOURS', 24),

    // …and no more than this many days ahead.
    'max_days_ahead' => (int) env('BOOKINGS_MAX_DAYS_AHEAD', 365),

    // Session lengths offered on the booking form, in hours.
    'durations' => [1, 2, 3, 4, 6, 8, 10, 12],

    // Hours shown on the admin week view.
    'calendar_hours' => [6, 24],

    /*
    |--------------------------------------------------------------------------
    | Google Calendar (OAuth by an administrator)
    |--------------------------------------------------------------------------
    |
    | Create an OAuth client ID ("Web application") in Google Cloud Console
    | with the Google Calendar API enabled and add the redirect URI below to
    | it. An admin then connects the studio account from the dashboard.
    |
    */

    'google' => [
        'client_id' => env('GOOGLE_CALENDAR_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CALENDAR_CLIENT_SECRET'),
        // Defaults to the app's own callback route when empty.
        'redirect_uri' => env('GOOGLE_CALENDAR_REDIRECT_URI'),
        // "primary" is the connected account's main calendar; a shared calendar ID also works.
        'calendar_id' => env('GOOGLE_CALENDAR_ID', 'primary'),
        'scopes' => [
            'openid',
            'email',
            'https://www.googleapis.com/auth/calendar.events',
        ],
        'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
        'token_url' => 'https://oauth2.googleapis.com/token',
        'revoke_url' => 'https://oauth2.googleapis.com/revoke',
        'api_url' => 'https://www.googleapis.com/calendar/v3',
    ],

];
