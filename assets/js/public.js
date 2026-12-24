(function () {
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));

  const nav = $('#nav'), burger = $('#burger'), links = $('#links');
  if (nav) {
    const onScroll = () => nav.classList.toggle('stuck', window.scrollY > 8);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
  }
  if (burger && links) {
    burger.addEventListener('click', () => {
      const o = links.classList.toggle('open');
      burger.setAttribute('aria-expanded', o ? 'true' : 'false');
    });
    links.addEventListener('click', (e) => {
      if (e.target.tagName === 'A') {
        links.classList.remove('open');
        burger.setAttribute('aria-expanded', 'false');
      }
    });
  }

  /* Lightbox galeri */
  const lb = $('#lb');
  if (lb && typeof lb.showModal === 'function') {
    $$('.gal-btn').forEach((b) =>
      b.addEventListener('click', () => {
        $('#lbImg').src = b.dataset.src;
        $('#lbImg').alt = b.dataset.cap || '';
        $('#lbCap').textContent = b.dataset.cap || '';
        lb.showModal();
      })
    );
    const lbX = $('#lbX');
    if (lbX) lbX.addEventListener('click', () => lb.close());
    lb.addEventListener('click', (e) => {
      if (e.target === lb) lb.close();
    });
  }

  /* Scroll reveal — ringan, hormati prefers-reduced-motion */
  const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const els = $$('.anim, .anim-left, .anim-right, .anim-scale');
  if (reduce) {
    els.forEach((el) => el.classList.add('in'));
  } else if ('IntersectionObserver' in window && els.length) {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((en) => {
          if (en.isIntersecting) {
            en.target.classList.add('in');
            io.unobserve(en.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -36px 0px' }
    );
    els.forEach((el) => io.observe(el));
  } else {
    els.forEach((el) => el.classList.add('in'));
  }
})();
