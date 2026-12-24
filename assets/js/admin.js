(function () {
  const $ = (s, r) => (r || document).querySelector(s), $$ = (s, r) => Array.from((r || document).querySelectorAll(s));

  /* Toast */
  window.toast = function (type, msg, ms) {
    const wrap = $('#toasts'); if (!wrap) return;
    const t = document.createElement('div'); t.className = 'toast ' + type; t.setAttribute('role', 'status'); t.textContent = msg; wrap.appendChild(t);
    setTimeout(() => { t.style.opacity = 0; setTimeout(() => t.remove(), 300); }, ms || 4500);
  };
  try { JSON.parse($('#toasts').dataset.flash || '[]').forEach(f => window.toast(f[0], f[1])); } catch (e) {}

  /* Sidebar mobile */
  const sb = $('#sidebar'), scrim = $('#scrim');
  const setSb = o => { sb.classList.toggle('open', o); scrim.classList.toggle('on', o); };
  const bs = $('#btnSidebar'); if (bs) bs.addEventListener('click', () => setSb(true));
  scrim.addEventListener('click', () => setSb(false));

  /* Mode gelap */
  $('#btnDark').addEventListener('click', () => { const d = document.documentElement.classList.toggle('dark'); localStorage.setItem('nusaDark', d ? '1' : '0'); });

  /* Notifikasi stok */
  const bn = $('#btnNotif'), pn = $('#notifPanel');
  bn.addEventListener('click', e => { e.stopPropagation(); pn.hidden = !pn.hidden; bn.setAttribute('aria-expanded', !pn.hidden); });
  document.addEventListener('click', e => { if (!pn.hidden && !pn.contains(e.target)) { pn.hidden = true; bn.setAttribute('aria-expanded', false); } });

  /* Modal */
  function closeModals() { $$('.modal').forEach(m => m.hidden = true); }
  function openModal(id, data, reset) {
    const m = document.getElementById(id); if (!m) return;
    const f = $('form', m); if (f) f.reset();
    const edit = data && data.id;
    $$('[data-f]', m).forEach(el => { const v = data ? data[el.dataset.f] : ''; el.value = v == null ? '' : v; });
    $$('[data-t]', m).forEach(el => { el.textContent = data && data[el.dataset.t] != null ? (isNaN(data[el.dataset.t]) ? data[el.dataset.t] : new Intl.NumberFormat('id-ID').format(data[el.dataset.t])) : ''; });
    $$('[data-title]', m).forEach(el => { const [a, b] = el.dataset.title.split('|'); el.textContent = edit ? b : a; });
    $$('[data-new-only]', m).forEach(el => el.hidden = !!edit);
    m.hidden = false; const first = $('input:not([type=hidden]):not([type=checkbox]),select,textarea', m); if (first) setTimeout(() => first.focus(), 30);
  }
  document.addEventListener('click', e => {
    const o = e.target.closest('[data-open]');
    if (o) { let d = null; if (o.dataset.fill) { try { d = JSON.parse(o.dataset.fill); } catch (x) {} } openModal(o.dataset.open, d); return; }
    if (e.target.closest('[data-close]') || e.target.classList.contains('modal')) closeModals();
    const tr = e.target.closest('[data-toggle-row]');
    if (tr) { const r = document.getElementById(tr.dataset.toggleRow); r.hidden = !r.hidden; tr.textContent = r.hidden ? 'Rincian' : 'Tutup'; }
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeModals(); setSb(false); pn.hidden = true; } });

  /* Konfirmasi hapus/batal */
  document.addEventListener('submit', e => { const c = e.target.dataset.confirm; if (c && !confirm(c)) e.preventDefault(); });

  /* Pencarian tabel */
  $$('[data-filter]').forEach(inp => {
    const tbl = document.getElementById(inp.dataset.filter); if (!tbl) return;
    inp.addEventListener('input', () => { const q = inp.value.trim().toLowerCase(); $$('tbody tr', tbl).forEach(r => { if (!r.classList.contains('subrow')) r.hidden = !r.textContent.toLowerCase().includes(q); }); });
  });
})();
