<?php

return [
    // Server URL shown on the dashboard for OBS / vMix (the humsols RTMP server).
    'rtmp_url' => env('LIVESTREAM_RTMP_URL', 'rtmp://humsols.com/live'),

    // Public base URL of the media server that serves /hls/ and /glimpses/.
    'media_url' => env('LIVESTREAM_MEDIA_URL', 'https://live.humsols.com'),

    // Shared secret the RTMP server sends with its callbacks to this app.
    'hook_token' => env('LIVESTREAM_HOOK_TOKEN'),
];
