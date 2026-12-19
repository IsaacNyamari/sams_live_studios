import Hls from 'hls.js';

/*
 * Live page viewer. Polls the livestream endpoints and switches between:
 *  - the broadcast on air (HLS playlist, plus live comments),
 *  - the short glimpse after it ends (with a link to the full broadcast on YouTube),
 *  - nothing (the page falls back to the featured reel).
 */

const STATUS_EVERY_MS = 5000;
const COMMENTS_EVERY_MS = 4000;
const MAX_COMMENTS = 150;

function xsrfToken() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]+)/);

    return match ? decodeURIComponent(match[1]) : '';
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('livestreamViewer', (urls) => ({
        urls,
        state: 'off',
        broadcast: null,
        glimpse: null,
        src: null,
        hls: null,
        comments: [],
        lastId: 0,
        form: { name: '', body: '', website: '' },
        sending: false,
        error: '',
        timers: [],

        init() {
            this.refreshStatus();
            this.timers.push(setInterval(() => this.refreshStatus(), STATUS_EVERY_MS));
            this.timers.push(setInterval(() => this.refreshComments(), COMMENTS_EVERY_MS));
            document.addEventListener('livewire:navigating', () => this.stop(), { once: true });
        },

        stop() {
            this.timers.forEach(clearInterval);
            this.timers = [];
            this.detachPlayer();
        },

        async refreshStatus() {
            try {
                const response = await fetch(this.urls.status, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (! response.ok) return;

                const data = await response.json();
                const wasLive = this.state === 'live';

                this.state = data.state;
                this.broadcast = data.broadcast;
                this.glimpse = data.broadcast?.glimpse_url ?? null;

                if (this.state === 'live') {
                    this.attachPlayer(data.broadcast.playback_url);
                    if (! wasLive) {
                        this.comments = [];
                        this.lastId = 0;
                        this.refreshComments();
                    }
                } else {
                    this.detachPlayer();
                    this.comments = [];
                    this.lastId = 0;
                }
            } catch {
                // Network hiccup: the next tick tries again.
            }
        },

        attachPlayer(url) {
            if (! url || this.src === url) return;

            this.detachPlayer();

            const video = this.$refs.video;
            this.src = url;

            if (Hls.isSupported()) {
                this.hls = new Hls({ lowLatencyMode: true, liveSyncDurationCount: 3 });
                this.hls.loadSource(url);
                this.hls.attachMedia(video);
            } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
                video.src = url;
            }

            video.play?.().catch(() => {});
        },

        detachPlayer() {
            if (this.hls) {
                this.hls.destroy();
                this.hls = null;
            }

            if (this.src) {
                const video = this.$refs.video;
                video.removeAttribute('src');
                video.load();
                this.src = null;
            }
        },

        async refreshComments() {
            if (this.state !== 'live') return;

            try {
                const response = await fetch(`${this.urls.comments}?after=${this.lastId}`, {
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (! response.ok) return;

                const { comments } = await response.json();
                if (comments.length === 0) return;

                this.append(comments);
            } catch {
                // Try again on the next tick.
            }
        },

        append(items) {
            this.comments = [...this.comments, ...items].slice(-MAX_COMMENTS);
            this.lastId = Math.max(this.lastId, ...items.map((comment) => comment.id));

            this.$nextTick(() => {
                const list = this.$refs.list;
                if (list) list.scrollTop = list.scrollHeight;
            });
        },

        async send() {
            this.error = '';
            this.sending = true;

            try {
                const response = await fetch(this.urls.post, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-XSRF-TOKEN': xsrfToken(),
                    },
                    body: JSON.stringify(this.form),
                });
                const data = await response.json().catch(() => ({}));

                if (response.status === 201) {
                    this.append([data.comment]);
                    this.form.body = '';
                } else if (response.status === 422) {
                    this.error = data.message ?? Object.values(data.errors ?? {})[0]?.[0] ?? 'Please check your comment and try again.';
                } else if (response.status === 429) {
                    this.error = 'You are commenting quickly. Try again in a minute.';
                } else {
                    this.error = 'We could not post your comment. Please try again.';
                }
            } catch {
                this.error = 'We could not post your comment. Please try again.';
            } finally {
                this.sending = false;
            }
        },
    }));
});
