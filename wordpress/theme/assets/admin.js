(() => {
  // The details and sources boxes sit in a panel that WordPress starts folded; start it open.
  window.wp?.domReady?.(() => wp.data?.dispatch('core/preferences')?.set('core/edit-post', 'metaBoxesMainIsOpen', true));

  const list = document.getElementById('rti-source-list');
  const template = document.getElementById('rti-source-template');
  if (!list || !template) return;

  // PHP reads the rows in the order they are posted, so moving a row in the page is enough.
  let next = list.children.length;
  document.getElementById('rti-add-source').addEventListener('click', () => {
    list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', next++));
    list.lastElementChild.querySelector('input').focus();
  });
  list.addEventListener('click', ({ target }) => {
    const row = target.closest('.rti-source');
    const action = target.dataset.rti;
    if (action === 'up') row.previousElementSibling?.before(row);
    if (action === 'down') row.nextElementSibling?.after(row);
    if (action === 'remove') row.remove();
  });
})();
