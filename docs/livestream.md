# Livestreaming

Two machines are involved:

- **humsols.com** is the media server. It runs nginx-rtmp (ingest on port 1935) and
  ffmpeg, and serves the HLS playlist and the glimpses over HTTPS on `live.humsols.com`.
  It does not run the Laravel app.
- **The Laravel app** runs on its own host. It holds the broadcasts, stream keys,
  comments, and the dashboard and live page.

Studio crews publish from OBS or vMix. When a stream stops, only a 60-second glimpse
is kept on the media server. Comments and the live playlist are removed. The full
broadcast stays on YouTube.

## Flow

1. Staff open **Dashboard → Livestream**, create a broadcast, and copy the **server URL**
   (`rtmp://humsols.com/live`) and the **stream key** into OBS (Stream → Custom) or vMix
   (Add Output → Custom RTMP).
2. When the encoder connects, nginx-rtmp calls `POST <app>/livestream/hooks/publish?token=…`.
   The app checks the stream key and marks the broadcast **On air**.
3. The relay on humsols.com reads the stream once and writes:
   - a rolling HLS playlist to `/var/lib/humsols-live/hls`, served at
     `https://live.humsols.com/hls/<playback>.m3u8`, and
   - the first 60 seconds at 480p to `/var/lib/humsols-live/glimpses/<playback>.mp4`,
     served at `https://live.humsols.com/glimpses/<playback>.mp4`.
4. When the encoder disconnects, nginx calls `…/hooks/done`. The broadcast becomes
   **Ended** and its comments are deleted. The relay removes the HLS files and calls
   `…/hooks/glimpse`, which records the glimpse.

The publish name is `<playback_id>-<secret>`. Only the playback id appears in public URLs,
so the secret (the part that lets someone publish) is never shown to viewers.

## Endpoints (Laravel app)

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/livestream/status` | `off`, `live` (with the HLS URL) or `ended` (with the glimpse and YouTube link) |
| GET | `/livestream/comments?after=<id>` | Comments on air, newer than `after` |
| POST | `/livestream/comments` | Post a comment while live (`name`, `body`; honeypot `website`) |
| POST/GET | `/livestream/hooks/{publish,done,glimpse}?token=…` | Callbacks from the media server. Refused without the token |

## Setup

### 1. Media server (humsols.com)

Point DNS for `live.humsols.com` at humsols.com first, because the certificate needs it.
Then, from the project folder in PowerShell:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy\livestream\deploy-livestream.ps1 -AppUrl https://YOUR-APP-URL -CertEmail YOU@EXAMPLE.COM
```

The script generates a shared token and prints the `.env` lines before it connects.
It asks for the server password once. It is safe to re-run.

### 2. Laravel app (its own host)

In the app's `.env`, using the values the script printed:

```
LIVESTREAM_RTMP_URL=rtmp://humsols.com/live
LIVESTREAM_MEDIA_URL=https://live.humsols.com
LIVESTREAM_HOOK_TOKEN=<token from the script>
```

Then run:

```bash
php artisan config:clear
php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force   # gives admins livestream.manage
```

## Notes

- Port 1935 must be reachable from encoders. Ports 80 and 443 must be open on humsols.com.
- The playlist has about 20 seconds of latency.
- Only the first 60 seconds become the glimpse. Change `GLIMPSE_SECONDS` in
  `/usr/local/bin/humsols-live-relay` on humsols.com to use a different length.
- Glimpses on humsols.com older than 30 days are deleted by cron. Deleting a broadcast on
  the dashboard removes its record but not the file; the cron removes the file later.
- A dropped stream that reconnects with the same key goes back on air. The glimpse is
  rewritten when it ends again.
- The token is stored in nginx's config and the relay script on humsols.com. Only root and
  nginx's user can read those files. Rotate it by re-running the script with a new `-HookToken`,
  then updating the app's `.env`.
