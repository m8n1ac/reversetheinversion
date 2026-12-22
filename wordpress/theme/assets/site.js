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

  // Sources library filter
  const buttons = document.querySelectorAll('[data-filter]');
  buttons.forEach((btn) => btn.addEventListener('click', () => {
    const kind = btn.dataset.filter;
    buttons.forEach((b) => b.setAttribute('aria-pressed', String(b === btn)));
    document.querySelectorAll('[data-kind]').forEach((li) => { li.hidden = kind !== 'all' && li.dataset.kind !== kind; });
    document.querySelectorAll('.source-group').forEach((g) => { g.hidden = !g.querySelector('[data-kind]:not([hidden])'); });
  }));
})();
