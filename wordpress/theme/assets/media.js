/* The viewer for pictures and films, and X and Instagram posts loaded as they come near. Everything it opens is an
   ordinary link first, so nothing is lost without scripts or when a post has been deleted. */
(() => {
  const el = (tag, props = {}) => Object.assign(document.createElement(tag), props);

  // ── Players ──
  const film = (link) => link.dataset.file
    ? el('video', { src: link.dataset.file, controls: true, autoplay: true, playsInline: true })
    : el('iframe', { src: link.dataset.iframe, title: link.getAttribute('aria-label').replace('Play: ', ''), allow: 'autoplay; fullscreen; encrypted-media; picture-in-picture', allowFullscreen: true, referrerPolicy: 'strict-origin-when-cross-origin' });

  // ── Posts ──
  const scripts = new Map();
  const script = (src) => {
    if (!scripts.has(src)) scripts.set(src, new Promise((resolve, reject) => document.head.append(el('script', { src, async: true, onload: resolve, onerror: reject }))));
    return scripts.get(src);
  };
  /** Puts the live post into `box`. Resolves to true once it shows, false if it can't. */
  const post = async (source, box) => {
    if (source.x) {
      await script('https://platform.x.com/widgets.js');
      await new Promise((resolve) => window.twttr.ready(resolve));
      const theme = document.documentElement.dataset.theme === 'light' ? 'light' : 'dark';
      return Boolean(await window.twttr.widgets.createTweet(source.x, box, { theme, dnt: true, conversation: 'none', align: 'center' }));
    }
    const quote = el('blockquote', { className: 'instagram-media' });
    quote.dataset.instgrmPermalink = source.instagram;
    quote.dataset.instgrmVersion = '14';
    box.append(quote);
    await script('https://www.instagram.com/embed.js');
    window.instgrm.Embeds.process();
    return Boolean(box.querySelector('iframe'));
  };
  const showPost = async (source, box, quote) => {
    const live = el('div', { className: 'live' });
    box.append(live);
    const scale = Math.min(1, box.clientWidth / 326); // Instagram draws nothing narrower than 326 pixels
    if (source.instagram && scale < 1) Object.assign(live.style, { width: '326px', zoom: scale });
    const shown = await post(source, live).catch(() => false);
    if (!shown) live.remove();
    // Instagram never says whether a post is gone, so its quoted words always stay; X does, and stay only then.
    else if (source.x) quote.hidden = true;
  };
  const near = new IntersectionObserver((entries) => entries.filter((e) => e.isIntersecting).forEach(({ target }) => {
    near.unobserve(target);
    showPost(target.dataset, target, target.querySelector('.quote'));
  }), { rootMargin: '600px 0px' });
  document.querySelectorAll('.frame.post').forEach((frame) => near.observe(frame));

  // ── Viewer ──
  const viewer = el('dialog', { className: 'viewer' });
  const stage = el('div', { className: 'viewer-stage', tabIndex: -1 });
  const note = el('div', { className: 'viewer-note' });
  const close = el('button', { type: 'button', className: 'viewer-close', innerHTML: '<span aria-hidden="true">&times;</span>' });
  close.setAttribute('aria-label', 'Close');
  viewer.append(close, stage, note);
  document.body.append(viewer);
  close.addEventListener('click', () => viewer.close());
  viewer.addEventListener('click', (e) => { if (e.target === viewer || e.target === stage) viewer.close(); });
  viewer.addEventListener('close', () => { stage.replaceChildren(); note.replaceChildren(); });

  const open = (link) => {
    document.querySelectorAll('.film video').forEach((playing) => playing.pause());
    const caption = link.closest('.ev')?.querySelector('figcaption');
    const frame = link.closest('.frame');
    viewer.dataset.shows = link.dataset.image ?? (frame.matches('.post') ? 'post' : 'film');
    viewer.setAttribute('aria-label', caption?.querySelector('.ev-caption').textContent ?? link.getAttribute('aria-label').replace('Play: ', ''));
    if (caption) note.append(...caption.cloneNode(true).childNodes);
    if (link.dataset.image) stage.append(el('img', { src: link.href, alt: link.querySelector('img').alt }));
    else if (frame.matches('.post')) {
      const quote = link.cloneNode(true);
      quote.classList.remove('open');
      stage.append(quote);
    } else stage.append(film(link));
    link.focus(); // where the browser returns when the viewer closes
    viewer.showModal();
    if (link.dataset.image === 'document') stage.focus(); // so the arrow keys scroll the page
    stage.scrollTop = 0;
    if (frame.matches('.post')) showPost(frame.dataset, stage, stage.querySelector('.quote'));
  };

  document.querySelectorAll('a.open').forEach((link) => link.addEventListener('click', (e) => {
    if (e.metaKey || e.ctrlKey || e.shiftKey) return;
    e.preventDefault();
    if (link.matches('.in-place')) {
      const box = el('div', { className: 'frame film' });
      box.append(film(link));
      link.replaceWith(box);
      box.firstElementChild.focus();
    } else open(link);
  }));
})();
