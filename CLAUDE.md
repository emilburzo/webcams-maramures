# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Single-page site at `webcam.maramures.io` that embeds live webcam feeds from the Maramureș region of Romania (ski slopes, mountain peaks, cities). No database. PHP is used only as a *templating language at build time* — the runtime container has no PHP. The runtime is nginx serving static HTML + CSS + JS, plus reverse-proxy locations (`/LiveApp/`, `/LiveApp2/`) that relay freecam.ro's signed streams to the browser with spoofed headers.

## Architecture

- `index.php` — the only page (source). Lists every webcam as a `<div class="cam">`. Each cam either:
  - calls `hls_cam($id, $title, $m3u8)` from `functions.php` to embed an HLS stream in a native `<video>` (via hls.js, or Safari's built-in HLS), or
  - inlines an `<img>` / `<iframe>` directly (for MJPEG streams or external embed providers like YouTube/rtsp.me).
- `functions.php` — defines `hls_cam()`. The generated player has an `error` handler that hides its wrapper `<div>` when the stream fails, so dead cams disappear from the page automatically. It also hides it when the stream turns out to be VOD (hls.js: `details.live` false; native HLS: a finite `duration`): an offline freecam.ro cam answers with a canned 30 s "available on freecam.ro" clip instead of an error, and every cam here is live. On a fatal error it re-signs and retries (12×) instead of hiding, because signed URLs expire in ~5 min but re-signs are nearly free (the sign response is cache-shared across all viewers, see `nginx.conf`). The inline `<img>` cams achieve the same effect via `onerror`.
- `nginx.conf` — runtime server config. Serves static assets and proxies `/freecam-init` (freecam's `/sanctum/csrf-cookie`: session and `XSRF-TOKEN` cookies) and `/freecam-sign` (`/api/sign-hls`) so the page can mint signed stream URLs. `/LiveApp/` reverse-proxies to `live.freecam.ro:5443` and `/LiveApp2/` to `live2.freecam.ro:5443` (restoring its `/LiveApp/` prefix), both with spoofed `Host`/`Referer`/`Origin` headers and rewritten CORS. Every upstream pull is deduplicated through caches, so N viewers cost the upstream what ~one embedded player would — this is what keeps our egress IP off freecam's WAF (a bare proxy amplifies each viewer's playlist polls 1:1 upstream and gets banned, which happened before these caches): segments (`/LiveApp*/streams/*.ts`, the prefix locations) are immutable so they're cached 30 m **by `$proxy_host|$uri`** (ignoring the per-viewer `st/e` query); playlists (`~^/LiveApp(_2)?/.*\.m3u8$`, server-level regex locations — nginx does *not* inherit `proxy_pass` into nested locations, don't nest again) are micro-cached **3 s** so the polls of N viewers collapse into ~one upstream pull per cycle, never stale enough for hls.js to notice; `/freecam-sign` (a `POST`) is cached **3 m by `$request_uri|$request_body`** (`client_body_buffer_size 1m` keeps `$request_body` usable as a key; body empties when buffered to disk) so all viewers share one token per stream — tokens are minted per call but are not IP-bound, so sharing them is safe. `Accept-Encoding` is forced empty on all upstream calls: entries cached from a gzip-requesting viewer would otherwise be re-served gzipped to everyone (`Vary` is ignored). Token-less media requests are `bypass`ed (never stored, so crawlers can't poison the cache), `proxy_cache_use_stale updating …` rides out their flappy edge bans, and `X-Cache-Status` is exposed for monitoring (`MISS`/`HIT`/`EXPIRED`/`UPDATING`/`BYPASS`). Copied into `/etc/nginx/conf.d/default.conf` in the final image.
- `js/hls.min.js` — vendored hls.js (MIT). Loaded once at the bottom of the page.
- `css/style.css` — layout for the grid of cam tiles.

Adding a webcam = one new line in `index.php`. No registry, no config file.

## Build

Multi-stage `Dockerfile`:
1. `php:8.3-cli-alpine` renders `index.php` → `index.html` (one `php index.php > index.html` invocation).
2. `nginxinc/nginx-unprivileged:1.27-alpine-slim` receives the rendered HTML, CSS, JS, icons, and `nginx.conf`. Final image is ~20 MB, runs as non-root, listens on 8080.

## Icons

`icon.svg` is the source; everything else is generated from it, each favicon size rendered on its own so the small ones stay crisp:

```sh
sed 's/ rx="13"//' icon.svg > /tmp/square.svg   # Apple crops its own corners
rsvg-convert -w 180 -h 180 /tmp/square.svg -o apple-touch-icon.png
rsvg-convert -w 192 -h 192 icon.svg -o icon-192.png
rsvg-convert -w 512 -h 512 icon.svg -o icon-512.png
# maskable: square, everything after the tile shrunk into the 80% safe zone
sed -e 's/ rx="13"//' -e '/<rect width="64" height="64"/a <g transform="translate(32 32) scale(.8) translate(-32 -32)">' \
    -e 's|</svg>|</g></svg>|' icon.svg > /tmp/maskable.svg
rsvg-convert -w 512 -h 512 /tmp/maskable.svg -o icon-maskable-512.png
for s in 16 32 48; do rsvg-convert -w $s -h $s icon.svg -o /tmp/i$s.png; done
python -c "from PIL import Image; i = [Image.open(f'/tmp/i{s}.png') for s in (16, 32, 48)]; i[2].save('favicon.ico', sizes=[(16,16),(32,32),(48,48)], append_images=i[:2])"
```

`site.webmanifest` makes "Add to home screen" open the page full-screen, like an app. New files need a line in the `Dockerfile`'s `COPY`.

## Deploy

- Pushing to `master` triggers `.github/workflows/docker.yml`, which builds a multi-arch image and pushes `ghcr.io/emilburzo/webcams-maramures:{latest,<run_number>,<short_sha>}` to GitHub Container Registry (authenticated via `GITHUB_TOKEN`).
- `.ci/deploy.sh` substitutes the current `SHORT_SHA` into `.ci/deploy.yaml` and `kubectl apply`s the Deployment/Service/Ingress for host `webcam.maramures.io`. Run this manually after the image build completes.

## Local development

There is no test suite or linter. `Vagrantfile` is a symlink to a personal template outside the repo.

Two ways to preview:
- **Quick edit loop**: `php -S localhost:8080` — edits to `.php` reflect on reload, but the `/LiveApp/` proxy is absent, so Cavnic/Izvoare HLS cams won't load.
- **Full fidelity**: `docker build -t webcams . && docker run --rm -p 8080:8080 webcams` — matches production, includes the reverse-proxy.

## Gotchas

- **Freecam signs its streams, hotlink-protects by Referer, and allow-lists CORS by origin — so browser-direct loading is impossible and everything must be relayed through our nginx.** Since 2026-11-20 their edges answer unsigned playlist requests with the canned "disponibilă pe freecam.ro" VOD clip (which is why the VOD-hide exists), any request whose `Referer` is a foreign site gets the same clip — **and that holds for segments too**: a foreign-Referer `.ts` fetch returns the *clip's* `freecam-disponibil000.ts` bytes (324 300 B) instead of the live one, silently. Our `/LiveApp*/` locations spoof `Referer`/`Origin` to `www.freecam.ro`, which passes. Their live playlists *and* segments carry `Access-Control-Allow-Origin` **only** for `https://www.freecam.ro` (the VOD clip and Ant REST paths answer `*`, misleading when probed without a live token) — a browser fetch from any other origin dies with `TypeError: Failed to fetch`. Fully dropping our proxy was measured dead end to end (2026-12-14, clean foreign vantage): hls.js needs CORS → no; native `<video>` → Safari-only (Chromium 147+ experimental HLS can't demux these streams); Ant Media WebRTC → their nginx 404s `…/websocket` on both edges; iframing their pages → `X-Frame-Options: SAMEORIGIN`; signing in the browser → their API sends no `Access-Control-Allow-Origin` at all. So the proxy stays, but with the caches in `nginx.conf` our egress costs them ~one embedded player per stream (see above), which is the whole trick. The tokens from `/api/sign-hls` are neither URI- nor IP-bound and live ~5 min (`e` = mint + ~300 s, not hours — the ~2 h figure was the session cookie's `Max-Age`), so `_freecamSign` mints them per visitor through our shims and `functions.php` re-signs (12×) instead of hiding on fatal errors. Two edges, two disjoint catalogs: cavnic/izvoare exist only on `live.freecam.ro:5443`, aeroclub only on `live2.freecam.ro:5443` — hence the two proxy locations, and `_freecamSign` maps the signed URL back by host. Their WAF bans are all keyed on the TCP source IP (X-Forwarded-For is ignored, though we forward it for their logs) and flap: minutes–30 min on the edges, longer on `www`. If they ever add `Access-Control-Allow-Origin` for our origin, browser-direct becomes trivial and the media locations can go. Do **not** try the `<meta name="referrer" content="no-referrer">` route again: it fixes nothing (CORS still blocks) and it breaks the YouTube embed, which answers `previewPlayabilityStatus: ERROR` → "video player configuration error" (seen as error 153) when its iframe loses the Referer.
- **HLS.js must be tried before `canPlayType('application/vnd.apple.mpegurl')`.** Chromium 147+ shipped experimental built-in HLS support, so that `canPlayType` check is no longer a "Safari-only" signal — it now returns `"maybe"` in Chrome too. If the native branch runs first, Chromium's demuxer fails on these freecam.ro streams (`DEMUXER_ERROR_COULD_NOT_PARSE`) and silently retries the playlist ~30×/s without ever firing a `<video>` `error` event, so the wrapper never hides. Order in `functions.php` is `Hls.isSupported()` → `canPlayType` → `hide()`. Do not flip it back.
- **The Igniș YouTube iframe points at `https://ignis.maramures.io/player`, not `/embed/live_stream?channel=…`.** Since October 2026 YouTube intermittently answers the `live_stream` embed with an empty player (`"PLAYER_VARS":{}` in the embed HTML: no video id, not even autoplay), shown as a bare red play button that says "An error occurred" on click. On 2026-10-09: 12/30 raw fetches and 6/20 Chrome page loads; through `/player`, 20/20. Embedding by video id doesn't fail, but this site is static and can't look the live id up, so it borrows the ignis.maramures.io app's `/player`, which 302s to `https://www.youtube.com/embed/<live id>?autoplay=1&mute=1` (and to `live_stream` itself when it can't resolve an id). Because `src` is ignis's origin, every `allow` entry must name `https://www.youtube.com`: a bare entry delegates only to the `src` origin, so after the redirect YouTube's frame loses all of them (measured in Chrome 155: only fullscreen survives, via `allowfullscreen`). Muted autoplay keeps working anyway, which hides the breakage.
