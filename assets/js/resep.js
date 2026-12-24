(function () {
  const wrap = document.getElementById('resepRows'); if (!wrap) return;
  const rp = n => 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(n));
  function row(bid, jml) {
    const d = document.createElement('div'); d.className = 'resep-row';
    d.innerHTML = '<select name="bahan_id[]"><option value="">Pilih bahan</option>' + window.BAHAN.map(b => `<option value="${b.id}" data-s="${b.satuan}" data-h="${b.harga_satuan}">${b.nama}</option>`).join('') + '</select>' +
      '<input name="jumlah[]" type="number" step="0.001" min="0" placeholder="Jumlah"><span class="sat"></span><button type="button" class="icon-btn x" aria-label="Hapus bahan">&times;</button>';
    const sel = d.querySelector('select'), inp = d.querySelector('input');
    if (bid) sel.value = bid; if (jml) inp.value = parseFloat(jml);
    d.addEventListener('input', hitung); d.querySelector('.x').onclick = () => { d.remove(); hitung(); };
    wrap.appendChild(d); hitung();
  }
  function hitung() {
    let t = 0;
    wrap.querySelectorAll('.resep-row').forEach(r => {
      const o = r.querySelector('select').selectedOptions[0], j = parseFloat(r.querySelector('input').value || 0);
      r.querySelector('.sat').textContent = o && o.dataset.s ? o.dataset.s : '';
      if (o && o.dataset.h) t += j * parseFloat(o.dataset.h);
    });
    document.getElementById('hppView').textContent = rp(t);
  }
  (window.RESEP.length ? window.RESEP : [{}]).forEach(r => row(r.bahan_id, r.jumlah));
  document.getElementById('addResep').onclick = () => row();
})();
