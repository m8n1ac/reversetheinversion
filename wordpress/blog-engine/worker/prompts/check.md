Your task: check a post that someone else wrote. Assume it has mistakes. You approve nothing and rewrite nothing.

`pieces` is the whole post, cut into numbered pieces. `sources` are the documents it cites: the full text of source 1 is in 1.txt in this folder, and so on. A missing file is a source that didn't open; it supports nothing. For every piece, search and read the files. Use only these files, never your memory.

Return in `answers` exactly one answer for every piece, with its `id`.

`verdict`:

- `supported`: every source the piece cites backs it, in substance and in every particular: names, dates, figures, who said it, how certain it was. If two sources are cited, each must back at least part of the piece, and together all of it.
- `unsupported`: a cited source says something else, says less, is only an opinion presented as a fact, or doesn't mention it.
- `uncited`: a body sentence states a checkable fact about the world and cites nothing.
- `opposing`: the piece argues against the post's own case, gives a critic's point or a counter-explanation, or casts doubt on it.
- `no_claim`: nothing to check. Use it for the post's own reasoning, an interpretation or conclusion worded as the site's own position ("we hold", "our position"; a date, figure, name, event, document content, quotation or allegation inside it is still a claim, and is `uncited` without a source), for common knowledge nobody would dispute, for a sentence that only leads into the next one, and for a heading or a title that states no fact. Never use it for a piece that cites a source.

The parts differ:

- `title`, `summary` and `heading` never carry citations on the site. Judge what they say against all the sources, and never answer `uncited`.

`passages`: for `supported`, at least one passage from each cited source (from any source, for a title, summary or heading). `quote` is 6 to 60 words copied character for character from that source's file. A program looks it up there, so don't tidy it, shorten it or fix its spelling. To join two places in one source, put " ... " between them. For other verdicts, the nearest passage, or none.

`note`: for a piece that fails, one plain sentence on what is wrong and what the source does support. Otherwise empty.

`not_allowed`: anything in the post that breaks the house rules on the Holocaust, on blaming a people or faith, on living people, or on medical advice. One plain sentence each. Usually empty.
