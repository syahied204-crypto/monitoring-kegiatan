// Visualisasi progres (JavaScript): animasi progress bar, grafik batang, grafik garis, dan validasi unggah
const COLORS = ['#2f80ed', '#27ae60', '#f2994a', '#eb5757', '#9b51e0'];
document.querySelectorAll('.bar span').forEach(s => { // animasi progress bar dari 0
  const w = s.style.width; s.style.width = '0';
  requestAnimationFrame(() => requestAnimationFrame(() => { s.style.width = w; }));
});
function setup(c) { // sesuaikan kanvas dengan layar (tajam di layar retina)
  const r = window.devicePixelRatio || 1, w = c.clientWidth, h = Number(c.getAttribute('height'));
  c.width = w * r; c.height = h * r; c.style.height = h + 'px';
  const x = c.getContext('2d'); x.scale(r, r); x.font = '12px system-ui,sans-serif'; return [x, w, h];
}
function drawBar(c, pts) { // pts: [[label, nilai], ...]
  const [x, w, h] = setup(c), max = Math.max(1, ...pts.map(p => p[1])), bw = (w - 20) / pts.length;
  pts.forEach((p, i) => {
    const bh = (h - 50) * p[1] / max, bx = 10 + i * bw + bw * 0.2, bwid = bw * 0.6;
    x.fillStyle = COLORS[i % COLORS.length]; x.fillRect(bx, h - 28 - bh, bwid, bh);
    x.fillStyle = '#1d2433'; x.textAlign = 'center';
    x.fillText(p[1], bx + bwid / 2, h - 32 - bh); x.fillText(p[0].length > 18 ? p[0].slice(0, 17) + '…' : p[0], bx + bwid / 2, h - 10);
  });
}
function drawLine(c, pts) { // pts: [{label, v}, ...] riwayat progres 0-100
  const [x, w, h] = setup(c), L = 36, B = 28, T = 12;
  x.strokeStyle = '#e6eaf2'; x.fillStyle = '#778'; x.textAlign = 'right';
  [0, 25, 50, 75, 100].forEach(v => { const y = h - B - (h - B - T) * v / 100; x.beginPath(); x.moveTo(L, y); x.lineTo(w - 8, y); x.stroke(); x.fillText(v + '%', L - 4, y + 4); });
  if (!pts.length) { x.textAlign = 'center'; x.fillText('Belum ada riwayat progres', w / 2, h / 2); return; }
  const px = i => pts.length === 1 ? (L + w - 8) / 2 : L + 10 + (w - L - 28) * i / (pts.length - 1), py = v => h - B - (h - B - T) * v / 100;
  x.strokeStyle = '#2f80ed'; x.lineWidth = 2; x.beginPath(); pts.forEach((p, i) => i ? x.lineTo(px(i), py(p.v)) : x.moveTo(px(i), py(p.v))); x.stroke();
  pts.forEach((p, i) => { x.fillStyle = '#2f80ed'; x.beginPath(); x.arc(px(i), py(p.v), 4, 0, 7); x.fill(); x.fillStyle = '#1d2433'; x.textAlign = 'center'; x.fillText(p.label, px(i), h - 8); });
}
function drawAll() {
  document.querySelectorAll('canvas[data-chart]').forEach(c => {
    const d = JSON.parse(c.dataset.points); c.dataset.chart === 'bar' ? drawBar(c, d) : drawLine(c, d);
  });
}
drawAll(); window.addEventListener('resize', drawAll);
const pr = document.getElementById('pr'); if (pr) pr.oninput = () => { document.getElementById('pv').textContent = pr.value; };
const file = document.getElementById('file'); // validasi ukuran file di sisi klien
if (file) file.onchange = () => { if (file.files[0] && file.files[0].size > 5 * 1024 * 1024) { alert('Ukuran file melebihi 5 MB.'); file.value = ''; } };
