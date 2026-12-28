# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Single-page site at https://webcam.maramures.io/ showing live webcams from Maramureș, Romania; the page text is Romanian. There is no database and no PHP at runtime: `index.php` is rendered once, when the image is built, and nginx serves the result as static files.

## Commands

There are no tests and no linter beyond PHP's syntax check.

- Syntax check: `php -l index.php functions.php`
- Render the page: `php index.php > /tmp/index.html`
- Quick preview, edits show on reload: `php -S localhost:8080`
- Production-like: `docker build -t webcams . && docker run --rm -p 8080:8080 webcams`
- nginx config check: `docker run --rm webcams nginx -t`
- Deploy: a push to `master` runs `.github/workflows/docker.yml`, which builds `linux/amd64` + `linux/arm64` and pushes `ghcr.io/emilburzo/webcams-maramures:{latest,<run_number>,<short_sha>}`. `.gitea/workflows/ci.yaml` waits for that image, then deploys `.ci/deploy.yaml` (Deployment, Service, Ingress) with the image tag set to the commit's short SHA.

## Architecture

- `Dockerfile` has two stages: `php:8.3-cli-alpine` runs `php index.php > index.html`, then `nginxinc/nginx-unprivileged` serves it with `css/`, `js/`, the icons and `site.webmanifest` on port 8080, using `nginx.conf`. Files are copied by name, so a new top-level asset needs its own `COPY` line. Because PHP runs only at build time, anything dynamic in `index.php` (such as the `rand=<?php echo time(); ?>` on the Șuior image URLs) is frozen into the image.
- `index.php` is the whole page: a `<header>`, a `<main>` grid of `<div class="cam">` tiles in display order, and a `<footer>` that links cams which can't be embedded. Adding a cam means adding one tile, which is one of:
  - an `<img>` (the Șuior MJPEG cams) whose `onerror` hides the tile;
  - `hls_cam($id, $title, $m3u8)` from `functions.php`: a `<video>` plus an inline script;
  - an `<iframe>` (Igniș, Baraj Firiza).
- `hls_cam()` plays the stream with the vendored `js/hls.min.js` (loaded at the end of `<body>`; the per-cam scripts wait for `DOMContentLoaded`) and falls back to native HLS. It hides the tile on a fatal error and on a VOD playlist: an offline cam can serve a canned clip instead of failing, and every cam here is live. So a dead cam disappears instead of showing an error.
- nginx sends `Cache-Control: no-cache`, so browsers revalidate every file on each load (a 304 when it hasn't changed). The stylesheet's URL carries a hash of its content, which also gets past copies cached before that header existed.
- `css/style.css`: the tile grid (`auto-fill` columns of at least 500 px, 16:9 tiles).

## Constraints

- Every stream loads straight from the visitor's browser; nothing is proxied. A new HLS source must send CORS headers allowing this origin and must accept a foreign Referer.
- freecam.ro streams can't be embedded. They are signed, hotlink-protected by Referer, and send CORS headers only to freecam's own origin, and freecam blocked the relay this site used to run. Their cams are links in the footer instead.
- Keep `Hls.isSupported()` ahead of `canPlayType('application/vnd.apple.mpegurl')` in `functions.php`. Chromium 147+ answers `"maybe"` to that `canPlayType` because of its experimental native HLS, which can fail without firing an `error` event, so the tile would never hide.
- The Igniș iframe points at `https://ignis.maramures.io/player`, which redirects to YouTube's embed of the current live video, because YouTube's `live_stream?channel=` embed intermittently loads an empty player. Since the redirect changes origin, every `allow` entry must name `https://www.youtube.com`; a bare entry delegates only to ignis's origin. Don't add `<meta name="referrer" content="no-referrer">`: the YouTube embed then fails with a player configuration error.

## Icons

`icon.svg` is the source. The other icons are generated from it, each size rendered separately so the small ones stay crisp:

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

`site.webmanifest` makes "Add to home screen" open the page full-screen.
