#!/usr/bin/env bash
#
# Sam's Live Studios - livestream media server installer (run on humsols.com as root).
#
# This server runs only the RTMP ingest and ffmpeg. The Laravel app is elsewhere.
#
#   APP_URL=https://your-app.example HOOK_TOKEN=... MEDIA_HOST=live.humsols.com \
#   CERT_EMAIL=you@example.com bash install-livestream.sh
#
# What it does (safe to re-run):
#   1. Installs nginx with the RTMP module, ffmpeg, curl and certbot.
#   2. Ingest on port 1935. When someone publishes, nginx calls the app's
#      /livestream/hooks/publish with the shared token; the app checks the stream key.
#   3. The relay script turns the stream into:
#        - an HLS playlist (rolling, removed when the stream ends), and
#        - the first 60 seconds at 480p, kept as the glimpse.
#      It tells the app when the glimpse is ready.
#   4. Serves /hls/ and /glimpses/ over HTTPS on MEDIA_HOST (Let's Encrypt).
#   5. Deletes glimpses after 30 days.

set -euo pipefail

: "${APP_URL:?Set APP_URL to the public URL of the Laravel app, e.g. https://samslivestudios.com}"
: "${HOOK_TOKEN:?Set HOOK_TOKEN to the shared secret (same value as LIVESTREAM_HOOK_TOKEN in the app)}"
: "${MEDIA_HOST:?Set MEDIA_HOST, e.g. live.humsols.com (its DNS must point at this server)}"
: "${CERT_EMAIL:?Set CERT_EMAIL for the Lets Encrypt certificate}"

APP_URL="${APP_URL%/}"
APP_HOST="${APP_URL#*://}"
APP_HOST="${APP_HOST%%/*}"
HLS_DIR="/var/lib/humsols-live/hls"
GLIMPSE_DIR="/var/lib/humsols-live/glimpses"
RELAY_BIN="/usr/local/bin/humsols-live-relay"
RTMP_CONF="/etc/nginx/humsols-rtmp.conf"
MEDIA_SITE="/etc/nginx/sites-available/humsols-live-media"
CERT_DIR="/etc/letsencrypt/live/$MEDIA_HOST"

