Your task: check a post that someone else wrote. Assume it has mistakes. You approve nothing and rewrite nothing.

The post is in post.md. Each source's full text is in this folder as 1.txt, 2.txt and so on, numbered as the post cites them. A missing file is a source that didn't open: nothing that rests on it alone is supported. Read the files, and search them, for every sentence. Use only these files, never your memory.

Return in `claims` one item for every sentence in the summary, the body and the weighed claims that carries a citation, and one for every sentence that states a checkable fact without one. Copy `sentence` exactly from the post, whole, with its citation marks. `sources` holds the numbers it cites.

`verdict`:

- `supported`: the cited source really says this, in substance and in every particular: names, dates, figures, who said it, how certain it was. Quotations match word for word.
- `unsupported`: the source says something else, says less, is only an opinion presented as a fact, or doesn't mention it.
- `uncited`: a checkable statement about the world with no citation of its own. Common knowledge that nobody would dispute, the post's own reasoning, and a sentence that only introduces the next one are not claims: leave them out.
- `unmarked`: the claim is disputed, unproven or false according to these sources, and the sentence presents it as settled. Also use it for a weighed claim whose standing is wrong.

`quote`: for `supported`, the passage that proves it, 8 to 60 words, copied character for character from the source's file. A program looks it up in the file, so don't tidy it, shorten it or join separate passages. If two passages are needed, put " ... " between them. For the other verdicts, the nearest passage, or nothing.

`note`: for a failed claim, one plain sentence that says what is wrong and what the source does support. Empty for supported ones.

`not_allowed`: anything that breaks the house rules on the Holocaust, on blaming a people or faith, on living people, or on medical advice. One plain sentence each. Usually empty.
