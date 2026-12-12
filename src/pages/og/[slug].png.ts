/**
 * Share card for each entry (1200x630 PNG): entry number, title and subtitle
 * in the site's colours. Rendered from SVG with sharp at build time, using the
 * Liberation / DejaVu fonts installed on the build machine.
 */
import type { APIRoute } from 'astro';
import sharp from 'sharp';
import { EPISODES, episodeBySlug } from '../../data/episodes.ts';

export function getStaticPaths() {
  return EPISODES.map((e) => ({ params: { slug: e.slug } }));
}

const esc = (s: string) =>
  s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

/** Greedy word wrap to at most `max` characters per line. */
const wrap = (text: string, max: number): string[] => {
  const lines: string[] = [];
  let line = '';
  for (const word of text.split(/\s+/)) {
    if (line && (line + ' ' + word).length > max) {
      lines.push(line);
      line = word;
    } else {
      line = line ? `${line} ${word}` : word;
    }
  }
  if (line) lines.push(line);
  return lines;
};

export const GET: APIRoute = async ({ params }) => {
  const entry = episodeBySlug(params.slug!);
  if (!entry) throw new Error(`No entry for slug ${params.slug}`);

  // About 0.62em per character in DejaVu Serif Bold; keeps lines inside the frame.
  const long = wrap(entry.title, 24).length > 3;
  const titleSize = long ? 50 : 60;
  const titleLines = wrap(entry.title, long ? 30 : 24);
  const titleTop = 230;
  const titleStep = titleSize * 1.2;
  const blurbLines = wrap(entry.topic, 66);
  const blurbTop = titleTop + titleLines.length * titleStep;

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630" viewBox="0 0 1200 630">
  <rect width="1200" height="630" fill="#0a0a0a"/>
  <rect x="40" y="40" width="1120" height="550" fill="none" stroke="#c8a45a" stroke-opacity="0.28" stroke-width="1"/>
  <text x="90" y="120" font-family="Liberation Mono, DejaVu Sans Mono, monospace" font-weight="bold" font-size="22" letter-spacing="8" fill="#666666">REVERSE THE INVERSION</text>
  <rect x="90" y="150" width="210" height="52" fill="none" stroke="#c8a45a" stroke-width="2"/>
  <text x="195" y="187" text-anchor="middle" font-family="Liberation Mono, DejaVu Sans Mono, monospace" font-size="28" letter-spacing="4" fill="#c8a45a">ENTRY ${String(entry.n).padStart(2, '0')}</text>
  ${titleLines.map((l, i) => `<text x="90" y="${titleTop + 50 + i * titleStep}" font-family="DejaVu Serif, Liberation Serif, serif" font-weight="bold" font-size="${titleSize}" fill="#e8e4dc">${esc(l)}</text>`).join('\n  ')}
  ${blurbLines.map((l, i) => `<text x="90" y="${blurbTop + 50 + i * 34}" font-family="Liberation Mono, DejaVu Sans Mono, monospace" font-size="22" letter-spacing="2" fill="#888888">${esc(l.toUpperCase())}</text>`).join('\n  ')}
  <text x="1110" y="560" text-anchor="end" font-family="Liberation Mono, DejaVu Sans Mono, monospace" font-size="18" letter-spacing="5" fill="#c8a45a" fill-opacity="0.8">REVERSETHEINVERSION.COM</text>
</svg>`;

  const png = await sharp(Buffer.from(svg)).png().toBuffer();
  return new Response(new Uint8Array(png), { headers: { 'Content-Type': 'image/png' } });
};
