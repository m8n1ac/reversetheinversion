(() => {
  const root = document.documentElement;
  const themeToggle = document.getElementById('theme-toggle');
  const label = () => themeToggle.setAttribute('aria-label', root.dataset.theme === 'light' ? 'Switch to dark mode' : 'Switch to light mode');
  label();
  themeToggle.addEventListener('click', () => {
    if (root.dataset.theme === 'light') delete root.dataset.theme;
    else root.dataset.theme = 'light';
    localStorage.setItem('theme', root.dataset.theme ?? 'dark');
    label();
  });

  const navToggle = document.getElementById('nav-toggle');
  navToggle.addEventListener('click', () => {
    const open = navToggle.getAttribute('aria-expanded') === 'true';
    navToggle.setAttribute('aria-expanded', String(!open));
    navToggle.setAttribute('aria-label', open ? 'Open menu' : 'Close menu');
  });

  // Entry pages: the Standard / Extended switch. Only the buttons change the remembered choice.
  const viewBar = document.querySelector('.view-bar');
  if (viewBar) {
    const show = (view) => {
      root.dataset.view = view;
      viewBar.querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.viewSet === view)));
    };
    show(root.dataset.view);
    document.querySelectorAll('button[data-view-set]').forEach((b) => b.addEventListener('click', () => {
      const view = b.dataset.viewSet;
      localStorage.setItem('view', view);
      if (location.hash.startsWith('#part-')) history.replaceState(null, '', location.pathname + location.search);
      show(view);
      const article = document.querySelector('article');
      if (article.getBoundingClientRect().top < 0) article.scrollIntoView({ behavior: 'instant' });
      if (!viewBar.contains(b)) viewBar.querySelector(`[data-view-set="${view}"]`).focus({ preventScroll: true }); // its own view is now hidden
    }));
    // "Full detail" links, Back and Forward: the address says which view it needs.
    addEventListener('popstate', () => {
      const part = location.hash.startsWith('#part-');
      if (location.hash && !part) return; // footnotes and other places on the page keep the view being read
      show(part || localStorage.getItem('view') === 'extended' ? 'extended' : 'standard');
      // Safari looks for the part while it is still hidden, so scroll to it now that it shows.
      if (part) document.getElementById(location.hash.slice(1))?.scrollIntoView({ behavior: 'instant' });
    });
  }

  // Sources library filter
  const buttons = document.querySelectorAll('[data-filter]');
  buttons.forEach((btn) => btn.addEventListener('click', () => {
    const kind = btn.dataset.filter;
    buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
    document.querySelectorAll('[data-kind]').forEach((li) => { li.hidden = kind !== 'all' && li.dataset.kind !== kind; });
    document.querySelectorAll('.source-group').forEach((g) => { g.hidden = !g.querySelector('[data-kind]:not([hidden])'); });
  }));

  // Home page: the notice folds after ten seconds, unless the reader has already used it
  const note = document.querySelector('.build-note');
  if (note) {
    const fold = setTimeout(() => { note.open = false; }, 10000);
    note.querySelector('summary').addEventListener('click', () => clearTimeout(fold));
  }

  // Home page: mark the group being read in the jump bar
  const jump = document.querySelector('.group-nav');
  if (jump) {
    const links = new Map([...jump.querySelectorAll('a')].map((a) => [a.hash.slice(1), a]));
    const groups = [...document.querySelectorAll('.group')];
    const bar = jump.querySelector('.chips');
    const mark = () => {
      const line = jump.getBoundingClientRect().bottom + 80;
      const atEnd = innerHeight + scrollY >= document.documentElement.scrollHeight - 2;
      const current = atEnd ? groups.at(-1) : groups.findLast((g) => g.getBoundingClientRect().top <= line);
      links.forEach((a, id) => {
        const on = id === current?.id;
        if (on === a.hasAttribute('aria-current')) return;
        a.toggleAttribute('aria-current', on);
        if (on) bar.scrollTo({ left: a.offsetLeft - bar.clientWidth / 2 + a.offsetWidth / 2 });
      });
    };
    addEventListener('scroll', () => requestAnimationFrame(mark), { passive: true });
    mark();
  }
})();
