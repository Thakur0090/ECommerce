// assets/js/header.js
(() => {
  const toggle = document.querySelector('.nav-toggle');
  const nav = document.getElementById('primary-nav');
  const header = document.querySelector('.site-header');
  const root = document.documentElement;

  if (!toggle || !nav || !header) return;

  const setHeaderHeightVar = () => {
    const h = header.offsetHeight || 68;
    root.style.setProperty('--header-h', h + 'px');
  };

  // Mobile mode via matchMedia -> adds/removes .is-mobile on <html>
  const mm = window.matchMedia('(max-width: 960px)');
  const setMode = () => {
    if (mm.matches) {
      root.classList.add('is-mobile');
    } else {
      root.classList.remove('is-mobile');
      nav.classList.remove('open');
      toggle.classList.remove('open');
      toggle.setAttribute('aria-expanded', 'false');
    }
    setHeaderHeightVar();
  };
  (mm.addEventListener || mm.addListener).call(mm, 'change', setMode);

  const open = () => {
    nav.classList.add('open');
    toggle.classList.add('open');
    toggle.setAttribute('aria-expanded', 'true');
    requestAnimationFrame(setHeaderHeightVar);
  };
  const close = () => {
    nav.classList.remove('open');
    toggle.classList.remove('open');
    toggle.setAttribute('aria-expanded', 'false');
    requestAnimationFrame(setHeaderHeightVar);
  };

  toggle.addEventListener('click', () => {
    if (!root.classList.contains('is-mobile')) return;
    const expanded = toggle.getAttribute('aria-expanded') === 'true';
    expanded ? close() : open();
  });

  // Close when a link is tapped (mobile)
  nav.addEventListener('click', (e) => {
    if (!root.classList.contains('is-mobile')) return;
    if (e.target.closest('a')) close();
  });

  // Close on Escape
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') close();
  });

  // Init
  setMode();
  setHeaderHeightVar();
  window.addEventListener('resize', setHeaderHeightVar);
})();
