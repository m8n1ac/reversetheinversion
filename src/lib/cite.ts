/**
 * Turns entry copy into safe HTML: escapes it, renders *italics*, and turns
 * bracketed source numbers like [3] into footnote links to the Sources list.
 */
const escapeHtml = (text: string) =>
  text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

export const cite = (text: string) =>
  escapeHtml(text)
    .replace(/\*([^*]+)\*/g, '<em>$1</em>')
    .replace(
      /\[(\d+)\]/g,
      '<sup class="cite"><a href="#source-$1" role="doc-noteref" aria-label="Source $1">$1</a></sup>',
    );
