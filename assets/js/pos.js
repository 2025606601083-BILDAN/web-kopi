(function () {
  const $ = (s, r) => (r || document).querySelector(s);
  const $$ = (s, r) => Array.from((r || document).querySelectorAll(s));
  const rp = n => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n));
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const cart = {}; let metode = 'tunai', tipe = 'dine_in', katAktif = 0;

  function totals() {
    let sub = 0; Object.values(cart).forEach(i => sub += i.harga * i.qty);
    let disk = Math.max(0, parseInt($('#fDiskon').value || 0, 10)); if (disk > sub) disk = sub;
    return { sub, disk, total: sub - disk };
  }
  function render() {
    const ids = Object.keys(cart), box = $('#cartItems');
    if (!ids.length) box.innerHTML = '<p class="muted pad">Pilih menu di sebelah kiri untuk memulai pesanan.</p>';
    else box.innerHTML = ids.map(id => {
      const i = cart[id];
      return `<div class="cart-row"><div><b>${esc(i.nama)}</b><small>${rp(i.harga)}</small></div>
        <div class="qty"><button data-a="min" data-id="${id}" aria-label="Kurangi">&minus;</button><span>${i.qty}</span><button data-a="plus" data-id="${id}" aria-label="Tambah">+</button></div>
        <b class="line">${rp(i.harga * i.qty)}</b></div>`;
    }).join('');
    const t = totals();
    $('#tSub').textContent = rp(t.sub); $('#tDisk').textContent = rp(t.disk); $('#tTotal').textContent = rp(t.total);
    $('#boxTunai').hidden = metode !== 'tunai'; $('#rowKembali').hidden = metode !== 'tunai';
    const bayar = parseInt($('#fBayar').value || 0, 10), kem = bayar - t.total;
    $('#tKembali').textContent = rp(Math.max(0, kem));
    const q = $('#quickBayar'); q.innerHTML = '';
    if (t.total > 0) {
      const opts = [t.total, ...[20000, 50000, 100000].filter(v => v > t.total)];
      opts.forEach((v, k) => { const b = document.createElement('button'); b.type = 'button'; b.textContent = k === 0 ? 'Uang pas' : rp(v); b.onclick = () => { $('#fBayar').value = v; render(); }; q.appendChild(b); });
    }
    $('#btnSimpan').disabled = !ids.length || (metode === 'tunai' && kem < 0);
  }
  function tambah(el) {
    const id = el.dataset.id;
    if (!cart[id]) cart[id] = { id: +id, nama: el.dataset.nama, harga: +el.dataset.harga, qty: 0 };
    if (cart[id].qty < 99) cart[id].qty++;
    render();
  }
  function filter() {
    const kata = $('#posCari').value.trim().toLowerCase(); let n = 0;
    $$('.pos-item').forEach(el => {
      const ok = (!katAktif || +el.dataset.kat === katAktif) && el.dataset.nama.toLowerCase().includes(kata);
      el.style.display = ok ? '' : 'none'; if (ok) n++;
    });
    $('#posKosong').hidden = n > 0;
  }
  function reset() {
    Object.keys(cart).forEach(k => delete cart[k]);
    ['#fNama', '#fMeja', '#fBayar', '#fCatatan'].forEach(s => $(s).value = ''); $('#fDiskon').value = 0; render();
  }

  $('#posGrid').addEventListener('click', e => { const b = e.target.closest('.pos-item'); if (b && !b.disabled) tambah(b); });
  $('#cartItems').addEventListener('click', e => {
    const b = e.target.closest('button[data-a]'); if (!b) return;
    const i = cart[b.dataset.id]; if (!i) return;
    if (b.dataset.a === 'plus') { if (i.qty < 99) i.qty++; } else if (--i.qty <= 0) delete cart[b.dataset.id];
    render();
  });
  $('#posKat').addEventListener('click', e => { const b = e.target.closest('.chip'); if (!b) return; $$('#posKat .chip').forEach(c => c.classList.remove('active')); b.classList.add('active'); katAktif = +b.dataset.kat; filter(); });
  $('#posCari').addEventListener('input', filter);
  $('#segBayar').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; $$('#segBayar button').forEach(x => x.classList.remove('active')); b.classList.add('active'); metode = b.dataset.v; render(); });
  $('#segTipe').addEventListener('click', e => { const b = e.target.closest('button'); if (!b) return; $$('#segTipe button').forEach(x => x.classList.remove('active')); b.classList.add('active'); tipe = b.dataset.v; });
  ['#fDiskon', '#fBayar'].forEach(s => $(s).addEventListener('input', render));
  $('#btnKosongkan').addEventListener('click', reset);

  $('#btnSimpan').addEventListener('click', async () => {
    const btn = $('#btnSimpan'); btn.disabled = true; btn.textContent = 'Menyimpan...';
    const t = totals();
    const body = { items: Object.values(cart).map(i => ({ id: i.id, qty: i.qty })), metode, tipe, diskon: t.disk, bayar: +($('#fBayar').value || 0),
      nama: $('#fNama').value, meja: $('#fMeja').value, catatan: $('#fCatatan').value };
    try {
      const res = await fetch(window.NUSA.base + 'admin/api/pos_simpan.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': window.NUSA.csrf }, body: JSON.stringify(body) });
      const j = await res.json();
      if (!j.ok) { window.toast('danger', j.pesan); }
      else {
        $('#sKode').textContent = j.kode; $('#sTotal').textContent = rp(j.total);
        $('#sKembali').textContent = rp(j.kembalian); $('#sKembaliWrap').hidden = metode !== 'tunai';
        $('#sStruk').href = window.NUSA.base + 'admin/struk.php?print=1&id=' + j.id;
        $('#modalSukses').hidden = false;
        if (j.menipis && j.menipis.length) window.toast('warning', 'Stok menipis: ' + j.menipis.join(', '), 9000);
      }
    } catch (err) { window.toast('danger', 'Tidak bisa terhubung ke server.'); }
    btn.textContent = 'Simpan pesanan'; render();
  });
  $('#sBaru').addEventListener('click', () => { $('#modalSukses').hidden = true; reset(); setTimeout(() => location.reload(), 150); });
  render();
})();
