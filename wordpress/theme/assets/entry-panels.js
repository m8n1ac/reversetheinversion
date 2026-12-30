/* Two panels in the entry editor's sidebar: "Sources", the numbered list under an entry, and "Standard version", its short
   text. Both edit the entry's own fields (inc/meta.php), so they save, undo and publish together with the text. */
(({ plugins, editor, element: { createElement: el, Fragment, useState }, components: c, data }) => {
  const Panel = editor.PluginDocumentSettingPanel;
  const full = { __nextHasNoMarginBottom: true, __next40pxDefaultSize: true };

  const useField = (key) => {
    const value = data.useSelect((select) => select('core/editor').getEditedPostAttribute('meta')?.[key], [key]);
    return [value, (next) => data.dispatch('core/editor').editPost({ meta: { [key]: next } })];
  };

  const line = (label, value, onChange, more) => el(c.TextControl, { ...full, label, value: value ?? '', onChange, ...more });
  const area = (label, value, onChange, more) => el(c.TextareaControl, { __nextHasNoMarginBottom: true, rows: 3, label, value: value ?? '', onChange, ...more });

  /** A list kept as text while it is being typed, so a half-written line is never rewritten under the cursor. */
  const ListArea = ({ label, help, rows, value, toText, toList, onChange }) => {
    const [typed, setTyped] = useState(null);
    return area(label, typed ?? toText(value), (text) => { setTyped(text); onChange(toList(text)); }, { help, rows, onBlur: () => setTyped(null) });
  };

  /** Rows that open one at a time, with buttons to move, remove and add. */
  const Rows = ({ items, onChange, title, blank, add, children }) => {
    const [open, setOpen] = useState(-1);
    const swap = (a, b) => {
      const next = [...items];
      [next[a], next[b]] = [next[b], next[a]];
      onChange(next);
      setOpen(b);
    };
    return el('div', { className: 'rti-rows' },
      items.map((item, i) => el('div', { key: i, className: 'rti-row' },
        el(c.Button, { className: 'rti-row-title', 'aria-expanded': open === i, onClick: () => setOpen(open === i ? -1 : i) },
          el('b', null, i + 1), el('span', null, title(item) || 'Untitled')),
        open === i && el('div', { className: 'rti-row-fields' },
          children(item, (change) => onChange(items.map((old, k) => (k === i ? { ...old, ...change } : old)))),
          el('div', { className: 'rti-row-actions' },
            el(c.Button, { variant: 'secondary', size: 'small', disabled: i === 0, onClick: () => swap(i, i - 1) }, 'Move up'),
            el(c.Button, { variant: 'secondary', size: 'small', disabled: i === items.length - 1, onClick: () => swap(i, i + 1) }, 'Move down'),
            el(c.Button, { variant: 'tertiary', size: 'small', isDestructive: true, onClick: () => { onChange(items.filter((_, k) => k !== i)); setOpen(-1); } }, 'Remove'))))),
      el(c.Button, { variant: 'primary', onClick: () => { onChange([...items, blank]); setOpen(items.length); } }, add));
  };

  const Sources = () => {
    const [sources, setSources] = useField('_rti_sources');
    return el(Panel, { name: 'rti-sources', title: `Sources (${sources?.length ?? 0})` },
      el('p', null, 'Cite a source in the text by its number in square brackets, like [3]. Moving or removing a source changes the numbers after it, so update the text to match.'),
      el(Rows, { items: sources ?? [], onChange: setSources, title: (s) => s.title || s.url, add: 'Add source',
        blank: { title: '', url: '', kind: 'reference', supports: '', also: [] } },
      (s, set) => [
        line('Title', s.title, (title) => set({ title }), { key: 'title' }),
        line('Link (optional)', s.url, (url) => set({ url }), { key: 'url', type: 'url' }),
        el(c.SelectControl, { ...full, key: 'kind', label: 'Type', value: s.kind, options: window.rtiSourceKinds, onChange: (kind) => set({ kind }) }),
        area('Note shown under it', s.supports, (supports) => set({ supports }), { key: 'supports' }),
        el(ListArea, { key: 'also', label: 'More copies (optional)', help: 'One per line, as: Title | Link', rows: 2, value: s.also ?? [],
          toText: (also) => also.map((a) => `${a.title} | ${a.url}`).join('\n'),
          toList: (text) => text.split('\n').filter((l) => l.trim()).map((l) => {
            const at = l.indexOf('|');
            return { title: l.slice(0, Math.max(at, 0)).trim(), url: l.slice(at + 1).trim() };
          }),
          onChange: (also) => set({ also }) }),
      ]));
  };

  const Standard = () => {
    const [stored, setStandard] = useField('_rti_standard');
    const standard = { intro: stored?.intro ?? '', segments: stored?.segments ?? [] };
    const change = (part) => setStandard({ ...standard, ...part });
    return el(Panel, { name: 'rti-standard', title: 'Standard version' },
      el('p', null, 'The short version readers see first. Leave it all empty for an entry with one view. Cite sources as in the text, like [3]. Links and emphasis are HTML.'),
      area('Opening', standard.intro, (intro) => change({ intro })),
      el(Rows, { items: standard.segments, onChange: (segments) => change({ segments }), title: (s) => s.heading, add: 'Add point',
        blank: { part: 1, heading: '', conditioned: '', truth: [], why: '', quote: null } },
      (s, set) => [
        line('Heading', s.heading, (heading) => set({ heading }), { key: 'heading' }),
        line('Leads to segment number', s.part, (part) => set({ part: Math.max(1, parseInt(part, 10) || 1) }), { key: 'part', type: 'number', min: 1 }),
        area('What were we conditioned to believe?', s.conditioned, (conditioned) => set({ conditioned }), { key: 'conditioned' }),
        el(ListArea, { key: 'truth', label: 'What is the actual truth?', help: 'Leave an empty line between paragraphs.', rows: 8, value: s.truth ?? [],
          toText: (truth) => truth.join('\n\n'), toList: (text) => text.split(/\n\s*\n/).map((p) => p.trim()).filter(Boolean),
          onChange: (truth) => set({ truth }) }),
        area('Why?', s.why, (why) => set({ why }), { key: 'why' }),
        area('Quote (optional)', s.quote?.text, (text) => set({ quote: text || s.quote?.by ? { text, by: s.quote?.by ?? '' } : null }), { key: 'quote' }),
        line('Quoted from', s.quote?.by, (by) => set({ quote: by || s.quote?.text ? { text: s.quote?.text ?? '', by } : null }), { key: 'by' }),
      ]));
  };

  plugins.registerPlugin('rti-entry-panels', { icon: null, render: () => el(Fragment, null, el(Sources), el(Standard)) });
})(window.wp);