log() { printf '\n==> %s\n' "$*"; }
die() { printf '\nERROR: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "Run as root."
command -v apt-get >/dev/null || die "This installer expects a Debian/Ubuntu server (apt-get)."

log "Installing nginx (RTMP module), ffmpeg, curl and certbot"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y < /dev/null
apt-get install -y nginx libnginx-mod-rtmp ffmpeg curl certbot < /dev/null

log "Removing the earlier local-hook setup, if present"
rm -f /etc/nginx/sites-enabled/humsols-live-hooks /etc/nginx/sites-available/humsols-live-hooks
# The first version linked the HLS folder into a Laravel app on this server. Remove that link only.
if [ -L /var/www/humsols/public/livestream-hls ]; then rm -f /var/www/humsols/public/livestream-hls; fi

log "Creating folders"
mkdir -p "$HLS_DIR" "$GLIMPSE_DIR" /var/www/html
chown -R www-data:www-data /var/lib/humsols-live

log "Installing the relay script"
cat > "$RELAY_BIN" <<'RELAY'
#!/usr/bin/env bash
# Called by nginx-rtmp (exec) when a broadcast starts publishing.
# $1 is the publish name "<playback-id>-<secret>". The secret never leaves this server.
set -u

APP_URL="__APP_URL__"
TOKEN="__TOKEN__"
HLS_DIR="__HLS_DIR__"
GLIMPSE_DIR="__GLIMPSE_DIR__"
GLIMPSE_SECONDS=60

NAME="${1:-}"
if [[ ! "$NAME" =~ ^([A-Za-z0-9]{12})-[A-Za-z0-9]{20,}$ ]]; then
    echo "humsols-live-relay: rejected publish name" >&2
    exit 1
fi
PLAY="${BASH_REMATCH[1]}"
TMP_GLIMPSE="$GLIMPSE_DIR/$PLAY.tmp.mp4"
FINAL_GLIMPSE="$GLIMPSE_DIR/$PLAY.mp4"

mkdir -p "$HLS_DIR" "$GLIMPSE_DIR"
rm -f "$HLS_DIR/$PLAY.m3u8" "$HLS_DIR/$PLAY-low.m3u8" "$HLS_DIR/$PLAY-master.m3u8" "$HLS_DIR/$PLAY"-*.ts "$TMP_GLIMPSE"

# Master playlist: the player picks the full or the low copy to match the viewer's connection.
cat > "$HLS_DIR/$PLAY-master.m3u8" <<MASTER
#EXTM3U
#EXT-X-STREAM-INF:BANDWIDTH=3000000
$PLAY.m3u8
#EXT-X-STREAM-INF:BANDWIDTH=300000,RESOLUTION=426x240
$PLAY-low.m3u8
MASTER

# One ffmpeg reads the ingest and writes three outputs:
#  1. HLS copy (no re-encode): the full-quality viewer copy, a rolling window only.
#  2. HLS 240p at 250 kbps: the low copy for slow connections.
#  3. The first 60 seconds at 480p: the glimpse.
# If the ingest stalls (no new low-quality segment for STALL_SECONDS), ffmpeg is restarted.
# The memory guard stops ffmpeg cleanly above MAX_RSS_KB so the server keeps running.
STALL_SECONDS=20
MAX_RSS_KB=1572864
MAX_ATTEMPTS=5
STOP=0
FF=0
trap 'STOP=1; kill -INT "$FF" 2>/dev/null' TERM INT HUP

newest_segment_time() {
    local f
    f=$(ls -t "$HLS_DIR/$PLAY-low-"*.ts 2>/dev/null | head -1)
    if [ -n "$f" ]; then stat -c %Y "$f"; else echo 0; fi
}

attempt=0
while [ "$STOP" -eq 0 ] && [ "$attempt" -lt "$MAX_ATTEMPTS" ]; do
    attempt=$((attempt + 1))
    rm -f "$HLS_DIR/$PLAY-"*.ts
    echo "humsols-live-relay: starting ffmpeg (attempt $attempt)" >&2

    ffmpeg -y -hide_banner -nostdin -loglevel warning \
        -i "rtmp://127.0.0.1:1935/live/$NAME" \
        -map 0:v:0 -map '0:a:0?' -c copy \
            -f hls -hls_time 4 -hls_list_size 6 -hls_flags delete_segments+omit_endlist \
            -max_muxing_queue_size 512 \
            -hls_segment_filename "$HLS_DIR/$PLAY-%05d.ts" "$HLS_DIR/$PLAY.m3u8" \
        -map 0:v:0 -map '0:a:0?' \
            -vf scale=-2:240 -c:v libx264 -preset veryfast -tune zerolatency \
            -b:v 250k -maxrate 300k -bufsize 500k -g 120 -keyint_min 120 -sc_threshold 0 \
            -c:a aac -b:a 32k -ac 2 -max_muxing_queue_size 512 \
            -f hls -hls_time 4 -hls_list_size 6 -hls_flags delete_segments+omit_endlist \
            -hls_segment_filename "$HLS_DIR/$PLAY-low-%05d.ts" "$HLS_DIR/$PLAY-low.m3u8" \
        -map 0:v:0 -map '0:a:0?' -t "$GLIMPSE_SECONDS" \
            -c:v libx264 -preset veryfast -b:v 1200k -maxrate 1400k -bufsize 2400k \
            -vf scale=-2:480 -g 60 -c:a aac -b:a 96k -movflags +faststart -f mp4 "$TMP_GLIMPSE" &
    FF=$!

    started=$(date +%s)
    stalled=0
    while kill -0 "$FF" 2>/dev/null && [ "$STOP" -eq 0 ]; do
        sleep 2
        now=$(date +%s)

        rss=$(awk '/^VmRSS/ {print $2}' "/proc/$FF/status" 2>/dev/null || echo 0)
        if [ "${rss:-0}" -gt "$MAX_RSS_KB" ]; then
            echo "humsols-live-relay: ffmpeg used ${rss} kB, stopping it" >&2
            kill -INT "$FF" 2>/dev/null
            break
        fi

        last=$(newest_segment_time)
        ref=$started
        if [ "${last:-0}" -gt "$started" ]; then ref=$last; fi
        if [ $((now - ref)) -gt "$STALL_SECONDS" ]; then
            echo "humsols-live-relay: no new segments for ${STALL_SECONDS}s, restarting ffmpeg" >&2
            stalled=1
            kill -INT "$FF" 2>/dev/null
            sleep 3
            kill -KILL "$FF" 2>/dev/null
            break
        fi
    done

    wait "$FF" 2>/dev/null || true
    if [ "$stalled" -eq 0 ]; then break; fi
done
trap - TERM INT HUP

# The live playlist is only useful while the stream runs.
rm -f "$HLS_DIR/$PLAY.m3u8" "$HLS_DIR/$PLAY-low.m3u8" "$HLS_DIR/$PLAY-master.m3u8" "$HLS_DIR/$PLAY"-*.ts

if [ -s "$TMP_GLIMPSE" ]; then
    mv -f "$TMP_GLIMPSE" "$FINAL_GLIMPSE"
    curl -fsS -m 10 -X POST --data-urlencode "playback=$PLAY" \
        "$APP_URL/livestream/hooks/glimpse?token=$TOKEN" >/dev/null || true
else
    rm -f "$TMP_GLIMPSE"
fi
RELAY
sed -i "s|__APP_URL__|$APP_URL|; s|__TOKEN__|$HOOK_TOKEN|; s|__HLS_DIR__|$HLS_DIR|; s|__GLIMPSE_DIR__|$GLIMPSE_DIR|" "$RELAY_BIN"
# Readable by nginx's worker user (www-data) only, so the token is not world-readable.
chown root:www-data "$RELAY_BIN"
chmod 750 "$RELAY_BIN"

log "Writing the RTMP ingest config"
cat > "$RTMP_CONF" <<'RTMP'
# Managed by the humsols livestream installer.
rtmp {
    server {
        listen 1935;
        chunk_size 4096;

        application live {
            live on;
            record off;

            # Nobody can watch the raw RTMP feed; viewers use the HTTPS HLS playlist.
            allow play 127.0.0.1;
            deny play all;

            notify_method post;
            # nginx-rtmp only calls plain http, so it talks to the loopback proxy below.
            on_publish http://127.0.0.1:8088/livestream/hooks/publish?token=__TOKEN__;
            on_publish_done http://127.0.0.1:8088/livestream/hooks/done?token=__TOKEN__;

            exec /usr/local/bin/humsols-live-relay $name;
            exec_kill_signal term;
        }
    }
}
RTMP
sed -i "s|__TOKEN__|$HOOK_TOKEN|g" "$RTMP_CONF"
chmod 640 "$RTMP_CONF"

log "Writing the loopback proxy that forwards RTMP callbacks to the app over HTTPS"
# Only this server can reach 127.0.0.1:8088. Requests are passed on to APP_URL.
cat > /etc/nginx/sites-available/humsols-live-hooks <<PROXY
server {
    listen 127.0.0.1:8088;
    server_name _;

    location / {
        proxy_pass $APP_URL;
        proxy_set_header Host $APP_HOST;
        proxy_set_header X-Forwarded-Proto https;
        proxy_ssl_server_name on;
        proxy_ssl_name $APP_HOST;
    }
}
PROXY
ln -sfn /etc/nginx/sites-available/humsols-live-hooks /etc/nginx/sites-enabled/humsols-live-hooks

if ! grep -q 'humsols-rtmp.conf' /etc/nginx/nginx.conf; then
    printf '\n# Sam'"'"'s Live Studios RTMP ingest\ninclude /etc/nginx/humsols-rtmp.conf;\n' >> /etc/nginx/nginx.conf
fi

log "Getting the HTTPS certificate for $MEDIA_HOST"
# Phase 1: plain HTTP so Let's Encrypt can check the domain.
cat > "$MEDIA_SITE" <<HTTP
server {
    listen 80;
    server_name $MEDIA_HOST;
    root /var/www/html;
    location /.well-known/acme-challenge/ { }
    location / { return 301 https://\$host\$request_uri; }
}
HTTP
ln -sfn "$MEDIA_SITE" "/etc/nginx/sites-enabled/humsols-live-media"
nginx -t
systemctl reload nginx

if [ ! -f "$CERT_DIR/fullchain.pem" ]; then
    certbot certonly --webroot -w /var/www/html -d "$MEDIA_HOST" \
        -m "$CERT_EMAIL" --agree-tos --non-interactive
fi

log "Writing the HTTPS media site"
# Phase 2: HLS playlist and glimpses, with CORS so the app's live page can play them.
cat > "$MEDIA_SITE" <<MEDIA
server {
    listen 80;
    server_name $MEDIA_HOST;
    root /var/www/html;
    location /.well-known/acme-challenge/ { }
    location / { return 301 https://\$host\$request_uri; }
}

server {
    listen 443 ssl http2;
    server_name $MEDIA_HOST;

    ssl_certificate $CERT_DIR/fullchain.pem;
    ssl_certificate_key $CERT_DIR/privkey.pem;

    location /hls/ {
        alias $HLS_DIR/;
        add_header Access-Control-Allow-Origin "*" always;
        add_header Cache-Control "no-cache" always;
    }

    location /glimpses/ {
        alias $GLIMPSE_DIR/;
        add_header Access-Control-Allow-Origin "*" always;
        add_header Cache-Control "public, max-age=86400" always;
    }

    # Lets the app end a stream: disconnects the publisher. Needs the shared token in a header.
    location /control/ {
        if (\$http_x_livestream_token != "$HOOK_TOKEN") { return 403; }
        rtmp_control all;
    }

    location / { return 404; }
}
MEDIA
chmod 640 "$MEDIA_SITE"
nginx -t
systemctl reload nginx

log "Scheduling glimpse cleanup (older than 30 days)"
cat > /etc/cron.d/humsols-live <<'CRON'
# Glimpses are short previews; the full broadcasts are on YouTube.
17 3 * * * root find /var/lib/humsols-live/glimpses -name '*.mp4' -mtime +30 -delete
CRON
chmod 644 /etc/cron.d/humsols-live

log "Opening the firewall ports (if ufw is active)"
if command -v ufw >/dev/null && ufw status | grep -q "Status: active"; then
    ufw allow 1935/tcp
    ufw allow 80/tcp
    ufw allow 443/tcp
fi

log "Reloading nginx"
nginx -t
systemctl enable nginx >/dev/null 2>&1 || true
systemctl reload nginx

log "Done"
cat <<EOF
Ingest (OBS / vMix server URL):  rtmp://${PUBLIC_HOST:-humsols.com}/live
Media (playlist and glimpses):   https://$MEDIA_HOST

Set these in the Laravel app's .env, then clear the config cache:
  LIVESTREAM_RTMP_URL=rtmp://${PUBLIC_HOST:-humsols.com}/live
  LIVESTREAM_MEDIA_URL=https://$MEDIA_HOST
  LIVESTREAM_HOOK_TOKEN=<the same token you passed to this installer>
EOF
