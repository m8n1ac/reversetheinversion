/**
 * Theme tags. Each entry carries one or more; tag pages, archive chips and
 * the "Continue the thread" links at the end of each entry all read this.
 */
import { EPISODES, type EpisodeMeta } from './episodes.ts';

export const TAGS = {
  'intelligence': 'Intelligence agencies',
  'finance': 'Finance',
  'war': 'War',
  'science-space': 'Science and space',
  'public-health': 'Public health',
  'media': 'Media',
  'architecture-history': 'Architecture and history',
  'religion': 'Religion and policy',
} as const;

export type TagId = keyof typeof TAGS;

/** Tags per entry, keyed by entry number. */
const ENTRY_TAGS: Record<number, TagId[]> = {
  1: ['religion'],
  2: ['science-space'],
  3: ['finance'],
  4: ['finance', 'war'],
  5: ['intelligence', 'war'],
  6: ['intelligence', 'finance'],
  7: ['intelligence', 'war'],
  8: ['intelligence'],
  9: ['science-space'],
  10: ['intelligence'],
  11: ['architecture-history', 'intelligence'],
  12: ['architecture-history', 'science-space'],
  13: ['architecture-history'],
  14: ['media', 'intelligence'],
  15: ['public-health'],
  16: ['war', 'intelligence'],
  17: ['science-space', 'war'],
  18: ['intelligence', 'public-health'],
  19: ['intelligence', 'science-space'],
  20: ['war', 'intelligence'],
  21: ['war', 'intelligence'],
  22: ['intelligence', 'media'],
  23: ['war', 'intelligence'],
  24: ['public-health'],
  25: ['intelligence', 'war'],
  26: ['finance'],
  27: ['public-health', 'science-space'],
  28: ['public-health'],
  29: ['intelligence', 'finance'],
  30: ['science-space', 'intelligence'],
};

export const tagsFor = (n: number): TagId[] => {
  const tags = ENTRY_TAGS[n];
  if (!tags) throw new Error(`Entry ${n} has no tags in src/data/tags.ts`);
  return tags;
};

export const entriesFor = (tag: TagId): EpisodeMeta[] =>
  EPISODES.filter((e) => tagsFor(e.n).includes(tag));

/** Up to `count` other entries sharing the most tags, nearest number first on ties. */
export const relatedTo = (n: number, count = 3): EpisodeMeta[] => {
  const mine = tagsFor(n);
  return EPISODES
    .filter((e) => e.n !== n)
    .map((e) => ({ e, shared: tagsFor(e.n).filter((t) => mine.includes(t)).length }))
    .filter(({ shared }) => shared > 0)
    .sort((a, b) => b.shared - a.shared || Math.abs(a.e.n - n) - Math.abs(b.e.n - n))
    .slice(0, count)
    .map(({ e }) => e);
};
