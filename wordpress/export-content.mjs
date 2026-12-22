/** Reads the Astro site's own data and writes content.json for the WordPress import. Run: node wordpress/export-content.mjs */
import { readFileSync, writeFileSync } from 'node:fs';
import { transformSync } from 'esbuild';
import { EPISODES } from '../src/data/episodes.ts';
import { SOURCES } from '../src/data/sources.ts';
import { SCANS } from '../src/data/scans.ts';
import { TAGS, tagsFor } from '../src/data/tags.ts';

const pad = (n) => String(n).padStart(2, '0');

const entries = EPISODES.map((meta) => {
  const astro = readFileSync(new URL(`../src/pages/episode/${meta.slug}.astro`, import.meta.url), 'utf8');
  const tag = astro.slice(astro.indexOf('<EpisodeLayout'));
  const { code } = transformSync(`export default ${tag}`, { loader: 'jsx', jsxFactory: 'h', format: 'cjs' });
  const module = { exports: {} };
  new Function('module', 'exports', 'h', 'EpisodeLayout', code)(module, module.exports, (_, props) => props, null);
  const props = module.exports.default;
  if (props.episodeNumber !== pad(meta.n)) throw new Error(`Entry number mismatch in ${meta.slug}`);
  const { slug, title, topic, blurb, years, n } = meta;
  return { n, slug, title, topic, blurb, years, subtitle: props.subtitle, intro: props.intro ?? null, topics: props.topics, sources: SOURCES[pad(n)].map((s) => ({ ...s, supports: s.supports.replaceAll('\\~', '~') })), themes: tagsFor(n), scan: SCANS[n] ?? null };
});

writeFileSync(new URL('./content.json', import.meta.url), JSON.stringify({ themes: TAGS, entries }, null, 1));
console.log(`${entries.length} entries, ${entries.flatMap((e) => e.sources).length} sources`);
