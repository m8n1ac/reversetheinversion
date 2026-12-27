/* The "Cited media" block in the editor: the finished figure in the page, its fields in the panel on the right. */
(({ blocks, element: { createElement: el, Fragment }, blockEditor, components: c, serverSideRender: Preview }) => {
  const FIELDS = [
    ['caption', 'Caption', 'What it shows, in a sentence', c.TextareaControl],
    ['credit', 'Citation', 'Who made it, when, who holds it, and the usage rights', c.TextareaControl],
    ['source', 'Source link', 'The page where a reader can check it'],
    ['date', 'Date'],
    ['title', 'Title', 'For an X or Instagram post: a short exact quote from it'],
    ['creator', 'Creator', 'For a post: the account'],
    ['embed', 'Video or post link', 'YouTube, Internet Archive, C-SPAN, X or Instagram'],
    ['preview', 'Preview picture', 'Write plain to show the title instead of the video site’s own picture'],
    ['alt', 'Picture description', 'For readers who can’t see it'],
    ['claim', 'Passage', 'Only for media away from its paragraph: the words it is about', c.TextareaControl],
  ];
  blocks.registerBlockType('rti/media', {
    edit: ({ attributes, setAttributes }) => el('div', blockEditor.useBlockProps(),
      el(blockEditor.InspectorControls, null, el(c.PanelBody, { title: 'Cited media' },
        el(c.SelectControl, { label: 'Kind', value: attributes.kind, options: Object.entries(window.rtiMediaKinds).map(([value, label]) => ({ value, label })), onChange: (kind) => setAttributes({ kind }), __nextHasNoMarginBottom: true }),
        el(blockEditor.MediaUploadCheck, null, el(blockEditor.MediaUpload, {
          allowedTypes: ['image', 'video'], value: attributes.picture, onSelect: ({ id, alt }) => setAttributes({ picture: id, alt: attributes.alt || alt }),
          render: ({ open }) => el('p', null,
            el(c.Button, { variant: 'secondary', onClick: open }, attributes.picture ? 'Change the file' : 'Choose or upload a file'), ' ',
            attributes.picture ? el(c.Button, { isDestructive: true, onClick: () => setAttributes({ picture: 0 }) }, 'Remove') : null),
        })),
        FIELDS.map(([key, label, help, Control = c.TextControl]) => el(Control, { key, label, help, value: attributes[key], onChange: (v) => setAttributes({ [key]: v }), __nextHasNoMarginBottom: true })))),
      attributes.picture || attributes.embed || attributes.source
        ? el(c.Disabled, null, el(Preview, { block: 'rti/media', attributes }))
        : el(c.Placeholder, { icon: 'format-image', label: 'Cited media', instructions: 'Fill in the file or link and its citation in the panel on the right.' })),
    save: () => null,
  });
})(window.wp);
