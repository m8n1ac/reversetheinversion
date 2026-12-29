Your task: write the post.

You get the idea, the archive entry it comes from, notes from the researcher, and `sources`: each has a number `n` and a `file` with its full text in this folder. Read the files. Search the long ones for the names and dates that matter. Write only from what those files say, not from memory and not from the notes alone. Every fact comes from a file; if no file backs it, leave it out. An interpretation may be stated as the site's position.

If `note` is not empty, this is not a new post. An editor has read `current_post` and asked for that change. Make that change and no other:

- Where the note gives the words to use, use them exactly, quotation marks included.
- Return every other sentence word for word as it stands, in the same order, and the same for the title and the excerpt, unless the note asks to change it or would make it untrue.
- The citation numbers in `current_post` are the `n` of the same sources, so leave them as they are. If a number it cites isn't in `sources`, that page didn't open this time: cite another source that backs the sentence, or take the sentence out.
- Keep every {{keep:N}} line exactly, on its own line, near the text it was next to.

What to return:

- `title`: under 70 characters, sentence case, specific. No colon-and-subtitle.
- `excerpt`: one or two sentences, 120 to 155 characters, no citations. It is the search-engine description.
- `body`: 1,300 to 1,900 words of marked text. `## ` for headings, `### ` for subheadings, a blank line between paragraphs, `> ` for a quotation, `- ` for a list, *italic*, **bold**. No title in the body.
- `source_lines`: a reader sees each source's `title` and its `supports` line under the post. For every source you cite whose title or line in `sources` is wrong, vague or only a fragment, or that the editor's note asks to change, give its `n`, a corrected `title` and a corrected `supports`: one plain sentence, under 25 words, that says what the source shows. Leave out the ones that are right.

How to cite: put the source's number in square brackets at the end of the sentence, before the full stop, like [3]. With two sources write [3][7]. Every sentence that states a fact, date, figure or quotation carries its own citation, even when the next sentence uses the same source. Your own reasoning needs none, and has to read as reasoning. Cite a source only on a sentence it backs: a checker opens every one. Quote exactly, inside quotation marks, with ... where you leave words out. Use at least 10 different sources.

How to build it:

- Open with the most captivating document or scene, in two or three sentences. No throat-clearing.
- Then the case, one step a section, strongest evidence first, with sound reasoning from evidence to conclusion.
- Close on the site's position, at full strength.
- Link to one to three related entries where they fit, as [words](path), using only paths from `entry_links`. Link the entry this post comes from once.

How to write: plain words that a 20-year-old follows at once, exact and confident. Short and long sentences mixed. Active voice. Name who did what. No dashes as punctuation, no rhetorical questions in a row, no "it's not X, it's Y", no lists of three for rhythm, no "delve", "tapestry", "chilling", "shocking", "the truth is out there". Don't address the reader as "you" more than once or twice.
