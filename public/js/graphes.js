// Infobulle des graphiques : souris, clavier et toucher.
(() => {
  const bulle = document.createElement('div');
  bulle.className = 'bulle';
  bulle.hidden = true;
  document.body.append(bulle);
  const montrer = (cible, x, y) => {
    bulle.textContent = cible.dataset.tip;
    bulle.hidden = false;
    const { width: l, height: h } = bulle.getBoundingClientRect();
    bulle.style.left = Math.max(8, Math.min(x - l / 2, document.documentElement.clientWidth - l - 8)) + 'px';
    bulle.style.top = (y - h - 14 < 8 ? y + 18 : y - h - 14) + 'px';
  };
  const cacher = () => { bulle.hidden = true; };
  document.addEventListener('pointermove', (e) => {
    const cible = e.target.closest?.('[data-tip]');
    cible ? montrer(cible, e.clientX, e.clientY) : cacher();
  });
  document.addEventListener('focusin', (e) => {
    const cible = e.target.closest?.('[data-tip]');
    if (!cible) return cacher();
    const r = cible.getBoundingClientRect();
    montrer(cible, r.left + r.width / 2, r.top);
  });
  document.addEventListener('focusout', cacher);
  document.addEventListener('scroll', cacher, true);
})();
