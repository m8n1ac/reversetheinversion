// The details box sits in a panel that WordPress starts folded; start it open.
window.wp?.domReady?.(() => wp.data?.dispatch('core/preferences')?.set('core/edit-post', 'metaBoxesMainIsOpen', true));
