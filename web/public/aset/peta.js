(() => {
  'use strict';
  if (!window.L) return;
  const el = (id) => document.getElementById(id);
  const format = (n, d = 2) => n.toLocaleString('id-ID', { maximumFractionDigits: d });
  const INDONESIA = [[-11, 95], [6, 141]];
  const gaya = { color: '#fff', weight: 2, fillColor: '#47730f', fillOpacity: 0.85 };

  const buat = (wadah, opsi) => {
    const peta = L.map(wadah, { zoomControl: true, ...opsi });
    peta.attributionControl.setPrefix('');
    // Server OpenStreetMap menolak permintaan tanpa alamat asal, jadi hanya asalnya yang dikirim, bukan halamannya.
    const ubin = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, referrerPolicy: 'strict-origin-when-cross-origin', attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>' }).addTo(peta);
    let gagal = null;
    ubin.on('tileerror', () => {
      if (gagal) return;
      gagal = L.control({ position: 'topright' });
      gagal.onAdd = () => { const d = L.DomUtil.create('div', 'peta-pesan'); d.textContent = 'Gambar peta tidak termuat. Periksa internet.'; return d; };
      gagal.addTo(peta);
    });
    ubin.on('tileload', () => { if (gagal) { gagal.remove(); gagal = null; } });
    return peta;
  };

  // Halaman Peta lahan.
  const utama = el('peta');
  if (utama) {
    const peta = buat(utama, { preferCanvas: true }).fitBounds(INDONESIA);
    const lapis = L.layerGroup().addTo(peta);
    let semua = [];
    const isiPopup = (l) => {
      const d = document.createElement('div'), b = document.createElement('b');
      b.textContent = l.nama; d.append(b);
      [`Petani: ${l.petani}`, `Lokasi: ${l.desa}`, `Luas: ${format(l.luas, 4)} ha, ${l.jenis}`, `Komoditas: ${l.komoditas}`, `Panen terakhir: ${l.panen}`].forEach((t) => { const p = document.createElement('div'); p.textContent = t; d.append(p); });
      const a = document.createElement('a'), g = document.createElement('a'), k = document.createElement('div');
      a.href = `${utama.dataset.lahan}/${l.id}`; a.textContent = 'Lihat data lahan';
      g.href = `https://www.google.com/maps/dir/?api=1&destination=${l.lat},${l.lng}`; g.target = '_blank'; g.rel = 'noopener'; g.textContent = 'Petunjuk arah';
      k.className = 'peta-tautan'; k.append(a, g); d.append(k);
      return d;
    };
    const gambar = (geser) => {
      const q = el('peta-cari').value.trim().toLowerCase(), k = el('peta-komoditas').value, j = el('peta-jenis').value;
      const pilih = semua.filter((l) => (!q || `${l.nama} ${l.petani} ${l.desa}`.toLowerCase().includes(q)) && (!k || String(l.komoditas_id) === k) && (!j || l.jenis === j));
      lapis.clearLayers();
      pilih.forEach((l) => L.circleMarker([l.lat, l.lng], { ...gaya, radius: Math.min(18, 7 + Math.sqrt(l.luas) * 4) }).bindPopup(() => isiPopup(l), { maxWidth: 260 }).addTo(lapis));
      el('peta-ringkas').textContent = semua.length === 0 ? 'Belum ada lahan yang punya titik peta.' : `${format(pilih.length, 0)} lahan, ${format(pilih.reduce((n, l) => n + l.luas, 0))} ha. Lingkaran lebih besar berarti lahan lebih luas.`;
      if (geser && pilih.length) peta.fitBounds(L.latLngBounds(pilih.map((l) => [l.lat, l.lng])), { padding: [40, 40], maxZoom: 16 });
    };
    fetch(utama.dataset.sumber, { headers: { Accept: 'application/json' } }).then((r) => { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then((d) => { semua = d; gambar(true); }).catch(() => { el('peta-ringkas').textContent = 'Data lahan gagal dimuat. Muat ulang halaman ini.'; });
    let tunda;
    el('peta-cari').addEventListener('input', () => { clearTimeout(tunda); tunda = setTimeout(() => gambar(true), 300); });
    ['peta-komoditas', 'peta-jenis'].forEach((i) => el(i).addEventListener('change', () => gambar(true)));
  }

  // Peta kecil: di halaman data lahan hanya menampilkan, di formulir bisa diketuk untuk memilih titik.
  const kecil = el('peta-titik');
  if (kecil) {
    const lat = el('latitude'), lng = el('longitude'), isian = Boolean(lat && lng);
    const peta = buat(kecil, { scrollWheelZoom: false });
    const angka = (s) => (/^-?\d+([.,]\d+)?$/.test(s.trim()) ? Number(s.trim().replace(',', '.')) : NaN);
    let titik = null;
    const taruh = (p, geser) => {
      if (titik) titik.setLatLng(p); else titik = L.circleMarker(p, { ...gaya, radius: 10 }).addTo(peta);
      if (geser) peta.setView(p, Math.max(peta.getZoom() || 0, 16));
    };
    const awal = JSON.parse(kecil.dataset.titik || 'null'), pusat = JSON.parse(kecil.dataset.pusat || 'null');
    if (pusat) peta.setView(pusat, 13); else peta.fitBounds(INDONESIA);
    if (awal) taruh(awal, true);
    if (isian) {
      const dariIsian = () => {
        const a = angka(lat.value), b = angka(lng.value);
        if (Math.abs(a) <= 90 && Math.abs(b) <= 180) taruh([a, b], true);
        else if (titik) { titik.remove(); titik = null; }
      };
      dariIsian();
      [lat, lng].forEach((i) => i.addEventListener('input', dariIsian));
      peta.on('click', (e) => {
        const p = e.latlng.wrap();
        lat.value = p.lat.toFixed(7).replace('.', ',');
        lng.value = p.lng.toFixed(7).replace('.', ',');
        taruh(p, false);
      });
    }
  }
})();
