/**
 * Regenerate the WordPress.org icon + banner PNGs from the source SVGs.
 *
 * Usage:
 *   cd design
 *   npm install sharp
 *   # place the Poppins TTFs in ./fonts (see README.md)
 *   node render.js
 *
 * Outputs into ../.wordpress-org/:
 *   icon-256x256.png, icon-128x128.png
 *   banner-1544x500.png, banner-772x250.png
 *
 * The icon master is ../.wordpress-org/icon.svg (vector; shipped as-is).
 * A copy lives here as design/icon.svg for editing convenience.
 */
const fs = require('fs');
const path = require('path');

const here = __dirname;
const fontsDir = path.join(here, 'fonts');
const outDir = path.join(here, '..', '.wordpress-org');

// Point librsvg/fontconfig at the local Poppins fonts so the wordmark renders.
const conf = path.join(here, 'fonts.conf');
fs.writeFileSync(
  conf,
  `<?xml version="1.0"?>
<!DOCTYPE fontconfig SYSTEM "fonts.dtd">
<fontconfig>
  <dir>${fontsDir}</dir>
  <cachedir>${path.join(here, '.fontcache')}</cachedir>
</fontconfig>
`
);
process.env.FONTCONFIG_FILE = conf; // must be set before sharp/librsvg init

const sharp = require('sharp');

const iconSvg = fs.readFileSync(path.join(here, 'icon.svg'));
const bannerSvg = fs.readFileSync(path.join(here, 'banner.svg'));

(async () => {
  for (const size of [256, 128]) {
    await sharp(iconSvg, { density: 512 })
      .resize(size, size, { fit: 'contain', background: { r: 0, g: 0, b: 0, alpha: 0 } })
      .png({ compressionLevel: 9 })
      .toFile(path.join(outDir, `icon-${size}x${size}.png`));
  }
  await sharp(bannerSvg, { density: 220 }).resize(1544, 500).png({ compressionLevel: 9 })
    .toFile(path.join(outDir, 'banner-1544x500.png'));
  await sharp(bannerSvg, { density: 160 }).resize(772, 250).png({ compressionLevel: 9 })
    .toFile(path.join(outDir, 'banner-772x250.png'));

  console.log('Rendered icon + banner PNGs into .wordpress-org/');
})();
