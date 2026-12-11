(() => {
const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
// Spotlight
document.querySelectorAll('.studio-card,.room-card,.feature-panel,.reservation-card').forEach(c => c.addEventListener('pointermove', e => {
  const r = c.getBoundingClientRect(); c.style.setProperty('--x', e.clientX - r.left + 'px'); c.style.setProperty('--y', e.clientY - r.top + 'px');
}));
if (calm) return;
// Scroll velocity
const tr = document.querySelector('.track');
if (tr) { tr.innerHTML += tr.innerHTML; let x = 0, v = 0, last = scrollY;
  (function tick() { v += (scrollY - last - v) * .12; last = scrollY; x -= .7 + Math.abs(v) * .35;
    if (x < -tr.scrollWidth / 2) x = 0; tr.style.transform = `translateX(${x}px)`; requestAnimationFrame(tick); })(); }
// Count up
document.querySelectorAll('[data-n]').forEach(el => { const n = +el.dataset.n, s = performance.now();
  (function f(t) { const p = Math.max(0, Math.min((t - s) / 1600, 1)); el.textContent = Math.round(n * (1 - (1 - p) ** 3)); if (p < 1) requestAnimationFrame(f); })(s); });
// Ghost type
const g = document.querySelector('[data-ghost]');
if (g) { const base = g.dataset.base, list = g.dataset.ghost.split('|'); let i = 0;
  g.setAttribute('aria-label', base + list[0]);
  const typed = document.createElement('span'), ghost = document.createElement('span'); ghost.className = 'ghost'; g.replaceChildren(typed, ghost);
  const type = (k) => { typed.textContent = base.slice(0, k); if (k < base.length) return setTimeout(type, 55, k + 1); suggest(); };
  const suggest = () => { typed.textContent = base; ghost.textContent = list[i];
    setTimeout(() => { typed.textContent = base + list[i]; ghost.textContent = '';
      setTimeout(() => { i = (i + 1) % list.length; suggest(); }, 2200); }, 1200); };
  type(0); }
// Curseur : anneau + point, l'anneau épouse les boutons et les liens
if (!matchMedia('(pointer: fine)').matches) return;
const ring = document.createElement('div'), dot = document.createElement('div');
ring.className = 'cr'; dot.className = 'cd'; ring.hidden = dot.hidden = true; document.body.append(ring, dot);
let mx = 0, my = 0, x = 0, y = 0, w = 30, h = 30, target = null;
const hide = () => { ring.hidden = dot.hidden = true; document.documentElement.classList.remove('has-cursor'); };
addEventListener('pointermove', e => {
  if (e.pointerType !== 'mouse' || e.target.closest('input,select,textarea')) return hide();
  mx = e.clientX; my = e.clientY;
  if (ring.hidden) { x = mx; y = my; ring.hidden = dot.hidden = false; document.documentElement.classList.add('has-cursor'); }
  target = e.target.closest('a:not(.studio-card),button:not(:disabled)');
});
document.documentElement.addEventListener('pointerleave', hide);
(function loop() {
  const r = target && target.isConnected ? target.getBoundingClientRect() : null;
  const tx = r ? r.left + r.width / 2 : mx, ty = r ? r.top + r.height / 2 : my;
  x += (tx - x) * .25; y += (ty - y) * .25; w += ((r ? r.width + 10 : 30) - w) * .25; h += ((r ? r.height + 10 : 30) - h) * .25;
  ring.classList.toggle('hv', !!r);
  ring.style.width = w + 'px'; ring.style.height = h + 'px'; ring.style.transform = `translate(${x - w / 2}px,${y - h / 2}px)`;
  dot.style.transform = `translate(${mx}px,${my}px)`; requestAnimationFrame(loop);
})();
})();
