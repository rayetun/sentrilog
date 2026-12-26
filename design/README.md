# SentriLog — brand & asset sources

Editable sources for the WordPress.org assets. This folder is **not** shipped in
the plugin (see `/.distignore`); it lives in the GitHub repo only.

## Files

| File | Purpose |
|------|---------|
| `icon.svg` | Icon master (blue tile + white shield + keyhole). Also lives as `../.wordpress-org/icon.svg`, which wp.org serves directly as the vector icon. |
| `banner.svg` | Banner master (theme-navy background, security graphic, Poppins wordmark). |
| `render.js` | Rasterizes both SVGs to the exact PNG sizes wp.org needs, into `../.wordpress-org/`. |

## Brand

- **Theme blue:** `#2271b1` → `#3b9be0` (matches the admin topbar mark)
- **Navy surface:** `#0a1120` → `#16273f`
- **Accent:** blue `#2271b1` → cyan `#0ea5e9`
- **Wordmark font:** Poppins (Bold 700 / SemiBold 600 / Medium 500), two-tone — `Sentri` white, `Log` `#38a8e8`

## Regenerating the PNGs

```bash
cd design
npm install sharp
# Download the Poppins TTFs into ./fonts (Open Font License):
#   Poppins-Bold.ttf, Poppins-SemiBold.ttf, Poppins-Medium.ttf, Poppins-Regular.ttf
#   https://github.com/google/fonts/tree/main/ofl/poppins
node render.js
```

Poppins is only used to bake the banner pixels; it is **not** distributed inside
the plugin. The `fonts/` folder and `node_modules/` are gitignored.

## Listing screenshots

`screenshots.html` lays out the eight 1600×1000 listing screenshots (one per
`#hash`) from raw 2x captures in `screenshots-raw/` (gitignored). The captures
come from WordPress Playground booted with the Live Preview blueprint, using the
capture scripts from the wp-plugin-directory-guidelines skill. Render one with:

```bash
node render-shot.js "screenshots.html#1" ../.wordpress-org/screenshot-1.png 1600 1000 1
```

Keep the readme's `== Screenshots ==` captions in the same order. Free
screenshots never show Pro features (hide the Go Pro button and locked rows).

## wp.org asset sizes produced

- `icon.svg` (vector) + `icon-256x256.png`, `icon-128x128.png`
- `banner-1544x500.png` (retina) + `banner-772x250.png`
