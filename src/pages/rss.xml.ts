import rss from '@astrojs/rss';
import type { APIRoute } from 'astro';
import { EPISODES } from '../data/episodes.ts';

export const GET: APIRoute = (context) =>
  rss({
    title: 'Reverse the Inversion',
    description: 'A structured archive of alternative historical accounts. The record reconsidered.',
    site: context.site!,
    items: [...EPISODES].reverse().map((e) => ({
      title: `Entry ${String(e.n).padStart(2, '0')}: ${e.title}`,
      description: e.blurb,
      link: `/episode/${e.slug}/`,
    })),
  });
